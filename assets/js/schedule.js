// =============================================
// Schedule Table — Inline Edit with Popup
// =============================================
// SHIFTS variable is set by inline <script> in schedule_table.php

const popup = document.getElementById('shiftPopup');
const popupLabel = document.getElementById('popupLabel');
const popupBtns = document.getElementById('popupButtons');
let activeCell = null;

// สร้างปุ่มใน popup
function buildPopup() {
    let html = '';
    SHIFTS.forEach(s => {
        html += `<span class="shift-btn" data-code="${s.shift_code}"
                       style="background:${s.color_code}">${s.shift_code}</span>`;
    });
    html += `<span class="shift-btn clear-btn" data-code="-"><i class="fas fa-times"></i> ลบ</span>`;
    popupBtns.innerHTML = html;

    popupBtns.querySelectorAll('.shift-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const code = this.dataset.code;
            saveShift(code);
        });
    });
}
buildPopup();

// คลิก cell → แสดง popup
document.querySelectorAll('td.editable').forEach(td => {
    td.addEventListener('click', function(e) {
        e.stopPropagation();
        activeCell = this;

        const emp = this.dataset.emp;
        const date = this.dataset.date;
        popupLabel.textContent = `${emp} | ${date}`;

        const rect = this.getBoundingClientRect();
        let top = rect.bottom + 4;
        let left = rect.left;

        if (left + 200 > window.innerWidth) left = window.innerWidth - 210;
        if (top + 200 > window.innerHeight) top = rect.top - 200;

        popup.style.top = top + 'px';
        popup.style.left = left + 'px';
        popup.style.display = 'block';
    });
});

// คลิกนอก popup → ปิด
document.addEventListener('click', function() {
    popup.style.display = 'none';
    activeCell = null;
});
popup.addEventListener('click', function(e) { e.stopPropagation(); });

// บันทึกผ่าน AJAX
function saveShift(code) {
    if (!activeCell) return;
    const emp = activeCell.dataset.emp;
    const date = activeCell.dataset.date;

    popup.style.display = 'none';
    activeCell.classList.add('saving');

    const body = new URLSearchParams({ emp_id: emp, work_date: date, shift_code: code === '-' ? '' : code, csrf_token: getCsrfToken() });

    fetch('save_schedule_ajax.php', { method: 'POST', body: body })
        .then(r => r.json())
        .then(data => {
            activeCell.classList.remove('saving');
            if (data.ok) {
                activeCell.textContent = data.code;
                activeCell.style.backgroundColor = data.color;
                activeCell.className = 'editable';
                if (data.code === 'H') activeCell.classList.add('bg-holiday');
                else if (data.code === 'V') activeCell.classList.add('bg-vacation');
                else if (data.code === 'P') activeCell.classList.add('bg-personal');
                else if (data.code && data.code.includes('OT')) activeCell.classList.add('bg-ot');

                updateRowTotals(activeCell.closest('tr'));
            } else {
                alert('Error: ' + (data.msg || 'บันทึกไม่สำเร็จ'));
            }
            activeCell = null;
        })
        .catch(() => {
            activeCell.classList.remove('saving');
            alert('เกิดข้อผิดพลาดในการเชื่อมต่อ');
            activeCell = null;
        });
}

// อัปเดตยอดรวม H/V/P/OT ในแถว
function updateRowTotals(tr) {
    let h=0, v=0, p=0, ot=0;
    tr.querySelectorAll('td.editable').forEach(td => {
        const code = td.textContent.trim();
        if (code === 'H') h++;
        else if (code === 'V') v++;
        else if (code === 'P') p++;
        else if (code.includes('OT')) ot++;
    });
    const sums = tr.querySelectorAll('td.summary-box');
    if (sums.length >= 4) {
        sums[0].textContent = h;
        sums[1].textContent = v;
        sums[2].textContent = p;
        sums[3].textContent = ot;
    }
}
