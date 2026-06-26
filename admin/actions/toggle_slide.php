<?php
require_once '../../config/db_connect.php';
header('Content-Type: application/json');

if (isset($_POST['id'])) {
    $id = $_POST['id'];
    $status = $_POST['status']; // 1 for active, 0 for inactive

    $stmt = $pdo->prepare("UPDATE hero_slides SET is_active = ? WHERE id = ?");
    if($stmt->execute([$status, $id])) {
        echo json_encode(['status' => 'success', 'message' => 'Slide status updated!']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Failed to update status.']);
    }
}