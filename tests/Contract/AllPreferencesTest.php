<?php

declare(strict_types=1);

namespace App\Tests\Contract;

use App\Domain\AllPreferences;
use App\Domain\Preferences;
use App\Domain\PreferencesDocument;
use App\Domain\PreferencesKey;
use App\Infrastructure\InMemory\InMemoryPreferences;
use App\Infrastructure\Postgres\Connection;
use App\Infrastructure\Postgres\PostgresPreferences;
use Closure;
use LogicException;
use PDO;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Safe\DateTimeImmutable;
use Turnout\Database\Migrations;

/**
 * A contract test: the same cases for the in-memory documents the application tests use and the
 * PostgreSQL ones the service runs on. PostgreSQL runs when `TEST_DATABASE_URL` is set (`make test`
 * sets it to the service's own database): each case in a schema of its own, dropped after it.
 */
final class AllPreferencesTest extends TestCase
{
    private static ?PDO $pdo = null;

    /** @return iterable<string, array{Closure(): AllPreferences}> */
    public static function adapters(): iterable
    {
        yield 'in memory' => [static fn (): InMemoryPreferences => new InMemoryPreferences()];
        yield 'PostgreSQL' => [static fn (): PostgresPreferences => self::postgres()];
    }

    protected function tearDown(): void
    {
        if (self::$pdo !== null) {
            self::$pdo->exec('DROP SCHEMA IF EXISTS contract_test CASCADE');
            self::$pdo = null;
        }
    }

    /** @param Closure(): AllPreferences $adapter */
    #[DataProvider('adapters')]
    public function testNothingIsFoundBeforeTheFirstSave(Closure $adapter): void
    {
        self::assertNull($adapter()->find(self::key('dashboard.phone')));
    }

    /** @param Closure(): AllPreferences $adapter */
    #[DataProvider('adapters')]
    public function testADocumentIsReadBackExactlyAsSaved(Closure $adapter): void
    {
        $preferences = $adapter();
        $json = "{ \"widgets\" : [ ], \"options\": {}, \"name\": \"ő\" }";
        $preferences->save(self::preferences('dashboard.phone', $json, '2026-12-15T10:00:00.123456Z'));

        $found = $preferences->find(self::key('dashboard.phone'));

        self::assertNotNull($found);
        self::assertSame('dashboard.phone', $found->key->asString());
        self::assertSame($json, $found->document->asJson());
        self::assertSame('2026-12-15T10:00:00.123456', $found->updatedAt->format('Y-m-d\TH:i:s.u'));
    }

    /** @param Closure(): AllPreferences $adapter */
    #[DataProvider('adapters')]
    public function testSavingAgainReplacesTheDocumentAndTheTime(Closure $adapter): void
    {
        $preferences = $adapter();
        $preferences->save(self::preferences('dashboard.phone', '{"a": 1}', '2026-12-15T10:00:00Z'));
        $preferences->save(self::preferences('dashboard.wide', '{"c": 3}', '2026-12-15T10:30:00Z'));
        $preferences->save(self::preferences('dashboard.phone', '{"b": 2}', '2026-12-15T11:00:00Z'));

        $phone = $preferences->find(self::key('dashboard.phone'));
        $wide = $preferences->find(self::key('dashboard.wide'));

        self::assertSame('{"b": 2}', $phone?->document->asJson());
        self::assertSame('2026-12-15T11:00:00', $phone->updatedAt->format('Y-m-d\TH:i:s'));
        self::assertSame('{"c": 3}', $wide?->document->asJson());
    }

    private static function key(string $key): PreferencesKey
    {
        $valid = PreferencesKey::from($key);

        return $valid instanceof PreferencesKey ? $valid : throw new LogicException("$key is no key");
    }

    private static function preferences(string $key, string $json, string $at): Preferences
    {
        $document = PreferencesDocument::fromJson($json);
        if (!$document instanceof PreferencesDocument) {
            throw new LogicException("$json is no document");
        }

        return new Preferences(self::key($key), $document, new DateTimeImmutable($at));
    }

    private static function postgres(): PostgresPreferences
    {
        $url = getenv('TEST_DATABASE_URL');
        if (!is_string($url) || $url === '') {
            self::markTestSkipped('No PostgreSQL: set TEST_DATABASE_URL');
        }
        self::$pdo = Connection::fromUrl($url);
        self::$pdo->exec(
            'DROP SCHEMA IF EXISTS contract_test CASCADE; CREATE SCHEMA contract_test; '
            . 'SET search_path TO contract_test',
        );
        new Migrations(self::$pdo, dirname(__DIR__, 2) . '/migrations')->run();

        return new PostgresPreferences(self::$pdo);
    }
}
