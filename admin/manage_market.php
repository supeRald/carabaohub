<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/db_connect.php';

// Fetch market items with Farmer Names for better context
$query = "SELECT m.*, f.full_name as farmer_name, f.municipality 
          FROM marketplace m 
          LEFT JOIN farmers f ON m.farmer_id = f.id 
          ORDER BY m.created_at DESC";
$stmt = $pdo->query($query);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Admin Quick Stats
$total_active = 0;
$total_value = 0;
foreach($items as $i) {
    if($i['status'] == 'Available') {
        $total_active++;
        $total_value += $i['price'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Market Management | CarabaoHub Admin</title>
	<link rel="icon" type="image/png" href="../images/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        :root { --pao-green: #2e7d32; --sidebar-width: 280px; }
        body { background-color: #f4f7f6; font-family: 'Inter', sans-serif; }
        .main-content { margin-left: var(--sidebar-width); padding: 3rem; }
        .market-card { border: none; border-radius: 15px; transition: transform 0.2s; }
        .market-card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.1); }
        .img-preview { height: 120px; object-fit: cover; border-radius: 10px; }
        .status-badge { font-size: 0.75rem; padding: 5px 12px; border-radius: 20px; }
    </style>
</head>
<body>

<?php include __DIR__ . '/admin_sidebar.php'; ?>

<div class="main-content">
	<div class="row mb-5 align-items-end">
		<div class="col-md-5">
			<div class="d-flex align-items-center gap-3 mb-2">
				<div class="d-flex align-items-center justify-content-center rounded-3 shadow-sm" 
					 style="width: 55px; height: 55px; background: linear-gradient(135deg, #2e7d32 0%, #1b5e20 100%) !important;">
					<i class="fa-solid fa-store text-white fs-4"></i>
				</div>
				<div>
					<h2 class="fw-bold text-dark mb-0">Marketplace Management</h2>
					<div class="d-flex align-items-center gap-2 mt-1">
						<span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 rounded-pill px-2" style="font-size: 0.7rem;">
							<i class="fa-solid fa- Woodrow fa-arrow-right-arrow-left fa-beat-flash me-1"></i> LIVE TRADE
						</span>
						<p class="text-muted mb-0 small">Agri-product listings and trade linkages</p>
					</div>
				</div>
			</div>
		</div>

		<div class="col-md-7 text-md-end mt-3 mt-md-0">
			<div class="d-inline-flex gap-3">
				
				<div class="bg-white p-3 rounded-4 shadow-sm border border-light-subtle text-start position-relative overflow-hidden" style="min-width: 150px;">
					<div class="position-relative z-1">
						<small class="text-muted d-block text-uppercase fw-bold" style="font-size: 0.6rem; letter-spacing: 1px;">Active Listings</small>
						<div class="d-flex align-items-center mt-1">
							<span class="fw-bold h4 mb-0 text-success"><?php echo number_format($total_active); ?></span>
						</div>
					</div>
					<i class="fa-solid fa-layer-group position-absolute text-success opacity-10" style="font-size: 3rem; right: -10px; bottom: -10px;"></i>
				</div>

				<div class="bg-white p-3 rounded-4 shadow-sm border border-light-subtle text-start position-relative overflow-hidden" style="min-width: 200px;">
					<div class="position-relative z-1">
						<small class="text-muted d-block text-uppercase fw-bold" style="font-size: 0.6rem; letter-spacing: 1px;">Total Market Value</small>
						<div class="d-flex align-items-center mt-1">
							<span class="fw-bold h4 mb-0 text-dark">₱<?php echo number_format($total_value, 2); ?></span>
						</div>
					</div>
					<i class="fa-solid fa-coins position-absolute text-dark opacity-10" style="font-size: 3rem; right: -10px; bottom: -10px;"></i>
				</div>

			</div>
		</div>

		<div class="col-12 mt-4">
			<hr style="height: 3px; border: none; background: linear-gradient(90deg, #2e7d32 0%, rgba(46, 125, 50, 0.1) 100%); opacity: 0.3; margin: 0;">
		</div>
	</div>
    <div class="container-fluid">
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-body p-3">
                <div class="row g-3">
                    <div class="col-md-4">
                        <div class="input-group">
                            <span class="input-group-text bg-transparent border-end-0"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                            <input type="text" id="marketSearch" class="form-control border-start-0 ps-0" placeholder="Search products or farmers...">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <select class="form-select" id="filterCat">
                            <option value="">All Categories</option>
                            <option value="Crop">Crops</option>
                            <option value="Fishery">Fisheries</option>
                            <option value="Livestock">Livestock</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <select class="form-select" id="filterStatus">
                            <option value="">All Status</option>
                            <option value="Available">Available</option>
                            <option value="Sold">Sold</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button class="btn btn-success w-100 fw-bold" onclick="openAddModal()">
							<i class="fa-solid fa-plus me-2"></i> New Item
						</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th class="ps-4">Product</th>
                            <th>Category</th>
                            <th>Farmer / Source</th>
                            <th>Price</th>
                            <th>Status</th>
                            <th>Date Posted</th>
                            <th class="text-end pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($items as $item): ?>
                        <tr>
                            <td class="ps-4">
                                <div class="d-flex align-items-center">
                                    <img src="<?php echo $item['image_path'] ?? '../assets/img/no-image.png'; ?>" class="rounded-3 me-3" style="width: 45px; height: 45px; object-fit: cover;">
                                    <div>
                                        <div class="fw-bold text-dark"><?php echo htmlspecialchars($item['item_name']); ?></div>
                                        <small class="text-muted">ID: #<?php echo $item['id']; ?></small>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <?php 
                                    $icon = ['Crop' => 'leaf', 'Fishery' => 'fish', 'Livestock' => 'cow'];
                                    $color = ['Crop' => 'success', 'Fishery' => 'info', 'Livestock' => 'warning'];
                                    $cat = $item['category'];
                                ?>
                                <span class="badge bg-<?php echo $color[$cat]; ?>-subtle text-<?php echo $color[$cat]; ?> border-0">
                                    <i class="fa-solid fa-<?php echo $icon[$cat]; ?> me-1"></i> <?php echo $cat; ?>
                                </span>
                            </td>
                            <td>
                                <div class="fw-bold"><?php echo htmlspecialchars($item['farmer_name'] ?? 'Unknown'); ?></div>
                                <small class="text-muted"><i class="fa-solid fa-location-dot me-1"></i> <?php echo $item['municipality']; ?></small>
                            </td>
                            <td class="fw-bold text-dark">₱<?php echo number_format($item['price'], 2); ?></td>
                            <td>
                                <?php if($item['status'] == 'Available'): ?>
                                    <span class="badge bg-success status-badge">Available</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary status-badge">Sold Out</span>
                                <?php endif; ?>
                            </td>
                            <td><small><?php echo date('M d, Y', strtotime($item['created_at'])); ?></small></td>
                            <td class="text-end pe-4">
                                <div class="btn-group">
                                    <button class="btn btn-sm btn-light border rounded-pill me-2" onclick="editItem(<?php echo $item['id']; ?>)">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </button>
                                    <button class="btn btn-sm btn-light border rounded-pill text-danger" onclick="deleteItem(<?php echo $item['id']; ?>)">
                                        <i class="fa-solid fa-trash"></i>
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
</div>
<div class="modal fade" id="marketModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-md">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="modalTitle"><i class="fa-solid fa-cart-plus me-2"></i> New Listing</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="marketForm" enctype="multipart/form-data">
                <div class="modal-body">
                    <input type="hidden" name="id" id="item_id">
                    
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Assign to Farmer</label>
                        <select name="farmer_id" id="item_farmer" class="form-select" required>
                            <option value="">-- Select Farmer --</option>
                            <?php
                            $farmers = $pdo->query("SELECT id, full_name, municipality FROM farmers ORDER BY full_name ASC")->fetchAll();
                            foreach($farmers as $f) {
                                echo "<option value='{$f['id']}'>{$f['full_name']} ({$f['municipality']})</option>";
                            }
                            ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Product Name</label>
                        <input type="text" name="item_name" id="item_name" class="form-control" placeholder="e.g. Fresh Tilapia, Organic Copra" required>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-bold">Category</label>
                            <select name="category" id="item_category" class="form-select">
                                <option value="Crop">Crop</option>
                                <option value="Livestock">Livestock</option>
                                <option value="Fishery">Fishery</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold">Price (₱)</label>
                            <input type="number" step="0.01" name="price" id="item_price" class="form-control" placeholder="0.00">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Status</label>
                        <select name="status" id="item_status" class="form-select">
                            <option value="Available">Available</option>
                            <option value="Sold">Sold</option>
                        </select>
                    </div>

                    <div class="mb-0">
                        <label class="form-label small fw-bold">Product Image</label>
                        <input type="file" name="product_image" class="form-control" accept="image/*">
                        <div id="current_img_container" class="mt-2 d-none">
                            <small class="text-muted d-block mb-1">Current Image:</small>
                            <img src="" id="img_preview" class="rounded border" style="width: 80px; height: 80px; object-fit: cover;">
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success px-4" id="btnSave">Save Listing</button>
                </div>
            </form>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    // --- 1. SEARCH & FILTER LOGIC ---
    const searchInput = document.getElementById('marketSearch');
    const catSelect = document.getElementById('filterCat');
    const statusSelect = document.getElementById('filterStatus');

    [searchInput, catSelect, statusSelect].forEach(elem => {
        elem.addEventListener('input', filterTable);
    });

    function filterTable() {
        const search = searchInput.value.toLowerCase();
        const cat = catSelect.value;
        const status = statusSelect.value;
        const rows = document.querySelectorAll('tbody tr');

        rows.forEach(row => {
            const productName = row.cells[0].innerText.toLowerCase();
            const farmerName = row.cells[2].innerText.toLowerCase();
            const rowCat = row.cells[1].innerText.trim();
            const rowStatus = row.cells[4].innerText.trim();
            
            const matchesSearch = productName.includes(search) || farmerName.includes(search);
            const matchesCat = cat === "" || rowCat.includes(cat);
            const matchesStatus = status === "" || rowStatus.includes(status);

            row.style.display = (matchesSearch && matchesCat && matchesStatus) ? '' : 'none';
        });
    }

    // --- 2. MODAL CONTROL LOGIC ---
    const mModal = new bootstrap.Modal(document.getElementById('marketModal'));
    const form = document.getElementById('marketForm');

    function openAddModal() {
        form.reset();
        document.getElementById('item_id').value = '';
        document.getElementById('modalTitle').innerHTML = '<i class="fa-solid fa-cart-plus me-2"></i> New Listing';
        document.getElementById('current_img_container').classList.add('d-none');
        mModal.show();
    }

    function editItem(id) {
        // You'll need a simple get_market_item.php that returns JSON
        fetch(`get_market_item.php?id=${id}`)
            .then(res => res.json())
            .then(data => {
                document.getElementById('item_id').value = data.id;
                document.getElementById('item_farmer').value = data.farmer_id;
                document.getElementById('item_name').value = data.item_name;
                document.getElementById('item_category').value = data.category;
                document.getElementById('item_price').value = data.price;
                document.getElementById('item_status').value = data.status;
                
                if(data.image_path) {
                    document.getElementById('img_preview').src = data.image_path;
                    document.getElementById('current_img_container').classList.remove('d-none');
                }
                document.getElementById('modalTitle').innerHTML = '<i class="fa-solid fa-pen-to-square me-2"></i> Edit Listing';
                mModal.show();
            });
    }

    // --- 3. SAVE / UPDATE LOGIC ---
    form.onsubmit = function(e) {
        e.preventDefault();
        const btn = document.getElementById('btnSave');
        const formData = new FormData(this);

        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Saving...';

        fetch('process_market.php', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if(data.status === 'success') {
                Swal.fire('Saved!', data.message, 'success').then(() => location.reload());
            } else {
                Swal.fire('Error', data.message, 'error');
                btn.disabled = false;
                btn.innerHTML = 'Save Listing';
            }
        })
        .catch(err => {
            console.error(err);
            Swal.fire('Error', 'Connection to server failed', 'error');
            btn.disabled = false;
            btn.innerHTML = 'Save Listing';
        });
    };

    // --- 4. DELETE LOGIC ---
    function deleteItem(id) {
        Swal.fire({
            title: 'Remove Listing?',
            text: "This product will be permanently deleted.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Yes, Delete',
            showLoaderOnConfirm: true,
            preConfirm: () => {
                return fetch(`process_market.php?action=delete&id=${id}`)
                    .then(res => res.json())
                    .catch(err => Swal.showValidationMessage(`Error: ${err}`));
            }
        }).then((result) => {
            if (result.isConfirmed && result.value.status === 'success') {
                Swal.fire('Deleted!', '', 'success').then(() => location.reload());
            }
        });
    }
</script>
</body>
</html>