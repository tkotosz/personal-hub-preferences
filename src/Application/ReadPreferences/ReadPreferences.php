<?php

declare(strict_types=1);

namespace App\Application\ReadPreferences;

use App\Application\ReadPreferences\Component\CheckKey;
use App\Application\ReadPreferences\Component\FindPreferences;
use App\Application\ReadPreferences\Data\PreferencesQuery;
use App\Domain\InvalidKey;
use App\Domain\NothingSaved;
use App\Domain\Preferences;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** The use case that only reads: the document kept under a key. */
final readonly class ReadPreferences
{
    /** @return Pipeline<PreferencesQuery, Preferences, InvalidKey|NothingSaved|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(PreferencesQuery::class, 'Read preferences')
            ->pipe(CheckKey::class)
            ->pipe(FindPreferences::class);
    }
}
