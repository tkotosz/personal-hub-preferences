<?php

declare(strict_types=1);

namespace App\Domain;

use DateTimeImmutable;

/** A settings document of the owner's, under its key, and when it was last saved. */
final readonly class Preferences
{
    public function __construct(
        public PreferencesKey $key,
        public PreferencesDocument $document,
        public DateTimeImmutable $updatedAt,
    ) {
    }
}
