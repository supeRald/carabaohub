<?php
session_start(); // Mahalaga ito para mabasa ang sino ang naka-login
require_once __DIR__ . '/../config/db_connect.php';
header('Content-Type: application/json');

// Kunin ang ID ng naka-login na admin. 
// Siguraduhin na 'admin_id' o 'user_id' ang tawag mo sa session variable mo.
$current_author_id = $_SESSION['user_id'] ?? null; 

// --- 1. HANDLE DELETE ---
if (isset($_GET['action']) && $_GET['action'] === 'delete') {
    $id = $_GET['id'];
    
    $stmtImg = $pdo->prepare("SELECT image_featured FROM news_articles WHERE id = ?");
    $stmtImg->execute([$id]);
    $oldImg = $stmtImg->fetchColumn();
    if ($oldImg && file_exists("../" . $oldImg)) {
        unlink("../" . $oldImg);
    }

    $stmt = $pdo->prepare("DELETE FROM news_articles WHERE id = ?");
    if ($stmt->execute([$id])) {
        echo json_encode(['status' => 'success']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Failed to delete article.']);
    }
    exit;
}

// --- 2. HANDLE ADD / UPDATE ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? '';
    $category = $_POST['category'];
    $title = $_POST['title'];
    $content = $_POST['content'];
    $is_featured = isset($_POST['is_featured']) ? 1 : 0;
    
    if ($is_featured == 1) {
        $pdo->prepare("UPDATE news_articles SET is_featured = 0")->execute();
    }

    $image_path = null;
    if (isset($_FILES['image_featured']) && $_FILES['image_featured']['error'] === 0) {
        $target_dir = "../assets/uploads/news/";
        if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
        
        $file_ext = pathinfo($_FILES["image_featured"]["name"], PATHINFO_EXTENSION);
        $file_name = "news_" . time() . "." . $file_ext;
        $target_file = $target_dir . $file_name;

        if (move_uploaded_file($_FILES["image_featured"]["tmp_name"], $target_file)) {
            $image_path = "assets/uploads/news/" . $file_name;
            
            if (!empty($id)) {
                $stmtOld = $pdo->prepare("SELECT image_featured FROM news_articles WHERE id = ?");
                $stmtOld->execute([$id]);
                $oldPath = $stmtOld->fetchColumn();
                if ($oldPath && file_exists("../" . $oldPath)) {
                    unlink("../" . $oldPath);
                }
            }
        }
    }

    try {
        if (empty($id)) {
            // --- NEW ARTICLE ---
            // Dinagdagan natin ng author_id column dito
            $sql = "INSERT INTO news_articles (category, title, content, image_featured, author_id, is_featured) 
                    VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$category, $title, $content, $image_path, $current_author_id, $is_featured]);
            echo json_encode(['status' => 'success', 'message' => 'Article published successfully!']);
        } else {
            // --- UPDATE ARTICLE ---
            // Karaniwan, hindi na natin binabago ang author_id sa edit para manatili ang credit sa original creator.
            if ($image_path) {
                $sql = "UPDATE news_articles SET category=?, title=?, content=?, image_featured=?, is_featured=? WHERE id=?";
                $params = [$category, $title, $content, $image_path, $is_featured, $id];
            } else {
                $sql = "UPDATE news_articles SET category=?, title=?, content=?, is_featured=? WHERE id=?";
                $params = [$category, $title, $content, $is_featured, $id];
            }
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            echo json_encode(['status' => 'success', 'message' => 'Article updated successfully!']);
        }
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
    exit;
}