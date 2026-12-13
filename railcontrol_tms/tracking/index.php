
<?php

require_once __DIR__ . '/../config/app.php';

require_login();


// Page configuration
$pageTitle = 'Train Tracking';
$activePage = 'tracking';


// Retrieve latest train position records
$rows = $pdo->query("
    SELECT
        p.*,
        t.train_code,
        t.train_name,
        s.station_name

    FROM train_positions p

    JOIN trains t
        ON p.train_id = t.id

    LEFT JOIN stations s
        ON p.station_id = s.id

    WHERE p.id = (
    SELECT p2.id
    FROM train_positions p2
    WHERE p2.train_id = p.train_id
    ORDER BY p2.recorded_at DESC, p2.id DESC
    LIMIT 1
    )
     
    ORDER BY p.recorded_at DESC
")->fetchAll();


// Include page header
require __DIR__ . '/../includes/header.php';

?>


<!-- Page Introduction -->
<div class="page-intro">

    <div>

        <h2>
            Network Tracking
        </h2>

        <p>
            Latest recorded train positions and movement status.
        </p>

    </div>

    <span class="badge badge-blue">
        Database Position Records
    </span>

</div>




<!-- Leaflet CSS -->
<link rel="stylesheet"
      href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">

<!-- Leaflet JavaScript -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<!-- Railway Network Map -->
<div class="card">

    <h3 class="section-title">
        Railway Network Map
    </h3>

    <div id="trainMap"></div>

    <!-- Map Legend -->
    <div class="map-legend">
        <span>🟢 Moving</span>
        <span>🔵 On Time</span>
        <span>🟠 Delayed</span>
        <span>🔴 Stopped</span>
    </div>

</div>

<style>
    #trainMap {
        width: 100%;
        height: 500px;
        border-radius: 12px;
        z-index: 1;
    }

    .map-legend {
        display: flex;
        justify-content: center;
        flex-wrap: wrap;
        gap: 20px;
        padding: 15px 0 0;
        font-size: 12px;
        font-weight: 600;
    }

    .train-marker {
        background: transparent;
        border: none;
    }

    .train-marker-icon {
        width: 36px;
        height: 36px;
        border: 3px solid white;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
        box-shadow: 0 3px 8px rgba(0,0,0,0.3);
    }

    @media (max-width: 760px) {
        #trainMap {
            height: 350px;
        }
    }
</style>

<script>
    // Initialize the map
    const map = L.map('trainMap').setView(
        [2.8, 102.0], 8
    );

    // Load OpenStreetMap
    L.tileLayer(
        'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
        {
            attribution: '&copy; OpenStreetMap contributors',
            maxZoom: 19
        }
    ).addTo(map);

    // Retrieve train positions from PHP
    const trains = <?= json_encode(
        $rows,
        JSON_HEX_TAG |
        JSON_HEX_AMP |
        JSON_HEX_APOS |
        JSON_HEX_QUOT |
        JSON_INVALID_UTF8_SUBSTITUTE
    ) ?>;

    // Movement status colours
    const colours = {
        'Moving': '#21976b',
        'On Time': '#2563eb',
        'Delayed': '#e5a32c',
        'Stopped': '#d9534f'
    };

    const markers = [];

    // Display each train on the map
    trains.forEach(function(train) {

        if (
            train.latitude === null ||
            train.longitude === null ||
            train.latitude === '' ||
            train.longitude === ''
        ) {
            return;
        }

        const lat = Number(train.latitude);
        const lng = Number(train.longitude);

        if (
            !Number.isFinite(lat) ||
            !Number.isFinite(lng) ||
            Math.abs(lat) > 90 ||
            Math.abs(lng) > 180
        ) {
            return;
        }

        const colour =
            colours[train.movement_status] || '#748296';

        // Custom train marker
        const trainIcon = L.divIcon({
            className: 'train-marker',
            html: `
                <div class="train-marker-icon"
                     style="background:${colour}">
                    🚆
                </div>
            `,
            iconSize: [36, 36],
            iconAnchor: [18, 18],
            popupAnchor: [0, -18]
        });

        // Create marker
        const marker = L.marker([lat, lng], {
            icon: trainIcon
        }).addTo(map);

        // Train information popup
        const popup = document.createElement('div');

        const title = document.createElement('strong');
        title.textContent = train.train_code;
        popup.appendChild(title);

        const details = [
            train.train_name,
            'Station: ' + (train.station_name || 'Not specified'),
            'Status: ' + train.movement_status,
            'Latitude: ' + lat,
            'Longitude: ' + lng,
            'Recorded: ' + train.recorded_at
        ];

        details.forEach(function(detail) {
            const line = document.createElement('div');
            line.textContent = detail;
            popup.appendChild(line);
        });

        marker.bindPopup(popup);

        markers.push(marker);
    });

    // Automatically adjust map to show all trains
    if (markers.length > 0) {
        const group = L.featureGroup(markers);

        map.fitBounds(group.getBounds(), {
            padding: [50, 50],
            maxZoom: 12
        });
    }
</script>

<!-- Latest Train Positions -->
<section class="card">

    <h3 class="section-title">
        Latest Train Positions
    </h3>


    <div class="table-wrap">

        <table>

            <tr>
                <th>Train</th>
                <th>Last Station</th>
                <th>Latitude</th>
                <th>Longitude</th>
                <th>Movement</th>
                <th>Recorded</th>
            </tr>


            <?php foreach ($rows as $r): ?>

                <tr>

                    <!-- Train Information -->
                    <td>
                        <?= e($r['train_code'] . ' · ' . $r['train_name']) ?>
                    </td>


                    <!-- Station Information -->
                    <td>
                        <?= e($r['station_name'] ?? 'Not specified') ?>
                    </td>


                    <!-- Train Coordinates -->
                    <td>
                        <?= e($r['latitude'] ?? '—') ?>
                    </td>

                    <td>
                        <?= e($r['longitude'] ?? '—') ?>
                    </td>


                    <!-- Movement Status -->
                    <td>

                        <span class="badge badge-blue">
                            <?= e($r['movement_status']) ?>
                        </span>

                    </td>


                    <!-- Record Timestamp -->
                    <td>
                        <?= e($r['recorded_at']) ?>
                    </td>

                </tr>

            <?php endforeach; ?>


            <!-- Empty Table Message -->
            <?php if (!$rows): ?>

                <tr>

                    <td colspan="6" class="empty">
                        No train position records found.
                    </td>

                </tr>

            <?php endif; ?>

        </table>

    </div>

</section>



<?php

// Include page footer
require __DIR__ . '/../includes/footer.php';

?>
