// ========== CSRF Token Helper ==========
function getCsrfToken() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.content : '';
}

// ========== Notification System ==========
function getNotifIcon(type) {
    const icons = {
        'assigned':  '<span style="width:32px;height:32px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;background:#e8f5e9;color:#2e7d32;flex-shrink:0;"><i class="fas fa-paper-plane"></i></span>',
        'started':   '<span style="width:32px;height:32px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;background:#e3f2fd;color:#1565c0;flex-shrink:0;"><i class="fas fa-play-circle"></i></span>',
        'completed': '<span style="width:32px;height:32px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;background:#e0f2f1;color:#00695c;flex-shrink:0;"><i class="fas fa-check-circle"></i></span>',
        'ot':        '<span style="width:32px;height:32px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;background:#fff3e0;color:#e65100;flex-shrink:0;"><i class="fas fa-clock"></i></span>',
    };
    return icons[type] || '<span style="width:32px;height:32px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;background:#f5f5f5;color:#757575;flex-shrink:0;"><i class="fas fa-info-circle"></i></span>';
}

function timeAgo(dateStr) {
    const now = new Date();
    const d = new Date(dateStr.replace(' ', 'T'));
    const diff = Math.floor((now - d) / 1000);
    if (diff < 60) return 'เมื่อสักครู่';
    if (diff < 3600) return Math.floor(diff / 60) + ' นาทีที่แล้ว';
    if (diff < 86400) return Math.floor(diff / 3600) + ' ชม.ที่แล้ว';
    return Math.floor(diff / 86400) + ' วันที่แล้ว';
}

function loadNotifications() {
    fetch((typeof BASE_URL !== 'undefined' ? BASE_URL : '') + '/notifications/get_notifications.php')
        .then(r => r.json())
        .then(data => {
            if (data.error) return;
            const badge = document.getElementById('notif-count');
            const list = document.getElementById('notif-list');
            if (!badge || !list) return;

            const unread = data.filter(n => n.is_read == 0);
            badge.textContent = unread.length || '';
            badge.style.display = unread.length ? 'inline' : 'none';

            list.innerHTML = '';
            if (data.length === 0) {
                list.innerHTML = '<li class="text-muted text-center py-4"><i class="fas fa-bell-slash fa-2x d-block mb-2"></i>ไม่มีแจ้งเตือน</li>';
                return;
            }

            data.slice(0, 10).forEach(n => {
                const li = document.createElement('li');
                li.innerHTML = `
                    <a class="dropdown-item d-flex align-items-start gap-2 py-2 px-3 ${n.is_read == 0 ? 'bg-light' : ''}" href="#"
                       onclick="notifClick(${n.id}, '${n.type}', ${n.work_id || 0}); return false;" style="white-space:normal;">
                        ${getNotifIcon(n.type)}
                        <div style="flex:1; min-width:0;">
                            <div class="${n.is_read == 0 ? 'fw-bold' : ''}" style="font-size:0.85rem;">${n.title}</div>
                            <div class="text-muted" style="font-size:0.78rem; overflow:hidden; text-overflow:ellipsis; display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical;">${n.message}</div>
                            <div class="text-muted" style="font-size:0.7rem; margin-top:2px;">${timeAgo(n.created_at)}</div>
                        </div>
                    </a>`;
                list.appendChild(li);
            });
        })
        .catch(() => {});
}

function markRead(id) {
    const formData = new FormData();
    formData.append('id', id);
    formData.append('csrf_token', getCsrfToken());
    fetch((typeof BASE_URL !== 'undefined' ? BASE_URL : '') + '/notifications/mark_read.php', { method: 'POST', body: formData })
        .then(() => loadNotifications());
}

function notifClick(id, type, workId) {
    const base = (typeof BASE_URL !== 'undefined' ? BASE_URL : '');
    const formData = new FormData();
    formData.append('id', id);
    formData.append('csrf_token', getCsrfToken());
    fetch(base + '/notifications/mark_read.php', { method: 'POST', body: formData })
        .then(() => {
            if (type === 'completed' && workId > 0) {
                window.location.href = base + '/history/history_detail.php?id=' + workId;
            } else if ((type === 'started' || type === 'assigned') && workId > 0) {
                window.location.href = base + '/index.php';
            } else {
                loadNotifications();
            }
        });
}

function markAllRead() {
    const formData = new FormData();
    formData.append('csrf_token', getCsrfToken());
    fetch((typeof BASE_URL !== 'undefined' ? BASE_URL : '') + '/notifications/mark_all_read.php', { method: 'POST', body: formData })
        .then(() => loadNotifications());
}

// Load notifications on page load
document.addEventListener('DOMContentLoaded', () => {
    loadNotifications();
    // Refresh every 30 seconds
    setInterval(loadNotifications, 30000);
});

// ========== Dynamic Device Rows (Add Work Form) ==========
let deviceIndex = 0;

function addDeviceRow() {
    deviceIndex++;
    const container = document.getElementById('device-container');
    if (!container) return;
    const idx = deviceIndex;

    // ซ่อนข้อความว่าง
    const emptyMsg = document.getElementById('deviceEmptyMsg');
    if (emptyMsg) emptyMsg.style.display = 'none';

    const row = document.createElement('div');
    row.className = 'device-row d-flex gap-2 align-items-center mb-2 p-2 border rounded bg-light';
    row.id = 'device-row-' + idx;
    row.innerHTML = `
        <select name="devices[${idx}][action]" class="form-select form-select-sm" style="width:110px;" required>
            <option value="spare">Spare</option>
            <option value="replace">Replace</option>
            <option value="return">Return</option>
        </select>
        <input type="text" name="devices[${idx}][device_type]" class="form-control form-control-sm" placeholder="ประเภทอุปกรณ์" required>
        <input type="text" name="devices[${idx}][device_name]" class="form-control form-control-sm" placeholder="ชื่อ/รุ่น">
        <input type="number" name="devices[${idx}][qty]" class="form-control form-control-sm" style="width:70px;" value="1" min="1">
        <input type="text" name="devices[${idx}][note]" class="form-control form-control-sm" placeholder="หมายเหตุ">
        <button type="button" class="btn btn-sm btn-outline-danger py-0" onclick="removeDeviceRow(${idx})"><i class="fas fa-times"></i></button>
    `;
    container.appendChild(row);
}

function removeDeviceRow(idx) {
    const row = document.getElementById('device-row-' + idx);
    if (row) row.remove();
}
