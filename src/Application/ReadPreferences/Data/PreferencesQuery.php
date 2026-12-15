<?php

declare(strict_types=1);

namespace App\Application\ReadPreferences\Data;

/** The query: the document kept under the key. */
final readonly class PreferencesQuery
{
    public function __construct(public string $key)
    {
    }
}
