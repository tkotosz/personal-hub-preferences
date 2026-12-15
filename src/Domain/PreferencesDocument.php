<?php

declare(strict_types=1);

namespace App\Domain;

use Tkotosz\NoThrow\NoThrow;

/**
 * A settings document, as JSON text: a JSON object of at most 64 KB (65,536 bytes). Kept as it
 * came, so it is read back exactly as it was saved.
 */
final readonly class PreferencesDocument
{
    public const int MAX_BYTES = 65536;

    #[NoThrow]
    private function __construct(private string $json)
    {
    }

    /** The document, or why it is not one. */
    #[NoThrow]
    public static function fromJson(string $json): self|DocumentNotAnObject|DocumentTooLarge
    {
        if (strlen($json) > self::MAX_BYTES) {
            return new DocumentTooLarge(strlen($json));
        }
        // valid JSON that starts with `{` is an object
        // @phpstan-ignore noThrow.throws (json_validate throws a ValueError only for a depth below 1)
        if (!json_validate($json) || !str_starts_with(ltrim($json, " \t\n\r"), '{')) {
            return new DocumentNotAnObject();
        }

        return new self($json);
    }

    #[NoThrow]
    public function asJson(): string
    {
        return $this->json;
    }

    #[NoThrow]
    public function equals(self $other): bool
    {
        return $this->json === $other->json;
    }
}
