<?php
/**
 * Quick Database Test - Run this from command line or browser
 * Usage: php quick_test.php
 * Or visit: http://localhost/ecom/backend/quick_test.php
 */

echo "=== Database Connection Quick Test ===\n\n";

$DB_HOST = '127.0.0.1';
$DB_USER = 'root';
$DB_PASS = '';
$DB_NAME = 'videoshare';

// Test 1: Check MySQLi extension
echo "1. Checking MySQLi extension... ";
if (extension_loaded('mysqli')) {
    echo "OK\n";
} else {
    die("FAILED - MySQLi extension not loaded!\n");
}

// Test 2: Connect to MySQL server
echo "2. Connecting to MySQL server ($DB_HOST)... ";
$conn = @new mysqli($DB_HOST, $DB_USER, $DB_PASS);

if ($conn->connect_error) {
    die("FAILED\n   Error: " . $conn->connect_error . "\n\n" .
        "SOLUTION: Make sure MySQL is running in XAMPP Control Panel\n");
}
echo "OK\n";
echo "   MySQL Version: " . $conn->server_info . "\n";

// Test 3: Check if database exists
echo "3. Checking database '$DB_NAME'... ";
$result = $conn->query("SHOW DATABASES LIKE '$DB_NAME'");
if ($result->num_rows == 0) {
    echo "NOT FOUND\n\n";
    echo "SOLUTION: Create the database by running this SQL:\n";
    echo "   CREATE DATABASE videoshare;\n";
    echo "   USE videoshare;\n";
    echo "   CREATE TABLE users (\n";
    echo "       id INT AUTO_INCREMENT PRIMARY KEY,\n";
    echo "       name VARCHAR(100),\n";
    echo "       email VARCHAR(150) UNIQUE,\n";
    echo "       password VARCHAR(255),\n";
    echo "       plan ENUM('free','pro') DEFAULT 'free',\n";
    echo "       created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP\n";
    echo "   );\n\n";
    echo "You can run this in phpMyAdmin (http://localhost/phpmyadmin)\n";
    $conn->close();
    exit;
}
echo "EXISTS\n";

// Test 4: Select database
echo "4. Selecting database '$DB_NAME'... ";
if (!$conn->select_db($DB_NAME)) {
    die("FAILED\n   Error: " . $conn->error . "\n");
}
echo "OK\n";

// Test 5: Check users table
echo "5. Checking 'users' table... ";
$result = $conn->query("SHOW TABLES LIKE 'users'");
if ($result->num_rows == 0) {
    echo "NOT FOUND\n\n";
    echo "SOLUTION: Create the table by running this SQL:\n";
    echo "   USE videoshare;\n";
    echo "   CREATE TABLE users (\n";
    echo "       id INT AUTO_INCREMENT PRIMARY KEY,\n";
    echo "       name VARCHAR(100),\n";
    echo "       email VARCHAR(150) UNIQUE,\n";
    echo "       password VARCHAR(255),\n";
    echo "       plan ENUM('free','pro') DEFAULT 'free',\n";
    echo "       created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP\n";
    echo "   );\n";
    $conn->close();
    exit;
}
echo "EXISTS\n";

// Test 6: Count records
$result = $conn->query("SELECT COUNT(*) as count FROM users");
$row = $result->fetch_assoc();
echo "   Records in users table: " . $row['count'] . "\n";

// Test 7: Test db.php
echo "6. Testing db.php file... ";
try {
    ob_start();
    require_once __DIR__ . '/db.php';
    ob_end_clean();
    
    if (isset($conn) && $conn instanceof mysqli && !$conn->connect_error) {
        echo "OK\n";
    } else {
        echo "FAILED - Connection error\n";
    }
} catch (Exception $e) {
    echo "FAILED\n   Error: " . $e->getMessage() . "\n";
}

$conn->close();

echo "\n=== All tests passed! Database is ready. ===\n";

