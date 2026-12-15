<?php

declare(strict_types=1);

namespace App\Domain;

use Tkotosz\NoThrow\NoThrow;

/** The name a settings document is kept under, such as `dashboard.phone`: 1 to 64 characters, a-z, 0-9, dot and hyphen. */
final readonly class PreferencesKey
{
    public const int MAX = 64;

    #[NoThrow]
    private function __construct(private string $key)
    {
    }

    /** The key, or why it is not one. */
    #[NoThrow]
    public static function from(string $key): self|InvalidKey
    {
        $length = strlen($key);
        $allowed = strspn($key, 'abcdefghijklmnopqrstuvwxyz0123456789.-');

        return $length >= 1 && $length <= self::MAX && $allowed === $length ? new self($key) : new InvalidKey($key);
    }

    #[NoThrow]
    public function asString(): string
    {
        return $this->key;
    }

    #[NoThrow]
    public function equals(self $other): bool
    {
        return $this->key === $other->key;
    }
}
