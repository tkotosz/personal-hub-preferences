<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\SavePreferences\Data\PreferencesToSave;
use App\Application\SavePreferences\SavePreferences;
use App\Domain\InvalidKey;
use App\Domain\Preferences;
use App\Domain\PreferencesKey;
use App\Infrastructure\InMemory\InMemoryPreferences;
use App\Tests\TestClock;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Safe\DateTimeImmutable;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

/**
 * Steps more than one feature uses: the time, documents saved before the scenario's use case, what
 * is kept, and a refused key. A document is written in the steps as its JSON text.
 */
final class PreferencesContext implements Context
{
    public function __construct(
        private readonly Pipelines $pipelines,
        private readonly InMemoryPreferences $preferences,
        private readonly TestClock $clock,
        private readonly LastResult $lastResult,
    ) {
    }

    #[Given('/^it is (\d{4}-\d\d-\d\d \d\d:\d\d)$/')]
    public function itIs(string $time): void
    {
        $this->clock->setTo(new DateTimeImmutable($time . 'Z'));
    }

    #[Given('/^the owner saved (\{.*\}) under "([^"]*)"$/')]
    public function theOwnerSaved(string $document, string $key): void
    {
        $saved = $this->pipelines->run(SavePreferences::class, new PreferencesToSave($key, $document));
        Assert::isInstanceOf($saved, Preferences::class);
    }

    #[Then('/^(\{.*\}) is kept under "([^"]*)"$/')]
    public function isKeptUnder(string $document, string $key): void
    {
        Assert::same($this->kept($key)->document->asJson(), $document);
    }

    #[Then('/^(\{.*\}) is kept under "([^"]*)", saved at (.+)$/')]
    public function isKeptUnderSavedAt(string $document, string $key, string $time): void
    {
        $kept = $this->kept($key);
        Assert::same($kept->document->asJson(), $document);
        Assert::eq($kept->updatedAt, new DateTimeImmutable($time . 'Z'));
    }

    #[Then(':count document is kept')]
    public function documentsAreKept(int $count): void
    {
        Assert::same($this->preferences->count(), $count);
    }

    #[Then('nothing is kept')]
    public function nothingIsKept(): void
    {
        Assert::same($this->preferences->count(), 0);
    }

    #[Then('the key is refused')]
    public function theKeyIsRefused(): void
    {
        Assert::isInstanceOf($this->lastResult->value, InvalidKey::class);
    }

    private function kept(string $key): Preferences
    {
        $valid = PreferencesKey::from($key);
        Assert::isInstanceOf($valid, PreferencesKey::class);
        $kept = $this->preferences->find($valid);
        Assert::notNull($kept, "nothing is kept under $key");

        return $kept;
    }
}
