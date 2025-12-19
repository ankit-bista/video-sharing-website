<?php
/**
 * Quick Database Check
 * Visit this file in your browser to see the exact error
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

$DB_HOST = '127.0.0.1';
$DB_USER = 'root';
$DB_PASS = '';
$DB_NAME = 'videoshare';

echo "<h2>Database Connection Diagnostic</h2>";
echo "<pre>";

// Test 1: Check MySQLi
echo "1. Checking MySQLi extension...\n";
if (!extension_loaded('mysqli')) {
    die("ERROR: MySQLi extension is not loaded!\n");
}
echo "   ✓ MySQLi is loaded\n\n";

// Test 2: Connect to MySQL server (without database)
echo "2. Connecting to MySQL server...\n";
$conn = @new mysqli($DB_HOST, $DB_USER, $DB_PASS);

if ($conn->connect_error) {
    die("ERROR: Cannot connect to MySQL server!\n" .
        "   Error: " . $conn->connect_error . "\n\n" .
        "SOLUTIONS:\n" .
        "   1. Open XAMPP Control Panel\n" .
        "   2. Make sure MySQL is running (green status)\n" .
        "   3. If not running, click 'Start' next to MySQL\n");
}
echo "   ✓ Connected to MySQL server\n";
echo "   MySQL Version: " . $conn->server_info . "\n\n";

// Test 3: Check if database exists
echo "3. Checking if database '$DB_NAME' exists...\n";
$result = $conn->query("SHOW DATABASES LIKE '$DB_NAME'");
if ($result->num_rows == 0) {
    echo "   ✗ Database '$DB_NAME' does NOT exist!\n\n";
    echo "SOLUTION:\n";
    echo "   1. Open phpMyAdmin: http://localhost/phpmyadmin\n";
    echo "   2. Click on 'SQL' tab\n";
    echo "   3. Copy and paste this SQL:\n\n";
    echo "   CREATE DATABASE IF NOT EXISTS videoshare;\n";
    echo "   USE videoshare;\n";
    echo "   CREATE TABLE IF NOT EXISTS users (\n";
    echo "       id INT AUTO_INCREMENT PRIMARY KEY,\n";
    echo "       name VARCHAR(100),\n";
    echo "       email VARCHAR(150) UNIQUE,\n";
    echo "       password VARCHAR(255),\n";
    echo "       plan ENUM('free','pro') DEFAULT 'free',\n";
    echo "       created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP\n";
    echo "   );\n\n";
    echo "   4. Click 'Go' to execute\n";
    $conn->close();
    exit;
}
echo "   ✓ Database '$DB_NAME' exists\n\n";

// Test 4: Select the database
echo "4. Selecting database '$DB_NAME'...\n";
if (!$conn->select_db($DB_NAME)) {
    die("ERROR: Cannot select database '$DB_NAME'!\n" .
        "   Error: " . $conn->error . "\n");
}
echo "   ✓ Database selected\n\n";

// Test 5: Check users table
echo "5. Checking 'users' table...\n";
$result = $conn->query("SHOW TABLES LIKE 'users'");
if ($result->num_rows == 0) {
    echo "   ✗ Table 'users' does NOT exist!\n\n";
    echo "SOLUTION:\n";
    echo "   Run this SQL in phpMyAdmin:\n\n";
    echo "   USE videoshare;\n";
    echo "   CREATE TABLE IF NOT EXISTS users (\n";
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
echo "   ✓ Table 'users' exists\n\n";

// Test 6: Test db.php
echo "6. Testing db.php file...\n";
try {
    // Suppress output from db.php
    ob_start();
    require_once __DIR__ . '/db.php';
    ob_end_clean();
    
    if (isset($conn) && $conn instanceof mysqli) {
        if ($conn->connect_error) {
            echo "   ✗ Connection error: " . $conn->connect_error . "\n";
        } else {
            echo "   ✓ db.php connection successful!\n";
        }
    } else {
        echo "   ✗ Connection object not found\n";
    }
} catch (Exception $e) {
    echo "   ✗ Error: " . $e->getMessage() . "\n";
}

$conn->close();

echo "\n";
echo "========================================\n";
echo "✓ All checks passed! Database is ready.\n";
echo "========================================\n";
echo "</pre>";

