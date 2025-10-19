<?php
session_start();
require "db.php";

header('Content-Type: application/json');

try {
    $last_id = isset($_GET['last_id']) ? intval($_GET['last_id']) : 0;

    // Get only essential scan information
    $stmt = $pdo->prepare("
        SELECT 
            sl.log_id,
            sl.tag_id,
            sl.decision,
            sl.scanned_at,
            
            -- Essential Equipment Information
            e.name as equipment_name,
            
            -- Essential Assignment Information
            eu.full_name as assigned_user,
            
            -- Essential Permission Information
            p.allowed as permission_allowed
            
        FROM scan_logs sl
        LEFT JOIN equipment e ON sl.equipment_id = e.equipment_id
        LEFT JOIN assignments a ON e.equipment_id = a.equipment_id AND a.return_date IS NULL
        LEFT JOIN equipment_users eu ON a.equipment_user_id = eu.user_id
        LEFT JOIN permissions p ON e.equipment_id = p.equipment_id
        WHERE sl.log_id > ?
        ORDER BY sl.scanned_at ASC
        LIMIT 20
    ");
    
    $stmt->execute([$last_id]);
    $scans = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'scans' => $scans
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>