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

// --- MOTHER OF ALL LOGIC ---
$where_clauses = [];
$params = [];

if ($current_role !== 'Admin') {
    $where_clauses[] = "municipality = ?";
    $params[] = $user_assigned_mun;
} elseif (!empty($filter_mun)) {
    $where_clauses[] = "municipality = ?";
    $params[] = $filter_mun;
}

// --- MOTHER OF ALL LOGIC ---
if (!empty($search)) {
    // Added rsbsa_number and association_cluster to search
    $where_clauses[] = "(full_name LIKE ? OR commodity LIKE ? OR municipality LIKE ? OR rsbsa_number LIKE ? OR association_cluster LIKE ?)";
    $search_val = "%$search%";
    $params[] = $search_val;
    $params[] = $search_val;
    $params[] = $search_val;
    $params[] = $search_val;
    $params[] = $search_val;
}

$where_sql = !empty($where_clauses) ? " WHERE " . implode(" AND ", $where_clauses) : "";

// --- REKTA QUERY ---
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
        body { background-color: #f8f9fa; font-family: 'Inter', sans-serif; }
        .main-content { margin-left: var(--sidebar-width); padding: 2rem; }
        .farmer-card { border: none; border-radius: 15px; }
        .badge-mun { background: rgba(46, 125, 50, 0.1); color: var(--pao-green); font-weight: 600; }
        #map { height: 400px; width: 100%; border-radius: 10px; }
        .btn-map { color: #d32f2f; background: #ffebee; border: none; }
        .btn-map:hover { background: #ffcdd2; color: #b71c1c; }
		
		#profileModal .modal-content {
		border: none;
		border-radius: 20px;
		}
		#profileModal .form-control, #profileModal .form-select {
			font-size: 0.9rem;
			padding: 0.6rem 1rem;
			border-radius: 10px;
		}
		.border-dashed {
			border: 1px dashed #2e7d32 !important;
		}
    </style>
</head>
<body>

<?php include __DIR__ . '/admin_sidebar.php'; ?>

<div class="main-content">
    <div class="row align-items-center mb-4">
        <div class="row align-items-end mb-4">
			<div class="col-md-7">
				<div class="d-flex align-items-center gap-3 mb-3">
					<div class="d-flex align-items-center justify-content-center rounded-3 shadow-sm" 
						 style="width: 55px; height: 55px; background: linear-gradient(135deg, #2e7d32 0%, #1b5e20 100%) !important;">
						<i class="fa-solid fa-tractor text-white fs-4"></i>
					</div>
					<div>
						<h2 class="fw-bold text-dark mb-0">Farmers Directory</h2>
						<div class="d-flex align-items-center gap-2 mt-1">
							<span class="badge bg-<?php echo ($current_role === 'Admin') ? 'primary' : 'info'; ?> bg-opacity-10 text-<?php echo ($current_role === 'Admin') ? 'primary' : 'info'; ?> border border-<?php echo ($current_role === 'Admin') ? 'primary' : 'info'; ?> border-opacity-25 rounded-pill px-3" style="font-size: 0.7rem;">
								<i class="fa-solid fa-map-location-dot me-1"></i> 
								<?php echo ($current_role === 'Admin') ? 'PROVINCE-WIDE' : 'TOWN: '.$user_assigned_mun; ?>
							</span>
							<p class="text-muted mb-0 small">Manage and track registered agricultural stakeholders</p>
						</div>
					</div>
				</div>
				
				<p class="text-muted small mb-0 ms-1">
					<i class="fa-solid fa-users-viewfinder me-1"></i> 
					Total Coverage: <strong class="text-dark"><?php echo number_format($total_records); ?></strong> Registered Producers
				</p>
			</div>

			<div class="col-md-5 text-md-end text-start mt-3 mt-md-0">
				<a href="add_farmer.php" class="btn btn-success rounded-pill px-4 shadow-sm fw-bold border-0" 
				   style="background: linear-gradient(135deg, #2e7d32 0%, #1b5e20 100%);">
					<i class="fa-solid fa-user-plus me-2"></i> Register New Farmer
				</a>
			</div>

			<div class="col-12 mt-4">
				<hr style="height: 3px; border: none; background: linear-gradient(90deg, #2e7d32 0%, rgba(46, 125, 50, 0.1) 100%); opacity: 0.3; margin: 0;">
			</div>
		</div>
        <div class="col-md-7">
            <form action="" method="GET" class="d-flex gap-2 justify-content-end">
                <input type="text" name="search" class="form-control rounded-pill px-4 border-0 shadow-sm" 
                       placeholder="Search name, commodity, or town..." value="<?php echo htmlspecialchars($search); ?>">
                
                <?php if ($current_role === 'Admin'): ?>
                <select name="municipality" class="form-select rounded-pill border-0 shadow-sm w-auto" onchange="this.form.submit()">
                    <option value="">All Towns</option>
                    <?php 
                    $muns = ['Boac', 'Buenavista', 'Gasan', 'Mogpog', 'Santa Cruz', 'Torrijos'];
                    foreach($muns as $m) {
                        $selected = ($filter_mun == $m) ? 'selected' : '';
                        echo "<option value='$m' $selected>$m</option>";
                    }
                    ?>
                </select>
                <?php endif; ?>
                <button type="submit" class="btn btn-success rounded-pill px-3 shadow-sm"><i class="fa-solid fa-magnifying-glass"></i></button>
            </form>
        </div>
    </div>

    <div class="card farmer-card shadow-sm p-4 border-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
					<tr>
						<th>Farmer Name & RSBSA</th>
						<th>Type & Commodity</th>
						<th>Demographics</th>
						<th>Location & Cluster</th>
						<th>Contact</th>
						<th class="text-center">Action</th>
					</tr>
				</thead>
				<tbody>
					<?php foreach($farmers as $row): ?>
					<tr>
						<td>
							<div class="d-flex align-items-center">
								<div class="bg-success text-white rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 40px; height: 40px; font-weight: bold;">
									<?php echo strtoupper(substr($row['full_name'], 0, 1)); ?>
								</div>
								<div>
									<span class="fw-bold d-block text-dark"><?php echo htmlspecialchars($row['full_name']); ?></span>
									<span class="badge bg-secondary-subtle text-secondary" style="font-size: 0.65rem;">
										RSBSA: <?php echo $row['rsbsa_number'] ?: 'NOT REGISTERED'; ?>
									</span>
								</div>
							</div>
						</td>
						<td>
							<span class="badge bg-light text-dark border mb-1"><?php echo $row['category']; ?></span><br>
							<span class="fw-semibold text-success small"><?php echo htmlspecialchars($row['commodity']); ?></span>
						</td>
						<td class="small">
							<span class="text-dark d-block"><i class="fa-solid fa-venus-mars me-1 text-muted"></i> <?php echo $row['gender'] ?: '---'; ?></span>
							<span class="text-muted">
								<i class="fa-solid fa-cake-candles me-1"></i> 
								<?php 
								if($row['birthday']) {
									$birthDate = new DateTime($row['birthday']);
									$today = new DateTime();
									echo $birthDate->diff($today)->y . " yrs old";
								} else {
									echo "---";
								}
								?>
							</span>
						</td>
						<td>
							<span class="badge badge-mun px-3 py-1 rounded-pill mb-1"><?php echo $row['municipality']; ?></span>
							<div class="small text-muted">Brgy. <?php echo $row['barangay']; ?></div>
							<?php if(!empty($row['association_cluster'])): ?>
								<div class="small fw-bold text-primary mt-1"><i class="fa-solid fa-users-rectangle me-1"></i> <?php echo htmlspecialchars($row['association_cluster']); ?></div>
							<?php endif; ?>
						</td>
						<td class="small">
							<i class="fa-solid fa-phone-flip me-1 text-muted"></i> 
							<?php echo $row['contact_no'] ?: '---'; ?>
						</td>
						<td class="text-center">
							<div class="btn-group shadow-sm">
								<button type="button" class="btn btn-sm btn-white border text-success" 
										onclick="openFarmerModal(<?php echo $row['id']; ?>)" title="Edit Details">
									<i class="fa-solid fa-pen-to-square"></i>
								</button>
								<?php if(!empty($row['latitude'])): ?>
									<button type="button" class="btn btn-sm btn-map border text-danger" 
											onclick="showMap(<?php echo $row['latitude']; ?>, <?php echo $row['longitude']; ?>, '<?php echo addslashes($row['full_name']); ?>')">
										<i class="fa-solid fa-location-dot"></i>
									</button>
								<?php endif; ?>
							</div>
						</td>
					</tr>
					<?php endforeach; ?>
				</tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="profileModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-0 pb-0">
                <button type="button" class="btn-close" data-bs-modal="hide" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body pt-0" id="profileContent">
                <div class="text-center py-4">
                    <div class="spinner-border text-success" role="status"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="mapModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-location-crosshairs me-2"></i> Farmer Location</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0">
                <div id="map" style="height: 450px; width: 100%;"></div>
            </div>
            <div class="modal-footer border-0 bg-light">
                <small class="text-muted fw-bold" id="farmerNameLabel"></small>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    // 1. GLOBAL VARIABLES FOR MAP
    let map;
    let marker;

    // 2. OPEN MODAL FUNCTION (Diretso na sa Edit/Profile)
    function openFarmerModal(id) {
        const content = document.getElementById('profileContent');
        const profileElem = document.getElementById('profileModal');
        const pModal = bootstrap.Modal.getOrCreateInstance(profileElem);
        
        content.innerHTML = `
            <div class="text-center py-5">
                <div class="spinner-border text-success"></div>
                <p class="mt-2 text-muted small">Fetching Farmer Data...</p>
            </div>`;
        pModal.show();

        fetch(`fetch_farmer_details.php?id=${id}`)
            .then(res => {
                if (!res.ok) throw new Error('Network error');
                return res.text();
            })
            .then(html => {
                content.innerHTML = html;
            })
            .catch(err => {
                content.innerHTML = '<div class="alert alert-danger m-3">Error loading data.</div>';
                console.error(err);
            });
    }

    // 3. EVENT DELEGATION (Lahat ng click events sa loob ng Modal)
    document.getElementById('profileModal').addEventListener('click', function(e) {
        
        // A. SAVE CHANGES (Pindot sa "Update" button)
        if (e.target.closest('#btn-do-update')) {
            const btn = e.target.closest('#btn-do-update');
            const form = document.getElementById('editFarmerForm');
            const formData = new FormData(form);

            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Saving...';

            fetch('insert_farmer_process.php?ajax=1', {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(res => res.json())
            .then(data => {
                if(data.status === 'success') {
                    Swal.fire('Updated!', 'Farmer record has been saved.', 'success')
                        .then(() => location.reload());
                } else {
                    throw new Error(data.message || 'Update failed');
                }
            })
            .catch(err => {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-floppy-disk me-2"></i> Save Changes';
                Swal.fire('Error', err.message, 'error');
            });
        }

        // B. DELETE FARMER
        if (e.target.closest('#btn-do-delete')) {
            const id = e.target.closest('#btn-do-delete').dataset.id;
            
            Swal.fire({
                title: 'Are you sure?',
                text: "You won't be able to revert this!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch(`insert_farmer_process.php?action=delete&id=${id}&ajax=1`)
                    .then(res => res.json())
                    .then(data => {
                        if(data.status === 'success') {
                            Swal.fire('Deleted!', 'Record removed.', 'success')
                                .then(() => location.reload());
                        }
                    })
                    .catch(() => Swal.fire('Error', 'Delete failed', 'error'));
                }
            });
        }

        // C. GPS AUTO-DETECT (Dito dapat ito sa loob ng listener)
        if (e.target.closest('#btn-modal-gps')) {
            const gpsBtn = e.target.closest('#btn-modal-gps');
            
            if (navigator.geolocation) {
                const originalHTML = gpsBtn.innerHTML;
                gpsBtn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
                gpsBtn.disabled = true;

                navigator.geolocation.getCurrentPosition(
                    (position) => {
                        const latInput = document.getElementById('edit_lat');
                        const lngInput = document.getElementById('edit_lng');

                        if (latInput && lngInput) {
                            latInput.value = position.coords.latitude.toFixed(8);
                            lngInput.value = position.coords.longitude.toFixed(8);
                            
                            gpsBtn.innerHTML = '<i class="fa-solid fa-check"></i> Found!';
                            gpsBtn.classList.replace('btn-success', 'btn-outline-success');
                            
                            setTimeout(() => {
                                gpsBtn.innerHTML = originalHTML;
                                gpsBtn.disabled = false;
                                gpsBtn.classList.replace('btn-outline-success', 'btn-success');
                            }, 2000);
                        }
                    },
                    (error) => {
                        Swal.fire('GPS Error', error.message + ". Check your browser permissions.", 'error');
                        gpsBtn.innerHTML = originalHTML;
                        gpsBtn.disabled = false;
                    },
                    { enableHighAccuracy: true, timeout: 8000 }
                );
            } else {
                Swal.fire('Not Supported', "Geolocation is not supported by this browser.", 'error');
            }
        }
    });

    // 4. MAP FUNCTION (For the View Map button in the table)
    function showMap(lat, lng, name) {
        const label = document.getElementById('farmerNameLabel');
        if(label) label.innerText = "Location of: " + name;

        const mapElement = document.getElementById('mapModal');
        const mapModal = bootstrap.Modal.getOrCreateInstance(mapElement);
        mapModal.show();

        mapElement.addEventListener('shown.bs.modal', function () {
            if (!map) {
                map = L.map('map').setView([lat, lng], 16);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '© OpenStreetMap'
                }).addTo(map);
                marker = L.marker([lat, lng]).addTo(map);
            } else {
                map.setView([lat, lng], 16);
                marker.setLatLng([lat, lng]);
            }
            setTimeout(() => { map.invalidateSize(); }, 200);
        }, { once: true });
    }

    // 5. REGISTRATION STATUS CHECK
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('status') === 'success') {
        Swal.fire({
            title: 'Success!',
            text: urlParams.get('name') + ' added to directory.',
            icon: 'success',
            timer: 3000
        });
    }
</script>

</body>
</html>