<?php
session_start();
require "db.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST["username"]);
    $password = trim($_POST["password"]);

    // Fetch user by username
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? LIMIT 1");
    $stmt->execute([$username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        // Check if account is active
        if ($user["status"] !== "ACTIVE") {
            $error = "❌ Account is locked.";
        } else {
            // Verify hashed password
            if (password_verify($password, $user["password_hash"])) {
                // Check if user is using default password
                $default_password = "Admin@123";
                $is_default_password = password_verify($default_password, $user["password_hash"]);
                
                // Save session
                $_SESSION["user_id"]   = $user["user_id"];
                $_SESSION["username"]  = $user["username"];
                $_SESSION["full_name"] = $user["full_name"];
                $_SESSION["role"]      = $user["role"];
                $_SESSION["force_password_change"] = $is_default_password;
                
                // If using default password, redirect to password change page
                if ($is_default_password) {
                    header("Location: force_password_change.php");
                    exit();
                }
                
                    // Redirect based on role
                    switch ($user["role"]) {
                        case "LOGISTICS":
                            header("Location: logistics_dashboard.php");
                            exit();
                        case "STOCK_MANAGER":
                            header("Location: stock_manager_dashboard.php");
                            exit();
                        case "GATE_VERIFIER":
                            header("Location: gate_selection.php");
                            exit();
                        default:
                            $error = "❌ Unknown role.";
                    }
            } else {
                $error = "❌ Invalid password.";
            }
        }
    } else {
        $error = "❌ User not found.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - RFID Equipment Management</title>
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
        
        .login-container {
            width: 100%;
            max-width: 400px;
            background: white;
            border-radius: 12px;
            padding: 2.5rem;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            border-left: 4px solid #667eea;
        }
        
        .login-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .login-logo {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            font-size: 2rem;
            font-weight: bold;
            color: #2563eb;
            margin-bottom: 0.5rem;
        }
        .login-logo img { height: 40px; display: block; }
        
        .login-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: #333;
            margin-bottom: 0.5rem;
        }
        
        .login-subtitle {
            color: #666;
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
        
        .system-info {
            text-align: center;
            margin-top: 2rem;
            padding-top: 1.5rem;
            border-top: 1px solid #e0e0e0;
        }
        
        .system-info p {
            color: #666;
            font-size: 0.8rem;
            margin-bottom: 0.5rem;
        }
        
        .role-badges {
            display: flex;
            justify-content: center;
            gap: 0.5rem;
            margin-top: 1rem;
            flex-wrap: wrap;
        }
        
        .role-badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.7rem;
            font-weight: 500;
        }
        
        .badge-logistics {
            background: #667eea;
            color: white;
        }
        
        .badge-stock {
            background: #27ae60;
            color: white;
        }
        
        .badge-gate {
            background: #f39c12;
            color: white;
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
            .login-container {
                padding: 2rem 1.5rem;
            }
            
            .login-title {
                font-size: 1.3rem;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <div class="login-logo">
                <img src="https://mis.rp.ac.rw/logo.png" alt="RP Logo">
                <span>RFID EMS</span>
            </div>
            <h1 class="login-title">Welcome Back</h1>
            <p class="login-subtitle">Sign in to your account</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error shake">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php">
            <div class="form-group">
                <label for="username" class="form-label">Username</label>
                <input type="text" 
                       name="username" 
                       id="username" 
                       class="form-control" 
                       required 
                       placeholder="Enter your username"
                       value="<?= isset($_POST['username']) ? htmlspecialchars($_POST['username']) : '' ?>">
            </div>

            <div class="form-group">
                <label for="password" class="form-label">Password</label>
                <input type="password" 
                       name="password" 
                       id="password" 
                       class="form-control" 
                       required 
                       placeholder="Enter your password">
            </div>

            <button type="submit" class="btn">
                Sign In
            </button>
        </form>

        <div class="system-info">
            <p><strong>RFID Equipment Management System</strong></p>
            <p>Secure access for authorized personnel only</p>
            <div class="role-badges">
                <span class="role-badge badge-logistics">LOGISTICS</span>
                <span class="role-badge badge-stock">STOCK MANAGER</span>
                <span class="role-badge badge-gate">GATE VERIFIER</span>
            </div>
        </div>
    </div>

    <script>
        // Add focus styles and interactions
        document.addEventListener('DOMContentLoaded', function() {
            const inputs = document.querySelectorAll('.form-control');
            const form = document.querySelector('form');
            
            inputs.forEach(input => {
                input.addEventListener('focus', function() {
                    this.parentElement.classList.add('focused');
                });
                
                input.addEventListener('blur', function() {
                    this.parentElement.classList.remove('focused');
                });
            });

            // Clear error on input
            inputs.forEach(input => {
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

            // Form submission loading state
            form.addEventListener('submit', function() {
                const btn = this.querySelector('button[type="submit"]');
                btn.innerHTML = 'Signing In...';
                btn.disabled = true;
            });
        });
    </script>
</body>
</html>