<?php
// router-test.php — LOCAL-ONLY test router that emulates the merged-root
// .htaccess behavior for `php -S` (which ignores .htaccess).
// Not shipped in the bundle; lives in deploy/ only.
$docRoot = __DIR__ . '/cpanel-root';

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

$deny = [
    '/^\/\.env($|\.)/',
    '/^\/\.git(\/|$)/',
    '/^\/\.(github|impeccable|integrity)(\/|$)/',
    '/\.sql$/',
    '/\.zip$/',
    '/^\/composer\.(json|lock)$/',
    '/^\/(vendor|node_modules|scripts)\//',
    '/^\/storage\/(framework|logs)\//',
    '/^\/storage\/app\/private(\/|$)/',
    '/^\/storage\/\.htaccess$/',
    '/^\/artisan$/',
    '/^\/database\/dumps\//',
    '/^\/(app|bootstrap|config|database|lang|resources|routes|tests|concept)\//',
    '/^\/\.opencode(\/|$)/',
    '/^\/\.worktrees(\/|$)/',
    '/^\/\.commandcode(\/|$)/',
    '/^\/cj_bf\.txt$/',
    '/^\/(ev-live|now2)\.html$/',
];
foreach ($deny as $re) {
    if (preg_match($re, $path)) { http_response_code(403); echo "denied"; exit; }
}

$file = $docRoot . $path;
if ($path !== '/' && is_file($file)) {
    $mime = [
        'css' => 'text/css', 'js' => 'application/javascript', 'svg' => 'image/svg+xml',
        'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg',
        'webp' => 'image/webp', 'ico' => 'image/x-icon', 'woff2' => 'font/woff2',
        'woff' => 'font/woff', 'ttf' => 'font/ttf',
    ];
    $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
    header('Content-Type: ' . ($mime[$ext] ?? 'application/octet-stream'));
    readfile($file);
    exit;
}

// storage passthrough -> storage/app/public/<rest>
if (preg_match('#^/storage/(.+)$#', $path, $m) && is_file($docRoot . '/storage/app/public/' . $m[1])) {
    $real = $docRoot . '/storage/app/public/' . $m[1];
    header('Content-Type: ' . (mime_content_type($real) ?: 'application/octet-stream'));
    readfile($real);
    exit;
}

return require $docRoot . '/index.php'; // Laravel front controller (app routes)
