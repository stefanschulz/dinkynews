<?php

/**
 * @package     TheLoom.Module
 * @subpackage  DinkyNews
 *
 * @copyright   Copyright (C) 2026 The Loom / Stefan Schulz. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 * @link        https://www.the-loom.de
 */

namespace TheLoom\Module\DinkyNews\Site\Helper;

/**
 * Plain PHP on purpose (no Joomla classes), so it can be unit-tested without a CMS.
 */
final class TextHelper
{
    /**
     * Turns article HTML into a plain-text teaser, cut at a word boundary.
     *
     * @param  string  $html    Article intro HTML.
     * @param  int     $length  Maximum number of characters; 0 keeps the whole text.
     *
     * @return string  Plain text, NOT html-escaped.
     */
    public static function excerpt(string $html, int $length): string
    {
        // Content plugin shortcodes ({gallery ...}, {loadposition ...}) are never run for
        // a teaser, so they would show up literally.
        $text = preg_replace('/\{\/?[a-z][^{}]*\}/i', ' ', $html) ?? $html;

        // Keep words apart that were only separated by a block tag.
        $text = preg_replace('/<(br|\/p|\/div|\/li|\/h[1-6])\b[^>]*>/i', ' ', $text) ?? $text;
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim(preg_replace('/[\s\x{00A0}]+/u', ' ', $text) ?? $text);

        if ($length <= 0 || mb_strlen($text) <= $length) {
            return $text;
        }

        $cut       = mb_substr($text, 0, $length + 1);
        $lastSpace = mb_strrpos($cut, ' ');
        $cut       = $lastSpace ? mb_substr($cut, 0, $lastSpace) : mb_substr($cut, 0, $length);

        // Not rtrim(): it works on bytes and would cut a multibyte character in half.
        return (preg_replace('/[\s,;:.\-–—]+$/u', '', $cut) ?? $cut) . '…';
    }
}
