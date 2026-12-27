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
            'youtube pair goes with its id' => ['<p>Text {youtube}dQw4w9{/youtube} Ende</p>', 'Text Ende'],
            'gallery pair goes with path'   => ['<p>Text {gallery}reisen/2026{/gallery} Ende</p>', 'Text Ende'],
            'pair with attributes'          => ['<p>Text {gallery cards="4"}reisen{/gallery} Ende</p>', 'Text Ende'],
            'readable pair keeps its text'  => ['<p>{tip}Hinweis{/tip}</p>', 'Hinweis'],
            'only whole names are matched'  => ['<p>{videotipp}Lesbar{/videotipp}</p>', 'Lesbar'],
            'style and script bodies go'    => ['<style>.x{color:red}</style><script>var a=1;</script><p>Inhalt</p>', 'Inhalt'],
            'block elements split words'    => [
                '<table><tr><td>Eins</td><td>Zwei</td></tr></table><blockquote>Drei</blockquote>Vier<p>Fuenf</p>',
                'Eins Zwei Drei Vier Fuenf',
            ],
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

    /**
     * Characters whose last byte is one of the bytes of "–" or "—" (E2 80 93 94).
     *
     * @return array<string, array{0: string}>
     */
    public static function multibyteCases(): array
    {
        return array_map(
            static fn (string $char): array => [$char],
            ['Ó' => 'Ó', 'œ' => 'œ', 'Ā' => 'Ā', 'р' => 'р', 'Г' => 'Г', '😀' => '😀', '🎓' => '🎓', 'ß' => 'ß']
        );
    }

    #[DataProvider('multibyteCases')]
    public function testCutKeepsMultibyteCharactersIntact(string $char): void
    {
        $teaser = TextHelper::excerpt('<p>Alles bestanden ' . $char . ' und noch mehr Text dahinter</p>', 18);

        self::assertTrue(mb_check_encoding($teaser, 'UTF-8'));
        self::assertSame('Alles bestanden ' . $char . '…', $teaser);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function trailingPunctuationCases(): array
    {
        return [
            'en dash' => ['Satz – und mehr'],
            'em dash' => ['Satz — und mehr'],
            'hyphen'  => ['Satz - und mehr'],
            'comma'   => ['Satz, und mehr'],
            'period'  => ['Satz. Und mehr'],
        ];
    }

    #[DataProvider('trailingPunctuationCases')]
    public function testPunctuationBeforeTheEllipsisIsDropped(string $text): void
    {
        self::assertSame('Satz…', TextHelper::excerpt($text, 7));
    }
}
