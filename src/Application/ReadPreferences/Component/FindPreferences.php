<?php

declare(strict_types=1);

namespace App\Application\ReadPreferences\Component;

use App\Domain\AllPreferences;
use App\Domain\NothingSaved;
use App\Domain\Preferences;
use App\Domain\PreferencesKey;

/** The document kept under the key, or none yet. The store can be down: that throws. */
final readonly class FindPreferences
{
    public function __construct(private AllPreferences $preferences)
    {
    }

    public function __invoke(PreferencesKey $key): Preferences|NothingSaved
    {
        return $this->preferences->find($key) ?? new NothingSaved($key->asString());
    }
}
