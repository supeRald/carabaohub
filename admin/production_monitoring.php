<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/db_connect.php';

checkRole(['Admin', 'AEW']); 

$current_role = $_SESSION['role'];
$user_assigned_mun = $_SESSION['municipality'] ?? null;

// 1. Fetch Production Data (Filtered by Municipality for AEWs)
$sql = "SELECT pm.*, f.full_name, f.municipality 
        FROM production_monitoring pm
        JOIN farmers f ON pm.farmer_id = f.id";

if ($current_role !== 'Admin') {
    $sql .= " WHERE f.municipality = :mun";
}
$sql .= " ORDER BY pm.date_started DESC";

$stmt = $pdo->prepare($sql);
if ($current_role !== 'Admin') $stmt->execute(['mun' => $user_assigned_mun]);
else $stmt->execute();
$productions = $stmt->fetchAll();

// 2. Summary Logic for KPI Cards
$total_livestock = 0;
$total_fisheries = 0;
foreach($productions as $p) {
    $current = $p['initial_qty'] - $p['dead_qty'] - $p['transferred_qty'];
    if($p['category'] == 'Livestock') $total_livestock += $current;
    else $total_fisheries += $current;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Production Monitoring | CarabaoHub</title>
	<link rel="icon" type="image/png" href="../images/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        :root { --pao-green: #2e7d32; --sidebar-width: 280px; }
        body { background-color: #f1f5f9; font-family: 'Inter', sans-serif; }
        .main-content { margin-left: var(--sidebar-width); padding: 2.5rem; }
        .form-card { border: none; border-radius: 1.5rem; background: white; box-shadow: 0 10px 30px rgba(0,0,0,0.05); }
        .status-pill { padding: 4px 12px; border-radius: 50px; font-size: 0.7rem; font-weight: 700; text-transform: uppercase; }
    </style>
</head>
<body>

<?php include __DIR__ . '/admin_sidebar.php'; ?>

<div class="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
		<div class="d-flex align-items-center">
			<div class="bg-primary text-white p-2 rounded-3 me-3 d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
				<i class="fa-solid fa-cow fa-xl"></i>
				</div>
			
			<div>
				<h2 class="fw-bold text-dark mb-0">Livestock & Fisheries</h2>
				<p class="text-muted small mb-0">
					Managing resources for <strong><?= htmlspecialchars($user_assigned_mun ?? 'All Municipalities') ?></strong>
				</p>
			</div>
		</div>
        <div class="d-flex gap-2">
            <button class="btn btn-outline-success rounded-pill px-4 fw-bold shadow-sm" onclick="exportToExcel()">
                <i class="fa-solid fa-file-excel me-2"></i> Export Report
            </button>
            <button class="btn btn-success rounded-pill px-4 fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#addProdModal">
                <i class="fa-solid fa-plus me-2"></i> Register Resource
            </button>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="card form-card p-4 bg-success text-white">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="opacity-75 small fw-bold">Active Livestock (Heads)</h6>
                        <h2 class="fw-bold mb-0"><?= number_format($total_livestock) ?></h2>
                    </div>
                    <i class="fa-solid fa-cow fa-3x opacity-25"></i>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card form-card p-4 bg-primary text-white">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="opacity-75 small fw-bold">Active Fisheries (Pcs)</h6>
                        <h2 class="fw-bold mb-0"><?= number_format($total_fisheries) ?></h2>
                    </div>
                    <i class="fa-solid fa-fish fa-3x opacity-25"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="card form-card p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle" id="prodTable">
                <thead class="table-light">
                    <tr class="small text-uppercase fw-bold text-muted">
                        <th>Owner / Location</th>
                        <th>Resource</th>
                        <th>Inventory (Current/Total)</th>
                        <th>Losses/Sales</th>
                        <th>Status</th>
                        <th class="text-center">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($productions as $p): 
                        $current = $p['initial_qty'] - $p['dead_qty'] - $p['transferred_qty'];
                    ?>
                    <tr>
                        <td>
                            <div class="fw-bold text-dark"><?= htmlspecialchars($p['full_name']) ?></div>
                            <small class="text-muted"><i class="fa-solid fa-location-dot me-1"></i><?= $p['municipality'] ?></small>
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border mb-1"><?= $p['category'] ?></span><br>
                            <span class="fw-bold text-success"><?= $p['commodity_name'] ?></span>
                        </td>
                        <td>
                            <span class="fs-5 fw-bold text-dark"><?= $current ?></span> 
                            <span class="text-muted small">/ <?= $p['initial_qty'] ?> Initial</span>
                        </td>
                        <td>
                            <div class="small text-danger"><i class="fa-solid fa-skull-crossbones me-1"></i> <?= $p['dead_qty'] ?> Dead</div>
                            <div class="small text-primary"><i class="fa-solid fa-truck-moving me-1"></i> <?= $p['transferred_qty'] ?> Sold</div>
                        </td>
                        <td>
                            <span class="status-pill bg-<?= $p['condition_status']=='Healthy'?'success':'warning' ?>-subtle text-<?= $p['condition_status']=='Healthy'?'success':'dark' ?>">
                                <?= $p['condition_status'] ?>
                            </span>
                        </td>
                        <td>
                            <div class="d-flex justify-content-center gap-1">
								<button type="button" class="btn btn-sm btn-outline-primary rounded-pill" 
										onclick='openEditModal(<?= json_encode($p) ?>)'>
									<i class="fa-solid fa-pen"></i>
								</button>

								<button type="button" class="btn btn-sm btn-outline-secondary rounded-pill" 
										onclick="addComment(<?= (int)$p['id'] ?>, `<?= addslashes($p['remarks'] ?? '') ?>`)">
									<i class="fa-solid fa-comment-dots"></i>
								</button>

								<button type="button" class="btn btn-sm btn-outline-danger rounded-pill" 
										title="Report Loss" 
										onclick="reportMortality(<?= (int)$p['id'] ?>)">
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
</div>

<div class="modal fade" id="addProdModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius: 1.5rem;">
            <div class="modal-header border-0 p-4">
                <h5 class="fw-bold mb-0">New Production Registry</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="addProdForm">
                <div class="modal-body p-4 pt-0">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Select Farmer (<?= $user_assigned_mun ?> Only)</label>
                        <select name="farmer_id" class="form-select" required>
                            <option value="">-- Choose Farmer --</option>
                            <?php 
                            $stmt_f = $pdo->prepare("SELECT id, full_name FROM farmers " . ($current_role !== 'Admin' ? "WHERE municipality = :mun" : "") . " ORDER BY full_name ASC");
                            if($current_role !== 'Admin') $stmt_f->execute(['mun' => $user_assigned_mun]); else $stmt_f->execute();
                            while($f = $stmt_f->fetch()) echo "<option value='{$f['id']}'>{$f['full_name']}</option>";
                            ?>
                        </select>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Category</label>
                            <select name="category" class="form-select" required>
                                <option value="Livestock">Livestock</option>
                                <option value="Fisheries">Fisheries</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Commodity</label>
                            <input type="text" name="commodity_name" class="form-control" placeholder="Carabao, Tilapia..." required>
                        </div>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Initial Qty</label>
                            <input type="number" name="initial_qty" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Date Started</label>
                            <input type="date" name="date_started" class="form-control" value="<?= date('Y-m-d') ?>" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 p-4 pt-0">
                    <button type="submit" class="btn btn-success w-100 py-3 rounded-pill fw-bold">REGISTER DATA</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="editProdModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius: 1.5rem;">
            <div class="modal-header border-0 p-4 pb-0">
                <h5 class="fw-bold mb-0 text-primary">Correct Production Record</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="editProdForm">
                <input type="hidden" name="prod_id" id="edit_prod_id">
                <div class="modal-body p-4">
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Initial Quantity</label>
                            <input type="number" name="initial_qty" id="edit_initial" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Condition</label>
                            <select name="condition_status" id="edit_condition" class="form-select">
                                <option value="Healthy">Healthy</option>
                                <option value="Sick">Sick</option>
                                <option value="Stressed">Stressed</option>
                                <option value="Recovering">Recovering</option>
                            </select>
                        </div>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-danger">Total Dead</label>
                            <input type="number" name="dead_qty" id="edit_dead" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-primary">Total Sold/Transferred</label>
                            <input type="number" name="transferred_qty" id="edit_transferred" class="form-control">
                        </div>
                    </div>
                    <div class="mb-0">
                        <label class="form-label small fw-bold">General Remarks</label>
                        <textarea name="remarks" id="edit_remarks" class="form-control" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer border-0 p-4 pt-0">
                    <button type="submit" class="btn btn-primary w-100 py-3 rounded-pill fw-bold">UPDATE MASTER RECORD</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="commentModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius: 1.5rem;">
            <div class="modal-header border-0 p-4 pb-0">
                <h5 class="fw-bold mb-0 text-secondary">Field Observation Log</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3">
                    <label class="form-label small fw-bold">Previous Notes</label>
                    <div id="previous_notes" class="p-3 bg-light rounded text-muted small" style="max-height: 150px; overflow-y: auto; white-space: pre-wrap;"></div>
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-bold">New Observation</label>
                    <textarea id="new_comment" class="form-control" rows="3" placeholder="Describe current health or growth status..."></textarea>
                </div>
            </div>
            <div class="modal-footer border-0 p-4 pt-0">
                <button type="button" id="saveCommentBtn" class="btn btn-secondary w-100 py-3 rounded-pill fw-bold">APPEND OBSERVATION</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
// --- 1. GLOBAL STATE & UTILITIES ---
let activeProdId = null;

function updateField(id, action, data) {
    // Visual Feedback: Disable buttons temporarily
    const loadingSwal = Swal.fire({
        title: 'Processing...',
        allowOutsideClick: false,
        didOpen: () => { Swal.showLoading(); }
    });

    fetch('process_production_update.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id, action, data })
    })
    .then(res => res.json())
    .then(res => {
        if(res.status === 'success') {
            // bago mag reload, itago ang lahat ng modal
            const openModals = document.querySelectorAll('.modal.show');
            openModals.forEach(m => {
                const inst = bootstrap.Modal.getInstance(m);
                if(inst) inst.hide();
            });
            location.reload();
        } else {
            Swal.fire('Error', res.message, 'error');
        }
    })
    .catch(err => {
        console.error('Fetch Error:', err);
        Swal.fire('Error', 'Connection failed. Please check your network.', 'error');
    });
}

// --- 2. REGISTRATION (ADD NEW) ---
const addProdForm = document.getElementById('addProdForm');
if(addProdForm) {
    addProdForm.onsubmit = function(e) {
        e.preventDefault();
        fetch('process_production_update.php', { 
            method: 'POST', 
            body: new FormData(this) 
        })
        .then(res => res.json())
        .then(data => {
            if(data.status === 'success') {
                Swal.fire({ icon: 'success', title: 'Saved', text: data.message, timer: 1500, showConfirmButton: false })
                .then(() => location.reload());
            } else {
                Swal.fire('Error', data.message, 'error');
            }
        });
    };
}

// --- 3. MASTER EDIT / CORRECTION ---
function openEditModal(data) {
    // Reset global state para sa edit
    activeProdId = data.id;
    
    // Fill fields
    document.getElementById('edit_prod_id').value = data.id;
    document.getElementById('edit_initial').value = data.initial_qty;
    document.getElementById('edit_dead').value = data.dead_qty;
    document.getElementById('edit_transferred').value = data.transferred_qty;
    document.getElementById('edit_condition').value = data.condition_status;
    document.getElementById('edit_remarks').value = data.remarks || '';
    
    const modalElement = document.getElementById('editProdModal');
    const modalInstance = bootstrap.Modal.getOrCreateInstance(modalElement);
    modalInstance.show();
}

const editProdForm = document.getElementById('editProdForm');
if(editProdForm) {
    editProdForm.onsubmit = function(e) {
        e.preventDefault();
        fetch('process_production_update.php', { 
            method: 'POST', 
            body: new FormData(this) 
        })
        .then(res => res.json())
        .then(data => {
            if(data.status === 'success') {
                const inst = bootstrap.Modal.getInstance(document.getElementById('editProdModal'));
                if(inst) inst.hide();
                Swal.fire('Updated', data.message, 'success').then(() => location.reload());
            } else {
                Swal.fire('Error', data.message, 'error');
            }
        });
    };
}

// --- 4. SMART INVENTORY REPORT (Mortality, Theft, Sales) ---
function reportMortality(id) {
    activeProdId = id; // Siguraduhin na naka-set ang ID
    Swal.fire({
        title: 'Inventory Adjustment',
        html: `
            <div class="text-start px-2">
                <label class="small fw-bold mb-1">Quantity to Deduct</label>
                <input type="number" id="qty" class="form-control mb-3" placeholder="0">
                
                <label class="small fw-bold mb-1">Reason / Type</label>
                <select id="loss_type" class="form-select mb-3">
                    <option value="dead">Mortality (Namatay/Sakit)</option>
                    <option value="theft">Theft (Ninakaw)</option>
                    <option value="sold">Sold (Nabenta)</option>
                    <option value="transfer">Transferred (Nilipat)</option>
                </select>

                <label class="small fw-bold mb-1">Specific Remarks</label>
                <input type="text" id="cause" class="form-control" placeholder="e.g. Nakagat ng ahas, benta tuition">
            </div>
        `,
        showCancelButton: true,
        confirmButtonText: 'Record Change',
        confirmButtonColor: '#2e7d32',
        preConfirm: () => {
            const qty = document.getElementById('qty').value;
            const type = document.getElementById('loss_type').value;
            const cause = document.getElementById('cause').value;
            if(!qty || qty <= 0) return Swal.showValidationMessage('Valid quantity is required');
            if(!cause) return Swal.showValidationMessage('Details are required');
            return { qty, type, cause };
        }
    }).then(result => {
        if(result.isConfirmed) {
            updateField(id, 'inventory_adjustment', result.value);
        }
    });
}

// --- 5. FIELD OBSERVATION (COMMENTS) ---
function addComment(id, existingRemarks) {
    activeProdId = id;
    
    const notesDiv = document.getElementById('previous_notes');
    const commentInput = document.getElementById('new_comment');
    
    if (notesDiv) notesDiv.innerText = (existingRemarks && existingRemarks !== 'null') ? existingRemarks : "No history.";
    if (commentInput) commentInput.value = "";
    
    const modalEl = document.getElementById('commentModal');
    const modalInstance = bootstrap.Modal.getOrCreateInstance(modalEl);
    modalInstance.show();
}

// Global binding para sa Save Comment para hindi ito mawala
const saveCommentBtn = document.getElementById('saveCommentBtn');
if (saveCommentBtn) {
    saveCommentBtn.onclick = function() {
        const commentValue = document.getElementById('new_comment').value.trim();
        if (!commentValue) return Swal.fire('Warning', 'Please type an observation.', 'warning');
        if (!activeProdId) return Swal.fire('Error', 'Session lost. Please refresh.', 'error');

        this.disabled = true;
        this.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Saving...';
        
        updateField(activeProdId, 'remarks', commentValue);
    };
}

// --- 6. EXCEL EXPORT (Optimized) ---
function exportToExcel() {
    let csv = "\uFEFFOwner,Municipality,Category,Commodity,Current Qty,Initial Qty,Losses,Disposals,Condition\n";
    document.querySelectorAll("#prodTable tbody tr").forEach(row => {
        if(row.style.display !== 'none') {
            let cols = row.querySelectorAll("td");
            let rowData = [
                `"${cols[0].querySelector(".fw-bold").innerText}"`,
                `"${cols[0].querySelector("small").innerText.replace('location_on', '').trim()}"`,
                `"${cols[1].querySelector(".badge").innerText}"`,
                `"${cols[1].querySelector(".fw-bold").innerText}"`,
                `"${cols[2].querySelector(".fs-5").innerText}"`,
                `"${cols[2].querySelector(".text-muted").innerText.split('/')[1].replace('Initial', '').trim()}"`,
                `"${cols[3].querySelector(".text-danger").innerText.trim()}"`,
                `"${cols[3].querySelector(".text-primary").innerText.trim()}"`,
                `"${cols[4].innerText.trim()}"`
            ];
            csv += rowData.join(",") + "\n";
        }
    });
    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement("a");
    link.href = URL.createObjectURL(blob);
    link.download = `CarabaoHub_Report_${new Date().toLocaleDateString()}.csv`;
    link.click();
}
</script>
</body>
</html>