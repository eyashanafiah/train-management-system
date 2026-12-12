(function () {
    'use strict';

    const mapElement = document.getElementById('gisMap');
    if (!mapElement || typeof L === 'undefined') {
        if (mapElement) {
            mapElement.innerHTML = '<div class="map-load-error">The map library could not be loaded. Check your internet connection and refresh this page.</div>';
        }
        return;
    }

    const data = window.member7GISData || { assets: [], trains: [], zones: [] };
    const map = L.map('gisMap', { scrollWheelZoom: true }).setView([2.85, 102.15], 7);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a> contributors'
    }).addTo(map);

    const assetLayer = L.layerGroup().addTo(map);
    const trainLayer = L.layerGroup().addTo(map);
    const zoneLayer = L.layerGroup().addTo(map);
    const allCoordinates = [];

    function escapeHtml(value) {
        return String(value == null ? '' : value).replace(/[&<>"']/g, function (character) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[character];
        });
    }

    function statusColor(status) {
        if (status === 'Good' || status === 'Completed' || status === 'On Time' || status === 'Moving') return '#21976b';
        if (status === 'Fair' || status === 'Active' || status === 'Delayed') return '#e5a32c';
        return '#d9534f';
    }

    function markerIcon(symbol, className) {
        return L.divIcon({
            className: 'gis-div-icon',
            html: '<span class="gis-marker ' + className + '">' + symbol + '</span>',
            iconSize: [30, 30],
            iconAnchor: [15, 15]
        });
    }

    (data.assets || []).forEach(function (asset) {
        const lat = Number(asset.latitude);
        const lng = Number(asset.longitude);
        if (!Number.isFinite(lat) || !Number.isFinite(lng)) return;

        const marker = L.marker([lat, lng], {
            icon: markerIcon('◆', 'asset-marker asset-' + String(asset.condition_status || 'Good').toLowerCase())
        });
        marker.bindPopup(
            '<div class="gis-popup"><strong>' + escapeHtml(asset.asset_code) + ' · ' + escapeHtml(asset.name) + '</strong>' +
            '<span>Type: ' + escapeHtml(asset.type_name) + '</span>' +
            '<span>Line: ' + escapeHtml(asset.line_name) + '</span>' +
            '<span>Condition: <b style="color:' + statusColor(asset.condition_status) + '">' + escapeHtml(asset.condition_status) + '</b></span>' +
            '<span>Chainage: ' + escapeHtml(asset.chainage_km) + ' km</span></div>'
        );
        marker.addTo(assetLayer);
        allCoordinates.push([lat, lng]);
    });

    (data.trains || []).forEach(function (train) {
        const lat = Number(train.latitude);
        const lng = Number(train.longitude);
        if (!Number.isFinite(lat) || !Number.isFinite(lng)) return;

        const marker = L.marker([lat, lng], { icon: markerIcon('T', 'train-marker') });
        marker.bindPopup(
            '<div class="gis-popup"><strong>🚆 ' + escapeHtml(train.train_code) + ' · ' + escapeHtml(train.train_name) + '</strong>' +
            '<span>Status: ' + escapeHtml(train.movement_status) + '</span>' +
            '<span>Nearest recorded station: ' + escapeHtml(train.station_name || 'Not specified') + '</span>' +
            '<span>Recorded: ' + escapeHtml(train.recorded_at) + '</span></div>'
        );
        marker.addTo(trainLayer);
        allCoordinates.push([lat, lng]);
    });

    (data.zones || []).forEach(function (zone) {
        const lat = Number(zone.latitude);
        const lng = Number(zone.longitude);
        if (!Number.isFinite(lat) || !Number.isFinite(lng)) return;

        const color = zone.status === 'Completed' ? '#21976b' : (zone.status === 'Restricted' ? '#d9534f' : '#e5a32c');
        const circle = L.circle([lat, lng], {
            radius: Number(zone.radius_m) || 500,
            color: color,
            weight: 2,
            fillColor: color,
            fillOpacity: 0.18
        });
        circle.bindPopup(
            '<div class="gis-popup"><strong>' + escapeHtml(zone.zone_name) + '</strong>' +
            '<span>Status: ' + escapeHtml(zone.status) + '</span>' +
            '<span>Radius: ' + escapeHtml(zone.radius_m) + ' metres</span>' +
            '<span>' + escapeHtml(zone.description || 'No description provided.') + '</span></div>'
        );
        circle.addTo(zoneLayer);
        allCoordinates.push([lat, lng]);
    });

    if (allCoordinates.length > 1) {
        map.fitBounds(allCoordinates, { padding: [35, 35], maxZoom: 10 });
    } else if (allCoordinates.length === 1) {
        map.setView(allCoordinates[0], 10);
    }

    document.querySelectorAll('[data-map-layer]').forEach(function (checkbox) {
        checkbox.addEventListener('change', function () {
            const layers = { assets: assetLayer, trains: trainLayer, zones: zoneLayer };
            const layer = layers[checkbox.dataset.mapLayer];
            if (!layer) return;
            if (checkbox.checked) map.addLayer(layer);
            else map.removeLayer(layer);
        });
    });

    const zoneForm = document.getElementById('workZoneForm');
    if (!zoneForm || !window.member7CanManageZones) return;

    const latitudeInput = document.getElementById('zoneLatitude');
    const longitudeInput = document.getElementById('zoneLongitude');
    const nameInput = document.getElementById('zoneName');
    const descriptionInput = document.getElementById('zoneDescription');
    const radiusInput = document.getElementById('zoneRadius');
    const statusInput = document.getElementById('zoneStatus');
    const actionInput = document.getElementById('zoneAction');
    const idInput = document.getElementById('zoneId');
    const submitButton = document.getElementById('zoneSubmit');
    const cancelButton = document.getElementById('zoneCancel');
    let draftMarker = null;

    map.on('click', function (event) {
        latitudeInput.value = event.latlng.lat.toFixed(7);
        longitudeInput.value = event.latlng.lng.toFixed(7);
        if (draftMarker) map.removeLayer(draftMarker);
        draftMarker = L.marker(event.latlng, { draggable: true, icon: markerIcon('+', 'draft-marker') }).addTo(map);
        draftMarker.bindPopup('New work-zone location').openPopup();
        draftMarker.on('dragend', function (dragEvent) {
            const point = dragEvent.target.getLatLng();
            latitudeInput.value = point.lat.toFixed(7);
            longitudeInput.value = point.lng.toFixed(7);
        });
    });

    function resetZoneForm() {
        zoneForm.reset();
        actionInput.value = 'create';
        idInput.value = '';
        radiusInput.value = '500';
        statusInput.value = 'Active';
        submitButton.textContent = '＋ Save Work Zone';
        cancelButton.hidden = true;
        if (draftMarker) {
            map.removeLayer(draftMarker);
            draftMarker = null;
        }
    }

    document.querySelectorAll('[data-edit-zone]').forEach(function (button) {
        button.addEventListener('click', function () {
            const zoneId = Number(button.dataset.editZone);
            const zone = (data.zones || []).find(function (item) { return Number(item.id) === zoneId; });
            if (!zone) return;

            actionInput.value = 'update';
            idInput.value = zone.id;
            nameInput.value = zone.zone_name || '';
            descriptionInput.value = zone.description || '';
            latitudeInput.value = zone.latitude;
            longitudeInput.value = zone.longitude;
            radiusInput.value = zone.radius_m;
            statusInput.value = zone.status;
            submitButton.textContent = 'Save Changes';
            cancelButton.hidden = false;

            const point = [Number(zone.latitude), Number(zone.longitude)];
            map.setView(point, 12);
            L.circle(point, { radius: Number(zone.radius_m) || 500, color: '#19b6ad', fillOpacity: 0.08 }).addTo(map).bindPopup('Selected work zone').openPopup();
            zoneForm.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    });

    cancelButton.addEventListener('click', resetZoneForm);
})();
