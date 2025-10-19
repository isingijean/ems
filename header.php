<?php
// header.php
// session_start();

// Prevent direct access
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

// Force password change if needed
if (isset($_SESSION["force_password_change"]) && $_SESSION["force_password_change"]) {
    header("Location: force_password_change.php");
    exit();
}

// Check if gate verifier has selected a gate
if ($_SESSION["role"] === "GATE_VERIFIER" && !isset($_SESSION["selected_gate_id"])) {
    header("Location: gate_selection.php");
    exit();
}

// Get user info
$username = $_SESSION["username"];
$role = $_SESSION["role"];
$full_name = $_SESSION["full_name"] ?? $username;

// Determine current page for active link highlighting
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>IOT Based Equipment Management System</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #eef2ff; /* lightest blue */
            color: #333;
        }
        
        .header {
            background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 100%);
            color: white;
            padding: 1rem 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .logo {
            font-size: 1.5rem;
            font-weight: bold;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .logo img { height: 36px; display: block; }
        
        .user-info {
            text-align: right;
            position: relative;
        }
        
        .user-info .welcome {
            font-size: 0.9rem;
            opacity: 0.9;
        }
        
        .user-info .role {
            font-size: 0.8rem;
            opacity: 0.7;
            text-transform: capitalize;
        }
        
        .profile-dropdown {
            position: relative;
            display: inline-block;
        }
        
        .profile-trigger {
            background: none;
            border: none;
            color: white;
            cursor: pointer;
            padding: 0.5rem;
            border-radius: 50%;
            transition: background-color 0.3s;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .profile-trigger:hover {
            background-color: rgba(255, 255, 255, 0.1);
        }
        
        .profile-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 0.9rem;
        }
        
        .profile-dropdown-content {
            display: none;
            position: absolute;
            right: 0;
            background-color: white;
            min-width: 200px;
            box-shadow: 0px 8px 16px 0px rgba(0,0,0,0.2);
            z-index: 1000;
            border-radius: 8px;
            overflow: hidden;
            top: 100%;
            margin-top: 0.5rem;
        }
        
        .profile-dropdown-content.show {
            display: block;
        }
        
        .profile-dropdown-item {
            color: #333;
            padding: 12px 16px;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 10px;
            transition: background-color 0.3s;
            border: none;
            background: none;
            width: 100%;
            text-align: left;
            cursor: pointer;
        }
        
        .profile-dropdown-item:hover {
            background-color: #f8f9fa;
        }
        
        .profile-dropdown-item.logout {
            color: #e74c3c;
            border-top: 1px solid #e0e0e0;
        }
        
        .profile-dropdown-item.logout:hover {
            background-color: #ffe6e6;
        }
        
        .nav-bar {
            background: white;
            padding: 0 2rem;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .nav-content {
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .nav-links {
            list-style: none;
            display: flex;
            gap: 2rem;
        }
        
        .nav-links a {
            text-decoration: none;
            color: #333;
            padding: 1rem 0;
            display: block;
            font-weight: 500;
            transition: color 0.3s;
            border-bottom: 3px solid transparent;
        }
        
        .nav-links a:hover,
        .nav-links a.active {
            color: #2563eb;
            border-bottom-color: #2563eb;
        }
        
        .nav-links a.logout {
            color: #e74c3c;
        }
        
        .nav-links a.logout:hover {
            color: #c0392b;
            border-bottom-color: #e74c3c;
        }
        
        .main-content {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 2rem;
        }
        
        .dashboard-card {
            background: white;
            border-radius: 10px;
            padding: 2rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }
        
        .page-title {
            color: #333;
            margin-bottom: 1.5rem;
            font-size: 2rem;
            font-weight: 600;
        }
        
        .btn {
            display: inline-block;
            padding: 10px 20px;
            background: #2563eb;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            border: none;
            cursor: pointer;
            transition: background 0.3s;
            font-size: 14px;
        }
        
        .btn:hover {
            background: #1d4ed8;
        }
        
        .btn-danger {
            background: #e74c3c;
        }
        
        .btn-danger:hover {
            background: #c0392b;
        }
        
        .btn-success {
            background: #27ae60;
        }
        
        .btn-success:hover {
            background: #219a52;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        
        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #e0e0e0;
        }
        
        th {
            background: #f8f9fa;
            font-weight: 600;
            color: #495057;
        }
        
        tr:hover {
            background: #f8f9fa;
        }
        
        .form-group {
            margin-bottom: 1rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: #495057;
        }
        
        .form-control {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }
        
        .form-control:focus {
            outline: none;
            border-color: #2563eb;
            box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.15);
        }
        
        .alert {
            padding: 12px 15px;
            border-radius: 5px;
            margin-bottom: 1rem;
        }
        
        .alert-error {
            background: #ffe6e6;
            color: #c0392b;
            border: 1px solid #ffcccc;
        }
        
        .alert-success {
            background: #e6ffe6;
            color: #27ae60;
            border: 1px solid #ccffcc;
        }
        
        .allowed { color: green; font-weight: bold; }
        .denied { color: red; font-weight: bold; }
    </style>
    
    <script>
        function toggleProfileDropdown() {
            const dropdown = document.getElementById('profileDropdown');
            dropdown.classList.toggle('show');
        }
        
        // Close dropdown when clicking outside
        window.onclick = function(event) {
            const dropdown = document.getElementById('profileDropdown');
            const trigger = document.querySelector('.profile-trigger');
            
            if (!trigger.contains(event.target)) {
                dropdown.classList.remove('show');
            }
        }
        
        // Close dropdown when pressing Escape key
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                document.getElementById('profileDropdown').classList.remove('show');
            }
        });
    </script>
</head>
<body>
    <header class="header">
        <div class="header-content">
            <div class="logo">
                <img src="https://mis.rp.ac.rw/logo.png" alt="RP Logo">
                <span>Iot Based Equipment Management System</span>
            </div>
            <div class="user-info">
                <div class="profile-dropdown">
                    <button class="profile-trigger" onclick="toggleProfileDropdown()">
                        <div class="profile-avatar">
                            <?= strtoupper(substr($full_name, 0, 1)) ?>
                        </div>
                        <div>
                            <div class="welcome"><?= htmlspecialchars($full_name) ?></div>
                            <div class="role"><?= htmlspecialchars($role) ?></div>
                        </div>
                        <span style="font-size: 0.8rem;">▼</span>
                    </button>
                    
                    <div class="profile-dropdown-content" id="profileDropdown">
                        <a href="profile_settings.php" class="profile-dropdown-item">
                            <span>👤</span> Profile Settings
                        </a>
                        <a href="view_reports.php" class="profile-dropdown-item">
                            <span>📊</span> View Reports
                        </a>
                        <?php if ($role === 'LOGISTICS'): ?>
                            <a href="manage_users.php" class="profile-dropdown-item">
                                <span>👥</span> Manage Users
                            </a>
                        <?php endif; ?>
                        <?php if ($role === 'STOCK_MANAGER'): ?>
                            <a href="assign_equipment.php" class="profile-dropdown-item">
                                <span>📦</span> Assign Equipment
                            </a>
                        <?php endif; ?>
                        <?php if ($role === 'GATE_VERIFIER'): ?>
                            <a href="gate_dashboard.php" class="profile-dropdown-item">
                                <span>🚪</span> Gate Dashboard
                            </a>
                        <?php endif; ?>
                        <a href="logout.php" class="profile-dropdown-item logout">
                            <span>🚪</span> Logout
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </header>
    
    <nav class="nav-bar">
        <div class="nav-content">
            <ul class="nav-links">
                <?php if ($role === 'LOGISTICS'): ?>
                    <!-- LOGISTICS User Navigation -->
                    <li><a href="logistics_dashboard.php" class="<?= $current_page == 'logistics_dashboard.php' ? 'active' : '' ?>">Dashboard</a></li>
                    <li><a href="manage_users.php" class="<?= $current_page == 'manage_users.php' ? 'active' : '' ?>">Manage Users</a></li>
                    <li><a href="manage_gates.php" class="<?= $current_page == 'manage_gates.php' ? 'active' : '' ?>">Manage Gates</a></li>
            <li><a href="gate_conflict_resolution.php" class="<?= $current_page == 'gate_conflict_resolution.php' ? 'active' : '' ?>">Gate Conflicts</a></li>
                    <li><a href="register_equipment.php" class="<?= $current_page == 'register_equipment.php' ? 'active' : '' ?>">Register Equipment</a></li>
                    <li><a href="view_reports.php" class="<?= $current_page == 'view_reports.php' ? 'active' : '' ?>">View Reports</a></li>
                    
                <?php elseif ($role === 'STOCK_MANAGER'): ?>
                    <!-- STOCK_MANAGER User Navigation -->
                    <li><a href="stock_manager_dashboard.php" class="<?= $current_page == 'stock_manager_dashboard.php' ? 'active' : '' ?>">Dashboard</a></li>
                    <li><a href="equipment_users.php" class="<?= $current_page == 'equipment_users.php' ? 'active' : '' ?>">Equipment Users</a></li>
                    <li><a href="assign_equipment.php" class="<?= $current_page == 'assign_equipment.php' ? 'active' : '' ?>">Assign Equipment</a></li>
                    <li><a href="manage_equipment.php" class="<?= $current_page == 'manage_equipment.php' ? 'active' : '' ?>">Manage Equipment</a></li>
                    <li><a href="view_reports.php" class="<?= $current_page == 'view_reports.php' ? 'active' : '' ?>">View Reports</a></li>
                    
                <?php elseif ($role === 'GATE_VERIFIER'): ?>
                    <!-- GATE_VERIFIER User Navigation -->
                    <li><a href="gate_dashboard.php" class="<?= $current_page == 'gate_dashboard.php' ? 'active' : '' ?>">Dashboard</a></li>
                    <li><a href="view_reports.php" class="<?= $current_page == 'view_reports.php' ? 'active' : '' ?>">View Reports</a></li>
                    
                <?php endif; ?>
                
                <!-- Logout link for all users -->
                <li><a href="logout.php" class="logout">Logout</a></li>
            </ul>
        </div>
    </nav>
    
    <main class="main-content">