<?php

declare(strict_types=1);

namespace App\Presentation\Http\GraphQL;

use App\Application\ReadPreferences\Data\PreferencesQuery;
use App\Application\ReadPreferences\ReadPreferences;
use App\Application\SavePreferences\Data\PreferencesToSave;
use App\Application\SavePreferences\SavePreferences;
use App\Domain\DocumentNotAnObject;
use App\Domain\DocumentTooLarge;
use App\Domain\InvalidKey;
use App\Domain\NothingSaved;
use App\Domain\Preferences;
use DateTimeZone;
use RuntimeException;
use Tkotosz\GraphQLFederation\Subgraph;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipelines;

use function Safe\file_get_contents;
use function Safe\json_decode;
use function Safe\json_encode;

/**
 * The admin GraphQL subgraph (`schema/admin.graphql`, a Federation v2 subgraph): each field
 * resolved by running a use case. Expected problems come back as `userErrors`; a store that is down
 * (a `BrokenPipe`) is a GraphQL error, as the conventions say.
 *
 * A document goes in and out as JSON objects, never as PHP arrays: a document given in the
 * variables arrives with its objects as `stdClass` (`ReadGraphQLRequest`), and one read back is
 * decoded the same way, so an empty object stays `{}` and never turns into `[]`.
 */
final class AdminSubgraph
{
    private ?Subgraph $subgraph = null;

    public function __construct(private readonly Pipelines $pipelines)
    {
    }

    public function subgraph(): Subgraph
    {
        return $this->subgraph ??= new Subgraph(
            sdl: file_get_contents(dirname(__DIR__, 4) . '/schema/admin.graphql'),
            resolvers: [
                'Query.preferences' => fn (mixed $root, array $args): ?array => $this->read($args),
                'Mutation.savePreferences' => fn (mixed $root, array $args): array => $this->save($args),
            ],
        );
    }

    /**
     * @param array<string, mixed> $args
     * @return array<string, mixed>|null
     */
    private function read(array $args): ?array
    {
        $key = is_string($args['key'] ?? null) ? $args['key'] : '';
        $preferences = $this->pipelines->run(ReadPreferences::class, new PreferencesQuery($key));

        return match (true) {
            $preferences instanceof Preferences => self::preferences($preferences),
            // nothing is kept under a key that is no key either
            $preferences instanceof InvalidKey, $preferences instanceof NothingSaved => null,
            $preferences instanceof BrokenPipe => throw new RuntimeException(
                'The preferences could not be read',
                0,
                $preferences->exception,
            ),
        };
    }

    /**
     * @param array<string, mixed> $args
     * @return array<string, mixed>
     */
    private function save(array $args): array
    {
        $key = is_string($args['key'] ?? null) ? $args['key'] : '';
        $saved = $this->pipelines->run(
            SavePreferences::class,
            new PreferencesToSave($key, self::json($args['document'] ?? null)),
        );

        return match (true) {
            $saved instanceof Preferences => ['preferences' => self::preferences($saved), 'userErrors' => []],
            $saved instanceof InvalidKey => self::refused(
                'key',
                'INVALID_KEY',
                'A key is 1 to 64 characters: a-z, 0-9, dot and hyphen.',
            ),
            $saved instanceof DocumentNotAnObject => self::refused(
                'document',
                'NOT_AN_OBJECT',
                'The document is a JSON object.',
            ),
            $saved instanceof DocumentTooLarge => self::refused(
                'document',
                'TOO_LARGE',
                'The document is at most 64 KB as JSON.',
            ),
            $saved instanceof BrokenPipe => throw new RuntimeException(
                'The preferences could not be saved',
                0,
                $saved->exception,
            ),
        };
    }

    /**
     * The document as JSON text. An empty PHP array is the empty object written in the query itself
     * (`document: {}`), where GraphQL gives objects as arrays; a list is written as a list and the
     * use case refuses it.
     */
    private static function json(mixed $document): string
    {
        return $document === [] ? '{}' : json_encode(
            $document,
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION,
        );
    }

    /** @return array<string, mixed> */
    private static function preferences(Preferences $preferences): array
    {
        return [
            'key' => $preferences->key->asString(),
            'document' => json_decode($preferences->document->asJson()),
            'updatedAt' => $preferences->updatedAt->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:s.v\Z'),
        ];
    }

    /** @return array<string, mixed> */
    private static function refused(string $argument, string $code, string $message): array
    {
        return [
            'preferences' => null,
            'userErrors' => [['path' => [$argument], 'code' => $code, 'message' => $message]],
        ];
    }
}
