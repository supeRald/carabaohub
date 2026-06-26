<?php
/**
 * CarabaoHub - Action Processor (Email as Username)
 * Location: admin/actions/process_approval.php
 */

ob_start();
require_once __DIR__ . '/../../config/db_connect.php';
session_start();
header('Content-Type: text/plain');

if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['Admin', 'AEW'])) {
    ob_end_clean();
    die("Error: Unauthorized Access.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = filter_var($_POST['id'], FILTER_VALIDATE_INT);
    $action = $_POST['action'] ?? ''; 

    if (!$id || empty($action)) {
        ob_end_clean();
        die("Error: Missing or Invalid Data.");
    }

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("SELECT * FROM account_requests WHERE id = ? FOR UPDATE");
        $stmt->execute([$id]);
        $request = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$request) {
            throw new Exception("Request ID not found.");
        }

        if ($request['status'] !== 'Pending') {
            throw new Exception("Request already processed.");
        }

        $updateReq = $pdo->prepare("UPDATE account_requests SET status = ?, updated_at = NOW() WHERE id = ?");
        $updateReq->execute([$action, $id]);

        if ($action === 'Approved') {
            $username = $request['email']; 
            $defaultPass = "Welcome@Hub2026"; 
            $hashedPass = password_hash($defaultPass, PASSWORD_DEFAULT);

            $userSql = "INSERT INTO users (full_name, username, password, role, municipality, status, created_at) 
                        VALUES (?, ?, ?, ?, ?, 'Active', NOW())";
            
            $userStmt = $pdo->prepare($userSql);
            $userStmt->execute([
                $request['full_name'],
                $username,
                $hashedPass,
                $request['role'],
                $request['municipality']
            ]);
        }

        $pdo->commit();
        ob_end_clean();
        echo "Success";

    } catch (Exception $e) {
        // DITO ANG FIX: inTransaction() dapat
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        ob_end_clean();
        echo "Error: " . $e->getMessage();
    }
} else {
    ob_end_clean();
    echo "Error: Invalid Request Method.";
}