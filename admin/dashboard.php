<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/db_connect.php'; 
checkRole(['Admin']); 

/** * PROVINCIAL DATA AGGREGATION - FINAL SYNCED VERSION
 */

// 1. Core Users & Registry Metrics
// Dito natin bibilangin ang totoong record mula sa farmers registry table
$farmer_count = $pdo->query("SELECT COUNT(*) FROM farmers")->fetchColumn();

// Bilang ng system users na may role na AEW
$aew_count = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'AEW'")->fetchColumn();

// Total Farm Land base sa area_size ng bawat farmer
$total_farm_land = $pdo->query("SELECT SUM(area_size) FROM farmers")->fetchColumn();

// 2. Agricultural Metrics & Damage Cost
$crop_stats = $pdo->query("SELECT 
    SUM(area_planted) as total_area, 
    SUM(CASE WHEN status = 'Standing' THEN area_planted ELSE 0 END) as standing_crops,
    SUM(CASE WHEN status = 'Damaged' THEN area_planted ELSE 0 END) as damaged_area,
    -- Computation: Cost * (Percent / 100) para makuha ang nawalang halaga
    SUM(CASE WHEN status = 'Damaged' THEN (land_preparation_cost * (damage_percent / 100)) ELSE 0 END) as total_damage_cost
    FROM crop_monitorings")->fetch();

// 3. Livestock & Fisheries (Production)
$production_stats = $pdo->query("SELECT 
    SUM(CASE WHEN category = 'Livestock' THEN (initial_qty - dead_qty - transferred_qty) ELSE 0 END) as total_livestock,
    SUM(CASE WHEN category = 'Fisheries' THEN (initial_qty - dead_qty - transferred_qty) ELSE 0 END) as total_fisheries 
    FROM production_monitoring 
    WHERE status = 'Active'")->fetch();

// 4. Market Intelligence (Marketplace vs Buyer Leads) - Using 'budget_range'
$market_val = $pdo->query("SELECT SUM(price * quantity) as total FROM marketplace WHERE status = 'Available'")->fetchColumn();
$buyer_needs = $pdo->query("SELECT SUM(budget_range) as total FROM buyer_leads WHERE status = 'Open'")->fetchColumn();

// 5. Demographics (Using 'category' and 'gender' from farmers table)
$gender_data = $pdo->query("SELECT gender, COUNT(*) as count FROM farmers WHERE gender IS NOT NULL GROUP BY gender")->fetchAll(PDO::FETCH_KEY_PAIR);
$farmer_types = $pdo->query("SELECT category, COUNT(*) as count FROM farmers GROUP BY category")->fetchAll(PDO::FETCH_KEY_PAIR);

// 6. Top 5 Crops by Area (Using JOIN with crop_library)
$top_crops = $pdo->query("SELECT cl.crop_name, SUM(cm.area_planted) as total_area 
                          FROM crop_monitorings cm
                          JOIN crop_library cl ON cm.crop_id = cl.id
                          GROUP BY cl.crop_name 
                          ORDER BY total_area DESC LIMIT 5")->fetchAll(PDO::FETCH_KEY_PAIR);

// 7. Municipality Distribution
$muni_dist = $pdo->query("SELECT municipality, COUNT(*) as count FROM farmers GROUP BY municipality ORDER BY count DESC")->fetchAll(PDO::FETCH_KEY_PAIR);

// 8. Market Analysis: Top 5 (Marketplace vs Buyer Needs)
// FIXED: Ginamit ang 'item_name' mula sa marketplace table
$top_market_items = $pdo->query("SELECT item_name, SUM(price * quantity) as total_val 
                                 FROM marketplace 
                                 WHERE status = 'Available' 
                                 GROUP BY item_name 
                                 ORDER BY total_val DESC LIMIT 5")->fetchAll(PDO::FETCH_KEY_PAIR);

// FIXED: Ginamit ang 'commodity_name' at 'budget_range' mula sa buyer_leads table
$top_buyer_items = $pdo->query("SELECT commodity_name, SUM(budget_range) as total_budget 
                                FROM buyer_leads 
                                WHERE status = 'Open' 
                                GROUP BY commodity_name 
                                ORDER BY total_budget DESC LIMIT 5")->fetchAll(PDO::FETCH_KEY_PAIR);
// Bilang ng lahat ng posted products sa marketplace
$total_products = $pdo->query("SELECT COUNT(*) FROM marketplace")->fetchColumn();

// Bilang ng lahat ng posted leads/needs sa buyer_leads
$total_demands = $pdo->query("SELECT COUNT(*) FROM buyer_leads")->fetchColumn();

// Bilang ng lahat ng rehistradong users sa system (Farmers, AEWs, Admins)
$total_system_users = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();

// 1. Kuhanin ang sukat ng Database
$db_name = 'carabaohub'; // SIGURADUHIN NA TAMA ITO (Check your DB Name)
$db_size = 0; // Default value para hindi mag-null

try {
    $db_size_query = $pdo->prepare("
        SELECT SUM(data_length + index_length) / 1024 AS size_kb 
        FROM information_schema.TABLES 
        WHERE table_schema = ?
    ");
    $db_size_query->execute([$db_name]);
    $result = $db_size_query->fetchColumn();
    
    // Kung walang nakuha (null), gawin nating 0
    $db_size = $result ?? 0; 
} catch (PDOException $e) {
    $db_size = 0; // Backup fallback
}
// Bilangin ang lahat ng tables sa carabaohub database
$table_count = $pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = '$db_name'")->fetchColumn();

// Kuhanin ang Server Software (e.g. Apache/WAMP)
$server_software = $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown';

// Timezone status
$system_time = date('Y-m-d H:i:s');

// Kuhanin ang MySQL Version nang dynamic mula sa PDO connection
$mysql_version = $pdo->query("SELECT VERSION()")->fetchColumn();

// Kung sakaling mag-error o empty, lagyan natin ng fallback
if (!$mysql_version) {
    $mysql_version = "Unknown MySQL Version";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Command Center | CarabaoHub</title>
    <link rel="icon" type="image/png" href="../images/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body { background-color: #f3f4f6; font-family: 'Inter', sans-serif; }
        .main-content { margin-left: 280px; padding: 2.5rem; transition: all 0.3s; }
        .stat-card { border: none; border-radius: 1.25rem; transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); background: white; }
        .stat-card:hover { transform: translateY(-5px); box-shadow: 0 10px 25px rgba(0,0,0,0.05); }
        .icon-box { width: 48px; height: 48px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; }
        .card-title-sm { font-size: 0.65rem; font-weight: 800; letter-spacing: 0.5px; }
        .bg-gradient-green { background: linear-gradient(135deg, #2e7d32 0%, #1b5e20 100%) !important; }
    </style>
</head>
<body>

<?php include __DIR__ . '/admin_sidebar.php'; ?>

<div class="main-content">
    <div class="mb-5">
        <div class="d-flex justify-content-between align-items-end">
            <div class="d-flex align-items-center gap-3">
                <div class="d-flex align-items-center justify-content-center rounded-3 shadow-sm bg-gradient-green" style="width: 55px; height: 55px;">
                    <i class="fa-solid fa-shield-halved text-white fs-4"></i>
                </div>
                <div>
                    <h2 class="fw-bold text-dark mb-0">Provincial Command Center</h2>
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 rounded-pill px-2" style="font-size: 0.7rem;">
                            <i class="fa-solid fa-tower-broadcast fa-beat-flash me-1"></i> LIVE OVERSIGHT
                        </span>
                        <p class="text-muted mb-0 small">Marinduque Agricultural Resource Management System</p>
                    </div>
                </div>
            </div>
            <div class="bg-white px-3 py-2 rounded-pill shadow-sm border border-light d-none d-md-flex align-items-center">
                <div class="bg-success rounded-circle me-2" style="width: 8px; height: 8px;"></div>
                <span class="fw-bold text-dark small text-uppercase"><?php echo $_SESSION['user_name']; ?> (Admin)</span>
            </div>
        </div>
        <hr class="mt-4 mb-0" style="height: 3px; border: none; background: linear-gradient(90deg, #2e7d32 0%, transparent 100%); opacity: 0.2;">
    </div>

    <div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card stat-card shadow-sm p-3 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <span class="text-muted card-title-sm text-uppercase">Total Farmers</span>
                    <h3 class="fw-bold mb-0 mt-1"><?= number_format($farmer_count) ?></h3>
                </div>
                <div class="icon-box bg-success-subtle text-success"><i class="fa-solid fa-users"></i></div>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card stat-card shadow-sm p-3 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <span class="text-muted card-title-sm text-uppercase">Total Farm Land</span>
                    <h3 class="fw-bold mb-0 mt-1"><?= number_format($total_farm_land, 3); ?> <small class="h6">ha</small></h3>
                </div>
                <div class="icon-box bg-info-subtle text-info"><i class="fa-solid fa-map-location-dot"></i></div>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card stat-card shadow-sm p-3 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <span class="text-muted card-title-sm text-uppercase">Standing Crops</span>
                    <h3 class="fw-bold mb-0 mt-1"><?= number_format($crop_stats['standing_crops'] ?? 0, 3) ?> <small class="h6">ha</small></h3>
                </div>
                <div class="icon-box bg-primary-subtle text-primary"><i class="fa-solid fa-seedling"></i></div>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card stat-card shadow-sm p-3 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <span class="text-muted card-title-sm text-uppercase">Damaged Area</span>
                    <h3 class="fw-bold mb-0 mt-1 text-danger"><?= number_format($crop_stats['damaged_area'] ?? 0, 3) ?> <small class="h6">ha</small></h3>
                </div>
                <div class="icon-box bg-danger-subtle text-danger"><i class="fa-solid fa-cloud-bolt"></i></div>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card stat-card shadow-sm p-3 h-100 border-start border-success border-3">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <span class="text-muted card-title-sm text-uppercase">Market Products</span>
                    <h3 class="fw-bold mb-0 mt-1"><?= number_format($total_products) ?></h3>
                    <small class="text-muted" style="font-size: 0.7rem;">Active Listings</small>
                </div>
                <div class="icon-box bg-success-subtle text-success"><i class="fa-solid fa-basket-shopping"></i></div>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card stat-card shadow-sm p-3 h-100 border-start border-primary border-3">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <span class="text-muted card-title-sm text-uppercase">Buyer Leads</span>
                    <h3 class="fw-bold mb-0 mt-1"><?= number_format($total_demands) ?></h3>
                    <small class="text-muted" style="font-size: 0.7rem;">Market Demands</small>
                </div>
                <div class="icon-box bg-primary-subtle text-primary"><i class="fa-solid fa-hand-holding-heart"></i></div>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card stat-card shadow-sm p-3 h-100 border-start border-info border-3">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <span class="text-muted card-title-sm text-uppercase">System Users</span>
                    <h3 class="fw-bold mb-0 mt-1"><?= number_format($total_system_users) ?></h3>
                    <small class="text-muted" style="font-size: 0.7rem;">Total Accounts</small>
                </div>
                <div class="icon-box bg-info-subtle text-info"><i class="fa-solid fa-user-gear"></i></div>
            </div>
        </div>
    </div>
	
	<div class="col-md-3">
		<div class="card stat-card shadow-sm p-3 h-100 border-start border-danger border-3">
			<div class="d-flex justify-content-between align-items-start">
				<div>
					<span class="text-muted card-title-sm text-uppercase">Damage Value</span>
					<h3 class="fw-bold mb-0 mt-1 text-danger">
						₱ <?= number_format($crop_stats['total_damage_cost'] ?? 0, 2) ?>
					</h3>
					<small class="text-muted" style="font-size: 0.7rem;">Estimated Loss</small>
				</div>
				<div class="icon-box bg-danger-subtle text-danger">
					<i class="fa-solid fa-file-invoice-dollar"></i>
				</div>
			</div>
		</div>
	</div>
	
    <div class="row g-3 mb-5">
		<div class="col-md-3">
			<div class="card stat-card shadow-sm p-3 border-start border-success border-4 h-100">
				<span class="text-muted card-title-sm text-uppercase">Marketplace Value</span>
				<h4 class="fw-bold text-success mb-0">₱ <?= number_format($market_val ?? 0, 2) ?></h4>
				<small class="text-muted" style="font-size: 0.7rem;">Active Supply Value</small>
			</div>
		</div>

		<div class="col-md-3">
			<div class="card stat-card shadow-sm p-3 border-start border-primary border-4 h-100">
				<span class="text-muted card-title-sm text-uppercase">Buyer Needs Value</span>
				<h4 class="fw-bold text-primary mb-0">₱ <?= number_format($buyer_needs ?? 0, 2) ?></h4>
				<small class="text-muted" style="font-size: 0.7rem;">Total Market Demand</small>
			</div>
		</div>

		<div class="col-md-3">
			<div class="card stat-card shadow-sm p-3 border-start border-info border-4 h-100">
				<span class="text-muted card-title-sm text-uppercase">Fisheries Population</span>
				<h4 class="fw-bold text-info mb-0"><?= number_format($production_stats['total_fisheries'] ?? 0) ?> <small class="h6" style="font-size: 0.7rem;">units</small></h4>
				<small class="text-muted" style="font-size: 0.7rem;">Current Active Stocks</small>
			</div>
		</div>

		<div class="col-md-3">
			<div class="card stat-card shadow-sm p-3 border-start border-warning border-4 h-100">
				<span class="text-muted card-title-sm text-uppercase">Livestock Population</span>
				<h4 class="fw-bold text-warning mb-0"><?= number_format($production_stats['total_livestock'] ?? 0) ?> <small class="h6" style="font-size: 0.7rem;">heads</small></h4>
				<small class="text-muted" style="font-size: 0.7rem;">Active Production</small>
			</div>
		</div>
	</div>
	
	<div class="row mb-2 mt-n3"> <div class="col-12 d-flex justify-content-between align-items-center">
        <div>
            <h5 class="fw-bold mb-0 text-dark">Analytical Insights</h5>
            <p class="text-muted small mb-0">Real-time data distribution across the province</p>
        </div>
        <div class="text-end">
            <span class="badge bg-white shadow-sm text-dark p-2 border">
                <i class="fa-solid fa-calendar-day me-1 text-primary"></i> 
                As of <?= date('F d, Y') ?>
            </span>
        </div>
    </div>
	</div>
	<hr class="my-3 opacity-25">

    <div class="row g-4 mb-5">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm p-4 rounded-4">
                <h6 class="fw-bold mb-4 text-dark text-uppercase"><i class="fa-solid fa-chart-bar me-2 text-success"></i> Top 5 Crops (by Area)</h6>
                <canvas id="cropAreaChart" height="250"></canvas>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm p-4 rounded-4">
                <h6 class="fw-bold mb-4 text-dark text-uppercase"><i class="fa-solid fa-map-location-dot me-2 text-primary"></i> Farmer Distribution by Town</h6>
                <canvas id="muniChart" height="250"></canvas>
            </div>
        </div>
    </div>
	
	<div class="row mb-2 mt-n3"> <div class="col-12 d-flex justify-content-between align-items-center">
        <div>
            <h5 class="fw-bold mb-0 text-dark">Data Visualization</h5>
			<p class="text-muted small mb-0">Strategic overview and agricultural trends analysis</p>
        </div>
    </div>
	</div>
	<hr class="my-3 opacity-25">

    <div class="row g-4 mb-5">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm p-4 rounded-4">
                <h6 class="fw-bold mb-4 text-dark text-uppercase">Farmer Types</h6>
                <canvas id="typeChart" height="200"></canvas>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm p-4 rounded-4 text-center">
                <h6 class="fw-bold mb-4 text-dark text-uppercase">Gender Profile</h6>
                <canvas id="genderChart" height="200"></canvas>
            </div>
        </div>
        <div class="col-md-4">
			<div class="card border-0 shadow-sm p-4 rounded-4 bg-gradient-green text-white h-100 shadow">
				<h6 class="fw-bold text-uppercase mb-4">System Health</h6>
				
				<div class="d-flex justify-content-between mb-3 border-bottom border-white border-opacity-10 pb-2">
					<span>AEWs Active</span> <span class="fw-bold"><?= number_format($aew_count) ?></span>
				</div>
				
				<div class="d-flex justify-content-between mb-3 border-bottom border-white border-opacity-10 pb-2">
					<span>DB Size</span> 
					<span class="fw-bold"><?= number_format($db_size, 2) ?> KiB</span>
				</div>

				<div class="d-flex justify-content-between mb-3 border-bottom border-white border-opacity-10 pb-2">
					<span>GIS Layers</span> <span class="badge bg-white text-success">3 Active</span>
				</div>

				<div class="mt-4 pt-2">
					<button class="btn btn-sm btn-light w-100 rounded-pill fw-bold" data-bs-toggle="modal" data-bs-target="#fullHealthModal">
						Full Details
					</button>
				</div>
			</div>
		</div>
    </div>
</div>

<div class="modal fade" id="fullHealthModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 bg-success text-white p-4 rounded-top-4">
                <h5 class="modal-title fw-bold">
                    <i class="fa-solid fa-microchip me-2"></i>System Infrastructure
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            
            <div class="modal-body p-4">
                <div class="mb-4">
                    <label class="small text-muted fw-bold text-uppercase mb-2 d-block" style="letter-spacing: 1px;">Core Environment</label>
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0 bg-transparent">
                            <span class="text-secondary"><i class="fa-brands fa-php me-2"></i>PHP Version</span>
                            <span class="fw-bold text-dark"><?= phpversion() ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0 bg-transparent">
							<span class="text-secondary"><i class="fa-solid fa-database me-2"></i>MySQL Version</span>
							<span class="fw-bold text-dark">
								<?= $mysql_version ?? 'N/A' ?> 
								<i class="fa-solid fa-circle-check text-success ms-1" style="font-size: 0.6rem;"></i>
							</span>
						</li>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0 bg-transparent">
                            <span class="text-secondary"><i class="fa-solid fa-server me-2"></i>Web Server</span>
                            <span class="fw-bold text-dark" style="font-size: 0.85rem;"><?= explode(' ', $server_software)[0] ?></span>
                        </li>
                    </ul>
                </div>

                <div class="mb-2">
                    <label class="small text-muted fw-bold text-uppercase mb-2 d-block" style="letter-spacing: 1px;">Database Analytics</label>
                    <div class="row g-2">
                        <div class="col-6">
                            <div class="p-3 border rounded-3 bg-light">
                                <small class="text-muted d-block">Active Tables</small>
                                <span class="fw-bold h5 mb-0"><?= $table_count ?></span>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-3 border rounded-3 bg-light">
                                <small class="text-muted d-block">Storage Engine</small>
                                <span class="fw-bold h5 mb-0 text-success">InnoDB</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-4 p-3 bg-success-subtle rounded-3 border border-success border-opacity-10">
                    <div class="d-flex align-items-center">
                        <div class="spinner-grow spinner-grow-sm text-success me-2" role="status"></div>
                        <small class="fw-bold text-success">System is running optimally</small>
                    </div>
                    <p class="mb-0 text-muted mt-1" style="font-size: 0.75rem;">
                        <i class="fa-solid fa-clock me-1"></i> Local Server Time: <?= $system_time ?>
                    </p>
                </div>
            </div>

            <div class="modal-footer border-0 p-4 pt-0">
                <button type="button" class="btn btn-light w-100 rounded-pill fw-bold" data-bs-dismiss="modal">Close Diagnostic</button>
            </div>
        </div>
    </div>
</div>

<script>
    // 1. Top 5 Crops Chart (Horizontal Bar)
    new Chart(document.getElementById('cropAreaChart'), {
        type: 'bar',
        data: {
            labels: <?= json_encode(array_keys($top_crops)) ?>,
            datasets: [{
                label: 'Area (Hectares)',
                data: <?= json_encode(array_values($top_crops)) ?>,
                backgroundColor: '#2e7d32',
                borderRadius: 8
            }]
        },
        options: { indexAxis: 'y', plugins: { legend: { display: false } } }
    });

    // 2. Municipality Distribution (Doughnut)
    new Chart(document.getElementById('muniChart'), {
        type: 'line',
        data: {
            labels: <?= json_encode(array_keys($muni_dist)) ?>,
            datasets: [{
                label: 'Farmers Count',
                data: <?= json_encode(array_values($muni_dist)) ?>,
                borderColor: '#1b5e20',
                tension: 0.4,
                fill: true,
                backgroundColor: 'rgba(46, 125, 50, 0.1)'
            }]
        }
    });

    // 3. Farmer Type (Doughnut)
    new Chart(document.getElementById('typeChart'), {
        type: 'doughnut',
        data: {
            labels: <?= json_encode(array_keys($farmer_types)) ?>,
            datasets: [{
                data: <?= json_encode(array_values($farmer_types)) ?>,
                backgroundColor: ['#2e7d32', '#1b5e20', '#4caf50', '#81c784']
            }]
        },
        options: { cutout: '70%', plugins: { legend: { position: 'bottom' } } }
    });

    // 4. Gender (Pie)
    new Chart(document.getElementById('genderChart'), {
        type: 'pie',
        data: {
            labels: <?= json_encode(array_keys($gender_data)) ?>,
            datasets: [{
                data: <?= json_encode(array_values($gender_data)) ?>,
                backgroundColor: ['#3b82f6', '#ec4899']
            }]
        },
        options: { plugins: { legend: { position: 'bottom' } } }
    });
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>