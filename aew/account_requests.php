<?php
require_once __DIR__ . '/../config/db_connect.php';
session_start();

// SECURITY CHECK
if (!isset($_SESSION['role']) || ($_SESSION['role'] !== 'Admin' && $_SESSION['role'] !== 'AEW')) {
    header("Location: ../auth/login.php");
    exit();
}

$userRole = $_SESSION['role'];
$userMuni = $_SESSION['municipality'] ?? 'N/A'; 
$requests = [];

try {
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
        :root { 
            --pao-indigo: #6366f1; 
            --sidebar-width: 280px; 
            --bg-light: #f4f7f6;
        }
        body { background-color: var(--bg-light); font-family: 'Inter', sans-serif; }
        .main-content { margin-left: var(--sidebar-width); padding: 30px; min-height: 100vh; }
        
        /* Consistent Breadcrumb */
        .breadcrumb-item + .breadcrumb-item::before { content: "•"; }
        
        /* Modern Card Styling - Match with Settings */
        .card { border: none; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.03); }
        
        /* Table Styling */
        .table thead th { 
            background-color: #f8fafc; 
            text-transform: uppercase; 
            font-size: 0.7rem; 
            letter-spacing: 1px; 
            color: #64748b; 
            border-bottom: 1px solid #e2e8f0;
            padding: 1.25rem 1rem; 
        }
        .table tbody td { padding: 1.25rem 1rem; vertical-align: middle; border-bottom: 1px solid #f1f5f9; }
        
        /* Badge Customization */
        .badge-modern { padding: 0.5rem 0.8rem; border-radius: 8px; font-weight: 700; font-size: 0.7rem; text-transform: uppercase; }
        .bg-success-subtle { background-color: #dcfce7 !important; color: #15803d !important; border: 1px solid rgba(21, 128, 61, 0.1); }
        .bg-warning-subtle { background-color: #fef9c3 !important; color: #854d0e !important; border: 1px solid rgba(133, 77, 14, 0.1); }
        .bg-danger-subtle { background-color: #fee2e2 !important; color: #b91c1c !important; border: 1px solid rgba(185, 28, 28, 0.1); }
        
        /* Action Buttons */
        .btn-action { 
            width: 38px; 
            height: 38px; 
            border-radius: 10px; 
            display: inline-flex; 
            align-items: center; 
            justify-content: center; 
            transition: all 0.2s; 
            border: none; 
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        }
        .btn-action:hover { transform: translateY(-2px); box-shadow: 0 6px 12px rgba(0,0,0,0.1); }
    </style>
</head>
<body>

<?php include __DIR__ . '/aew_sidebar.php'; ?>

<main class="main-content">
    <div class="row mb-4">
        <div class="col-12 d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center">
                <div class="bg-success shadow-sm d-flex align-items-center justify-content-center rounded-3 me-3" style="width: 45px; height: 45px; min-width: 45px;">
					<i class="fa-solid fa-user-check text-white fs-5"></i>
				</div>
                <div>
                    <h2 class="fw-bold text-dark mb-0" style="letter-spacing: -0.5px;">Account Requests</h2>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb mb-0">
                            <li class="breadcrumb-item text-success fw-semibold small uppercase">
                                <?= ($userRole === 'Admin') ? 'Provincial Office' : htmlspecialchars($userMuni); ?>
                            </li>
                            <li class="breadcrumb-item active small">Registration Management</li>
							<li class="breadcrumb-item active small">Default Password = "carabaohub123"</li>
                        </ol>
                    </nav>
                </div>
            </div>
            
            <div class="d-none d-md-block">
                <span class="badge bg-white text-dark border shadow-sm px-3 py-2 rounded-pill small">
                    <i class="fa-solid fa-fingerprint text-indigo me-1" style="color: var(--pao-indigo);"></i>
                    <?= strtoupper($userRole) ?> ACCESS
                </span>
            </div>
        </div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">User Details</th>
                        <th>Position/Role</th>
                        <th>Municipality</th>
                        <th class="text-center">Current Status</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($requests) > 0): ?>
                        <?php foreach ($requests as $req): ?>
                            <tr>
                                <td class="ps-4">
                                    <div class="d-flex align-items-center">
                                        <div class="avatar-sm me-3 bg-light rounded-circle d-flex align-items-center justify-content-center" style="width: 42px; height: 42px; border: 1px solid #edf2f7;">
                                            <i class="fa-solid fa-user-tie text-muted"></i>
                                        </div>
                                        <div>
                                            <div class="fw-bold text-dark" style="font-size: 0.95rem;"><?= htmlspecialchars($req['full_name']) ?></div>
                                            <div class="text-muted small" style="font-size: 0.8rem;"><?= htmlspecialchars($req['email']) ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-light text-indigo border px-2 py-1" style="color: var(--pao-indigo); font-size: 0.75rem;">
                                        <?= $req['role'] ?>
                                    </span>
                                </td>
                                <td class="text-secondary fw-medium" style="font-size: 0.9rem;">
                                    <i class="fa-solid fa-location-dot me-1 opacity-50"></i> <?= htmlspecialchars($req['municipality']) ?>
                                </td>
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
                                            <button onclick="processRequest(<?= $req['id'] ?>, 'Approved')" class="btn-action bg-success text-white" title="Approve">
                                                <i class="fa-solid fa-check"></i>
                                            </button>
                                            <button onclick="processRequest(<?= $req['id'] ?>, 'Declined')" class="btn-action bg-danger text-white" title="Decline">
                                                <i class="fa-solid fa-xmark"></i>
                                            </button>
                                        </div>
                                    <?php else: ?>
                                        <div class="text-muted small fw-bold text-uppercase" style="font-size: 0.65rem; letter-spacing: 0.5px;">
                                            <i class="fa-solid fa-circle-check me-1"></i> Processed
                                        </div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="text-center py-5">
                                <div class="opacity-50 mb-3">
                                    <i class="fa-solid fa-inbox fa-4x text-muted"></i>
                                </div>
                                <h6 class="text-muted fw-bold">Walang Pending Requests</h6>
                                <p class="text-muted small">Lahat ng account requests ay naproseso na.</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
async function processRequest(id, action) {
    // 1. Double check kung may ID at Action (Client-side validation)
    if(!id || !action) {
        console.error("Missing ID or Action in JS function");
        return;
    }

    const { isConfirmed } = await Swal.fire({
        title: `<span class="fw-bold">${action} Account?</span>`,
        text: `Sigurado ka bang gusto mong i-${action.toLowerCase()} ang request na ito?`,
        icon: action === 'Approved' ? 'success' : 'warning',
        showCancelButton: true,
        confirmButtonColor: action === 'Approved' ? '#198754' : '#ef4444', // Green match
        cancelButtonColor: '#94a3b8',
        confirmButtonText: `Oo, ${action}!`,
        cancelButtonText: 'Kanselahin',
        customClass: { popup: 'rounded-4' }
    });

    if (isConfirmed) {
        Swal.fire({
            title: 'Nagpoproseso...',
            allowOutsideClick: false,
            didOpen: () => { Swal.showLoading(); }
        });

        try {
            const response = await fetch('actions/process_approval.php', {
                method: 'POST',
                headers: { 
                    'Content-Type': 'application/x-www-form-urlencoded' 
                },
                body: `id=${encodeURIComponent(id)}&action=${encodeURIComponent(action)}`
            });

            const data = await response.text();
            
            // Debugging: I-log ang response sa console para makita kung may error
            console.log("PHP Response:", data);

            if (data.trim().includes('Success')) {
                await Swal.fire({
                    icon: 'success',
                    title: 'Tagumpay!',
                    text: `Ang request ay ${action.toLowerCase()} na.`,
                    timer: 1500,
                    showConfirmButton: false
                });
                location.reload(); 
            } else {
                throw new Error(data);
            }
        } catch (error) {
            console.error("Fetch Error:", error);
            Swal.fire({ 
                icon: 'error', 
                title: 'Nagka-problema', 
                text: error.message || 'Hindi maabot ang server.' 
            });
        }
    }
}
</script>

</body>
</html>