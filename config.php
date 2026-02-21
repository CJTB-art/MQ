<?php
// Database connection details (consider storing these in environment variables in production)
$host = "localhost";
$user = "root";
$password = "";
$database = "user_db";

// Create the connection
$conn = new mysqli($host, $user, $password, $database);

// Check the connection
if ($conn->connect_error) {
    error_log("Connection failed: " . $conn->connect_error);

    // For API requests, return JSON instead of dying with HTML
    if (
        !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
        strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest'
    ) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'Database connection failed']);
        exit;
    }

    // For regular page requests, die with message
    die("Connection failed. Please try again later.");
}

// Set charset to prevent encoding issues
$conn->set_charset("utf8mb4");
