<?php 
include('config/db_connect.php'); 
include('includes/header.php'); 

// --- 1. CAPTURE FILTERS ---
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$cat_filter = isset($_GET['category']) ? $_GET['category'] : '';
$mun_filter = isset($_GET['municipality']) ? $_GET['municipality'] : '';
$active_tab = isset($_GET['view']) ? $_GET['view'] : 'products'; // Default view

// --- 2. DYNAMIC CATEGORY COUNTS ---
try {
    // Count for Products
    $p_counts = $pdo->query("SELECT category, COUNT(*) as total FROM marketplace WHERE status = 'Available' GROUP BY category")->fetchAll(PDO::FETCH_KEY_PAIR);
    // Count for Buyer Needs
    $b_counts = $pdo->query("SELECT category, COUNT(*) as total FROM buyer_market_postings WHERE status = 'Open' GROUP BY category")->fetchAll(PDO::FETCH_KEY_PAIR);
} catch (PDOException $e) {
    $p_counts = $b_counts = [];
}

// --- 3. FARMER PRODUCTS QUERY ---
$f_query = "SELECT m.*, u.municipality as farmer_municipality 
            FROM marketplace m 
            JOIN users u ON m.farmer_id = u.id 
            WHERE m.status = 'Available'";
$f_params = [];
if (!empty($search)) { $f_query .= " AND (m.item_name LIKE ? OR m.category LIKE ?)"; $f_params[] = "%$search%"; $f_params[] = "%$search%"; }
if (!empty($cat_filter)) { $f_query .= " AND m.category = ?"; $f_params[] = $cat_filter; }
if (!empty($mun_filter)) { $f_query .= " AND u.municipality = ?"; $f_params[] = $mun_filter; }
$f_query .= " ORDER BY m.id DESC";
$f_stmt = $pdo->prepare($f_query);
$f_stmt->execute($f_params);
$farmer_products = $f_stmt->fetchAll();

// --- 4. BUYER/MARKET POSTINGS QUERY ---
$b_query = "SELECT * FROM buyer_leads WHERE status = 'Open'";
$b_params = [];
if (!empty($search)) { $b_query .= " AND (commodity_name LIKE ? OR category LIKE ?)"; $b_params[] = "%$search%"; $b_params[] = "%$search%"; }
if (!empty($cat_filter)) { $b_query .= " AND category = ?"; $b_params[] = $cat_filter; }
if (!empty($mun_filter)) { $b_query .= " AND municipality = ?"; $b_params[] = $mun_filter; }
$b_query .= " ORDER BY id DESC";
$b_stmt = $pdo->prepare($b_query);
$b_stmt->execute($b_params);
$buyer_posts = $b_stmt->fetchAll();

// Sa loob ng try-catch block mo sa taas:
$p_counts_stmt = $pdo->query("SELECT TRIM(category) as cat, COUNT(*) as total FROM marketplace WHERE status = 'Available' GROUP BY TRIM(category)");
$p_counts = $p_counts_stmt->fetchAll(PDO::FETCH_KEY_PAIR);

$b_counts_stmt = $pdo->query("SELECT TRIM(category) as cat, COUNT(*) as total FROM buyer_leads WHERE status = 'Open' GROUP BY TRIM(category)");
$b_counts = $b_counts_stmt->fetchAll(PDO::FETCH_KEY_PAIR);
?>
<style>
/* SHOPEE INSPIRED SIDEBAR CSS */
.category-sidebar {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.category-link {
    text-decoration: none;
    color: #4a4a4a;
    padding: 10px 12px;
    border-radius: 8px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    transition: all 0.2s ease;
    font-size: 0.9rem;
}

.category-link:hover {
    background-color: #f0f9f1; /* Light green tint */
    color: #2e7d32;
}

.category-link.active {
    background-color: #e8f5e9;
    color: #2e7d32;
    font-weight: 700;
}

.category-icon {
    width: 24px;
    font-size: 1rem;
    color: #888;
    transition: color 0.2s ease;
}

.category-link:hover .category-icon,
.category-link.active .category-icon {
    color: #2e7d32;
}

.category-name {
    margin-left: 4px;
}

.category-count {
    font-size: 0.75rem;
    background: rgba(0,0,0,0.05);
    padding: 2px 8px;
    border-radius: 10px;
    font-weight: 500;
}

.category-link.active .category-count {
    background-color: #2e7d32;
    color: white;
}

/* Para sa Municipality Select styling */
.form-select-sm {
    border: 1px solid #eee !important;
    padding: 10px !important;
    font-size: 0.85rem !important;
    transition: border-color 0.3s;
}

.form-select-sm:focus {
    border-color: #2e7d32 !important;
    box-shadow: none !important;
}

.sticky-top[style*="top: 0"] {
    z-index: 1100 !important;
    background: white !important;
}

.col-lg-3 .sticky-top {
    top: 130px !important; /* Adjust mo ito base sa actual height ng header mo */
    z-index: 1000;
}

@media (max-width: 991px) {
    .col-lg-3 .sticky-top {
        position: relative !important;
        top: 0 !important;
    }
}
</style>
<div class="bg-white border-bottom sticky-top shadow-sm" style="top: 0; z-index: 1020;">
    <div class="container py-3">
        <form action="" method="GET" class="row g-2 align-items-center">
            <input type="hidden" name="view" value="<?= $active_tab ?>">
            <input type="hidden" name="category" value="<?= $cat_filter ?>">
            <div class="col-8 col-md-9">
                <div class="input-group border rounded-pill overflow-hidden bg-light">
                    <span class="input-group-text border-0 bg-transparent ps-3"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                    <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" class="form-control border-0 bg-transparent py-2" placeholder="Search in Marketplace...">
                </div>
            </div>
            <div class="col-4 col-md-3">
                <button type="submit" class="btn btn-success rounded-pill w-100 fw-bold">Search</button>
            </div>
        </form>
    </div>
</div>

<div class="container mt-4 mb-5">
    <div class="row">
        <div class="col-lg-3 d-none d-lg-block">
            <div class="sticky-top" style="top: 100px;">
                <h6 class="fw-bold mb-3"><i class="fa-solid fa-filter me-2 text-success"></i>SEARCH FILTER</h6>
                
                <div class="mb-4">
                    <label class="small fw-bold text-muted mb-2">BY MUNICIPALITY</label>
                    <form action="" method="GET">
                        <input type="hidden" name="view" value="<?= $active_tab ?>">
                        <input type="hidden" name="category" value="<?= $cat_filter ?>">
                        <input type="hidden" name="search" value="<?= $search ?>">
                        <select name="municipality" onchange="this.form.submit()" class="form-select form-select-sm border-0 bg-light rounded-3">
                            <option value="">All Marinduque</option>
                            <?php 
                            $muns = ['Boac', 'Mogpog', 'Gasan', 'Buenavista', 'Torrijos', 'Santa Cruz'];
                            foreach($muns as $m) echo "<option value='$m' ".($mun_filter==$m?'selected':'').">$m</option>";
                            ?>
                        </select>
                    </form>
                </div>

                <div class="mb-4">
					<label class="small fw-bold text-dark mb-3 d-block tracking-wider" style="letter-spacing: 0.5px;">
						<i class="fa-solid fa-layer-group me-2 text-success"></i>BY CATEGORY
					</label>
					
					<div class="category-sidebar">
						<a href="?view=<?= $active_tab ?>&municipality=<?= $mun_filter ?>&search=<?= urlencode($search) ?>" 
						   class="category-link <?= empty($cat_filter) ? 'active' : '' ?>">
							<span class="category-name">All Categories</span>
						</a>

						<?php 
						$cats = [
							'Crop' => 'fa-seedling', 
							'Fishery' => 'fa-fish-fins', 
							'Livestock' => 'fa-cow'
						];

						foreach($cats as $c => $icon): 
							// Kinukuha ang count base sa active tab (Farmer Products o Market Needs)
							$current_count = ($active_tab == 'products') ? ($p_counts[$c] ?? 0) : ($b_counts[$c] ?? 0);
						?>
						<a href="?view=<?= $active_tab ?>&category=<?= $c ?>&municipality=<?= $mun_filter ?>&search=<?= urlencode($search) ?>" 
						   class="category-link <?= ($cat_filter == $c) ? 'active' : '' ?>">
							<div class="d-flex align-items-center">
								<i class="fa-solid <?= $icon ?> category-icon"></i>
								<span class="category-name"><?= $c ?></span>
							</div>
							<?php if($current_count > 0): ?>
								<span class="category-count"><?= $current_count ?></span>
							<?php else: ?>
								<span class="category-count text-muted opacity-50">0</span>
							<?php endif; ?>
						</a>
						<?php endforeach; ?>
					</div>
				</div>

                <a href="market_preview.php" class="btn btn-sm btn-outline-danger w-100 rounded-pill mt-3">Clear All Filters</a>
            </div>
        </div>

        <div class="col-lg-9">
            <ul class="nav nav-pills nav-fill mb-4 bg-white p-1 rounded-pill shadow-sm border">
                <li class="nav-item">
                    <a class="nav-link rounded-pill fw-bold <?= $active_tab == 'products' ? 'active bg-success' : 'text-dark' ?>" href="?view=products&category=<?= $cat_filter ?>&municipality=<?= $mun_filter ?>&search=<?= $search ?>">
                        <i class="fa-solid fa-basket-shopping me-2"></i>Farmer Products
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link rounded-pill fw-bold <?= $active_tab == 'needs' ? 'active bg-info text-white' : 'text-dark' ?>" href="?view=needs&category=<?= $cat_filter ?>&municipality=<?= $mun_filter ?>&search=<?= $search ?>">
                        <i class="fa-solid fa-hand-holding-heart me-2"></i>Market Needs
                    </a>
                </li>
            </ul>

            <?php if($active_tab == 'products'): ?>
                <div class="row g-3">
                    <?php if($farmer_products): foreach($farmer_products as $row): 
                        $img = str_replace('../', '', $row['image_path']);
                    ?>
                    <div class="col-6 col-md-4 col-lg-4">
                        <div class="card h-100 border-0 shadow-sm product-card rounded-4 overflow-hidden">
                            <div class="position-relative">
                                <img src="<?= $img ?>" class="card-img-top" style="height: 160px; object-fit: cover;" onerror="this.src='assets/uploads/market/default.jpg'">
                                <div class="position-absolute bottom-0 start-0 w-100 p-2 bg-dark bg-opacity-50">
                                    <small class="text-white"><i class="fa-solid fa-location-dot me-1 text-warning"></i> <?= $row['farmer_municipality'] ?></small>
                                </div>
                            </div>
                            <div class="card-body p-2 p-md-3">
                                <h6 class="text-dark fw-bold mb-1 text-truncate"><?= htmlspecialchars($row['item_name']) ?></h6>
                                <div class="text-success fw-bold h5 mb-2">
                                    ₱<?= number_format($row['price'], 2) ?>
                                    <small class="text-muted fw-normal fs-6">/<?= $row['unit'] ?></small>
                                </div>
                                <button onclick="viewDetails()" class="btn btn-success btn-sm w-100 rounded-pill shadow-sm">Details</button>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; else: ?>
                        <div class="col-12 text-center py-5"><p class="text-muted">No products found in this category.</p></div>
                    <?php endif; ?>
                </div>

            <?php else: ?>
                <div class="row g-3">
                    <?php if($buyer_posts): foreach($buyer_posts as $post): ?>
                    <div class="col-12">
                        <div class="card border-0 shadow-sm rounded-4 p-3 buyer-card">
                            <div class="d-flex justify-content-between align-items-center">
                                <div class="d-flex align-items-center">
                                    <div class="bg-info bg-opacity-10 text-info rounded-circle p-3 me-3 d-none d-md-block">
                                        <i class="fa-solid fa-bullhorn fa-lg"></i>
                                    </div>
                                    <div>
                                        <h6 class="fw-bold mb-0"><?= htmlspecialchars($post['commodity_name']) ?></h6>
                                        <small class="text-muted"><?= $post['category'] ?> • Needed: <b><?= $post['quantity_needed'] ?> <?= $post['preferred_unit'] ?></b></small>
                                    </div>
                                </div>
                                <div class="text-end">
                                    <div class="text-success fw-bold small">Budget</div>
                                    <div class="fw-bold">
										<?php 
										if (strpos($post['budget_range'], '-') !== false) {
											// Kapag may dash (Range)
											$ranges = explode('-', $post['budget_range']);
											echo "₱" . number_format((float)$ranges[0], 2) . " - ₱" . number_format((float)$ranges[1], 2);
										} else {
											// Kapag single number lang
											echo "₱" . number_format((float)$post['budget_range'], 2);
										}
										?>
									</div>
                                    <button onclick="viewDetails()" class="btn btn-info btn-sm text-white rounded-pill px-3 mt-1 shadow-sm">Contact</button>
                                </div>
                            </div>
                            <div class="mt-2 pt-2 border-top d-flex justify-content-between small">
                                <span class="text-muted"><i class="fa-solid fa-location-dot me-1 text-danger"></i> <?= $post['municipality'] ?></span>
                                <span class="text-muted"><i class="fa-solid fa-clock me-1"></i> <?= date('M d', strtotime($post['created_at'])) ?></span>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; else: ?>
                        <div class="col-12 text-center py-5"><p class="text-muted">No buyer requests found at the moment.</p></div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
    body { background-color: #f5f5f5; }
    .product-card { transition: all 0.2s ease; border: 1px solid transparent; }
    .product-card:hover { border-color: #2e7d32; transform: translateY(-3px); box-shadow: 0 5px 15px rgba(0,0,0,0.1) !important; }
    .buyer-card { border-left: 5px solid #0dcaf0; transition: transform 0.2s; }
    .buyer-card:hover { transform: translateX(5px); }
    .nav-pills .nav-link { transition: all 0.3s; }
    .text-truncate { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    @media (max-width: 576px) { .h5 { font-size: 1rem; } }
</style>

<script>
function viewDetails() {
    Swal.fire({
        title: 'Sign-in Required',
        text: 'Para maka-contact sa farmer o buyer, kailangan mong mag-login sa CarabaoHub.',
        icon: 'info',
        showCancelButton: true,
        confirmButtonText: 'Login Now',
        confirmButtonColor: '#2e7d32',
        cancelButtonText: 'Later'
    }).then((result) => {
        if (result.isConfirmed) window.location.href = 'auth/login.php';
    });
}
</script>

<?php include('includes/footer.php'); ?>