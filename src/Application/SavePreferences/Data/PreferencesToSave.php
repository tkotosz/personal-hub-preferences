<?php

declare(strict_types=1);

namespace App\Application\SavePreferences\Data;

/** The command: a document to keep under a key, the document as JSON text. */
final readonly class PreferencesToSave
{
    public function __construct(public string $key, public string $document)
    {
    }
}
