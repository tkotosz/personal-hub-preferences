<?php

declare(strict_types=1);

namespace App\Application\SavePreferences\Component;

use App\Application\SavePreferences\Data\CheckedPreferences;
use App\Domain\AllPreferences;
use App\Domain\Preferences;
use Psr\Clock\ClockInterface;

/** The document kept under its key, saved now. The store can be down: that throws. */
final readonly class KeepPreferences
{
    public function __construct(private AllPreferences $preferences, private ClockInterface $clock)
    {
    }

    public function __invoke(CheckedPreferences $checked): Preferences
    {
        $preferences = new Preferences($checked->key, $checked->document, $this->clock->now());
        $this->preferences->save($preferences);

        return $preferences;
    }
}
