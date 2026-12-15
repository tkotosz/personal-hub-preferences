<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain;

use App\Domain\DocumentNotAnObject;
use App\Domain\DocumentTooLarge;
use App\Domain\PreferencesDocument;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** A unit test of a value object's edges: the JSON texts the features don't spell out. */
final class PreferencesDocumentTest extends TestCase
{
    /** @return iterable<string, array{string}> */
    public static function documents(): iterable
    {
        yield 'spaces before the object' => ["\n  {\"a\": 1}"];
        yield 'an empty object' => ['{}'];
        yield 'objects inside' => ['{"a": {"b": {}}}'];
    }

    /** @return iterable<string, array{string}> */
    public static function notDocuments(): iterable
    {
        yield 'empty' => [''];
        yield 'an object not closed' => ['{"a": 1'];
        yield 'more after the object' => ['{"a": 1} {}'];
        yield 'a list of objects' => ['[{}]'];
        yield 'true' => ['true'];
    }

    #[DataProvider('documents')]
    public function testADocumentIsKeptAsWritten(string $json): void
    {
        $document = PreferencesDocument::fromJson($json);

        self::assertInstanceOf(PreferencesDocument::class, $document);
        self::assertSame($json, $document->asJson());
    }

    #[DataProvider('notDocuments')]
    public function testATextThatIsNoObjectIsRefused(string $json): void
    {
        self::assertEquals(new DocumentNotAnObject(), PreferencesDocument::fromJson($json));
    }

    public function testTheSizeIsCountedInBytes(): void
    {
        // "ő" is 2 bytes: 32,764 of them and {"a":""} make 65,536 bytes, one more makes 65,538
        self::assertInstanceOf(
            PreferencesDocument::class,
            PreferencesDocument::fromJson('{"a":"' . str_repeat('ő', 32764) . '"}'),
        );
        self::assertEquals(
            new DocumentTooLarge(65538),
            PreferencesDocument::fromJson('{"a":"' . str_repeat('ő', 32765) . '"}'),
        );
    }

    public function testDocumentsAreEqualWhenTheirTextIsTheSame(): void
    {
        $a = PreferencesDocument::fromJson('{"a": 1}');
        $alsoA = PreferencesDocument::fromJson('{"a": 1}');
        $spaced = PreferencesDocument::fromJson('{"a":1}');
        self::assertInstanceOf(PreferencesDocument::class, $a);
        self::assertInstanceOf(PreferencesDocument::class, $alsoA);
        self::assertInstanceOf(PreferencesDocument::class, $spaced);

        self::assertTrue($a->equals($alsoA));
        self::assertFalse($a->equals($spaced));
    }
}
