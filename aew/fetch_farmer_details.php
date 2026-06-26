<?php
require_once __DIR__ . '/../config/db_connect.php';
session_start();

// Kunin ang ID mula sa AJAX request
$id = $_GET['id'] ?? 0;
$stmt = $pdo->prepare("SELECT * FROM farmers WHERE id = ?");
$stmt->execute([$id]);
$f = $stmt->fetch();

if (!$f) { 
    exit("<div class='alert alert-warning m-3'>Stakeholder record not found.</div>"); 
}

$municipalities = ['Boac', 'Buenavista', 'Gasan', 'Mogpog', 'Santa Cruz', 'Torrijos'];
$current_role = $_SESSION['role'] ?? 'AEW';
?>

<div class="text-center mb-4 pt-3">
    <div class="bg-success text-white rounded-circle mx-auto mb-2 d-flex align-items-center justify-content-center shadow-sm" style="width: 70px; height: 70px; font-size: 1.8rem; font-weight: bold; border: 4px solid #fff;">
        <?php echo strtoupper(substr($f['full_name'] ?? 'U', 0, 1)); ?>
    </div>
    <h5 class="fw-bold mb-0 text-dark"><?php echo htmlspecialchars($f['full_name']); ?></h5>
    <span class="badge bg-success-subtle text-success border border-success-subtle px-3 rounded-pill mt-1">
        Stakeholder ID: #<?php echo $f['id']; ?>
    </span>
</div>

<form id="editFarmerForm">
    <input type="hidden" name="id" value="<?php echo $f['id']; ?>">
    <input type="hidden" name="action" value="update">

    <div class="px-2">
        <h6 class="text-success fw-bold small mb-3 text-uppercase" style="letter-spacing: 1px;">
            <i class="fa-solid fa- fingerprint me-2"></i> System Identification
        </h6>
        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <label class="small text-muted fw-bold mb-1">RSBSA Number</label>
                <input type="text" name="rsbsa_number" class="form-control bg-light border-0 shadow-sm fw-bold text-success" style="font-family: monospace;" value="<?php echo htmlspecialchars($f['rsbsa_number'] ?? ''); ?>" placeholder="00-00-00-000-000000">
            </div>
            <div class="col-md-6">
                <label class="small text-muted fw-bold mb-1">Association / Cluster</label>
                <input type="text" name="association_cluster" class="form-control bg-light border-0 shadow-sm" value="<?php echo htmlspecialchars($f['association_cluster'] ?? ''); ?>" placeholder="e.g. Boac Fisherfolk Assoc.">
            </div>
        </div>

        <hr class="opacity-25 my-4">

        <h6 class="text-success fw-bold small mb-3 text-uppercase" style="letter-spacing: 1px;">
            <i class="fa-solid fa-id-card-clip me-2"></i> Profile Information
        </h6>
        <div class="row g-3 mb-4">
            <div class="col-md-12">
                <label class="small text-muted fw-bold mb-1">Full Name</label>
                <input type="text" name="full_name" class="form-control bg-light border-0 shadow-sm" value="<?php echo htmlspecialchars($f['full_name']); ?>" required>
            </div>
            <div class="col-md-6">
                <label class="small text-muted fw-bold mb-1">Gender</label>
                <select name="gender" class="form-select bg-light border-0 shadow-sm">
                    <option value="" <?php echo empty($f['gender']) ? 'selected' : ''; ?>>Select</option>
                    <option value="Male" <?php echo ($f['gender'] == 'Male') ? 'selected' : ''; ?>>Male</option>
                    <option value="Female" <?php echo ($f['gender'] == 'Female') ? 'selected' : ''; ?>>Female</option>
                </select>
            </div>
            <div class="col-md-6">
                <label class="small text-muted fw-bold mb-1">Birthday</label>
                <input type="date" name="birthday" class="form-control bg-light border-0 shadow-sm" value="<?php echo $f['birthday']; ?>">
            </div>
            <div class="col-md-6">
                <label class="small text-muted fw-bold mb-1">Category</label>
                <select name="category" class="form-select bg-light border-0 shadow-sm" required>
                    <?php 
                    $cats = ['Farmer', 'Fisherfolk', 'Livestock'];
                    foreach($cats as $cat) {
                        $sel = ($f['category'] == $cat) ? 'selected' : '';
                        echo "<option value='$cat' $sel>$cat</option>";
                    }
                    ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="small text-muted fw-bold mb-1">Commodity</label>
                <input type="text" name="commodity" class="form-control bg-light border-0 shadow-sm" value="<?php echo htmlspecialchars($f['commodity']); ?>" required>
            </div>
        </div>

        <hr class="opacity-25 my-4">

        <h6 class="text-success fw-bold small mb-3 text-uppercase" style="letter-spacing: 1px;">
            <i class="fa-solid fa-map-location-dot me-2"></i> Location & Area
        </h6>
        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <label class="small text-muted fw-bold mb-1">Municipality</label>
                <?php if ($current_role === 'Admin'): ?>
                    <select name="municipality" class="form-select bg-light border-0 shadow-sm" required>
                        <?php foreach($municipalities as $mun): ?>
                            <option value="<?php echo $mun; ?>" <?php echo ($f['municipality'] == $mun) ? 'selected' : ''; ?>><?php echo $mun; ?></option>
                        <?php endforeach; ?>
                    </select>
                <?php else: ?>
                    <input type="text" class="form-control bg-secondary-subtle border-0" value="<?php echo $f['municipality']; ?>" readonly>
                    <input type="hidden" name="municipality" value="<?php echo $f['municipality']; ?>">
                <?php endif; ?>
            </div>
            <div class="col-md-6">
                <label class="small text-muted fw-bold mb-1">Barangay</label>
                <input type="text" name="barangay" class="form-control bg-light border-0 shadow-sm" value="<?php echo htmlspecialchars($f['barangay']); ?>" required>
            </div>
            <div class="col-md-6">
                <label class="small text-muted fw-bold mb-1">Area Size (ha)</label>
                <div class="input-group shadow-sm">
                    <input type="number" step="0.01" name="area_size" class="form-control bg-light border-0" value="<?php echo $f['area_size']; ?>">
                    <span class="input-group-text bg-light border-0 small text-muted">HA</span>
                </div>
            </div>
            <div class="col-md-6">
                <label class="small text-muted fw-bold mb-1">Contact No.</label>
                <input type="text" name="contact_no" class="form-control bg-light border-0 shadow-sm" value="<?php echo htmlspecialchars($f['contact_no']); ?>">
            </div>
            
            <div class="col-md-12 mt-3">
                <div class="p-3 rounded-4 border border-dashed bg-success-subtle bg-opacity-10">
                    <label class="small text-success fw-bold d-block mb-2">
                        <i class="fa-solid fa-location-crosshairs me-1"></i> GIS Mapping Coordinates
                    </label>
                    <div class="row g-2">
                        <div class="col-4">
                            <input type="text" name="latitude" id="edit_lat" class="form-control form-control-sm border-0 shadow-sm text-center" placeholder="Latitude" value="<?php echo $f['latitude']; ?>">
                        </div>
                        <div class="col-4">
                            <input type="text" name="longitude" id="edit_lng" class="form-control form-control-sm border-0 shadow-sm text-center" placeholder="Longitude" value="<?php echo $f['longitude']; ?>">
                        </div>
                        <div class="col-4">
                            <button type="button" onclick="getModalLocation()" class="btn btn-success btn-sm w-100 shadow-sm fw-bold">
                                <i class="fa-solid fa-compass me-1"></i> Detect
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="mt-4 pt-4 border-top">
        <div class="d-grid gap-2">
            <button type="button" id="btn-do-update" class="btn btn-success rounded-pill fw-bold shadow-sm py-2">
                <i class="fa-solid fa-floppy-disk me-2"></i> Save Changes
            </button>
            <div class="d-flex gap-2">
                <button type="button" id="btn-do-delete" data-id="<?php echo $f['id']; ?>" class="btn btn-outline-danger w-100 rounded-pill py-2 fw-bold">
                    <i class="fa-solid fa-trash-can me-2"></i> Delete Record
                </button>
                <button type="button" class="btn btn-light border w-100 rounded-pill py-2" data-bs-dismiss="modal">Cancel</button>
            </div>
        </div>
    </div>
</form>

<script>
// Separate function for modal location detection to avoid ID conflicts
function getModalLocation() {
    const btn = event.currentTarget;
    if (navigator.geolocation) {
        btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
        navigator.geolocation.getCurrentPosition((pos) => {
            document.getElementById('edit_lat').value = pos.coords.latitude.toFixed(8);
            document.getElementById('edit_lng').value = pos.coords.longitude.toFixed(8);
            btn.innerHTML = '<i class="fa-solid fa-check"></i>';
            btn.classList.replace('btn-success', 'btn-primary');
        }, (err) => {
            alert("Please enable GPS permissions.");
            btn.innerHTML = '<i class="fa-solid fa-compass"></i> Detect';
        });
    }
}
</script>