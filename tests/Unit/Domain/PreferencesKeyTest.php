<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain;

use App\Domain\InvalidKey;
use App\Domain\PreferencesKey;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** A unit test of a value object's edges: what the features don't spell out character by character. */
final class PreferencesKeyTest extends TestCase
{
    /** @return iterable<string, array{string}> */
    public static function keys(): iterable
    {
        yield 'one character' => ['a'];
        yield 'digits, dots and hyphens' => ['dashboard.phone-2'];
        yield 'only a dot' => ['.'];
    }

    /** @return iterable<string, array{string}> */
    public static function notKeys(): iterable
    {
        yield 'a newline at the end' => ["dashboard\n"];
        yield 'a letter with an accent' => ['beállítás'];
        yield 'a slash' => ['dashboard/phone'];
    }

    #[DataProvider('keys')]
    public function testAKeyIsKeptAsWritten(string $key): void
    {
        $valid = PreferencesKey::from($key);

        self::assertInstanceOf(PreferencesKey::class, $valid);
        self::assertSame($key, $valid->asString());
    }

    #[DataProvider('notKeys')]
    public function testATextThatIsNoKeyIsRefused(string $key): void
    {
        self::assertEquals(new InvalidKey($key), PreferencesKey::from($key));
    }

    public function testKeysAreEqualWhenTheyAreTheSame(): void
    {
        $a = PreferencesKey::from('a');
        $alsoA = PreferencesKey::from('a');
        $b = PreferencesKey::from('b');
        self::assertInstanceOf(PreferencesKey::class, $a);
        self::assertInstanceOf(PreferencesKey::class, $alsoA);
        self::assertInstanceOf(PreferencesKey::class, $b);

        self::assertTrue($a->equals($alsoA));
        self::assertFalse($a->equals($b));
    }
}
