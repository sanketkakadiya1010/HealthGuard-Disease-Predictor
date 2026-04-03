<?php
// PHP Error Reporting Configuration (Add these lines at the very top)
error_reporting(E_ALL); // Report all types of errors
ini_set('display_errors', 0); // DO NOT display errors in the browser output
ini_set('log_errors', 1); // ENABLE logging of errors
// IMPORTANT: Set a path where PHP can write error logs.
// Using __DIR__ to make the path relative to the current file's directory.
// This will create a 'logs' folder inside your 'healthguard' project directory.
ini_set('error_log', __DIR__ . '/logs/healthguard_php_error.log');


$servername = "localhost"; // Usually 'localhost' for XAMPP
$username = "root"; // <-- CHANGE THIS
$password = ""; // <-- CHANGE THIS
$dbname = "health";        // The database name you created in phpMyAdmin

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    // Log the connection error instead of dying directly to the output
    error_log("Database Connection failed: " . $conn->connect_error);
    // For an API call, you would typically exit with a JSON error response
    // Since this file is included, dying here will stop the script.
    // The error will now be in the log file.
    die("Connection failed. Please check server logs for details.");
}
?>
