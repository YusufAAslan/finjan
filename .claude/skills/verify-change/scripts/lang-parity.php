<?php

/**
 * Checks that Finjan's Arabic and English translations stay in sync. Two checks:
 *
 * 1. Files: lang/en/*.php and lang/ar/*.php have the same nested keys, in both directions,
 *    and every lang/en.json key has an entry in lang/ar.json. A JSON key that is plain English
 *    text may be missing from lang/en.json, because Laravel then shows the key itself.
 * 2. Usage: every literal key passed to __(), @lang(), trans() or trans_choice() in app/ and
 *    resources/views/ resolves in both locales, following Laravel's order: the JSON file first,
 *    then lang/<locale>/<group>.php. Keys built at runtime ('shop.status.'.$x) are skipped.
 *
 * Needs no Laravel bootstrap and no network. Exit code 0 = in sync, 1 = gaps found, 2 = bad input.
 *
 * Usage: php .claude/skills/verify-change/scripts/lang-parity.php [project root]
 */
$root = rtrim($argv[1] ?? getcwd(), '/\\');
$langDir = "{$root}/lang";
$locales = ['en', 'ar'];
// Laravel ships English for these groups inside the framework, so only Arabic must provide them.
$frameworkGroups = ['auth', 'pagination', 'passwords', 'validation'];

if (! is_dir($langDir)) {
    fwrite(STDERR, "lang directory not found: {$langDir}\n");
    exit(2);
}

/** @return array<string, true> */
function flattenKeys(array $items, string $prefix = ''): array
{
    $keys = [];
    foreach ($items as $key => $value) {
        $path = $prefix === '' ? (string) $key : "{$prefix}.{$key}";
        if (is_array($value) && $value !== []) {
            $keys += flattenKeys($value, $path);
        } else {
            $keys[$path] = true;
        }
    }

    return $keys;
}

/** @return array{groups: array<string, array<string, true>>, json: array<string, true>} */
function loadLocale(string $langDir, string $locale): array
{
    $groups = [];
    foreach (glob("{$langDir}/{$locale}/*.php") ?: [] as $file) {
        $data = include $file;
        $groups[basename($file, '.php')] = is_array($data) ? flattenKeys($data) : [];
    }

    $json = [];
    $jsonFile = "{$langDir}/{$locale}.json";
    if (is_file($jsonFile)) {
        $data = json_decode((string) file_get_contents($jsonFile), true);
        if (! is_array($data)) {
            fwrite(STDERR, "invalid JSON: {$jsonFile}\n");
            exit(2);
        }
        $json = array_fill_keys(array_map('strval', array_keys($data)), true);
    }

    return ['groups' => $groups, 'json' => $json];
}

$sets = [];
foreach ($locales as $locale) {
    $sets[$locale] = loadLocale($langDir, $locale);
}

$gaps = [];

// 1. Files.
[$en, $ar] = $locales;
$allGroups = array_unique(array_merge(array_keys($sets[$en]['groups']), array_keys($sets[$ar]['groups'])));
sort($allGroups);
foreach ($allGroups as $group) {
    foreach ([[$en, $ar], [$ar, $en]] as [$from, $to]) {
        $fromKeys = $sets[$from]['groups'][$group] ?? null;
        $toKeys = $sets[$to]['groups'][$group] ?? null;
        if ($fromKeys === null) {
            continue;
        }
        if ($toKeys === null) {
            $gaps[] = "MISSING FILE  lang/{$to}/{$group}.php (exists for {$from})";

            continue;
        }
        foreach (array_keys(array_diff_key($fromKeys, $toKeys)) as $key) {
            $gaps[] = "MISSING KEY   lang/{$to}/{$group}.php: {$key}";
        }
    }
}
foreach (array_keys(array_diff_key($sets[$en]['json'], $sets[$ar]['json'])) as $key) {
    $gaps[] = "MISSING KEY   lang/{$ar}.json: {$key}";
}

// 2. Usage.
$resolves = function (string $key, string $locale) use ($sets, $frameworkGroups): bool {
    if (isset($sets[$locale]['json'][$key])) {
        return true;
    }
    if (str_contains($key, ' ') || ! preg_match('/^([A-Za-z0-9_-]+)\.(.+)$/', $key, $m)) {
        // Plain-text key: English shows the key itself, Arabic needs a JSON entry.
        return $locale === 'en';
    }
    if (isset($sets[$locale]['groups'][$m[1]][$m[2]])) {
        return true;
    }
    // A key that names a whole nested array (e.g. trans('shop.status')) is valid too.
    foreach (array_keys($sets[$locale]['groups'][$m[1]] ?? []) as $existing) {
        if (str_starts_with($existing, $m[2].'.')) {
            return true;
        }
    }

    return $locale === 'en' && in_array($m[1], $frameworkGroups, true);
};

$used = [];
foreach (['app', 'resources/views'] as $dir) {
    if (! is_dir("{$root}/{$dir}")) {
        continue;
    }
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("{$root}/{$dir}", FilesystemIterator::SKIP_DOTS));
    foreach ($files as $file) {
        if (! str_ends_with($file->getFilename(), '.php')) {
            continue;
        }
        $source = (string) file_get_contents($file->getPathname());
        // Only complete literal keys: a key followed by `.` concatenation is built at runtime.
        preg_match_all("/(?:__|@lang|trans|trans_choice)\\(\\s*'((?:[^'\\\\]|\\\\.)+)'\\s*(?=[,)])/", $source, $matches);
        $relative = ltrim(str_replace([$root, '\\'], ['', '/'], $file->getPathname()), '/');
        foreach ($matches[1] as $key) {
            $key = stripslashes($key);
            if (str_ends_with($key, '.') || str_ends_with($key, '_')) {
                continue; // prefix of a key completed at runtime
            }
            $used[$key] ??= $relative;
        }
    }
}
ksort($used);
foreach ($used as $key => $firstFile) {
    foreach ($locales as $locale) {
        if (! $resolves($key, $locale)) {
            $gaps[] = "UNRESOLVED    [{$locale}] {$key} (used in {$firstFile})";
        }
    }
}

echo implode("\n", $gaps).($gaps === [] ? '' : "\n");
echo $gaps === []
    ? 'OK: en and ar are in sync; '.count($used)." keys used in code resolve in both.\n"
    : count($gaps)." gap(s) found.\n";
exit($gaps === [] ? 0 : 1);
