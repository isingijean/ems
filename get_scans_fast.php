<?php
session_start();
require "db.php";

header('Content-Type: application/json');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

try {
    $last_id = isset($_GET['last_id']) ? intval($_GET['last_id']) : 0;
    $gate_id = $_SESSION['selected_gate_id'] ?? null;
    
    // Set session start time if not already set (for current session only)
    if (!isset($_SESSION['session_start_time'])) {
        $_SESSION['session_start_time'] = date('Y-m-d H:i:s');
    }
    $session_start_time = $_SESSION['session_start_time'];

    // Ultra-fast query with only essential fields and optimized joins
    $query = "
        SELECT 
            sl.log_id,
            sl.decision,
            e.name as equipment_name,
            eu.full_name as assigned_user,
            COALESCE(p.allowed, 'NO') as permission_allowed,
            sl.scanned_at
        FROM scan_logs sl
        LEFT JOIN equipment e ON sl.equipment_id = e.equipment_id
        LEFT JOIN assignments a ON (e.equipment_id = a.equipment_id AND a.return_date IS NULL)
        LEFT JOIN equipment_users eu ON a.equipment_user_id = eu.user_id
        LEFT JOIN permissions p ON e.equipment_id = p.equipment_id
        WHERE sl.log_id > ? AND sl.scanned_at >= ?
    ";
    
    $params = [$last_id, $session_start_time];
    
    // Filter by selected gate if available
    if ($gate_id) {
        $query .= " AND sl.gate_id = ?";
        $params[] = $gate_id;
    }
    
    $query .= " ORDER BY sl.log_id ASC LIMIT 10";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $scans = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Minimal JSON response
    echo json_encode([
        'success' => true,
        'scans' => $scans,
        'timestamp' => time()
    ]);

} catch (Exception $e) {
    // Fast error response
    echo json_encode([
        'success' => false,
        'error' => 'Scan fetch failed'
    ]);
}
?>