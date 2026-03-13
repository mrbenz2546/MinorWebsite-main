const map = L.map('map').setView([13.7563, 100.5018], 11);

L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; OpenStreetMap'
}).addTo(map);

function getColor(empId) {
    if (empId === 'EMP001') return 'blue';
    if (empId === 'EMP002') return 'green';
    if (empId === 'EMP003') return 'orange';
    return 'red';
}

workMarkers.forEach(item => {
    if (!item.lat || !item.lng) return;

    const icon = L.icon({
        iconUrl: `https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-${getColor(item.emp_id)}.png`,
        shadowUrl: 'https://unpkg.com/leaflet@1.9.4/dist/images/marker-shadow.png',
        iconSize: [25, 41],
        iconAnchor: [12, 41],
        popupAnchor: [1, -34]
    });

    L.marker([item.lat, item.lng], { icon })
        .addTo(map)
        .bindPopup(`
            <b>${item.place_name}</b><br>
            พนักงาน: ${item.full_name}<br>
            รหัส: ${item.emp_id}
        `);
});
