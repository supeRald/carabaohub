<?php
// Siguraduhin na may session na
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Kunin ang info mula sa Session (dito manggagaling ang role at municipality)
$userRole = $_SESSION['role'] ?? '';
$userMuni = $_SESSION['municipality'] ?? '';

// --- COUNT PENDING REQUESTS ---
try {
    // Kung Admin, lahat ng Pending. Kung AEW, yung sa municipality lang niya.
    if ($userRole === 'Admin') {
        $countQuery = "SELECT COUNT(*) FROM account_requests WHERE status = 'Pending'";
        $stmtCount = $pdo->prepare($countQuery);
        $stmtCount->execute();
    } else {
        $countQuery = "SELECT COUNT(*) FROM account_requests WHERE status = 'Pending' AND municipality = :muni";
        $stmtCount = $pdo->prepare($countQuery);
        $stmtCount->execute([':muni' => $userMuni]);
    }
    
    $pendingCount = $stmtCount->fetchColumn();
} catch (PDOException $e) {
    $pendingCount = 0; // Safe fallback
}
?>
<style>
/* PREMIUM SIDEBAR STYLING */
.sidebar-nav {
    padding: 10px;
}

.sidebar-header {
    text-uppercase;
    font-weight: 800;
    font-size: 0.65rem;
    color: #4b5563;
    letter-spacing: 1px;
    padding: 0 1rem;
    margin-bottom: 0.5rem;
}

.nav-link {
    color: #9ca3af !important;
    padding: 0.8rem 1rem;
    display: flex;
    align-items: center;
    text-decoration: none;
    border-radius: 10px;
    transition: all 0.2s ease;
    font-weight: 500;
    margin-bottom: 2px;
}

.nav-link:hover {
    background-color: rgba(46, 125, 50, 0.05);
    color: #2e7d32 !important;
}

.nav-link.active {
    background: linear-gradient(135deg, #2e7d32 0%, #1b5e20 100%) !important;
    color: white !important;
    box-shadow: 0 4px 12px rgba(46, 125, 50, 0.2);
}

.nav-icon {
    width: 25px;
    font-size: 1.1rem;
}

/* Sub-menu Styling */
.sub-menu {
    padding-left: 1rem;
    margin-left: 1.2rem;
    border-left: 2px solid rgba(46, 125, 50, 0.1);
}

.sub-link {
    font-size: 0.85rem !important;
    padding: 0.6rem 1rem !important;
}

.sub-link.active {
    background: rgba(46, 125, 50, 0.1) !important;
    color: #2e7d32 !important;
    box-shadow: none !important;
}

.sub-icon {
    width: 20px;
}

/* Arrow Animation */
.dropdown-arrow {
    font-size: 0.7rem;
    transition: transform 0.3s ease;
    opacity: 0.5;
}

.nav-link:not(.collapsed) .dropdown-arrow {
    transform: rotate(180deg);
    opacity: 1;
}

.logout-link:hover {
    background-color: rgba(239, 68, 68, 0.05) !important;
    color: #ef4444 !important;
}
</style>
<div class="sidebar" style="width: 280px; height: 100vh; position: fixed; background: #111827; color: #9ca3af; padding: 1.5rem; z-index: 1000; overflow-y: auto;">
    <div class="px-3 mb-5">
        <div class="d-flex align-items-center mb-1">
            <img src="../images/logo.png" alt="Logo" height="40" class="me-2">
            <h4 class="mb-0 fw-bold text-white">CarabaoHub</h4>
        </div>
        <span class="badge bg-success bg-opacity-10 text-success text-uppercase" style="font-size: 0.7rem;">
            <i class="fa-solid fa-code me-1"></i> Admin Portal
        </span>
    </div>
    
    <nav class="nav flex-column sidebar-nav">
		<p class="sidebar-header">Main Menu</p>
		
		<a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : '' ?>" href="dashboard.php">
			<i class="fa-solid fa-gauge-high nav-icon"></i> Dashboard
		</a>

		<?php 
			$monitoringPages = ['farmers_list.php', 'crop_monitoring.php', 'production_monitoring.php'];
			$isMonitoringActive = in_array(basename($_SERVER['PHP_SELF']), $monitoringPages);
		?>
		<div class="nav-item">
			<a class="nav-link d-flex align-items-center justify-content-between <?= $isMonitoringActive ? '' : 'collapsed' ?>" 
			   data-bs-toggle="collapse" href="#monitoringDropdown" role="button" aria-expanded="<?= $isMonitoringActive ? 'true' : 'false' ?>">
				<span><i class="fa-solid fa-tractor nav-icon"></i> Registry & Monitoring</span>
				<i class="fa-solid fa-chevron-down dropdown-arrow"></i>
			</a>
			<div class="collapse <?= $isMonitoringActive ? 'show' : '' ?>" id="monitoringDropdown">
				<div class="sub-menu">
					<a class="nav-link sub-link <?= basename($_SERVER['PHP_SELF']) == 'farmers_list.php' ? 'active' : '' ?>" href="farmers_list.php">
						<i class="fa-solid fa-address-book sub-icon"></i> Farmers Directory
					</a>
					<a class="nav-link sub-link <?= basename($_SERVER['PHP_SELF']) == 'crop_monitoring.php' ? 'active' : '' ?>" href="crop_monitoring.php">
						<i class="fa-solid fa-seedling sub-icon"></i> Crop Monitoring
					</a>
					<a class="nav-link sub-link <?= basename($_SERVER['PHP_SELF']) == 'production_monitoring.php' ? 'active' : '' ?>" href="production_monitoring.php">
						<i class="fa-solid fa-fish-fins sub-icon"></i> Production Monitoring
					</a>
				</div>
			</div>
		</div>

		<a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'map_overview.php' ? 'active' : '' ?>" href="map_overview.php">
			<i class="fa-solid fa-map-location-dot nav-icon"></i> GIS Heatmap
		</a>
		
		<a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'manage_market.php' ? 'active' : '' ?>" href="manage_market.php">
			<i class="fa-solid fa-cart-shopping nav-icon"></i> Marketplace
		</a>
		
		<a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'manage_news.php' ? 'active' : '' ?>" href="manage_news.php">
			<i class="fa-solid fa-newspaper nav-icon"></i> News & Slider
		</a>

		<p class="sidebar-header mt-4">System</p>
		
		<?php 
			$systemPages = ['manage_users.php', 'account_requests.php', 'settings.php'];
			$isSystemActive = in_array(basename($_SERVER['PHP_SELF']), $systemPages);
		?>
		<div class="nav-item">
			<a class="nav-link d-flex align-items-center justify-content-between <?= $isSystemActive ? '' : 'collapsed' ?>" 
			   data-bs-toggle="collapse" href="#systemDropdown" role="button" aria-expanded="<?= $isSystemActive ? 'true' : 'false' ?>">
				<span><i class="fa-solid fa-screwdriver-wrench nav-icon"></i> Management</span>
				<i class="fa-solid fa-chevron-down dropdown-arrow"></i>
			</a>
			<div class="collapse <?= $isSystemActive ? 'show' : '' ?>" id="systemDropdown">
				<div class="sub-menu">
					<a class="nav-link sub-link <?= basename($_SERVER['PHP_SELF']) == 'manage_users.php' ? 'active' : '' ?>" href="manage_users.php">
						<i class="fa-solid fa-user-shield sub-icon"></i> User Roles & Access
					</a>
					
					<a class="nav-link sub-link <?= basename($_SERVER['PHP_SELF']) == 'account_requests.php' ? 'active' : '' ?>" href="account_requests.php">
						<div class="d-flex align-items-center w-100">
							<i class="fa-solid fa-user-plus sub-icon"></i> 
							<span class="flex-grow-1">Account Requests</span>
							<?php if (isset($pendingCount) && $pendingCount > 0): ?>
								<span class="badge rounded-pill bg-danger ms-auto" style="font-size: 0.6rem;">
									<?= $pendingCount ?>
								</span>
							<?php endif; ?>
						</div>
					</a>

					<a class="nav-link sub-link <?= basename($_SERVER['PHP_SELF']) == 'settings.php' ? 'active' : '' ?>" href="settings.php">
						<i class="fa-solid fa-gears sub-icon"></i> Settings
					</a>
				</div>
			</div>
		</div>

		<a class="nav-link text-danger mt-5 logout-link" href="../auth/logout.php">
			<i class="fa-solid fa-power-off nav-icon"></i> Logout
		</a>
	</nav>
</div>

<style>
    .nav-link:hover, .nav-link.active { background: #1f2937 !important; color: #fff !important; border-radius: 0.75rem; }
    .nav-link.active { border-left: 4px solid #10b981; }
</style>