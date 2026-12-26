<?php

function flattenLangKeys(array $items, string $prefix = ''): array
{
    $keys = [];
    foreach ($items as $key => $value) {
        $full = $prefix === '' ? (string) $key : $prefix.'.'.$key;
        if (is_array($value)) {
            $keys = array_merge($keys, flattenLangKeys($value, $full));
        } else {
            $keys[] = $full;
        }
    }
    sort($keys);

    return $keys;
}

test('fa and en ui language files have exactly the same keys', function () {
    $fa = require lang_path('fa/ui.php');
    $en = require lang_path('en/ui.php');

    expect(flattenLangKeys($en))->toBe(flattenLangKeys($fa))
        ->and(count(flattenLangKeys($fa)))->toBeGreaterThan(100);
});

test('default locale is persian and ui strings resolve from lang files', function () {
    expect(config('app.locale'))->toBe('fa')
        ->and(__('ui.nav.knowledge'))->toBe('منابع دانش')
        ->and(__('ui.nav.error_log'))->toBe('لاگ خطاها');
});

test('every ui translation key used in code exists in fa lang file', function () {
    $fa = flattenLangKeys(require lang_path('fa/ui.php'));
    $used = [];
    foreach ([app_path(), resource_path('views')] as $root) {
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root));
        foreach ($files as $file) {
            if (! $file->isFile()) {
                continue;
            }
            preg_match_all("/__\\('ui\\.([a-z0-9_.]+)'\\)/", file_get_contents($file->getPathname()), $matches);
            $used = array_merge($used, $matches[1]);
        }
    }

    expect(array_values(array_diff(array_unique($used), $fa)))->toBe([]);
});
