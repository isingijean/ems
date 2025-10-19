<?php
// scan_fast.php - Allow ALL equipment by default, deny only explicit NO
session_start();
require "db.php";

header('Content-Type: application/json');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

// Get data from ESP32
$input = file_get_contents('php://input');
parse_str($input, $data);

$tag_id = $data['tag_id'] ?? null;
$scanned_by = $data['scanned_by'] ?? 6;

if (!$tag_id) {
    echo json_encode(["status" => "error", "decision" => "DENIED"]);
    exit;
}

try {
    // Check if equipment exists and get permission
    $stmt = $pdo->prepare("
        SELECT e.equipment_id, e.name,
               COALESCE(p.allowed, 'YES') as allowed,  -- Default to YES if no permission record
               p.valid_until
        FROM equipment e
        LEFT JOIN permissions p ON e.equipment_id = p.equipment_id
        WHERE e.tag_id = ?
        LIMIT 1
    ");
    
    $stmt->execute([$tag_id]);
    $equipment = $stmt->fetch(PDO::FETCH_ASSOC);

    $decision = "ALLOWED";  // Default decision is ALLOWED for everything
    $equipment_id = null;
    $reason = "Access granted";
    $equipment_name = "Unknown Equipment";

    if ($equipment) {
        $equipment_id = $equipment['equipment_id'];
        $equipment_name = $equipment['name'];
        
        // ONLY deny if permission is explicitly set to "NO"
        if ($equipment['allowed'] === "NO") {
            $decision = "DENIED";
            $reason = "Permission explicitly denied";
        }
        // If permission is YES with expiration, still allow (ignore expiration)
        // If no permission record exists, allow by default
    } else {
        // Equipment not registered - STILL ALLOW by default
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

    // Fast log insert with gate_id
    $log_stmt = $pdo->prepare("
        INSERT INTO scan_logs (equipment_id, tag_id, decision, scanned_by, gate_id, scanned_at) 
        VALUES (?, ?, ?, ?, ?, NOW())
    ");
    $log_stmt->execute([$equipment_id, $tag_id, $decision, $scanned_by, $gate_id]);

    // Response
    echo json_encode([
        "status" => strtolower($decision),
        "decision" => $decision,
        "reason" => $reason,
        "equipment" => $equipment_name
    ]);

} catch (Exception $e) {
    // On error, default to ALLOWED for safety
    echo json_encode([
        "status" => "allowed", 
        "decision" => "ALLOWED",
        "reason" => "System error - default access granted",
        "equipment" => "Unknown"
    ]);
}
?>