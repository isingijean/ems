<?php
$host = "sql211.infinityfree.com";      // Change if needed
$db   = "if0_40200786_rfid_euipment";
$user = "if0_40200786";           // Your DB username
$pass = "ZvDgE9QphK";               // Your DB password

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("DB Connection failed: " . $e->getMessage());
}
?>
