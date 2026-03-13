function showPhoto(src) {
    document.getElementById('modalImg').src = src;
    new bootstrap.Modal(document.getElementById('photoModal')).show();
}
