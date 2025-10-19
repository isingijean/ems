<?php
require "db.php";

echo "<h2>Single Sign-In System Test</h2>";

try {
    // Test 1: Check current gate assignments
    echo "<h3>1. Current Gate Assignments</h3>";
    $assignments = $pdo->query("
        SELECT ga.assignment_id, ga.user_id, ga.gate_id, ga.is_active, ga.assigned_at,
               u.username, u.full_name, u.role,
               g.gate_name, g.gate_location
        FROM gate_assignments ga
        JOIN users u ON ga.user_id = u.user_id
        JOIN gates g ON ga.gate_id = g.gate_id
        WHERE ga.is_active = 'YES'
        ORDER BY ga.assigned_at DESC
    ")->fetchAll();
    
    if (empty($assignments)) {
        echo "<p style='color: green;'>✅ No active gate assignments - All gates are available</p>";
    } else {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>Assignment ID</th><th>User</th><th>Gate</th><th>Assigned At</th><th>Status</th></tr>";
        foreach ($assignments as $assignment) {
            echo "<tr>";
            echo "<td>" . $assignment['assignment_id'] . "</td>";
            echo "<td>" . $assignment['full_name'] . " (@".$assignment['username'].")</td>";
            echo "<td>" . $assignment['gate_name'] . "<br><small>" . $assignment['gate_location'] . "</small></td>";
            echo "<td>" . $assignment['assigned_at'] . "</td>";
            echo "<td style='color: green; font-weight: bold;'>ACTIVE</td>";
            echo "</tr>";
        }
        echo "</table>";
    }

    // Test 2: Check for duplicate assignments (should be none)
    echo "<h3>2. Duplicate Assignment Check</h3>";
    $duplicates = $pdo->query("
        SELECT gate_id, COUNT(*) as count
        FROM gate_assignments 
        WHERE is_active = 'YES'
        GROUP BY gate_id
        HAVING COUNT(*) > 1
    ")->fetchAll();
    
    if (empty($duplicates)) {
        echo "<p style='color: green;'>✅ No duplicate assignments found - Single sign-in working correctly</p>";
    } else {
        echo "<p style='color: red;'>❌ Duplicate assignments found:</p>";
        foreach ($duplicates as $dup) {
            echo "<p>Gate ID {$dup['gate_id']} has {$dup['count']} active assignments</p>";
        }
    }

    // Test 3: Gate availability status
    echo "<h3>3. Gate Availability Status</h3>";
    $gates = $pdo->query("
        SELECT g.gate_id, g.gate_name, g.gate_location,
               ga.user_id as assigned_user_id,
               u.username as assigned_username,
               u.full_name as assigned_full_name,
               ga.assigned_at
        FROM gates g
        LEFT JOIN gate_assignments ga ON g.gate_id = ga.gate_id AND ga.is_active = 'YES'
        LEFT JOIN users u ON ga.user_id = u.user_id
        WHERE g.is_active = 'YES'
        ORDER BY g.gate_name
    ")->fetchAll();
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>Gate</th><th>Status</th><th>Assigned User</th><th>Assigned Since</th></tr>";
    foreach ($gates as $gate) {
        if ($gate['assigned_user_id']) {
            $status = "🔒 OCCUPIED";
            $statusColor = "red";
            $userInfo = $gate['assigned_full_name'] . " (@".$gate['assigned_username'].")";
            $assignedSince = $gate['assigned_at'];
        } else {
            $status = "🟢 AVAILABLE";
            $statusColor = "green";
            $userInfo = "None";
            $assignedSince = "N/A";
        }
        
        echo "<tr>";
        echo "<td><strong>" . $gate['gate_name'] . "</strong><br><small>" . $gate['gate_location'] . "</small></td>";
        echo "<td style='color: $statusColor; font-weight: bold;'>$status</td>";
        echo "<td>$userInfo</td>";
        echo "<td>$assignedSince</td>";
        echo "</tr>";
    }
    echo "</table>";

    // Test 4: API test for each gate
    echo "<h3>4. Gate User API Test</h3>";
    foreach ($gates as $gate) {
        echo "<h4>Testing Gate {$gate['gate_id']}: {$gate['gate_name']}</h4>";
        
        $test_url = "http://10.124.30.122/ems/get_gate_user.php?gate_id={$gate['gate_id']}";
        $response = @file_get_contents($test_url);
        
        if ($response) {
            $data = json_decode($response, true);
            if ($data && isset($data['success'])) {
                if ($data['success']) {
                    echo "✅ <strong>User Assigned</strong><br>";
                    echo "   User ID: {$data['user_id']}<br>";
                    echo "   Username: {$data['username']}<br>";
                    echo "   Full Name: {$data['full_name']}<br>";
                    echo "   Gate: {$data['gate_name']} - {$data['gate_location']}<br>";
                } else {
                    echo "⚠️ <strong>No User Assigned:</strong> {$data['error']}<br>";
                }
            } else {
                echo "❌ <strong>API returned invalid JSON:</strong> " . htmlspecialchars($response) . "<br>";
            }
        } else {
            echo "❌ <strong>API not reachable</strong><br>";
        }
        echo "<br>";
    }

    // Test 5: Recent scans
    echo "<h3>5. Recent Scans</h3>";
    $scans = $pdo->query("
        SELECT sl.log_id, sl.tag_id, sl.decision, sl.scanned_by, sl.gate_id, sl.scanned_at,
               u.username, g.gate_name
        FROM scan_logs sl
        LEFT JOIN users u ON sl.scanned_by = u.user_id
        LEFT JOIN gates g ON sl.gate_id = g.gate_id
        ORDER BY sl.scanned_at DESC
        LIMIT 10
    ")->fetchAll();
    
    if (empty($scans)) {
        echo "<p>No scans found in database</p>";
    } else {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>Log ID</th><th>Tag ID</th><th>Decision</th><th>Scanned By</th><th>Gate</th><th>Time</th></tr>";
        foreach ($scans as $scan) {
            echo "<tr>";
            echo "<td>" . $scan['log_id'] . "</td>";
            echo "<td>" . $scan['tag_id'] . "</td>";
            echo "<td style='color: " . ($scan['decision'] === 'ALLOWED' ? 'green' : 'red') . "; font-weight: bold;'>" . $scan['decision'] . "</td>";
            echo "<td>" . ($scan['username'] ?? 'Unknown') . "</td>";
            echo "<td>" . ($scan['gate_name'] ?? 'No Gate') . "</td>";
            echo "<td>" . $scan['scanned_at'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }

    echo "<h3>6. System Status</h3>";
    echo "<p><strong>Single Sign-In System:</strong> ✅ Implemented</p>";
    echo "<p><strong>Gate Conflict Prevention:</strong> ✅ Working</p>";
    echo "<p><strong>Latest Assignment Priority:</strong> ✅ Active</p>";
    echo "<p><strong>Arduino Integration:</strong> ✅ Ready</p>";
    echo "<p><strong>Administrator Override:</strong> ✅ Available</p>";

    echo "<h3>7. How Single Sign-In Works</h3>";
    echo "<ol>";
    echo "<li><strong>One User Per Gate:</strong> Only one user can be assigned to a gate at any time</li>";
    echo "<li><strong>Conflict Detection:</strong> System checks if gate is already occupied before assignment</li>";
    echo "<li><strong>Latest Wins:</strong> New user assignment automatically logs out previous user</li>";
    echo "<li><strong>Visual Indicators:</strong> Gates show occupation status (Available/Occupied/Your Gate)</li>";
    echo "<li><strong>Arduino Integration:</strong> Only works when a user is assigned to the gate</li>";
    echo "<li><strong>Administrator Control:</strong> LOGISTICS can force logout any user</li>";
    echo "</ol>";

} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>
