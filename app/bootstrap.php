<?php
// Core helpers: config, session, CSRF, flash messages, URLs, escaping, database.
// Port of the Flask setup in app.py.

if (!defined('MATERIAL_APP')) {
    http_response_code(403);
    exit;
}

$configFile = __DIR__ . '/config.php';
if (!is_file($configFile)) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo "Missing app/config.php - copy app/config.sample.php to app/config.php and fill in the database settings.";
    exit;
}
$GLOBALS['CONFIG'] = require $configFile;

function config($key, $default = null)
{
    return array_key_exists($key, $GLOBALS['CONFIG']) ? $GLOBALS['CONFIG'][$key] : $default;
}

if (config('debug')) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
}

if (!function_exists('mb_internal_encoding')) {
    function mb_internal_encoding($encoding)
    {
        ini_set('default_charset', $encoding);
        return true;
    }
}
if (!function_exists('mb_strtolower')) {
    function mb_strtolower($string)
    {
        return strtolower((string) $string);
    }
}
mb_internal_encoding('UTF-8');

// ---------------------------------------------------------------- session

function is_https()
{
    if (!empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    if (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') {
        return true;
    }
    return isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443;
}

function start_app_session()
{
    $secure = config('session_cookie_secure');
    if ($secure === null) {
        $secure = is_https();
    }
    session_name('material_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => base_path() === '' ? '/' : base_path() . '/',
        'secure' => (bool) $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function is_authenticated()
{
    return !empty($_SESSION['authenticated']);
}

function csrf_token()
{
    if (empty($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
    }
    return $_SESSION['_csrf_token'];
}

function csrf_field()
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf_or_abort()
{
    $expected = isset($_SESSION['_csrf_token']) ? (string) $_SESSION['_csrf_token'] : '';
    $submitted = isset($_POST['csrf_token']) ? (string) $_POST['csrf_token'] : '';
    if ($expected === '' || !hash_equals($expected, $submitted)) {
        abort(400, 'Invalid CSRF token');
    }
}

function flash($message, $category = 'message')
{
    $_SESSION['_flashes'][] = [$category, $message];
}

function get_flashed_messages()
{
    $messages = isset($_SESSION['_flashes']) ? $_SESSION['_flashes'] : [];
    unset($_SESSION['_flashes']);
    return $messages;
}

function render_flashes($role = false)
{
    $html = '';
    foreach (get_flashed_messages() as $item) {
        $html .= '<div class="notice alert ' . e($item[0]) . '"' . ($role ? ' role="alert"' : '') . '>' . e($item[1]) . '</div>';
    }
    return $html;
}

// ---------------------------------------------------------------- output

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// Python's `value or "—"`: only None / empty string fall back ("0" stays "0").
function or_default($value, $fallback = '—')
{
    return ($value === null || $value === '' || $value === false) ? $fallback : $value;
}

function abort($status, $message = '')
{
    $titles = [400 => 'Bad Request', 403 => 'Forbidden', 404 => 'Not Found', 405 => 'Method Not Allowed', 500 => 'Internal Server Error'];
    $title = isset($titles[$status]) ? $titles[$status] : 'Error';
    http_response_code($status);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><html lang="en"><title>' . $status . ' ' . e($title) . '</title><h1>' . e($title) . '</h1><p>'
        . e($message !== '' ? $message : $title) . '</p></html>';
    exit;
}

function json_response($data, $status = 200)
{
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION);
    exit;
}

// ---------------------------------------------------------------- URLs

// Folder the app lives in ('' when installed at the domain root).
function base_path()
{
    static $base = null;
    if ($base === null && PHP_SAPI === 'cli-server') {
        $base = '';
    }
    if ($base === null) {
        $script = isset($_SERVER['SCRIPT_NAME']) ? str_replace('\\', '/', $_SERVER['SCRIPT_NAME']) : '/index.php';
        $base = rtrim(dirname($script), '/');
        if ($base === '.' || $base === '/') {
            $base = '';
        }
    }
    return $base;
}

// Like Flask url_for: url('/database', ['q' => 'x']) -> /database?q=x ; null values are skipped.
function url($path, array $params = [])
{
    $url = base_path() . $path;
    $query = http_build_query(array_filter($params, function ($v) {
        return $v !== null;
    }), '', '&', PHP_QUERY_RFC1738);
    return $query === '' ? $url : $url . '?' . $query;
}

function redirect($location)
{
    header('Location: ' . $location, true, 302);
    exit;
}

// Request path relative to the app folder, e.g. "/database".
function request_path()
{
    $uri = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/';
    $path = rawurldecode((string) parse_url($uri, PHP_URL_PATH));
    $base = base_path();
    if ($base !== '' && strpos($path, $base) === 0) {
        $path = substr($path, strlen($base));
    }
    if (strpos($path, '/index.php') === 0) {
        $path = substr($path, strlen('/index.php'));
    }
    return $path === '' ? '/' : $path;
}

// Flask's request.full_path (path + "?" + query) relative to the app folder.
function request_full_path()
{
    $query = isset($_SERVER['QUERY_STRING']) ? $_SERVER['QUERY_STRING'] : '';
    return request_path() . '?' . $query;
}

function is_safe_redirect_target($target)
{
    $target = (string) $target;
    if ($target === '' || strpos($target, '\\') !== false || preg_match('/[\x00-\x1f]/', $target)) {
        return false;
    }
    $parts = parse_url($target);
    if ($parts === false) {
        return false;
    }
    $path = isset($parts['path']) ? $parts['path'] : '';
    return !isset($parts['scheme']) && !isset($parts['host'])
        && strpos($path, '/') === 0 && strpos($path, '//') !== 0;
}

// ---------------------------------------------------------------- request values

function str_arg($source, $key)
{
    return isset($source[$key]) && is_string($source[$key]) ? trim($source[$key]) : '';
}

function get_arg($key)
{
    return str_arg($_GET, $key);
}

function post_arg($key)
{
    return str_arg($_POST, $key);
}

// Flask's request.args.get(key, type=int): null when missing or not an integer.
function int_arg($source, $key)
{
    if (!isset($source[$key]) || !is_string($source[$key])) {
        return null;
    }
    $value = trim($source[$key]);
    return preg_match('/^[+-]?\d+$/', $value) ? (int) $value : null;
}

// All values of a repeated query parameter (?material_id=1&material_id=2), which $_GET would collapse.
function query_list($key)
{
    $values = [];
    $query = isset($_SERVER['QUERY_STRING']) ? $_SERVER['QUERY_STRING'] : '';
    foreach (explode('&', $query) as $pair) {
        if ($pair === '') {
            continue;
        }
        $parts = explode('=', $pair, 2);
        if (urldecode($parts[0]) === $key) {
            $values[] = isset($parts[1]) ? urldecode($parts[1]) : '';
        }
    }
    return $values;
}

// ---------------------------------------------------------------- database

function db()
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ];
    if (config('db_driver', 'mysql') === 'sqlite') {
        $pdo = new PDO('sqlite:' . config('sqlite_path'), null, null, $options);
        return $pdo;
    }
    $options[PDO::ATTR_EMULATE_PREPARES] = false;
    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
        config('db_host', 'localhost'),
        (int) config('db_port', 3306),
        config('db_name')
    );
    $pdo = new PDO($dsn, config('db_user'), config('db_pass'), $options);
    return $pdo;
}

function db_is_sqlite()
{
    return config('db_driver', 'mysql') === 'sqlite';
}

function table_name()
{
    $table = (string) config('db_table', 'materials');
    if (!preg_match('/^[A-Za-z0-9_]+$/', $table)) {
        throw new RuntimeException('Invalid db_table name');
    }
    return $table;
}

function quote_ident($name)
{
    return db_is_sqlite() ? '"' . str_replace('"', '""', $name) . '"' : '`' . str_replace('`', '``', $name) . '`';
}
