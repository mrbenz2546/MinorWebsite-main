// =============================================
// manage_store.php — CRUD Modal
// =============================================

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

    const body = new URLSearchParams({ id, place_name: name, lat, lng, google_map_link: link, contact_name: cName, contact_phone: cPhone, csrf_token: getCsrfToken() });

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
        body: new URLSearchParams({ id, csrf_token: getCsrfToken() })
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
