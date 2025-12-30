<?php
// Database connection settings (update as needed for your environment)
$dbHost = 'localhost';
$dbUser = 'root';
$dbPass = '';           // XAMPP default is empty
$dbName = 'sfc';        // Change to your actual database name

// Create mysqli connection
$conn = new mysqli($dbHost, $dbUser, $dbPass, $dbName);

// Bail out early if the connection failed
if ($conn->connect_errno) {
    // In a real app you'd want better error handling/logging
    die('Database connection failed: ' . $conn->connect_error);
}
?>
