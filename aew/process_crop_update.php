<?php
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../includes/auth_check.php';

checkRole(['Admin', 'AEW']);

header('Content-Type: application/json');

/**
 * CARABAOHUB CONSOLIDATED PROCESSOR
 * Handles: New Planting, Full Record Correction, Remarks, Damage Reports, and Crop Library
 */

// 1. Handle FORM DATA (POST)
if (!empty($_POST)) {
    try {
        $action = $_POST['action'] ?? null;
        $monitoring_id = $_POST['monitoring_id'] ?? null;

        // --- NEW CROP LIBRARY REGISTRATION ---
        if ($action === 'add_to_library') {
            $sql = "INSERT INTO crop_library (
                        crop_name, category, days_to_veg, days_to_rep, 
                        days_to_mat, total_days, expected_yield, unit, description
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $_POST['crop_name'],
                $_POST['category'],
                $_POST['days_to_veg'],
                $_POST['days_to_rep'],
                $_POST['days_to_mat'],
                $_POST['total_days'],
                $_POST['expected_yield'] ?? 0,
                $_POST['unit'] ?? 'metric tons',
                $_POST['description'] ?? ''
            ]);
            $message = "New crop DNA added to library successfully!";
        }

        // --- MASTER EDIT / CORRECTION ---
        elseif ($monitoring_id) {
            $sql = "UPDATE crop_monitorings SET 
                    area_planted = ?, 
                    planting_date = ?, 
                    status = ?, 
                    damage_percent = ?, 
                    damage_cause = ?, 
                    remarks = ? 
                    WHERE id = ?";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $_POST['area_planted'],
                $_POST['planting_date'],
                $_POST['status'],
                $_POST['damage_percent'] ?? 0,
                $_POST['damage_cause'] ?? '',
                $_POST['remarks'] ?? '',
                $monitoring_id
            ]);
            $message = "Record successfully corrected!";
        } 

        // --- NEW PLANTING REGISTRATION ---
        else {
            $sql = "INSERT INTO crop_monitorings (
                        farmer_id, crop_id, area_planted, planting_date, status, remarks
                    ) VALUES (?, ?, ?, ?, 'Standing', ?)";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $_POST['farmer_id'],
                $_POST['crop_id'],
                $_POST['area'], 
                $_POST['planting_date'],
                "Initial planting record created."
            ]);
            $message = "New planting registered successfully!";
        }

        echo json_encode(['status' => 'success', 'message' => $message]);
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
    exit;
}

// 2. Handle JSON UPDATES (Quick Comments, Damage Reports, or Library Deletion)
$input = json_decode(file_get_contents('php://input'), true);

if ($input) {
    // Siguraduhin na may laman ang variables para maiwasan ang undefined index notice
    $id = $input['id'] ?? null;
    $action = $input['action'] ?? null;
    $data = $input['data'] ?? null;

    try {
        if ($action === 'remarks') {
            // Just updating the field observation log
            $stmt = $pdo->prepare("UPDATE crop_monitorings SET remarks = ? WHERE id = ?");
            $stmt->execute([$data, $id]);
            $msg = "Field observation updated.";
        } 
        elseif ($action === 'damage') {
            // Quick calamity report
            $stmt = $pdo->prepare("UPDATE crop_monitorings SET 
                                    status = 'Damaged', 
                                    damage_cause = ?, 
                                    damage_percent = ?, 
                                    remarks = CONCAT(IFNULL(remarks,''), ?) 
                                   WHERE id = ?");
            
            $note = "\n[Auto-Report: " . $data['percent'] . "% damage due to " . $data['cause'] . "]";
            $stmt->execute([$data['cause'], $data['percent'], $note, $id]);
            $msg = "Calamity report recorded.";
        }
        // --- NEW ACTION: DELETE FROM LIBRARY ---
        elseif ($action === 'delete_library') {
            if (!$id) throw new Exception("ID is required for deletion.");
            
            $stmt = $pdo->prepare("DELETE FROM crop_library WHERE id = ?");
            $stmt->execute([$id]);
            $msg = "Crop protocol successfully removed from DNA library.";
        }
        else {
            throw new Exception("Invalid action requested.");
        }

        echo json_encode(['status' => 'success', 'message' => $msg]);
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
    exit;
}