<?php
require_once __DIR__ . '/../config/db_connect.php';

// Check if an ID is provided
if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    
    // Fetch the specific article
    $stmt = $pdo->prepare("SELECT * FROM news_articles WHERE id = ?");
    $stmt->execute([$id]);
    $article = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($article) {
        // Return the article data as a JSON object
        echo json_encode($article);
    } else {
        // Return an error if not found
        http_response_code(404);
        echo json_encode(['error' => 'Article not found']);
    }
} else {
    http_response_code(400);
    echo json_encode(['error' => 'No ID provided']);
}
?>