<?php
// ===============================
// Shared Footer — ใช้ร่วมทุกหน้า
// ===============================
// ตัวแปรที่หน้าต่างๆ กำหนดก่อน include:
//   $pageJs (array) — JS ไฟล์เพิ่มเติม เช่น ['dashboard.js']

$pageJs = $pageJs ?? [];
?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<?php foreach ($pageJs as $js): ?>
<?php $jsPath = __DIR__ . '/../assets/js/' . $js; $jsV = file_exists($jsPath) ? filemtime($jsPath) : time(); ?>
<script src="<?= BASE_URL ?>/assets/js/<?= htmlspecialchars($js) ?>?v=<?= $jsV ?>"></script>
<?php endforeach; ?>
</body>
</html>
