<?php
session_start();
require "db.php";

// Check if user is logged in and is a gate verifier
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "GATE_VERIFIER") {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION["user_id"];
$error_message = "";
$success_message = "";

// Handle messages from logout
if (isset($_GET['message']) && $_GET['message'] === 'logged_out') {
    $success_message = "✅ Successfully logged out from gate!";
}

if (isset($_GET['error'])) {
    $error_message = "❌ Error: " . htmlspecialchars($_GET['error']);
}

// Handle gate selection
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["action"])) {
    if ($_POST["action"] === "select_gate") {
        $gate_id = $_POST["gate_id"];
        
        if (empty($gate_id)) {
            $error_message = "Please select a gate.";
        } else {
            // Check if gate exists and is active
            $stmt = $pdo->prepare("SELECT * FROM gates WHERE gate_id = ? AND is_active = 'YES'");
            $stmt->execute([$gate_id]);
            $gate = $stmt->fetch();
            
            if ($gate) {
                // Check if another user is already assigned to this gate
                $check_stmt = $pdo->prepare("
                    SELECT ga.user_id, u.username, u.full_name, ga.assigned_at
                    FROM gate_assignments ga
                    JOIN users u ON ga.user_id = u.user_id
                    WHERE ga.gate_id = ? AND ga.is_active = 'YES'
                ");
                $check_stmt->execute([$gate_id]);
                $existing_assignment = $check_stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($existing_assignment && $existing_assignment['user_id'] != $user_id) {
                    // Another user is already assigned to this gate
                    $error_message = "❌ Gate is currently occupied by {$existing_assignment['full_name']} (@{$existing_assignment['username']}) since {$existing_assignment['assigned_at']}. Only one user can be assigned to a gate at a time.";
                } else {
                    // Remove current user from any existing gate assignments
                    $stmt = $pdo->prepare("DELETE FROM gate_assignments WHERE user_id = ? AND is_active = 'YES'");
                    $stmt->execute([$user_id]);
                    
                    // If there was an existing assignment for this gate, remove it (same user or different user)
                    $stmt = $pdo->prepare("DELETE FROM gate_assignments WHERE gate_id = ? AND is_active = 'YES'");
                    $stmt->execute([$gate_id]);
                    
                    // Create new gate assignment
                    $stmt = $pdo->prepare("INSERT INTO gate_assignments (user_id, gate_id, is_active, assigned_at) VALUES (?, ?, 'YES', NOW())");
                    if ($stmt->execute([$user_id, $gate_id])) {
                        $_SESSION["selected_gate_id"] = $gate_id;
                        $_SESSION["selected_gate_name"] = $gate["gate_name"];
                        $_SESSION["selected_gate_location"] = $gate["gate_location"];
                        $_SESSION["gate_login_time"] = date('Y-m-d H:i:s');
                        
                        if ($existing_assignment && $existing_assignment['user_id'] != $user_id) {
                            $success_message = "✅ Successfully assigned to {$gate['gate_name']}! Previous user has been logged out. Redirecting to dashboard...";
                        } else {
                            $success_message = "✅ Successfully assigned to {$gate['gate_name']}! Redirecting to dashboard...";
                        }
                        header("Refresh: 2; URL=gate_dashboard.php");
                    } else {
                        $error_message = "❌ Failed to assign gate. Please try again.";
                    }
                }
            } else {
                $error_message = "Invalid gate selection.";
            }
        }
    }
}

// Get available gates with current assignments
$stmt = $pdo->prepare("
    SELECT g.*, 
           ga.user_id as assigned_user_id,
           u.username as assigned_username,
           u.full_name as assigned_full_name,
           ga.assigned_at
    FROM gates g
    LEFT JOIN gate_assignments ga ON g.gate_id = ga.gate_id AND ga.is_active = 'YES'
    LEFT JOIN users u ON ga.user_id = u.user_id
    WHERE g.is_active = 'YES'
    ORDER BY g.gate_name
");
$stmt->execute();
$available_gates = $stmt->fetchAll();

// Get current gate assignment
$stmt = $pdo->prepare("
    SELECT g.*, ga.assigned_at 
    FROM gates g 
    JOIN gate_assignments ga ON g.gate_id = ga.gate_id 
    WHERE ga.user_id = ? AND ga.is_active = 'YES'
");
$stmt->execute([$user_id]);
$current_gate = $stmt->fetch();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gate Selection - RFID Equipment Management</title>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .gate-selection-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            padding: 40px;
            max-width: 600px;
            width: 100%;
            text-align: center;
        }

        .gate-header {
            margin-bottom: 30px;
        }

        .gate-logo {
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 20px;
        }

        .gate-logo img {
            width: 50px;
            height: 50px;
            margin-right: 15px;
        }

        .gate-logo span {
            font-size: 1.8rem;
            font-weight: bold;
            color: #333;
        }

        .gate-title {
            font-size: 2rem;
            color: #333;
            margin-bottom: 10px;
        }

        .gate-subtitle {
            color: #666;
            font-size: 1.1rem;
        }

        .current-gate {
            background: #e8f5e8;
            border: 2px solid #4caf50;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 30px;
        }

        .current-gate h3 {
            color: #2e7d32;
            margin-bottom: 10px;
        }

        .current-gate-info {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }

        .gate-info-item {
            text-align: left;
        }

        .gate-info-label {
            font-weight: bold;
            color: #555;
            font-size: 0.9rem;
        }

        .gate-info-value {
            color: #333;
            font-size: 1.1rem;
        }

        .gate-selection-form {
            text-align: left;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #333;
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 1rem;
            transition: border-color 0.3s;
        }

        .form-control:focus {
            outline: none;
            border-color: #667eea;
        }

        .gate-options {
            display: grid;
            gap: 15px;
            margin-bottom: 20px;
        }

        .gate-option {
            border: 2px solid #e0e0e0;
            border-radius: 15px;
            padding: 20px;
            cursor: pointer;
            transition: all 0.3s;
            position: relative;
        }

        .gate-option:hover {
            border-color: #667eea;
            background: #f8f9ff;
        }

        .gate-option input[type="radio"] {
            position: absolute;
            opacity: 0;
        }

        .gate-option input[type="radio"]:checked + .gate-option-content {
            border-color: #667eea;
            background: #f0f4ff;
        }

        .gate-option-content {
            display: flex;
            align-items: center;
            padding: 10px;
            border-radius: 10px;
            transition: all 0.3s;
        }

        .gate-icon {
            font-size: 2rem;
            margin-right: 15px;
        }

        .gate-details h4 {
            color: #333;
            margin-bottom: 5px;
        }

        .gate-details p {
            color: #666;
            font-size: 0.9rem;
        }

        .btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 15px 30px;
            border-radius: 10px;
            font-size: 1.1rem;
            font-weight: bold;
            cursor: pointer;
            transition: transform 0.3s;
            width: 100%;
        }

        .btn:hover {
            transform: translateY(-2px);
        }

        .btn:disabled {
            background: #ccc;
            cursor: not-allowed;
            transform: none;
        }

        .alert {
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-weight: bold;
        }

        .alert-error {
            background: #ffebee;
            color: #c62828;
            border: 1px solid #ffcdd2;
        }

        .alert-success {
            background: #e8f5e8;
            color: #2e7d32;
            border: 1px solid #c8e6c9;
        }

        .back-link {
            display: inline-block;
            margin-top: 20px;
            color: #667eea;
            text-decoration: none;
            font-weight: bold;
        }

        .back-link:hover {
            text-decoration: underline;
        }

        @media (max-width: 768px) {
            .gate-selection-container {
                padding: 20px;
            }
            
            .current-gate-info {
                flex-direction: column;
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <div class="gate-selection-container">
        <div class="gate-header">
            <div class="gate-logo">
                <img src="https://mis.rp.ac.rw/logo.png" alt="RP Logo">
                <span>RFID EMS</span>
            </div>
            <h1 class="gate-title">Gate Selection</h1>
            <p class="gate-subtitle">Select the gate you will be working at</p>
        </div>

        <?php if ($error_message): ?>
            <div class="alert alert-error">
                <?= htmlspecialchars($error_message) ?>
            </div>
        <?php endif; ?>

        <?php if ($success_message): ?>
            <div class="alert alert-success">
                <?= htmlspecialchars($success_message) ?>
            </div>
        <?php endif; ?>

        <?php if ($current_gate): ?>
            <div class="current-gate">
                <h3>🏢 Currently Assigned Gate</h3>
                <div class="current-gate-info">
                    <div class="gate-info-item">
                        <div class="gate-info-label">Gate Name:</div>
                        <div class="gate-info-value"><?= htmlspecialchars($current_gate['gate_name']) ?></div>
                    </div>
                    <div class="gate-info-item">
                        <div class="gate-info-label">Location:</div>
                        <div class="gate-info-value"><?= htmlspecialchars($current_gate['gate_location']) ?></div>
                    </div>
                    <div class="gate-info-item">
                        <div class="gate-info-label">Assigned Since:</div>
                        <div class="gate-info-value"><?= date('M j, Y g:i A', strtotime($current_gate['assigned_at'])) ?></div>
                    </div>
                </div>
                <div style="text-align: center; margin-top: 20px;">
                    <a href="gate_dashboard.php" class="btn" style="margin-right: 10px;">📱 Go to Dashboard</a>
                    <a href="gate_logout.php" class="btn" style="background: #f44336;" onclick="return confirm('Are you sure you want to logout from this gate?')">🚪 Logout from Gate</a>
                </div>
            </div>
        <?php endif; ?>

        <form method="POST" class="gate-selection-form">
            <input type="hidden" name="action" value="select_gate">
            
            <div class="form-group">
                <label class="form-label">Select Your Working Gate:</label>
                <div class="gate-options">
                    <?php foreach ($available_gates as $gate): ?>
                        <label class="gate-option">
                            <input type="radio" name="gate_id" value="<?= $gate['gate_id'] ?>" 
                                   <?= ($current_gate && $current_gate['gate_id'] == $gate['gate_id']) ? 'checked' : '' ?>
                                   <?= ($gate['assigned_user_id'] && $gate['assigned_user_id'] != $user_id) ? 'disabled' : '' ?>>
                            <div class="gate-option-content" style="<?= ($gate['assigned_user_id'] && $gate['assigned_user_id'] != $user_id) ? 'opacity: 0.6; background: #ffebee;' : '' ?>">
                                <div class="gate-icon">
                                    <?php if ($gate['assigned_user_id']): ?>
                                        <?php if ($gate['assigned_user_id'] == $user_id): ?>
                                            ✅
                                        <?php else: ?>
                                            🔒
                                        <?php endif; ?>
                                    <?php else: ?>
                                        🚪
                                    <?php endif; ?>
                                </div>
                                <div class="gate-details">
                                    <h4><?= htmlspecialchars($gate['gate_name']) ?></h4>
                                    <p><?= htmlspecialchars($gate['gate_location']) ?></p>
                                    <small style="color: #999;">Code: <?= htmlspecialchars($gate['gate_code']) ?></small>
                                    <?php if ($gate['assigned_user_id']): ?>
                                        <?php if ($gate['assigned_user_id'] == $user_id): ?>
                                            <div style="color: #4caf50; font-weight: bold; margin-top: 5px;">
                                                ✅ You are assigned to this gate
                                            </div>
                                        <?php else: ?>
                                            <div style="color: #f44336; font-weight: bold; margin-top: 5px;">
                                                🔒 Occupied by <?= htmlspecialchars($gate['assigned_full_name']) ?>
                                            </div>
                                            <div style="color: #666; font-size: 0.8rem;">
                                                Since: <?= date('M j, Y g:i A', strtotime($gate['assigned_at'])) ?>
                                            </div>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <div style="color: #4caf50; font-weight: bold; margin-top: 5px;">
                                            🟢 Available
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <button type="submit" class="btn">
                <span>✅</span> Select Gate & Continue
            </button>
        </form>

        <a href="logout.php" class="back-link">← Logout</a>
    </div>

    <script>
        // Auto-submit form when gate is selected
        document.querySelectorAll('input[name="gate_id"]').forEach(radio => {
            radio.addEventListener('change', function() {
                if (this.checked) {
                    // Show loading state
                    const submitBtn = document.querySelector('.btn');
                    const originalText = submitBtn.innerHTML;
                    submitBtn.innerHTML = '<span>⏳</span> Processing...';
                    submitBtn.disabled = true;
                    
                    // Submit form after short delay
                    setTimeout(() => {
                        document.querySelector('form').submit();
                    }, 500);
                }
            });
        });

        // Show success message if redirected from dashboard
        <?php if (isset($_GET['success'])): ?>
            Swal.fire({
                title: 'Success!',
                text: 'Gate selected successfully!',
                icon: 'success',
                timer: 2000,
                showConfirmButton: false
            });
        <?php endif; ?>
    </script>
</body>
</html>
