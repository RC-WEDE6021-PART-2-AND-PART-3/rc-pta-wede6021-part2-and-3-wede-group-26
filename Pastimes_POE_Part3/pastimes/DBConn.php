<?php
// includes/DBConn.php — Pastimes ClothingStore Database Connection
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'ClothingStore');

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    die("<div style='font-family:Arial;padding:40px;background:#FFEBEE;color:#B71C1C;border-radius:8px;margin:40px auto;max-width:600px;'>
        <h3>Database Connection Failed</h3>
        <p>".$conn->connect_error."</p>
        <p><a href='loadClothingStore.php'>Run setup</a> | Check that XAMPP MySQL is running and database 'ClothingStore' exists.</p>
    </div>");
}
$conn->set_charset("utf8mb4");
