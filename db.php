<?php
// Enable strict error reporting for MySQL
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Database connection settings
$host = '127.0.0.1';
$db   = 'sibers_db'; // Database name in phpMyAdmin
$user = 'root';      // Default user XAMPP
$pass = '';          // Default password in XAMPP (empty)
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Show errors as exceptions
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Return data as associative arrays
    PDO::ATTR_EMULATE_PREPARES   => false,                  // Turn off emulation for better security
];

try {
     // Create a new database connection
     $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
     throw new \PDOException($e->getMessage(), (int)$e->getCode());
}
// Temporary code for password reset
// $pdo->prepare("UPDATE users SET password = ? WHERE login = ?")
//     ->execute([password_hash('password123', PASSWORD_DEFAULT), 'admin']);