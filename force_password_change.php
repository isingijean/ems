<?php
session_start();
require "db.php";

// Check if user is logged in and forced to change password
if (!isset($_SESSION["user_id"]) || !isset($_SESSION["force_password_change"]) || !$_SESSION["force_password_change"]) {
    header("Location: login.php");
    exit();
}

$error_message = "";
$success_message = "";

// Handle password change
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validate inputs
    if (empty($new_password) || empty($confirm_password)) {
        $error_message = "All password fields are required.";
    } elseif ($new_password !== $confirm_password) {
        $error_message = "New password and confirmation do not match.";
    } elseif (strlen($new_password) < 6) {
        $error_message = "New password must be at least 6 characters long.";
    } elseif ($new_password === "Admin@123") {
        $error_message = "You cannot use the default password. Please choose a different password.";
    } else {
        // Update password
        $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE user_id = ?");
        if ($stmt->execute([$new_hash, $_SESSION["user_id"]])) {
            // Remove force password change flag
            unset($_SESSION["force_password_change"]);
            $success_message = "Password changed successfully! Redirecting to dashboard...";
            
            // Redirect to appropriate dashboard after 2 seconds
            header("refresh:2;url=" . get_dashboard_url($_SESSION["role"]));
        } else {
            $error_message = "Failed to change password. Please try again.";
        }
    }
}

function get_dashboard_url($role) {
    switch ($role) {
        case "LOGISTICS":
            return "logistics_dashboard.php";
        case "STOCK_MANAGER":
            return "stock_manager_dashboard.php";
        case "GATE_VERIFIER":
            return "gate_dashboard.php";
        default:
            return "login.php";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Password Required - RFID Equipment Management</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 100%);
            color: #333;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }
        
        .password-change-container {
            width: 100%;
            max-width: 450px;
            background: white;
            border-radius: 12px;
            padding: 2.5rem;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            border-left: 4px solid #e74c3c;
        }
        
        .password-change-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .password-change-logo {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            font-size: 2rem;
            font-weight: bold;
            color: #2563eb;
            margin-bottom: 0.5rem;
        }
        .password-change-logo img { height: 40px; display: block; }
        
        .password-change-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: #333;
            margin-bottom: 0.5rem;
        }
        
        .password-change-subtitle {
            color: #666;
            font-size: 0.9rem;
        }
        
        .security-notice {
            background: #fff3cd;
            border: 1px solid #1e3a8a;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1.5rem;
            text-align: center;
        }
        
        .security-notice .icon {
            font-size: 2rem;
            color: #e74c3c;
            margin-bottom: 0.5rem;
        }
        
        .security-notice .title {
            font-weight: 600;
            color: #e74c3c;
            margin-bottom: 0.5rem;
        }
        
        .security-notice .message {
            color: #856404;
            font-size: 0.9rem;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: #495057;
            font-size: 0.95rem;
        }
        
        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: white;
        }
        
        .form-control:focus {
            outline: none;
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
        }
        
        .btn {
            display: block;
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.3);
        }
        
        .btn:active {
            transform: translateY(0);
        }
        
        .alert {
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            text-align: center;
            border-left: 4px solid;
        }
        
        .alert-error {
            background: #f8d7da;
            border-color: #dc3545;
            color: #721c24;
        }
        
        .alert-success {
            background: #d4edda;
            border-color: #28a745;
            color: #155724;
        }
        
        .password-requirements {
            background: #f8f9fa;
            border-radius: 6px;
            padding: 1rem;
            margin-bottom: 1rem;
        }
        
        .password-requirements h4 {
            color: #495057;
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
        }
        
        .password-requirements ul {
            color: #6c757d;
            font-size: 0.8rem;
            margin-left: 1rem;
        }
        
        .password-requirements li {
            margin-bottom: 0.25rem;
        }

        /* Animation for error messages */
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }
        
        .shake {
            animation: shake 0.5s ease-in-out;
        }

        /* Responsive design */
        @media (max-width: 480px) {
            .password-change-container {
                padding: 2rem 1.5rem;
            }
            
            .password-change-title {
                font-size: 1.3rem;
            }
        }
    </style>
</head>
<body>
    <div class="password-change-container">
        <div class="password-change-header">
            <div class="password-change-logo">
                <img src="https://mis.rp.ac.rw/logo.png" alt="RP Logo">
                <span>RFID EMS</span>
            </div>
            <h1 class="password-change-title">Password Change Required</h1>
            <p class="password-change-subtitle">You must change your default password to continue</p>
        </div>

        <div class="security-notice">
            <div class="icon">🔒</div>
            <div class="title">Security Notice</div>
            <div class="message">Your account is using the default password. For security reasons, you must change it before accessing the system.</div>
        </div>

        <?php if ($error_message): ?>
            <div class="alert alert-error shake">
                <?= htmlspecialchars($error_message) ?>
            </div>
        <?php endif; ?>

        <?php if ($success_message): ?>
            <div class="alert alert-success">
                <?= htmlspecialchars($success_message) ?>
            </div>
        <?php endif; ?>

        <form method="POST" id="passwordChangeForm">
            <div class="password-requirements">
                <h4>Password Requirements:</h4>
                <ul>
                    <li>Minimum 6 characters long</li>
                    <li>Cannot be the default password (Admin@123)</li>
                    <li>Must match confirmation password</li>
                </ul>
            </div>

            <div class="form-group">
                <label for="new_password" class="form-label">New Password</label>
                <input type="password" 
                       name="new_password" 
                       id="new_password" 
                       class="form-control" 
                       required 
                       placeholder="Enter your new password"
                       minlength="6">
            </div>

            <div class="form-group">
                <label for="confirm_password" class="form-label">Confirm New Password</label>
                <input type="password" 
                       name="confirm_password" 
                       id="confirm_password" 
                       class="form-control" 
                       required 
                       placeholder="Confirm your new password"
                       minlength="6">
            </div>

            <button type="submit" class="btn" id="submitBtn">
                Change Password & Continue
            </button>
        </form>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('passwordChangeForm');
            const submitBtn = document.getElementById('submitBtn');
            const newPasswordInput = document.getElementById('new_password');
            const confirmPasswordInput = document.getElementById('confirm_password');

            // Real-time password validation
            function validatePassword() {
                const newPassword = newPasswordInput.value;
                const confirmPassword = confirmPasswordInput.value;
                
                // Reset styles
                newPasswordInput.style.borderColor = '';
                confirmPasswordInput.style.borderColor = '';
                
                if (newPassword.length > 0 && newPassword.length < 6) {
                    newPasswordInput.style.borderColor = '#e74c3c';
                }
                
                if (confirmPassword.length > 0 && newPassword !== confirmPassword) {
                    confirmPasswordInput.style.borderColor = '#e74c3c';
                }
                
                if (newPassword === confirmPassword && newPassword.length >= 6) {
                    newPasswordInput.style.borderColor = '#27ae60';
                    confirmPasswordInput.style.borderColor = '#27ae60';
                }
            }

            newPasswordInput.addEventListener('input', validatePassword);
            confirmPasswordInput.addEventListener('input', validatePassword);

            // Form submission
            form.addEventListener('submit', function(e) {
                const newPassword = newPasswordInput.value;
                const confirmPassword = confirmPasswordInput.value;
                
                if (!newPassword || !confirmPassword) {
                    e.preventDefault();
                    alert('Please fill in all password fields.');
                    return;
                }
                
                if (newPassword.length < 6) {
                    e.preventDefault();
                    alert('Password must be at least 6 characters long.');
                    newPasswordInput.focus();
                    return;
                }
                
                if (newPassword !== confirmPassword) {
                    e.preventDefault();
                    alert('Passwords do not match.');
                    confirmPasswordInput.focus();
                    return;
                }
                
                if (newPassword === 'Admin@123') {
                    e.preventDefault();
                    alert('You cannot use the default password. Please choose a different password.');
                    newPasswordInput.focus();
                    return;
                }
                
                // Show loading state
                submitBtn.innerHTML = 'Changing Password...';
                submitBtn.disabled = true;
            });

            // Clear error on input
            [newPasswordInput, confirmPasswordInput].forEach(input => {
                input.addEventListener('input', function() {
                    const errorAlert = document.querySelector('.alert-error');
                    if (errorAlert) {
                        errorAlert.style.opacity = '0';
                        setTimeout(() => {
                            errorAlert.remove();
                        }, 300);
                    }
                });
            });
        });
    </script>
</body>
</html>
