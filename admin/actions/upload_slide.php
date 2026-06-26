<?php
require_once '../../config/db_connect.php';
header('Content-Type: application/json');

if (isset($_FILES['slide_image'])) {
    $target_dir = "../../images/slider/";
    if (!file_exists($target_dir)) mkdir($target_dir, 0777, true);
    
    $file_ext = pathinfo($_FILES["slide_image"]["name"], PATHINFO_EXTENSION);
    $file_name = "slide_" . time() . "." . $file_ext;
    $target_file = $target_dir . $file_name;
    $db_path = "images/slider/" . $file_name;

    if (move_uploaded_file($_FILES["slide_image"]["tmp_name"], $target_file)) {
        // Ginagamit ang 'description' column base sa structure mo
        $stmt = $pdo->prepare("INSERT INTO hero_slides (image_path, title, description, is_active) VALUES (?, ?, ?, 1)");
        $stmt->execute([$db_path, $_POST['title'], $_POST['description'] ?? '']);
        echo json_encode(['status' => 'success', 'message' => 'New hero slide uploaded and set to Active!']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Failed to move uploaded file.']);
    }
}