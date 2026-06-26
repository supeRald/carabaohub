<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/db_connect.php';

// Kunin ang role at municipality mula sa session
$current_role = $_SESSION['role'] ?? 'AEW';
$user_municipality = $_SESSION['municipality'] ?? null;

// 1. Fetch filtered farmers
// Kung Admin, lahat. Kung AEW, filter by municipality.
$query = "SELECT id, full_name, category, commodity, latitude, longitude, municipality, barangay 
          FROM farmers 
          WHERE latitude IS NOT NULL AND longitude IS NOT NULL";

if ($current_role !== 'Admin' && $user_municipality) {
    $query .= " AND municipality = :mun";
    $stmt = $pdo->prepare($query);
    $stmt->execute(['mun' => $user_municipality]);
} else {
    $stmt = $pdo->query($query);
}

$farmers = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 2. Quick Stats Calculation (Gagamit na ito ng filtered data)
$stats = ['Farmer' => 0, 'Fisherfolk' => 0, 'Livestock' => 0];
foreach ($farmers as $f) {
    if (isset($stats[$f['category']])) {
        $stats[$f['category']]++;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Map Overview | CarabaoHub</title>
	<link rel="icon" type="image/png" href="../images/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.4.1/dist/MarkerCluster.css" />
    <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.4.1/dist/MarkerCluster.Default.css" />
    
    <style>
        :root { --pao-green: #2e7d32; --sidebar-width: 280px; }
        body { background-color: #f4f7f6; overflow: hidden; height: 100vh; }
        .main-content { margin-left: var(--sidebar-width); height: 100vh; display: flex; flex-direction: column; }
        
        #map { flex-grow: 1; width: 100%; z-index: 1; }
        
        /* Floating Sidebar for Stats */
        .stats-overlay {
            position: absolute;
            top: 20px;
            right: 20px;
            z-index: 1000;
            width: 250px;
        }
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            margin-bottom: 10px;
            border-left: 5px solid #ccc;
        }
        .farmer-border { border-left-color: #2e7d32; }   /* Green */
        .fisher-border { border-left-color: #0288d1; }   /* Blue */
        .livestock-border { border-left-color: #ffa000; } /* Orange */

        .map-label { font-weight: bold; font-size: 0.9rem; }
    </style>
</head>
<body>

<?php include __DIR__ . '/aew_sidebar.php'; ?>

<div class="main-content">
    <div id="map"></div>

    <div class="stats-overlay">
        <div class="stat-card farmer-border">
            <small class="text-muted text-uppercase fw-bold">Farmers</small>
            <h3 class="fw-bold mb-0 text-success"><?php echo $stats['Farmer']; ?></h3>
        </div>
        <div class="stat-card fisher-border">
            <small class="text-muted text-uppercase fw-bold">Fisherfolk</small>
            <h3 class="fw-bold mb-0 text-primary"><?php echo $stats['Fisherfolk']; ?></h3>
        </div>
        <div class="stat-card livestock-border">
            <small class="text-muted text-uppercase fw-bold">Livestock</small>
            <h3 class="fw-bold mb-0 text-warning"><?php echo $stats['Livestock']; ?></h3>
        </div>
        
        <div class="stat-card">
            <input type="text" id="mapSearch" class="form-control form-control-sm mb-2" placeholder="Search name or commodity...">
            <select id="filterCategory" class="form-select form-select-sm">
                <option value="all">All Categories</option>
                <option value="Farmer">Farmers</option>
                <option value="Fisherfolk">Fisherfolk</option>
                <option value="Livestock">Livestock</option>
            </select>
        </div>
    </div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://unpkg.com/leaflet.markercluster@1.4.1/dist/leaflet.markercluster.js"></script>

<script>
    // 1. Initialize Map
    // Naka-default muna sa Marinduque, pero mag-o-auto adjust ito mamaya sa bounds ng data
    const map = L.map('map').setView([13.4444, 121.8833], 11);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors'
    }).addTo(map);

    // 2. Data Preparation
    const farmerData = <?php echo json_encode($farmers); ?>;
    
    // LayerGroup para sa mga dots
    const markerLayer = L.layerGroup().addTo(map);

    const colors = {
        'Farmer': '#2e7d32',    // Green
        'Fisherfolk': '#0288d1', // Blue
        'Livestock': '#e65100'  // Deep Orange
    };

    // 3. Main Function to Render Dots
    function loadMarkers(filter = 'all', search = '') {
        markerLayer.clearLayers();

        farmerData.forEach(f => {
            const matchesFilter = (filter === 'all' || f.category === filter);
            const matchesSearch = (f.full_name.toLowerCase().includes(search.toLowerCase()) || 
                                  f.commodity.toLowerCase().includes(search.toLowerCase()));

            if (matchesFilter && matchesSearch) {
                const dot = L.circleMarker([f.latitude, f.longitude], {
                    radius: 6,
                    fillColor: colors[f.category],
                    color: "#ffffff",
                    weight: 1,
                    opacity: 1,
                    fillOpacity: 0.8
                });

                dot.bindPopup(`
                    <div class="p-1" style="min-width:160px">
                        <small class="fw-bold text-uppercase" style="color:${colors[f.category]}">${f.category}</small>
                        <h6 class="fw-bold mb-1">${f.full_name}</h6>
                        <hr class="my-1">
                        <div class="small text-muted">
                            <i class="fa-solid fa-tag me-1"></i> ${f.commodity}<br>
                            <i class="fa-solid fa-location-dot me-1"></i> ${f.barangay}, ${f.municipality}
                        </div>
                        <a href="farmers_list.php?search=${encodeURIComponent(f.full_name)}" class="btn btn-sm btn-success w-100 mt-2 text-white">View Profile</a>
                    </div>
                `);

                dot.addTo(markerLayer);
            }
        });
    }

    // 4. Add Legend to the Map
    const legend = L.control({ position: 'bottomleft' });
    legend.onAdd = function () {
        const div = L.DomUtil.create('div', 'info legend p-3 bg-white shadow-sm rounded-3');
        div.style.lineHeight = '1.5';
        div.innerHTML = '<h6 class="fw-bold mb-2 small">Legend</h6>';
        
        for (const [cat, color] of Object.entries(colors)) {
            div.innerHTML += `
                <div class="d-flex align-items-center mb-1">
                    <i style="background:${color}; width:12px; height:12px; border-radius:50%; display:inline-block; margin-right:8px; border:1px solid #fff; box-shadow:0 0 2px rgba(0,0,0,0.5);"></i>
                    <span class="small">${cat}</span>
                </div>`;
        }
        return div;
    };
    legend.addTo(map);

    // 5. Listeners for Search and Filter
    document.getElementById('mapSearch').addEventListener('input', (e) => {
        loadMarkers(document.getElementById('filterCategory').value, e.target.value);
    });

    document.getElementById('filterCategory').addEventListener('change', (e) => {
        loadMarkers(e.target.value, document.getElementById('mapSearch').value);
    });

    // 6. Initial Load with Auto-Focus
    function initialMapLoad() {
        loadMarkers();
        
        // I-focus ang mapa sa mga available markers (municipality ni AEW)
        if (farmerData.length > 0) {
            const markersArray = [];
            farmerData.forEach(f => {
                markersArray.push(L.marker([f.latitude, f.longitude]));
            });
            const group = new L.featureGroup(markersArray);
            map.fitBounds(group.getBounds().pad(0.2)); 
        }
    }

    initialMapLoad();

</script>

</body>
</html>