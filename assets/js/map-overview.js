// ===== Filter Stores =====
function filterStores(type, btn) {
    document.querySelectorAll('.chip').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    document.getElementById('storeSearch').value = '';

    document.querySelectorAll('.store-item').forEach(item => {
        item.style.display = (type === 'all' || item.dataset.type === type) ? '' : 'none';
    });
}

// ===== Search Stores =====
function searchStores(q) {
    const query = q.toLowerCase().trim();
    document.querySelectorAll('.chip').forEach(b => b.classList.remove('active'));
    document.querySelector('.chip').classList.add('active');

    document.querySelectorAll('.store-item').forEach(item => {
        if (!query || item.dataset.name.includes(query)) {
            item.style.display = '';
        } else {
            item.style.display = 'none';
        }
    });
}
