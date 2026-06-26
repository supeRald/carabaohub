<?php
require_once '../../config/db_connect.php';
header('Content-Type: application/json');

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $message = $_POST['message'] ?? '';
        $expiry_date = $_POST['expiry_date'] ?? null;
        
        // Handling Checkbox: Kung hindi naka-check, '0' ang value.
        $is_active = isset($_POST['is_active']) ? 1 : 0;

        // I-check muna natin kung may record na sa table
        $check = $pdo->query("SELECT id FROM announcements LIMIT 1")->fetch();

        if ($check) {
            // Kung may record na, i-update ang existing (ID #1 or the first row found)
            $stmt = $pdo->prepare("UPDATE announcements SET message = ?, expiry_date = ?, is_active = ? WHERE id = ?");
            $stmt->execute([$message, $expiry_date, $is_active, $check['id']]);
        } else {
            // Kung bago pa ang system at walang laman ang table
            $stmt = $pdo->prepare("INSERT INTO announcements (message, expiry_date, is_active) VALUES (?, ?, ?)");
            $stmt->execute([$message, $expiry_date, $is_active]);
        }

        echo json_encode([
            'status' => 'success', 
            'message' => 'Flash advisory has been updated.'
        ]);
    }
} catch (Exception $e) {
    echo json_encode([
        'status' => 'error', 
        'message' => 'Database Error: ' . $e->getMessage()
    ]);
}