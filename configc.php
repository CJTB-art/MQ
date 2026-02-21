<?php
// Freesqldatabase Configuration
$host = "sql12.freesqldatabase.com";
$user = "sql12817657";
$password = "bRA8pej1RI";
$database = "sql12817657";

// Create the connection
$conn = new mysqli($host, $user, $password, $database);

// Check the connection
if ($conn->connect_error) {
    error_log("Connection failed: " . $conn->connect_error);
    // Don't die here for API requests - let the calling script handle it
    if (php_sapi_name() !== 'cli') {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'Database connection failed']);
        exit;
    }
}

// Set charset to prevent encoding issues
$conn->set_charset("utf8mb4");
