<?php
$DB_HOST = '127.0.0.1';
$DB_USER = 'root';
$DB_PASS = '';
$DB_NAME = 'videoshare';

// Connect to MySQL server first (without selecting database)
$conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS);

// Check server connection
if ($conn->connect_error) {
    http_response_code(500);
    die(json_encode(['success' => false, 'error' => 'Database connection failed: ' . $conn->connect_error]));
}

// Select the database
if (!$conn->select_db($DB_NAME)) {
    http_response_code(500);
    die(json_encode(['success' => false, 'error' => 'Database selection failed: ' . $conn->error]));
}

// Set charset to utf8mb4 for proper character handling
$conn->set_charset("utf8mb4");

session_start();
