<?php

declare(strict_types=1);

/*
 * MikoPBX - free phone system for small business
 * Copyright © 2017-2025 Alexey Portnov and Nikolay Beketov
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License along with this program.
 * If not, see <https://www.gnu.org/licenses/>.
 */

/**
 * CLI self-check for the module's Messages/ folder.
 *
 * Usage (no MikoPBX needed, any PHP 8 works):
 *     php bin/check-translations.php
 *
 * Exit code 0 when everything is consistent, 1 otherwise.
 *
 * What it checks:
 *  1. Every Messages/<lang>.php returns an array with exactly the keys of
 *     ru.php, the source of truth.
 *  2. Placeholders (%name%) are the same in every locale for every key.
 *  3. Every key the code asks for (Volt, PHP, JS) is defined in ru.php.
 *  4. The intentional gaps are still in place:
 *       - fr.php and es.php do NOT exist (they show the English fallback);
 *       - the "missing on purpose" key is defined nowhere but still used by
 *         the page, so the raw key keeps showing in the yellow panel.
 */

const SOURCE_LOCALE = 'ru';
const KEY_PREFIX = 'module_example_lang_pack_';
// Locales left untranslated so the page can show the fallback to en.php.
const INTENTIONALLY_MISSING_LOCALES = ['fr', 'es'];
// Keys used by the page but defined nowhere, so the raw key is displayed.
const INTENTIONALLY_MISSING_KEYS = ['module_example_lang_pack_ThisKeyIsMissingOnPurpose'];

$moduleDir = dirname(__DIR__);
$errors = [];

/**
 * @return array<string, string>
 */
function loadLocale(string $file): array
{
    $data = include $file;

    return is_array($data) ? $data : [];
}

/**
 * @return string[] sorted placeholder names found in the string
 */
function placeholders(string $value): array
{
    preg_match_all('/%([A-Za-z0-9_]+)%/', $value, $m);
    $names = array_unique($m[1]);
    sort($names);

    return $names;
}

// --- 1. Same key set as the source locale ---------------------------------
$files = glob("$moduleDir/Messages/*.php") ?: [];
$locales = [];
foreach ($files as $file) {
    $locales[basename($file, '.php')] = loadLocale($file);
}
if (!isset($locales[SOURCE_LOCALE])) {
    fwrite(STDERR, "Messages/" . SOURCE_LOCALE . ".php not found\n");
    exit(1);
}
$source = $locales[SOURCE_LOCALE];
ksort($locales);

foreach ($locales as $code => $strings) {
    $missing = array_diff(array_keys($source), array_keys($strings));
    $extra = array_diff(array_keys($strings), array_keys($source));
    foreach ($missing as $key) {
        $errors[] = "$code.php: key '$key' is missing (present in " . SOURCE_LOCALE . ".php)";
    }
    foreach ($extra as $key) {
        $errors[] = "$code.php: key '$key' is not in " . SOURCE_LOCALE . '.php';
    }
    // --- 2. Same placeholders ------------------------------------------------
    foreach (array_intersect_key($strings, $source) as $key => $value) {
        if (placeholders((string)$value) !== placeholders((string)$source[$key])) {
            $errors[] = "$code.php: placeholders of '$key' differ from " . SOURCE_LOCALE . '.php';
        }
    }
    printf("%-3s %3d keys\n", $code, count($strings));
}

// --- 3. Every key used by the code is defined -----------------------------
$codeFiles = array_merge(
    glob("$moduleDir/App/Views/*/*.volt") ?: [],
    glob("$moduleDir/App/*/*.php") ?: [],
    glob("$moduleDir/public/assets/js/src/*.js") ?: []
);
$usedKeys = [];
foreach ($codeFiles as $file) {
    preg_match_all('/\b' . KEY_PREFIX . '[A-Za-z0-9_]+/', (string)file_get_contents($file), $m);
    foreach ($m[0] as $key) {
        $usedKeys[$key] = true;
    }
}
foreach (array_keys($usedKeys) as $key) {
    if (!isset($source[$key]) && !in_array($key, INTENTIONALLY_MISSING_KEYS, true)) {
        $errors[] = "code uses '$key', but it is not defined in " . SOURCE_LOCALE . '.php';
    }
}

// --- 4. Intentional gaps are still there ----------------------------------
foreach (INTENTIONALLY_MISSING_LOCALES as $code) {
    if (isset($locales[$code])) {
        $errors[] = "$code.php exists, but $code is meant to show the English fallback";
    }
}
foreach (INTENTIONALLY_MISSING_KEYS as $key) {
    foreach ($locales as $code => $strings) {
        if (isset($strings[$key])) {
            $errors[] = "$code.php defines '$key', which must stay missing";
        }
    }
    if (!isset($usedKeys[$key])) {
        $errors[] = "'$key' is no longer used by the page";
    }
}

printf(
    "intentional gaps: locales %s (fallback to en), key %s\n",
    implode(', ', INTENTIONALLY_MISSING_LOCALES),
    implode(', ', INTENTIONALLY_MISSING_KEYS)
);

if ($errors !== []) {
    echo "FAIL\n";
    foreach ($errors as $error) {
        echo "  - $error\n";
    }
    exit(1);
}
echo "OK: all locales have the same " . count($source) . " keys and placeholders\n";
exit(0);
