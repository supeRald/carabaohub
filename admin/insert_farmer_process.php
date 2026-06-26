<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/db_connect.php';

// Detect if the request is AJAX (from the modal)
$isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest' || isset($_GET['ajax']);

// --- 1. HANDLE DELETE ACTION ---
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    try {
        $stmt = $pdo->prepare("DELETE FROM farmers WHERE id = ?");
        $stmt->execute([$_GET['id']]);
        
        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode(['status' => 'success', 'message' => 'Record deleted successfully']);
            exit;
        }
        header("Location: farmers_list.php?status=deleted");
        exit();
    } catch (PDOException $e) {
        if ($isAjax) {
            header('Content-Type: application/json');
            http_response_code(500);
            echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
            exit;
        }
        header("Location: farmers_list.php?status=error&msg=" . urlencode($e->getMessage()));
        exit();
    }
}

// --- 2. HANDLE UPSERT (INSERT OR UPDATE) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Collect and sanitize inputs
    $id                 = $_POST['id'] ?? null;
    $rsbsa_number       = $_POST['rsbsa_number'] ?? null;
    $full_name          = $_POST['full_name'] ?? '';
    $gender             = $_POST['gender'] ?? null;
    $birthday           = !empty($_POST['birthday']) ? $_POST['birthday'] : null;
    $contact_no         = $_POST['contact_no'] ?? '';
    $category           = $_POST['category'] ?? 'Farmer';
    $commodity          = $_POST['commodity'] ?? '';
    $municipality       = $_POST['municipality'] ?? '';
    $barangay           = $_POST['barangay'] ?? '';
    $association_cluster = $_POST['association_cluster'] ?? null;
    $area_size          = (!empty($_POST['area_size'])) ? $_POST['area_size'] : 0;
    
    // Coordinates
    $lat                = (!empty($_POST['latitude']))  ? $_POST['latitude']  : null;
    $lng                = (!empty($_POST['longitude'])) ? $_POST['longitude'] : null;

    try {
        if (!empty($id)) {
            // --- UPDATE LOGIC ---
            $sql = "UPDATE farmers SET 
                    rsbsa_number = ?, 
                    full_name = ?, 
                    gender = ?, 
                    birthday = ?, 
                    contact_no = ?, 
                    category = ?, 
                    commodity = ?, 
                    municipality = ?, 
                    barangay = ?, 
                    association_cluster = ?, 
                    area_size = ?, 
                    latitude = COALESCE(?, latitude), 
                    longitude = COALESCE(?, longitude) 
                    WHERE id = ?";
            
            $params = [
                $rsbsa_number, $full_name, $gender, $birthday, $contact_no, 
                $category, $commodity, $municipality, $barangay, 
                $association_cluster, $area_size, $lat, $lng, $id
            ];
            $status = "updated";
        } else {
            // --- INSERT LOGIC ---
            $sql = "INSERT INTO farmers (
                        rsbsa_number, full_name, gender, birthday, contact_no, 
                        category, commodity, municipality, barangay, 
                        association_cluster, area_size, latitude, longitude
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $params = [
                $rsbsa_number, $full_name, $gender, $birthday, $contact_no, 
                $category, $commodity, $municipality, $barangay, 
                $association_cluster, $area_size, $lat, $lng
            ];
            $status = "success";
        }
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode(['status' => 'success', 'message' => $status]);
            exit;
        }

        header("Location: farmers_list.php?status=$status&name=" . urlencode($full_name));
        exit();

    } catch (PDOException $e) {
        if ($isAjax) {
            header('Content-Type: application/json');
            http_response_code(500);
            echo json_encode(['status' => 'error', 'message' => "Database Error: " . $e->getMessage()]);
            exit;
        }
        header("Location: add_farmer.php?status=error&msg=" . urlencode($e->getMessage()));
        exit();
    }
} else {
    header("Location: farmers_list.php");
    exit();
}