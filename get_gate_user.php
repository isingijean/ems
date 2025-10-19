<?php
// get_gate_user.php - Returns the user ID assigned to a specific gate
session_start();
require "db.php";

header('Content-Type: application/json');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

$gate_id = $_GET['gate_id'] ?? null;

if (!$gate_id) {
    echo json_encode([
        'success' => false,
        'error' => 'Gate ID required',
        'user_id' => null
    ]);
    exit;
}

try {
    // Get the user currently assigned to this gate
    $stmt = $pdo->prepare("
        SELECT u.user_id, u.username, u.full_name, g.gate_name, g.gate_location, ga.assigned_at
        FROM gate_assignments ga
        JOIN users u ON ga.user_id = u.user_id
        JOIN gates g ON ga.gate_id = g.gate_id
        WHERE ga.gate_id = ? AND ga.is_active = 'YES'
        ORDER BY ga.assigned_at DESC
        LIMIT 1
    ");
    
    $stmt->execute([$gate_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result) {
        echo json_encode([
            'success' => true,
            'user_id' => $result['user_id'],
            'username' => $result['username'],
            'full_name' => $result['full_name'],
            'gate_name' => $result['gate_name'],
            'gate_location' => $result['gate_location'],
            'assigned_at' => $result['assigned_at']
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'error' => 'No user currently assigned to this gate',
            'user_id' => null
        ]);
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => 'Database error: ' . $e->getMessage(),
        'user_id' => null
    ]);
}
?>
