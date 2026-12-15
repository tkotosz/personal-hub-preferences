<?php

declare(strict_types=1);

namespace App\Domain;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/** A key that is no key: empty, longer than 64 characters, or with a character other than a-z, 0-9, dot and hyphen. */
final readonly class InvalidKey implements DomainError
{
    #[NoThrow]
    public function __construct(public string $key)
    {
    }
}
