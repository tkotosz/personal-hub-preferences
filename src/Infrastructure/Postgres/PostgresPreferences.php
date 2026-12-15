<?php

declare(strict_types=1);

namespace App\Infrastructure\Postgres;

use App\Domain\AllPreferences;
use App\Domain\Preferences;
use App\Domain\PreferencesDocument;
use App\Domain\PreferencesKey;
use DateTimeImmutable;
use DateTimeZone;
use PDO;
use PDOException;
use RuntimeException;

/** The settings documents in the service's PostgreSQL database (`migrations/001-preferences.sql`). */
final readonly class PostgresPreferences implements AllPreferences
{
    /** how a time is written to the database: UTC, microseconds */
    private const string TIME = 'Y-m-d H:i:s.uP';

    /** how a time is read back: PostgreSQL's to_char() pattern, and PHP's for it */
    private const string TEXT = "'YYYY-MM-DD\"T\"HH24:MI:SS.US\"Z\"'";
    private const string READ = 'Y-m-d\TH:i:s.u\Z';

    public function __construct(private PDO $pdo)
    {
    }

    public function find(PreferencesKey $key): ?Preferences
    {
        try {
            $select = $this->pdo->prepare(
                "SELECT key, document::text AS document, to_char(updated_at AT TIME ZONE 'UTC', " . self::TEXT
                . ') AS updated_at FROM preferences WHERE key = ?',
            );
            $select->execute([$key->asString()]);
            $row = $select->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $exception) {
            throw new RuntimeException('The preferences could not be read: ' . $exception->getMessage(), 0, $exception);
        }

        return is_array($row) ? self::preferences($row) : null;
    }

    public function save(Preferences $preferences): void
    {
        try {
            $this->pdo->prepare(
                'INSERT INTO preferences (key, document, updated_at) VALUES (?, ?, ?) ON CONFLICT (key) DO UPDATE '
                . 'SET document = EXCLUDED.document, updated_at = EXCLUDED.updated_at',
            )->execute([
                $preferences->key->asString(),
                $preferences->document->asJson(),
                $preferences->updatedAt->format(self::TIME),
            ]);
        } catch (PDOException $exception) {
            throw new RuntimeException(
                'The preferences could not be saved: ' . $exception->getMessage(),
                0,
                $exception,
            );
        }
    }

    /** @param array<array-key, mixed> $row */
    private static function preferences(array $row): Preferences
    {
        $key = PreferencesKey::from(is_string($row['key'] ?? null) ? $row['key'] : '');
        $document = PreferencesDocument::fromJson(is_string($row['document'] ?? null) ? $row['document'] : '');
        $updatedAt = is_string($row['updated_at'] ?? null)
            ? DateTimeImmutable::createFromFormat(self::READ, $row['updated_at'], new DateTimeZone('UTC'))
            : false;
        if (!$key instanceof PreferencesKey || !$document instanceof PreferencesDocument || $updatedAt === false) {
            throw new RuntimeException('A stored document is not a settings document');
        }

        return new Preferences($key, $document, $updatedAt);
    }
}
