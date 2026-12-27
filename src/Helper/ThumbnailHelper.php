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

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Image\Image;
use Joomla\CMS\Uri\Uri;
use Joomla\Filesystem\Folder;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Finds an article's lead image and scales it into a bounding box (no cropping).
 *
 * Thumbnails are named after a hash of version, source path, source mtime and box size. A changed
 * source image or a changed module size therefore yields a new file on its own, and
 * module instances with the same box share their thumbnails.
 */
final class ThumbnailHelper
{
    /** Relative to JPATH_ROOT. Outside the extension's own media folder, so an update never wipes it. */
    public const CACHE_FOLDER = 'media/cache/mod_dinkynews';

    /** Part of the file name. Raise it when thumbnails change, so existing ones are made anew. */
    private const THUMBNAIL_VERSION = 2;

    /** EXIF orientation => counter-clockwise rotation that turns the image upright. */
    private const ROTATIONS = [3 => 180, 4 => 180, 5 => -90, 6 => -90, 7 => 90, 8 => 90];

    /** EXIF orientations that are mirrored left to right once rotated. */
    private const MIRRORED = [2, 4, 5, 7];

    /** Output formats: file extension and quality, for PNG the compression level. */
    private const FORMATS = [
        IMAGETYPE_WEBP => ['.webp', 80],
        IMAGETYPE_JPEG => ['.jpg', 82],
        IMAGETYPE_PNG  => ['.png', 6],
    ];

    public function __construct(private readonly int $maxWidth, private readonly int $maxHeight)
    {
    }

    /**
     * @param  object  $article  Row from com_content's ArticlesModel (images, introtext, fulltext, params, title).
     *
     * @return array{src: string, alt: string, width: int, height: int}|null
     */
    public function forArticle(object $article): ?array
    {
        foreach ($this->candidates($article) as [$source, $alt]) {
            $image = $this->thumbnail($source);

            if ($image !== null) {
                $image['alt'] = $alt !== '' ? $alt : (string) $article->title;

                return $image;
            }
        }

        return null;
    }

    /**
     * Intro image, then full-article image, then every <img> in the text.
     *
     * @return \Generator<array{0: string, 1: string}>  Source URL and alt text; the alt may be empty.
     */
    private function candidates(object $article): \Generator
    {
        $images = json_decode((string) ($article->images ?? ''), true) ?: [];

        // With "show unauthorised links" on, articles are listed for visitors who may only see
        // their intro. Nothing from the protected part may show up then.
        $full = (bool) $article->params->get('access-view');

        foreach ($full ? ['intro', 'fulltext'] : ['intro'] as $kind) {
            if (!empty($images['image_' . $kind])) {
                yield [(string) $images['image_' . $kind], (string) ($images['image_' . $kind . '_alt'] ?? '')];
            }
        }

        yield from $this->imagesInText(($article->introtext ?? '') . ($full ? $article->fulltext ?? '' : ''));
    }

    /**
     * @return \Generator<array{0: string, 1: string}>
     */
    private function imagesInText(string $html): \Generator
    {
        if (stripos($html, '<img') === false) {
            return;
        }

        // A real parser: attributes may be unquoted or contain ">", and images inside
        // comments do not count.
        $dom      = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8"><div>' . $html . '</div>');
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        foreach ($dom->getElementsByTagName('img') as $img) {
            $src = trim($img->getAttribute('src'));

            // Lazy loaders keep the real address in data-src, with src empty or a placeholder.
            if ($src === '' || stripos($src, 'data:') === 0) {
                $src = trim($img->getAttribute('data-src')) ?: $src;
            }

            if ($src !== '') {
                yield [$src, $img->getAttribute('alt')];
            }
        }
    }

    /**
     * @return array{src: string, width: int, height: int}|null  width/height are 0 when unknown;
     *                                                           null if the local file is missing.
     */
    private function thumbnail(string $source): ?array
    {
        // Media-manager values carry a "#joomlaImage://..." fragment.
        $url      = HTMLHelper::cleanImageURL($source)->url;
        $original = ['src' => $url, 'width' => 0, 'height' => 0];
        $path     = $this->localPath($url);

        if ($path === false) {
            return null;
        }

        if ($path === null) {
            // Remote or outside the Joomla root: link it as it is, never fetch it.
            return $original;
        }

        $relative        = ltrim(str_replace('\\', '/', substr($path, \strlen((string) realpath(JPATH_ROOT)))), '/');
        $original['src'] = Uri::root(true) . '/' . implode('/', array_map('rawurlencode', explode('/', $relative)));
        $size            = @getimagesize($path);

        if (!$size) {
            return $original;
        }

        // Browsers show the original turned upright, so its width and height swap as well.
        $orientation = $this->orientation($path, $size[2]);
        $sideways    = $orientation >= 5 && $orientation <= 8;

        [$original['width'], $original['height']] = $sideways ? [$size[1], $size[0]] : $size;

        if ($original['width'] <= $this->maxWidth && $original['height'] <= $this->maxHeight) {
            // Small enough already; Image::resize() would scale it UP into the box.
            return $original;
        }

        $webp = \defined('IMG_WEBP') && (imagetypes() & IMG_WEBP);

        // Without WebP only photos become JPEGs: everything else may be transparent, and JPEG
        // would turn that black.
        $type = $webp ? IMAGETYPE_WEBP : ($size[2] === IMAGETYPE_JPEG ? IMAGETYPE_JPEG : IMAGETYPE_PNG);
        $name = md5(self::THUMBNAIL_VERSION . '|' . $path . '|' . filemtime($path) . '|' . $this->maxWidth . 'x' . $this->maxHeight)
            . self::FORMATS[$type][0];
        $file = JPATH_ROOT . '/' . self::CACHE_FOLDER . '/' . $name;

        // An empty file is left over from a failed write and counts as missing.
        if (!is_file($file) || !filesize($file)) {
            if (!$this->hasMemoryFor($size[0], $size[1], $size[2])) {
                return $original;
            }

            try {
                Folder::create(\dirname($file));

                $image = (new Image($path))->resize(
                    $sideways ? $this->maxHeight : $this->maxWidth,
                    $sideways ? $this->maxWidth : $this->maxHeight,
                    true,
                    Image::SCALE_INSIDE
                );

                if (!$this->write($this->upright($image, $orientation), $file, $type)) {
                    return $original;
                }
            } catch (\Throwable) {
                return $original;
            }
        }

        $thumbSize = @getimagesize($file);

        if (!$thumbSize) {
            return $original;
        }

        return [
            'src'    => Uri::root(true) . '/' . self::CACHE_FOLDER . '/' . $name,
            'width'  => $thumbSize[0],
            'height' => $thumbSize[1],
        ];
    }

    /**
     * Writes to a temporary file first and renames it, so an aborted write or a full disk
     * never leaves a broken thumbnail behind, and no visitor is served a half-written one.
     */
    private function write(Image $image, string $file, int $type): bool
    {
        $temporary = $file . '.' . bin2hex(random_bytes(6)) . '.tmp';

        try {
            return @$image->toFile($temporary, $type, ['quality' => self::FORMATS[$type][1]])
                && filesize($temporary)
                && @rename($temporary, $file);
        } finally {
            if (is_file($temporary)) {
                @unlink($temporary);
            }
        }
    }

    /**
     * EXIF orientation of a JPEG (1 to 8); 1 = upright, also without the exif extension.
     */
    private function orientation(string $path, int $type): int
    {
        if ($type !== IMAGETYPE_JPEG || !\function_exists('exif_read_data')) {
            return 1;
        }

        $exif = @exif_read_data($path, 'IFD0');

        return (int) ($exif['Orientation'] ?? 1);
    }

    /**
     * GD ignores the EXIF orientation and does not write it to the thumbnail.
     */
    private function upright(Image $image, int $orientation): Image
    {
        if (isset(self::ROTATIONS[$orientation])) {
            $image = $image->rotate(self::ROTATIONS[$orientation]);
        }

        return \in_array($orientation, self::MIRRORED, true) ? $image->flip(IMG_FLIP_HORIZONTAL) : $image;
    }

    /**
     * Whether GD can load and scale the image within memory_limit. Running out of memory is
     * a fatal error no catch block sees, and it would hit every page showing the module.
     *
     * Measured with bundled GD: 4.1 bytes per pixel, 8.1 for PNG, which is decoded into a
     * second buffer first.
     */
    private function hasMemoryFor(int $width, int $height, int $type): bool
    {
        $limit = ini_parse_quantity((string) \ini_get('memory_limit'));

        if ($limit <= 0) {
            return true;
        }

        $pixels = $width * $height;
        $source = $pixels * ($type === IMAGETYPE_PNG ? 9 : 4.5);
        $target = min($pixels, $this->maxWidth * $this->maxHeight) * 4.5;

        // Not memory_get_usage(true): that includes free memory kept from the previous image.
        return memory_get_usage() + $source + $target < $limit;
    }

    /**
     * Absolute path of a site-local image, null for remote URLs and anything that resolves
     * outside the Joomla root, false if the file does not exist.
     */
    private function localPath(string $url): string|false|null
    {
        $url  = (string) preg_replace('/[?#].*$/', '', trim($url));
        $base = Uri::root(true) . '/';

        // Own host, whatever the scheme: articles may still say http after a move to https.
        if (preg_match('#^(?:https?:)?//([^/]+)(/.*)$#i', $url, $m)) {
            $host = Uri::getInstance(Uri::root())->toString(['host', 'port']);

            if (strcasecmp($m[1], $host) !== 0 || !str_starts_with($m[2], $base)) {
                return null;
            }

            $url = $m[2];
        }

        // Joomla in a subfolder: "/images/..." may be a file of another application.
        $outside = false;

        if ($base !== '/' && str_starts_with($url, '/') && !str_starts_with($url, '//')) {
            $outside = !str_starts_with($url, $base);
            $url     = $outside ? $url : substr($url, \strlen($base));
        }

        if ($url === '' || preg_match('#^([a-z][a-z0-9+.-]*:|//)#i', $url)) {
            return null;
        }

        $path = realpath(JPATH_ROOT . '/' . ltrim(rawurldecode($url), '/'));
        $root = realpath(JPATH_ROOT);

        if ($path === false || !is_file($path)) {
            return $outside ? null : false;
        }

        if ($root === false || !str_starts_with($path, $root . DIRECTORY_SEPARATOR)) {
            return null;
        }

        return $path;
    }
}
