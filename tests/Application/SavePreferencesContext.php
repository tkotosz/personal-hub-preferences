<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\SavePreferences\Data\PreferencesToSave;
use App\Application\SavePreferences\SavePreferences;
use App\Domain\DocumentNotAnObject;
use App\Domain\DocumentTooLarge;
use Behat\Behat\Context\Context;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

/** The steps of the SavePreferences use case (features/save_preferences.feature). */
final class SavePreferencesContext implements Context
{
    public function __construct(private readonly Pipelines $pipelines, private readonly LastResult $lastResult)
    {
    }

    #[When('/^the owner saves (\{.*\}|\[.*\]|".*"|\d+|null) under "([^"]*)"$/')]
    public function theOwnerSaves(string $document, string $key): void
    {
        $this->lastResult->value = $this->pipelines->run(
            SavePreferences::class,
            new PreferencesToSave($key, $document),
        );
    }

    #[When('/^the owner saves (\{.*\}) under a key of (\d+) characters$/')]
    public function theOwnerSavesUnderAKeyOf(string $document, int $length): void
    {
        $this->theOwnerSaves($document, str_repeat('a', $length));
    }

    #[When('/^the owner saves a document of (\d+) bytes under "([^"]*)"$/')]
    public function theOwnerSavesADocumentOf(int $bytes, string $key): void
    {
        // {"a":"…"}: 8 bytes around the text
        $this->theOwnerSaves('{"a":"' . str_repeat('x', $bytes - 8) . '"}', $key);
    }

    #[Then('the document is refused as no object')]
    public function theDocumentIsRefusedAsNoObject(): void
    {
        Assert::isInstanceOf($this->lastResult->value, DocumentNotAnObject::class);
    }

    #[Then('the document is refused as too large')]
    public function theDocumentIsRefusedAsTooLarge(): void
    {
        Assert::isInstanceOf($this->lastResult->value, DocumentTooLarge::class);
    }
}
