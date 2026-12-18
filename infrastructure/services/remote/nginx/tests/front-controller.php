<?php

// Synthetic handler for routing tests; application authorization is covered by the Symfony suites.
header(header: 'X-Nginx-Test-Handler: php');
$path = parse_url(url: (string) $_SERVER['REQUEST_URI'], component: PHP_URL_PATH);

if (!\is_string(value: $path)) {
    http_response_code(response_code: 400);

    return;
}

if (\in_array(needle: $path, haystack: ['/', '/projects', '/en/', '/en/projects'], strict: true)) {
    header('Cache-Control: private, no-store');
    if ('/' === $path) {
        header('X-Capco-Homepage-Identity: fr-FR 0');
    }
    http_response_code(418);

    return;
}

if (!str_starts_with(haystack: $path, needle: '/media/')) {
    echo 'application';

    return;
}

header(header: 'Cache-Control: private, no-store');
if (str_ends_with(haystack: $path, needle: '/denied.ttf')) {
    http_response_code(response_code: 403);
    echo 'denied';
} elseif (is_file(filename: __DIR__ . $path)) {
    readfile(filename: __DIR__ . $path);
} else {
    http_response_code(response_code: 404);
    echo 'missing';
}
