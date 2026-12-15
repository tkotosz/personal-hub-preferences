<?php

declare(strict_types=1);

namespace App\Application\ReadPreferences\Component;

use App\Application\ReadPreferences\Data\PreferencesQuery;
use App\Domain\InvalidKey;
use App\Domain\PreferencesKey;
use Tkotosz\NoThrow\NoThrow;

/** The key checked: nothing is ever kept under a key that is no key. */
final readonly class CheckKey
{
    #[NoThrow]
    public function __invoke(PreferencesQuery $query): PreferencesKey|InvalidKey
    {
        return PreferencesKey::from($query->key);
    }
}
