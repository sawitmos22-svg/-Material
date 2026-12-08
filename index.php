<?php
declare(strict_types=1);

require_once __DIR__ . '/php/app.php';

$production = strtolower(env_value('APP_ENV')) === 'production';
$secureCookie = is_truthy(env_value('SESSION_COOKIE_SECURE', $production ? '1' : ''));
if ($production) {
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
    ini_set('log_errors', '1');
    error_reporting(E_ALL);
}
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
ini_set('session.use_strict_mode', '1');
ini_set('session.cookie_secure', $secureCookie ? '1' : '0');
session_start();
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');

function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }
    return (string)$_SESSION['_csrf_token'];
}

function csrf_input(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function flash(string $message, string $category = 'info'): void
{
    $_SESSION['_flashes'][] = [$category, $message];
}

function take_flashes(): array
{
    $messages = $_SESSION['_flashes'] ?? [];
    unset($_SESSION['_flashes']);
    return $messages;
}

function show_flashes(): void
{
    foreach (take_flashes() as [$category, $message]) {
        echo '<div class="notice alert ' . e($category) . '" role="alert">' . e($message) . '</div>';
    }
}

function url_for(string $path, array $parameters = []): string
{
    $path = route_url($path);
    $query = http_build_query(array_filter($parameters, static fn($value) => $value !== null && $value !== ''));
    return $path . ($query !== '' ? '?' . $query : '');
}

function app_base_path(): string
{
    $directory = str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/index.php')));
    return $directory === '/' || $directory === '.' ? '' : rtrim($directory, '/');
}

function route_url(string $path): string
{
    $base = app_base_path();
    return $base . ($path === '/' ? '/' : '/' . ltrim($path, '/'));
}

function redirect_to(string $url): never
{
    $base = app_base_path();
    if ($base !== '' && str_starts_with($url, '/') && !str_starts_with($url, $base . '/') && $url !== $base) {
        $url = $base . $url;
    }
    header('Location: ' . $url, true, 302);
    exit;
}

function safe_redirect_target(string $target): bool
{
    if ($target === '' || str_contains($target, '\\') || preg_match('/[\x00-\x1F]/', $target)) {
        return false;
    }
    $parts = parse_url($target);
    return $parts !== false && empty($parts['scheme']) && empty($parts['host'])
        && str_starts_with($parts['path'] ?? '', '/') && !str_starts_with($parts['path'] ?? '', '//');
}

function require_authentication(): void
{
    if (empty($_SESSION['authenticated'])) {
        $next = $_SERVER['REQUEST_URI'] ?? '/database';
        redirect_to(url_for('/login', ['next' => $next]));
    }
}

function page_start(string $title, string $subtitle = 'ค้นหาและอ้างอิงข้อมูลวัสดุ', string $active = ''): void
{
    $authenticated = !empty($_SESSION['authenticated']);
    ?>
<!doctype html>
<html lang="th" data-theme="corporate">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#f4f7fb">
  <title><?= e($title) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/daisyui@4.12.24/dist/full.min.css" rel="stylesheet" type="text/css">
  <link rel="stylesheet" href="<?= e(route_url('/static/style.css')) ?>">
</head>
<body class="<?= $active === 'search' ? 'search-home' : '' ?>">
  <header class="topbar navbar">
    <div class="navbar-inner">
      <a class="brand brand-link" href="<?= e(route_url('/')) ?>">
        <span class="logo" aria-hidden="true">M</span>
        <span><strong>Material Finder</strong><small><?= e($subtitle) ?></small></span>
      </a>
      <nav class="main-nav" aria-label="เมนูหลัก">
        <a class="btn btn-ghost nav-link<?= $active === 'search' ? ' is-active' : '' ?>" href="<?= e(route_url('/')) ?>">หน้าค้นหา</a>
        <?php if ($authenticated): ?>
          <a class="btn btn-ghost nav-link<?= $active === 'database' ? ' is-active' : '' ?>" href="<?= e(route_url('/database')) ?>">ฐานข้อมูล</a>
          <form class="logout-form" method="post" action="<?= e(route_url('/logout')) ?>"><?= csrf_input() ?><button class="btn btn-outline btn-sm" type="submit">ออกจากระบบ</button></form>
        <?php else: ?>
          <a class="btn btn-primary btn-sm login-link" href="<?= e(route_url('/login')) ?>">เข้าสู่ระบบ</a>
        <?php endif; ?>
      </nav>
    </div>
  </header>
<?php
}

function page_end(): void
{
    echo "\n</body>\n</html>";
}

function property_filter_form(array $context, string $prefix = 'filter-'): void
{
    ?>
    <details class="property-filters collapse collapse-arrow" <?= !empty($context['property_filters']) || !empty($context['property_range_values']) ? 'open' : '' ?>>
      <summary class="collapse-title">ค้นหาตามค่าคุณสมบัติวัสดุ</summary>
      <div class="collapse-content">
        <p class="hint">กรอกคุณสมบัติทีละช่องได้ ทุกช่องที่กรอกจะร่วมกันตัดผลให้แคบลง; ช่องตัวเลขค้นได้ทั้งช่วงมาตรฐานและค่า Cast/Product analysis จาก MTC เมื่อมีข้อมูล ถ้าระบุ max อย่างเดียวจะเทียบความใกล้เคียงตามหลักทศนิยมสุดท้าย</p>
        <div class="property-filter-grid">
        <?php foreach (PROPERTY_FILTER_FIELDS as $field => $label): ?>
          <div class="property-filter">
            <label for="<?= e($prefix . $field) ?>"><?= e($label) ?></label>
            <input class="input input-bordered input-sm" id="<?= e($prefix . $field) ?>" name="<?= e($field) ?>" value="<?= e($context['property_input_values'][$field] ?? '') ?>" placeholder="<?= in_array($field, PROPERTY_RANGE_FIELDS, true) ? 'ข้อความ หรือช่วง/ค่า เช่น 0.06-0.14' : 'ค้นหาข้อความ' ?>">
          </div>
        <?php endforeach; ?>
        </div>
        <p class="hint">ค่าความแข็งใช้สเกลแรกที่ระบุในฐานข้อมูล ส่วน Cast analysis และ Product analysis จะแสดงแยกในรายละเอียดเมื่อ MTC มีข้อมูล</p>
      </div>
    </details>
    <?php
}

function render_material_detail(array $selected, array $analyses, string $returnTo, bool $database = false): void
{
    $chemicalLabels = array_slice(PROPERTY_FILTER_FIELDS, 0, 16, true);
    $mechanical = [
        'tensile_strength' => 'Tensile Strength',
        'yield_strength' => 'Yield Strength',
        'elongation' => 'Elongation',
        'hardness' => 'Hardness',
        'heat_treatment' => 'Heat Treatment',
    ];
    ?>
<section class="panel card details" id="<?= $database ? 'details' : 'result-details' ?>">
  <div class="section-head"><div><h2>รายละเอียดวัสดุ</h2><p>ข้อมูลอ้างอิงจากระเบียนในฐานข้อมูล</p></div><span class="badge badge-primary badge-outline pill"><?= e($selected['material_type'] ?: 'ไม่ระบุประเภท') ?></span></div>
  <h2 class="material-title"><?= e($selected['material_code']) ?> <small><?= e($selected['material_name']) ?></small></h2>
  <p><a class="btn btn-outline button secondary" href="<?= e(url_for('/materials/' . (int)$selected['id'] . '/substitutes', ['return_to' => $returnTo])) ?>">หาวัสดุที่คุณสมบัติเชิงกลใกล้เคียง</a></p>
  <div class="detail-grid">
    <div class="subpanel">
      <h3>ข้อมูลทั่วไป</h3>
      <dl>
        <?php if (!$database): ?><dt>Material Code</dt><dd><?= e($selected['material_code'] ?: '—') ?></dd><dt>Material Name</dt><dd><?= e($selected['material_name'] ?: '—') ?></dd><?php endif; ?>
        <dt>Standard</dt><dd><?= e($selected['standard'] ?: '—') ?></dd>
        <dt>Type</dt><dd><?= e($selected['material_type'] ?: '—') ?></dd>
        <dt>Description</dt><dd><?= e($selected['description'] ?: '—') ?></dd>
      </dl>
      <h3>คุณสมบัติเชิงกล</h3>
      <div class="table-wrap"><table class="table table-zebra"><thead><tr><th>Property</th><th>Value</th></tr></thead><tbody>
      <?php foreach ($mechanical as $field => $label): ?><tr><td><?= e($label) ?></td><td><?= e($selected[$field] ?: '—') ?></td></tr><?php endforeach; ?>
      </tbody></table></div>
      <h3>ผลทดสอบจาก MTC</h3><div class="test-results"><?= e($selected['test_results'] ?: '—') ?></div>
    </div>
    <div class="subpanel">
      <h3>องค์ประกอบทางเคมีตามมาตรฐาน</h3>
      <div class="table-wrap"><table class="table table-zebra"><thead><tr><th>ธาตุ</th><th>ข้อกำหนดของเกรด</th><th>Cast analysis</th><th>Product analysis</th></tr></thead><tbody>
      <?php foreach ($chemicalLabels as $field => $label): ?>
        <tr><td><?= e($label) ?></td><td><?= e($selected[$field] ?: '—') ?></td><td><?= e($analyses['cast'][$field] ?? '—') ?></td><td><?= e($analyses['product'][$field] ?? '—') ?></td></tr>
      <?php endforeach; ?>
      </tbody></table></div>
      <h3>หมายเหตุ / แหล่งอ้างอิง</h3><p><?= e($selected['source_note'] ?: 'ยังไม่มีหมายเหตุ') ?></p>
    </div>
  </div>
  <p class="info alert alert-info">ⓘ ข้อมูลตัวอย่างสำหรับทดลองระบบเท่านั้น ควรตรวจสอบค่าจากมาตรฐานฉบับที่ใช้งานจริงและ Material Test Certificate (MTC) ก่อนนำไปใช้ทางวิศวกรรม</p>
</section>
<?php
}

function query_url_parameters(array $context): array
{
    return array_merge([
        'q' => $context['q'],
        'standard' => $context['chosen_standard'],
        'material_type' => $context['chosen_type'],
    ], $context['search_filters']);
}

function render_pagination(array $context, string $path): void
{
    if ($context['total_pages'] <= 1) {
        return;
    }
    $base = query_url_parameters($context);
    ?>
<nav class="pagination" aria-label="หน้าผลการค้นหา">
  <?php if ($context['page'] > 1): ?><a class="btn btn-outline button secondary" href="<?= e(url_for($path, $base + ['page' => $context['page'] - 1])) ?>#results">‹ ก่อนหน้า</a><?php else: ?><span class="btn btn-outline button secondary disabled" aria-disabled="true">‹ ก่อนหน้า</span><?php endif; ?>
  <span class="pagination-status">หน้า <?= (int)$context['page'] ?> / <?= (int)$context['total_pages'] ?></span>
  <?php if ($context['page'] < $context['total_pages']): ?><a class="btn btn-outline button secondary" href="<?= e(url_for($path, $base + ['page' => $context['page'] + 1])) ?>#results">ถัดไป ›</a><?php else: ?><span class="btn btn-outline button secondary disabled" aria-disabled="true">ถัดไป ›</span><?php endif; ?>
</nav>
<?php
}

function render_material_table(array $context, string $returnTo, bool $database = false): void
{
    $path = $database ? '/database' : '/';
    $columnCount = $database ? 12 : 11;
    ?>
<form class="compare-selection" method="get" action="<?= e(route_url('/compare')) ?>">
  <input type="hidden" name="return_to" value="<?= e($returnTo) ?>">
  <p class="hint">เลือกวัสดุ 2–4 รายการในหน้านี้เพื่อเปรียบเทียบคุณสมบัติ</p>
  <div class="table-wrap"><table class="table table-zebra">
    <thead><tr><th>เลือก</th><th>รหัสวัสดุ</th><th>ชื่อวัสดุ</th><th>มาตรฐาน</th><th>C</th><th>Si</th><th>Mn</th><th>Cr</th><th>Ni</th><th>ประเภท</th><th>รายละเอียด</th><?php if ($database): ?><th>จัดการ</th><?php endif; ?></tr></thead>
    <tbody>
    <?php if ($context['materials']): foreach ($context['materials'] as $material): ?>
      <tr <?= !empty($context['selected']) && (string)$material['id'] === (string)$context['selected']['id'] ? 'class="selected"' : '' ?>>
        <td><input class="compare-checkbox checkbox checkbox-primary" type="checkbox" name="material_id[]" value="<?= (int)$material['id'] ?>" aria-label="เลือก <?= e($material['material_code']) ?> เพื่อเปรียบเทียบ"></td>
        <td><strong><?= e($material['material_code']) ?></strong></td><td><?= e($material['material_name']) ?></td><td><?= e($material['standard'] ?: '—') ?></td>
        <td><?= e($material['carbon'] ?: '—') ?></td><td><?= e($material['silicon'] ?: '—') ?></td><td><?= e($material['manganese'] ?: '—') ?></td><td><?= e($material['chromium'] ?: '—') ?></td><td><?= e($material['nickel'] ?: '—') ?></td>
        <td><span class="badge badge-primary badge-outline pill"><?= e($material['material_type'] ?: 'ไม่ระบุ') ?></span></td>
        <td><a class="btn btn-ghost btn-sm button small" href="<?= e(url_for($path, array_merge(query_url_parameters($context), ['selected' => $material['id'], 'page' => $context['page']])) . ($database ? '#details' : '#result-details')) ?>">ดูรายละเอียด</a></td>
        <?php if ($database): ?><td><a class="btn btn-outline btn-sm button small" href="<?= e(url_for('/database', array_merge(query_url_parameters($context), ['edit_id' => (int)$material['id']]))) ?>">แก้ไข</a> <button class="btn btn-error btn-sm danger small" type="submit" form="delete-material-<?= (int)$material['id'] ?>" aria-label="ลบ <?= e($material['material_code']) ?>">ลบ</button></td><?php endif; ?>
      </tr>
    <?php endforeach; else: ?>
      <tr><td colspan="<?= $columnCount ?>" class="empty"><?= $database ? 'ไม่พบข้อมูล ลองเปลี่ยนคำค้นหา หรือเพิ่มวัสดุใหม่' : 'ไม่พบข้อมูล ลองเปลี่ยนคำค้นหาหรือเงื่อนไข' ?></td></tr>
    <?php endif; ?>
    </tbody>
  </table></div>
  <?php if ($context['materials']): ?><button class="btn btn-primary primary" type="submit">เปรียบเทียบวัสดุ</button><?php endif; ?>
</form>
<?php
    if ($database) {
        foreach ($context['materials'] as $material) {
            ?>
<form id="delete-material-<?= (int)$material['id'] ?>" method="post" action="<?= e(route_url('/materials/' . (int)$material['id'] . '/delete')) ?>" onsubmit="return confirm('ยืนยันลบวัสดุรายการนี้หรือไม่?');">
  <?= csrf_input() ?>
  <input type="hidden" name="q" value="<?= e($context['q']) ?>">
  <input type="hidden" name="standard" value="<?= e($context['chosen_standard']) ?>">
  <input type="hidden" name="material_type" value="<?= e($context['chosen_type']) ?>">
  <input type="hidden" name="page" value="<?= (int)$context['page'] ?>">
</form>
<?php
        }
    }
    render_pagination($context, $path);
}

function render_add_material_form(): void
{
    ?>
<form id="add-form" class="add-form hidden" method="post" action="<?= e(route_url('/materials/add')) ?>">
  <?= csrf_input() ?>
  <h3>เพิ่มข้อมูลวัสดุ</h3>
  <div class="form-grid">
    <label>รหัสวัสดุ *<input name="material_code" required placeholder="เช่น SA GRADE C"></label>
    <label>ชื่อวัสดุ *<input name="material_name" required placeholder="Material name / Grade"></label>
    <label>มาตรฐาน<input name="standard" placeholder="ASTM A210/A210M"></label>
    <label>ประเภท<select name="material_type"><option>Carbon Steel</option><option>Alloy Steel</option><option>Stainless Steel</option><option>Other</option></select></label>
    <?php foreach (CHEMICAL_FIELDS as $field): ?><label><?= e(ucwords(str_replace('_', ' ', $field))) ?><input name="<?= e($field) ?>"></label><?php endforeach; ?>
    <label>Tensile strength<input name="tensile_strength"></label><label>Yield strength<input name="yield_strength"></label>
    <label>Elongation<input name="elongation"></label><label>Hardness<input name="hardness"></label>
    <label class="wide">Heat treatment<input name="heat_treatment"></label>
    <label class="wide">ผลทดสอบจาก MTC<textarea name="test_results" rows="4"></textarea></label>
    <label class="wide">คำอธิบาย<input name="description"></label>
    <label class="wide">แหล่งอ้างอิง / หมายเหตุ<input name="source_note"></label>
  </div>
  <button class="btn btn-primary primary">บันทึกวัสดุ</button>
</form>
<?php
}

function render_edit_material_form(array $material): void
{
    ?>
<form class="panel card add-form" method="post" action="<?= e(route_url('/materials/' . (int)$material['id'] . '/edit')) ?>">
  <?= csrf_input() ?>
  <h2>แก้ไขข้อมูลวัสดุ: <?= e($material['material_code']) ?></h2>
  <div class="form-grid">
    <label>รหัสวัสดุ *<input name="material_code" required value="<?= e($material['material_code'] ?? '') ?>"></label>
    <label>ชื่อวัสดุ *<input name="material_name" required value="<?= e($material['material_name'] ?? '') ?>"></label>
    <label>มาตรฐาน<input name="standard" value="<?= e($material['standard'] ?? '') ?>"></label>
    <label>ประเภท<select name="material_type"><?php foreach (['Carbon Steel', 'Alloy Steel', 'Stainless Steel', 'Other'] as $type): ?><option value="<?= e($type) ?>" <?= ($material['material_type'] ?? '') === $type ? 'selected' : '' ?>><?= e($type) ?></option><?php endforeach; ?></select></label>
    <?php foreach (CHEMICAL_FIELDS as $field): ?><label><?= e(ucwords(str_replace('_', ' ', $field))) ?><input name="<?= e($field) ?>" value="<?= e($material[$field] ?? '') ?>"></label><?php endforeach; ?>
    <label>Tensile strength<input name="tensile_strength" value="<?= e($material['tensile_strength'] ?? '') ?>"></label>
    <label>Yield strength<input name="yield_strength" value="<?= e($material['yield_strength'] ?? '') ?>"></label>
    <label>Elongation<input name="elongation" value="<?= e($material['elongation'] ?? '') ?>"></label>
    <label>Hardness<input name="hardness" value="<?= e($material['hardness'] ?? '') ?>"></label>
    <label class="wide">Heat treatment<input name="heat_treatment" value="<?= e($material['heat_treatment'] ?? '') ?>"></label>
    <label class="wide">ผลทดสอบจาก MTC<textarea name="test_results" rows="4"><?= e($material['test_results'] ?? '') ?></textarea></label>
    <label class="wide">คำอธิบาย<textarea name="description" rows="3"><?= e($material['description'] ?? '') ?></textarea></label>
    <label class="wide">แหล่งอ้างอิง / หมายเหตุ<textarea name="source_note" rows="3"><?= e($material['source_note'] ?? '') ?></textarea></label>
  </div>
  <button class="btn btn-primary primary">บันทึกการแก้ไข</button>
  <a class="btn btn-outline button secondary" href="<?= e(route_url('/database')) ?>">ยกเลิก</a>
</form>
<?php
}

function render_search_page(): void
{
    $hasSearch = false;
    foreach (array_merge(['q'], array_keys(PROPERTY_FILTER_FIELDS)) as $key) {
        if (trim((string)($_GET[$key] ?? '')) !== '') {
            $hasSearch = true;
            break;
        }
    }
    foreach (PROPERTY_RANGE_FIELDS as $field) {
        foreach (['_range', '_min', '_max'] as $suffix) {
            if (trim((string)($_GET[$field . $suffix] ?? '')) !== '') {
                $hasSearch = true;
                break 2;
            }
        }
    }
    $context = $hasSearch ? query_context() : [
        'materials' => [], 'total_materials' => 0, 'page' => 1,
        'total_pages' => 1, 'first_result' => 0, 'last_result' => 0,
        'selected' => null, 'q' => trim((string)($_GET['q'] ?? '')),
        'property_filters' => [], 'property_input_values' => [],
        'property_range_values' => [], 'search_filters' => [],
        'analysis_values' => ['cast' => [], 'product' => []],
    ];
    page_start('ค้นหาวัสดุ | Material Finder', 'ค้นหาและอ้างอิงข้อมูลวัสดุ', 'search');
    ?>
<main class="home-main">
  <section class="home-hero card">
    <div class="home-hero-content">
      <span class="eyebrow"><span class="eyebrow-dot"></span> MATERIAL REFERENCE</span>
      <h1>ค้นหาวัสดุที่คุณต้องการ</h1>
      <p>ค้นหาจากรหัสวัสดุ ชื่อ Grade มาตรฐาน หรือค่าคุณสมบัติของวัสดุ</p>
      <form class="home-search" method="get" action="<?= e(route_url('/')) ?>" role="search">
        <label class="visually-hidden" for="material-query">คำค้นหาวัสดุ</label>
        <input class="input input-bordered" id="material-query" name="q" value="<?= e($context['q']) ?>" placeholder="เช่น SA GRADE C หรือ ASTM A210" autofocus>
        <?php property_filter_form($context, 'home-filter-'); ?>
        <button class="btn btn-primary primary" type="submit">ค้นหาวัสดุ <span aria-hidden="true">→</span></button>
      </form>
      <?php if ($hasSearch): ?>
      <section class="home-search-matches" aria-live="polite"><strong>วัสดุที่พบ (<?= (int)$context['total_materials'] ?> รายการ)</strong>
        <?php if ($context['materials']): ?><ul><?php foreach ($context['materials'] as $material): ?><li><a href="<?= e(url_for('/', array_merge(['q' => $context['q'], 'selected' => $material['id'], 'page' => $context['page']], $context['search_filters']))) ?>#result-details"><?= e($material['material_name'] ?: $material['material_code']) ?></a></li><?php endforeach; ?></ul><?php else: ?><p>ไม่พบวัสดุที่ตรงกับคำค้นหา</p><?php endif; ?>
      </section>
      <?php endif; ?>
      <div class="home-links"><span>หรือ</span><a class="btn btn-ghost" href="<?= e(route_url('/database')) ?>">เลือกดูฐานข้อมูลวัสดุทั้งหมด <span aria-hidden="true">↗</span></a></div>
    </div>
  </section>
  <?php if ($hasSearch): ?>
  <section class="panel card home-results" id="results">
    <?php show_flashes(); ?>
    <div class="section-head"><div><h2>ผลการค้นหา</h2><p>พบ <?= (int)$context['total_materials'] ?> รายการ <span class="result-range">แสดง <?= (int)$context['first_result'] ?>–<?= (int)$context['last_result'] ?></span></p></div></div>
    <?php render_material_table($context, 'index'); ?>
  </section>
  <?php if (!empty($context['selected'])): render_material_detail($context['selected'], $context['analysis_values'], 'index'); endif; ?>
  <?php endif; ?>
</main>
<?php
    page_end();
}

function render_database_page(): void
{
    $context = query_context();
    $editMaterial = null;
    $editId = filter_var($_GET['edit_id'] ?? null, FILTER_VALIDATE_INT);
    if ($editId !== false && $editId !== null && $editId > 0) {
        $editRows = fetch_materials_by_ids([$editId]);
        $editMaterial = $editRows[0] ?? null;
        if ($editMaterial === null) {
            flash('ไม่พบวัสดุที่ต้องการแก้ไข', 'error');
        }
    }
    page_start('ฐานข้อมูลวัสดุ | Material Finder', 'ฐานข้อมูลวัสดุ', 'database');
    ?>
<main class="layout">
  <aside class="panel card filters">
    <h2>⚑ ตัวกรองการค้นหา</h2>
    <form method="get" action="<?= e(route_url('/database')) ?>">
      <label>คำค้นหา / รหัสวัสดุ</label><input name="q" value="<?= e($context['q']) ?>" placeholder="เช่น SA GRADE C">
      <label>มาตรฐาน (Standard)</label>
      <select name="standard"><option value="">ทุกมาตรฐาน</option><?php foreach ($context['standards'] as $item): ?><option value="<?= e($item) ?>" <?= $context['chosen_standard'] === $item ? 'selected' : '' ?>><?= e($item) ?></option><?php endforeach; ?></select>
      <label>ประเภทวัสดุ</label>
      <select name="material_type"><option value="">ทุกประเภท</option><?php foreach (['Carbon Steel', 'Alloy Steel', 'Stainless Steel', 'Other'] as $type): ?><option value="<?= e($type) ?>" <?= $context['chosen_type'] === $type ? 'selected' : '' ?>><?= e($type) ?></option><?php endforeach; ?></select>
      <?php property_filter_form($context); ?>
      <div class="hint">ค่าความแข็งใช้สเกลแรกที่ระบุในฐานข้อมูล</div>
      <button class="btn btn-primary primary full">ค้นหา</button>
      <a class="btn btn-outline button secondary full" href="<?= e(route_url('/database')) ?>">ล้างตัวกรอง</a>
    </form>
    <hr>
    <h3>เพิ่มคอลัมน์ในอนาคต</h3>
    <p class="muted">ตัวอย่าง: เพิ่ม Aluminum, Copper หรือค่าคุณสมบัติใหม่ลงในฐานข้อมูล</p>
    <form method="post" action="<?= e(route_url('/admin/add-column')) ?>"><?= csrf_input() ?>
      <label>ชื่อคอลัมน์ (อังกฤษ)</label><input name="column_name" placeholder="เช่น aluminum" pattern="[A-Za-z_][A-Za-z0-9_]*" required>
      <label>ชนิดข้อมูล</label><select name="column_type"><option>TEXT</option><option>REAL</option><option>INTEGER</option><option>NUMERIC</option></select>
      <button class="btn btn-outline secondary full">＋ เพิ่มคอลัมน์</button>
    </form>
    <p class="warning">หน้านี้และทุกหน้าที่อ่านข้อมูลต้องเข้าสู่ระบบก่อนใช้งาน</p>
  </aside>
  <section class="content">
    <?php show_flashes(); ?>
    <section class="panel card" id="results">
      <div class="section-head"><div><h1>ผลการค้นหา</h1><p>พบ <?= (int)$context['total_materials'] ?> รายการ • แสดง <?= (int)$context['first_result'] ?>–<?= (int)$context['last_result'] ?></p></div>
        <button class="btn btn-primary primary" type="button" onclick="document.getElementById('add-form').classList.toggle('hidden')">＋ เพิ่มวัสดุใหม่</button></div>
      <?php render_add_material_form(); ?>
      <?php if ($editMaterial !== null): render_edit_material_form($editMaterial); endif; ?>
      <?php render_material_table($context, 'database', true); ?>
    </section>
    <?php if (!empty($context['selected'])): render_material_detail($context['selected'], $context['analysis_values'], 'database', true); endif; ?>
  </section>
</main>
<?php
    page_end();
}

function render_login_page(string $next, bool $configurationMissing): void
{
    page_start('เข้าสู่ระบบ | Material Finder', 'เข้าสู่ระบบเพื่อใช้งานฐานข้อมูลวัสดุ');
    ?>
<main class="auth-main"><section class="panel card auth-panel">
  <span class="eyebrow">MATERIAL REFERENCE</span><h1>เข้าสู่ระบบ</h1>
  <p class="muted">กรุณาเข้าสู่ระบบก่อนเข้าดูและจัดการฐานข้อมูลวัสดุ</p>
  <?php show_flashes(); ?>
  <?php if ($configurationMissing): ?><div class="notice alert alert-error" role="alert">ยังไม่ได้ตั้งค่าบัญชีผู้ใช้ กรุณากำหนด LOGIN_USERNAME และ LOGIN_PASSWORD ในไฟล์ .env</div><?php endif; ?>
  <form method="post" action="<?= e(route_url('/login')) ?>"><?= csrf_input() ?>
    <input type="hidden" name="next" value="<?= e($next) ?>">
    <label for="username">ชื่อผู้ใช้</label><input class="input input-bordered" id="username" name="username" autocomplete="username" required autofocus>
    <label for="password">รหัสผ่าน</label><input class="input input-bordered" id="password" name="password" type="password" autocomplete="current-password" required>
    <button class="btn btn-primary primary full" type="submit">เข้าสู่ระบบ</button>
  </form>
</section></main>
<?php
    page_end();
}

function render_compare_page(array $materials, string $returnTo): void
{
    page_start('เปรียบเทียบวัสดุ | Material Finder', 'เปรียบเทียบคุณสมบัติวัสดุ');
    ?>
<main class="compare-main"><section class="panel card">
  <div class="section-head"><div><h1>เปรียบเทียบวัสดุ</h1><p>เปรียบเทียบข้อมูลที่บันทึกไว้ของวัสดุ <?= count($materials) ?> รายการ</p></div><a class="btn btn-outline button secondary" href="<?= e(route_url($returnTo === 'database' ? '/database' : '/')) ?>">กลับไปเลือกรายการ</a></div>
  <div class="table-wrap"><table class="table table-zebra comparison-table">
    <colgroup><col class="comparison-property-column"><col span="<?= count($materials) ?>"></colgroup>
    <thead><tr><th scope="col">คุณสมบัติ</th><?php foreach ($materials as $material): ?><th scope="col"><?= e($material['material_code']) ?><br><span class="muted"><?= e($material['material_name']) ?></span></th><?php endforeach; ?></tr></thead>
    <tbody><?php foreach (COMPARISON_SECTIONS as $section => $fields): ?><tr class="comparison-section"><th scope="rowgroup" colspan="<?= count($materials) + 1 ?>"><?= e($section) ?></th></tr><?php foreach ($fields as $field => $label): ?><tr><th scope="row"><?= e($label) ?></th><?php foreach ($materials as $material): ?><td><?= e($material[$field] ?: '—') ?></td><?php endforeach; ?></tr><?php endforeach; ?><?php endforeach; ?></tbody>
  </table></div>
  <p class="info alert alert-info">ⓘ ข้อมูลเป็นค่าตามที่บันทึกในฐานข้อมูล โปรดตรวจสอบมาตรฐานฉบับที่ใช้งานจริงและ Material Test Certificate (MTC) ก่อนนำไปใช้ทางวิศวกรรม</p>
</section></main>
<?php
    page_end();
}

function render_substitutes_page(array $source, array $candidates, string $returnTo): void
{
    page_start('วัสดุคุณสมบัติใกล้เคียง | Material Finder', 'ค้นหาวัสดุคุณสมบัติใกล้เคียง');
    ?>
<main class="compare-main"><section class="panel card">
  <div class="section-head"><div><h1>วัสดุที่คุณสมบัติเชิงกลใกล้เคียง</h1><p>วัสดุต้นแบบ: <strong><?= e($source['material_code']) ?></strong> — <?= e($source['material_name']) ?></p></div><a class="btn btn-outline button secondary" href="<?= e(route_url($returnTo === 'database' ? '/database' : '/')) ?>">กลับไปหน้ารายการ</a></div>
  <p class="info alert alert-info">รายการนี้เป็นเพียงการคัดกรองเบื้องต้น โดยจัดอันดับจากค่าที่บันทึกของ Tensile strength, Yield strength และ Elongation ต้องมีข้อมูลตัวเลขที่เทียบกันได้อย่างน้อย 2 ค่า ค่าช่วงใช้ค่ากลาง ส่วนค่า min/max ใช้ขอบเขตที่ระบุ ไม่ได้ยืนยันว่าใช้แทนกันได้ และไม่ได้พิจารณาส่วนผสมเคมี มาตรฐาน รูปทรง กระบวนการผลิต อุณหภูมิ หรือข้อกำหนดของงาน</p>
  <?php if ($candidates): ?><div class="table-wrap"><table class="table table-zebra comparison-table substitute-table">
    <colgroup><col class="substitute-material-column"><col class="substitute-standard-column"><col class="substitute-property-column"><col class="substitute-values-column"><col class="substitute-difference-column"></colgroup>
    <thead><tr><th scope="col">อันดับ / วัสดุ</th><th scope="col">ประเภท / มาตรฐาน</th><th scope="col">คุณสมบัติที่เทียบได้</th><th scope="col">ค่าต้นแบบ → ค่าที่พบ</th><th scope="col">ความต่างเฉลี่ย</th></tr></thead><tbody>
    <?php foreach ($candidates as $index => $candidate): ?><tr>
      <th scope="row"><?= $index + 1 ?>. <?= e($candidate['material']['material_code']) ?><br><span class="muted"><?= e($candidate['material']['material_name']) ?></span></th>
      <td><?= e($candidate['material']['material_type'] ?: 'ไม่ระบุประเภท') ?><br><?= e($candidate['material']['standard'] ?: 'ไม่ระบุมาตรฐาน') ?></td>
      <td><?php foreach ($candidate['property_differences'] as $i => $item): ?><?= $i ? '<br>' : '' ?><?= e($item['label']) ?><?php endforeach; ?></td>
      <td><?php foreach ($candidate['property_differences'] as $i => $item): ?><?= $i ? '<br>' : '' ?><?= e($item['source_value']) ?> → <?= e($item['candidate_value']) ?><?php endforeach; ?></td>
      <td><?= number_format((float)$candidate['average_difference'], 1) ?>%</td>
    </tr><?php endforeach; ?>
    </tbody></table></div><?php else: ?><p class="empty">ยังไม่มีวัสดุอื่นที่มีข้อมูลตัวเลขเทียบกันได้อย่างน้อย 2 คุณสมบัติ</p><?php endif; ?>
  <p class="info alert alert-info">ก่อนพิจารณาใช้วัสดุใดแทนกัน โปรดให้วิศวกรตรวจสอบมาตรฐานและฉบับแก้ไข ข้อกำหนดการออกแบบ องค์ประกอบทางเคมี การอบชุบ รูปแบบผลิตภัณฑ์ สภาวะใช้งาน และ Material Test Certificate (MTC) ให้ครบถ้วน</p>
</section></main>
<?php
    page_end();
}

function handle_request(): void
{
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $base = app_base_path();
    if ($base !== '' && ($path === $base || str_starts_with($path, $base . '/'))) {
        $path = substr($path, strlen($base)) ?: '/';
    }
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $publicPaths = ['/', '/login', '/healthz', '/compare'];
    $isSubstitutePath = preg_match('#^/materials/\d+/substitutes$#', $path) === 1;
    if (!in_array($path, $publicPaths, true) && !$isSubstitutePath) {
        require_authentication();
    }
    if ($method === 'POST') {
        $expected = (string)($_SESSION['_csrf_token'] ?? '');
        $submitted = (string)($_POST['csrf_token'] ?? '');
        if ($expected === '' || !hash_equals($expected, $submitted)) {
            http_response_code(400);
            echo 'Invalid CSRF token';
            return;
        }
    }

    if ($path === '/healthz' && $method === 'GET') {
        db()->query('SELECT COUNT(*) FROM materials')->fetchColumn();
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['status' => 'ok'], JSON_UNESCAPED_UNICODE);
        return;
    }
    if ($path === '/api/materials' && $method === 'GET') {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(filtered_materials(trim((string)($_GET['q'] ?? ''))), JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        return;
    }
    if ($path === '/' && $method === 'GET') {
        render_search_page();
        return;
    }
    if ($path === '/login' && in_array($method, ['GET', 'POST'], true)) {
        $next = (string)($_POST['next'] ?? $_GET['next'] ?? '');
        $safeNext = safe_redirect_target($next) ? $next : '/';
        if (!empty($_SESSION['authenticated'])) {
            redirect_to($safeNext);
        }
        $username = env_value('LOGIN_USERNAME');
        $password = getenv('LOGIN_PASSWORD') === false ? '' : (string)getenv('LOGIN_PASSWORD');
        $missingConfiguration = $username === '' || $password === '';
        if ($method === 'POST') {
            $usernameMatches = hash_equals($username, (string)($_POST['username'] ?? ''));
            $passwordMatches = hash_equals($password, (string)($_POST['password'] ?? ''));
            if ($missingConfiguration) {
                flash('กรุณาตั้งค่า LOGIN_USERNAME และ LOGIN_PASSWORD ในไฟล์ .env ก่อนใช้งาน', 'error');
            } elseif ($usernameMatches && $passwordMatches) {
                session_regenerate_id(true);
                $_SESSION = ['authenticated' => true];
                redirect_to($safeNext);
            } else {
                flash('ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง', 'error');
            }
        }
        render_login_page(safe_redirect_target($next) ? $next : '', $missingConfiguration);
        return;
    }
    if ($path === '/logout' && $method === 'POST') {
        $_SESSION = [];
        session_regenerate_id(true);
        redirect_to('/login');
    }
    if ($path === '/database' && $method === 'GET') {
        render_database_page();
        return;
    }
    if ($path === '/compare' && $method === 'GET') {
        $rawIds = $_GET['material_id'] ?? [];
        $rawIds = is_array($rawIds) ? $rawIds : [$rawIds];
        $returnTo = in_array($_GET['return_to'] ?? 'index', ['index', 'database'], true) ? (string)($_GET['return_to'] ?? 'index') : 'index';
        if (count($rawIds) < 2 || count($rawIds) > 4 || count(array_unique($rawIds)) !== count($rawIds) || array_filter($rawIds, static fn($id) => !ctype_digit((string)$id))) {
            flash('กรุณาเลือกวัสดุ 2–4 รายการที่ไม่ซ้ำกันเพื่อเปรียบเทียบ', 'error');
            redirect_to($returnTo === 'database' ? '/database' : '/');
        }
        $materials = fetch_materials_by_ids(array_map('intval', $rawIds));
        if (count($materials) !== count($rawIds)) {
            flash('ไม่พบวัสดุบางรายการที่เลือก กรุณาเลือกใหม่', 'error');
            redirect_to($returnTo === 'database' ? '/database' : '/');
        }
        render_compare_page($materials, $returnTo);
        return;
    }
    if (preg_match('#^/materials/(\d+)/substitutes$#', $path, $match) && $method === 'GET') {
        $returnTo = in_array($_GET['return_to'] ?? 'index', ['index', 'database'], true) ? (string)($_GET['return_to'] ?? 'index') : 'index';
        $sourceRows = fetch_materials_by_ids([(int)$match[1]]);
        if (!$sourceRows) {
            flash('ไม่พบวัสดุที่ต้องการค้นหาวัสดุคุณสมบัติใกล้เคียง', 'error');
            redirect_to($returnTo === 'database' ? '/database' : '/');
        }
        render_substitutes_page($sourceRows[0], rank_similar_materials($sourceRows[0], all_materials()), $returnTo);
        return;
    }
    if ($path === '/materials/add' && $method === 'POST') {
        $fields = array_merge(
            ['material_code', 'material_name', 'standard', 'material_type', 'description'],
            CHEMICAL_FIELDS,
            ['tensile_strength', 'yield_strength', 'elongation', 'heat_treatment', 'hardness', 'test_results', 'source_note']
        );
        $data = [];
        foreach ($fields as $field) {
            $value = trim((string)($_POST[$field] ?? ''));
            $data[$field] = $value === '' ? null : $value;
        }
        if (empty($data['material_code']) || empty($data['material_name'])) {
            flash('กรุณากรอกรหัสวัสดุและชื่อวัสดุ', 'error');
            redirect_to('/database');
        }
        try {
            insert_material($data);
            flash('เพิ่มข้อมูลวัสดุเรียบร้อยแล้ว', 'success');
        } catch (PDOException $exception) {
            flash('ไม่สามารถเพิ่มข้อมูลวัสดุได้ กรุณาตรวจสอบรหัสซ้ำและการเชื่อมต่อฐานข้อมูล', 'error');
        }
        redirect_to(url_for('/database', ['q' => $data['material_code']]));
    }
    if (preg_match('#^/materials/(\d+)/edit$#', $path, $match) && $method === 'POST') {
        $id = (int)$match[1];
        $fields = array_merge(
            ['material_code', 'material_name', 'standard', 'material_type', 'description'],
            CHEMICAL_FIELDS,
            ['tensile_strength', 'yield_strength', 'elongation', 'heat_treatment', 'hardness', 'test_results', 'source_note']
        );
        $data = [];
        foreach ($fields as $field) {
            $value = trim((string)($_POST[$field] ?? ''));
            $data[$field] = $value === '' ? null : $value;
        }
        if (empty($data['material_code']) || empty($data['material_name'])) {
            flash('กรุณากรอกรหัสวัสดุและชื่อวัสดุ', 'error');
            redirect_to(url_for('/database', ['edit_id' => $id]));
        }
        try {
            if (!update_material_record($id, $data)) {
                flash('ไม่พบวัสดุที่ต้องการแก้ไข', 'error');
                redirect_to('/database');
            }
            flash('บันทึกการแก้ไขข้อมูลวัสดุแล้ว', 'success');
        } catch (PDOException $exception) {
            flash('บันทึกไม่ได้ อาจมีรหัสวัสดุซ้ำหรือฐานข้อมูลขัดข้อง', 'error');
            redirect_to(url_for('/database', ['edit_id' => $id]));
        }
        redirect_to(url_for('/database', ['q' => $data['material_code'], 'selected' => $id]));
    }
    if (preg_match('#^/materials/(\d+)/delete$#', $path, $match) && $method === 'POST') {
        if (!delete_material_record((int)$match[1])) {
            flash('ไม่พบวัสดุที่ต้องการลบ หรือไม่มีสิทธิ์ลบข้อมูล', 'error');
            redirect_to('/database');
        }
        flash('ลบข้อมูลแล้ว', 'success');
        redirect_to(url_for('/database', [
            'q' => trim((string)($_POST['q'] ?? '')),
            'standard' => trim((string)($_POST['standard'] ?? '')),
            'material_type' => trim((string)($_POST['material_type'] ?? '')),
            'page' => (int)($_POST['page'] ?? 1),
        ]));
    }
    if ($path === '/admin/add-column' && $method === 'POST') {
        $name = strtolower(trim((string)($_POST['column_name'] ?? '')));
        $type = strtoupper(trim((string)($_POST['column_type'] ?? 'TEXT')));
        try {
            ensure_extra_column($name, $type);
            flash('เพิ่มคอลัมน์ ' . $name . ' แล้ว (หรือมีอยู่แล้ว)', 'success');
        } catch (InvalidArgumentException $exception) {
            flash('ไม่สามารถเพิ่มคอลัมน์ได้: ' . $exception->getMessage(), 'error');
        }
        redirect_to('/database');
    }
    http_response_code(404);
    echo 'Not Found';
}

try {
    handle_request();
} catch (Throwable $exception) {
    error_log((string)$exception);
    http_response_code(500);
    echo 'เกิดข้อผิดพลาดในการเชื่อมต่อหรือประมวลผลข้อมูล กรุณาตรวจสอบการตั้งค่า PHP และฐานข้อมูล';
}
