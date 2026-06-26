<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$userRole = $_SESSION['role'] ?? '';
$userMuni = $_SESSION['municipality'] ?? '';

// COUNT PENDING REQUESTS (Role-based Filter)
try {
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
    $pendingCount = 0;
}

$current_page = basename($_SERVER['PHP_SELF']);
$is_settings_active = ($current_page == 'account_requests.php' || $current_page == 'settings.php');
?>

<div class="sidebar shadow" style="width: 280px; height: 100vh; position: fixed; background: #0f172a; color: #94a3b8; padding: 1.5rem; z-index: 1000; left: 0; top: 0; border-right: 1px solid rgba(255,255,255,0.05);">
    <div class="px-3 mb-5">
        <div class="d-flex align-items-center mb-2">
            <img src="../images/logo.png" alt="Logo" height="40" class="me-2 rounded-circle shadow-sm">
            <h4 class="mb-0 fw-bold text-white tracking-tight">CarabaoHub</h4>
        </div>
        <div class="ps-1">
            <span class="badge text-uppercase" style="background: rgba(16, 185, 129, 0.1); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.2); font-size: 0.65rem; letter-spacing: 0.5px;">
				<i class="fa-solid fa-user-tie me-1"></i> AEW: <?php echo htmlspecialchars($userMuni ?: 'User'); ?>
			</span>
        </div>
    </div>
    
    <nav class="nav flex-column gap-1">
        <p class="sidebar-label">Analytics</p>
        <a class="nav-link <?= $current_page == 'dashboard.php' ? 'active' : '' ?>" href="dashboard.php">
            <i class="fa-solid fa-chart-pie me-2"></i> Dashboard
        </a>

        <p class="sidebar-label mt-4">Management</p>
        <a class="nav-link <?= $current_page == 'farmers_directory.php' ? 'active' : '' ?>" href="farmers_directory.php">
            <i class="fa-solid fa-address-book me-2"></i> Farmer Directory
        </a>
        <a class="nav-link <?= $current_page == 'register_farmer.php' ? 'active' : '' ?>" href="register_farmer.php">
            <i class="fa-solid fa-user-plus me-2"></i> Register Farmer
        </a>

        <p class="sidebar-label mt-4">Field Operations</p>
        <a class="nav-link <?= $current_page == 'crop_monitoring.php' ? 'active' : '' ?>" href="crop_monitoring.php">
            <i class="fa-solid fa-seedling me-2"></i> Standing Crops
        </a>
        <a class="nav-link <?= $current_page == 'production_monitoring.php' ? 'active' : '' ?>" href="production_monitoring.php">
            <i class="fa-solid fa-boxes-stacked me-2"></i> Production Tracking
        </a>
        <a class="nav-link <?= $current_page == 'map_overview.php' ? 'active' : '' ?>" href="map_overview.php">
            <i class="fa-solid fa-map-location-dot me-2"></i> GIS Heatmap
        </a>
        
        <p class="sidebar-label mt-4">System Settings</p>
		<div class="nav-item">
			<a class="dropdown-toggle-custom d-flex align-items-center justify-content-between <?= $is_settings_active ? 'text-white' : '' ?>" 
			   data-bs-toggle="collapse" 
			   href="#settingsCollapse" 
			   role="button" 
			   aria-expanded="<?= $is_settings_active ? 'true' : 'false' ?>"
			   style="padding: 0.8rem 1rem; text-decoration: none; border-radius: 0.75rem; transition: all 0.2s ease; font-size: 0.9rem; color: #94a3b8;">
				
				<span>
					<i class="fa-solid fa-sliders me-2" style="width: 25px; opacity: <?= $is_settings_active ? '1' : '0.7' ?>;"></i> 
					Preferences
				</span>
				<i class="fa-solid fa-chevron-down fa-xs transition-icon <?= $is_settings_active ? 'rotate-icon' : '' ?>"></i>
			</a>

			<div class="collapse <?= $is_settings_active ? 'show' : '' ?>" id="settingsCollapse">
				<div class="ps-3 pt-1">
					<a class="nav-link d-flex align-items-center mb-1 <?= ($current_page == 'account_requests.php') ? 'active' : '' ?>" 
					   href="account_requests.php" style="font-size: 0.85rem;">
						<i class="fa-solid fa-user-check me-2" style="width: 20px;"></i> 
						<span class="flex-grow-1">Account Requests</span>
						<?php if ($pendingCount > 0): ?>
							<span class="badge rounded-pill bg-danger" style="font-size: 0.6rem; padding: 0.4em 0.65em;">
								<?= $pendingCount ?>
							</span>
						<?php endif; ?>
					</a>

					<a class="nav-link d-flex align-items-center <?= ($current_page == 'settings.php') ? 'active' : '' ?>" 
					   href="settings.php" style="font-size: 0.85rem;">
						<i class="fa-solid fa-user-gear me-2" style="width: 20px;"></i> Profile Settings
					</a>
				</div>
			</div>
		</div>

        <div class="mt-auto pt-5">
            <a class="nav-link logout-btn" href="../auth/logout.php" onclick="return confirm('Sigurado ka bang gusto mong mag-logout?')">
                <i class="fa-solid fa-power-off me-2"></i> Sign Out
            </a>
        </div>
    </nav>
</div>

<style>
    /* Pinatibay na Palette para mag-match sa Screenshot */
    :root {
        --carabao-green: #198754; /* Ang saktong green sa screenshot mo */
        --carabao-hover: rgba(25, 135, 84, 0.1);
        --carabao-shadow: rgba(25, 135, 84, 0.3);
    }

    .sidebar-label { 
        text-transform: uppercase; 
        font-weight: 700; 
        padding: 0 1rem; 
        margin-bottom: 0.5rem; 
        color: #64748b; 
        font-size: 0.65rem; 
        letter-spacing: 1.2px; 
    }

    .nav-link { 
        color: #94a3b8 !important; 
        padding: 0.8rem 1rem; 
        display: flex; 
        align-items: center; 
        text-decoration: none; 
        transition: all 0.2s ease; 
        border-radius: 0.75rem; 
        font-size: 0.9rem; 
        border: 1px solid transparent; 
    }

    .nav-link i { width: 25px; font-size: 1.1rem; opacity: 0.7; }

    /* Hover effect - Soft green tint */
    .nav-link:hover { 
        background: var(--carabao-hover) !important; 
        color: #ffffff !important; 
        border-color: rgba(25, 135, 84, 0.2); 
    }

    /* Active state - Match sa Save Changes button mo */
    .nav-link.active { 
        background: var(--carabao-green) !important; 
        color: #ffffff !important; 
        box-shadow: 0 4px 15px var(--carabao-shadow); 
        font-weight: 500;
    }

    .nav-link.active i { opacity: 1; color: #ffffff !important; }

    /* Preferences Toggle (Para hindi mag-green background agad) */
    .dropdown-toggle-custom {
        color: #94a3b8;
        padding: 0.8rem 1rem;
        display: flex;
        align-items: center;
        text-decoration: none;
        border-radius: 0.75rem;
        transition: all 0.2s;
    }

    .dropdown-toggle-custom:hover {
        background: var(--carabao-hover);
        color: white;
    }

    /* Kapag active yung "Preferences" text lang ang i-green natin, wag ang box */
    .dropdown-toggle-custom.is-active-text {
        color: #4ade80 !important; /* Minty green text para visible sa dark */
    }

    .logout-btn { 
        color: #f87171 !important; 
        background: rgba(248, 113, 113, 0.05); 
        border: 1px solid rgba(248, 113, 113, 0.1); 
    }
    
    .logout-btn:hover { background: #ef4444 !important; color: white !important; }

    .sidebar { overflow-y: auto; scrollbar-width: thin; scrollbar-color: #1e293b transparent; }
    .sidebar::-webkit-scrollbar { width: 4px; }
    .sidebar::-webkit-scrollbar-thumb { background-color: #1e293b; border-radius: 10px; }
    
    .transition-icon { transition: transform 0.3s ease; }
    .rotate-icon { transform: rotate(180deg); }
</style>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Fixed Script: Ini-rotate ang icon at sinisiguradong gumagana ang collapse
document.addEventListener('DOMContentLoaded', function() {
    const collapseEl = document.getElementById('settingsCollapse');
    const toggleIcon = document.querySelector('.transition-icon');
    
    // Rotation logic
    collapseEl.addEventListener('show.bs.collapse', function () {
        toggleIcon.classList.add('rotate-icon');
    });
    
    collapseEl.addEventListener('hide.bs.collapse', function () {
        toggleIcon.classList.remove('rotate-icon');
    });
});
</script>