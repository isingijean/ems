<?php
require "db.php";

$username = "logistics";
$password = "Logistics@123";  // default password
$role = "LOGISTICS";  // formerly ADMIN

$hash = password_hash($password, PASSWORD_DEFAULT);

$stmt = $pdo->prepare("INSERT INTO users (username, password_hash, role) VALUES (?, ?, ?)");
$stmt->execute([$username, $hash, $role]);

echo "Logistics user created successfully!";