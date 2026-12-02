<?php
// Default (local XAMPP / development) settings
$host = "localhost";
$dbname = "travel_planner";
$username = "tourcraft_admin";
$password = "ChooseYourStrongPassword123!";

// For a live server: create includes/db.local.php (NOT pushed to GitHub, see .gitignore)
// and set $host, $dbname, $username, $password there. It overrides the defaults above.
if (file_exists(__DIR__ . '/db.local.php')) {
    require __DIR__ . '/db.local.php';
}

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}
