<?php
// Enable PHP error logging (for development)
error_reporting(E_ALL);
ini_set('display_errors', 1); // Show errors in browser (use 0 in production)
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/logs/healthguard_php_error.log');

session_start();
include 'db_connect.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get and sanitize input
    $name = filter_input(INPUT_POST, 'name', FILTER_UNSAFE_RAW);
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'];

    // Validation
    if (empty($name) || empty($email) || empty($password)) {
        echo "Please fill in all required fields. <a href='signup.html'>Go back</a>";
        exit();
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo "Invalid email format. <a href='signup.html'>Try again</a>";
        exit();
    }

    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // Check if email already exists
    $stmt_check = $conn->prepare("SELECT id FROM users WHERE email = ?");
    if (!$stmt_check) {
        echo "Database error: " . $conn->error;
        exit();
    }
    $stmt_check->bind_param("s", $email);
    $stmt_check->execute();
    $stmt_check->store_result();

    if ($stmt_check->num_rows > 0) {
        echo "Email already registered. <a href='login.html'>Login</a> or <a href='signup.html'>Try again</a>";
        exit();
    }
    $stmt_check->close();

    // Insert user
    $stmt_insert = $conn->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
    if (!$stmt_insert) {
        echo "Database error: " . $conn->error;
        exit();
    }
    $stmt_insert->bind_param("sss", $name, $email, $hashed_password);

    if ($stmt_insert->execute()) {
        $_SESSION['user_id'] = $conn->insert_id;
        $_SESSION['user_name'] = $name;
        header("Location: index.php"); // Redirect on success
        exit();
    } else {
        echo "Registration failed. Try again. <a href='signup.html'>Back</a>";
    }

    $stmt_insert->close();
    $conn->close();
} else {
    // If someone accesses this directly (GET), redirect to the form
    header("Location: signup.html");
    exit();
}
