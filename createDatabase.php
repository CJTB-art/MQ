<?php
// Database connection settings
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "user_db";

// Connect to MySQL
$conn = new mysqli($host, $user, $pass);

// If connection fails
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Create DB if not exists
$conn->query("CREATE DATABASE IF NOT EXISTS $dbname");
$conn->select_db($dbname);

// SQL to create users table
$sql = "
CREATE TABLE IF NOT EXISTS usertsTwo (
    id INT(11) NOT NULL AUTO_INCREMENT,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('user','admin') NOT NULL,
    theme VARCHAR(20) DEFAULT 'fire',
    PRIMARY KEY (id)
)
ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
";

// SQL to create messages table
$sql_messages = "
CREATE TABLE IF NOT EXISTS messages (
    id INT(11) NOT NULL AUTO_INCREMENT,
    sender VARCHAR(255) NOT NULL,
    receiver_id INT(11) NOT NULL,
    message TEXT NOT NULL,
    status ENUM('unread','read') DEFAULT 'unread',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
";

// Execute table creation
if ($conn->query($sql) === TRUE) {
    echo "Table 'users' created successfully!";
} else {
    echo "Error creating table: " . $conn->error;
}

// Execute messages table creation
if ($conn->query($sql_messages) === TRUE) {
    echo "Table 'messages' created successfully!<br>";
} else {
    echo "Error creating messages table: " . $conn->error . "<br>";
}

$conn->close();
?>
