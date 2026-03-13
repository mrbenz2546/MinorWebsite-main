// ---- ดูรูปใหญ่ ----
function openPhoto(src) {
    document.getElementById('modalPhoto').src = src;
    new bootstrap.Modal(document.getElementById('photoModal')).show();
}
