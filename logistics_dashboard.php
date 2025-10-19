<?php
session_start();

// Only allow LOGISTICS users
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "LOGISTICS") {
    header("Location: login.php");
    exit();
}

require "header.php";
?>

<div class="dashboard-card">
    <h1 class="page-title">Logistics Dashboard</h1>
    <p>Welcome to the Logistics Management System. You have administrative privileges.</p>
    
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 2rem; margin-top: 2rem;">
        <div style="background: #f8f9fa; padding: 1.5rem; border-radius: 8px; border-left: 4px solid #667eea;">
            <h3 style="color: #333; margin-bottom: 1rem;">User Management</h3>
            <p style="color: #666; margin-bottom: 1rem;">Manage system users and their roles</p>
            <a href="manage_users.php" class="btn">Manage Users</a>
        </div>
        
        <div style="background: #f8f9fa; padding: 1.5rem; border-radius: 8px; border-left: 4px solid #27ae60;">
            <h3 style="color: #333; margin-bottom: 1rem;">Equipment Registration</h3>
            <p style="color: #666; margin-bottom: 1rem;">Register new equipment in the system</p>
            <a href="register_equipment.php" class="btn btn-success">Register Equipment</a>
        </div>
    </div>
</div>

<?php require "footer.php"; ?>