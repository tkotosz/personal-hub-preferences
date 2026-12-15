<?php

declare(strict_types=1);

namespace App\Application\SavePreferences\Data;

use App\Domain\PreferencesDocument;
use App\Domain\PreferencesKey;
use Tkotosz\NoThrow\NoThrow;

/** A key and a document that passed the checks, to be kept. */
final readonly class CheckedPreferences
{
    #[NoThrow]
    public function __construct(public PreferencesKey $key, public PreferencesDocument $document)
    {
    }
}
