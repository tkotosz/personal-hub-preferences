<?php

declare(strict_types=1);

namespace App\Application\SavePreferences\Component;

use App\Application\SavePreferences\Data\CheckedPreferences;
use App\Application\SavePreferences\Data\PreferencesToSave;
use App\Domain\DocumentNotAnObject;
use App\Domain\DocumentTooLarge;
use App\Domain\InvalidKey;
use App\Domain\PreferencesDocument;
use App\Domain\PreferencesKey;
use Tkotosz\NoThrow\NoThrow;

/** The key checked, then the document: both valid, or the first reason they are not. */
final readonly class CheckPreferences
{
    #[NoThrow]
    public function __invoke(
        PreferencesToSave $command,
    ): CheckedPreferences|InvalidKey|DocumentNotAnObject|DocumentTooLarge {
        $key = PreferencesKey::from($command->key);
        if ($key instanceof InvalidKey) {
            return $key;
        }
        $document = PreferencesDocument::fromJson($command->document);

        return $document instanceof PreferencesDocument ? new CheckedPreferences($key, $document) : $document;
    }
}
