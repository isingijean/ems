<?php
session_start();
require "db.php";

// Only LOGISTICS users can access this page
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "LOGISTICS") {
    header("Location: login.php");
    exit();
}

$success_message = "";
$error_message = "";

// Handle force logout
if ($_POST && isset($_POST['action']) && $_POST['action'] === 'force_logout') {
    $target_user_id = intval($_POST['user_id']);
    $gate_id = intval($_POST['gate_id']);
    
    try {
        // Remove user from gate assignment
        $stmt = $pdo->prepare("DELETE FROM gate_assignments WHERE user_id = ? AND gate_id = ? AND is_active = 'YES'");
        $stmt->execute([$target_user_id, $gate_id]);
        
        if ($stmt->rowCount() > 0) {
            $success_message = "✅ User has been successfully logged out from the gate.";
        } else {
            $error_message = "❌ User was not found or already logged out.";
        }
    } catch (Exception $e) {
        $error_message = "❌ Error: " . $e->getMessage();
    }
}

// Get current gate assignments
try {
    $assignments = $pdo->query("
        SELECT ga.assignment_id, ga.user_id, ga.gate_id, ga.assigned_at,
               u.username, u.full_name, u.role,
               g.gate_name, g.gate_location
        FROM gate_assignments ga
        JOIN users u ON ga.user_id = u.user_id
        JOIN gates g ON ga.gate_id = g.gate_id
        WHERE ga.is_active = 'YES'
        ORDER BY ga.assigned_at DESC
    ")->fetchAll();
} catch (Exception $e) {
    $assignments = [];
    $error_message = "❌ Error fetching assignments: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gate Conflict Resolution - RFID Equipment Management</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            padding: 40px;
        }
        
        .header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .header h1 {
            color: #333;
            font-size: 2.5rem;
            margin-bottom: 10px;
        }
        
        .header p {
            color: #666;
            font-size: 1.1rem;
        }
        
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 500;
        }
        
        .alert-success {
            background: #e8f5e8;
            color: #2e7d32;
            border: 1px solid #c8e6c9;
        }
        
        .alert-error {
            background: #ffebee;
            color: #c62828;
            border: 1px solid #ffcdd2;
        }
        
        .assignments-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        
        .assignments-table th,
        .assignments-table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #e0e0e0;
        }
        
        .assignments-table th {
            background: #f8f9fa;
            font-weight: 600;
            color: #333;
        }
        
        .assignments-table tr:hover {
            background: #f8f9fa;
        }
        
        .status-badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        
        .status-active {
            background: #e8f5e8;
            color: #2e7d32;
        }
        
        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.9rem;
            font-weight: 500;
            text-decoration: none;
            display: inline-block;
            transition: background 0.3s;
        }
        
        .btn-danger {
            background: #f44336;
            color: white;
        }
        
        .btn-danger:hover {
            background: #d32f2f;
        }
        
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #5a6268;
        }
        
        .back-btn {
            position: absolute;
            top: 20px;
            left: 20px;
            background: #6c757d;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 0.9rem;
        }
        
        .back-btn:hover {
            background: #5a6268;
            color: white;
        }
        
        .empty-state {
            text-align: center;
            padding: 40px;
            color: #666;
        }
        
        .empty-state h3 {
            margin-bottom: 10px;
            color: #333;
        }
    </style>
</head>
<body>
    <a href="logistics_dashboard.php" class="back-btn">← Back to Dashboard</a>
    
    <div class="container">
        <div class="header">
            <h1>🔧 Gate Conflict Resolution</h1>
            <p>Manage gate assignments and resolve conflicts</p>
        </div>
        
        <?php if ($success_message): ?>
            <div class="alert alert-success"><?= $success_message ?></div>
        <?php endif; ?>
        
        <?php if ($error_message): ?>
            <div class="alert alert-error"><?= $error_message ?></div>
        <?php endif; ?>
        
        <?php if (empty($assignments)): ?>
            <div class="empty-state">
                <h3>No Active Gate Assignments</h3>
                <p>All gates are currently available.</p>
            </div>
        <?php else: ?>
            <table class="assignments-table">
                <thead>
                    <tr>
                        <th>Gate</th>
                        <th>Assigned User</th>
                        <th>Assigned Since</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($assignments as $assignment): ?>
                    <tr>
                        <td>
                            <div style="font-weight: 500;"><?= htmlspecialchars($assignment['gate_name']) ?></div>
                            <div style="font-size: 0.9rem; color: #666;"><?= htmlspecialchars($assignment['gate_location']) ?></div>
                        </td>
                        <td>
                            <div style="font-weight: 500;"><?= htmlspecialchars($assignment['full_name']) ?></div>
                            <div style="font-size: 0.9rem; color: #666;">@<?= htmlspecialchars($assignment['username']) ?></div>
                        </td>
                        <td><?= date('M j, Y g:i A', strtotime($assignment['assigned_at'])) ?></td>
                        <td>
                            <span class="status-badge status-active">ACTIVE</span>
                        </td>
                        <td>
                            <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to force logout this user from the gate?')">
                                <input type="hidden" name="action" value="force_logout">
                                <input type="hidden" name="user_id" value="<?= $assignment['user_id'] ?>">
                                <input type="hidden" name="gate_id" value="<?= $assignment['gate_id'] ?>">
                                <button type="submit" class="btn btn-danger">Force Logout</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
        
        <div style="margin-top: 30px; padding: 20px; background: #f8f9fa; border-radius: 8px;">
            <h3 style="color: #333; margin-bottom: 15px;">📋 How Single Sign-In Works</h3>
            <ul style="color: #666; line-height: 1.6;">
                <li><strong>One User Per Gate:</strong> Only one user can be assigned to a gate at any time</li>
                <li><strong>Latest Assignment Wins:</strong> When a new user logs in, the previous user is automatically logged out</li>
                <li><strong>Conflict Prevention:</strong> Users cannot select gates that are already occupied by other users</li>
                <li><strong>Administrator Override:</strong> LOGISTICS users can force logout any user from any gate</li>
                <li><strong>Real-time Updates:</strong> Gate status is updated immediately when assignments change</li>
            </ul>
        </div>
    </div>
</body>
</html>
