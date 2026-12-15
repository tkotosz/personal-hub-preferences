<?php

declare(strict_types=1);

namespace App\Application\SavePreferences;

use App\Application\SavePreferences\Component\CheckPreferences;
use App\Application\SavePreferences\Component\KeepPreferences;
use App\Application\SavePreferences\Data\PreferencesToSave;
use App\Domain\DocumentNotAnObject;
use App\Domain\DocumentTooLarge;
use App\Domain\InvalidKey;
use App\Domain\Preferences;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** The use case: a key and a document checked, the document kept under the key, replacing what was there. */
final readonly class SavePreferences
{
    /** @return Pipeline<PreferencesToSave, Preferences, InvalidKey|DocumentNotAnObject|DocumentTooLarge|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(PreferencesToSave::class, 'Save preferences')
            ->pipe(CheckPreferences::class)
            ->pipe(KeepPreferences::class);
    }
}
