<?php

declare(strict_types=1);

namespace App\Domain;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/** No document is kept under the key: none was saved yet. */
final readonly class NothingSaved implements DomainError
{
    #[NoThrow]
    public function __construct(public string $key)
    {
    }
}
