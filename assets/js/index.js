// =============================================
// index.php — Swap Modal + Auto-Refresh
// =============================================

const swapModal = new bootstrap.Modal(document.getElementById('swapModal'));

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
    if (!newEmpId) { alert('กรุณาเลือกพนักงานใหม่'); return; }

    fetch('work/update_planned_emp_ajax.php', {
        method: 'POST',
        body: new URLSearchParams({ work_id: workId, emp_id: newEmpId, csrf_token: getCsrfToken() })
    })
    .then(r => r.json())
    .then(data => {
        if (data.ok) { swapModal.hide(); location.reload(); }
        else { alert(data.msg || 'เกิดข้อผิดพลาด'); }
    })
    .catch(() => alert('เกิดข้อผิดพลาดในการเชื่อมต่อ'));
}

// =============================================
// Auto-Refresh: อัปเดตตารางพนักงานแบบ Real-time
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
    if (!emp.latest) return '<span class="text-muted">-</span>';
    const lw = emp.latest;
    const wid = lw.work_id;
    const place = escHtml(lw.place_name);

    let devHtml = '';
    if (lw.devices && lw.devices.length > 0) {
        devHtml = '<ul class="mb-0 ps-3 small">';
        lw.devices.forEach(dev => {
            const ab = dev.action === 'spare' ? '<span class="badge bg-info">spare</span>'
                : dev.action === 'replace' ? '<span class="badge bg-warning text-dark">replace</span>'
                : dev.action === 'return' ? '<span class="badge bg-secondary">return</span>' : '';
            devHtml += `<li>${ab} ${escHtml(dev.device_type)} x ${dev.qty}</li>`;
        });
        devHtml += '</ul>';
    }

    if (lw.wstatus === 'planned') {
        return `<span class="badge bg-primary">รอเริ่มงาน</span><br>${place}${devHtml}`;
    } else if (lw.wstatus === 'active') {
        return `<span class="badge bg-success">กำลังทำ</span><br>${place}${devHtml}`;
    } else {
        return `<span class="badge bg-secondary">ล่าสุด</span><br>${place}`;
    }
}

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
                        <form action="${BASE_URL}/delete_data.php" method="POST" style="display:inline;" onsubmit="return confirm('ยืนยันลบพนักงาน ${escHtml(emp.full_name)} ?')">
                            <input type="hidden" name="csrf_token" value="${getCsrfToken()}">
                            <input type="hidden" name="id" value="${escHtml(emp.emp_id)}">
                            <button type="submit" class="btn btn-link text-danger p-0">ลบ</button>
                        </form>
                    </td>
                </tr>`;
            });

            tbody.innerHTML = html;
        })
        .catch(err => console.error('Auto-refresh error:', err));
}

// Auto-refresh ทุก 15 วินาที
setInterval(refreshEmpTable, 15000);
