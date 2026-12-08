<?php if (!defined('MATERIAL_APP')) { exit; } ?>
<section class="panel card home-results" id="results">
  <?= render_flashes() ?>
  <div class="section-head">
    <div>
      <h2>ผลการค้นหา</h2>
      <p>พบ <?= (int) $total_materials ?> รายการ <span class="result-range">แสดง <?= (int) $first_result ?>–<?= (int) $last_result ?></span></p>
    </div>
  </div>
  <form class="compare-selection" method="get" action="<?= e(url('/compare')) ?>">
    <input type="hidden" name="return_to" value="<?= $results_endpoint === '/database' ? 'database' : 'index' ?>">
    <p class="hint">เลือกวัสดุ 2–4 รายการในหน้านี้เพื่อเปรียบเทียบคุณสมบัติ</p>
  <div class="table-wrap"><table class="table table-zebra">
    <thead><tr><th>เลือก</th><th>รหัสวัสดุ</th><th>ชื่อวัสดุ</th><th>มาตรฐาน</th><th>C</th><th>Si</th><th>Mn</th><th>Cr</th><th>Ni</th><th>ประเภท</th><th>รายละเอียด</th></tr></thead>
    <tbody>
    <?php foreach ($materials as $m): ?>
      <tr<?= ($selected && $m['id'] === $selected['id']) ? ' class="selected"' : '' ?>>
        <td><input class="compare-checkbox checkbox checkbox-primary" type="checkbox" name="material_id" value="<?= (int) $m['id'] ?>" aria-label="เลือก <?= e(row_value($m, 'material_code')) ?> เพื่อเปรียบเทียบ"></td>
        <td><strong><?= e(row_value($m, 'material_code')) ?></strong></td><td><?= e(row_value($m, 'material_name')) ?></td><td><?= e(or_default(row_value($m, 'standard'))) ?></td>
        <td><?= e(or_default(row_value($m, 'carbon'))) ?></td><td><?= e(or_default(row_value($m, 'silicon'))) ?></td><td><?= e(or_default(row_value($m, 'manganese'))) ?></td>
        <td><?= e(or_default(row_value($m, 'chromium'))) ?></td><td><?= e(or_default(row_value($m, 'nickel'))) ?></td><td><span class="badge badge-primary badge-outline pill"><?= e(or_default(row_value($m, 'material_type'), 'ไม่ระบุ')) ?></span></td>
        <td><a class="btn btn-ghost btn-sm button small" href="<?= e(url($results_endpoint, array_merge(['q' => $q, 'selected' => $m['id'], 'page' => $page], $search_filters))) ?>#result-details">ดูรายละเอียด</a></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$materials): ?>
      <tr><td colspan="11" class="empty">ไม่พบข้อมูล ลองเปลี่ยนคำค้นหาหรือเงื่อนไข</td></tr>
    <?php endif; ?>
    </tbody>
  </table></div>
    <?php if ($materials): ?>
    <button class="btn btn-primary primary" type="submit">เปรียบเทียบวัสดุ</button>
    <?php endif; ?>
  </form>
  <?php if ($total_pages > 1): ?>
  <nav class="pagination" aria-label="หน้าผลการค้นหา">
    <?php if ($page > 1): ?>
    <a class="btn btn-outline button secondary" href="<?= e(url($results_endpoint, array_merge(['q' => $q, 'page' => $page - 1], $search_filters))) ?>#results">‹ ก่อนหน้า</a>
    <?php else: ?>
    <span class="btn btn-outline button secondary disabled" aria-disabled="true">‹ ก่อนหน้า</span>
    <?php endif; ?>
    <span class="pagination-status">หน้า <?= (int) $page ?> / <?= (int) $total_pages ?></span>
    <?php if ($page < $total_pages): ?>
    <a class="btn btn-outline button secondary" href="<?= e(url($results_endpoint, array_merge(['q' => $q, 'page' => $page + 1], $search_filters))) ?>#results">ถัดไป ›</a>
    <?php else: ?>
    <span class="btn btn-outline button secondary disabled" aria-disabled="true">ถัดไป ›</span>
    <?php endif; ?>
  </nav>
  <?php endif; ?>
</section>

<?php if ($selected): ?>
<section class="panel card details" id="result-details">
  <div class="section-head">
    <div><h2>รายละเอียดวัสดุ</h2><p>ข้อมูลอ้างอิงจากระเบียนในฐานข้อมูล</p></div>
    <span class="badge badge-primary badge-outline pill"><?= e(or_default(row_value($selected, 'material_type'), 'ไม่ระบุประเภท')) ?></span>
  </div>
  <h2 class="material-title"><?= e(row_value($selected, 'material_code')) ?> <small><?= e(row_value($selected, 'material_name')) ?></small></h2>
  <p><a class="btn btn-outline button secondary" href="<?= e(url('/materials/' . (int) $selected['id'] . '/substitutes', ['return_to' => $results_endpoint === '/database' ? 'database' : 'index'])) ?>">หาวัสดุที่คุณสมบัติเชิงกลใกล้เคียง</a></p>
  <div class="detail-grid">
    <div class="subpanel">
      <h3>ข้อมูลทั่วไป</h3>
      <dl>
        <dt>Standard</dt><dd><?= e(or_default(row_value($selected, 'standard'))) ?></dd>
        <dt>Type</dt><dd><?= e(or_default(row_value($selected, 'material_type'))) ?></dd>
        <dt>Description</dt><dd><?= e(or_default(row_value($selected, 'description'))) ?></dd>
      </dl>
      <h3>คุณสมบัติเชิงกล</h3>
      <div class="table-wrap"><table class="table table-zebra"><thead><tr><th>Property</th><th>Value</th></tr></thead><tbody>
        <?php foreach ([['tensile_strength', 'Tensile Strength'], ['yield_strength', 'Yield Strength'], ['elongation', 'Elongation'], ['hardness', 'Hardness'], ['heat_treatment', 'Heat Treatment']] as list($key, $label)): ?>
        <tr><td><?= e($label) ?></td><td><?= e(or_default(row_value($selected, $key))) ?></td></tr>
        <?php endforeach; ?>
      </tbody></table></div>
      <h3>ผลทดสอบจาก MTC</h3>
      <div class="test-results"><?= e(or_default(row_value($selected, 'test_results'))) ?></div>
    </div>
    <div class="subpanel">
      <h3>องค์ประกอบทางเคมีตามมาตรฐาน</h3>
      <div class="table-wrap"><table class="table table-zebra"><thead><tr><th>ธาตุ</th><th>ข้อกำหนดของเกรด</th><th>Cast analysis</th><th>Product analysis</th></tr></thead><tbody>
      <?php foreach (array_slice($property_filter_fields, 0, 16) as list($key, $label)): ?>
        <tr><td><?= e($label) ?></td><td><?= e(or_default(row_value($selected, $key))) ?></td><td><?= e(isset($analysis_values['cast'][$key]) ? $analysis_values['cast'][$key] : '—') ?></td><td><?= e(isset($analysis_values['product'][$key]) ? $analysis_values['product'][$key] : '—') ?></td></tr>
      <?php endforeach; ?>
      </tbody></table></div>
      <h3>หมายเหตุ / แหล่งอ้างอิง</h3><p><?= e(or_default(row_value($selected, 'source_note'), 'ยังไม่มีหมายเหตุ')) ?></p>
    </div>
  </div>
  <p class="info alert alert-info">ⓘ ข้อมูลตัวอย่างสำหรับทดลองระบบเท่านั้น ควรตรวจสอบค่าจากมาตรฐานฉบับที่ใช้งานจริงและ Material Test Certificate (MTC) ก่อนนำไปใช้ทางวิศวกรรม</p>
</section>
<?php endif; ?>
