<?php
// Error Reporting: SHOW errors while developing
error_reporting(E_ALL);
ini_set('display_errors', 1); // Set to 0 when live
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/logs/healthguard_php_error.log');

session_start();
include 'db_connect.php';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // Sanitize input
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        echo "Please enter both email and password. <a href='login.html'>Go back</a>";
        exit();
    }

    // Prepare and check user
    $stmt = $conn->prepare("SELECT id, name, password FROM users WHERE email = ?");
    if (!$stmt) {
        echo "Database error. Please try again.";
        error_log("Prepare failed: " . $conn->error);
        exit();
    }

    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows === 1) {
        $stmt->bind_result($id, $name, $hashed_password);
        $stmt->fetch();

        if (password_verify($password, $hashed_password)) {
            $_SESSION['user_id'] = $id;
            $_SESSION['user_name'] = $name;

            // Optional log
            error_log("User logged in: $email");

            // ✅ Redirect to index
            header("Location: index.php");
            exit();
        } else {
            echo "Incorrect password. <a href='login.html'>Try again</a>";
        }
    } else {
        echo "Account not found. <a href='signup.html'>Sign up</a>";
    }

    $stmt->close();
    $conn->close();
} else {
    // If accessed directly
    header("Location: login.html");
    exit();
}
