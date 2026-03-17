// =============================================
// index.php — Real-time Dashboard
// SSE (Server-Sent Events) + Fallback Polling
// =============================================

const swapModal = new bootstrap.Modal(document.getElementById('swapModal'));

// =============================================
// Badge Builders
// =============================================

function shiftCodeBadge(code) {
    code = (code || '').toUpperCase().trim();
    if (['M1','M2','M3','M4','M5'].includes(code))
        return `<span class="badge bg-success">${code}</span>`;
    if (code === 'OT1')  return `<span class="badge bg-warning text-dark">${code}</span>`;
    if (code === 'H')    return `<span class="badge bg-danger">หยุด</span>`;
    if (code === 'V')    return `<span class="badge bg-warning text-dark">พักร้อน</span>`;
    if (code === 'P')    return `<span class="badge bg-secondary">P</span>`;
    return code ? `<span class="badge bg-secondary">${code}</span>` : `<span class="badge bg-secondary">-</span>`;
}

// =============================================
// Swap Modal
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
    const workId   = document.getElementById('swapWorkId').value;
    const newEmpId = document.getElementById('swapNewEmp').value;
    if (!newEmpId) { alert('กรุณาเลือกพนักงานใหม่'); return; }

    fetch('work/update_planned_emp_ajax.php', {
        method: 'POST',
        body: new URLSearchParams({ work_id: workId, emp_id: newEmpId, csrf_token: getCsrfToken() })
    })
    .then(r => r.json())
    .then(data => {
        if (data.ok) {
            swapModal.hide();
            location.reload(); // โหลดใหม่เพื่ออัปเดตส่วน planned/active ด้วย
        } else {
            alert(data.msg || 'เกิดข้อผิดพลาด');
        }
    })
    .catch(() => alert('เกิดข้อผิดพลาดในการเชื่อมต่อ'));
}

// =============================================
// HTML Builders (Employee Table)
// =============================================

function escHtml(str) {
    if (!str) return '';
    const d = document.createElement('div');
    d.textContent = str;
    return d.innerHTML;
}

function buildPlanHtml(emp) {
    const remain = emp.counts.planned + emp.counts.active;
    return `<span class="plan-num">${remain}</span>`;
}

function buildLatestHtml(emp) {
    if (!emp.latest) return '<span class="text-muted small">-</span>';
    const lw      = emp.latest;
    const place   = escHtml(lw.place_name);
    const timeVal = lw.sort_time ? lw.sort_time.substring(11, 16) + ' น.' : '-';

    if (lw.wstatus === 'planned') {
        return `<span class="badge bg-primary badge-work-status">รอเริ่มงาน</span><br>
            <span class="fw-semibold small">${place}</span><br>
            <span class="text-muted work-time-label"><i class="fas fa-clock me-1"></i>เริ่ม ${timeVal}</span>`;
    } else if (lw.wstatus === 'active') {
        return `<span class="badge bg-success badge-work-status">กำลังทำ</span><br>
            <span class="fw-semibold small">${place}</span><br>
            <span class="text-muted work-time-label"><i class="fas fa-clock me-1"></i>เริ่ม ${timeVal}</span>`;
    } else {
        return `<span class="badge bg-secondary badge-work-status">จบงานแล้ว</span><br>
            <span class="fw-semibold small text-muted">${place}</span><br>
            <span class="text-muted work-time-label"><i class="fas fa-clock me-1"></i>จบ ${timeVal}</span>`;
    }
}

// =============================================
// Tooltip
// =============================================

function initTooltips(container = document) {
    container.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => {
        bootstrap.Tooltip.getOrCreateInstance(el);
    });
}

// =============================================
// Refresh Employee Table
// =============================================

function refreshEmpTable() {
    fetch('work/get_emp_table_ajax.php')
        .then(r => r.json())
        .then(data => {
            if (!data.ok) return;
            const tbody = document.getElementById('empTableBody');
            if (!tbody) return;

            let html = '';
            data.employees.forEach(emp => {
                const statusHtml = shiftCodeBadge(emp.shift_code || '');
                html += `<tr class="emp-table-updated">
                    <td>${escHtml(emp.emp_id)}</td>
                    <td><strong>${escHtml(emp.full_name)}</strong></td>
                    <td>${statusHtml}</td>
                    <td>${buildLatestHtml(emp)}</td>
                    <td>${buildPlanHtml(emp)}</td>
                    <td>
                        <a href="${BASE_URL}/employee/edit_employee.php?id=${encodeURIComponent(emp.emp_id)}" class="text-primary me-2">แก้ไข</a>
                        <form action="${BASE_URL}/employee/delete_data.php" method="POST" style="display:inline;"
                              onsubmit="return confirm('ยืนยันลบพนักงาน ${escHtml(emp.full_name)} ?')">
                            <input type="hidden" name="csrf_token" value="${getCsrfToken()}">
                            <input type="hidden" name="id" value="${escHtml(emp.emp_id)}">
                            <button type="submit" class="btn btn-link text-danger p-0">ลบ</button>
                        </form>
                    </td>
                </tr>`;
            });

            tbody.innerHTML = html;
            initTooltips(tbody);
        })
        .catch(err => console.error('Refresh error:', err));
}

// =============================================
// Real-time Strategy
// =============================================

let fallbackTimer = null;

/**
 * เริ่ม fallback polling (ใช้เมื่อ SSE ไม่พร้อม)
 * polling ทุก 5 วินาที
 */
function startFallbackPolling() {
    if (fallbackTimer) return; // ป้องกัน duplicate
    refreshEmpTable();
    fallbackTimer = setInterval(refreshEmpTable, 5000);
    console.info('[Dashboard] Fallback polling active (5s)');
}

/**
 * หยุด fallback polling (SSE กลับมาแล้ว)
 */
function stopFallbackPolling() {
    if (fallbackTimer) {
        clearInterval(fallbackTimer);
        fallbackTimer = null;
        console.info('[Dashboard] Fallback polling stopped');
    }
}

/**
 * เชื่อมต่อ SSE (Server-Sent Events)
 * เมื่อ server ตรวจพบการเปลี่ยนแปลง DB → refreshEmpTable()
 * เมื่อ SSE ล้มเหลว → fallback polling
 */
function connectSSE() {
    if (!window.EventSource) {
        // Browser ไม่รองรับ SSE → ใช้ polling แทน
        console.warn('[Dashboard] EventSource not supported, using polling');
        startFallbackPolling();
        return;
    }

    const es = new EventSource(BASE_URL + '/work/events_stream.php');

    es.addEventListener('connected', () => {
        stopFallbackPolling();
        refreshEmpTable(); // initial load
        console.info('[Dashboard] SSE connected');
    });

    es.addEventListener('workchange', () => {
        refreshEmpTable();
        console.info('[Dashboard] SSE workchange received');
    });

    es.onerror = () => {
        console.warn('[Dashboard] SSE error, falling back to polling');
        es.close();
        // รอ 3 วินาทีแล้วลอง reconnect SSE ใหม่
        setTimeout(() => {
            startFallbackPolling(); // เริ่ม backup ระหว่างรอ
            setTimeout(() => {
                stopFallbackPolling();
                connectSSE(); // ลอง SSE ใหม่
            }, 15000); // ลอง reconnect SSE หลัง 15s
        }, 3000);
    };
}

// =============================================
// Init
// =============================================

document.addEventListener('DOMContentLoaded', () => {
    initTooltips();
    connectSSE();
});
