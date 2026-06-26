<?php
require_once '../../config/db_connect.php';
header('Content-Type: application/json');

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Integrated keys: Hero Branding + Testimonials
        $allowed_keys = [
            'hero_title', 
            'hero_subtitle', 
            'agri_quote', 
            'quote_author', 
            'quote_origin'
        ];
        
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("UPDATE settings SET setting_value = ? WHERE setting_key = ?");

        $updated_count = 0;
        foreach ($_POST as $key => $value) {
            if (in_array($key, $allowed_keys)) {
                $stmt->execute([$value, $key]);
                $updated_count++;
            }
        }

        $pdo->commit();

        if ($updated_count > 0) {
            echo json_encode([
                'status' => 'success', 
                'message' => 'System settings have been updated successfully!'
            ]);
        } else {
            echo json_encode([
                'status' => 'error', 
                'message' => 'No valid settings were updated.'
            ]);
        }
    }
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode([
        'status' => 'error', 
        'message' => 'System Error: ' . $e->getMessage()
    ]);
}