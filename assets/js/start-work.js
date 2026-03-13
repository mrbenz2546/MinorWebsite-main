// =============================================
// start_work.php — Checkin Modal
// =============================================

function getCsrfToken() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.content : '';
}

let checkinModal = null;
document.addEventListener('DOMContentLoaded', () => {
    const el = document.getElementById('checkinModal');
    if (el) checkinModal = new bootstrap.Modal(el);
});

function openCheckinModal(workId, placeName) {
    document.getElementById('checkinWorkId').value = workId;
    document.getElementById('checkinPlaceName').textContent = placeName;
    document.getElementById('checkinPhoto').value = '';
    document.getElementById('photoPreview').style.display = 'none';
    document.getElementById('photoPlaceholder').style.display = 'flex';
    document.getElementById('checkinError').style.display = 'none';
    document.getElementById('btnConfirmCheckin').disabled = false;
    checkinModal.show();
}

function previewPhoto(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('photoPreview').src = e.target.result;
            document.getElementById('photoPreview').style.display = 'block';
            document.getElementById('photoPlaceholder').style.display = 'none';
            document.getElementById('checkinError').style.display = 'none';
        };
        reader.readAsDataURL(input.files[0]);
    }
}

function resetBtn() {
    const btn = document.getElementById('btnConfirmCheckin');
    if (btn) {
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-check-circle me-1"></i> ยืนยันเช็คอิน';
    }
}

function submitCheckin() {
    const workId = document.getElementById('checkinWorkId').value;
    const fileInput = document.getElementById('checkinPhoto');

    if (!fileInput.files || !fileInput.files[0]) {
        document.getElementById('checkinError').style.display = 'block';
        return;
    }

    const btn = document.getElementById('btnConfirmCheckin');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> กำลังอัปโหลด...';

    const formData = new FormData();
    formData.append('work_id', workId);
    formData.append('checkin_photo', fileInput.files[0]);
    formData.append('csrf_token', getCsrfToken());

    // timeout 30 วินาที
    const controller = new AbortController();
    const timer = setTimeout(() => { controller.abort(); }, 30000);

    fetch('../work/start_work.php', { method: 'POST', body: formData, signal: controller.signal })
    .then(r => {
        clearTimeout(timer);
        if (!r.ok) throw new Error('HTTP ' + r.status);
        return r.text();
    })
    .then(text => {
        let data;
        try { data = JSON.parse(text); }
        catch(e) { throw new Error('Server error: ' + text.substring(0, 200)); }

        if (data.ok) {
            if (checkinModal) checkinModal.hide();
            document.body.innerHTML = '<div style="display:flex;align-items:center;justify-content:center;height:100vh;flex-direction:column;background:#f0fdf4;"><i class="fas fa-check-circle fa-4x text-success mb-3"></i><h4 class="text-success">เช็คอินสำเร็จ!</h4><p class="text-muted">' + data.msg + '</p></div>';
            setTimeout(() => { window.location.href = '../employee_index.php'; }, 1500);
        } else {
            resetBtn();
            const errEl = document.getElementById('checkinError');
            if (errEl) { errEl.textContent = data.msg || 'เกิดข้อผิดพลาด'; errEl.style.display = 'block'; }
        }
    })
    .catch(err => {
        clearTimeout(timer);
        resetBtn();
        const errEl = document.getElementById('checkinError');
        const msg = err.name === 'AbortError' ? 'หมดเวลา กรุณาลองใหม่' : (err.message || 'เชื่อมต่อไม่ได้');
        if (errEl) { errEl.textContent = msg; errEl.style.display = 'block'; }
    });
}
