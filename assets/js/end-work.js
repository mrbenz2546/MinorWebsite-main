// =============================================
// end_work.php — Solution select + Photo upload
// =============================================

// === Solution: show text input when "อื่นๆ" selected ===
const solutionSelect = document.getElementById('solutionSelect');
const solutionOther = document.getElementById('solutionOther');

solutionSelect.addEventListener('change', function() {
    if (this.value === 'อื่นๆ') {
        solutionOther.style.display = '';
        solutionOther.required = true;
        solutionOther.focus();
    } else {
        solutionOther.style.display = 'none';
        solutionOther.required = false;
        solutionOther.value = '';
    }
});

// === Section 1: Stamp Photos (required, multi) ===
const stampInput = document.getElementById('stampInput');
const stampPreview = document.getElementById('stampPreview');
let stampFiles = [];

stampInput.addEventListener('change', function() {
    stampFiles = stampFiles.concat(Array.from(this.files));
    updateStampInput();
    renderStampPreviews();
});

function renderStampPreviews() {
    stampPreview.innerHTML = '';
    stampFiles.forEach(function(file, idx) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const item = document.createElement('div');
            item.className = 'preview-item';
            item.innerHTML = '<img src="' + e.target.result + '" alt="stamp">';
            const removeBtn = document.createElement('button');
            removeBtn.type = 'button';
            removeBtn.className = 'remove-btn';
            removeBtn.innerHTML = '&times;';
            removeBtn.onclick = function() {
                stampFiles.splice(idx, 1);
                updateStampInput();
                renderStampPreviews();
            };
            item.appendChild(removeBtn);
            stampPreview.appendChild(item);
        };
        reader.readAsDataURL(file);
    });
}

function updateStampInput() {
    const dt = new DataTransfer();
    stampFiles.forEach(function(f) { dt.items.add(f); });
    stampInput.files = dt.files;
}

// === Section 2: Work Photos (optional) ===
const photoInput = document.getElementById('photoInput');
const photoPreview = document.getElementById('photoPreview');
let workFiles = [];

photoInput.addEventListener('change', function() {
    photoPreview.innerHTML = '';
    workFiles = Array.from(this.files);
    renderWorkPreviews();
});

function renderWorkPreviews() {
    photoPreview.innerHTML = '';
    workFiles.forEach(function(file, idx) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const item = document.createElement('div');
            item.className = 'preview-item';
            item.innerHTML = '<img src="' + e.target.result + '" alt="preview">';
            const removeBtn = document.createElement('button');
            removeBtn.type = 'button';
            removeBtn.className = 'remove-btn';
            removeBtn.innerHTML = '&times;';
            removeBtn.onclick = function() {
                workFiles.splice(idx, 1);
                updateWorkInput();
                renderWorkPreviews();
            };
            item.appendChild(removeBtn);
            photoPreview.appendChild(item);
        };
        reader.readAsDataURL(file);
    });
}

function updateWorkInput() {
    const dt = new DataTransfer();
    workFiles.forEach(function(f) { dt.items.add(f); });
    photoInput.files = dt.files;
}

// === Form Validation: stamp photo is required ===
document.getElementById('endWorkForm').addEventListener('submit', function(e) {
    if (stampFiles.length === 0) {
        e.preventDefault();
        alert('กรุณาถ่ายรูปใบงาน + ตราร้าน ก่อนปิดงาน');
        stampInput.focus();
        return false;
    }
});
