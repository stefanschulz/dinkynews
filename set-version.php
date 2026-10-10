<?php

/**
 * DinkyNews version tool.
 *
 * The repo-root `VERSION` file is the single source of truth. The module
 * manifest still needs a literal <version> (Joomla reads it there at install
 * time), so this script stamps it from `VERSION`.
 *
 *   php set-version.php              show the current version
 *   php set-version.php 0.3.0        set VERSION + stamp the manifests
 *   php set-version.php --check      exit 1 if the manifest has drifted
 *
 * @copyright  Copyright (C) 2026 The Loom / Stefan Schulz. All rights reserved.
 * @license    GNU General Public License version 3 or later; see LICENSE.txt
 */

declare(strict_types=1);

$root        = __DIR__;
$versionFile = $root . '/VERSION';

/** Manifests whose <version> must track VERSION. */
$manifests = [
    'module' => $root . '/mod_dinkynews.xml',
];

$fail = static function (string $msg): never {
    fwrite(STDERR, $msg . "\n");
    exit(1);
};

$readVersion = static function () use ($versionFile, $fail): string {
    if (!is_file($versionFile)) {
        $fail('VERSION file is missing');
    }

    $v = trim((string) file_get_contents($versionFile));

    if ($v === '') {
        $fail('VERSION file is empty');
    }

    return $v;
};

/** First <version>…</version> in a manifest. */
$manifestVersion = static function (string $path) use ($fail): string {
    if (!is_file($path)) {
        $fail("manifest not found: {$path}");
    }

    if (!preg_match('#<version>\s*([^<\s]+)\s*</version>#', (string) file_get_contents($path), $m)) {
        $fail("no <version> in {$path}");
    }

    return $m[1];
};

$args  = \array_slice($argv, 1);
$check = \in_array('--check', $args, true);
$args  = array_values(array_filter($args, static fn($a) => $a !== '--check'));
$new   = $args[0] ?? null;

// --- report -----------------------------------------------------------------
if ($new === null && !$check) {
    echo $readVersion(), "\n";
    exit(0);
}

// --- check ----------------------------------------------------------------- -
if ($check) {
    $want    = $readVersion();
    $drifted = [];

    foreach ($manifests as $label => $path) {
        $have = $manifestVersion($path);

        if ($have !== $want) {
            $drifted[] = sprintf('  %-11s %s  (VERSION: %s)', $label, $have, $want);
        }
    }

    if ($drifted !== []) {
        fwrite(STDERR, "version drift:\n" . implode("\n", $drifted) . "\n\nrun: composer set-version " . $want . "\n");
        exit(1);
    }

    echo "all manifests at {$want}\n";
    exit(0);
}

// --- set ------------------------------------------------------------------- -
if (!preg_match('/^\d+\.\d+\.\d+(?:-[0-9A-Za-z.-]+)?$/', (string) $new)) {
    $fail("not a valid version: {$new}  (expected e.g. 0.3.0 or 1.0.0-rc1)");
}

file_put_contents($versionFile, $new . "\n");
echo "VERSION -> {$new}\n";

foreach ($manifests as $label => $path) {
    $xml     = (string) file_get_contents($path);
    $patched = preg_replace(
        '#(<version>)\s*[^<]*\s*(</version>)#',
        '${1}' . $new . '${2}',
        $xml,
        1,
        $hits
    );

    if ($patched === null || $hits === 0) {
        $fail("could not patch <version> in {$path}");
    }

    file_put_contents($path, $patched);
    printf("  %-11s %s\n", $label, $path);
}

echo "\nmanifests stamped. follow up with:\n";
echo "  - roll CHANGELOG's [Unreleased] into a [{$new}] section\n";
