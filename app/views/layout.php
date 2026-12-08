<?php if (!defined('MATERIAL_APP')) { exit; } ?>
<!doctype html>
<html lang="th" data-theme="corporate">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#f4f7fb">
  <title><?= e($title) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/daisyui@4.12.24/dist/full.min.css" rel="stylesheet" type="text/css">
  <link rel="stylesheet" href="<?= e(base_path() . '/static/style.css') ?>">
</head>
<body class="<?= e($body_class) ?>">
  <header class="topbar navbar">
    <div class="navbar-inner">
      <a class="brand brand-link" href="<?= e(url('/')) ?>">
        <span class="logo" aria-hidden="true">M</span>
        <span>
          <strong>Material Finder</strong>
          <small><?= e($brand_subtitle) ?></small>
        </span>
      </a>
      <?= $header_tools ?>
      <?php if (is_authenticated()): ?>
        <nav class="main-nav" aria-label="เมนูหลัก">
          <a class="btn btn-ghost nav-link<?= $active_page === 'search' ? ' is-active' : '' ?>" href="<?= e(url('/')) ?>"<?= $active_page === 'search' ? ' aria-current="page"' : '' ?>>หน้าค้นหา</a>
          <a class="btn btn-ghost nav-link<?= $active_page === 'database' ? ' is-active' : '' ?>" href="<?= e(url('/database')) ?>"<?= $active_page === 'database' ? ' aria-current="page"' : '' ?>>ฐานข้อมูล</a>
          <form class="logout-form" method="post" action="<?= e(url('/logout')) ?>">
            <?= csrf_field() ?>
            <button class="btn btn-outline btn-sm" type="submit">ออกจากระบบ</button>
          </form>
        </nav>
      <?php else: ?>
        <nav class="main-nav" aria-label="เมนูหลัก">
          <a class="btn btn-ghost nav-link<?= $active_page === 'search' ? ' is-active' : '' ?>" href="<?= e(url('/')) ?>">หน้าค้นหา</a>
          <a class="btn btn-primary btn-sm login-link" href="<?= e(url('/login')) ?>">เข้าสู่ระบบ</a>
        </nav>
      <?php endif; ?>
    </div>
  </header>
  <?= $content ?>
</body>
</html>
