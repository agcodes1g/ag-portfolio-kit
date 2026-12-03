<?php

/*
|--------------------------------------------------------------------------
| Site languages — single source of truth
|--------------------------------------------------------------------------
| Add, remove or reorder languages here. Everything else follows:
|   - the {locale} route prefix + its validation
|   - the SetLocale middleware
|   - the language switcher in the header
|   - which locale tabs appear in Admin → Home Page Content
|
| To add a language:  add an entry below, then create resources/lang/{code}/
| for any framework strings you want translated. Content itself is translated
| per-slot in the admin screen.
|
| APP_SUPPORTED_LOCALES (optional, comma-separated) can narrow this list for
| one environment without editing code — e.g. staging serves "en" only.
|
| 'default' is served with NO url prefix ( / ). Others get a prefix ( /zh ).
*/

$all = [
    'en' => ['label' => 'English', 'native' => 'English', 'dir' => 'ltr'],
];

$env = array_filter(array_map('trim', explode(',', (string) env('APP_SUPPORTED_LOCALES'))));
$list = $env ? array_intersect_key($all, array_flip($env)) : $all;

return [
    'default' => 'en',
    'list'    => $list ?: ['en' => $all['en']],
    'codes'   => array_keys($list ?: ['en' => $all['en']]),
];
