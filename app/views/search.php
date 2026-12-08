<?php if (!defined('MATERIAL_APP')) { exit; }
$body_class = 'search-home';
$title = 'ค้นหาวัสดุ | Material Finder';
?>
<main class="home-main">
    <section class="home-hero card">
      <div class="home-hero-content">
      <span class="eyebrow"><span class="eyebrow-dot"></span> MATERIAL REFERENCE</span>
      <h1>ค้นหาวัสดุที่คุณต้องการ</h1>
      <p>ค้นหาจากรหัสวัสดุ ชื่อ Grade มาตรฐาน หรือค่าคุณสมบัติของวัสดุ</p>
      <form class="home-search" method="get" action="<?= e(url('/')) ?>" role="search">
        <label class="visually-hidden" for="material-query">คำค้นหาวัสดุ</label>
        <input class="input input-bordered" id="material-query" name="q" value="<?= e($q) ?>" placeholder="เช่น SA GRADE C หรือ ASTM A210" autofocus>
        <details class="property-filters collapse collapse-arrow home-property-search"<?= ($property_filters || $property_range_values) ? ' open' : '' ?>>
          <summary class="collapse-title">ค้นหาตามค่าคุณสมบัติวัสดุ</summary>
          <div class="collapse-content">
          <p class="hint">กรอกคุณสมบัติทีละช่องได้ ทุกช่องที่กรอกจะร่วมกันตัดผลให้แคบลง; ช่องตัวเลขค้นได้ทั้งช่วงมาตรฐานและค่า Cast/Product analysis จาก MTC เมื่อมีข้อมูล ถ้าระบุ max อย่างเดียวจะเทียบความใกล้เคียงตามหลักทศนิยมสุดท้าย</p>
          <div class="property-filter-grid">
            <?php foreach ($property_filter_fields as list($field, $label)): ?>
            <div class="property-filter">
              <label for="home-filter-<?= e($field) ?>"><?= e($label) ?></label>
              <input class="input input-bordered input-sm" id="home-filter-<?= e($field) ?>" name="<?= e($field) ?>" value="<?= e(isset($property_input_values[$field]) ? $property_input_values[$field] : '') ?>" placeholder="<?= in_array($field, $property_range_field_names, true) ? 'ข้อความ หรือช่วง/ค่า เช่น 0.06-0.14' : 'ค้นหาข้อความ' ?>">
            </div>
            <?php endforeach; ?>
          </div>
          <p class="hint">ค่าความแข็งใช้สเกลแรกที่ระบุในฐานข้อมูล ส่วน Cast analysis และ Product analysis จะแสดงแยกในรายละเอียดเมื่อ MTC มีข้อมูล</p>
          </div>
        </details>
        <button class="btn btn-primary primary" type="submit">ค้นหาวัสดุ <span aria-hidden="true">→</span></button>
      </form>
      <?php if ($has_results): ?>
      <section class="home-search-matches" aria-live="polite">
        <strong>วัสดุที่พบ (<?= (int) $total_materials ?> รายการ)</strong>
        <?php if ($materials): ?>
        <ul>
          <?php foreach ($materials as $m): ?>
          <li><a href="<?= e(url('/', array_merge(['q' => $q, 'selected' => $m['id'], 'page' => $page], $search_filters))) ?>#result-details"><?= e(or_default(row_value($m, 'material_name'), row_value($m, 'material_code'))) ?></a></li>
          <?php endforeach; ?>
        </ul>
        <?php else: ?>
        <p>ไม่พบวัสดุที่ตรงกับคำค้นหา</p>
        <?php endif; ?>
      </section>
      <?php endif; ?>
      <div class="home-links">
        <span>หรือ</span>
        <a class="btn btn-ghost" href="<?= e(url('/database')) ?>">เลือกดูฐานข้อมูลวัสดุทั้งหมด <span aria-hidden="true">↗</span></a>
      </div>
      </div>
    </section>

    <?php if ($has_results) { require __DIR__ . '/home_results.php'; } ?>

  </main>
