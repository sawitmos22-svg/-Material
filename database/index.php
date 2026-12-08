<?php
declare(strict_types=1);

$scriptName = (string)($_SERVER['SCRIPT_NAME'] ?? '');
$requestUri = (string)($_SERVER['REQUEST_URI'] ?? '/database');
$requestPath = parse_url($requestUri, PHP_URL_PATH);
if (is_string($requestPath) && preg_match('~^/database(?:/index\.php)?/?$~', $requestPath) === 1) {
    $query = parse_url($requestUri, PHP_URL_QUERY);
    $_SERVER['REQUEST_URI'] = '/database' . (is_string($query) && $query !== '' ? '?' . $query : '');
}

$rootScriptName = preg_replace('~/database/index\.php$~', '/index.php', $scriptName);
if (is_string($rootScriptName) && $rootScriptName !== '') {
    $_SERVER['SCRIPT_NAME'] = $rootScriptName;
}

require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'index.php';
