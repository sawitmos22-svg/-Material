<?php if (!defined('MATERIAL_APP')) { exit; }
$title = 'ฐานข้อมูลวัสดุ | Material Finder';
$brand_subtitle = 'ฐานข้อมูลวัสดุ';
$detailParams = function ($extra) use ($q, $chosen_standard, $chosen_type, $search_filters) {
    return array_merge(['q' => $q, 'standard' => $chosen_standard, 'material_type' => $chosen_type], $extra, $search_filters);
};
ob_start(); ?>
  <form class="global-search" method="get" action="<?= e(url('/database')) ?>">
    <input class="input input-bordered" name="q" value="<?= e($q) ?>" placeholder="ค้นหารหัสวัสดุ, Grade, Standard หรือส่วนผสมทางเคมี...">
    <button class="btn btn-primary" aria-label="ค้นหา">⌕</button>
  </form>
<?php $header_tools = ob_get_clean(); ?>
<main class="layout">
  <aside class="panel card filters">
    <h2>⚑ ตัวกรองการค้นหา</h2>
    <form method="get" action="<?= e(url('/database')) ?>">
      <label>คำค้นหา / รหัสวัสดุ</label>
      <input name="q" value="<?= e($q) ?>" placeholder="เช่น SA GRADE C">
      <label>มาตรฐาน (Standard)</label>
      <select name="standard"><option value="">ทุกมาตรฐาน</option>
        <?php foreach ($standards as $s): ?><option value="<?= e($s) ?>" <?= $chosen_standard === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
      </select>
      <label>ประเภทวัสดุ</label>
      <select name="material_type">
        <option value="">ทุกประเภท</option>
        <?php foreach (['Carbon Steel', 'Alloy Steel', 'Stainless Steel', 'Other'] as $t): ?>
        <option value="<?= e($t) ?>" <?= $chosen_type === $t ? 'selected' : '' ?>><?= e($t) ?></option>
        <?php endforeach; ?>
      </select>
      <details class="property-filters collapse collapse-arrow"<?= ($property_filters || $property_range_values) ? ' open' : '' ?>>
        <summary>ค้นหาตามค่าคุณสมบัติวัสดุ</summary>
        <p class="hint">กรอกคุณสมบัติทีละช่องได้ ทุกช่องที่กรอกจะร่วมกันตัดผลให้แคบลง; ช่องตัวเลขค้นได้ทั้งช่วงมาตรฐานและค่า Cast/Product analysis จาก MTC เมื่อมีข้อมูล ถ้าระบุ max อย่างเดียวจะเทียบความใกล้เคียงตามหลักทศนิยมสุดท้าย</p>
        <div class="property-filter-grid">
          <?php foreach ($property_filter_fields as list($field, $label)): ?>
          <div class="property-filter">
            <label for="filter-<?= e($field) ?>"><?= e($label) ?></label>
            <input id="filter-<?= e($field) ?>" name="<?= e($field) ?>" value="<?= e(isset($property_input_values[$field]) ? $property_input_values[$field] : '') ?>" placeholder="<?= in_array($field, $property_range_field_names, true) ? 'ข้อความ หรือช่วง/ค่า เช่น 0.06-0.14' : 'ค้นหาข้อความ' ?>">
          </div>
          <?php endforeach; ?>
        </div>
      </details>
      <div class="hint">ค่าความแข็งใช้สเกลแรกที่ระบุในฐานข้อมูล</div>
      <button class="btn btn-primary primary full">ค้นหา</button>
      <a class="btn btn-outline button secondary full" href="<?= e(url('/database')) ?>">ล้างตัวกรอง</a>
    </form>
    <hr>
    <h3>เพิ่มคอลัมน์ในอนาคต</h3>
    <p class="muted">ตัวอย่าง: เพิ่ม Aluminum, Copper หรือค่าคุณสมบัติใหม่ลงในฐานข้อมูล</p>
    <form method="post" action="<?= e(url('/admin/add-column')) ?>">
      <?= csrf_field() ?>
      <label>ชื่อคอลัมน์ (อังกฤษ)</label><input name="column_name" placeholder="เช่น aluminum" pattern="[A-Za-z_][A-Za-z0-9_]*" required>
      <label>ชนิดข้อมูล</label><select name="column_type"><option>TEXT</option><option>REAL</option><option>INTEGER</option><option>NUMERIC</option></select>
      <button class="btn btn-outline secondary full">＋ เพิ่มคอลัมน์</button>
    </form>
    <p class="warning">หน้านี้และทุกหน้าที่อ่านข้อมูลต้องเข้าสู่ระบบก่อนใช้งาน</p>
  </aside>

  <section class="content">
    <?= render_flashes() ?>
    <section class="panel card" id="results">
      <div class="section-head"><div><h1>ผลการค้นหา</h1><p>พบ <?= (int) $total_materials ?> รายการ • แสดง <?= (int) $first_result ?>–<?= (int) $last_result ?></p></div>
        <button class="btn btn-primary primary" onclick="document.getElementById('add-form').classList.toggle('hidden')">＋ เพิ่มวัสดุใหม่</button>
      </div>
      <form id="add-form" class="add-form hidden" method="post" action="<?= e(url('/materials/add')) ?>">
        <?= csrf_field() ?>
        <h3>เพิ่มข้อมูลวัสดุ</h3>
        <div class="form-grid">
          <label>รหัสวัสดุ *<input name="material_code" required placeholder="เช่น SA GRADE C"></label>
          <label>ชื่อวัสดุ *<input name="material_name" required placeholder="Material name / Grade"></label>
          <label>มาตรฐาน<input name="standard" placeholder="ASTM A210/A210M"></label>
          <label>ประเภท<select name="material_type"><option>Carbon Steel</option><option>Alloy Steel</option><option>Stainless Steel</option><option>Other</option></select></label>
          <label>Carbon<input name="carbon" placeholder="0.35 max"></label>
          <label>Silicon<input name="silicon" placeholder="0.10 min"></label>
          <label>Manganese<input name="manganese"></label><label>Chromium<input name="chromium"></label>
          <label>Nickel<input name="nickel"></label><label>Molybdenum<input name="molybdenum"></label>
          <label>Phosphorus<input name="phosphorus"></label><label>Sulfur<input name="sulfur"></label>
          <label>Copper<input name="copper"></label><label>Nitrogen<input name="nitrogen"></label>
          <label>Vanadium<input name="vanadium"></label>
          <label>Boron<input name="boron"></label><label>Niobium<input name="niobium"></label>
          <label>Aluminum<input name="aluminum"></label><label>Tungsten<input name="tungsten"></label>
          <label>Other elements<input name="other_elements"></label>
          <label>Tensile strength<input name="tensile_strength"></label><label>Yield strength<input name="yield_strength"></label>
          <label>Elongation<input name="elongation"></label><label>Hardness<input name="hardness"></label>
          <label class="wide">Heat treatment<input name="heat_treatment"></label>
          <label class="wide">ผลทดสอบจาก MTC<textarea name="test_results" rows="4"></textarea></label>
          <label class="wide">คำอธิบาย<input name="description"></label>
          <label class="wide">แหล่งอ้างอิง / หมายเหตุ<input name="source_note"></label>
        </div>
        <button class="btn btn-primary primary">บันทึกวัสดุ</button>
      </form>
      <form class="compare-selection" method="get" action="<?= e(url('/compare')) ?>">
        <input type="hidden" name="return_to" value="database">
        <p class="hint">เลือกวัสดุ 2–4 รายการในหน้านี้เพื่อเปรียบเทียบคุณสมบัติ</p>
        <div class="table-wrap"><table class="table table-zebra">
          <thead><tr><th>เลือก</th><th>รหัสวัสดุ</th><th>ชื่อวัสดุ</th><th>มาตรฐาน</th><th>C</th><th>Si</th><th>Mn</th><th>Cr</th><th>Ni</th><th>ประเภท</th><th>รายละเอียด</th><th>จัดการ</th></tr></thead>
          <tbody>
          <?php foreach ($materials as $m): ?>
            <tr<?= ($selected && $m['id'] === $selected['id']) ? ' class="selected"' : '' ?>>
              <td><input class="compare-checkbox checkbox checkbox-primary" type="checkbox" name="material_id" value="<?= (int) $m['id'] ?>" aria-label="เลือก <?= e(row_value($m, 'material_code')) ?> เพื่อเปรียบเทียบ"></td>
              <td><strong><?= e(row_value($m, 'material_code')) ?></strong></td><td><?= e(row_value($m, 'material_name')) ?></td><td><?= e(or_default(row_value($m, 'standard'))) ?></td>
              <td><?= e(or_default(row_value($m, 'carbon'))) ?></td><td><?= e(or_default(row_value($m, 'silicon'))) ?></td><td><?= e(or_default(row_value($m, 'manganese'))) ?></td>
              <td><?= e(or_default(row_value($m, 'chromium'))) ?></td><td><?= e(or_default(row_value($m, 'nickel'))) ?></td><td><span class="badge badge-primary badge-outline pill"><?= e(or_default(row_value($m, 'material_type'), 'ไม่ระบุ')) ?></span></td>
              <td><a class="btn btn-ghost btn-sm button small" href="<?= e(url('/database', $detailParams(['selected' => $m['id'], 'page' => $page]))) ?>#details">ดูรายละเอียด</a></td>
              <td>
                <button class="btn btn-error btn-sm danger small" type="submit" form="delete-material-<?= (int) $m['id'] ?>" aria-label="ลบ <?= e(row_value($m, 'material_code')) ?>">ลบ</button>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$materials): ?>
            <tr><td colspan="12" class="empty">ไม่พบข้อมูล ลองเปลี่ยนคำค้นหา หรือเพิ่มวัสดุใหม่</td></tr>
          <?php endif; ?>
          </tbody>
        </table></div>
        <?php if ($materials): ?>
        <button class="btn btn-primary primary" type="submit">เปรียบเทียบวัสดุ</button>
        <?php endif; ?>
      </form>
      <?php foreach ($materials as $m): ?>
      <form id="delete-material-<?= (int) $m['id'] ?>" method="post" action="<?= e(url('/materials/' . (int) $m['id'] . '/delete')) ?>" onsubmit="return confirm('ยืนยันลบวัสดุรายการนี้หรือไม่?');">
        <?= csrf_field() ?>
        <input type="hidden" name="q" value="<?= e($q) ?>">
        <input type="hidden" name="standard" value="<?= e($chosen_standard) ?>">
        <input type="hidden" name="material_type" value="<?= e($chosen_type) ?>">
        <input type="hidden" name="page" value="<?= (int) $page ?>">
      </form>
      <?php endforeach; ?>
      <?php if ($total_pages > 1): ?>
      <nav class="pagination" aria-label="หน้าผลการค้นหา">
        <?php if ($page > 1): ?>
        <a class="btn btn-outline button secondary" href="<?= e(url('/database', $detailParams(['page' => $page - 1]))) ?>#results">‹ ก่อนหน้า</a>
        <?php else: ?>
        <span class="btn btn-outline button secondary disabled" aria-disabled="true">‹ ก่อนหน้า</span>
        <?php endif; ?>
        <span class="pagination-status">หน้า <?= (int) $page ?> / <?= (int) $total_pages ?></span>
        <?php if ($page < $total_pages): ?>
        <a class="btn btn-outline button secondary" href="<?= e(url('/database', $detailParams(['page' => $page + 1]))) ?>#results">ถัดไป ›</a>
        <?php else: ?>
        <span class="btn btn-outline button secondary disabled" aria-disabled="true">ถัดไป ›</span>
        <?php endif; ?>
      </nav>
      <?php endif; ?>
    </section>

    <?php if ($selected): ?>
    <section class="panel card details" id="details">
      <div class="section-head"><div><h2>รายละเอียดวัสดุ</h2><p>ข้อมูลอ้างอิงจากระเบียนในฐานข้อมูล</p></div><span class="badge badge-primary badge-outline pill"><?= e(or_default(row_value($selected, 'material_type'), 'ไม่ระบุประเภท')) ?></span></div>
      <h2 class="material-title"><?= e(row_value($selected, 'material_code')) ?> <small><?= e(row_value($selected, 'material_name')) ?></small></h2>
      <p><a class="btn btn-outline button secondary" href="<?= e(url('/materials/' . (int) $selected['id'] . '/substitutes', ['return_to' => 'database'])) ?>">หาวัสดุที่คุณสมบัติเชิงกลใกล้เคียง</a></p>
      <div class="detail-grid">
        <div class="subpanel">
          <h3>ข้อมูลทั่วไป</h3>
          <dl>
            <dt>Material Code</dt><dd><?= e(row_value($selected, 'material_code')) ?></dd>
            <dt>Material Name</dt><dd><?= e(row_value($selected, 'material_name')) ?></dd>
            <dt>Standard</dt><dd><?= e(or_default(row_value($selected, 'standard'))) ?></dd>
            <dt>Type</dt><dd><?= e(or_default(row_value($selected, 'material_type'))) ?></dd>
            <dt>Description</dt><dd><?= e(or_default(row_value($selected, 'description'))) ?></dd>
          </dl>
          <h3>คุณสมบัติเชิงกล</h3>
          <div class="table-wrap"><table class="table table-zebra"><thead><tr><th>Property</th><th>Value</th></tr></thead><tbody>
            <tr><td>Tensile Strength</td><td><?= e(or_default(row_value($selected, 'tensile_strength'))) ?></td></tr>
            <tr><td>Yield Strength</td><td><?= e(or_default(row_value($selected, 'yield_strength'))) ?></td></tr>
            <tr><td>Elongation</td><td><?= e(or_default(row_value($selected, 'elongation'))) ?></td></tr>
            <tr><td>Hardness</td><td><?= e(or_default(row_value($selected, 'hardness'))) ?></td></tr>
            <tr><td>Heat Treatment</td><td><?= e(or_default(row_value($selected, 'heat_treatment'))) ?></td></tr>
          </tbody></table></div>
          <h3>ผลทดสอบจาก MTC</h3>
          <div class="test-results"><?= e(or_default(row_value($selected, 'test_results'))) ?></div>
        </div>
        <div class="subpanel">
          <h3>องค์ประกอบทางเคมีตามมาตรฐาน</h3>
          <div class="table-wrap"><table class="table table-zebra"><thead><tr><th>ธาตุ</th><th>ข้อกำหนดของเกรด</th><th>Cast analysis</th><th>Product analysis</th></tr></thead><tbody>
          <?php foreach (array_slice(PROPERTY_FILTER_FIELDS, 0, 16) as list($key, $label)): ?>
            <tr><td><?= e($label) ?></td><td><?= e(or_default(row_value($selected, $key))) ?></td><td><?= e(isset($analysis_values['cast'][$key]) ? $analysis_values['cast'][$key] : '—') ?></td><td><?= e(isset($analysis_values['product'][$key]) ? $analysis_values['product'][$key] : '—') ?></td></tr>
          <?php endforeach; ?>
          </tbody></table></div>
          <h3>หมายเหตุ / แหล่งอ้างอิง</h3><p><?= e(or_default(row_value($selected, 'source_note'), 'ยังไม่มีหมายเหตุ')) ?></p>
        </div>
      </div>
      <p class="info alert alert-info">ⓘ ข้อมูลตัวอย่างสำหรับทดลองระบบเท่านั้น ควรตรวจสอบค่าจากมาตรฐานฉบับที่ใช้งานจริงและ Material Test Certificate (MTC) ก่อนนำไปใช้ทางวิศวกรรม</p>
    </section>
    <?php endif; ?>
  </section>
</main>
