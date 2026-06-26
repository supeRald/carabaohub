<?php
require_once __DIR__ . '/../config/db_connect.php';
header('Content-Type: application/json');

$action = $_GET['action'] ?? '';

if ($action == 'save') {
    $user_id = $_POST['user_id'] ?? '';
    $full_name = $_POST['full_name'];
    $username = $_POST['username'];
    $role = $_POST['role'];
    $municipality = $_POST['municipality'];
    $contact_no = $_POST['contact_no'];

    if (empty($user_id)) {
        // Create NEW
        $password = password_hash("carabaohub123", PASSWORD_DEFAULT);
        $sql = "INSERT INTO users (full_name, username, password, role, municipality, contact_no, status) VALUES (?, ?, ?, ?, ?, ?, 'Active')";
        $stmt = $pdo->prepare($sql);
        $res = $stmt->execute([$full_name, $username, $password, $role, $municipality, $contact_no]);
        $msg = "Account created successfully!";
    } else {
        // UPDATE Existing
        $sql = "UPDATE users SET full_name=?, username=?, role=?, municipality=?, contact_no=? WHERE id=?";
        $stmt = $pdo->prepare($sql);
        $res = $stmt->execute([$full_name, $username, $role, $municipality, $contact_no, $user_id]);
        $msg = "Account updated successfully!";
    }

    echo json_encode(['status' => $res ? 'success' : 'error', 'message' => $msg]);
}

if ($action == 'status') {
    $id = $_GET['id'];
    $status = $_GET['status'];
    $stmt = $pdo->prepare("UPDATE users SET status = ? WHERE id = ?");
    $res = $stmt->execute([$status, $id]);
    echo json_encode(['status' => $res ? 'success' : 'error']);
}

if ($action == 'delete') {
    $id = $_GET['id'];
    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
    $res = $stmt->execute([$id]);
    echo json_encode(['status' => $res ? 'success' : 'error']);
}

// (Status Toggle Part)
if ($_GET['action'] == 'status') {
    $id = $_GET['id'];
    $newStatus = $_GET['status']; // 'Active' or 'Suspended'

    $stmt = $pdo->prepare("UPDATE users SET status = ? WHERE id = ?");
    $res = $stmt->execute([$newStatus, $id]);

    if ($res) {
        echo json_encode(['status' => 'success']);
    } else {
        echo json_encode(['status' => 'error']);
    }
    exit;
}