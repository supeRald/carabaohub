<?php
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../includes/auth_check.php';

checkRole(['Admin', 'AEW']);

header('Content-Type: application/json');

// 1. Handle FORM DATA (New Registration OR Full Master Edit)
if (!empty($_POST)) {
    try {
        // Kunin ang prod_id (ito ang hidden input sa edit modal)
        $prod_id = $_POST['prod_id'] ?? null;

        if ($prod_id) {
            // --- MASTER EDIT / INVENTORY CORRECTION ---
            // Inalis ko ang date_started sa UPDATE kung ayaw mong mabago ang original start date, 
            // O kaya dapat magdagdag ka ng date input sa modal.
            
            $sql = "UPDATE production_monitoring SET 
                    initial_qty = ?, 
                    dead_qty = ?, 
                    transferred_qty = ?, 
                    condition_status = ?, 
                    remarks = ? 
                    WHERE id = ?";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                (int)$_POST['initial_qty'],
                (int)($_POST['dead_qty'] ?? 0),        // Nilagyan ng default 0
                (int)($_POST['transferred_qty'] ?? 0), // Nilagyan ng default 0
                $_POST['condition_status'],
                $_POST['remarks'],
                $prod_id
            ]);
            $message = "Master record corrected successfully!";
        } else {
            // --- NEW RESOURCE REGISTRATION ---
            $sql = "INSERT INTO production_monitoring (
                        farmer_id, category, commodity_name, initial_qty, date_started, remarks
                    ) VALUES (?, ?, ?, ?, ?, ?)";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $_POST['farmer_id'],
                $_POST['category'],
                $_POST['commodity_name'],
                (int)$_POST['initial_qty'],
                $_POST['date_started'],
                "Initial inventory registered on " . date('Y-m-d')
            ]);
            $message = "New resource registered to Farmer profile!";
        }

        echo json_encode(['status' => 'success', 'message' => $message]);
    } catch (Exception $e) {
        // I-return ang mismong PDO error para makita natin kung may kulang na column
        echo json_encode(['status' => 'error', 'message' => "DB Error: " . $e->getMessage()]);
    }
    exit;
}

// 2. Handle SMART AJAX UPDATES (Inventory Adjustments)
$input = json_decode(file_get_contents('php://input'), true);

if ($input) {
    $id = $input['id'];
    $action = $input['action'];
    $data = $input['data'];

    try {
        if ($action === 'inventory_adjustment') {
            $qty = (int)$data['qty'];
            $type = $data['type']; // 'dead', 'theft', 'sold', 'transfer'
            $cause = $data['cause']; // e.g., "Nakagat ng ahas", "Ninakaw sa pastulan"
            $date = date('Y-m-d');

            // --- SMART LOGIC: Determine which column to impact ---
            // 'dead' and 'theft' go to dead_qty column (Losses)
            // 'sold' and 'transfer' go to transferred_qty column (Disposals)
            $column = ($type === 'dead' || $type === 'theft') ? 'dead_qty' : 'transferred_qty';
            
            // Intelligence: Gumawa ng narrative note para sa Remarks history
            $status_label = strtoupper($type);
            $note = "\n[{$status_label} | {$date}]: {$qty} head/s - Detail: {$cause}";

            // Auto-update Condition Status if they report death or theft
            $new_condition = ($type === 'dead' || $type === 'theft') ? 'Stressed' : 'Healthy';

            $sql = "UPDATE production_monitoring SET 
                    {$column} = {$column} + ?, 
                    condition_status = ?,
                    remarks = CONCAT(IFNULL(remarks,''), ?) 
                    WHERE id = ?";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$qty, $new_condition, $note, $id]);
            
            $msg = "Inventory adjusted: Recorded {$qty} as {$type} due to '{$cause}'.";
            echo json_encode(['status' => 'success', 'message' => $msg]);
        } 
        
        elseif ($action === 'remarks') {
            // General Observation Update
            $note = "\n[OBSERVATION | " . date('Y-m-d') . "]: " . $data;
            $stmt = $pdo->prepare("UPDATE production_monitoring SET remarks = CONCAT(IFNULL(remarks,''), ?) WHERE id = ?");
            $stmt->execute([$note, $id]);
            echo json_encode(['status' => 'success', 'message' => 'Observation logged.']);
        }

    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
    exit;
}