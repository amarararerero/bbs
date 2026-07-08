<?php
// db.php
$servername = "localhost";          // Database Host
$username = "root";                 // Database User
$password = "";                     // Database Password
$dbname = "bbs_food_sales_system";  // Database Name

try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname;charset=utf8mb4", $username, $password);
    // Set the PDO error mode to exception
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // Set default fetch mode to associative array
    $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

if (!defined('BASE_PATH')) {
    define('BASE_PATH', '/bbs');
}
?>