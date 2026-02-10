// ========== Notification System ==========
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
                list.innerHTML = '<li class="dropdown-item text-muted">ไม่มีแจ้งเตือน</li>';
                return;
            }

            data.slice(0, 10).forEach(n => {
                const li = document.createElement('li');
                li.innerHTML = `
                    <a class="dropdown-item ${n.is_read == 0 ? 'fw-bold' : ''}" href="#"
                       onclick="markRead(${n.id}); return false;">
                        <small class="text-muted">${n.created_at}</small><br>
                        ${n.title}
                    </a>`;
                list.appendChild(li);
            });

            // Mark All Read button
            if (unread.length > 0) {
                const li = document.createElement('li');
                li.innerHTML = '<hr class="dropdown-divider">';
                list.appendChild(li);
                const btn = document.createElement('li');
                btn.innerHTML = '<a class="dropdown-item text-center text-primary" href="#" onclick="markAllRead(); return false;">อ่านทั้งหมด</a>';
                list.appendChild(btn);
            }
        })
        .catch(() => {});
}

function markRead(id) {
    const formData = new FormData();
    formData.append('id', id);
    fetch((typeof BASE_URL !== 'undefined' ? BASE_URL : '') + '/notifications/mark_read.php', { method: 'POST', body: formData })
        .then(() => loadNotifications());
}

function markAllRead() {
    fetch((typeof BASE_URL !== 'undefined' ? BASE_URL : '') + '/notifications/mark_all_read.php', { method: 'POST' })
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

    const row = document.createElement('div');
    row.className = 'device-row d-flex gap-2 align-items-center';
    row.id = 'device-row-' + deviceIndex;
    row.innerHTML = `
        <select name="devices[${deviceIndex}][action]" class="form-select form-select-sm" style="width:120px;" required>
            <option value="spare">Spare</option>
            <option value="replace">Replace</option>
            <option value="return">Return</option>
        </select>
        <input type="text" name="devices[${deviceIndex}][device_type]" class="form-control form-control-sm" placeholder="ประเภทอุปกรณ์" required>
        <input type="text" name="devices[${deviceIndex}][device_name]" class="form-control form-control-sm" placeholder="ชื่ออุปกรณ์">
        <input type="number" name="devices[${deviceIndex}][qty]" class="form-control form-control-sm" style="width:80px;" value="1" min="1">
        <input type="text" name="devices[${deviceIndex}][note]" class="form-control form-control-sm" placeholder="หมายเหตุ">
        <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeDeviceRow(${deviceIndex})">X</button>
    `;
    container.appendChild(row);
}

function removeDeviceRow(idx) {
    const row = document.getElementById('device-row-' + idx);
    if (row) row.remove();
}
