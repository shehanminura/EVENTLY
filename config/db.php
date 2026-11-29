<?php
$host     = '127.0.0.1';   // MySQL Workbench local server
$port     = '3306';        // Default MySQL port
$db_name  = 'evently_db';
$username = 'root';
$password = '1234';            // ඔයා MySQL Workbench එකට දාපු password එක මෙතනට දාන්න

try {
    $dsn = "mysql:host=$host;port=$port;dbname=$db_name;charset=utf8mb4";
    $pdo = new PDO($dsn, $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}
?>