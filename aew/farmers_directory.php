<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/db_connect.php';
checkRole(['Admin', 'AEW']); 

$current_role = $_SESSION['role'];
$user_assigned_mun = $_SESSION['municipality'] ?? null;

// --- SETTINGS ---
$limit = 15; 
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;
$search = $_GET['search'] ?? '';
$filter_mun = $_GET['municipality'] ?? '';

// --- FILTER LOGIC ---
$where_clauses = [];
$params = [];

if ($current_role !== 'Admin') {
    $where_clauses[] = "municipality = ?";
    $params[] = $user_assigned_mun;
} elseif (!empty($filter_mun)) {
    $where_clauses[] = "municipality = ?";
    $params[] = $filter_mun;
}

if (!empty($search)) {
    $where_clauses[] = "(full_name LIKE ? OR commodity LIKE ? OR municipality LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$where_sql = !empty($where_clauses) ? " WHERE " . implode(" AND ", $where_clauses) : "";

// --- QUERY EXECUTION ---
$sql = "SELECT * FROM farmers $where_sql ORDER BY full_name ASC LIMIT $limit OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$farmers = $stmt->fetchAll();

$count_stmt = $pdo->prepare("SELECT COUNT(*) FROM farmers $where_sql");
$count_stmt->execute($params);
$total_records = $count_stmt->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Farmers Directory | CarabaoHub</title>
    <link rel="icon" type="image/png" href="../images/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <style>
        :root { --pao-green: #2e7d32; --sidebar-width: 280px; }
        body { background-color: #f1f5f9; font-family: 'Inter', sans-serif; }
        .main-content { margin-left: var(--sidebar-width); padding: 2.5rem; }
        .farmer-card { border: none; border-radius: 1.25rem; background: white; }
        .badge-mun { background: rgba(46, 125, 50, 0.1); color: var(--pao-green); font-weight: 600; }
        #map { height: 450px; width: 100%; border-radius: 0 0 15px 15px; }
        .btn-map { color: #d32f2f; background: #ffebee; border: none; }
        .btn-map:hover { background: #ffcdd2; color: #b71c1c; }
        .avatar-init { width: 40px; height: 40px; background: #2e7d32; color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold; }
    </style>
</head>
<body>

<?php include __DIR__ . '/aew_sidebar.php'; ?>

<div class="main-content">
    <div class="row align-items-center mb-4">
        <div class="col-md-6">
            <div class="d-flex align-items-center mb-2">
                <div class="bg-success text-white p-2 rounded-3 me-3 shadow-sm">
                    <i class="fa-solid fa-tractor fa-xl"></i>
                </div>
                <div>
                    <h2 class="fw-bold text-dark mb-0">Farmers Directory</h2>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb mb-0">
                            <li class="breadcrumb-item text-success fw-semibold"><?php echo ($current_role === 'Admin') ? 'Provincial Office' : $user_assigned_mun; ?></li>
                            <li class="breadcrumb-item active">Stakeholder List</li>
                        </ol>
                    </nav>
                </div>
            </div>
        </div>
        <div class="col-md-6 text-md-end">
            <a href="add_farmer.php" class="btn btn-success rounded-pill px-4 shadow-sm fw-bold py-2">
                <i class="fa-solid fa-user-plus me-2"></i> Register New Farmer
            </a>
        </div>
    </div>

    <div class="card farmer-card shadow-sm p-3 mb-4 border-0">
        <form action="" method="GET" class="row g-2">
            <div class="col-md-5">
                <div class="input-group">
                    <span class="input-group-text bg-light border-0"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                    <input type="text" name="search" class="form-control border-0 bg-light" placeholder="Search RSBSA, Name, or Association..." value="<?php echo htmlspecialchars($search); ?>">
                </div>
            </div>
            <?php if ($current_role === 'Admin'): ?>
            <div class="col-md-3">
                <select name="municipality" class="form-select border-0 bg-light" onchange="this.form.submit()">
                    <option value="">All Municipalities</option>
                    <?php 
                    $muns = ['Boac', 'Buenavista', 'Gasan', 'Mogpog', 'Santa Cruz', 'Torrijos'];
                    foreach($muns as $m) {
                        $selected = ($filter_mun == $m) ? 'selected' : '';
                        echo "<option value='$m' $selected>$m</option>";
                    }
                    ?>
                </select>
            </div>
            <?php endif; ?>
            <div class="col-md-2">
                <button type="submit" class="btn btn-dark w-100 fw-bold rounded-3">Search</button>
            </div>
            <div class="col-md-2">
                <a href="farmers_directory.php" class="btn btn-outline-secondary w-100 rounded-3">Reset</a>
            </div>
        </form>
    </div>

    <div class="card farmer-card shadow-sm overflow-hidden border-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="bg-light">
                    <tr>
                        <th class="ps-4 py-3">Stakeholder Profile</th>
                        <th>RSBSA / Category</th>
                        <th>Association & Location</th>
                        <th>Contact</th>
                        <th class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(empty($farmers)): ?>
                        <tr><td colspan="5" class="text-center py-5 text-muted">No records found matching your criteria.</td></tr>
                    <?php endif; ?>
                    <?php foreach($farmers as $row): ?>
                    <tr>
                        <td class="ps-4">
                            <div class="d-flex align-items-center">
                                <div class="avatar-init me-3 shadow-sm">
                                    <?php echo strtoupper(substr($row['full_name'], 0, 1)); ?>
                                </div>
                                <div>
                                    <span class="fw-bold d-block text-dark"><?php echo htmlspecialchars($row['full_name']); ?></span>
                                    <span class="text-muted small"><?php echo $row['gender'] ?? '---'; ?> | <?php echo $row['birthday'] ? date('M d, Y', strtotime($row['birthday'])) : 'No B-day'; ?></span>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="rsbsa-tag mb-1 d-inline-block"><?php echo $row['rsbsa_number'] ?: 'NO RSBSA'; ?></div><br>
                            <span class="badge bg-success-subtle text-success border-0 small"><?php echo $row['category']; ?></span>
                        </td>
                        <td>
                            <div class="fw-semibold text-dark small mb-1">
                                <i class="fa-solid fa-users-rectangle me-1 text-muted"></i> 
                                <?php echo htmlspecialchars($row['association_cluster'] ?: 'Individual'); ?>
                            </div>
                            <span class="badge badge-mun px-2 rounded-pill"><?php echo $row['municipality']; ?></span>
                            <span class="small text-muted ms-1"><?php echo $row['barangay']; ?></span>
                        </td>
                        <td class="small fw-medium">
                            <i class="fa-solid fa-mobile-screen me-1 text-success"></i> 
                            <?php echo $row['contact_no'] ?: '<span class="text-muted">N/A</span>'; ?>
                        </td>
                        <td class="text-center">
                            <div class="btn-group shadow-sm rounded-3">
                                <button type="button" class="btn btn-sm btn-white border-end" onclick="openFarmerModal(<?php echo $row['id']; ?>)" title="View Full Profile">
                                    <i class="fa-solid fa-id-card text-primary"></i>
                                </button>
                                <?php if(!empty($row['latitude'])): ?>
                                <button type="button" class="btn btn-sm btn-white" 
                                        onclick="showMap(<?php echo $row['latitude']; ?>, <?php echo $row['longitude']; ?>, '<?php echo addslashes($row['full_name']); ?>')" title="View on Map">
                                    <i class="fa-solid fa-location-dot text-danger"></i>
                                </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <div class="card-footer bg-white border-top-0 py-3">
            <div class="d-flex justify-content-between align-items-center">
                <p class="text-muted small mb-0">Showing <strong><?php echo count($farmers); ?></strong> stakeholders</p>
                <nav>
                    <ul class="pagination pagination-sm mb-0">
                        <?php for($i=1; $i <= ceil($total_records/$limit); $i++): ?>
                            <li class="page-item <?php echo ($page == $i) ? 'active' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&municipality=<?php echo urlencode($filter_mun); ?>"><?php echo $i; ?></a>
                            </li>
                        <?php endfor; ?>
                    </ul>
                </nav>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="mapModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-map-pin me-2"></i> Field Location</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0">
                <div id="map"></div>
            </div>
            <div class="modal-footer bg-light py-2">
                <span id="farmerNameLabel" class="fw-bold text-dark"></span>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="profileModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-body" id="profileContent">
                </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
    let map;
    let marker;

    // --- 0. NEW: SUCCESS ALERT FOR "ADD FARMER" ---
    // Binabasa nito yung ?msg=success na galing sa add_farmer.php redirect
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('msg') === 'success') {
        Swal.fire({
            icon: 'success',
            title: 'Record Saved!',
            text: 'Stakeholder has been registered successfully.',
            confirmButtonColor: '#1a531b',
            timer: 3000
        });
        // Linisin ang URL para hindi mag-pop up uli pag nag-refresh ang user
        window.history.replaceState({}, document.title, window.location.pathname);
    } else if (urlParams.get('msg') === 'error') {
        Swal.fire('Error', 'Something went wrong during registration.', 'error');
    }

    // --- 1. VIEW MAP FUNCTION (Para sa listahan) ---
    function showMap(lat, lng, name) {
        document.getElementById('farmerNameLabel').innerText = "Stakeholder: " + name;
        const modalElement = document.getElementById('mapModal');
        const modal = bootstrap.Modal.getOrCreateInstance(modalElement);
        modal.show();

        modalElement.addEventListener('shown.bs.modal', function () {
            if (!map) {
                map = L.map('map').setView([lat, lng], 16);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png').addTo(map);
                marker = L.marker([lat, lng]).addTo(map);
            } else {
                map.setView([lat, lng], 16);
                marker.setLatLng([lat, lng]);
            }
            setTimeout(() => { map.invalidateSize(); }, 200);
        }, { once: true });
    }

    // --- 2. OPEN MODAL & FETCH DATA ---
    function openFarmerModal(id) {
        const content = document.getElementById('profileContent');
        const modalElement = document.getElementById('profileModal');
        const modal = bootstrap.Modal.getOrCreateInstance(modalElement);
        
        content.innerHTML = `
            <div class="text-center p-5">
                <div class="spinner-border text-success" role="status"></div>
                <p class="mt-2 text-muted fw-bold">Fetching record details...</p>
            </div>`;
        modal.show();

        fetch(`fetch_farmer_details.php?id=${id}`)
            .then(res => {
                if (!res.ok) throw new Error('Network response was not ok');
                return res.text();
            })
            .then(html => {
                content.innerHTML = html;
            })
            .catch(err => {
                console.error('Fetch error:', err);
                content.innerHTML = '<div class="alert alert-danger m-3">Error: Could not load data.</div>';
            });
    }

    // --- 3. EVENT DELEGATION ---
    document.addEventListener('click', function (e) {
        
        // --- A. AUTO-DETECT GPS (Sa Edit Modal) ---
        if (e.target.closest('#btn-modal-gps')) {
            const btn = e.target.closest('#btn-modal-gps');
            if (navigator.geolocation) {
                const originalHTML = btn.innerHTML;
                btn.disabled = true;
                btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
                
                navigator.geolocation.getCurrentPosition((pos) => {
                    document.getElementById('edit_lat').value = pos.coords.latitude.toFixed(8);
                    document.getElementById('edit_lng').value = pos.coords.longitude.toFixed(8);
                    btn.innerHTML = '<i class="fa-solid fa-check"></i> Found';
                    btn.classList.replace('btn-success', 'btn-primary');
                    btn.disabled = false;
                    setTimeout(() => {
                        btn.innerHTML = originalHTML;
                        btn.classList.replace('btn-primary', 'btn-success');
                    }, 3000);
                }, (err) => {
                    Swal.fire('GPS Error', err.message, 'error');
                    btn.innerHTML = '<i class="fa-solid fa-triangle-exclamation"></i>';
                    btn.disabled = false;
                }, { enableHighAccuracy: true });
            }
        }

        // --- B. SAVE / UPDATE DATA (AJAX with SweetAlert) ---
        if (e.target.closest('#btn-do-update')) {
            const btn = e.target.closest('#btn-do-update');
            const form = document.getElementById('editFarmerForm');
            
            if(!form.checkValidity()) {
                form.reportValidity();
                return;
            }

            const formData = new FormData(form);
            formData.append('ajax', 'true'); // Flag para sa PHP

            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Saving...';

            fetch('insert_farmer_process.php', {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(res => res.text()) 
            .then(text => {
                try {
                    const data = JSON.parse(text);
                    if(data.status === 'success') {
                        Swal.fire({
                            icon: 'success',
                            title: 'Updated!',
                            text: data.message,
                            timer: 1500,
                            showConfirmButton: false
                        }).then(() => location.reload());
                    } else {
                        throw new Error(data.message || 'Update failed');
                    }
                } catch (err) {
                    console.error('Server Response:', text); 
                    Swal.fire('Update Failed', 'May mali sa response ng server. Check console.', 'error');
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fa-solid fa-floppy-disk me-2"></i> Save Changes';
                }
            })
            .catch(err => {
                console.error('Fetch error:', err);
                Swal.fire('Error', 'Connection lost or server error.', 'error');
                btn.disabled = false;
            });
        }

        // --- C. DELETE RECORD (AJAX with SweetAlert) ---
        if (e.target.closest('#btn-do-delete')) {
            const btn = e.target.closest('#btn-do-delete');
            const id = btn.dataset.id;
            
            Swal.fire({
                title: 'Are you sure?',
                text: "You won't be able to revert this record!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                confirmButtonColor: '#1a531b',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    btn.disabled = true;
                    fetch(`insert_farmer_process.php?action=delete&id=${id}`, {
                         headers: { 'X-Requested-With': 'XMLHttpRequest' }
                    })
                    .then(res => res.json())
                    .then(data => {
                        if(data.status === 'success') {
                            Swal.fire('Deleted!', data.message, 'success').then(() => location.reload());
                        } else {
                            Swal.fire('Error', data.message, 'error');
                            btn.disabled = false;
                        }
                    })
                    .catch(() => {
                        Swal.fire('Error', 'Could not reach server.', 'error');
                        btn.disabled = false;
                    });
                }
            });
        }
    });
</script>
</body>
</html>