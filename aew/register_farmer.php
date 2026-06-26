<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/db_connect.php';

// 1. FIXED: Added 'AEW' so they don't get kicked back to the login page
checkRole(['Admin', 'AEW']); 

$current_role = $_SESSION['role'];
$user_assigned_mun = $_SESSION['municipality'] ?? null;

// 2. LOGIC: Filter list based on role (Admin sees all, AEW sees their town only)
$where_clauses = ["u.farmer_id IS NULL"];
$params = [];

if ($current_role !== 'Admin' && $user_assigned_mun) {
    $where_clauses[] = "f.municipality = ?";
    $params[] = $user_assigned_mun;
}

$where_sql = " WHERE " . implode(" AND ", $where_clauses);

// 3. QUERY: Fetch farmers who don't have a linked user account yet
$sql = "SELECT f.id, f.full_name, f.municipality, f.contact_no 
        FROM farmers f 
        LEFT JOIN users u ON f.id = u.farmer_id 
        $where_sql 
        ORDER BY f.full_name ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$available_farmers = $stmt->fetchAll();

// Query for Managed Accounts (Already Authorized)
$where_managed = ["u.role = 'Farmer'"];
$managed_params = [];
if ($current_role !== 'Admin' && $user_assigned_mun) {
    $where_managed[] = "u.municipality = ?";
    $managed_params[] = $user_assigned_mun;
}
$where_managed_sql = " WHERE " . implode(" AND ", $where_managed);

$managed_sql = "SELECT u.id, u.full_name, u.username, u.municipality, u.contact_no 
                FROM users u 
                $where_managed_sql 
                ORDER BY u.created_at DESC";
$stmt_managed = $pdo->prepare($managed_sql);
$stmt_managed->execute($managed_params);
$managed_accounts = $stmt_managed->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Authorize Farmer | CarabaoHub</title>
	<link rel="icon" type="image/png" href="../images/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        :root { --pao-green: #2e7d32; --sidebar-width: 280px; }
        body { background-color: #f1f5f9; font-family: 'Inter', sans-serif; }
        .main-content { margin-left: var(--sidebar-width); padding: 2.5rem; }
        
        .form-card { border: none; border-radius: 1.5rem; background: white; box-shadow: 0 10px 30px rgba(0,0,0,0.05); }
        .section-title { font-size: 0.9rem; font-weight: 700; color: var(--pao-green); letter-spacing: 1px; margin-bottom: 20px; }
        
        .form-control-lg, .form-select-lg { 
            border-radius: 0.8rem; 
            background-color: #f8fafc; 
            border: 1.5px solid #e2e8f0; 
            font-size: 0.95rem;
        }
        .form-control-lg:focus { border-color: var(--pao-green); box-shadow: none; background-color: #fff; }
        
        .btn-authorize { 
            background: var(--pao-green); 
            border: none; 
            border-radius: 50px; 
            padding: 12px 30px; 
            font-weight: 700; 
            transition: all 0.3s;
        }
        .btn-authorize:hover { background: #1b5e20; transform: translateY(-2px); box-shadow: 0 5px 15px rgba(46, 125, 50, 0.3); }
        
        .farmer-info-preview {
            background: #f0fdf4;
            border: 1px dashed #bbf7d0;
            border-radius: 1rem;
            padding: 1.5rem;
        }
    </style>
</head>
<body>

<?php include __DIR__ . '/aew_sidebar.php'; ?>

<div class="main-content">
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex align-items-center">
				<div class="bg-success text-white p-2 rounded-3 me-3">
                    <i class="fa-solid fa-user-plus fa-xl"></i>
                </div>
                <div>
                    <h2 class="fw-bold text-dark mb-0">Authorize Farmer Account</h2>
                    <p class="text-muted small mb-0">Provide system access to registered stakeholders.</p>
                </div>
            </div>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card form-card p-4 p-lg-5">
                <form id="accountForm">
                    
                    <div class="section-title text-uppercase"><i class="fa-solid fa-magnifying-glass me-2"></i> Step 1: Find Stakeholder</div>
                    <div class="mb-5">
                        <label class="form-label fw-semibold">Registered Farmer Name</label>
                        <select name="farmer_id" id="farmer_select" class="form-select form-select-lg" required onchange="handleFarmerChange()">
                            <option value="">-- Search in Directory --</option>
							<?php foreach($available_farmers as $f): ?>
								<option value="<?= $f['id'] ?>" 
										data-name="<?= htmlspecialchars($f['full_name'] ?? '') ?>"
										data-mun="<?= htmlspecialchars($f['municipality'] ?? '') ?>"
										data-phone="<?= htmlspecialchars($f['contact_no'] ?? '') ?>">
									<?= htmlspecialchars($f['full_name'] ?? '') ?> (<?= htmlspecialchars($f['municipality'] ?? '') ?>)
								</option>
							<?php endforeach; ?>
                        </select>
                    </div>

                    <input type="hidden" name="full_name" id="h_name">
                    <input type="hidden" name="municipality" id="h_mun">
                    <input type="hidden" name="contact_no" id="h_phone">

                    <div id="account-fields" style="display: none;">
                        <div class="section-title text-uppercase"><i class="fa-solid fa-key me-2"></i> Step 2: System Credentials</div>
                        
                        <div class="farmer-info-preview mb-4 d-flex align-items-center">
                            <i class="fa-solid fa-circle-check text-success fs-3 me-3"></i>
                            <div>
                                <small class="text-muted d-block">Linking account for:</small>
                                <strong id="preview-name" class="text-dark"></strong> 
                                <span class="badge badge-mun ms-2" id="preview-mun" style="background: #dcfce7; color: #166534; padding: 5px 10px; border-radius: 20px; font-size: 0.7rem;"></span>
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Username</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-white border-end-0 text-muted"><i class="fa-solid fa-at"></i></span>
                                    <input type="text" name="username" id="username" class="form-control form-control-lg border-start-0" placeholder="username" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Temporary Password</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-white border-end-0 text-muted"><i class="fa-solid fa-lock"></i></span>
                                    <input type="text" name="password" id="password" class="form-control form-control-lg border-start-0" value="carabaohub123" required>
                                </div>
                            </div>
                        </div>

                        <div class="mt-5">
                            <button type="submit" id="btn-submit" class="btn btn-authorize btn-success w-100 shadow-lg py-3">
                                <i class="fa-solid fa-shield-check me-2"></i> CREATE ACCOUNT & GRANT ACCESS
                            </button>
                        </div>
                    </div>

                </form>
            </div>
        </div>
    </div>
	
	<div class="row mt-5">
    <div class="col-lg-12">
        <div class="card form-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div class="section-title text-uppercase mb-0"><i class="fa-solid fa-users-gear me-2"></i> Managed Farmer Accounts</div>
                <div class="search-box w-25">
                    <input type="text" id="accountSearch" class="form-control" placeholder="Search farmer name...">
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle" id="accountsTable">
                    <thead class="table-light">
                        <tr>
                            <th>Farmer Name</th>
                            <th>Municipality</th>
                            <th>Username</th>
                            <th>Contact</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($managed_accounts as $acc): ?>
                        <tr>
                            <td><span class="fw-bold"><?= htmlspecialchars($acc['full_name']) ?></span></td>
                            <td><?= htmlspecialchars($acc['municipality'] ?? '') ?></td>
							<td><code class="text-primary"><?= htmlspecialchars($acc['username'] ?? '') ?></code></td>
							<td><?= htmlspecialchars($acc['contact_no'] ?? '') ?></td>
                            <td>
                                <span class="badge bg-success">Active</span>
                                <button class="btn btn-sm btn-outline-secondary ms-2" onclick="resetPrompt('<?= $acc['id'] ?>', '<?= $acc['full_name'] ?>')">
                                    <i class="fa-solid fa-rotate me-1"></i> Reset
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
function handleFarmerChange() {
    const select = document.getElementById('farmer_select');
    const selected = select.options[select.selectedIndex];
    const accountFields = document.getElementById('account-fields');
    
    if(selected.value !== "") {
        const fullName = selected.getAttribute('data-name');
        const mun = selected.getAttribute('data-mun');
        
        // Populate hidden
        document.getElementById('h_name').value = fullName;
        document.getElementById('h_mun').value = mun;
        document.getElementById('h_phone').value = selected.getAttribute('data-phone');
        
        // Update Preview
        document.getElementById('preview-name').innerText = fullName;
        document.getElementById('preview-mun').innerText = mun;
        
        // Auto-Suggest Username
        let suggested = fullName.toLowerCase().replace(/\s+/g, '.').replace(/[^a-z0-9.]/g, '');
        document.getElementById('username').value = suggested;
        
        // Show Fields with a simple transition
        accountFields.style.display = 'block';
    } else {
        accountFields.style.display = 'none';
    }
}

document.getElementById('accountForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const btn = document.getElementById('btn-submit');
    const formData = new FormData(this);

    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span> Authorizing...';

    fetch('process_farmer_account.php', {
        method: 'POST',
        body: formData,
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(res => res.json())
    .then(data => {
        if(data.status === 'success') {
            Swal.fire({
                icon: 'success',
                title: 'Account Ready!',
                text: data.message,
                confirmButtonColor: '#2e7d32'
            }).then(() => {
                location.reload(); 
            });
        } else {
            Swal.fire('Failed', data.message, 'error');
            btn.disabled = false;
            btn.innerHTML = '<i class="fa-solid fa-shield-check me-2"></i> CREATE ACCOUNT & GRANT ACCESS';
        }
    })
    .catch(() => {
        Swal.fire('System Error', 'Session expired or server issue.', 'error');
        btn.disabled = false;
        btn.innerHTML = '<i class="fa-solid fa-shield-check me-2"></i> CREATE ACCOUNT & GRANT ACCESS';
    });
});

// Real-time Search Logic
document.getElementById('accountSearch').addEventListener('keyup', function() {
    let filter = this.value.toLowerCase();
    let rows = document.querySelectorAll('#accountsTable tbody tr');

    rows.forEach(row => {
        let text = row.innerText.toLowerCase();
        row.style.display = text.includes(filter) ? '' : 'none';
    });
});

// Eye Icon / Password Toggle for the registration form
const togglePassword = () => {
    const passwordInput = document.getElementById('password');
    const icon = event.currentTarget.querySelector('i');
    if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        icon.classList.replace('fa-lock', 'fa-eye');
    } else {
        passwordInput.type = 'password';
        icon.classList.replace('fa-eye', 'fa-lock');
    }
};

function resetPrompt(userId, name) {
    Swal.fire({
        title: 'Reset Password?',
        text: `Are you sure you want to reset ${name}'s password to 'carabaohub123'?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#2e7d32',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Yes, reset it!',
        showLoaderOnConfirm: true, // Adds the loading spinner
        preConfirm: () => {
            // This sends the data to the PHP file we just created
            return fetch('reset_password.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `id=${userId}`
            })
            .then(response => {
                if (!response.ok) throw new Error(response.statusText);
                return response.json();
            })
            .catch(error => {
                Swal.showValidationMessage(`Request failed: ${error}`);
            });
        },
        allowOutsideClick: () => !Swal.isLoading()
    }).then((result) => {
        if (result.isConfirmed && result.value.status === 'success') {
            Swal.fire({
                title: 'Success!',
                text: result.value.message,
                icon: 'success',
                confirmButtonColor: '#2e7d32'
            });
        } else if (result.value && result.value.status === 'error') {
            Swal.fire('Error', result.value.message, 'error');
        }
    });
}
</script>
</body>
</html>