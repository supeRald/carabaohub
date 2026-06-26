<?php
session_start();
require_once '../config/db_connect.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'AEW') {
    header("Location: ../auth/login.php");
    exit;
}

$municipality = $_SESSION['municipality'];

try {
    // 1. GENERAL STATS (Stakeholders & Total Area)
    $stmt = $pdo->prepare("SELECT COUNT(*) as total_farmers, SUM(area_size) as total_area FROM farmers WHERE municipality = ?");
    $stmt->execute([$municipality]);
    $stats = $stmt->fetch();

    // 2. SECTOR BREAKDOWN
    $stmt = $pdo->prepare("SELECT category, COUNT(*) as count FROM farmers WHERE municipality = ? GROUP BY category");
    $stmt->execute([$municipality]);
    $sectors = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

    // 3. MONITORING DATA (Standing vs Damaged from crop_monitorings)
    $stmt = $pdo->prepare("SELECT cm.status, SUM(cm.area_planted) as total_ha 
                           FROM crop_monitorings cm
                           JOIN farmers f ON cm.farmer_id = f.id
                           WHERE f.municipality = ?
                           GROUP BY cm.status");
    $stmt->execute([$municipality]);
    $monitoring_stats = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

    // 4. DAMAGE CAUSE DATA (Para sa Pie Chart)
    $stmt = $pdo->prepare("SELECT cm.damage_cause, COUNT(*) as count
                           FROM crop_monitorings cm
                           JOIN farmers f ON cm.farmer_id = f.id
                           WHERE f.municipality = ? AND cm.status = 'Damaged' AND cm.damage_cause IS NOT NULL
                           GROUP BY cm.damage_cause");
    $stmt->execute([$municipality]);
    $damage_causes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 5. BARANGAY DISTRIBUTION
    $stmt = $pdo->prepare("SELECT barangay, COUNT(*) as count FROM farmers WHERE municipality = ? GROUP BY barangay ORDER BY count DESC LIMIT 8");
    $stmt->execute([$municipality]);
    $brgy_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AEW Command Center | CarabaoHub</title>
	<link rel="icon" type="image/png" href="../images/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body { background: #f8fafc; font-family: 'Inter', sans-serif; }
        .main-content { margin-left: 280px; padding: 2.5rem; transition: all 0.3s; }
        
        /* Flexbox for equal height cards */
        .row-flex { display: flex; flex-wrap: wrap; }
        .col-flex { display: flex; flex-direction: column; }
        .col-flex .card { flex: 1; }

        .card { border: none; border-radius: 1.25rem; box-shadow: 0 10px 15px -3px rgba(0,0,0,0.05); }
        .bg-indigo-card { background: linear-gradient(135deg, #6366f1 0%, #4338ca 100%); color: white; }
        .stat-icon { width: 48px; height: 48px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.25rem; }
        
        .chart-wrapper { position: relative; height: 300px; width: 100%; }

        @media (max-width: 992px) { .main-content { margin-left: 0; padding: 1.5rem; } }
    </style>
</head>
<body>

<?php include('aew_sidebar.php'); ?>

<div class="main-content">
    <div class="d-flex justify-content-between align-items-center mb-5">
    <div class="d-flex align-items-center">
		<div class="bg-success shadow-sm d-flex align-items-center justify-content-center rounded-3 me-3" style="width: 45px; height: 45px; min-width: 45px;">
			<i class="fa-solid fa-chart-pie text-white fs-5"></i>
		</div>
		<div>
			<h2 class="fw-bold text-dark mb-0" style="letter-spacing: -0.5px;">Agricultural Command Center</h2>
			<p class="text-muted mb-0 small">
				<i class="fa-solid fa-location-dot me-1"></i> 
				Analytics Dashboard for <span class="text-primary fw-semibold"><?= htmlspecialchars($municipality); ?></span>
			</p>
		</div>
	</div>

    <div class="bg-white px-4 py-2 rounded-pill shadow-sm border border-light d-none d-md-block">
        <span class="text-muted small fw-bold text-uppercase tracking-wider">
            <i class="fa-solid fa-calendar-day text-success me-2"></i> <?= date('F d, Y'); ?>
        </span>
    </div>
</div>

    <div class="row g-4 mb-5 row-flex">
        <div class="col-md-3 col-flex">
            <div class="card p-4 border-bottom border-primary border-5">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="stat-icon bg-primary bg-opacity-10 text-primary"><i class="fa-solid fa-users"></i></div>
                    <small class="fw-bold text-muted text-uppercase">Stakeholders</small>
                </div>
                <h2 class="fw-bold mb-0"><?= number_format($stats['total_farmers'] ?? 0) ?></h2>
            </div>
        </div>
        <div class="col-md-3 col-flex">
            <div class="card p-4 border-bottom border-success border-5">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="stat-icon bg-success bg-opacity-10 text-success"><i class="fa-solid fa-seedling"></i></div>
                    <small class="fw-bold text-muted text-uppercase">Standing Crops</small>
                </div>
                <h3 class="fw-bold mb-0"><?= number_format($monitoring_stats['Standing'] ?? 0, 2) ?></h3>
                <small class="text-muted">Total Hectares (Ha)</small>
            </div>
        </div>
        <div class="col-md-3 col-flex">
            <div class="card p-4 border-bottom border-danger border-5">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="stat-icon bg-danger bg-opacity-10 text-danger"><i class="fa-solid fa-cloud-showers-heavy"></i></div>
                    <small class="fw-bold text-muted text-uppercase">Damaged Area</small>
                </div>
                <h3 class="fw-bold mb-0 text-danger"><?= number_format($monitoring_stats['Damaged'] ?? 0, 2) ?></h3>
                <small class="text-muted">Total Hectares (Ha)</small>
            </div>
        </div>
        <div class="col-md-3 col-flex">
            <div class="card p-4 bg-indigo-card shadow-lg border-0">
                <div class="d-flex align-items-center gap-3 mb-3 text-white-50">
                    <i class="fa-solid fa-chart-line fs-4"></i>
                    <small class="fw-bold text-white">TOTAL FARMLAND</small>
                </div>
                <h2 class="fw-bold mb-0"><?= number_format($stats['total_area'] ?? 0, 2) ?></h2>
                <small class="opacity-75">Hectares Managed</small>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-5 row-flex">
        <div class="col-lg-7 col-flex">
            <div class="card p-4 bg-white border-0">
                <h6 class="fw-bold mb-4 text-muted text-uppercase small">Farmer Density by Barangay</h6>
                <div class="chart-wrapper">
                    <canvas id="brgyChart"></canvas>
                </div>
            </div>
        </div>
        <div class="col-lg-5 col-flex">
            <div class="card p-4 bg-white border-0">
                <h6 class="fw-bold mb-4 text-muted text-uppercase small">Sector Distribution</h6>
                <div class="chart-wrapper">
                    <canvas id="sectorChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-5 row-flex">
        <div class="col-lg-5 col-flex">
            <div class="card p-4 bg-white border-0">
                <h6 class="fw-bold mb-4 text-muted text-uppercase small">Damage Causes Distribution</h6>
                <div class="chart-wrapper">
                    <canvas id="damageCauseChart"></canvas>
                </div>
            </div>
        </div>
        <div class="col-lg-7 col-flex">
            <div class="card p-4 bg-white border-0">
                <h6 class="fw-bold mb-4 text-muted text-uppercase small">Monitoring Status (Ha)</h6>
                <div class="chart-wrapper">
                    <canvas id="monitoringChart"></canvas>
                </div>
            </div>
        </div>
    </div>

</div>

<script>
    Chart.defaults.font.family = "'Inter', sans-serif";
    Chart.defaults.color = '#64748b';

    // 1. Barangay Chart
    const brgyCtx = document.getElementById('brgyChart').getContext('2d');
    new Chart(brgyCtx, {
        type: 'bar',
        data: {
            labels: [<?php foreach($brgy_data as $b) echo "'".$b['barangay']."',"; ?>],
            datasets: [{
                label: 'Farmers',
                data: [<?php foreach($brgy_data as $b) echo $b['count'].","; ?>],
                backgroundColor: '#6366f1',
                borderRadius: 8
            }]
        },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
    });

    // 2. Sector Doughnut (Detailed)
    const sectorCtx = document.getElementById('sectorChart').getContext('2d');
    new Chart(sectorCtx, {
        type: 'doughnut',
        data: {
            labels: ['Crops', 'Livestock', 'Fisheries'],
            datasets: [{
                data: [
                    <?= $sectors['Farmer'] ?? 0 ?>, 
                    <?= $sectors['Livestock'] ?? 0 ?>, 
                    <?= $sectors['Fisherfolk'] ?? 0 ?>
                ],
                backgroundColor: ['#10b981', '#f59e0b', '#3b82f6'],
                hoverOffset: 20,
                borderWidth: 0
            }]
        },
        options: {
            cutout: '70%',
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom', labels: { usePointStyle: true, padding: 25 } }
            }
        }
    });

    // 3. Damage Cause Pie Chart
    const dmgCtx = document.getElementById('damageCauseChart').getContext('2d');
    new Chart(dmgCtx, {
        type: 'pie',
        data: {
            labels: [<?php foreach($damage_causes as $d) echo "'".$d['damage_cause']."',"; ?>],
            datasets: [{
                data: [<?php foreach($damage_causes as $d) echo $d['count'].","; ?>],
                backgroundColor: ['#ef4444', '#f97316', '#8b5cf6', '#06b6d4'],
                borderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, padding: 20 } } }
        }
    });

    // 4. Monitoring Status (Horizontal Bar)
    const monCtx = document.getElementById('monitoringChart').getContext('2d');
    new Chart(monCtx, {
        type: 'bar',
        data: {
            labels: ['Standing', 'Damaged'],
            datasets: [{
                data: [<?= $monitoring_stats['Standing'] ?? 0 ?>, <?= $monitoring_stats['Damaged'] ?? 0 ?>],
                backgroundColor: ['#10b981', '#ef4444'],
                borderRadius: 8
            }]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } }
        }
    });
</script>

</body>
</html>