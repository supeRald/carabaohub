<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/db_connect.php';

checkRole(['Admin', 'AEW']); 



$current_role = $_SESSION['role'];
$user_assigned_mun = $_SESSION['municipality'] ?? null;

// 1. Fetch Crop Library for the Modals
$crops_lib = $pdo->query("SELECT * FROM crop_library ORDER BY crop_name ASC")->fetchAll();

// 2. Fetch Active Farmers for the "Add Planting" dropdown
$farmers_query = "SELECT id, full_name FROM farmers";
if ($current_role !== 'Admin') {
    $farmers_query .= " WHERE municipality = :mun";
}
$stmt_f = $pdo->prepare($farmers_query);
if ($current_role !== 'Admin') $stmt_f->execute(['mun' => $user_assigned_mun]);
else $stmt_f->execute();
$available_farmers = $stmt_f->fetchAll();

// 3. Smart Query: Join Monitoring with Farmer and Crop DNA
$sql = "SELECT cm.*, f.full_name, f.municipality, cl.crop_name, cl.days_to_veg, cl.days_to_rep, cl.days_to_mat, cl.total_days 
        FROM crop_monitorings cm
        JOIN farmers f ON cm.farmer_id = f.id
        JOIN crop_library cl ON cm.crop_id = cl.id";

if ($current_role !== 'Admin') {
    $sql .= " WHERE f.municipality = :mun";
}
$sql .= " ORDER BY cm.planting_date DESC";

$stmt = $pdo->prepare($sql);
if ($current_role !== 'Admin') $stmt->execute(['mun' => $user_assigned_mun]);
else $stmt->execute();
$monitorings = $stmt->fetchAll();

// Logic Engine for Growth Stages
function getStage($planting_date, $lib) {
    $days = (new DateTime($planting_date))->diff(new DateTime())->days;
    if ($days < $lib['days_to_veg']) return ['label' => 'Seedling', 'color' => 'info', 'icon' => 'fa-seedling'];
    if ($days < $lib['days_to_rep']) return ['label' => 'Vegetative', 'color' => 'primary', 'icon' => 'fa-leaf'];
    if ($days < $lib['days_to_mat']) return ['label' => 'Reproductive', 'color' => 'warning', 'icon' => 'fa-bahai'];
    if ($days < $lib['total_days']) return ['label' => 'Maturing', 'color' => 'success', 'icon' => 'fa-wheat-awn'];
    return ['label' => 'Harvest Ready', 'color' => 'dark', 'icon' => 'fa-basket-shopping'];
}
// Logic Engine for Crop DNA Library
function getCategoryStyle($cat) {
    switch($cat) {
        case 'Cereal': 
            return ['icon' => 'fa-wheat-awn', 'color' => 'warning', 'bg' => '#fff3e0']; 
        case 'HVCDP': 
            return ['icon' => 'fa-pepper-hot', 'color' => 'danger', 'bg' => '#ffebee']; 
        case 'Legumes': 
            return ['icon' => 'fa-seedling', 'color' => 'success', 'bg' => '#e8f5e9']; 
        case 'Root Crops': 
            return ['icon' => 'fa-carrot', 'color' => 'orange', 'bg' => '#fff8e1']; 
        default: 
            return ['icon' => 'fa-leaf', 'color' => 'secondary', 'bg' => '#f8f9fa'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Crop Monitoring | CarabaoHub</title>
	<link rel="icon" type="image/png" href="../images/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        :root { --pao-green: #2e7d32; --sidebar-width: 280px; }
        body { background-color: #f1f5f9; font-family: 'Inter', sans-serif; }
        .main-content { margin-left: var(--sidebar-width); padding: 2.5rem; }
        .form-card { border: none; border-radius: 1.5rem; background: white; box-shadow: 0 10px 30px rgba(0,0,0,0.05); }
        .progress { height: 8px; border-radius: 10px; background: #e2e8f0; }
        .stage-badge { padding: 6px 12px; border-radius: 50px; font-weight: 700; font-size: 0.75rem; text-transform: uppercase; }
    </style>
</head>
<body>

<?php include __DIR__ . '/admin_sidebar.php'; ?>

<div class="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div class="d-flex align-items-center">
            <div class="bg-success text-white p-2 rounded-3 me-3">
                <i class="fa-solid fa-seedling fa-xl"></i>
            </div>
            <div>
                <h2 class="fw-bold text-dark mb-0">Crop Monitoring</h2>
                <p class="text-muted small mb-0">Automated growth tracking for Marinduque's high-value crops.</p>
            </div>
        </div>
		<div class="d-flex gap-2">
			<button class="btn btn-outline-success rounded-pill px-4 py-2 fw-bold shadow-sm" onclick="exportToExcel()">
				<i class="fa-solid fa-file-excel me-2"></i> Export to Excel
			</button>
			
			<button class="btn btn-success rounded-pill px-4 py-2 fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#addPlantingModal">
				<i class="fa-solid fa-plus me-2"></i> Register New Planting
			</button>
			
			<button class="btn btn-outline-primary rounded-pill px-4 py-2 fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#addCropLibModal">
				<i class="fa-solid fa-book me-2"></i> Add Crop Library
			</button>
		</div>
    </div>

    <div class="card form-card p-4 mb-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h5 class="fw-bold mb-0 text-success"><i class="fa-solid fa- chart-line me-2"></i>Current Standing Crops</h5>
            <div class="input-group w-25">
                <span class="input-group-text bg-transparent border-end-0"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                <input type="text" id="cropSearch" class="form-control border-start-0 ps-0" placeholder="Search farmer or crop...">
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle" id="cropTable">
                <thead class="table-light">
                    <tr class="small text-uppercase fw-bold text-muted">
                        <th>Farmer / Location</th>
                        <th>Commodity</th>
                        <th>Biological Stage</th>
                        <th>Growth Progress</th>
                        <th>Condition</th>
                        <th class="text-center">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($monitorings as $m): 
                        $stage = getStage($m['planting_date'], $m);
                        $days_passed = (new DateTime($m['planting_date']))->diff(new DateTime())->days;
                        $percent = min(100, round(($days_passed / $m['total_days']) * 100));
                    ?>
                    <tr>
                        <td>
                            <div class="fw-bold text-dark"><?= htmlspecialchars($m['full_name']) ?></div>
                            <small class="text-muted"><i class="fa-solid fa-location-dot me-1 text-danger"></i><?= $m['municipality'] ?></small>
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border fw-semibold"><?= $m['crop_name'] ?></span>
                            <div class="small text-muted"><?= number_format($m['area_planted'], 2) ?> Hectares</div>
                        </td>
                        <td>
                            <span class="stage-badge bg-<?= $stage['color'] ?>-subtle text-<?= $stage['color'] ?>">
                                <i class="fa-solid <?= $stage['icon'] ?> me-1"></i> <?= $stage['label'] ?>
                            </span>
                        </td>
                        <td style="width: 220px;">
                            <div class="d-flex justify-content-between mb-1 small">
                                <span class="fw-bold"><?= $percent ?>%</span>
                                <span class="text-muted">Day <?= $days_passed ?> of <?= $m['total_days'] ?></span>
                            </div>
                            <div class="progress">
                                <div class="progress-bar progress-bar-striped progress-bar-animated bg-<?= $percent >= 100 ? 'dark' : ($stage['color'] ?? 'success') ?>" 
                                     style="width: <?= $percent ?>%"></div>
                            </div>
                        </td>
                        <td>
                            <?php if($m['status'] == 'Damaged'): ?>
                                <div class="d-flex flex-column">
                                    <span class="text-danger small fw-bold"><i class="fa-solid fa-triangle-exclamation me-1"></i> <?= $m['damage_cause'] ?></span>
                                    <span class="badge bg-danger-subtle text-danger" style="font-size: 0.65rem; width: fit-content;"><?= $m['damage_percent'] ?>% Affected</span>
                                </div>
                            <?php else: ?>
                                <span class="text-success small fw-bold"><i class="fa-solid fa-circle-check me-1"></i> Optimal</span>
                            <?php endif; ?>
                        </td>
                        <td>
							<div class="d-flex justify-content-center gap-1">
								<button class="btn btn-sm btn-outline-primary rounded-pill" 
										onclick='openEditModal(<?= json_encode($m) ?>)' 
										title="Edit Record Data">
									<i class="fa-solid fa-pen"></i>
								</button>
								
								<button class="btn btn-sm btn-outline-secondary rounded-pill" 
										onclick="addComment(<?= $m['id'] ?>, '<?= addslashes($m['remarks'] ?? '') ?>')" 
										title="Add Comment">
									<i class="fa-solid fa-comment-dots"></i>
								</button>

								<button class="btn btn-sm btn-outline-danger rounded-pill" 
										onclick="reportDamage(<?= $m['id'] ?>)" 
										title="Report Calamity">
									<i class="fa-solid fa-cloud-bolt"></i>
								</button>
							</div>
						</td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card form-card p-4 border-0 bg-white shadow-sm mb-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h6 class="fw-bold text-muted text-uppercase mb-0 small">
                <i class="fa-solid fa-dna me-2 text-primary"></i>Crop DNA Library
            </h6>
            <p class="text-muted small mb-0">Manage growth cycles and production standards.</p>
        </div>
        <div class="input-group input-group-sm w-25 shadow-sm">
            <span class="input-group-text bg-white border-end-0">
                <i class="fa-solid fa-magnifying-glass text-muted"></i>
            </span>
            <input type="text" id="libSearch" class="form-control border-start-0 ps-0" placeholder="Search crop...">
        </div>
    </div>

    <div class="row g-3" id="libContainer">
        <?php foreach($crops_lib as $lib): 
            $style = getCategoryStyle($lib['category']); 
        ?>
        <div class="col-md-4 lib-item" data-name="<?= strtolower(htmlspecialchars($lib['crop_name'])) ?>">
            <div class="card h-100 border-0 bg-light shadow-none position-relative overflow-hidden" style="border-radius: 1rem;">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center mb-3">
                        <div class="rounded-circle d-flex align-items-center justify-content-center me-2" 
                             style="width: 40px; height: 40px; background-color: <?= $style['bg'] ?>;">
                            <i class="fa-solid <?= $style['icon'] ?> text-<?= $style['color'] ?>"></i>
                        </div>
                        <div class="flex-grow-1">
                            <h6 class="fw-bold mb-0 text-dark"><?= htmlspecialchars($lib['crop_name']) ?></h6>
                            <span class="badge bg-white text-<?= $style['color'] ?> border small" style="font-size: 0.65rem;">
                                <?= $lib['category'] ?>
                            </span>
                        </div>
                        <button class="btn btn-link text-danger p-0 border-0" 
                                onclick="deleteCropLib(<?= $lib['id'] ?>, '<?= addslashes($lib['crop_name']) ?>')">
                            <i class="fa-solid fa-trash-can opacity-50"></i>
                        </button>
                    </div>

                    <div class="row g-0 text-center bg-white rounded-3 py-2 border mb-2 shadow-sm">
                        <div class="col-4 border-end">
                            <div class="text-muted" style="font-size: 0.6rem;">VEG</div>
                            <div class="fw-bold small"><?= $lib['days_to_veg'] ?>d</div>
                        </div>
                        <div class="col-4 border-end">
                            <div class="text-muted" style="font-size: 0.6rem;">REP</div>
                            <div class="fw-bold small"><?= $lib['days_to_rep'] ?>d</div>
                        </div>
                        <div class="col-4">
                            <div class="text-muted" style="font-size: 0.6rem;">MAT</div>
                            <div class="fw-bold small"><?= $lib['days_to_mat'] ?>d</div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center px-1">
                        <div class="small text-muted">
                            Cycle: <span class="fw-bold text-dark"><?= $lib['total_days'] ?> Days</span>
                        </div>
                        <div class="small text-muted">
                            <i class="fa-solid fa-chart-line me-1 text-success"></i>
                            <?= number_format($lib['expected_yield'] ?? 0, 1) ?>/ha
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<div class="modal fade" id="addPlantingModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius: 1.5rem;">
            <div class="modal-header border-0 p-4">
                <h5 class="fw-bold mb-0">Register New Planting</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="plantingForm">
                <div class="modal-body p-4 pt-0">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Select Farmer</label>
                        <select name="farmer_id" class="form-select" required>
                            <?php foreach($available_farmers as $f): ?>
                                <option value="<?= $f['id'] ?>"><?= $f['full_name'] ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label small fw-bold">Commodity Type</label>
                            <select name="crop_id" class="form-select" required>
                                <?php foreach($crops_lib as $c): ?>
                                    <option value="<?= $c['id'] ?>"><?= $c['crop_name'] ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label small fw-bold">Area (Hectares)</label>
                            <input type="number" step="0.01" name="area" class="form-control" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Planting Date</label>
                        <input type="date" name="planting_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                </div>
                <div class="modal-footer border-0 p-4 pt-0">
                    <button type="submit" class="btn btn-success w-100 py-3 rounded-pill fw-bold">SAVE PLANTING DATA</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="editCropModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius: 1.5rem;">
            <div class="modal-header border-0 p-4 pb-0">
                <h5 class="fw-bold mb-0 text-primary"><i class="fa-solid fa-pen-to-square me-2"></i>Correct Planting Data</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="editCropForm">
                <input type="hidden" name="monitoring_id" id="edit_id">
                <input type="hidden" name="action" value="full_edit">
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label small fw-bold text-muted">Area Planted (Hectares)</label>
                            <input type="number" step="0.01" name="area_planted" id="edit_area" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted">Planting Date</label>
                            <input type="date" name="planting_date" id="edit_date" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted">Status</label>
                            <select name="status" id="edit_status" class="form-select">
                                <option value="Standing">Standing</option>
                                <option value="Damaged">Damaged</option>
                                <option value="Harvested">Harvested</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted">Damage %</label>
                            <input type="number" name="damage_percent" id="edit_damage_percent" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted">Damage Cause</label>
                            <input type="text" name="damage_cause" id="edit_damage_cause" class="form-control">
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 p-4 pt-0">
                    <button type="submit" class="btn btn-primary w-100 py-3 rounded-pill fw-bold">SAVE CORRECTIONS</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="addCropLibModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg"> <div class="modal-content border-0 shadow" style="border-radius: 1.5rem;">
            <div class="modal-header border-0 p-4">
                <h5 class="fw-bold mb-0 text-primary">
                    <i class="fa-solid fa-book-bookmark me-2"></i>Add Crop to DNA Library
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            
            <form id="cropLibForm">
                <input type="hidden" name="action" value="add_to_library">
                <div class="modal-body p-4 pt-0">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label small fw-bold text-muted">Crop Name</label>
                                <input type="text" name="crop_name" class="form-control" placeholder="e.g. Rice, Corn, Tomato" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-bold text-muted">Category</label>
                                <select name="category" class="form-select" required>
                                    <option value="" selected disabled>Select Category</option>
                                    <option value="Cereal">Cereal (Rice/Corn)</option>
                                    <option value="HVCDP">HVCDP (High Value Crops)</option>
                                    <option value="Legumes">Legumes (Beans)</option>
                                    <option value="Root Crops">Root Crops</option>
                                </select>
                            </div>
                            <div class="row">
                                <div class="col-6 mb-3">
                                    <label class="form-label small fw-bold text-muted">Expected Yield</label>
                                    <input type="number" step="0.01" name="expected_yield" class="form-control" placeholder="e.g. 4.5">
                                </div>
                                <div class="col-6 mb-3">
                                    <label class="form-label small fw-bold text-muted">Unit</label>
                                    <input type="text" name="unit" class="form-control" value="metric tons" placeholder="e.g. kg/ha">
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded-3">
                                <h6 class="small fw-bold text-uppercase text-primary mb-3">Growth Cycle (Days)</h6>
                                <div class="row g-2">
                                    <div class="col-6 mb-2">
                                        <label class="small fw-bold">Vegetative</label>
                                        <input type="number" name="days_to_veg" class="form-control form-control-sm" required>
                                    </div>
                                    <div class="col-6 mb-2">
                                        <label class="small fw-bold">Reproductive</label>
                                        <input type="number" name="days_to_rep" class="form-control form-control-sm" required>
                                    </div>
                                    <div class="col-6 mb-2">
                                        <label class="small fw-bold">Maturity</label>
                                        <input type="number" name="days_to_mat" class="form-control form-control-sm" required>
                                    </div>
                                    <div class="col-6 mb-2">
                                        <label class="small fw-bold">Total Days</label>
                                        <input type="number" name="total_days" class="form-control form-control-sm" required>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 mt-3">
                            <label class="form-label small fw-bold text-muted">Short Description / Variety Notes</label>
                            <textarea name="description" class="form-control" rows="2" placeholder="Optional notes about the crop..."></textarea>
                        </div>
                    </div>
                </div>

                <div class="modal-footer border-0 p-4 pt-0">
                    <button type="submit" class="btn btn-primary w-100 py-3 rounded-pill fw-bold shadow">
                        <i class="fa-solid fa-cloud-arrow-up me-2"></i> REGISTER CROP TO LIBRARY
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
/**
 * CarabaoHub Crop Monitoring Engine
 * Optimized for real-time field updates and automated growth tracking.
 */

// 1. Real-time Search: Optimized with Debouncing
document.getElementById('cropSearch').addEventListener('keyup', function() {
    const filter = this.value.toLowerCase();
    const rows = document.querySelectorAll('#cropTable tbody tr');
    
    rows.forEach(row => {
        const text = row.innerText.toLowerCase();
        row.style.display = text.includes(filter) ? '' : 'none';
    });
});

// 2. Add New Planting (Handle Form Submission)
document.getElementById('plantingForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const submitBtn = this.querySelector('button[type="submit"]');
    const originalText = submitBtn.innerHTML;
    
    // UI Feedback: Loading State
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin me-2"></i> PROCESSING...';

    fetch('process_crop_update.php', {
        method: 'POST',
        body: new FormData(this) // Sends as standard POST to trigger PHP isset($_POST)
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === 'success') {
            Swal.fire({
                icon: 'success',
                title: 'Planting Registered',
                text: data.message,
                confirmButtonColor: '#2e7d32'
            }).then(() => location.reload());
        } else {
            throw new Error(data.message || 'Submission failed');
        }
    })
    .catch(err => {
        Swal.fire('Error', err.message, 'error');
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
    });
});

// 2.1 Add Crop to DNA Library (New Logic)
document.getElementById('cropLibForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const submitBtn = this.querySelector('button[type="submit"]');
    const originalText = submitBtn.innerHTML;
    
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fa-solid fa-dna fa-spin me-2"></i> SAVING DNA...';

    fetch('process_crop_update.php', {
        method: 'POST',
        body: new FormData(this)
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === 'success') {
            Swal.fire({
                icon: 'success',
                title: 'Library Updated',
                text: data.message,
                confirmButtonColor: '#0d6efd'
            }).then(() => location.reload());
        } else {
            throw new Error(data.message || 'Failed to save crop DNA');
        }
    })
    .catch(err => {
        Swal.fire('Error', err.message, 'error');
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
    });
});

// 3. Inline Edit: Remarks
// Logic to open the Master Edit Modal and fill data
function openEditModal(data) {
    document.getElementById('edit_id').value = data.id;
    document.getElementById('edit_area').value = data.area_planted;
    document.getElementById('edit_date').value = data.planting_date;
    document.getElementById('edit_status').value = data.status;
    document.getElementById('edit_damage_percent').value = data.damage_percent || 0;
    document.getElementById('edit_damage_cause').value = data.damage_cause || '';
    
    new bootstrap.Modal(document.getElementById('editCropModal')).show();
}

// Renamed from editRemarks to addComment for clarity
function addComment(id, currentRemarks) {
    Swal.fire({
        title: 'Field Observation',
        input: 'textarea',
        inputValue: currentRemarks,
        inputPlaceholder: 'Add notes about crop health...',
        showCancelButton: true,
        confirmButtonText: 'Save Note',
        confirmButtonColor: '#6c757d'
    }).then((result) => {
        if (result.isConfirmed) {
            updateCropField(id, 'remarks', result.value);
        }
    });
}

// Handle Master Edit Form Submission
document.getElementById('editCropForm').addEventListener('submit', function(e) {
    e.preventDefault();
    fetch('process_crop_update.php', {
        method: 'POST',
        body: new FormData(this)
    })
    .then(res => res.json())
    .then(data => {
        if(data.status === 'success') {
            Swal.fire('Updated!', 'Data corrected successfully.', 'success').then(() => location.reload());
        }
    });
});

// 4. Smart Feature: Damage Reporting
function reportDamage(id) {
    Swal.fire({
        title: 'Calamity Report',
        icon: 'warning',
        html: `
            <div class="text-start">
                <label class="small fw-bold">Cause of Damage</label>
                <select id="damage_cause" class="swal2-select w-100 m-0 mb-3">
                    <option value="Typhoon">Typhoon / Flooding</option>
                    <option value="Drought">Drought (El Niño)</option>
                    <option value="Pests">Pest / Disease Infestation</option>
                    <option value="Flash Flood">Flash Flood</option>
                </select>
                <label class="small fw-bold">Severity Percentage (%)</label>
                <input type="number" id="damage_percent" class="swal2-input w-100 m-0" placeholder="0-100">
            </div>
        `,
        focusConfirm: false,
        showCancelButton: true,
        confirmButtonColor: '#d32f2f',
        confirmButtonText: 'Submit Damage Report',
        preConfirm: () => {
            const cause = document.getElementById('damage_cause').value;
            const percent = document.getElementById('damage_percent').value;
            if (!percent || percent < 1 || percent > 100) {
                return Swal.showValidationMessage('Enter a valid percentage (1-100)');
            }
            return { cause, percent };
        }
    }).then((result) => {
        if (result.isConfirmed) {
            updateCropField(id, 'damage', result.value);
        }
    });
}

// 5. Centralized AJAX Update Engine
function updateCropField(id, action, dataValue) {
    fetch('process_crop_update.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ 
            id: id, 
            action: action, 
            data: dataValue 
        })
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === 'success') {
            Swal.fire({
                title: 'Updated',
                text: data.message,
                icon: 'success',
                timer: 1500,
                showConfirmButton: false
            }).then(() => location.reload());
        } else {
            Swal.fire('Operation Failed', data.message, 'error');
        }
    })
    .catch(err => {
        console.error('Fetch Error:', err);
        Swal.fire('System Error', 'Check your internet connection or server status.', 'error');
    });
}

// 5. Export to Excel
function exportToExcel() {
    const table = document.getElementById("cropTable");
    const rows = table.querySelectorAll("tbody tr");
    const headerRow = table.querySelector("thead tr");
    let csvContent = "\uFEFF"; // Byte Order Mark for Excel UTF-8 compatibility
    
    let totalHectares = 0;
    let fieldCount = 0;

    // 1. Process Header
    let headerData = [];
    headerRow.querySelectorAll("th").forEach((th, index) => {
        if (index < 5) { // Export first 5 columns, skip 'Actions'
            headerData.push('"' + th.innerText.trim() + '"');
        }
    });
    csvContent += headerData.join(",") + "\n";

    // 2. Process Body Rows
    rows.forEach((row) => {
        if (row.style.display !== 'none') { // Only export visible (filtered) rows
            let rowData = [];
            const cols = row.querySelectorAll("td");
            
            cols.forEach((col, index) => {
                if (index < 5) {
                    let text = col.innerText.replace(/\s+/g, ' ').trim();
                    rowData.push('"' + text + '"');
                    
                    // Logic: If this is the 'Area' column (Index 1), add to total
                    if (index === 1) { 
                        // Extract numeric value from "0.50 Hectares"
                        let areaValue = parseFloat(text.replace(/[^\d.-]/g, ''));
                        if (!isNaN(areaValue)) {
                            totalHectares += areaValue;
                            fieldCount++;
                        }
                    }
                }
            });
            csvContent += rowData.join(",") + "\n";
        }
    });

    // 3. Append Summary Totals at the bottom
    csvContent += "\n"; // Add a blank line for spacing
    csvContent += `"SUMMARY REPORT",,,,\n`;
    csvContent += `"Total Fields:","${fieldCount}",,,\n`;
    csvContent += `"Total Area Planted:","${totalHectares.toFixed(2)} Hectares",,,\n`;
    csvContent += `"Export Date:","${new Date().toLocaleString()}",,,\n`;

    // 4. Trigger Download
    const blob = new Blob([csvContent], { type: "text/csv;charset=utf-8;" });
    const url = URL.createObjectURL(blob);
    const link = document.createElement("a");
    
    const fileName = `CarabaoHub_Report_${new Date().toISOString().split('T')[0]}.csv`;
    link.setAttribute("href", url);
    link.setAttribute("download", fileName);
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}

// Search Logic para sa DNA Library Cards
document.getElementById('libSearch').addEventListener('keyup', function() {
    const filter = this.value.toLowerCase();
    const items = document.querySelectorAll('.lib-item'); // Target ang mga card containers
    
    items.forEach(item => {
        // Kunin ang text sa loob ng card (Pangalan ng Crop)
        const cropName = item.getAttribute('data-name') || ""; 
        
        if (cropName.includes(filter)) {
            item.style.setProperty('display', '', 'important'); // Pakita
        } else {
            item.style.setProperty('display', 'none', 'important'); // Tago
        }
    });
});

// Dedicated Function for Deleting Crop DNA
function deleteCropLib(id, name) {
    Swal.fire({
        title: 'Are you sure?',
        text: "Gusto mo bang burahin ang " + name + " sa DNA Library? Hindi na ito mababawi.",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33', // Red for delete
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Yes, Delete it!',
        cancelButtonText: 'Cancel'
    }).then((result) => {
        if (result.isConfirmed) {
            // I-trigger ang AJAX request
            fetch('process_crop_update.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ 
                    id: id, 
                    action: 'delete_library' 
                })
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    Swal.fire({
                        title: 'Deleted!',
                        text: data.message,
                        icon: 'success',
                        timer: 1500,
                        showConfirmButton: false
                    }).then(() => {
                        location.reload(); // I-refresh ang page para mawala ang card
                    });
                } else {
                    Swal.fire('Error', data.message, 'error');
                }
            })
            .catch(err => {
                console.error('Delete Error:', err);
                Swal.fire('System Error', 'Hindi ma-delete ang record. Subukan muli.', 'error');
            });
        }
    });
}
</script>
</body>
</html>