<?php
// 1. Ayusin ang path: Dahil nasa admin/ folder tayo, isang "../" lang
require_once __DIR__ . '/../config/db_connect.php';
session_start();

// 2. SECURITY CHECK & VARIABLE INITIALIZATION
if (!isset($_SESSION['role']) || ($_SESSION['role'] !== 'Admin' && $_SESSION['role'] !== 'AEW')) {
    header("Location: ../auth/login.php");
    exit();
}

// Dito nanggagaling ang mga variables na "Undefined" sa error mo
$userRole = $_SESSION['role'];
$userMuni = $_SESSION['municipality'] ?? 'N/A'; 
$requests = []; // I-initialize bilang empty array para hindi mag-error ang count()

try {
    // 3. FETCH LOGIC
    if ($userRole === 'Admin') {
        $query = "SELECT * FROM account_requests ORDER BY id DESC";
        $stmt = $pdo->prepare($query);
        $stmt->execute();
    } else {
        $query = "SELECT * FROM account_requests WHERE municipality = :muni ORDER BY id DESC";
        $stmt = $pdo->prepare($query);
        $stmt->execute([':muni' => $userMuni]);
    }
    $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Para hindi mag-crash ang page kung may DB error
    error_log("Database Error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Requests | CarabaoHub</title>
    <link rel="icon" type="image/png" href="../images/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        body { background-color: #f3f4f6; font-family: 'Inter', sans-serif; }
        .main-content { margin-left: 280px; padding: 2.5rem; transition: all 0.3s; }
        
        /* Modern Card & Table Styling */
        .requests-card { border: none; border-radius: 1.5rem; background: white; box-shadow: 0 4px 20px rgba(0,0,0,0.03); overflow: hidden; }
        .table thead th { background-color: #f9fafb; text-transform: uppercase; font-size: 0.75rem; letter-spacing: 0.5px; color: #6b7280; border-bottom: 1px solid #edf2f7; padding: 1.25rem 1rem; }
        .table tbody td { padding: 1.25rem 1rem; color: #374151; vertical-align: middle; border-bottom: 1px solid #f3f4f6; }
        
        /* Sidebar Styling Match */
        .nav-link:hover, .nav-link.active { background: #1f2937 !important; color: #fff !important; border-radius: 0.75rem; }
        .nav-link.active { border-left: 4px solid #10b981; }
        
        /* Badge Customization */
        .badge-modern { padding: 0.5rem 1rem; border-radius: 10px; font-weight: 600; font-size: 0.75rem; }
        .bg-success-subtle { background-color: #dcfce7 !important; color: #15803d !important; }
        .bg-warning-subtle { background-color: #fef9c3 !important; color: #854d0e !important; }
        .bg-danger-subtle { background-color: #fee2e2 !important; color: #b91c1c !important; }
        
        .btn-action { width: 35px; height: 35px; border-radius: 10px; display: inline-flex; align-items: center; justify-content: center; transition: all 0.2s; border: none; }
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
					<i class="fa-solid fa-user-plus text-white fs-4"></i>
				</div>
				<div>
					<h2 class="fw-bold text-dark mb-0">Account Requests</h2>
					<div class="d-flex align-items-center gap-2 mt-1">
						<span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 rounded-pill px-2" style="font-size: 0.7rem;">
							<i class="fa-solid fa-clipboard-check fa-beat-flash me-1"></i> PENDING VERIFICATION
						</span>
						<p class="text-muted mb-0 small text-uppercase" style="letter-spacing: 0.5px;">
							<i class="fa-solid fa-location-dot me-1 text-danger"></i>
							Scope: <strong><?= $userRole === 'Admin' ? 'Provincial (All)' : htmlspecialchars($userMuni) ?></strong>
						</p>
					</div>
				</div>
			</div>
		</div>

		<div class="col-md-4 text-md-end d-none d-md-block">
			<div class="d-inline-flex align-items-center bg-white px-4 py-2 rounded-pill shadow-sm border border-light-subtle">
				<div class="bg-success rounded-circle me-2" style="width: 8px; height: 8px;"></div>
				<span class="fw-bold text-dark small text-uppercase" style="letter-spacing: 1px;">
					<?= $userRole ?> Access
				</span>
			</div>
		</div>

		<div class="col-12 mt-4">
			<hr style="height: 3px; border: none; background: linear-gradient(90deg, #2e7d32 0%, rgba(46, 125, 50, 0.1) 100%); opacity: 0.3; margin: 0;">
		</div>
	</header>

    <div class="requests-card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">User Information</th>
                        <th>Account Type</th>
                        <th>Municipality</th>
                        <th class="text-center">Status</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($requests) > 0): ?>
                        <?php foreach ($requests as $req): ?>
                            <tr>
                                <td class="ps-4">
                                    <div class="d-flex align-items-center">
                                        <div class="avatar-sm me-3 bg-light rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                            <i class="fa-solid fa-user text-secondary"></i>
                                        </div>
                                        <div>
                                            <div class="fw-bold text-dark"><?= htmlspecialchars($req['full_name']) ?></div>
                                            <div class="text-muted small"><?= htmlspecialchars($req['email']) ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-info bg-opacity-10 text-info px-3 py-2 rounded-pill">
                                        <i class="fa-solid fa-tag me-1 small"></i> <?= $req['role'] ?>
                                    </span>
                                </td>
                                <td class="text-secondary fw-medium"><?= htmlspecialchars($req['municipality']) ?></td>
                                <td class="text-center">
                                    <?php 
                                        $badgeClass = 'bg-warning-subtle';
                                        if($req['status'] === 'Approved') $badgeClass = 'bg-success-subtle';
                                        if($req['status'] === 'Declined') $badgeClass = 'bg-danger-subtle';
                                    ?>
                                    <span class="badge-modern <?= $badgeClass ?>">
                                        <?= $req['status'] ?>
                                    </span>
                                </td>
                                <td class="text-end pe-4">
                                    <?php if ($req['status'] === 'Pending'): ?>
                                        <div class="d-flex justify-content-end gap-2">
                                            <button onclick="processRequest(<?= $req['id'] ?>, 'Approved')" class="btn-action bg-success text-white shadow-sm" title="Approve">
                                                <i class="fa-solid fa-check"></i>
                                            </button>
                                            <button onclick="processRequest(<?= $req['id'] ?>, 'Declined')" class="btn-action bg-danger text-white shadow-sm" title="Decline">
                                                <i class="fa-solid fa-xmark"></i>
                                            </button>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-muted small fw-bold text-uppercase" style="font-size: 0.65rem;">
                                            <i class="fa-solid fa-lock me-1"></i> Locked
                                        </span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="text-center py-5">
                                <img src="../images/no-data.svg" alt="No data" style="width: 150px; opacity: 0.5; margin-bottom: 1rem;">
                                <p class="text-muted">Walang nakitang pending requests sa ngayon.</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
async function processRequest(id, action) {
    // 1. Confirmation Dialog
    const { isConfirmed } = await Swal.fire({
        title: `<span class="fw-bold">${action} Request?</span>`,
        text: `Ikaw ay malapit nang i-${action.toLowerCase()} ang account na ito. Ang user ay makakatanggap ng notification.`,
        icon: action === 'Approved' ? 'success' : 'warning',
        showCancelButton: true,
        confirmButtonColor: action === 'Approved' ? '#10b981' : '#ef4444',
        cancelButtonColor: '#6b7280',
        confirmButtonText: `Oo, ${action}!`,
        cancelButtonText: 'Banselahin',
        customClass: { popup: 'rounded-4' }
    });

    if (isConfirmed) {
        // 2. Loading State
        Swal.fire({
            title: 'Nagpoproseso...',
            text: 'Mangyaring maghintay...',
            allowOutsideClick: false,
            didOpen: () => { Swal.showLoading(); }
        });

        try {
            // 3. Fetch Request to Server
            const response = await fetch('actions/process_approval.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `id=${id}&action=${action}`
            });

            if (!response.ok) {
                throw new Error(`HTTP Error! Status: ${response.status}`);
            }

            const data = await response.text();
            console.log("Server Response:", data); // Para sa debugging sa Console

            // 4. Handle Success Response
            if (data.trim().includes('Success')) {
                await Swal.fire({
                    icon: 'success',
                    title: 'Tagumpay!',
                    text: `Ang request ay matagumpay na ${action.toLowerCase()}.`,
                    timer: 1500,
                    showConfirmButton: false,
                    customClass: { popup: 'rounded-4' }
                });
                
                // Automatic Reload - Hindi mo na kailangan mag-manual back
                location.reload(); 
            } else {
                // Kung ang response ay hindi 'Success' (hal. "Request already processed")
                throw new Error(data);
            }

        } catch (error) {
            console.error("Process Error:", error);
            
            // 5. Error Dialog
            Swal.fire({
                icon: 'error',
                title: 'Nagka-problema',
                text: error.message.includes('Error:') ? error.message : 'Hindi ma-update ang request. Subukan muli.',
                customClass: { popup: 'rounded-4' }
            });
        }
    }
}
</script>

</body>
</html>