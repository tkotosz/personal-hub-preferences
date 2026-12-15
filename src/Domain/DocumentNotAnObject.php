<?php

declare(strict_types=1);

namespace App\Domain;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/** A document that is no JSON object: a list, a string, a number, true, false or null, or no JSON at all. */
final readonly class DocumentNotAnObject implements DomainError
{
    #[NoThrow]
    public function __construct()
    {
    }
}
