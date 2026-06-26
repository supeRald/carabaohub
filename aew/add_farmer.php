<?php
session_start();
require_once '../config/db_connect.php';

// Access Control: Admin at AEW lang ang pwede
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['Admin', 'AEW'])) {
    header("Location: ../auth/login.php");
    exit;
}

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
    <title>Register Farmer | CarabaoHub</title>
	<link rel="icon" type="image/png" href="../images/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root { --pao-green: #1a531b; --sidebar-width: 260px; }
        body { background-color: #f8faf9; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        
        /* Layout Adjustment */
        .main-wrapper { padding: 2rem; max-width: 1000px; margin: auto; }
        .form-card { border: none; border-radius: 24px; box-shadow: 0 15px 35px rgba(0,0,0,0.05); background: #fff; }
        
        .section-title { font-size: 1.1rem; color: var(--pao-green); font-weight: 700; border-left: 4px solid var(--pao-green); padding-left: 15px; margin-bottom: 25px; }
        
        .form-control-lg, .form-select-lg { font-size: 1rem; border-radius: 12px; background-color: #f1f3f5; border: 2px solid transparent; transition: all 0.3s; }
        .form-control-lg:focus { border-color: var(--pao-green); background-color: #fff; box-shadow: none; }
        
        .btn-gps { background: #e8f5e9; color: #2e7d32; border: 2px dashed #2e7d32; transition: all 0.2s; }
        .btn-gps:hover { background: #2e7d32; color: white; }
        
        .sticky-header { position: sticky; top: 0; background: rgba(248, 250, 249, 0.9); backdrop-filter: blur(10px); z-index: 100; padding: 10px 0; }
        .rsbsa-input { font-family: 'Monaco', monospace; letter-spacing: 1px; font-weight: bold; color: var(--pao-green); }
    </style>
</head>
<body>

<div class="main-wrapper">
    <div class="sticky-header mb-4">
        <div class="d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center">
                <a href="farmers_directory.php" class="btn btn-white shadow-sm rounded-circle me-3"><i class="fa-solid fa-chevron-left"></i></a>
                <div>
                    <h3 class="fw-bold mb-0">Register Stakeholder</h3>
                    <p class="text-muted mb-0 small">Encapsulating local agricultural data for Marinduque.</p>
                </div>
            </div>
            <i class="fa-solid fa-seedling text-success fa-2x opacity-25"></i>
        </div>
    </div>

    <div class="card form-card p-4 p-lg-5">
        <form action="insert_farmer_process.php" method="POST">
            
            <div class="section-title text-uppercase">System Identification</div>
            <div class="row g-4 mb-5">
                <div class="col-md-6">
                    <label class="form-label fw-bold text-success small">RSBSA Number</label>
                    <input type="text" name="rsbsa_number" class="form-control form-control-lg rsbsa-input" placeholder="00-00-00-000-000000">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-bold text-success small">Farmer Association / Cluster</label>
                    <input type="text" name="association_cluster" class="form-control form-control-lg" placeholder="e.g. Boac Carabao Raisers Assoc.">
                </div>
            </div>

            <div class="section-title text-uppercase">Personal Profile</div>
            <div class="row g-4 mb-5">
                <div class="col-md-8">
                    <label class="form-label fw-bold">Full Name <span class="text-danger">*</span></label>
                    <input type="text" name="full_name" class="form-control form-control-lg" placeholder="Juan B. Dela Cruz" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-bold">Gender</label>
                    <select name="gender" class="form-select form-select-lg">
                        <option value="">Select</option>
                        <option value="Male">Male</option>
                        <option value="Female">Female</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-bold">Birthday</label>
                    <input type="date" name="birthday" class="form-control form-control-lg">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-bold">Contact Number</label>
                    <input type="text" name="contact_no" class="form-control form-control-lg" placeholder="09123456789">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-bold">Main Category <span class="text-danger">*</span></label>
                    <select name="category" class="form-select form-select-lg" required>
                        <option value="">-- Choose Category --</option>
                        <option value="Farmer">Farmer (Crops)</option>
                        <option value="Fisherfolk">Fisherfolk (Fisheries)</option>
                        <option value="Livestock">Livestock (Animals)</option>
                    </select>
                </div>
                <div class="col-md-12">
                    <label class="form-label fw-bold">Primary Commodity <span class="text-danger">*</span></label>
                    <input type="text" name="commodity" class="form-control form-control-lg" placeholder="e.g. Copra, Palay, Swine" required>
                </div>
            </div>

            <div class="section-title text-uppercase">Farm Location & Geo-Tagging</div>
            <div class="row g-4">
                <div class="col-md-6">
                    <label class="form-label fw-bold">Municipality</label>
                    <?php if ($current_role === 'Admin'): ?>
                        <select name="municipality" class="form-select form-select-lg" required>
                            <option value="">Select Municipality</option>
                            <?php foreach($municipalities as $mun): ?>
                                <option value="<?php echo $mun; ?>"><?php echo $mun; ?></option>
                            <?php endforeach; ?>
                        </select>
                    <?php else: ?>
                        <input type="text" class="form-control form-control-lg bg-light fw-bold text-success border-success" value="<?php echo htmlspecialchars($user_assigned_mun); ?>" readonly>
                        <input type="hidden" name="municipality" value="<?php echo htmlspecialchars($user_assigned_mun); ?>">
                    <?php endif; ?>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-bold">Barangay <span class="text-danger">*</span></label>
                    <input type="text" name="barangay" class="form-control form-control-lg" placeholder="e.g. Brgy. Malusak" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-bold">Area Size (Ha)</label>
                    <input type="number" step="0.01" name="area_size" class="form-control form-control-lg" placeholder="0.00">
                </div>

                <div class="col-md-12 mt-4">
                    <div class="p-3 rounded-4 border-dashed border-2 bg-light">
                        <label class="form-label fw-bold text-success mb-3"><i class="fa-solid fa-location-dot me-2"></i>GPS Mapping (Optional but Recommended)</label>
                        <div class="row g-2">
                            <div class="col-md-4">
                                <input type="text" name="latitude" id="lat" class="form-control border-0 shadow-sm" placeholder="13.xxxx">
                            </div>
                            <div class="col-md-4">
                                <input type="text" name="longitude" id="lng" class="form-control border-0 shadow-sm" placeholder="121.xxxx">
                            </div>
                            <div class="col-md-4">
                                <button type="button" onclick="getLocation()" class="btn btn-gps w-100 fw-bold shadow-sm">
                                    <i class="fa-solid fa-crosshairs me-2"></i> Auto-Detect
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-5">
                <button type="submit" class="btn btn-success btn-lg w-100 rounded-pill shadow-lg py-3 fw-bold">
                    <i class="fa-solid fa-save me-2"></i> Finalize Registration
                </button>
            </div>

        </form>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
// Geolocation logic
function getLocation() {
    const btn = document.querySelector('.btn-gps');
    if (navigator.geolocation) {
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span> Locating...';
        navigator.geolocation.getCurrentPosition(
            (pos) => {
                document.getElementById('lat').value = pos.coords.latitude.toFixed(8);
                document.getElementById('lng').value = pos.coords.longitude.toFixed(8);
                btn.innerHTML = '<i class="fa-solid fa-check me-2"></i> Success';
                btn.className = "btn btn-success w-100 fw-bold shadow-sm";
            },
            (err) => {
                Swal.fire('GPS Error', 'Please enable location permissions.', 'warning');
                btn.innerHTML = '<i class="fa-solid fa-crosshairs me-2"></i> Auto-Detect';
            }
        );
    }
}

// 2. AJAX Submission for SweetAlert
document.addEventListener('click', function (e) {
    
    // --- PARA SA UPDATE (SAVE CHANGES) ---
    if (e.target.closest('#btn-do-update')) {
        const btn = e.target.closest('#btn-do-update');
        const form = document.getElementById('editFarmerForm');
        const formData = new FormData(form);
        formData.append('ajax', 'true'); // Flag para sa PHP

        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Saving...';

        fetch('insert_farmer_process.php', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(res => res.json())
        .then(data => {
            if(data.status === 'success') {
                // ETO YUNG SWEET ALERT PAGKATAPOS MAG-EDIT
                Swal.fire({
                    icon: 'success',
                    title: 'Updated!',
                    text: data.message,
                    timer: 2000,
                    showConfirmButton: false
                }).then(() => {
                    location.reload(); 
                });
            } else {
                Swal.fire('Error', data.message, 'error');
                btn.disabled = false;
                btn.innerHTML = 'Save Changes';
            }
        })
        .catch(err => {
            console.error(err);
            Swal.fire('System Error', 'Check your connection or PHP file.', 'error');
            btn.disabled = false;
        });
    }

    // --- PARA SA DELETE ---
    if (e.target.closest('#btn-do-delete')) {
        const id = e.target.closest('#btn-do-delete').dataset.id;
        
        Swal.fire({
            title: 'Sigurado ka ba?',
            text: "Hindi na ito maibabalik!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Oo, i-delete!',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                fetch(`insert_farmer_process.php?action=delete&id=${id}`)
                .then(res => res.json())
                .then(data => {
                    if(data.status === 'success') {
                        Swal.fire('Deleted!', data.message, 'success').then(() => location.reload());
                    }
                });
            }
        });
    }
});
</script>

</body>
</html>