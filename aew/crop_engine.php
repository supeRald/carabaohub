<?php
/**
 * Intelligent Crop Stage Engine
 * Calculates biological growth based on the planting date vs. Crop Library DNA
 */

function getDetailedCropStage($planting_date, $lib, $current_status = 'Standing') {
    // If already harvested, don't calculate stages
    if ($current_status === 'Harvested') {
        return ['stage' => 'Harvested', 'color' => 'secondary', 'icon' => 'fa-check-double'];
    }

    $start = new DateTime($planting_date);
    $now = new DateTime();
    
    // Safety check: if planting date is in the future
    if ($now < $start) {
        return ['stage' => 'Scheduled', 'color' => 'muted', 'icon' => 'fa-calendar'];
    }

    $days_passed = $start->diff($now)->days;

    // Biological Logic Gates
    if ($days_passed < $lib['days_to_veg']) {
        return ['stage' => 'Seedling Stage', 'color' => 'info', 'icon' => 'fa-seedling'];
    } elseif ($days_passed < $lib['days_to_rep']) {
        return ['stage' => 'Vegetative Stage', 'color' => 'primary', 'icon' => 'fa-leaf'];
    } elseif ($days_passed < $lib['days_to_mat']) {
        return ['stage' => 'Reproductive Stage', 'color' => 'warning', 'icon' => 'fa-bahai'];
    } elseif ($days_passed < $lib['total_days']) {
        return ['stage' => 'Maturing Stage', 'color' => 'success', 'icon' => 'fa-wheat-awn'];
    } else {
        return ['stage' => 'Ready for Harvest', 'color' => 'dark', 'icon' => 'fa-basket-shopping'];
    }
}

function calculateProgress($planting_date, $total_days) {
    $start = new DateTime($planting_date);
    $now = new DateTime();
    
    if ($now < $start) return 0;

    $days_passed = $start->diff($now)->days;
    
    // Formula: (Elapsed / Total) * 100
    $percent = ($days_passed / $total_days) * 100;
    
    // Cap between 0 and 100
    return round(min(100, max(0, $percent)));
}

/**
 * Futuristic Add-on: Calculate Estimated Harvest Date
 */
function getEstimatedHarvest($planting_date, $total_days) {
    $date = new DateTime($planting_date);
    $date->modify("+$total_days days");
    return $date->format('M d, Y');
}
?>