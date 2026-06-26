<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/db_connect.php';
checkRole(['Admin', 'AEW']); 

$current_role = $_SESSION['role'];
$user_assigned_mun = $_SESSION['municipality'] ?? '';

// Listahan ng mga bayan sa Marinduque
$municipalities = ['Boac', 'Buenavista', 'Gasan', 'Mogpog', 'Santa Cruz', 'Torrijos'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register New Farmer | CarabaoHub</title>
	<link rel="icon" type="image/png" href="../images/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
	<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
	<style>
        :root { --pao-green: #2e7d32; --sidebar-width: 280px; }
        body { background-color: #f4f7f6; font-family: 'Inter', sans-serif; }
        .main-content { margin-left: var(--sidebar-width); padding: 3rem; }
        .form-card { border: none; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); }
        .form-label { font-weight: 600; color: #444; font-size: 0.9rem; }
        .btn-gps { background: #e8f5e9; color: var(--pao-green); border: 2px dashed var(--pao-green); }
        .btn-gps:hover { background: var(--pao-green); color: white; }
    
		#map-picker { height: 300px; border-radius: 10px; margin-bottom: 15px; }
	</style>
</head>
<body>

<?php include __DIR__ . '/admin_sidebar.php'; ?>

<div class="main-content">
    <div class="container-fluid" style="max-width: 900px;">
        <div class="d-flex align-items-center mb-4">
            <a href="farmers_list.php" class="btn btn-light rounded-circle me-3 shadow-sm"><i class="fa-solid fa-arrow-left"></i></a>
            <div>
                <h2 class="fw-bold m-0">Register New Farmer</h2>
                <p class="text-muted m-0">Add a producer to the provincial directory</p>
            </div>
        </div>

        <div class="card form-card p-4 p-md-5">
            <form action="insert_farmer_process.php" method="POST">
                
                <h5 class="text-success fw-bold mb-4"><i class="fa-solid fa-address-card me-2"></i> Registration & Demographics</h5>
                <div class="row g-4 mb-5">
                    <div class="col-md-12">
                        <label class="form-label">RSBSA Number</label>
                        <input type="text" name="rsbsa_number" class="form-control form-control-lg border-0 bg-light rounded-3 fw-bold text-primary" placeholder="XX-XX-XX-XXX-XXXXXX">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Gender</label>
                        <select name="gender" class="form-select form-select-lg border-0 bg-light rounded-3">
                            <option value="">Select Gender</option>
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Birthday</label>
                        <input type="date" name="birthday" class="form-control form-control-lg border-0 bg-light rounded-3">
                    </div>
                </div>

                <h5 class="text-success fw-bold mb-4"><i class="fa-solid fa-id-card-clip me-2"></i> Personal & Category Information</h5>
                <div class="row g-4">
                    <div class="col-md-8">
                        <label class="form-label">Full Name</label>
                        <input type="text" name="full_name" class="form-control form-control-lg border-0 bg-light rounded-3" placeholder="e.g. Juan B. Dela Cruz" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Contact Number</label>
                        <input type="text" name="contact_no" class="form-control form-control-lg border-0 bg-light rounded-3" placeholder="09xxxxxxxxx">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Main Category</label>
                        <select name="category" class="form-select form-select-lg border-0 bg-light rounded-3" required>
                            <option value="">Select Category</option>
                            <option value="Farmer">Farmer (Crops)</option>
                            <option value="Fisherfolk">Fisherfolk (Fisheries)</option>
                            <option value="Livestock">Livestock (Animals)</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Primary Commodity</label>
                        <input type="text" name="commodity" class="form-control form-control-lg border-0 bg-light rounded-3" placeholder="e.g. Palay, Copra, Tilapia" required>
                    </div>
                </div>

                <hr class="my-5 opacity-50">

                <h5 class="text-success fw-bold mb-4"><i class="fa-solid fa-map-location-dot me-2"></i> Location & Association</h5>
                <div class="row g-4">
                    <div class="col-md-6">
                        <label class="form-label">Municipality</label>
                        <?php if ($current_role === 'Admin'): ?>
                            <select name="municipality" class="form-select form-select-lg border-0 bg-light rounded-3" required>
                                <option value="">Select Town</option>
                                <?php foreach($municipalities as $mun): ?>
                                    <option value="<?php echo $mun; ?>"><?php echo $mun; ?></option>
                                <?php endforeach; ?>
                            </select>
                        <?php else: ?>
                            <input type="text" class="form-control form-control-lg border-0 bg-secondary-subtle rounded-3" value="<?php echo $user_assigned_mun; ?>" readonly>
                            <input type="hidden" name="municipality" value="<?php echo $user_assigned_mun; ?>">
                        <?php endif; ?>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Barangay</label>
                        <input type="text" name="barangay" class="form-control form-control-lg border-0 bg-light rounded-3" placeholder="Enter Barangay" required>
                    </div>

                    <div class="col-md-8">
                        <label class="form-label">Association / Cluster</label>
                        <input type="text" name="association_cluster" class="form-control form-control-lg border-0 bg-light rounded-3" placeholder="Name of Cooperative or Group">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Area Size (Hectares)</label>
                        <input type="number" step="0.01" name="area_size" class="form-control form-control-lg border-0 bg-light rounded-3" placeholder="0.00">
                    </div>

                    <div class="col-md-12">
                        <label class="form-label d-block text-success fw-bold"><i class="fa-solid fa-map-pin me-2"></i> Set Precise Location</label>
                        <div class="location-card shadow-sm p-3 bg-white rounded-3 border">
                            <div class="row g-2 align-items-end">
                                <div class="col-md-4">
                                    <label class="small text-muted">Latitude</label>
                                    <input type="text" name="latitude" id="lat" class="form-control bg-light border-0" placeholder="13.xxxx">
                                </div>
                                <div class="col-md-4">
                                    <label class="small text-muted">Longitude</label>
                                    <input type="text" name="longitude" id="lng" class="form-control bg-light border-0" placeholder="121.xxxx">
                                </div>
                                <div class="col-md-4">
                                    <button type="button" onclick="getLocation()" class="btn btn-gps w-100 py-2 rounded-3 shadow-sm">
                                        <i class="fa-solid fa-location-crosshairs me-2"></i> Auto-Detect GPS
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-5">
                    <button type="submit" class="btn btn-success btn-lg w-100 rounded-pill shadow-sm fw-bold py-3">
                        <i class="fa-solid fa-cloud-arrow-up me-2"></i> Save Farmer to Database
                    </button>
                </div>

            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
function getLocation() {
    const btn = document.querySelector('.btn-gps');
    const latInput = document.getElementById('lat');
    const lngInput = document.getElementById('lng');

    if (!navigator.geolocation) {
        Swal.fire('Not Supported', 'Your browser does not support GPS.', 'error');
        return;
    }

    btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Searching...';
    btn.disabled = true;

    // CONFIDENCE STRATEGY: 
    // We try to get the location with a 20-second window.
    // If it fails, we offer to open a "Map Picker" or explain why.
    navigator.geolocation.getCurrentPosition(
        (pos) => {
            latInput.value = pos.coords.latitude.toFixed(8);
            lngInput.value = pos.coords.longitude.toFixed(8);
            
            btn.innerHTML = '<i class="fa-solid fa-check"></i> Found!';
            btn.classList.replace('btn-gps', 'btn-success');
            btn.disabled = false;
        },
        (err) => {
            btn.innerHTML = '<i class="fa-solid fa-location-crosshairs"></i> Retry GPS';
            btn.disabled = false;

            let advice = "Try standing near a window or turning on your phone's High Accuracy GPS.";
            if (window.location.protocol !== 'https:' && window.location.hostname !== 'localhost') {
                advice = "<strong>Security Error:</strong> Browsers block GPS on non-HTTPS sites. Please use HTTPS.";
            }

            Swal.fire({
                title: 'Cannot find your location',
                html: advice,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Enter Manually',
                cancelButtonText: 'Try Again'
            }).then((result) => {
                if (result.isConfirmed) {
                    latInput.focus(); // Direct them to the input
                }
            });
        },
        {
            enableHighAccuracy: true, // Set to true for better precision in agri-tech
            timeout: 20000,           // 20 seconds: enough time for a cold GPS start
            maximumAge: 0             // Don't use cached data
        }
    );
}

// Initialize map centered on Marinduque
var map = L.map('map-picker').setView([13.4432, 121.8327], 11); 

L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '© OpenStreetMap'
}).addTo(map);

var marker = L.marker([13.4432, 121.8327], {draggable: true}).addTo(map);

// Update inputs when marker is dragged
marker.on('dragend', function(e) {
    var coords = marker.getLatLng();
    document.getElementById('lat').value = coords.lat.toFixed(8);
    document.getElementById('lng').value = coords.lng.toFixed(8);
});

// Update inputs and marker when map is clicked
map.on('click', function(e) {
    marker.setLatLng(e.latlng);
    document.getElementById('lat').value = e.latlng.lat.toFixed(8);
    document.getElementById('lng').value = e.latlng.lng.toFixed(8);
});
</script>
</body>
</html>