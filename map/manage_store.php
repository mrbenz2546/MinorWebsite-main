<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin', 'super_admin']);
require_once __DIR__ . '/../connect.php';

$stores = $conn->query("SELECT * FROM map ORDER BY id");
$totalStores = $stores ? $stores->num_rows : 0;
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>จัดการสถานที่ | IT Support</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <style>
        .store-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        .store-header h4 {
            margin: 0;
        }
        .badge-count {
            font-size: 0.85rem;
            vertical-align: middle;
        }
        .btn-action {
            padding: 4px 10px;
            font-size: 0.85rem;
        }
        .link-cell {
            max-width: 250px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .coord-cell {
            font-family: 'Consolas', monospace;
            font-size: 0.85rem;
        }
    </style>
</head>
<body>

<?php require_once __DIR__ . '/../layout/navbar.php'; ?>

<main class="container py-4">

    <div class="store-header">
        <div>
            <h4>
                <i class="fas fa-map-marker-alt text-danger me-2"></i>จัดการสถานที่
                <span class="badge bg-dark badge-count ms-2" id="totalBadge"><?= $totalStores ?> สาขา</span>
            </h4>
        </div>
        <button class="btn btn-success" onclick="openModal()">
            <i class="fas fa-plus me-1"></i> เพิ่มสถานที่
        </button>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <table class="table table-hover table-bordered align-middle mb-0" id="storeTable">
                <thead class="table-dark">
                    <tr>
                        <th style="width:60px" class="text-center">#</th>
                        <th>ชื่อสถานที่</th>
                        <th style="width:140px" class="text-center">Latitude</th>
                        <th style="width:140px" class="text-center">Longitude</th>
                        <th>Google Maps</th>
                        <th>ผู้ติดต่อ</th>
                        <th>เบอร์โทร</th>
                        <th style="width:150px" class="text-center">ดำเนินการ</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($totalStores == 0): ?>
                    <tr id="emptyRow"><td colspan="8" class="text-center text-muted py-4">
                        <i class="fas fa-inbox me-1"></i>ยังไม่มีสถานที่
                    </td></tr>
                <?php else:
                    $no = 1;
                    while ($s = $stores->fetch_assoc()):
                ?>
                    <tr data-id="<?= $s['id'] ?>">
                        <td class="text-center"><?= $no++ ?></td>
                        <td class="fw-bold"><?= htmlspecialchars($s['place_name']) ?></td>
                        <td class="text-center coord-cell"><?= $s['lat'] ?></td>
                        <td class="text-center coord-cell"><?= $s['lng'] ?></td>
                        <td class="link-cell">
                            <?php if ($s['google_map_link']): ?>
                                <a href="<?= htmlspecialchars($s['google_map_link']) ?>" target="_blank" class="text-primary">
                                    <i class="fas fa-external-link-alt me-1"></i>เปิดแผนที่
                                </a>
                            <?php else: ?>
                                <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($s['contact_name'] ?? '') ?: '<span class="text-muted">-</span>' ?></td>
                        <td>
                            <?php if ($s['contact_phone']): ?>
                                <a href="tel:<?= htmlspecialchars($s['contact_phone']) ?>" class="text-decoration-none">
                                    <i class="fas fa-phone me-1"></i><?= htmlspecialchars($s['contact_phone']) ?>
                                </a>
                            <?php else: ?>
                                <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <button class="btn btn-warning btn-action me-1"
                                onclick="openModal(<?= $s['id'] ?>, '<?= htmlspecialchars(addslashes($s['place_name']), ENT_QUOTES) ?>', '<?= $s['lat'] ?>', '<?= $s['lng'] ?>', '<?= htmlspecialchars(addslashes($s['google_map_link']), ENT_QUOTES) ?>', '<?= htmlspecialchars(addslashes($s['contact_name'] ?? ''), ENT_QUOTES) ?>', '<?= htmlspecialchars(addslashes($s['contact_phone'] ?? ''), ENT_QUOTES) ?>')">
                                <i class="fas fa-edit"></i> แก้ไข
                            </button>
                            <button class="btn btn-danger btn-action" onclick="deleteStore(<?= $s['id'] ?>, '<?= htmlspecialchars(addslashes($s['place_name']), ENT_QUOTES) ?>')">
                                <i class="fas fa-trash"></i> ลบ
                            </button>
                        </td>
                    </tr>
                <?php endwhile; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</main>

<!-- ========== MODAL เพิ่ม/แก้ไข ========== -->
<div class="modal fade" id="storeModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title" id="modalTitle">
                    <i class="fas fa-map-marker-alt me-2"></i>เพิ่มสถานที่
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="storeId" value="">

                <div class="mb-3">
                    <label class="form-label fw-bold">ชื่อสถานที่ <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="placeName" placeholder="เช่น Terminal 21 Asok" required>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold">ลิงก์ Google Maps</label>
                    <input type="text" class="form-control" id="googleMapLink"
                           placeholder="วาง URL จาก Google Maps แล้วพิกัดจะถูกดึงอัตโนมัติ">
                    <small class="text-muted">วาง URL แล้ว lat/lng จะถูกดึงให้อัตโนมัติ</small>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <label class="form-label fw-bold">Latitude</label>
                        <input type="number" step="any" class="form-control" id="lat" placeholder="13.7466">
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-bold">Longitude</label>
                        <input type="number" step="any" class="form-control" id="lng" placeholder="100.5392">
                    </div>
                </div>

                <hr>
                <h6 class="fw-bold text-muted"><i class="fas fa-address-book me-1"></i>ข้อมูลผู้ติดต่อสาขา</h6>

                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <label class="form-label fw-bold">ชื่อผู้ติดต่อ</label>
                        <input type="text" class="form-control" id="contactName" placeholder="เช่น คุณสมชาย">
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-bold">เบอร์โทร</label>
                        <input type="text" class="form-control" id="contactPhone" placeholder="เช่น 081-234-5678">
                    </div>
                </div>

            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ยกเลิก</button>
                <button type="button" class="btn btn-success" onclick="saveStore()">
                    <i class="fas fa-save me-1"></i>บันทึก
                </button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
const modal = new bootstrap.Modal(document.getElementById('storeModal'));

// ========== เปิด Modal (เพิ่ม / แก้ไข) ==========
function openModal(id, name, lat, lng, link, cName, cPhone) {
    if (id) {
        document.getElementById('modalTitle').innerHTML = '<i class="fas fa-edit me-2"></i>แก้ไขสถานที่';
        document.getElementById('storeId').value = id;
        document.getElementById('placeName').value = name || '';
        document.getElementById('lat').value = lat || '';
        document.getElementById('lng').value = lng || '';
        document.getElementById('googleMapLink').value = link || '';
        document.getElementById('contactName').value = cName || '';
        document.getElementById('contactPhone').value = cPhone || '';
    } else {
        document.getElementById('modalTitle').innerHTML = '<i class="fas fa-map-marker-alt me-2"></i>เพิ่มสถานที่';
        document.getElementById('storeId').value = '';
        document.getElementById('placeName').value = '';
        document.getElementById('lat').value = '';
        document.getElementById('lng').value = '';
        document.getElementById('googleMapLink').value = '';
        document.getElementById('contactName').value = '';
        document.getElementById('contactPhone').value = '';
    }
    modal.show();
}

// ========== วาง Google Maps URL → ดึง lat/lng อัตโนมัติ ==========
document.getElementById('googleMapLink').addEventListener('input', function() {
    const url = this.value;
    // Pattern: @lat,lng | ?q=lat,lng | /place/lat,lng
    let match = url.match(/@(-?\d+\.?\d*),(-?\d+\.?\d*)/);
    if (!match) match = url.match(/[?&]q=(-?\d+\.?\d*),(-?\d+\.?\d*)/);
    if (!match) match = url.match(/\/(-?\d+\.?\d*),(-?\d+\.?\d*)/);
    if (match) {
        document.getElementById('lat').value = match[1];
        document.getElementById('lng').value = match[2];
    }
});

// ========== บันทึก (เพิ่ม/แก้ไข) ==========
function saveStore() {
    const id   = document.getElementById('storeId').value;
    const name = document.getElementById('placeName').value.trim();
    const lat  = document.getElementById('lat').value;
    const lng  = document.getElementById('lng').value;
    const link = document.getElementById('googleMapLink').value.trim();
    const cName  = document.getElementById('contactName').value.trim();
    const cPhone = document.getElementById('contactPhone').value.trim();

    if (!name) { alert('กรุณากรอกชื่อสถานที่'); return; }

    const body = new URLSearchParams({ id, place_name: name, lat, lng, google_map_link: link, contact_name: cName, contact_phone: cPhone });

    fetch('save_store_ajax.php', { method: 'POST', body })
    .then(r => r.json())
    .then(data => {
        if (data.ok) {
            modal.hide();
            location.reload();
        } else {
            alert(data.msg || 'เกิดข้อผิดพลาด');
        }
    })
    .catch(() => alert('เกิดข้อผิดพลาดในการเชื่อมต่อ'));
}

// ========== ลบ ==========
function deleteStore(id, name) {
    if (!confirm('ยืนยันลบสถานที่ "' + name + '" ?')) return;

    fetch('delete_store_ajax.php', {
        method: 'POST',
        body: new URLSearchParams({ id })
    })
    .then(r => r.json())
    .then(data => {
        if (data.ok) {
            location.reload();
        } else {
            alert(data.msg || 'เกิดข้อผิดพลาด');
        }
    })
    .catch(() => alert('เกิดข้อผิดพลาดในการเชื่อมต่อ'));
}
</script>

</body>
</html>
