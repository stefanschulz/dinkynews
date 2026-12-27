<?php

/**
 * @package     TheLoom.Module
 * @subpackage  DinkyNews
 *
 * @copyright   Copyright (C) 2026 The Loom / Stefan Schulz. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 * @link        https://www.the-loom.de
 */

namespace TheLoom\Module\DinkyNews\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use TheLoom\Module\DinkyNews\Site\Helper\TextHelper;

final class TextHelperTest extends TestCase
{
    /**
     * Whole text (length 0): only the cleaning is under test.
     *
     * @return array<string, array{0: string, 1: string}>
     */
    public static function cleaningCases(): array
    {
        return [
            'plain text is untouched'       => ['Nur Text', 'Nur Text'],
            'entities and nbsp are decoded' => ['<p>Lorem&nbsp;ipsum &amp; &quot;dolor&quot;</p>', 'Lorem ipsum & "dolor"'],
            'inline tags do not split'      => ['<p><strong>Wort</strong>teil</p>', 'Wortteil'],
            'paragraphs are kept apart'     => ['<p>eins</p><p>zwei</p>', 'eins zwei'],
            'single shortcode is removed'   => ['<p>Text {gallery folder="x"} Ende</p>', 'Text Ende'],
        ];
    }

    #[DataProvider('cleaningCases')]
    public function testCleaning(string $html, string $expected): void
    {
        self::assertSame($expected, TextHelper::excerpt($html, 0));
    }

    public function testShortTextGetsNoEllipsis(): void
    {
        self::assertSame('Genau zehn', TextHelper::excerpt('<p>Genau zehn</p>', 10));
    }

    public function testCutsAtAWordBoundary(): void
    {
        self::assertSame('Lorem ipsum…', TextHelper::excerpt('Lorem ipsum dolor sit', 14));
    }

    public function testCutsInsideASingleLongWord(): void
    {
        self::assertSame('Donaudampf…', TextHelper::excerpt('Donaudampfschifffahrt', 10));
    }
}
