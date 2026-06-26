<?php
// Siguraduhin na WALANG kahit anong space o line sa itaas nito
require_once __DIR__ . '/../config/db_connect.php';
session_start();

// Force clean output buffer
if (ob_get_length()) ob_clean();

// Detection logic
$is_ajax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') || isset($_POST['ajax']);

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // IDs and System Identifiers
        $id = $_POST['id'] ?? null;
        $rsbsa_number = $_POST['rsbsa_number'] ?? '';
        $association_cluster = $_POST['association_cluster'] ?? '';
        
        // Personal Details
        $full_name = $_POST['full_name'] ?? '';
        $gender = $_POST['gender'] ?? '';
        $birthday = !empty($_POST['birthday']) ? $_POST['birthday'] : null;
        $contact_no = $_POST['contact_no'] ?? '';
        
        // Commodity & Location
        $category = $_POST['category'] ?? '';
        $commodity = $_POST['commodity'] ?? '';
        $municipality = $_POST['municipality'] ?? '';
        $barangay = $_POST['barangay'] ?? '';
        $area_size = $_POST['area_size'] ?? 0;
        
        // Mapping
        $latitude = !empty($_POST['latitude']) ? $_POST['latitude'] : null;
        $longitude = !empty($_POST['longitude']) ? $_POST['longitude'] : null;

        if ($id) {
            // --- UPDATE MODE ---
            $sql = "UPDATE farmers SET 
                    rsbsa_number = ?, association_cluster = ?, 
                    full_name = ?, gender = ?, birthday = ?, 
                    category = ?, commodity = ?, municipality = ?, 
                    barangay = ?, area_size = ?, contact_no = ?, 
                    latitude = ?, longitude = ? 
                    WHERE id = ?";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $rsbsa_number, $association_cluster, 
                $full_name, $gender, $birthday, 
                $category, $commodity, $municipality, 
                $barangay, $area_size, $contact_no, 
                $latitude, $longitude, $id
            ]);
            
            if ($is_ajax) {
                header('Content-Type: application/json');
                echo json_encode(['status' => 'success', 'message' => 'Record updated successfully!']);
                exit;
            } else {
                header("Location: farmers_directory.php?msg=success");
                exit;
            }
        } else {
            // --- INSERT MODE (Registration) ---
            $sql = "INSERT INTO farmers (
                        rsbsa_number, association_cluster, full_name, 
                        gender, birthday, category, commodity, 
                        municipality, barangay, area_size, contact_no, 
                        latitude, longitude
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $rsbsa_number, $association_cluster, $full_name, 
                $gender, $birthday, $category, $commodity, 
                $municipality, $barangay, $area_size, $contact_no, 
                $latitude, $longitude
            ]);
            
            if ($is_ajax) {
                header('Content-Type: application/json');
                echo json_encode(['status' => 'success', 'message' => 'Stakeholder registered successfully!']);
                exit;
            } else {
                header("Location: farmers_directory.php?msg=success");
                exit;
            }
        }

    } elseif (isset($_GET['action']) && $_GET['action'] === 'delete') {
        // --- DELETE MODE ---
        $id = $_GET['id'] ?? 0;
        $stmt = $pdo->prepare("DELETE FROM farmers WHERE id = ?");
        $stmt->execute([$id]);
        
        header('Content-Type: application/json');
        echo json_encode(['status' => 'success', 'message' => 'Record deleted successfully']);
        exit;
    }
} catch (Exception $e) {
    // Siguraduhin na malinis ang buffer para JSON lang ang lalabas
    if (ob_get_length()) ob_clean(); 
    
    if ($is_ajax) {
        header('Content-Type: application/json');
        echo json_encode([
            'status' => 'error', 
            'message' => 'System Error: ' . $e->getMessage()
        ]);
    } else {
        header("Location: farmers_directory.php?msg=error");
    }
    exit;
}