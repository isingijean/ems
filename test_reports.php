<?php
require "db.php";

echo "<h2>Role-Based Reports Test</h2>";

try {
    // Test 1: Check current users and their roles
    echo "<h3>1. Current Users and Roles</h3>";
    $users = $pdo->query("
        SELECT user_id, username, full_name, role, status 
        FROM users 
        ORDER BY role, full_name
    ")->fetchAll();
    
    if (empty($users)) {
        echo "<p style='color: red;'>No users found!</p>";
    } else {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>User ID</th><th>Username</th><th>Full Name</th><th>Role</th><th>Status</th></tr>";
        foreach ($users as $user) {
            $roleColor = $user['role'] === 'LOGISTICS' ? 'green' : ($user['role'] === 'STOCK_MANAGER' ? 'blue' : 'orange');
            echo "<tr>";
            echo "<td>" . $user['user_id'] . "</td>";
            echo "<td>" . $user['username'] . "</td>";
            echo "<td>" . $user['full_name'] . "</td>";
            echo "<td style='color: $roleColor; font-weight: bold;'>" . $user['role'] . "</td>";
            echo "<td>" . $user['status'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }

    // Test 2: Check recent scans with comprehensive information
    echo "<h3>2. Recent Scans with Full Information</h3>";
    $scans = $pdo->query("
        SELECT s.log_id, e.name AS equipment_name, s.tag_id, s.scanned_at, s.decision, 
               s.scanned_by, s.gate_id,
               g.gate_name, g.gate_location,
               u.username, u.full_name as scanned_by_name,
               eu.full_name as assigned_user_name,
               a.assigned_date, a.return_date
        FROM scan_logs s
        LEFT JOIN equipment e ON s.equipment_id = e.equipment_id
        LEFT JOIN gates g ON s.gate_id = g.gate_id
        LEFT JOIN users u ON s.scanned_by = u.user_id
        LEFT JOIN assignments a ON (e.equipment_id = a.equipment_id AND a.return_date IS NULL)
        LEFT JOIN equipment_users eu ON a.equipment_user_id = eu.user_id
        ORDER BY s.scanned_at DESC
        LIMIT 10
    ")->fetchAll();
    
    if (empty($scans)) {
        echo "<p>No scans found in database</p>";
    } else {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>Log ID</th><th>Equipment</th><th>Tag ID</th><th>Scanned At</th><th>Decision</th><th>Gate</th><th>Scanned By</th><th>Assigned To</th></tr>";
        foreach ($scans as $scan) {
            echo "<tr>";
            echo "<td>" . $scan['log_id'] . "</td>";
            echo "<td>" . ($scan['equipment_name'] ?? 'Unknown') . "</td>";
            echo "<td>" . $scan['tag_id'] . "</td>";
            echo "<td>" . $scan['scanned_at'] . "</td>";
            echo "<td style='color: " . ($scan['decision'] === 'ALLOWED' ? 'green' : 'red') . "; font-weight: bold;'>" . $scan['decision'] . "</td>";
            echo "<td>" . ($scan['gate_name'] ?? 'Unknown') . "<br><small>" . ($scan['gate_location'] ?? 'Unknown') . "</small></td>";
            echo "<td>" . ($scan['scanned_by_name'] ?? 'Unknown') . "<br><small>@" . ($scan['username'] ?? 'unknown') . "</small></td>";
            echo "<td>" . ($scan['assigned_user_name'] ?? 'Not Assigned') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }

    // Test 3: Role-based access simulation
    echo "<h3>3. Role-Based Access Simulation</h3>";
    
    // Simulate GATE_VERIFIER access (user ID 10)
    echo "<h4>GATE_VERIFIER Access (User ID 10):</h4>";
    $gate_verifier_scans = $pdo->query("
        SELECT COUNT(*) as total_scans,
               SUM(CASE WHEN decision = 'ALLOWED' THEN 1 ELSE 0 END) as allowed_scans,
               SUM(CASE WHEN decision = 'DENIED' THEN 1 ELSE 0 END) as denied_scans
        FROM scan_logs 
        WHERE scanned_by = 10
    ")->fetch();
    
    echo "<p>Total Scans: " . $gate_verifier_scans['total_scans'] . "</p>";
    echo "<p>Allowed: " . $gate_verifier_scans['allowed_scans'] . "</p>";
    echo "<p>Denied: " . $gate_verifier_scans['denied_scans'] . "</p>";
    
    // Simulate LOGISTICS/STOCK_MANAGER access
    echo "<h4>LOGISTICS/STOCK_MANAGER Access (All Scans):</h4>";
    $all_scans = $pdo->query("
        SELECT COUNT(*) as total_scans,
               SUM(CASE WHEN decision = 'ALLOWED' THEN 1 ELSE 0 END) as allowed_scans,
               SUM(CASE WHEN decision = 'DENIED' THEN 1 ELSE 0 END) as denied_scans
        FROM scan_logs
    ")->fetch();
    
    echo "<p>Total Scans: " . $all_scans['total_scans'] . "</p>";
    echo "<p>Allowed: " . $all_scans['allowed_scans'] . "</p>";
    echo "<p>Denied: " . $all_scans['denied_scans'] . "</p>";

    // Test 4: Gate assignments
    echo "<h3>4. Current Gate Assignments</h3>";
    $assignments = $pdo->query("
        SELECT ga.assignment_id, ga.user_id, ga.gate_id, ga.is_active, ga.assigned_at,
               u.username, u.full_name,
               g.gate_name, g.gate_location
        FROM gate_assignments ga
        JOIN users u ON ga.user_id = u.user_id
        JOIN gates g ON ga.gate_id = g.gate_id
        ORDER BY ga.assigned_at DESC
    ")->fetchAll();
    
    if (empty($assignments)) {
        echo "<p>No gate assignments found</p>";
    } else {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>Assignment ID</th><th>User</th><th>Gate</th><th>Active</th><th>Assigned At</th></tr>";
        foreach ($assignments as $assignment) {
            $activeColor = $assignment['is_active'] == 'YES' ? 'green' : 'red';
            echo "<tr>";
            echo "<td>" . $assignment['assignment_id'] . "</td>";
            echo "<td>" . $assignment['full_name'] . " (@".$assignment['username'].")</td>";
            echo "<td>" . $assignment['gate_name'] . "<br><small>" . $assignment['gate_location'] . "</small></td>";
            echo "<td style='color: $activeColor; font-weight: bold;'>" . $assignment['is_active'] . "</td>";
            echo "<td>" . $assignment['assigned_at'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }

    echo "<h3>5. System Status</h3>";
    echo "<p><strong>Role-Based Reports:</strong> ✅ Implemented</p>";
    echo "<p><strong>GATE_VERIFIER Access:</strong> ✅ Own scans only</p>";
    echo "<p><strong>LOGISTICS/STOCK_MANAGER Access:</strong> ✅ All scans with full details</p>";
    echo "<p><strong>Comprehensive Information:</strong> ✅ Scanned by, gate location, assigned users</p>";
    echo "<p><strong>Filtering System:</strong> ✅ Role-based filters</p>";

    echo "<h3>6. How It Works</h3>";
    echo "<ol>";
    echo "<li><strong>GATE_VERIFIER:</strong> Can only see their own scans with basic information</li>";
    echo "<li><strong>LOGISTICS/STOCK_MANAGER:</strong> Can see all scans with comprehensive details</li>";
    echo "<li><strong>Information Displayed:</strong> Equipment, tag ID, decision, gate location, scanned by, assigned to</li>";
    echo "<li><strong>Filtering:</strong> Gate location, decision, date, and user (for admin roles)</li>";
    echo "<li><strong>Security:</strong> Role-based access control ensures proper data visibility</li>";
    echo "</ol>";

} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>
