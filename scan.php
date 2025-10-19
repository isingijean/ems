<?php
// scan.php - Allow ALL by default, deny only explicit NO
session_start();
require "db.php";

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET');
header('Access-Control-Allow-Headers: Content-Type');

// Handle GET request for latest scan (for the registration page)
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['get_latest']) && $_GET['get_latest'] == 'true') {
    try {
        // Get the most recent scan from the database
        $stmt = $pdo->prepare("
            SELECT tag_id 
            FROM scan_logs 
            ORDER BY scanned_at DESC 
            LIMIT 1
        ");
        $stmt->execute();
        $latestScan = $stmt->fetch(PDO::FETCH_ASSOC);
        
        echo json_encode([
            "tag_id" => $latestScan ? $latestScan['tag_id'] : '',
            "timestamp" => date('Y-m-d H:i:s')
        ]);
        exit;
        
    } catch (Exception $e) {
        echo json_encode([
            "tag_id" => "",
            "error" => "Failed to fetch latest scan"
        ]);
        exit;
    }
}

// Handle POST request from ESP32 scanner
$input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$tag_id = $input['tag_id'] ?? null;
$scanned_by = $input['scanned_by'] ?? 6;

// Validate input
if (!$tag_id) {
    http_response_code(400);
    echo json_encode([
        "status" => "error", 
        "message" => "No tag_id provided",
        "timestamp" => date('Y-m-d H:i:s')
    ]);
    exit;
}

// Sanitize inputs
$tag_id = trim($tag_id);
$scanned_by = intval($scanned_by);

try {
    // Find equipment with permission
    $stmt = $pdo->prepare("
        SELECT e.*, 
               COALESCE(p.allowed, 'YES') as allowed,  -- Default to YES
               p.valid_until 
        FROM equipment e 
        LEFT JOIN permissions p ON e.equipment_id = p.equipment_id 
        WHERE e.tag_id = ? 
        ORDER BY p.updated_at DESC 
        LIMIT 1
    ");
    $stmt->execute([$tag_id]);
    $equipment = $stmt->fetch(PDO::FETCH_ASSOC);

    // DEFAULT: ALLOW EVERYTHING
    $equipment_id = null;
    $decision = "ALLOWED";
    $allowed = "YES";
    $valid_until = null;
    $reason = "Access granted";
    $equipment_name = "Unknown Equipment";

    if ($equipment) {
        $equipment_id = $equipment['equipment_id'];
        $equipment_name = $equipment['name'];
        $allowed = $equipment['allowed'];
        $valid_until = $equipment['valid_until'];
        
        // ONLY deny if permission is explicitly NO
        if ($allowed === "NO") {
            $decision = "DENIED";
            $reason = "Permission explicitly denied";
        }
        // Otherwise, ALLOW (ignore expiration dates, unregistered equipment, etc.)
    } else {
        // Equipment not registered - STILL ALLOW
        $equipment_name = "Unregistered Equipment";
        $reason = "Unregistered equipment - default access granted";
    }

    // Get gate_id for the scanning user
    $gate_stmt = $pdo->prepare("
        SELECT ga.gate_id 
        FROM gate_assignments ga 
        WHERE ga.user_id = ? AND ga.is_active = 'YES'
        ORDER BY ga.assigned_at DESC 
        LIMIT 1
    ");
    $gate_stmt->execute([$scanned_by]);
    $gate_assignment = $gate_stmt->fetch(PDO::FETCH_ASSOC);
    $gate_id = $gate_assignment ? $gate_assignment['gate_id'] : null;

    // Insert log
    $log_stmt = $pdo->prepare("
        INSERT INTO scan_logs (equipment_id, tag_id, decision, scanned_by, gate_id, scanned_at) 
        VALUES (?, ?, ?, ?, ?, NOW())
    ");
    $log_stmt->execute([$equipment_id, $tag_id, $decision, $scanned_by, $gate_id]);
    $log_id = $pdo->lastInsertId();

    // Prepare response
    $response = [
        "status" => strtolower($decision),
        "decision" => $decision,
        "reason" => $reason,
        "log_id" => $log_id,
        "timestamp" => date('Y-m-d H:i:s'),
        "equipment" => $equipment_name,
        "permission" => [
            "allowed" => $allowed,
            "valid_until" => $valid_until
        ]
    ];

    // Return JSON for ESP32
    http_response_code(200);
    echo json_encode($response);

} catch (Exception $e) {
    // On error, default to ALLOWED for safety
    http_response_code(500);
    echo json_encode([
        "status" => "allowed", 
        "decision" => "ALLOWED",
        "reason" => "System error - default access granted",
        "timestamp" => date('Y-m-d H:i:s'),
        "equipment" => "Unknown"
    ]);
}
?>