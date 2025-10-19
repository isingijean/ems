<?php
session_start();
require "db.php";

// Only GATE_VERIFIER users can access this page
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "GATE_VERIFIER") {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION["user_id"];

try {
    // Remove user from gate_assignments table
    $stmt = $pdo->prepare("DELETE FROM gate_assignments WHERE user_id = ? AND is_active = 'YES'");
    $stmt->execute([$user_id]);
    
    // Clear gate session data
    unset($_SESSION["selected_gate_id"]);
    unset($_SESSION["selected_gate_name"]);
    unset($_SESSION["selected_gate_location"]);
    unset($_SESSION["gate_login_time"]);
    
    // Redirect to gate selection with success message
    header("Location: gate_selection.php?message=logged_out");
    exit();
    
} catch (Exception $e) {
    header("Location: gate_selection.php?error=" . urlencode($e->getMessage()));
    exit();
}
?>
