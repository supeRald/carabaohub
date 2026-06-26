<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/db_connect.php';
checkRole(['Admin']); 

$current_role = $_SESSION['role'];

// --- SETTINGS ---
$limit = 15; 
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;
$search = $_GET['search'] ?? '';
$filter_mun = $_GET['municipality'] ?? '';
$filter_role = $_GET['role'] ?? '';

// --- LOGIC ---
$where_clauses = [];
$params = [];

if (!empty($filter_mun)) {
    $where_clauses[] = "municipality = ?";
    $params[] = $filter_mun;
}

if (!empty($filter_role)) {
    $where_clauses[] = "role = ?";
    $params[] = $filter_role;
}

if (!empty($search)) {
    $where_clauses[] = "(full_name LIKE ? OR username LIKE ? OR contact_no LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$where_sql = !empty($where_clauses) ? " WHERE " . implode(" AND ", $where_clauses) : "";

// --- QUERY ---
$sql = "SELECT * FROM users $where_sql ORDER BY id DESC LIMIT $limit OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

$count_stmt = $pdo->prepare("SELECT COUNT(*) FROM users $where_sql");
$count_stmt->execute($params);
$total_records = $count_stmt->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>User Management | CarabaoHub</title>
    <link rel="icon" type="image/png" href="../images/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        :root { --pao-green: #2e7d32; --sidebar-width: 280px; }
        body { background-color: #f8f9fa; font-family: 'Inter', sans-serif; }
        .main-content { margin-left: var(--sidebar-width); padding: 2rem; }
        .user-card { border: none; border-radius: 15px; }
        .badge-role { font-weight: 600; padding: 0.5rem 1rem; border-radius: 50px; }
        .role-Admin { background: #fee2e2; color: #dc2626; }
        .role-AEW { background: #dcfce7; color: #166534; }
        .role-Market { background: #fef9c3; color: #854d0e; }
        .role-Farmer { background: #e0f2fe; color: #075985; }
        .status-Active { color: #166534; }
        .status-Suspended { color: #dc2626; }
        .table-hover tbody tr:hover { background-color: #f1f5f9; cursor: pointer; }
	</style>
</head>
<body>

<?php include __DIR__ . '/admin_sidebar.php'; ?>

<div class="main-content">
    <div class="row mb-5 align-items-end">
		<div class="row align-items-end mb-4">
		<div class="col-md-7">
			<div class="d-flex align-items-center gap-3 mb-3">
				<div class="d-flex align-items-center justify-content-center rounded-3 shadow-sm" 
					 style="width: 55px; height: 55px; background: linear-gradient(135deg, #2e7d32 0%, #1b5e20 100%) !important;">
					<i class="fa-solid fa-user-shield text-white fs-4"></i>
				</div>
				<div>
					<h2 class="fw-bold text-dark mb-0">User Roles & Access</h2>
					<div class="d-flex align-items-center gap-2 mt-1">
						<span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 rounded-pill px-3" style="font-size: 0.7rem;">
							<i class="fa-solid fa-shield-halved fa-beat-flash me-1"></i> SUPER ADMIN CONTROL
						</span>
						<p class="text-muted mb-0 small">System access control and account management</p>
					</div>
				</div>
			</div>
			
			<p class="text-muted small mb-0 ms-1">
				<i class="fa-solid fa-id-card-clip me-1"></i> 
				Authorized Personnel: <strong class="text-dark"><?php echo number_format($total_records); ?></strong> Total Accounts
			</p>
		</div>

		<div class="col-md-5 text-md-end text-start mt-3 mt-md-0">
			<button class="btn btn-success rounded-pill px-4 py-2 shadow-sm fw-bold border-0 transition-hover" 
					style="background: linear-gradient(135deg, #2e7d32 0%, #1b5e20 100%);"
					onclick="openAddUserModal()">
				<i class="fa-solid fa-user-plus me-2"></i> Create New Account
			</button>
		</div>

		<div class="col-12 mt-4">
			<hr style="height: 3px; border: none; background: linear-gradient(90deg, #2e7d32 0%, rgba(46, 125, 50, 0.1) 100%); opacity: 0.3; margin: 0;">
		</div>
	</div>

    <div class="row mb-4 g-2">
        <div class="col-md-12">
            <form action="" method="GET" class="d-flex gap-2 bg-white p-3 rounded-4 shadow-sm">
                <input type="text" name="search" class="form-control border-0 bg-light rounded-pill px-4" 
                       placeholder="Search name, username, or phone..." value="<?php echo htmlspecialchars($search); ?>">
                
                <select name="role" class="form-select border-0 bg-light rounded-pill w-auto">
                    <option value="">All Roles</option>
                    <option value="Admin" <?= $filter_role == 'Admin' ? 'selected' : '' ?>>Admin</option>
                    <option value="AEW" <?= $filter_role == 'AEW' ? 'selected' : '' ?>>AEW</option>
                    <option value="Market" <?= $filter_role == 'Market' ? 'selected' : '' ?>>Buyer/Market</option>
                    <option value="Farmer" <?= $filter_role == 'Farmer' ? 'selected' : '' ?>>Farmer</option>
                </select>

                <select name="municipality" class="form-select border-0 bg-light rounded-pill w-auto">
                    <option value="">All Towns</option>
                    <?php 
                    $muns = ['Boac', 'Buenavista', 'Gasan', 'Mogpog', 'Santa Cruz', 'Torrijos'];
                    foreach($muns as $m) {
                        $selected = ($filter_mun == $m) ? 'selected' : '';
                        echo "<option value='$m' $selected>$m</option>";
                    }
                    ?>
                </select>
                <button type="submit" class="btn btn-primary rounded-circle shadow-sm"><i class="fa-solid fa-filter"></i></button>
            </form>
        </div>
    </div>

    <div class="card user-card shadow-sm p-4 border-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>User Details</th>
                        <th>Role</th>
                        <th>Town Assigned</th>
                        <th>Account Status</th>
                        <th class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($users as $row): ?>
                    <tr>
                        <td>
                            <div class="d-flex align-items-center">
                                <div class="bg-secondary text-white rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 40px; height: 40px;">
                                    <i class="fa-solid fa-user"></i>
                                </div>
                                <div>
                                    <span class="fw-bold d-block text-dark"><?php echo htmlspecialchars($row['full_name']); ?></span>
                                    <span class="text-muted small"><?php echo $row['username']; ?></span>
                                </div>
                            </div>
                        </td>
                        <td><span class="badge-role role-<?php echo $row['role']; ?> small"><?php echo $row['role']; ?></span></td>
                        <td>
                            <i class="fa-solid fa-location-dot me-1 text-muted"></i>
                            <?php echo $row['municipality'] ?: '<span class="text-muted italic">Provincial</span>'; ?>
                        </td>
                        <td>
                            <span class="fw-bold status-<?php echo $row['status'] ?? 'Active'; ?>">
                                <i class="fa-solid fa-circle me-1" style="font-size: 0.6rem;"></i> 
                                <?php echo $row['status'] ?? 'Active'; ?>
                            </span>
                        </td>
                        <td class="text-center">
                            <div class="btn-group shadow-sm">
                                <button type="button" class="btn btn-sm btn-white border text-primary" 
                                        onclick='openEditUserModal(<?= json_encode($row); ?>)'>
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-white border text-warning" 
                                        onclick="toggleUserStatus(<?= $row['id'] ?>, '<?= $row['status'] ?? 'Active' ?>')">
                                    <i class="fa-solid fa-user-slash"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-white border text-danger" 
                                        onclick="deleteUser(<?= $row['id'] ?>)">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="userModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
            <div class="modal-header border-0 px-4 pt-4">
                <h5 class="modal-title fw-bold" id="userModalLabel">Add New User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="userForm">
                <div class="modal-body px-4">
                    <input type="hidden" name="user_id" id="user_id">
                    <div class="mb-3">
                        <label class="small fw-bold text-muted mb-1">Full Name</label>
                        <input type="text" name="full_name" id="full_name" class="form-control rounded-3" required>
                    </div>
                    <div class="mb-3">
                        <label class="small fw-bold text-muted mb-1">Username / Email</label>
                        <input type="text" name="username" id="username" class="form-control rounded-3" required>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="small fw-bold text-muted mb-1">Role</label>
                            <select name="role" id="role" class="form-select rounded-3" required>
                                <option value="Admin">Admin</option>
                                <option value="AEW">AEW</option>
                                <option value="Market">Market/Buyer</option>
                                <option value="Farmer">Farmer</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="small fw-bold text-muted mb-1">Town</label>
                            <select name="municipality" id="municipality" class="form-select rounded-3">
                                <option value="">Provincial</option>
                                <option value="Boac">Boac</option>
                                <option value="Buenavista">Buenavista</option>
                                <option value="Gasan">Gasan</option>
                                <option value="Mogpog">Mogpog</option>
                                <option value="Santa Cruz">Santa Cruz</option>
                                <option value="Torrijos">Torrijos</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="small fw-bold text-muted mb-1">Contact No.</label>
                        <input type="text" name="contact_no" id="contact_no" class="form-control rounded-3">
                    </div>
                    <div id="passwordNotice" class="alert alert-info py-2 small border-0">
                        <i class="fa-solid fa-info-circle me-1"></i> Default password: <strong>carabaohub123</strong>
                    </div>
                </div>
                <div class="modal-footer border-0 px-4 pb-4">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4" id="submitBtn">Save Account</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    const userModal = new bootstrap.Modal(document.getElementById('userModal'));
    const userForm = document.getElementById('userForm');

    // Reset para sa ADD
    function openAddUserModal() {
        userForm.reset();
        document.getElementById('user_id').value = '';
        document.getElementById('userModalLabel').innerText = 'Create New Account';
        document.getElementById('submitBtn').innerText = 'Save Account';
        document.getElementById('passwordNotice').classList.remove('d-none');
        userModal.show();
    }

    // Populate para sa EDIT
    function openEditUserModal(data) {
        userForm.reset();
        document.getElementById('user_id').value = data.id;
        document.getElementById('full_name').value = data.full_name;
        document.getElementById('username').value = data.username;
        document.getElementById('role').value = data.role;
        document.getElementById('municipality').value = data.municipality || '';
        document.getElementById('contact_no').value = data.contact_no || '';

        document.getElementById('userModalLabel').innerText = 'Update User Details';
        document.getElementById('submitBtn').innerText = 'Update Account';
        document.getElementById('passwordNotice').classList.add('d-none'); // Tago notice sa edit
        userModal.show();
    }

    userForm.onsubmit = function(e) {
        e.preventDefault();
        const formData = new FormData(userForm);
        
        fetch('process_user.php?action=save', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if(data.status === 'success') {
                Swal.fire('Success!', data.message, 'success').then(() => location.reload());
            } else {
                Swal.fire('Error', data.message, 'error');
            }
        });
    };

    function toggleUserStatus(id, currentStatus) {
        const newStatus = currentStatus === 'Active' ? 'Suspended' : 'Active';
        Swal.fire({
            title: `Set to ${newStatus}?`,
            text: `This user will be ${newStatus.toLowerCase()}.`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Yes, change it'
        }).then((result) => {
            if (result.isConfirmed) {
                fetch(`process_user.php?action=status&id=${id}&status=${newStatus}`)
                .then(res => res.json())
                .then(data => {
                    if(data.status === 'success') location.reload();
                });
            }
        });
    }

    function deleteUser(id) {
        Swal.fire({
            title: 'Delete User Permanently?',
            text: "This cannot be undone!",
            icon: 'error',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Yes, DELETE'
        }).then((result) => {
            if (result.isConfirmed) {
                fetch(`process_user.php?action=delete&id=${id}`)
                .then(res => res.json())
                .then(data => {
                    if(data.status === 'success') location.reload();
                });
            }
        });
    }
</script>
</body>
</html>