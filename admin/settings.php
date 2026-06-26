<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/db_connect.php'; 
checkRole(['Admin']); 

// Fetch current settings
$settings = $pdo->query("SELECT setting_key, setting_value FROM settings")->fetchAll(PDO::FETCH_KEY_PAIR);

// Fetch latest active announcement
$ann = $pdo->query("SELECT * FROM announcements WHERE is_active = 1 ORDER BY created_at DESC LIMIT 1")->fetch();

// Fetch Hero Slides
$slides = $pdo->query("SELECT * FROM hero_slides ORDER BY id DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Settings | CarabaoHub</title>
	<link rel="icon" type="image/png" href="../images/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body { background-color: #f3f4f6; font-family: 'Inter', sans-serif; }
        .main-content { margin-left: 280px; padding: 2.5rem; transition: all 0.3s; }
        .settings-card { border: none; border-radius: 1.5rem; background: white; box-shadow: 0 4px 20px rgba(0,0,0,0.03); }
        .nav-pills .nav-link { border-radius: 12px; padding: 12px 20px; color: #6b7280; font-weight: 600; transition: all 0.3s; }
        .nav-pills .nav-link.active { background-color: #10b981; box-shadow: 0 4px 12px rgba(16, 185, 129, 0.2); }
        .form-control { border-radius: 12px; padding: 12px; border: 1px solid #e5e7eb; }
        .btn-modern { border-radius: 12px; padding: 12px 25px; font-weight: 600; }
        .slide-img-preview { width: 120px; height: 70px; object-fit: cover; border-radius: 10px; }
    </style>
</head>
<body>

<?php include __DIR__ . '/admin_sidebar.php'; ?>

<div class="main-content">
    <header class="row mb-5 align-items-end">
		<div class="col-md-8">
			<div class="d-flex align-items-center gap-3 mb-2">
				<div class="d-flex align-items-center justify-content-center rounded-3 shadow-sm" 
					 style="width: 55px; height: 55px; background: linear-gradient(135deg, #2e7d32 0%, #1b5e20 100%) !important;">
					<i class="fa-solid fa-gears text-white fs-4"></i>
				</div>
				<div>
					<h2 class="fw-bold text-dark mb-0">System Settings</h2>
					<div class="d-flex align-items-center gap-2 mt-1">
						<span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 rounded-pill px-2" style="font-size: 0.7rem;">
							<i class="fa-solid fa-microchip fa-beat-flash me-1"></i> SYSTEM CORE
						</span>
						<p class="text-muted mb-0 small">Configure the public portal and system maintenance.</p>
					</div>
				</div>
			</div>
		</div>

		<div class="col-md-4 text-md-end d-none d-md-block">
			<div class="d-inline-flex align-items-center bg-white px-4 py-2 rounded-pill shadow-sm border border-light-subtle">
				<div class="bg-success rounded-circle me-2" style="width: 8px; height: 8px;"></div>
				<span class="fw-bold text-dark small text-uppercase" style="letter-spacing: 1px;">
					Admin Control
				</span>
			</div>
		</div>

		<div class="col-12 mt-4">
			<hr style="height: 3px; border: none; background: linear-gradient(90deg, #2e7d32 0%, rgba(46, 125, 50, 0.1) 100%); opacity: 0.3; margin: 0;">
		</div>
	</header>

    <div class="row g-4">
        <div class="col-lg-3">
            <div class="card settings-card p-3 shadow-sm">
                <div class="nav flex-column nav-pills" id="settingsTabs" role="tablist">
                    <button class="nav-link active mb-2 text-start" data-bs-toggle="pill" data-bs-target="#tab-hero"><i class="fa-solid fa-display me-2"></i> Hero Text</button>
                    <button class="nav-link mb-2 text-start" data-bs-toggle="pill" data-bs-target="#tab-slider"><i class="fa-solid fa-images me-2"></i> Hero Slider</button>
                    <button class="nav-link mb-2 text-start" data-bs-toggle="pill" data-bs-target="#tab-announcement"><i class="fa-solid fa-bullhorn me-2"></i> Flash Advisory</button>
                    <button class="nav-link mb-2 text-start" data-bs-toggle="pill" data-bs-target="#tab-testimonials"><i class="fa-solid fa-quote-left me-2"></i> Testimonials</button>
                    <hr class="text-muted">
                    <button class="nav-link text-start text-danger" data-bs-toggle="pill" data-bs-target="#tab-system"><i class="fa-solid fa-database me-2"></i> System & Backup</button>
                </div>
            </div>
        </div>

        <div class="col-lg-9">
            <div class="tab-content">
                
                <div class="tab-pane fade show active" id="tab-hero">
                    <div class="card settings-card p-4">
                        <h5 class="fw-bold mb-4 text-dark">Portal Branding</h5>
                        <form onsubmit="handleFormSubmit(event, 'update_general.php')">
                            <div class="mb-3">
                                <label class="small fw-bold mb-2">Main Title (Hero)</label>
                                <input type="text" name="hero_title" class="form-control" value="<?= htmlspecialchars($settings['hero_title'] ?? ''); ?>">
                            </div>
                            <div class="mb-4">
                                <label class="small fw-bold mb-2">Sub-title (Hero Description)</label>
                                <textarea name="hero_subtitle" class="form-control" rows="3"><?= htmlspecialchars($settings['hero_subtitle'] ?? ''); ?></textarea>
                            </div>
                            <button type="submit" class="btn btn-success btn-modern shadow-sm px-5">Update Text</button>
                        </form>
                    </div>
                </div>

                <div class="tab-pane fade" id="tab-slider">
                    <div class="card settings-card p-4">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h5 class="fw-bold text-dark">Manage Hero Slides</h5>
                            <button class="btn btn-primary btn-sm rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#addSlideModal">
                                <i class="fa fa-plus me-1"></i> Add New Slide
                            </button>
                        </div>
                        <div class="table-responsive">
                            <table class="table align-middle">
							<thead class="table-light">
								<tr class="small fw-bold text-muted">
									<th>Image</th>
									<th>Details</th>
									<th>Status</th>
									<th>Toggle Visibility</th>
								</tr>
							</thead>
							<tbody>
								<?php foreach($slides as $slide): ?>
								<tr id="slide-row-<?= $slide['id'] ?>">
									<td><img src="../<?= $slide['image_path'] ?>" class="slide-preview shadow-sm" style="width: 80px; height: 50px; object-fit: cover; border-radius: 8px;"></td>
									<td>
										<div class="fw-bold small text-dark"><?= htmlspecialchars($slide['title']) ?></div>
										<div class="x-small text-muted"><?= htmlspecialchars($slide['description']) ?></div>
									</td>
									<td>
										<span id="badge-<?= $slide['id'] ?>" class="badge rounded-pill <?= $slide['is_active'] ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>">
											<?= $slide['is_active'] ? 'Active' : 'Hidden' ?>
										</span>
									</td>
									<td>
										<div class="form-check form-switch">
											<input class="form-check-input" type="checkbox" role="switch" 
												   id="switch-<?= $slide['id'] ?>" 
												   <?= $slide['is_active'] ? 'checked' : '' ?> 
												   onchange="toggleSlide(<?= $slide['id'] ?>, this.checked)">
										</div>
									</td>
								</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
                        </div>
                    </div>
                </div>

                <div class="tab-pane fade" id="tab-announcement">
                    <div class="card settings-card p-4 border-start border-5 border-warning">
                        <h5 class="fw-bold mb-4 text-dark">Live Flash Advisory</h5>
                        <form onsubmit="handleFormSubmit(event, 'save_announcement.php')">
                            <div class="mb-3">
                                <label class="small fw-bold mb-2">Announcement Message</label>
                                <textarea name="message" class="form-control" rows="3"><?= htmlspecialchars($ann['message'] ?? ''); ?></textarea>
                            </div>
                            <div class="row mb-4 text-dark">
                                <div class="col-md-6">
                                    <label class="small fw-bold mb-2">Expiry Date</label>
                                    <input type="date" name="expiry_date" class="form-control" value="<?= $ann['expiry_date'] ?? ''; ?>">
                                </div>
                                <div class="col-md-6 d-flex align-items-end">
                                    <div class="form-check form-switch mb-2">
                                        <input class="form-check-input" type="checkbox" name="is_active" id="isActive" <?= isset($ann['is_active']) && $ann['is_active'] ? 'checked' : ''; ?>>
                                        <label class="form-check-label fw-bold small" for="isActive">Set as Active Alert</label>
                                    </div>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-warning text-white btn-modern shadow-sm px-5">Save Alert</button>
                        </form>
                    </div>
                </div>
				
				<div class="tab-pane fade" id="tab-testimonials">
					<div class="card settings-card p-4">
						<h5 class="fw-bold mb-4 text-dark">Featured Testimonial</h5>
						<form onsubmit="handleFormSubmit(event, 'update_general.php')">
							<div class="mb-3">
								<label class="small fw-bold mb-2">The Quote</label>
								<textarea name="agri_quote" class="form-control" rows="3"><?= htmlspecialchars($settings['agri_quote'] ?? ''); ?></textarea>
							</div>
							<div class="mb-3">
								<label class="small fw-bold mb-2">Author Name</label>
								<input type="text" name="quote_author" class="form-control" value="<?= htmlspecialchars($settings['quote_author'] ?? ''); ?>">
							</div>
							<div class="mb-4">
								<label class="small fw-bold mb-2">Origin / Location</label>
								<input type="text" name="quote_origin" class="form-control" value="<?= htmlspecialchars($settings['quote_origin'] ?? ''); ?>">
							</div>
							<button type="submit" class="btn btn-primary btn-modern shadow-sm px-5">Update Quote</button>
						</form>
					</div>
				</div>

                <div class="tab-pane fade" id="tab-system">
				<div class="card settings-card border-0 shadow-sm p-4 rounded-4">
					<h5 class="fw-bold text-dark mb-1">Maintenance & Data Integrity</h5>
					<p class="text-muted small mb-4">Manage your system health, backups, and server configurations.</p>

					<div class="row g-4">
						<div class="col-md-6">
							<div class="p-4 rounded-4 border bg-white h-100 shadow-sm transition-hover">
								<div class="d-flex align-items-center mb-3">
									<div class="bg-primary-subtle p-3 rounded-3 me-3">
										<i class="fa-solid fa-database text-primary fa-lg"></i>
									</div>
									<div>
										<h6 class="fw-bold mb-0 text-dark">Database Backup</h6>
										<small class="text-muted">Last backup: <?= date('M d, Y'); ?></small>
									</div>
								</div>
								<p class="small text-secondary mb-4">Generate a full SQL export of all tables (users, settings, slides, logs) to secure your data.</p>
								<a href="actions/export_db.php" class="btn btn-primary btn-modern w-100 rounded-pill shadow-sm">
									<i class="fa-solid fa-cloud-arrow-down me-2"></i> Download SQL File
								</a>
							</div>
						</div>

						<div class="col-md-6">
							<div class="p-4 rounded-4 border bg-white h-100 shadow-sm">
								<div class="d-flex align-items-center mb-3">
									<div class="bg-warning-subtle p-3 rounded-3 me-3">
										<i class="fa-solid fa-bolt text-warning fa-lg"></i>
									</div>
									<div>
										<h6 class="fw-bold mb-0 text-dark">System Optimization</h6>
										<small class="text-muted">Improve performance</small>
									</div>
								</div>
								<p class="small text-secondary mb-4">Clear temporary image cache and refresh system settings to ensure everything is up to date.</p>
								<div class="d-grid gap-2">
									<button onclick="handleSystemAction('clear_cache.php')" class="btn btn-outline-warning btn-sm rounded-pill">
										<i class="fa-solid fa-broom me-2"></i> Clear Cache
									</button>
									<button onclick="handleSystemAction('refresh_system.php')" class="btn btn-outline-dark btn-sm rounded-pill">
										<i class="fa-solid fa-rotate me-2"></i> Refresh System
									</button>
								</div>
							</div>
						</div>

						<div class="col-md-12 mt-4">
							<div class="p-3 rounded-4 bg-dark text-white shadow-lg">
								<div class="row align-items-center text-center">
									<div class="col-md-3 border-end border-secondary">
										<div class="small text-secondary text-uppercase">PHP Version</div>
										<div class="fw-bold"><?= phpversion(); ?></div>
									</div>
									<div class="col-md-3 border-end border-secondary">
										<div class="small text-secondary text-uppercase">Server IP</div>
										<div class="fw-bold"><?= $_SERVER['SERVER_ADDR'] ?? '127.0.0.1'; ?></div>
									</div>
									<div class="col-md-3 border-end border-secondary">
										<div class="small text-secondary text-uppercase">MySQL</div>
										<div class="fw-bold text-success">Online <i class="fa-solid fa-circle fa-2xs"></i></div>
									</div>
									<div class="col-md-3">
										<div class="small text-secondary text-uppercase">Timezone</div>
										<div class="fw-bold">Asia/Manila</div>
									</div>
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>

            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="addSlideModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content border-0 rounded-4 shadow-lg text-dark" onsubmit="handleFormSubmit(event, 'upload_slide.php', true)">
            <div class="modal-header border-0">
                <h5 class="fw-bold">New Hero Slide</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="small fw-bold">Select Image (1920x800 recommended)</label>
                    <input type="file" name="slide_image" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="small fw-bold">Title/Heading</label>
                    <input type="text" name="title" class="form-control" placeholder="e.g. Empowering Farmers" required>
                </div>
                <div class="mb-3">
                    <label class="small fw-bold">Description/Caption</label>
                    <input type="text" name="description" class="form-control" placeholder="Short tagline here..." required>
                </div>
            </div>
            <div class="modal-footer border-0">
                <button type="submit" class="btn btn-success w-100 rounded-pill py-2 fw-bold shadow-sm">Upload & Publish</button>
            </div>
        </form>
    </div>
</div>

<script>
/**
 * Main handler for all settings forms (Branding, Announcements, Slide Uploads)
 */
async function handleFormSubmit(e, actionFile, reload = false) {
    e.preventDefault();
    const formData = new FormData(e.target);
    
    try {
        const response = await fetch(`actions/${actionFile}`, {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();

        if(result.status === 'success') {
            Swal.fire({
                icon: 'success',
                title: 'Success!',
                text: result.message,
                timer: 1500,
                showConfirmButton: false,
                customClass: { popup: 'rounded-4' }
            }).then(() => { 
                if(reload) location.reload(); 
            });
        } else {
            Swal.fire({
                icon: 'error',
                title: 'Action Failed',
                text: result.message,
                customClass: { popup: 'rounded-4' }
            });
        }
    } catch (error) {
        console.error(error);
        Swal.fire({
            icon: 'error',
            title: 'Connection Error',
            text: 'Hindi makakonekta sa server. Pakicheck ang iyong network o PHP files.',
            customClass: { popup: 'rounded-4' }
        });
    }
}

/**
 * Specialized handler for Toggle Switch (Active/Inactive)
 * No need for reload, direct UI update for a smoother feel.
 */
async function toggleSlide(id, isChecked) {
    const status = isChecked ? 1 : 0;
    const formData = new FormData();
    formData.append('id', id);
    formData.append('status', status);

    try {
        const res = await fetch('actions/toggle_slide.php', {
            method: 'POST',
            body: formData
        });
        const result = await res.json();

        if (result.status === 'success') {
            // Instant UI Update: Change the badge color and text
            const badge = document.querySelector(`#slide-row-${id} .badge`);
            if (isChecked) {
                badge.className = 'badge rounded-pill bg-success-subtle text-success';
                badge.innerText = 'Active';
            } else {
                badge.className = 'badge rounded-pill bg-secondary-subtle text-secondary';
                badge.innerText = 'Hidden';
            }
            
            // Modern Toast Notification (Hindi nakakaabala sa view)
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: isChecked ? 'Slide is now Live' : 'Slide is now Hidden',
                showConfirmButton: false,
                timer: 1500
            });
        } else {
            // If failed in DB, revert the switch
            document.getElementById(`switch-${id}`).checked = !isChecked;
            Swal.fire('Error', result.message, 'error');
        }
    } catch (error) {
        document.getElementById(`switch-${id}`).checked = !isChecked;
        Swal.fire('Error', 'Server connection failed.', 'error');
    }
}

async function handleSystemAction(actionFile) {
    const result = await Swal.fire({
        title: 'Processing...',
        text: 'Optimizing system performance',
        allowOutsideClick: false,
        didOpen: () => { Swal.showLoading(); }
    });

    try {
        const res = await fetch(`actions/${actionFile}`);
        const data = await res.json();
        
        if(data.status === 'success') {
            Swal.fire('Optimized!', data.message, 'success');
        }
    } catch (e) {
        Swal.fire('Error', 'Action failed', 'error');
    }
}
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>