<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\ReadPreferences\Data\PreferencesQuery;
use App\Application\ReadPreferences\ReadPreferences;
use App\Domain\NothingSaved;
use App\Domain\Preferences;
use Behat\Behat\Context\Context;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

/** The steps of the ReadPreferences use case (features/read_preferences.feature). */
final class ReadPreferencesContext implements Context
{
    public function __construct(private readonly Pipelines $pipelines, private readonly LastResult $lastResult)
    {
    }

    #[When('the owner reads :key')]
    public function theOwnerReads(string $key): void
    {
        $this->lastResult->value = $this->pipelines->run(ReadPreferences::class, new PreferencesQuery($key));
    }

    #[Then('/^the owner gets (\{.*\})$/')]
    public function theOwnerGets(string $document): void
    {
        $preferences = $this->lastResult->value;
        Assert::isInstanceOf($preferences, Preferences::class);
        Assert::same($preferences->document->asJson(), $document);
    }

    #[Then('there is nothing to read')]
    public function thereIsNothingToRead(): void
    {
        Assert::isInstanceOf($this->lastResult->value, NothingSaved::class);
    }
}
