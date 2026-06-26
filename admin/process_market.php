<?php
require_once __DIR__ . '/../config/db_connect.php';
header('Content-Type: application/json');

// --- HANDLE DELETE ---
if (isset($_GET['action']) && $_GET['action'] === 'delete') {
    $id = $_GET['id'];
    $stmt = $pdo->prepare("DELETE FROM marketplace WHERE id = ?");
    if ($stmt->execute([$id])) {
        echo json_encode(['status' => 'success']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Failed to delete']);
    }
    exit;
}

// --- HANDLE ADD / UPDATE ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? '';
    $farmer_id = $_POST['farmer_id'];
    $item_name = $_POST['item_name'];
    $category = $_POST['category'];
    $price = $_POST['price'];
    $status = $_POST['status'];
    
    // Image Upload Handling
    $image_path = null;
    if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] === 0) {
        $target_dir = "../assets/uploads/market/";
        if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
        
        $file_ext = pathinfo($_FILES["product_image"]["name"], PATHINFO_EXTENSION);
        $file_name = time() . "_" . uniqid() . "." . $file_ext;
        $target_file = $target_dir . $file_name;

        if (move_uploaded_file($_FILES["product_image"]["tmp_name"], $target_file)) {
            $image_path = $target_file;
        }
    }

    try {
        if (empty($id)) {
            // NEW ITEM
            $sql = "INSERT INTO marketplace (farmer_id, item_name, category, price, status, image_path) VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$farmer_id, $item_name, $category, $price, $status, $image_path]);
            echo json_encode(['status' => 'success', 'message' => 'Product listed successfully!']);
        } else {
            // UPDATE ITEM
            if ($image_path) {
                $sql = "UPDATE marketplace SET farmer_id=?, item_name=?, category=?, price=?, status=?, image_path=? WHERE id=?";
                $params = [$farmer_id, $item_name, $category, $price, $status, $image_path, $id];
            } else {
                $sql = "UPDATE marketplace SET farmer_id=?, item_name=?, category=?, price=?, status=? WHERE id=?";
                $params = [$farmer_id, $item_name, $category, $price, $status, $id];
            }
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            echo json_encode(['status' => 'success', 'message' => 'Listing updated!']);
        }
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
    exit;
}