<?php if (!defined('MATERIAL_APP')) { exit; } ?>
<main class="auth-main">
  <section class="panel card auth-panel">
    <span class="eyebrow">MATERIAL REFERENCE</span>
    <h1>เข้าสู่ระบบ</h1>
    <p class="muted">กรุณาเข้าสู่ระบบก่อนเข้าดูและจัดการฐานข้อมูลวัสดุ</p>
    <?= render_flashes(true) ?>
    <?php if ($configuration_missing): ?>
      <div class="notice alert alert-error" role="alert">
        ยังไม่ได้ตั้งค่าบัญชีผู้ใช้ กรุณากำหนด login_username และ login_password ในไฟล์ app/config.php
      </div>
    <?php endif; ?>
    <form method="post" action="<?= e(url('/login')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="next" value="<?= e($next_url) ?>">
      <label for="username">ชื่อผู้ใช้</label>
      <input class="input input-bordered" id="username" name="username" autocomplete="username" required autofocus>
      <label for="password">รหัสผ่าน</label>
      <input class="input input-bordered" id="password" name="password" type="password" autocomplete="current-password" required>
      <button class="btn btn-primary primary full" type="submit">เข้าสู่ระบบ</button>
    </form>
  </section>
</main>
