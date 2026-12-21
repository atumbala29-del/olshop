<?php
// Local development only: php -S 127.0.0.1:8080 dev-router.php
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (preg_match('~^/assets/(?:pos(?:-[a-z-]+)?\.(?:css|js)|register\.svg)$~D', $path)) { return false; }
if ($path === '/' || $path === '/index.php' || strpos($path, '/index.php/') === 0) {
    // Keep legacy CI3 deprecation notices out of HTTP responses on PHP 8.2+.
    $_SERVER['CI_ENV'] = 'production';
    $_SERVER['SCRIPT_NAME'] = '/index.php';
    $_SERVER['SCRIPT_FILENAME'] = __DIR__.'/index.php';
    require __DIR__.'/index.php';
    return true;
}
http_response_code(404);
echo 'Not found';
