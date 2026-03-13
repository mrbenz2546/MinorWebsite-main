// =============================================
// UTILS
// =============================================
function autoResize(el) {
    el.style.height = 'auto';
    el.style.height = el.scrollHeight + 'px';
}

// =============================================
// STATE
// =============================================
let currentView = 'today';
let currentMapId = null;
let pickedItems = [];
let pickIdx = 0;
let refreshTimer = null;
let debounceTimer = null;
let endWorkModal = null;
let deleteModal = null;
let swapModal = null;

// =============================================
// INIT
// =============================================
document.addEventListener('DOMContentLoaded', () => {
    // อ่านค่า view จาก data attribute
    const mainEl = document.querySelector('main');
    currentView = (mainEl && mainEl.dataset.view) ? mainEl.dataset.view : 'today';

    // ตั้งค่า datetime-local เป็นตอนนี้
    const now = new Date();
    now.setMinutes(now.getMinutes() - now.getTimezoneOffset());
    const startInput = document.getElementById('startTimeInput');
    if (startInput) startInput.value = now.toISOString().slice(0, 16);

    // ซ่อน form/filter ถ้าเริ่มที่ employee view
    if (currentView === 'employee') {
        const addCard = document.getElementById('addWorkCard');
        const datePicker = document.getElementById('datePickerGroup');
        if (addCard) addCard.style.display = 'none';
        if (datePicker) datePicker.style.display = 'none';
    }

    // Dropdown → เลือกแล้วเพิ่มทันที
    const dropdown = document.getElementById('deviceDropdown');
    if (dropdown) dropdown.addEventListener('change', function() {
        const name = this.value.trim();
        if (!name) return;
        pickItem(name);
        this.value = '';
    });

    // ปุ่มสร้างอุปกรณ์ใหม่ → toggle custom form
    const btnAdd = document.getElementById('btnAddDevice');
    if (btnAdd) btnAdd.addEventListener('click', toggleCustomForm);

    // ปุ่มยืนยัน custom
    const btnConfirm = document.getElementById('btnConfirmCustom');
    if (btnConfirm) btnConfirm.addEventListener('click', confirmCustomDevice);

    // ปุ่มยกเลิก custom
    const btnCancel = document.getElementById('btnCancelCustom');
    if (btnCancel) btnCancel.addEventListener('click', hideCustomForm);

    // Enter key ใน custom input
    const customInput = document.getElementById('customDeviceName');
    if (customInput) customInput.addEventListener('keydown', function(e) {
        if (e.key === 'Enter') { e.preventDefault(); confirmCustomDevice(); }
        if (e.key === 'Escape') hideCustomForm();
    });

    // ผูก event listener กับ empSelect
    const empSel = document.getElementById('empSelect');
    if (empSel) empSel.addEventListener('change', function() {
        const preview = document.getElementById('empStatusPreview');
        if (preview) preview.style.display = 'none';
    });

    // สร้าง Bootstrap Modal instances
    const endEl = document.getElementById('endWorkModal');
    const delEl = document.getElementById('deleteModal');
    const swpEl = document.getElementById('swapModal');
    if (endEl) endWorkModal = new bootstrap.Modal(endEl);
    if (delEl) deleteModal   = new bootstrap.Modal(delEl);
    if (swpEl) swapModal     = new bootstrap.Modal(swpEl);

    // โหลดข้อมูลตาราง (เฉพาะหน้าที่มี tableArea)
    if (document.getElementById('tableArea')) {
        refreshTable();
        // Auto-refresh ทุก 30 วินาที
        refreshTimer = setInterval(refreshTable, 30000);
    }
});

// =============================================
// TOAST NOTIFICATIONS
// =============================================
function showToast(message, type = 'success') {
    const container = document.getElementById('toastContainer');
    const icons = { success: 'fa-check-circle', error: 'fa-exclamation-circle', warning: 'fa-exclamation-triangle', info: 'fa-info-circle' };
    const bgs = { success: '#38a169', error: '#e53e3e', warning: '#dd6b20', info: '#3182ce' };

    const toast = document.createElement('div');
    toast.className = 'toast show align-items-center text-white border-0';
    toast.style.cssText = 'background:' + bgs[type] + '; min-width:300px; margin-bottom:8px; border-radius:10px; box-shadow:0 4px 16px rgba(0,0,0,0.2);';
    toast.innerHTML = '<div class="d-flex"><div class="toast-body"><i class="fas ' + icons[type] + ' me-2"></i>' + message + '</div><button type="button" class="btn-close btn-close-white me-2 m-auto" onclick="this.closest(\'.toast\').remove()"></button></div>';
    container.appendChild(toast);
    setTimeout(() => { toast.classList.add('fade'); setTimeout(() => toast.remove(), 300); }, 4000);
}

// =============================================
// VIEW SWITCH
// =============================================
function switchView(view) {
    currentView = view;
    document.querySelectorAll('#viewTabs .nav-link').forEach(el => el.classList.remove('active'));
    document.querySelectorAll('#viewTabs .nav-link')[view === 'today' ? 0 : 1].classList.add('active');
    const isToday = view === 'today';
    document.getElementById('datePickerGroup').style.display = isToday ? '' : 'none';
    document.getElementById('addWorkCard').style.display = isToday ? '' : 'none';
    document.getElementById('empOverviewCard').style.display = isToday ? '' : 'none';
    history.replaceState(null, '', 'planning.php?view=' + view);
    refreshTable();
}

function goToEmployee(name) {
    switchView('employee');
    document.getElementById('filterSearch').value = name;
    debounceRefresh();
}

// =============================================
// FILTER
// =============================================
function setToday() {
    document.getElementById('filterDate').value = new Date().toISOString().split('T')[0];
    refreshTable();
}

function clearFilters() {
    document.getElementById('filterSearch').value = '';
    if (currentView === 'today') {
        document.getElementById('filterDate').value = new Date().toISOString().split('T')[0];
    }
    refreshTable();
}

function debounceRefresh() {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(refreshTable, 300);
}

// =============================================
// REFRESH TABLE (AJAX)
// =============================================
function refreshTable() {
    const tableArea = document.getElementById('tableArea');
    if (!tableArea) return; // ไม่มี tableArea บนหน้านี้

    const searchEl = document.getElementById('filterSearch');
    const params = new URLSearchParams({
        view: currentView,
        search: searchEl ? searchEl.value : '',
    });
    if (currentView === 'today') {
        const dateEl = document.getElementById('filterDate');
        if (dateEl) params.set('date', dateEl.value);
    }
    const empIdEl = document.getElementById('filterEmpId');
    if (empIdEl && empIdEl.value) params.set('emp_id', empIdEl.value);

    fetch('work/get_works_ajax.php?' + params)
    .then(r => r.json())
    .then(data => {
        if (!data.ok) { showToast(data.msg || 'โหลดข้อมูลไม่สำเร็จ', 'error'); return; }

        if (currentView === 'today') {
            renderTodayTable(data.works, data.date);
        } else {
            renderEmployeeTable(data.employees);
        }
    })
    .catch(err => {
        console.error(err);
        tableArea.innerHTML = '<div class="alert alert-danger"><i class="fas fa-exclamation-triangle me-2"></i>โหลดข้อมูลไม่สำเร็จ</div>';
    });
}

// =============================================
// RENDER: TODAY TABLE
// =============================================
function renderTodayTable(works, date) {
    const area = document.getElementById('tableArea');

    if (works.length === 0) {
        area.innerHTML = '<div class="card"><div class="card-header bg-dark text-white"><i class="fas fa-calendar-day me-1"></i> แผนงานวันที่ ' + formatDateTH(date) + '</div><div class="card-body text-center text-muted py-5"><i class="fas fa-inbox fa-3x mb-3 d-block opacity-25"></i>ไม่มีแผนงานในวันที่เลือก</div></div>';
        return;
    }

    let html = '<div class="card"><div class="card-header bg-dark text-white d-flex justify-content-between"><span><i class="fas fa-calendar-day me-1"></i> แผนงานวันที่ ' + formatDateTH(date) + '</span><span class="badge bg-light text-dark">' + works.length + ' งาน</span></div>';
    html += '<div class="card-body p-0"><div class="table-responsive"><table class="table table-hover work-table mb-0">';
    html += '<thead class="table-light"><tr><th>#</th><th>สถานที่</th><th>ติดต่อสาขา</th><th>พนักงาน</th><th>เวลา</th><th>ความสำคัญ</th><th>ประเภทงาน</th><th>รายละเอียด</th><th>หมายเหตุจากแอดมิน</th><th>อุปกรณ์ที่ส่งไป</th><th>สถานะ</th><th style="min-width:180px;">จัดการ</th></tr></thead>';
    html += '<tbody>';

    works.forEach((w, i) => {
        const noteHtml = w.note ? '<span class="text-warning-emphasis small"><i class="fas fa-sticky-note me-1"></i>' + esc(w.note) + '</span>' : '<span class="text-muted small">-</span>';
        html += '<tr id="work-row-' + w.work_id + '">';
        html += '<td class="text-muted">' + (i+1) + '</td>';
        html += '<td><strong>' + esc(w.place_name) + '</strong></td>';
        html += '<td class="small">' + renderContact(w.contact) + '</td>';
        html += '<td>' + esc(w.full_name) + '</td>';
        html += '<td>' + formatTime(w.start_time) + '</td>';
        html += '<td>' + priorityBadge(w.priority) + '</td>';
        html += '<td>' + categoryBadge(w.category) + '</td>';
        html += '<td class="small">' + esc(w.job_detail || '-') + '</td>';
        html += '<td class="small">' + noteHtml + '</td>';
        html += '<td>' + renderDevices(w.devices) + '</td>';
        html += '<td>' + statusBadge(w.status) + renderCheckinPhoto(w.checkin_photo) + '</td>';
        html += '<td>' + renderActions(w) + '</td>';
        html += '</tr>';
    });

    html += '</tbody></table></div></div></div>';
    area.innerHTML = html;
}

// =============================================
// RENDER: EMPLOYEE TABLE
// =============================================
function renderEmployeeTable(employees) {
    const area = document.getElementById('tableArea');

    if (!employees || employees.length === 0) {
        area.innerHTML = '<div class="text-center text-muted py-5"><i class="fas fa-inbox fa-3x mb-3 d-block opacity-25"></i>ไม่มีแผนงาน</div>';
        return;
    }

    let html = '';
    employees.forEach(emp => {
        const planned = emp.works.filter(w => w.status === 'planned').length;
        const active = emp.works.filter(w => w.status === 'active').length;

        html += '<div class="emp-card">';

        // Header
        html += '<div class="emp-card-hdr">';
        html += '<div class="d-flex align-items-center gap-2">';
        html += '<strong>' + esc(emp.info.full_name) + '</strong>';
        html += '<span class="text-muted" style="font-size:0.8rem;">' + esc(emp.info.emp_id) + '</span>';
        html += '</div>';
        html += '<div class="d-flex gap-1 align-items-center">';
        if (planned > 0) html += '<span class="badge bg-warning text-dark">' + planned + ' รอ</span>';
        if (active > 0) html += '<span class="badge bg-success">' + active + ' ทำ</span>';
        html += '</div></div>';

        // Work rows
        emp.works.forEach(w => {
            const isActive = w.status === 'active';
            html += '<div class="emp-work-row' + (isActive ? ' active' : '') + '" id="work-row-' + w.work_id + '">';

            // Left: info
            html += '<div class="emp-work-info">';
            html += '<div class="emp-work-place">' + esc(w.place_name) + ' ' + priorityBadge(w.priority);
            if (w.category) html += ' ' + categoryBadge(w.category);
            html += '</div>';

            // Sub-line: time + contact + detail
            let sub = '<i class="fas fa-clock me-1"></i>' + formatDateTime(w.start_time);
            if (w.contact && w.contact.phone) sub += ' &middot; <a href="tel:' + esc(w.contact.phone) + '" class="text-decoration-none"><i class="fas fa-phone"></i> ' + esc(w.contact.phone) + '</a>';
            if (w.job_detail) sub += ' &middot; ' + esc(w.job_detail);
            html += '<div class="emp-work-sub">' + sub + '</div>';
            html += '</div>';

            // Middle: equipment
            html += '<div class="emp-work-eq">' + renderDevicesCompact(w.devices) + '</div>';

            // Right: status + actions
            html += '<div class="emp-work-actions">';
            html += statusBadge(w.status) + renderCheckinPhoto(w.checkin_photo) + ' ';
            if (w.status === 'planned') {
                html += '<button class="btn btn-sm btn-outline-secondary btn-action" onclick="openSwapModal(' + w.work_id + ',\'' + escAttr(w.full_name) + '\',\'' + escAttr(w.place_name) + '\',\'' + escAttr(w.emp_id) + '\')"><i class="fas fa-exchange-alt"></i></button> ';
                html += '<button class="btn btn-sm btn-primary btn-action" onclick="startWork(' + w.work_id + ',\'' + escAttr(w.place_name) + '\')"><i class="fas fa-play me-1"></i>Start</button> ';
                html += '<button class="btn btn-sm btn-outline-danger btn-action" onclick="openDeleteModal(' + w.work_id + ',\'' + escAttr(w.place_name) + '\')"><i class="fas fa-trash"></i></button>';
            } else if (w.status === 'active') {
                html += '<button class="btn btn-sm btn-danger btn-action" onclick="openEndModal(' + w.work_id + ',\'' + escAttr(w.place_name) + '\',\'' + escAttr(w.full_name) + '\')"><i class="fas fa-stop me-1"></i>End</button>';
            }
            html += '</div>';

            html += '</div>';
        });

        html += '</div>';
    });

    area.innerHTML = html;
}

function renderDevicesCompact(devices) {
    if (!devices || devices.length === 0) return '';
    return devices.map(d => {
        const colors = { spare: 'info', replace: 'warning', return: 'danger' };
        return '<span class="badge bg-' + (colors[d.action] || 'secondary') + '" style="font-size:0.7rem;">' + esc(d.action) + '</span> ' + esc(d.device_type) + (d.qty > 1 ? ' x' + d.qty : '');
    }).join(', ');
}

// =============================================
// RENDER HELPERS
// =============================================
function renderContact(c) {
    if (!c || (!c.name && !c.phone)) return '<span class="text-muted">-</span>';
    let h = '';
    if (c.name) h += '<i class="fas fa-user-tie me-1"></i>' + esc(c.name);
    if (c.name && c.phone) h += ' &middot; ';
    if (c.phone) h += '<a href="tel:' + esc(c.phone) + '" class="text-decoration-none"><i class="fas fa-phone me-1"></i>' + esc(c.phone) + '</a>';
    return h;
}

function renderCheckinPhoto(_photo) {
    return '';
}

function showCheckinPhoto(src) {
    document.getElementById('checkinPhotoImg').src = src;
    new bootstrap.Modal(document.getElementById('checkinPhotoModal')).show();
}

function renderDevices(devices) {
    if (!devices || devices.length === 0) return '<span class="text-muted">-</span>';
    return devices.map(d => {
        const actionColors = { spare: 'info', replace: 'warning', return: 'danger' };
        return '<div class="device-row mb-1"><span class="badge bg-' + (actionColors[d.action] || 'secondary') + '">' + esc(d.action) + '</span> ' + esc(d.device_type) + (d.qty > 1 ? ' x' + d.qty : '') + '</div>';
    }).join('');
}

function renderActions(w) {
    let html = '<div class="d-flex flex-wrap gap-1">';
    if (w.status === 'planned') {
        html += '<button class="btn btn-sm btn-outline-secondary btn-action" onclick="openSwapModal(' + w.work_id + ', \'' + escAttr(w.full_name) + '\', \'' + escAttr(w.place_name) + '\', \'' + escAttr(w.emp_id) + '\')"><i class="fas fa-exchange-alt"></i></button>';
        html += '<button class="btn btn-sm btn-primary btn-action" onclick="startWork(' + w.work_id + ', \'' + escAttr(w.place_name) + '\')"><i class="fas fa-play me-1"></i>Start</button>';
        html += '<button class="btn btn-sm btn-outline-danger btn-action" onclick="openDeleteModal(' + w.work_id + ', \'' + escAttr(w.place_name) + '\')"><i class="fas fa-trash"></i></button>';
    } else if (w.status === 'active') {
        html += '<button class="btn btn-sm btn-danger btn-action" onclick="openEndModal(' + w.work_id + ', \'' + escAttr(w.place_name) + '\', \'' + escAttr(w.full_name) + '\')"><i class="fas fa-stop me-1"></i>End</button>';
    }
    html += '</div>';
    return html;
}

function priorityBadge(p) {
    const map = { critical: ['danger', 'ด่วนมาก'], high: ['warning text-dark', 'ด่วน'], normal: ['primary', 'ปกติ'], low: ['secondary', 'ต่ำ'] };
    const [cls, text] = map[p] || ['primary', 'ปกติ'];
    return '<span class="badge bg-' + cls + '">' + text + '</span>';
}

function categoryBadge(c) {
    if (!c) return '-';
    return esc(c);
}

function statusBadge(s) {
    const map = { active: ['success', 'Active'], planned: ['warning text-dark', 'Planned'] };
    const [cls, text] = map[s] || ['secondary', s];
    return '<span class="badge bg-' + cls + '">' + text + '</span>';
}

function formatTime(dt) {
    if (!dt) return '-';
    return dt.substring(11, 16);
}

function formatDateTime(dt) {
    if (!dt) return '-';
    const d = new Date(dt.replace(' ', 'T'));
    return ('0'+d.getDate()).slice(-2) + '/' + ('0'+(d.getMonth()+1)).slice(-2) + ' ' + ('0'+d.getHours()).slice(-2) + ':' + ('0'+d.getMinutes()).slice(-2);
}

function formatDateTH(dateStr) {
    const d = new Date(dateStr);
    const months = ['ม.ค.','ก.พ.','มี.ค.','เม.ย.','พ.ค.','มิ.ย.','ก.ค.','ส.ค.','ก.ย.','ต.ค.','พ.ย.','ธ.ค.'];
    return d.getDate() + ' ' + months[d.getMonth()] + ' ' + (d.getFullYear() + 543);
}

// =============================================
// ADD WORK FORM (AJAX)
// =============================================
function submitAddWork(e) {
    e.preventDefault();
    const form = document.getElementById('addWorkForm');
    const btn = document.getElementById('btnSubmitWork');
    const spinner = document.getElementById('addSpinner');

    btn.disabled = true;
    spinner.style.display = '';

    const formData = new FormData(form);
    formData.append('csrf_token', getCsrfToken());

    fetch('work/add_work_ajax.php', { method: 'POST', body: formData })
    .then(r => r.json())
    .then(data => {
        btn.disabled = false;
        spinner.style.display = 'none';

        if (data.ok) {
            showToast(data.msg, 'success');
            resetForm();
            // ถ้ามีตารางในหน้านี้ → refresh, ถ้าไม่มี → redirect ไปดูที่ view=today
            if (document.getElementById('tableArea')) {
                refreshTable();
            } else {
                setTimeout(() => { window.location.href = 'planning.php?view=today'; }, 800);
            }
        } else {
            showToast(data.msg || 'เกิดข้อผิดพลาด', 'error');
        }
    })
    .catch(() => {
        btn.disabled = false;
        spinner.style.display = 'none';
        showToast('เกิดข้อผิดพลาดในการเชื่อมต่อ', 'error');
    });

    return false;
}

function resetForm() {
    document.getElementById('addWorkForm').reset();
    pickedItems = [];
    pickIdx = 0;
    currentMapId = null;
    renderSelectedList();
    document.getElementById('contactPreview').style.display = 'none';
    document.getElementById('empStatusPreview').style.display = 'none';

    // Reset datetime to now
    const now = new Date();
    now.setMinutes(now.getMinutes() - now.getTimezoneOffset());
    document.getElementById('startTimeInput').value = now.toISOString().slice(0, 16);
}

function toggleAddForm() {
    const body = document.getElementById('addFormBody');
    const icon = document.getElementById('addFormToggleIcon');
    if (body.style.display === 'none') {
        body.style.display = '';
        icon.style.transform = 'rotate(0deg)';
    } else {
        body.style.display = 'none';
        icon.style.transform = 'rotate(180deg)';
    }
}

// =============================================
// START WORK (AJAX)
// =============================================
function startWork(workId, placeName) {
    if (!confirm('ยืนยันเริ่มงาน "' + placeName + '" ?')) return;

    fetch('work/start_work_ajax.php', {
        method: 'POST',
        body: new URLSearchParams({ work_id: workId, csrf_token: getCsrfToken() })
    })
    .then(r => r.json())
    .then(data => {
        if (data.ok) {
            showToast(data.msg, 'success');
            refreshTable();
        } else {
            showToast(data.msg || 'เกิดข้อผิดพลาด', 'error');
        }
    })
    .catch(() => showToast('เกิดข้อผิดพลาดในการเชื่อมต่อ', 'error'));
}

// =============================================
// END WORK (MODAL + AJAX)
// =============================================
function openEndModal(workId, placeName, empName) {
    document.getElementById('endWorkId').value = workId;
    document.getElementById('endPlace').textContent = placeName;
    document.getElementById('endEmpName').textContent = empName;
    document.getElementById('endSolution').value = '';
    endWorkModal.show();
}

function confirmEndWork() {
    const workId = document.getElementById('endWorkId').value;
    const solution = document.getElementById('endSolution').value;
    const btn = document.getElementById('btnConfirmEnd');
    btn.disabled = true;

    fetch('work/end_work_ajax.php', {
        method: 'POST',
        body: new URLSearchParams({ work_id: workId, solution: solution, csrf_token: getCsrfToken() })
    })
    .then(r => r.json())
    .then(data => {
        btn.disabled = false;
        if (data.ok) {
            endWorkModal.hide();
            showToast(data.msg, 'success');

            // Animate row removal
            const row = document.getElementById('work-row-' + workId);
            if (row) {
                row.classList.add('fade-out');
                setTimeout(() => refreshTable(), 400);
            } else {
                refreshTable();
            }
        } else {
            showToast(data.msg || 'เกิดข้อผิดพลาด', 'error');
        }
    })
    .catch(() => {
        btn.disabled = false;
        showToast('เกิดข้อผิดพลาดในการเชื่อมต่อ', 'error');
    });
}

// =============================================
// DELETE WORK (MODAL + AJAX)
// =============================================
function openDeleteModal(workId, placeName) {
    document.getElementById('deleteWorkId').value = workId;
    document.getElementById('deletePlace').textContent = placeName;
    deleteModal.show();
}

function confirmDelete() {
    const workId = document.getElementById('deleteWorkId').value;
    const btn = document.getElementById('btnConfirmDelete');
    btn.disabled = true;

    fetch('work/delete_work_ajax.php', {
        method: 'POST',
        body: new URLSearchParams({ work_id: workId, csrf_token: getCsrfToken() })
    })
    .then(r => r.json())
    .then(data => {
        btn.disabled = false;
        if (data.ok) {
            deleteModal.hide();
            showToast(data.msg, 'success');

            const row = document.getElementById('work-row-' + workId);
            if (row) {
                row.classList.add('fade-out');
                setTimeout(() => refreshTable(), 400);
            } else {
                refreshTable();
            }
        } else {
            showToast(data.msg || 'เกิดข้อผิดพลาด', 'error');
        }
    })
    .catch(() => {
        btn.disabled = false;
        showToast('เกิดข้อผิดพลาดในการเชื่อมต่อ', 'error');
    });
}

// =============================================
// SWAP EMPLOYEE (MODAL + AJAX)
// =============================================
function openSwapModal(workId, currentName, placeName, currentEmpId) {
    document.getElementById('swapWorkId').value = workId;
    document.getElementById('swapPlaceName').textContent = placeName;
    document.getElementById('swapCurrentEmp').textContent = currentName + ' (' + currentEmpId + ')';
    const sel = document.getElementById('swapNewEmp');
    sel.value = '';
    for (let opt of sel.options) { opt.hidden = (opt.value === currentEmpId); }
    swapModal.show();
}

function confirmSwap() {
    const workId = document.getElementById('swapWorkId').value;
    const newEmpId = document.getElementById('swapNewEmp').value;
    if (!newEmpId) { showToast('กรุณาเลือกพนักงานใหม่', 'warning'); return; }

    const btn = document.getElementById('btnConfirmSwap');
    btn.disabled = true;

    fetch('work/update_planned_emp_ajax.php', {
        method: 'POST',
        body: new URLSearchParams({ work_id: workId, emp_id: newEmpId, csrf_token: getCsrfToken() })
    })
    .then(r => r.json())
    .then(data => {
        btn.disabled = false;
        if (data.ok) {
            swapModal.hide();
            showToast('เปลี่ยนพนักงานเป็น ' + data.full_name + ' สำเร็จ', 'success');
            refreshTable();
        } else {
            showToast(data.msg || 'เกิดข้อผิดพลาด', 'error');
        }
    })
    .catch(() => {
        btn.disabled = false;
        showToast('เกิดข้อผิดพลาดในการเชื่อมต่อ', 'error');
    });
}

// =============================================
// MAP SELECTION → Contact + Store Equipment
// =============================================
function onMapChange() {
    const sel = document.getElementById('mapSelect');
    const preview = document.getElementById('contactPreview');
    const opt = sel.options[sel.selectedIndex];

    if (opt && opt.value) {
        const name = opt.dataset.contact || '';
        const phone = opt.dataset.phone || '';
        if (name || phone) {
            let html = '<i class="fas fa-address-book text-primary me-1"></i>';
            if (name) html += '<strong>' + name + '</strong>';
            if (name && phone) html += ' &middot; ';
            if (phone) html += '<a href="tel:' + phone + '"><i class="fas fa-phone"></i> ' + phone + '</a>';
            preview.innerHTML = html;
            preview.style.display = 'block';
        } else {
            preview.style.display = 'none';
        }
        currentMapId = opt.value;
    } else {
        preview.style.display = 'none';
        currentMapId = null;
    }
}

// =============================================
// EQUIPMENT PICKER — Clean Implementation
// =============================================
function getEquipIcon(type) {
    const t = (type || '').toLowerCase();
    if (t.includes('cpu') || t.includes('pc') || t.includes('computer')) return { icon: 'fa-microchip', bg: '#3182ce' };
    if (t.includes('monitor') || t.includes('จอ'))                        return { icon: 'fa-desktop',  bg: '#319795' };
    if (t.includes('print'))                                               return { icon: 'fa-print',    bg: '#805ad5' };
    if (t.includes('barcode') || t.includes('scanner'))                   return { icon: 'fa-barcode',  bg: '#dd6b20' };
    if (t.includes('ups'))                                                 return { icon: 'fa-car-battery', bg: '#e53e3e' };
    if (t.includes('cash drawer'))                                         return { icon: 'fa-cash-register', bg: '#38a169' };
    if (t.includes('cash reader'))                                         return { icon: 'fa-money-bill-wave', bg: '#d69e2e' };
    if (t.includes('router'))                                              return { icon: 'fa-wifi',     bg: '#5a67d8' };
    if (t.includes('access point'))                                        return { icon: 'fa-broadcast-tower', bg: '#00b5d8' };
    if (t.includes('switch') || t.includes('hub'))                        return { icon: 'fa-network-wired', bg: '#2b6cb0' };
    if (t.includes('keyboard'))                                            return { icon: 'fa-keyboard', bg: '#718096' };
    if (t.includes('mouse'))                                               return { icon: 'fa-mouse',    bg: '#718096' };
    return { icon: 'fa-hdd', bg: '#4a5568' };
}

function pickItem(typeName) {
    if (!typeName) return;
    pickIdx++;
    pickedItems.push({ id: 'p' + pickIdx, type: typeName, action: 'spare', qty: 1 });
    renderSelectedList();
    showToast('<i class="fas fa-check me-1"></i>เพิ่ม ' + typeName + ' แล้ว', 'info');
}

function toggleCustomForm() {
    const form = document.getElementById('customDeviceForm');
    if (!form) return;
    if (form.style.display === 'none') {
        form.style.display = '';
        const inp = document.getElementById('customDeviceName');
        if (inp) { inp.value = ''; inp.focus(); }
        const btn = document.getElementById('btnAddDevice');
        if (btn) { btn.innerHTML = '<i class="fas fa-times me-1"></i>ยกเลิก'; btn.classList.replace('btn-outline-success', 'btn-outline-secondary'); }
    } else {
        hideCustomForm();
    }
}

function hideCustomForm() {
    const form = document.getElementById('customDeviceForm');
    if (form) form.style.display = 'none';
    const inp = document.getElementById('customDeviceName');
    if (inp) inp.value = '';
    const btn = document.getElementById('btnAddDevice');
    if (btn) { btn.innerHTML = '<i class="fas fa-plus me-1"></i>สร้างอุปกรณ์ใหม่'; btn.classList.replace('btn-outline-secondary', 'btn-outline-success'); }
}

function confirmCustomDevice() {
    const inp = document.getElementById('customDeviceName');
    if (!inp) return;
    const name = inp.value.trim();
    if (!name) { showToast('กรุณาพิมพ์ชื่ออุปกรณ์', 'warning'); inp.focus(); return; }

    // เพิ่มเข้า dropdown ถ้ายังไม่มี
    const sel = document.getElementById('deviceDropdown');
    if (sel) {
        const exists = Array.from(sel.options).some(o => o.value.toLowerCase() === name.toLowerCase());
        if (!exists) {
            const opt = document.createElement('option');
            opt.value = name;
            opt.textContent = name;
            opt.dataset.custom = '1';
            sel.appendChild(opt);
        }
    }

    pickItem(name);
    hideCustomForm();
}

function clearAllPicked() {
    if (pickedItems.length === 0) return;
    pickedItems = [];
    renderSelectedList();
}

function renderSelectedList() {
    const list      = document.getElementById('eqSelectedList');
    const badge1    = document.getElementById('eqSelectedCount');
    const badge2    = document.getElementById('eqCountBadge');
    const clearBtn  = document.getElementById('btnClearAll');
    if (!list) return;

    const n = pickedItems.length;
    if (badge1) badge1.textContent = n;
    if (badge2) badge2.textContent = n;
    if (clearBtn) clearBtn.hidden = n === 0;

    if (n === 0) {
        list.innerHTML = '<div class="eq-sel-empty"><i class="fas fa-inbox me-1"></i>ยังไม่ได้เลือกอุปกรณ์</div>';
        syncHidden();
        return;
    }

    let html = '';
    pickedItems.forEach((item, idx) => {
        const actionLabels = { spare: 'Spare', replace: 'Replace', return: 'Return' };
        html += '<div class="eq-sel-item" id="sel-' + esc(item.id) + '">';
        html += '<div class="eq-sel-name">' + esc(item.type) + '</div>';
        html += '<div class="eq-sel-controls">';

        // Action dropdown
        html += '<select class="form-select form-select-sm" onchange="updatePicked(' + idx + ',\'action\',this.value)" style="width:95px;">';
        ['spare', 'replace', 'return'].forEach(a => {
            html += '<option value="' + a + '"' + (item.action === a ? ' selected' : '') + '>' + actionLabels[a] + '</option>';
        });
        html += '</select>';

        // Qty
        html += '<input type="number" class="form-control form-control-sm" value="' + item.qty + '" min="1" max="99" style="width:58px;" '
            + 'onchange="updatePicked(' + idx + ',\'qty\',this.value)" oninput="updatePicked(' + idx + ',\'qty\',this.value)">';

        // Remove
        html += '<button type="button" class="btn btn-sm btn-outline-danger" onclick="removePicked(' + idx + ')" title="ลบ"><i class="fas fa-times"></i></button>';
        html += '</div></div>';
    });

    list.innerHTML = html;
    syncHidden();
}

function updatePicked(idx, field, value) {
    if (!pickedItems[idx]) return;
    pickedItems[idx][field] = field === 'qty' ? (Math.max(1, parseInt(value) || 1)) : value;
    syncHidden();
}

function removePicked(idx) {
    pickedItems.splice(idx, 1);
    renderSelectedList();
}

function syncHidden() {
    const container = document.getElementById('device-container');
    if (!container) return;
    container.innerHTML = '';
    pickedItems.forEach((item, idx) => {
        const div = document.createElement('div');
        div.innerHTML =
            '<input type="hidden" name="devices[' + idx + '][action]"      value="' + escAttr(item.action) + '">' +
            '<input type="hidden" name="devices[' + idx + '][device_type]" value="' + escAttr(item.type)   + '">' +
            '<input type="hidden" name="devices[' + idx + '][device_name]" value="">' +
            '<input type="hidden" name="devices[' + idx + '][qty]"         value="' + item.qty + '">' +
            '<input type="hidden" name="devices[' + idx + '][note]"        value="">';
        container.appendChild(div);
    });
}

// =============================================
// UTILITY
// =============================================
function esc(str) {
    const div = document.createElement('div');
    div.textContent = str ?? '';
    return div.innerHTML;
}

function escAttr(str) {
    return (str ?? '').replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/'/g, '&#39;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
}
