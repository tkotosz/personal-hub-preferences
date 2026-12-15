<?php

declare(strict_types=1);

namespace App\Domain;

use RuntimeException;

/** Where the settings documents are kept, one per key. It can be down, as a database can: that throws. */
interface AllPreferences
{
    /**
     * The document kept under the key; null before the first save.
     *
     * @throws RuntimeException the store is down
     */
    public function find(PreferencesKey $key): ?Preferences;

    /**
     * Keeps the document under its key, replacing what was there.
     *
     * @throws RuntimeException the store is down
     */
    public function save(Preferences $preferences): void;
}
