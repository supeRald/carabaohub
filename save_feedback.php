<?php
require_once 'config/db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $article_id = $_POST['article_id'] ?? 0;
    $type = $_POST['type'] ?? '';
    $user_ip = $_SERVER['REMOTE_ADDR'];

    if ($article_id > 0 && ($type === 'up' || $type === 'down')) {
        // Simple Spam Check: Isang feedback lang per IP per Article
        $check = $pdo->prepare("SELECT id FROM article_feedback WHERE article_id = ? AND user_ip = ?");
        $check->execute([$article_id, $user_ip]);
        
        if ($check->rowCount() == 0) {
            $stmt = $pdo->prepare("INSERT INTO article_feedback (article_id, user_ip, feedback_type) VALUES (?, ?, ?)");
            if ($stmt->execute([$article_id, $user_ip, $type])) {
                echo json_encode(['status' => 'success', 'message' => 'Salamat sa feedback!']);
            }
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Naka-vote ka na sa article na ito.']);
        }
    }
}
?>