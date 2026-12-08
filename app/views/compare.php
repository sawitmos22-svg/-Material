<?php if (!defined('MATERIAL_APP')) { exit; } ?>
<main class="compare-main">
    <section class="panel card">
      <div class="section-head">
        <div>
          <h1>เปรียบเทียบวัสดุ</h1>
          <p>เปรียบเทียบข้อมูลที่บันทึกไว้ของวัสดุ <?= count($materials_to_compare) ?> รายการ</p>
        </div>
        <a class="btn btn-outline button secondary" href="<?= e(url($return_endpoint)) ?>">กลับไปเลือกรายการ</a>
      </div>
      <div class="table-wrap">
        <table class="table table-zebra comparison-table">
          <colgroup>
            <col class="comparison-property-column">
            <col span="<?= count($materials_to_compare) ?>">
          </colgroup>
          <thead>
            <tr>
              <th scope="col">คุณสมบัติ</th>
              <?php foreach ($materials_to_compare as $material): ?>
              <th scope="col"><?= e(row_value($material, 'material_code')) ?><br><span class="muted"><?= e(row_value($material, 'material_name')) ?></span></th>
              <?php endforeach; ?>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($comparison_sections as list($section, $fields)): ?>
            <tr class="comparison-section"><th scope="rowgroup" colspan="<?= count($materials_to_compare) + 1 ?>"><?= e($section) ?></th></tr>
              <?php foreach ($fields as list($field, $label)): ?>
              <tr>
                <th scope="row"><?= e($label) ?></th>
                <?php foreach ($materials_to_compare as $material): ?>
                <td><?= e(or_default(row_value($material, $field))) ?></td>
                <?php endforeach; ?>
              </tr>
              <?php endforeach; ?>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <p class="info alert alert-info">ⓘ ข้อมูลเป็นค่าตามที่บันทึกในฐานข้อมูล โปรดตรวจสอบมาตรฐานฉบับที่ใช้งานจริงและ Material Test Certificate (MTC) ก่อนนำไปใช้ทางวิศวกรรม</p>
    </section>
  </main>
