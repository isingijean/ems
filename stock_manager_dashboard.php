<?php
session_start();

// Only allow STOCK_MANAGER users
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "STOCK_MANAGER") {
    header("Location: login.php");
    exit();
}

require "header.php";
?>

<div class="dashboard-card">
    <h1 class="page-title">Stock Manager Dashboard</h1>
    <p>Welcome to the Stock Management System. Manage equipment assignments and status.</p>
    
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 2rem; margin-top: 2rem;">
        <div style="background: #f8f9fa; padding: 1.5rem; border-radius: 8px; border-left: 4px solid #667eea;">
            <h3 style="color: #333; margin-bottom: 1rem;">Equipment Users</h3>
            <p style="color: #666; margin-bottom: 1rem;">Manage equipment users and their information</p>
            <a href="equipment_users.php" class="btn">Manage Users</a>
        </div>
        
        <div style="background: #f8f9fa; padding: 1.5rem; border-radius: 8px; border-left: 4px solid #27ae60;">
            <h3 style="color: #333; margin-bottom: 1rem;">Assign Equipment</h3>
            <p style="color: #666; margin-bottom: 1rem;">Assign equipment to users and manage assignments</p>
            <a href="assign_equipment.php" class="btn btn-success">Assign Equipment</a>
        </div>
    </div>
</div>

<?php require "footer.php"; ?>