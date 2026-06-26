<?php
require_once __DIR__ . '/../config/db_connect.php';
// Include auth check to ensure only Admin/AEW can run this script
require_once __DIR__ . '/../includes/auth_check.php'; 
checkRole(['Admin', 'AEW']); 

header('Content-Type: application/json');

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Collect data from the hidden fields and visible inputs
        $farmer_id    = $_POST['farmer_id']    ?? null;
        $full_name    = $_POST['full_name']    ?? null;
        $username     = $_POST['username']     ?? null;
        $password_raw = $_POST['password']     ?? null;
        $municipality = $_POST['municipality'] ?? null;
        $contact_no   = $_POST['contact_no']   ?? null;
        
        // FORCE the role to 'Farmer' for this specific process
        $role = 'Farmer'; 

        // Basic Validation
        if (!$farmer_id || !$username || !$password_raw) {
            echo json_encode(['status' => 'error', 'message' => 'Missing required fields!']);
            exit;
        }

        // 1. Check if username exists
        $check = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $check->execute([$username]);
        if ($check->rowCount() > 0) {
            echo json_encode(['status' => 'error', 'message' => 'Username is already taken!']);
            exit;
        }

        // 2. Hash the password
        $password_hashed = password_hash($password_raw, PASSWORD_DEFAULT);

        // 3. Insert into users table
        $sql = "INSERT INTO users (farmer_id, full_name, username, password, role, municipality, contact_no) 
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $result = $stmt->execute([
            $farmer_id, 
            $full_name, 
            $username, 
            $password_hashed, 
            $role, 
            $municipality, 
            $contact_no
        ]);

        if ($result) {
            echo json_encode(['status' => 'success', 'message' => "Account for $full_name successfully authorized!"]);
        } else {
            throw new Exception("Failed to insert record.");
        }
        exit;
    }
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => 'System Error: ' . $e->getMessage()]);
}