<?php

// Only the private HTTPS tunnel gateway serves this container.
$_SERVER['HTTPS'] = 'on';
$_SERVER['SERVER_PORT'] = 443;
$uri = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');
$public = realpath(__DIR__.'/../../public');
$path = realpath($public.$uri);
if ($path && str_starts_with($path, $public.'/') && is_file($path)
    && preg_match('/\.(?:css|js|woff2?|ttf|png|jpg|ico|svg|webp)$/i', $path)) {
    return false;
}

require $public.'/index.php';
