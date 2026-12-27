<?php

/**
 * DinkyNews build script.
 *
 * Zips the module (manifest at the archive root) into
 * .releases/mod_dinkynews-<version>.zip, and writes the sha hashes + update.xml
 * next to it. .releases/ accumulates across versions (nothing in it is ever
 * deleted). Version is the repo-root VERSION file; the build aborts if the
 * manifest has drifted from it (run composer set-version).
 *
 * @copyright  Copyright (C) 2026 The Loom / Stefan Schulz. All rights reserved.
 * @license    GNU General Public License version 3 or later; see LICENSE.txt
 */

declare(strict_types=1);

$root     = __DIR__;
$releases = $root . '/.releases';

@mkdir($releases, 0755, true);

/**
 * What the installer needs and nothing else. The module lives at the repo root
 * next to its tooling (composer.json, build files, .doc/, .docker/), so the
 * package is an explicit allow-list rather than "everything minus excludes".
 */
$files   = ['mod_dinkynews.xml', 'LICENSE.txt'];
$folders = ['services', 'src', 'tmpl', 'language', 'media'];

/**
 * Recursively add a directory's files to a zip under a prefix.
 * Directories are not added on their own, and .gitkeep placeholders are skipped.
 */
$addDir = static function (ZipArchive $zip, string $dir, string $prefix): int {
    $it = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST
    );

    $count = 0;

    foreach ($it as $file) {
        if ($file->isDir()) {
            continue;
        }

        $rel = str_replace('\\', '/', substr($file->getPathname(), \strlen($dir) + 1));

        if (basename($rel) === '.gitkeep') {
            continue;
        }

        $zip->addFile($file->getPathname(), $prefix . $rel);
        $count++;
    }

    return $count;
};

// --- version -------------------------------------------------------------------
$version = trim((string) @file_get_contents($root . '/VERSION'));

if ($version === '') {
    fwrite(STDERR, "no repo-root VERSION file\n");
    exit(1);
}

exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($root . '/set-version.php') . ' --check', $checkOut, $checkRc);

if ($checkRc !== 0) {
    fwrite(STDERR, implode("\n", $checkOut) . "\n");
    exit(1);
}

echo "DinkyNews {$version}\n";

// --- package ---------------------------------------------------------------------
$archive     = "mod_dinkynews-{$version}.zip";
$releasePath = "{$releases}/{$archive}";
@unlink($releasePath);

$zip = new ZipArchive();

if ($zip->open($releasePath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
    fwrite(STDERR, "cannot create {$releasePath}\n");
    exit(1);
}

$count = 0;

foreach ($files as $file) {
    if (!is_file($root . '/' . $file)) {
        fwrite(STDERR, "missing file: {$file}\n");
        exit(1);
    }

    $zip->addFile($root . '/' . $file, $file);
    $count++;
}

foreach ($folders as $folder) {
    if (!is_dir($root . '/' . $folder)) {
        fwrite(STDERR, "missing folder: {$folder}\n");
        exit(1);
    }

    $count += $addDir($zip, $root . '/' . $folder, $folder . '/');
}

$zip->close();

printf("built %s  (%d files, %d bytes)\n", $releasePath, $count, filesize($releasePath));

// --- hashes + update.xml ---------------------------------------------------------
$sha256 = hash_file('sha256', $releasePath);
$sha384 = hash_file('sha384', $releasePath);
$sha512 = hash_file('sha512', $releasePath);

file_put_contents("{$releasePath}.sha256", $sha256 . "\n");
file_put_contents("{$releasePath}.sha384", $sha384 . "\n");
file_put_contents("{$releasePath}.sha512", $sha512 . "\n");

$updateXml = <<<XML
<?xml version="1.0" ?>
<updates>
    <update>
        <name>DinkyNews</name>
        <description>DinkyNews {$version}</description>
        <element>mod_dinkynews</element>
        <type>module</type>
        <client>site</client>
        <version>{$version}</version>
        <infourl title="DinkyNews">https://www.the-loom.de/joomla-extensions/dinkynews</infourl>
        <downloads>
            <downloadurl type="full" format="zip">https://www.the-loom.de/extensions/dinkynews/{$archive}</downloadurl>
        </downloads>
        <tags>
            <tag>stable</tag>
        </tags>
        <sha256>{$sha256}</sha256>
        <sha384>{$sha384}</sha384>
        <sha512>{$sha512}</sha512>
        <maintainer>Stefan Schulz</maintainer>
        <maintainerurl>https://www.the-loom.de</maintainerurl>
        <targetplatform name="joomla" version="(5\.[1-9]|6\.[0-9]+)"/>
        <php_minimum>8.2</php_minimum>
    </update>
</updates>

XML;

file_put_contents("{$releases}/update.xml", $updateXml);
echo "  => {$releases}/update.xml\n";
echo "done\n";
