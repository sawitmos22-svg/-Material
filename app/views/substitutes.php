<?php if (!defined('MATERIAL_APP')) { exit; } ?>
<main class="compare-main">
    <section class="panel card">
      <div class="section-head">
        <div>
          <h1>วัสดุที่คุณสมบัติเชิงกลใกล้เคียง</h1>
          <p>วัสดุต้นแบบ: <strong><?= e(row_value($source, 'material_code')) ?></strong> — <?= e(row_value($source, 'material_name')) ?></p>
        </div>
        <a class="btn btn-outline button secondary" href="<?= e(url($return_endpoint)) ?>">กลับไปหน้ารายการ</a>
      </div>
      <p class="info alert alert-info">
        รายการนี้เป็นเพียงการคัดกรองเบื้องต้น โดยจัดอันดับจากค่าที่บันทึกของ Tensile strength, Yield strength และ Elongation
        ต้องมีข้อมูลตัวเลขที่เทียบกันได้อย่างน้อย 2 ค่า ค่าช่วงใช้ค่ากลาง ส่วนค่า min/max ใช้ขอบเขตที่ระบุ
        ไม่ได้ยืนยันว่าใช้แทนกันได้ และไม่ได้พิจารณาส่วนผสมเคมี มาตรฐาน รูปทรง กระบวนการผลิต อุณหภูมิ หรือข้อกำหนดของงาน
      </p>

      <?php if ($candidates): ?>
      <div class="table-wrap">
        <table class="table table-zebra comparison-table substitute-table">
          <colgroup>
            <col class="substitute-material-column">
            <col class="substitute-standard-column">
            <col class="substitute-property-column">
            <col class="substitute-values-column">
            <col class="substitute-difference-column">
          </colgroup>
          <thead>
            <tr>
              <th scope="col">อันดับ / วัสดุ</th>
              <th scope="col">ประเภท / มาตรฐาน</th>
              <th scope="col">คุณสมบัติที่เทียบได้</th>
              <th scope="col">ค่าต้นแบบ → ค่าที่พบ</th>
              <th scope="col">ความต่างเฉลี่ย</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($candidates as $index => $candidate): $material = $candidate['material']; ?>
            <tr>
              <th scope="row">
                <?= $index + 1 ?>. <?= e(row_value($material, 'material_code')) ?><br>
                <span class="muted"><?= e(row_value($material, 'material_name')) ?></span>
              </th>
              <td><?= e(or_default(row_value($material, 'material_type'), 'ไม่ระบุประเภท')) ?><br><?= e(or_default(row_value($material, 'standard'), 'ไม่ระบุมาตรฐาน')) ?></td>
              <td>
                <?php $items = $candidate['property_differences']; foreach ($items as $i => $item): ?>
                <?= e($item['label']) ?><?= $i < count($items) - 1 ? '<br>' : '' ?>
                <?php endforeach; ?>
              </td>
              <td>
                <?php foreach ($items as $i => $item): ?>
                <?= e($item['source_value']) ?> → <?= e($item['candidate_value']) ?><?= $i < count($items) - 1 ? '<br>' : '' ?>
                <?php endforeach; ?>
              </td>
              <td><?= sprintf('%.1f', $candidate['average_difference']) ?>%</td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php else: ?>
      <p class="empty">ยังไม่มีวัสดุอื่นที่มีข้อมูลตัวเลขเทียบกันได้อย่างน้อย 2 คุณสมบัติ</p>
      <?php endif; ?>

      <p class="info alert alert-info">
        ก่อนพิจารณาใช้วัสดุใดแทนกัน โปรดให้วิศวกรตรวจสอบมาตรฐานและฉบับแก้ไข ข้อกำหนดการออกแบบ องค์ประกอบทางเคมี
        การอบชุบ รูปแบบผลิตภัณฑ์ สภาวะใช้งาน และ Material Test Certificate (MTC) ให้ครบถ้วน
      </p>
    </section>
  </main>
