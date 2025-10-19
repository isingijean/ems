<?php
// get_mode.php - Returns the current mode for ESP32 devices
session_start();
require "db.php";

header('Content-Type: text/plain');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

$device_id = $_GET['device_id'] ?? 'esp32_gate_1';

try {
    // Get the current mode for the device
    $stmt = $pdo->prepare("SELECT mode FROM device_modes WHERE device_id = ? ORDER BY updated_at DESC LIMIT 1");
    $stmt->execute([$device_id]);
    $result = $stmt->fetch();
    
    if ($result) {
        echo $result['mode'];
    } else {
        // Default mode if no record found
        echo "SCAN";
    }
} catch (Exception $e) {
    // Default to SCAN mode on error
    echo "SCAN";
}
?>