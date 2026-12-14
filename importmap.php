<?php

/**
 * Returns the importmap for this application.
 *
 * - "path" is a path inside the asset mapper system. Use the
 *     "debug:asset-map" command to see the full list of paths.
 *
 * - "entrypoint" (JavaScript only) set to true for any module that will
 *     be used as an "entrypoint" (and passed to the importmap() Twig function).
 *
 * The "importmap:require" command can be used to add new entries to this file.
 */
return [
    'app' => [
        'path' => './assets/app.js',
        'entrypoint' => true,
    ],
    'issue-page' => [
        'path' => './assets/issue-page.js',
        'entrypoint' => true,
    ],
    'heatmap-page' => [
        'path' => './assets/heatmap-page.js',
        'entrypoint' => true,
    ],
    'admin' => [
        'path' => './assets/admin.js',
        'entrypoint' => true,
    ],
    'admin-user-map' => [
        'path' => './assets/admin-user-map.js',
        'entrypoint' => true,
    ],
    'admin-lte' => [
        'version' => '3.2.0',
    ],
    'bootstrap' => [
        'version' => '5.3.5',
    ],
    '@popperjs/core' => [
        'version' => '2.11.8',
    ],
    'bootstrap/dist/css/bootstrap.min.css' => [
        'version' => '5.3.5',
        'type' => 'css',
    ],
    'admin-lte/dist/css/adminlte.min.css' => [
        'version' => '4.0.0-beta3',
        'type' => 'css',
    ],
    '@fortawesome/fontawesome-free/css/all.css' => [
        'version' => '6.7.2',
        'type' => 'css',
    ],
    'maplibre-gl' => [
        'version' => '5.6.0',
    ],
    'maplibre-gl/dist/maplibre-gl.min.css' => [
        'version' => '5.6.0',
        'type' => 'css',
    ],
    'jose' => [
        'version' => '6.0.11',
    ],
];
