<?php

declare(strict_types=1);

namespace App\Domain;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/** A document larger than 64 KB as JSON. */
final readonly class DocumentTooLarge implements DomainError
{
    #[NoThrow]
    public function __construct(public int $bytes)
    {
    }
}
