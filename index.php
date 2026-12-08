<?php
// Material Finder - PHP front controller (port of the Flask routes in app.py).
// Every request except real files (static/style.css) is routed here by .htaccess.

// Local testing with `php -S ... index.php`: let the built-in server send real files (static/style.css).
if (PHP_SAPI === 'cli-server') {
    $file = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (is_file($file) && strpos(realpath($file), realpath(__DIR__ . '/static')) === 0) {
        return false;
    }
}

define('MATERIAL_APP', true);
require __DIR__ . '/app/bootstrap.php';
require __DIR__ . '/app/materials.php';

start_app_session();

function render($view, array $vars = [])
{
    $vars += [
        'active_page' => null,
        'title' => 'Material Finder',
        'brand_subtitle' => 'ค้นหาและอ้างอิงข้อมูลวัสดุ',
        'body_class' => '',
        'header_tools' => '',
    ];
    extract($vars, EXTR_SKIP);
    ob_start();
    require __DIR__ . '/app/views/' . $view . '.php';
    $content = ob_get_clean();
    header('Content-Type: text/html; charset=utf-8');
    require __DIR__ . '/app/views/layout.php';
    exit;
}

$method = isset($_SERVER['REQUEST_METHOD']) ? strtoupper($_SERVER['REQUEST_METHOD']) : 'GET';
$path = request_path();

// ----- route table: [methods, regex, handler name, public?]
$routes = [
    [['GET'], '#^/$#', 'route_index', true],
    [['GET', 'POST'], '#^/login$#', 'route_login', true],
    [['POST'], '#^/logout$#', 'route_logout', false],
    [['GET'], '#^/healthz$#', 'route_healthz', true],
    [['GET'], '#^/database$#', 'route_database', false],
    [['GET'], '#^/compare$#', 'route_compare', true],
    [['GET'], '#^/materials/(\d+)/substitutes$#', 'route_substitutes', true],
    [['POST'], '#^/materials/add$#', 'route_add_material', false],
    [['POST'], '#^/materials/(\d+)/delete$#', 'route_delete_material', false],
    [['POST'], '#^/admin/add-column$#', 'route_add_column', false],
    [['GET'], '#^/api/materials$#', 'route_api_materials', false],
];

$matched = null;
$methodNotAllowed = false;
foreach ($routes as $route) {
    if (preg_match($route[1], $path, $params)) {
        if (in_array($method, $route[0], true) || ($method === 'HEAD' && in_array('GET', $route[0], true))) {
            $matched = [$route, array_slice($params, 1)];
            break;
        }
        $methodNotAllowed = true;
    }
}

// before_request: require_login (same public pages as the Flask app)
if (!($matched && $matched[0][3]) && !is_authenticated()) {
    redirect(url('/login', ['next' => request_full_path()]));
}
// before_request: protect_post_requests
if ($method === 'POST') {
    verify_csrf_or_abort();
}
if (!$matched) {
    abort($methodNotAllowed ? 405 : 404, $methodNotAllowed
        ? 'The method is not allowed for the requested URL.'
        : 'The requested URL was not found on the server.');
}

try {
    call_user_func_array($matched[0][2], $matched[1]);
} catch (PDOException $exception) {
    error_log('Material Finder database error: ' . $exception->getMessage());
    abort(500, config('debug') ? $exception->getMessage() : 'Database error - please check app/config.php.');
}
exit;

// =================================================================== routes

function route_index()
{
    $keys = ['q'];
    foreach (PROPERTY_FILTER_FIELDS as $item) {
        $keys[] = $item[0];
    }
    foreach (property_range_fields() as $item) {
        $keys[] = $item[0] . '_range';
    }
    foreach (property_range_fields() as $item) {
        $keys[] = $item[0] . '_min';
        $keys[] = $item[0] . '_max';
    }
    $hasSearch = false;
    foreach ($keys as $key) {
        if (get_arg($key) !== '') {
            $hasSearch = true;
            break;
        }
    }
    $context = $hasSearch ? get_search_context() : [];
    $context += [
        'property_filters' => [],
        'property_input_values' => [],
        'property_range_values' => [],
        'property_filter_fields' => PROPERTY_FILTER_FIELDS,
        'property_range_field_names' => property_range_field_names(),
        'q' => '',
    ];
    $context['results_endpoint'] = '/';
    $context['has_results'] = $hasSearch;
    $context['active_page'] = 'search';
    render('search', $context);
}

function route_login()
{
    // Flask request.values: query string first, then form
    $nextUrl = '';
    if (isset($_GET['next']) && is_string($_GET['next'])) {
        $nextUrl = $_GET['next'];
    } elseif (isset($_POST['next']) && is_string($_POST['next'])) {
        $nextUrl = $_POST['next'];
    }
    $safeNextUrl = is_safe_redirect_target($nextUrl) ? base_path() . $nextUrl : url('/');
    if (is_authenticated()) {
        redirect($safeNextUrl);
    }

    $username = (string) config('login_username', '');
    $password = (string) config('login_password', '');
    $configurationMissing = trim($username) === '' || $password === '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if ($configurationMissing) {
            flash('กรุณาตั้งค่า login_username และ login_password ในไฟล์ app/config.php ก่อนใช้งาน', 'error');
        } else {
            $submittedUser = isset($_POST['username']) ? (string) $_POST['username'] : '';
            $submittedPass = isset($_POST['password']) ? (string) $_POST['password'] : '';
            $userMatches = hash_equals(trim($username), $submittedUser);
            $passMatches = hash_equals($password, $submittedPass);
            if ($userMatches && $passMatches) {
                session_regenerate_id(true);
                $_SESSION = ['authenticated' => true];
                redirect($safeNextUrl);
            }
            flash('ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง', 'error');
        }
    }

    render('login', [
        'title' => 'เข้าสู่ระบบ | Material Finder',
        'brand_subtitle' => 'เข้าสู่ระบบเพื่อใช้งานฐานข้อมูลวัสดุ',
        'next_url' => is_safe_redirect_target($nextUrl) ? $nextUrl : '',
        'configuration_missing' => $configurationMissing,
    ]);
}

function route_logout()
{
    $_SESSION = [];
    session_regenerate_id(true);
    redirect(url('/login'));
}

function route_healthz()
{
    json_response(['status' => 'ok']);
}

function route_database()
{
    $context = get_search_context();
    $context['active_page'] = 'database';
    $context['results_endpoint'] = '/database';
    render('database', $context);
}

function return_endpoint()
{
    return get_arg_raw('return_to') === 'database' ? '/database' : '/';
}

function get_arg_raw($key)
{
    return isset($_GET[$key]) && is_string($_GET[$key]) ? $_GET[$key] : '';
}

function route_compare()
{
    $returnEndpoint = return_endpoint();
    $materialIds = [];
    foreach (query_list('material_id') as $raw) {
        if (!preg_match('/^\s*[+-]?\d+\s*$/', $raw)) {
            flash('รหัสวัสดุสำหรับเปรียบเทียบไม่ถูกต้อง', 'error');
            redirect(url($returnEndpoint));
        }
        $materialIds[] = (int) trim($raw);
    }
    if (count($materialIds) < 2 || count($materialIds) > 4 || count(array_unique($materialIds)) !== count($materialIds)) {
        flash('กรุณาเลือกวัสดุ 2–4 รายการที่ไม่ซ้ำกันเพื่อเปรียบเทียบ', 'error');
        redirect(url($returnEndpoint));
    }
    $rowsById = [];
    foreach (fetch_materials_by_ids($materialIds) as $row) {
        $rowsById[$row['id']] = $row;
    }
    $materialsToCompare = [];
    foreach ($materialIds as $id) {
        if (!isset($rowsById[$id])) {
            flash('ไม่พบวัสดุบางรายการที่เลือก กรุณาเลือกใหม่', 'error');
            redirect(url($returnEndpoint));
        }
        $materialsToCompare[] = $rowsById[$id];
    }
    render('compare', [
        'title' => 'เปรียบเทียบวัสดุ | Material Finder',
        'brand_subtitle' => 'เปรียบเทียบคุณสมบัติวัสดุ',
        'materials_to_compare' => $materialsToCompare,
        'comparison_sections' => comparison_sections(),
        'return_endpoint' => $returnEndpoint,
    ]);
}

function route_substitutes($materialId)
{
    $returnEndpoint = return_endpoint();
    $sourceRows = fetch_materials_by_ids([(int) $materialId]);
    if (!$sourceRows) {
        flash('ไม่พบวัสดุที่ต้องการค้นหาวัสดุคุณสมบัติใกล้เคียง', 'error');
        redirect(url($returnEndpoint));
    }
    $source = $sourceRows[0];
    render('substitutes', [
        'title' => 'วัสดุคุณสมบัติใกล้เคียง | Material Finder',
        'brand_subtitle' => 'ค้นหาวัสดุคุณสมบัติใกล้เคียง',
        'source' => $source,
        'candidates' => rank_similar_materials($source, fetch_materials()),
        'return_endpoint' => $returnEndpoint,
    ]);
}

function route_add_material()
{
    $data = [];
    foreach (MATERIAL_INSERT_FIELDS as $field) {
        $value = post_arg($field);
        $data[$field] = $value === '' ? null : $value;
    }
    if ($data['material_code'] === null || $data['material_name'] === null) {
        flash('กรุณากรอกรหัสวัสดุและชื่อวัสดุ', 'error');
        redirect(url('/database'));
    }
    try {
        insert_material($data);
        flash('เพิ่มข้อมูลวัสดุเรียบร้อยแล้ว', 'success');
    } catch (Exception $exception) {
        error_log('Material Finder insert error: ' . $exception->getMessage());
        flash('รหัสวัสดุนี้มีอยู่แล้ว กรุณาใช้รหัสอื่น', 'error');
    }
    redirect(url('/database', ['q' => $data['material_code']]));
}

function route_delete_material($materialId)
{
    if (!delete_material_record((int) $materialId)) {
        flash('ไม่พบวัสดุที่ต้องการลบ หรือไม่มีสิทธิ์ลบข้อมูล', 'error');
        redirect(url('/database'));
    }
    flash('ลบข้อมูลแล้ว', 'success');
    $page = int_arg($_POST, 'page');
    redirect(url('/database', [
        'q' => post_arg('q'),
        'standard' => post_arg('standard'),
        'material_type' => post_arg('material_type'),
        'page' => $page ? $page : 1,
    ]));
}

function route_add_column()
{
    $name = mb_strtolower(post_arg('column_name'));
    $kind = strtoupper(isset($_POST['column_type']) && is_string($_POST['column_type']) ? $_POST['column_type'] : 'TEXT');
    try {
        ensure_extra_column($name, $kind);
        flash("เพิ่มคอลัมน์ $name แล้ว (หรือมีอยู่แล้ว)", 'success');
    } catch (InvalidArgumentException $exception) {
        flash('ไม่สามารถเพิ่มคอลัมน์ได้: ' . $exception->getMessage(), 'error');
    } catch (PDOException $exception) {
        error_log('Material Finder add-column error: ' . $exception->getMessage());
        flash('ไม่สามารถเพิ่มคอลัมน์ได้: ' . $exception->getMessage(), 'error');
    }
    redirect(url('/database'));
}

function route_api_materials()
{
    $rows = fetch_materials(get_arg('q'));
    foreach ($rows as &$row) {
        ksort($row, SORT_STRING);
    }
    unset($row);
    json_response($rows);
}
