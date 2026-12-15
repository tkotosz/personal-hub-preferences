<?php

declare(strict_types=1);

namespace App\Infrastructure\InMemory;

use App\Domain\AllPreferences;
use App\Domain\Preferences;
use App\Domain\PreferencesKey;

/** The settings documents in memory: for the application tests. */
final class InMemoryPreferences implements AllPreferences
{
    /** @var array<string, Preferences> by key */
    private array $preferences = [];

    public function find(PreferencesKey $key): ?Preferences
    {
        return $this->preferences[$key->asString()] ?? null;
    }

    public function save(Preferences $preferences): void
    {
        $this->preferences[$preferences->key->asString()] = $preferences;
    }

    /** How many documents are kept. */
    public function count(): int
    {
        return count($this->preferences);
    }
}
