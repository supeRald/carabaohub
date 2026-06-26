<?php
require_once __DIR__ . '/../config/db_connect.php';
session_start();

$id = $_GET['id'] ?? 0;
$stmt = $pdo->prepare("SELECT * FROM farmers WHERE id = ?");
$stmt->execute([$id]);
$f = $stmt->fetch();

if (!$f) { exit("<div class='alert alert-warning'>Farmer not found.</div>"); }

$municipalities = ['Boac', 'Buenavista', 'Gasan', 'Mogpog', 'Santa Cruz', 'Torrijos'];
$current_role = $_SESSION['role'] ?? 'AEW';
?>

<div class="text-center mb-4">
    <div class="bg-success text-white rounded-circle mx-auto mb-2 d-flex align-items-center justify-content-center shadow-sm" style="width: 60px; height: 60px; font-size: 1.4rem; font-weight: bold;">
        <?php echo strtoupper(substr($f['full_name'] ?? 'U', 0, 1)); ?>
    </div>
    <h5 class="fw-bold mb-0 text-dark"><?php echo htmlspecialchars($f['full_name']); ?></h5>
    <span class="badge bg-light text-success border px-3 rounded-pill">ID: #<?php echo $f['id']; ?></span>
</div>

<form id="editFarmerForm">
    <input type="hidden" name="id" value="<?php echo $f['id']; ?>">
    
    <div class="px-2">
        <h6 class="text-success fw-bold small mb-3"><i class="fa-solid fa-address-card me-2"></i> REGISTRATION & DEMOGRAPHICS</h6>
        <div class="row g-3 mb-4">
            <div class="col-md-12">
                <label class="small text-muted fw-bold">RSBSA Number</label>
                <input type="text" name="rsbsa_number" class="form-control bg-light border-0 fw-bold text-primary" placeholder="XX-XXXXXXX-XXX" value="<?php echo htmlspecialchars($f['rsbsa_number'] ?? ''); ?>">
            </div>
            <div class="col-md-6">
                <label class="small text-muted fw-bold">Gender</label>
                <select name="gender" class="form-select bg-light border-0">
                    <option value="" disabled <?php echo empty($f['gender']) ? 'selected' : ''; ?>>Select Gender</option>
                    <?php 
                    $genders = ['Male', 'Female', 'Other'];
                    foreach($genders as $g) {
                        $sel = ($f['gender'] == $g) ? 'selected' : '';
                        echo "<option value='$g' $sel>$g</option>";
                    }
                    ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="small text-muted fw-bold">Birthday</label>
                <input type="date" name="birthday" class="form-control bg-light border-0" value="<?php echo $f['birthday']; ?>">
            </div>
        </div>

        <hr class="opacity-25">

        <h6 class="text-success fw-bold small mb-3"><i class="fa-solid fa-id-card-clip me-2"></i> PERSONAL & CATEGORY</h6>
        <div class="row g-3 mb-4">
            <div class="col-md-8">
                <label class="small text-muted fw-bold">Full Name</label>
                <input type="text" name="full_name" class="form-control bg-light border-0" value="<?php echo htmlspecialchars($f['full_name']); ?>" required>
            </div>
            <div class="col-md-4">
                <label class="small text-muted fw-bold">Contact No.</label>
                <input type="text" name="contact_no" class="form-control bg-light border-0" value="<?php echo htmlspecialchars($f['contact_no']); ?>">
            </div>
            <div class="col-md-6">
                <label class="small text-muted fw-bold">Main Category</label>
                <select name="category" class="form-select bg-light border-0" required>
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
                <label class="small text-muted fw-bold">Primary Commodity</label>
                <input type="text" name="commodity" class="form-control bg-light border-0" value="<?php echo htmlspecialchars($f['commodity']); ?>" required>
            </div>
        </div>

        <hr class="opacity-25">

        <h6 class="text-success fw-bold small mb-3"><i class="fa-solid fa-map-location-dot me-2"></i> LOCATION & ASSOCIATION</h6>
        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <label class="small text-muted fw-bold">Municipality</label>
                <?php if ($current_role === 'Admin'): ?>
                    <select name="municipality" class="form-select bg-light border-0" required>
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
                <label class="small text-muted fw-bold">Barangay</label>
                <input type="text" name="barangay" class="form-control bg-light border-0" value="<?php echo htmlspecialchars($f['barangay']); ?>" required>
            </div>
            <div class="col-md-12">
                <label class="small text-muted fw-bold">Association / Cluster</label>
                <input type="text" name="association_cluster" class="form-control bg-light border-0" placeholder="Name of Cooperative or Group" value="<?php echo htmlspecialchars($f['association_cluster'] ?? ''); ?>">
            </div>
            <div class="col-md-4">
                <label class="small text-muted fw-bold">Area Size (ha)</label>
                <input type="number" step="0.01" name="area_size" class="form-control bg-light border-0" value="<?php echo $f['area_size']; ?>">
            </div>
            
            <div class="col-md-12">
                <div class="p-3 bg-light rounded-3 border border-dashed">
                    <label class="small text-success fw-bold d-block mb-2"><i class="fa-solid fa-location-crosshairs me-1"></i> Precise Coordinates</label>
                    <div class="row g-2">
                        <div class="col-4">
                            <input type="text" name="latitude" id="edit_lat" class="form-control form-control-sm border-0 shadow-sm" placeholder="Lat" value="<?php echo $f['latitude']; ?>">
                        </div>
                        <div class="col-4">
                            <input type="text" name="longitude" id="edit_lng" class="form-control form-control-sm border-0 shadow-sm" placeholder="Lng" value="<?php echo $f['longitude']; ?>">
                        </div>
                        <div class="col-4">
                            <button type="button" id="btn-modal-gps" class="btn btn-success btn-sm w-100 shadow-sm">
                                <i class="fa-solid fa-location-crosshairs me-1"></i> Auto-Detect
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="mt-4 pt-3 border-top">
        <div class="d-grid gap-2">
            <button type="button" id="btn-do-update" class="btn btn-success rounded-pill fw-bold shadow-sm py-2">
                <i class="fa-solid fa-cloud-arrow-up me-2"></i> Update Farmer Record
            </button>
            <div class="d-flex gap-2">
                <button type="button" id="btn-do-delete" data-id="<?php echo $f['id']; ?>" class="btn btn-outline-danger w-100 rounded-pill">
                    <i class="fa-solid fa-trash-can me-2"></i> Delete
                </button>
                <button type="button" class="btn btn-light border w-100 rounded-pill" data-bs-dismiss="modal">Cancel</button>
            </div>
        </div>
    </div>
</form>

<script>
// Specialized GPS function for the Modal fields
function getModalLocation() {
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition((pos) => {
            document.getElementById('edit_lat').value = pos.coords.latitude.toFixed(8);
            document.getElementById('edit_lng').value = pos.coords.longitude.toFixed(8);
        });
    }
}
</script>