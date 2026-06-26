<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/db_connect.php';

// Kunin ang details mula sa session
$current_user_id = $_SESSION['user_id'];
$current_role = $_SESSION['role'] ?? 'AEW';
$user_assigned_mun = $_SESSION['municipality'] ?? 'Province';

$message = "";
$message_type = "";

// Handle Password Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_password'])) {
    $current_pass = $_POST['current_password'];
    $new_pass = $_POST['new_password'];
    $confirm_pass = $_POST['confirm_password'];

    // 1. Check if New Passwords match
    if ($new_pass !== $confirm_pass) {
        $message = "New passwords do not match!";
        $message_type = "danger";
    } else {
        // 2. Verify Current Password from Database
        $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$current_user_id]);
        $user = $stmt->fetch();

        if ($user && password_verify($current_pass, $user['password'])) {
            // 3. Hash and Update
            $hashed_password = password_hash($new_pass, PASSWORD_DEFAULT);
            $update_stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            if ($update_stmt->execute([$hashed_password, $current_user_id])) {
                $message = "Password updated successfully!";
                $message_type = "success";
            }
        } else {
            $message = "Incorrect current password.";
            $message_type = "danger";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Settings | CarabaoHub</title>
    <link rel="icon" type="image/png" href="../images/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        :root { --pao-green: #2e7d32; --sidebar-width: 280px; }
        body { background-color: #f4f7f6; }
        .main-content { margin-left: var(--sidebar-width); padding: 30px; min-height: 100vh; }
        .card { border: none; border-radius: 15px; }
        .form-control-lg { font-size: 1rem; border-radius: 10px; }
        .breadcrumb-item + .breadcrumb-item::before { content: "•"; }
    </style>
</head>
<body>

<?php include __DIR__ . '/aew_sidebar.php'; ?>

<main class="main-content">
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex align-items-center">
                <div class="bg-success shadow-sm d-flex align-items-center justify-content-center rounded-3 me-3" style="width: 45px; height: 45px; min-width: 45px;">
                    <i class="fa-solid fa-user-gear text-white fs-5"></i>
                </div>
                <div>
                    <h2 class="fw-bold text-dark mb-0" style="letter-spacing: -0.5px;">Account Settings</h2>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb mb-0">
                            <li class="breadcrumb-item text-success fw-semibold small uppercase">
                                <?= ($current_role === 'Admin') ? 'Provincial Office' : htmlspecialchars($user_assigned_mun); ?>
                            </li>
                            <li class="breadcrumb-item active small">Security & Credentials</li>
                        </ol>
                    </nav>
                </div>
            </div>
        </div>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-<?= $message_type; ?> alert-dismissible fade show rounded-3 shadow-sm" role="alert">
            <i class="fa-solid <?= $message_type === 'success' ? 'fa-circle-check' : 'fa-circle-exclamation'; ?> me-2"></i>
            <?= $message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-4 text-dark">
                        <i class="fa-solid fa-shield-halved me-2 text-success"></i>Update Password
                    </h5>
                    
                    <form method="POST" action="">
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-muted">CURRENT PASSWORD</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-0"><i class="fa-solid fa-lock text-muted"></i></span>
                                <input type="password" name="current_password" class="form-control form-control-lg bg-light border-0" placeholder="Enter current password" required>
                            </div>
                        </div>

                        <hr class="my-4 opacity-25">

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label small fw-bold text-muted">NEW PASSWORD</label>
                                <input type="password" name="new_password" class="form-control form-control-lg bg-light border-0" placeholder="Minimum 8 chars" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label small fw-bold text-muted">CONFIRM NEW PASSWORD</label>
                                <input type="password" name="confirm_password" class="form-control form-control-lg bg-light border-0" placeholder="Repeat new password" required>
                            </div>
                        </div>

                        <div class="mt-4">
                            <button type="submit" name="update_password" class="btn btn-success btn-lg w-100 fw-bold shadow-sm py-3" style="border-radius: 12px;">
                                <i class="fa-solid fa-save me-2"></i>Save Changes
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card bg-dark text-white shadow-sm h-100 border-0 overflow-hidden" style="border-radius: 20px;">
                <div class="card-body p-4 position-relative" style="z-index: 2;">
                    <div class="mb-4">
                        <div class="bg-success d-inline-block p-3 rounded-circle mb-3">
                            <i class="fa-solid fa-user-shield fa-2x"></i>
                        </div>
                        <h4 class="fw-bold">Security Tips</h4>
                        <p class="text-white-50 small">Since your account was initially set up with a default password, we highly recommend updating it to something personal and secure.</p>
                    </div>

                    <ul class="list-unstyled small mb-0">
                        <li class="mb-3 d-flex align-items-center">
                            <i class="fa-solid fa-check-circle text-success me-2"></i> 
                            Use at least 8 characters.
                        </li>
                        <li class="mb-3 d-flex align-items-center">
                            <i class="fa-solid fa-check-circle text-success me-2"></i> 
                            Combine letters, numbers, and symbols.
                        </li>
                        <li class="mb-0 d-flex align-items-center">
                            <i class="fa-solid fa-check-circle text-success me-2"></i> 
                            Avoid using common names or birthdays.
                        </li>
                    </ul>
                </div>
                <i class="fa-solid fa-fingerprint position-absolute" style="font-size: 15rem; bottom: -50px; right: -50px; opacity: 0.05;"></i>
            </div>
        </div>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>