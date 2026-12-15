<?php

declare(strict_types=1);

namespace App\Tests\Ports\Http;

use App\Application\ReadPreferences\Data\PreferencesQuery;
use App\Application\ReadPreferences\ReadPreferences;
use App\Application\SavePreferences\Data\PreferencesToSave;
use App\Application\SavePreferences\SavePreferences;
use App\Domain\DocumentNotAnObject;
use App\Domain\DocumentTooLarge;
use App\Domain\InvalidKey;
use App\Domain\NothingSaved;
use App\Domain\Preferences;
use App\Domain\PreferencesDocument;
use App\Domain\PreferencesKey;
use App\Presentation\Http\GraphQL\AdminGraphQLEndpoint;
use App\Tests\TestContainer;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use RuntimeException;
use Safe\DateTimeImmutable;
use Tkotosz\Container\Container;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\DomainError;
use Turnout\Pipelines;
use Turnout\Testing\Requests;
use Turnout\Testing\Responses;
use Turnout\Testing\StandIn;

use function Safe\json_decode;

/**
 * A port test: the GraphQL endpoint on requests, stand-ins in place of its use cases. It checks
 * the endpoint's own work: the GraphQL request read, the arguments made into the use cases'
 * commands (the document as JSON text, its objects kept objects), and each result and error
 * answered in GraphQL's shape (user errors, GraphQL errors).
 */
final class AdminGraphQLEndpointTest extends TestCase
{
    private const string SAVE = 'mutation($key: String!, $document: JSON!) '
        . '{ savePreferences(key: $key, document: $document) '
        . '{ preferences { key document updatedAt } userErrors { path code message } } }';

    public function testTheArgumentsAreTheCommandAndTheDocumentIsAnsweredAsAnObject(): void
    {
        $save = StandIn::giving(self::preferences('dashboard.phone', '{"widgets":[],"options":{}}'));

        $answer = self::send(
            self::rawQuery(self::SAVE, '{"key": "dashboard.phone", "document": {"widgets": [], "options": {}}}'),
            [SavePreferences::class => $save],
        );

        self::assertEquals(new PreferencesToSave('dashboard.phone', '{"widgets":[],"options":{}}'), $save->received());
        self::assertSame(
            '{"data":{"savePreferences":{"preferences":{"key":"dashboard.phone",'
            . '"document":{"widgets":[],"options":{}},"updatedAt":"2026-12-15T10:00:00.123Z"},"userErrors":[]}}}',
            (string) $answer->getBody(),
        );
    }

    public function testAnEmptyObjectInTheVariablesStaysAnObject(): void
    {
        $save = StandIn::giving(self::preferences('dashboard.phone', '{}'));

        self::send(
            self::rawQuery(self::SAVE, '{"key": "dashboard.phone", "document": {}}'),
            [SavePreferences::class => $save],
        );

        self::assertEquals(new PreferencesToSave('dashboard.phone', '{}'), $save->received());
    }

    public function testADocumentWrittenInTheQueryIsTakenToo(): void
    {
        $save = StandIn::giving(self::preferences('dashboard.phone', '{}'));

        self::send(self::query(
            'mutation { savePreferences(key: "dashboard.phone", document: {}) { userErrors { code } } }',
        ), [SavePreferences::class => $save]);

        self::assertEquals(new PreferencesToSave('dashboard.phone', '{}'), $save->received());
    }

    public function testAListIsPassedOnAsAList(): void
    {
        $save = StandIn::giving(new DocumentNotAnObject());

        self::send(
            self::rawQuery(self::SAVE, '{"key": "dashboard.phone", "document": [1, 2]}'),
            [SavePreferences::class => $save],
        );

        self::assertEquals(new PreferencesToSave('dashboard.phone', '[1,2]'), $save->received());
    }

    /** @return iterable<string, array{DomainError, list<string>, string, string}> */
    public static function refusals(): iterable
    {
        yield 'key' => [
            new InvalidKey('Dashboard'),
            ['key'],
            'INVALID_KEY',
            'A key is 1 to 64 characters: a-z, 0-9, dot and hyphen.',
        ];
        yield 'no object' => [
            new DocumentNotAnObject(),
            ['document'],
            'NOT_AN_OBJECT',
            'The document is a JSON object.',
        ];
        yield 'too large' => [
            new DocumentTooLarge(70000),
            ['document'],
            'TOO_LARGE',
            'The document is at most 64 KB as JSON.',
        ];
    }

    /** @param list<string> $path */
    #[DataProvider('refusals')]
    public function testARefusalIsAUserError(DomainError $refusal, array $path, string $code, string $message): void
    {
        $answer = self::send(
            self::rawQuery(self::SAVE, '{"key": "Dashboard", "document": {}}'),
            [SavePreferences::class => StandIn::giving($refusal)],
        );

        self::assertSame(['data' => ['savePreferences' => [
            'preferences' => null,
            'userErrors' => [['path' => $path, 'code' => $code, 'message' => $message]],
        ]]], Responses::json($answer));
    }

    public function testTheKeyIsTheQueryAndTheDocumentIsAnswered(): void
    {
        $read = StandIn::giving(self::preferences('dashboard.wide', '{"options":{}}'));

        $answer = self::send(
            self::query('{ preferences(key: "dashboard.wide") { key document updatedAt } }'),
            [ReadPreferences::class => $read],
        );

        self::assertEquals(new PreferencesQuery('dashboard.wide'), $read->received());
        self::assertSame(
            '{"data":{"preferences":{"key":"dashboard.wide","document":{"options":{}},'
            . '"updatedAt":"2026-12-15T10:00:00.123Z"}}}',
            (string) $answer->getBody(),
        );
    }

    /** @return iterable<string, array{DomainError}> */
    public static function nothingToRead(): iterable
    {
        yield 'nothing saved' => [new NothingSaved('dashboard.wide')];
        yield 'no key' => [new InvalidKey('Dashboard')];
    }

    #[DataProvider('nothingToRead')]
    public function testNothingToReadIsNull(DomainError $nothing): void
    {
        $answer = self::send(
            self::query('{ preferences(key: "dashboard.wide") { key } }'),
            [ReadPreferences::class => StandIn::giving($nothing)],
        );

        self::assertSame(['data' => ['preferences' => null]], Responses::json($answer));
    }

    public function testAStoreThatIsDownIsAGraphQLError(): void
    {
        $answer = self::send(
            self::query('{ preferences(key: "dashboard.wide") { key } }'),
            [ReadPreferences::class => StandIn::giving(
                new BrokenPipe(new RuntimeException('down'), 'FindPreferences'),
            )],
        );

        self::assertSame(200, Responses::status($answer));
        $json = Responses::json($answer);
        self::assertIsArray($json);
        self::assertArrayHasKey('errors', $json);
    }

    public function testABodyThatIsNoGraphQLRequestIs400(): void
    {
        $answer = self::send(Requests::json('/graphql/admin', ['nothing' => 'here']), []);

        self::assertSame(400, Responses::status($answer));
        self::assertSame(
            ['errors' => [['message' => 'Expected a JSON body with a "query" string.']]],
            Responses::json($answer),
        );
    }

    public function testTheSubgraphGivesItsSchemaToTheGateway(): void
    {
        $json = Responses::json(self::send(self::query('{ _service { sdl } }'), []));

        self::assertIsArray($json);
        self::assertIsArray($json['data'] ?? null);
        self::assertIsArray($json['data']['_service'] ?? null);
        self::assertIsString($json['data']['_service']['sdl'] ?? null);
        self::assertStringContainsString('type Preferences', $json['data']['_service']['sdl']);
    }

    private static function query(string $query): ServerRequestInterface
    {
        return Requests::json('/graphql/admin', ['query' => $query]);
    }

    /**
     * A request with its variables written as JSON: decoded with objects as objects, so the body
     * sent has them exactly (PHP arrays would turn an empty object into a list).
     */
    private static function rawQuery(string $query, string $variables): ServerRequestInterface
    {
        return Requests::json('/graphql/admin', (object) [
            'query' => $query,
            'variables' => json_decode($variables),
        ]);
    }

    private static function preferences(string $key, string $json): Preferences
    {
        $valid = PreferencesKey::from($key);
        $document = PreferencesDocument::fromJson($json);
        if (!$valid instanceof PreferencesKey || !$document instanceof PreferencesDocument) {
            throw new LogicException("$key, $json: no preferences");
        }

        return new Preferences($valid, $document, new DateTimeImmutable('2026-12-15T10:00:00.123Z'));
    }

    /** @param array<class-string, StandIn> $standIns */
    private static function send(ServerRequestInterface $request, array $standIns): ResponseInterface
    {
        // the resolvers run the use cases through the container's Pipelines: the stand-ins go there
        $container = TestContainer::create([
            Pipelines::class => static fn (Container $c): Pipelines => new Pipelines($c)->with($standIns),
        ]);
        $endpoint = $container->get(Pipelines::class)->resolve(AdminGraphQLEndpoint::class);
        $answer = $endpoint($request);
        if (!$answer instanceof ResponseInterface) {
            throw new LogicException('The endpoint did not take the request');
        }

        return $answer;
    }
}
