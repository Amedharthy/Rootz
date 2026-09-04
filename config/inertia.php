<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Pages
    |--------------------------------------------------------------------------
    |
    | Inertia's own defaults point at `resources/js/Pages`, but this starter
    | kit puts its components in lowercase `resources/js/pages`. On a
    | case-insensitive filesystem (macOS, Windows) the mismatch is invisible;
    | on Linux it is not, which is why it only ever fails in CI and in the
    | Docker build with `Inertia page component file [landing] does not exist`.
    |
    | Only the testing paths are overridden here. Component *rendering* never
    | consults these -- resources/views/app.blade.php passes the component name
    | straight to @vite, which resolves against the real path -- so the page
    | itself works either way and only `assertInertia` notices.
    |
    */

    'page_paths' => [

        resource_path('js/pages'),

    ],

    'testing' => [

        'ensure_pages_exist' => true,

        'page_paths' => [

            resource_path('js/pages'),

        ],

        'page_extensions' => [

            'js',
            'jsx',
            'svelte',
            'ts',
            'tsx',
            'vue',

        ],

    ],

];
