<?php
/**
 * Database Connection Test Script
 * Run this file in your browser to test the database connection
 */

// Database configuration
$DB_HOST = '127.0.0.1';
$DB_USER = 'root';
$DB_PASS = '';
$DB_NAME = 'videoshare';

echo "<h2>Database Connection Test</h2>";
echo "<hr>";

// Test 1: Check if MySQLi extension is available
echo "<h3>Test 1: MySQLi Extension</h3>";
if (extension_loaded('mysqli')) {
    echo "✓ MySQLi extension is loaded<br>";
} else {
    echo "✗ MySQLi extension is NOT loaded<br>";
    echo "Please enable the mysqli extension in your php.ini file<br>";
    exit;
}

// Test 2: Try to connect to MySQL server
echo "<h3>Test 2: MySQL Server Connection</h3>";
$conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS);

if ($conn->connect_error) {
    echo "✗ Connection failed: " . $conn->connect_error . "<br>";
    echo "<strong>Possible solutions:</strong><br>";
    echo "1. Make sure XAMPP MySQL is running<br>";
    echo "2. Check if MySQL service is started in XAMPP Control Panel<br>";
    echo "3. Verify the host, username, and password in db.php<br>";
    exit;
} else {
    echo "✓ Successfully connected to MySQL server<br>";
    echo "MySQL Version: " . $conn->server_info . "<br>";
}

// Test 3: Check if database exists
echo "<h3>Test 3: Database Existence</h3>";
$result = $conn->query("SHOW DATABASES LIKE '$DB_NAME'");
if ($result->num_rows > 0) {
    echo "✓ Database '$DB_NAME' exists<br>";
} else {
    echo "✗ Database '$DB_NAME' does NOT exist<br>";
    echo "<strong>Solution:</strong> Run the setup_database.sql file in phpMyAdmin or MySQL command line<br>";
    $conn->close();
    exit;
}

// Test 4: Select the database
echo "<h3>Test 4: Database Selection</h3>";
if ($conn->select_db($DB_NAME)) {
    echo "✓ Successfully selected database '$DB_NAME'<br>";
} else {
    echo "✗ Failed to select database '$DB_NAME': " . $conn->error . "<br>";
    $conn->close();
    exit;
}

// Test 5: Check if users table exists
echo "<h3>Test 5: Users Table</h3>";
$result = $conn->query("SHOW TABLES LIKE 'users'");
if ($result->num_rows > 0) {
    echo "✓ Table 'users' exists<br>";
    
    // Show table structure
    $result = $conn->query("DESCRIBE users");
    echo "<br><strong>Table Structure:</strong><br>";
    echo "<table border='1' cellpadding='5' style='border-collapse: collapse;'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['Field'] . "</td>";
        echo "<td>" . $row['Type'] . "</td>";
        echo "<td>" . $row['Null'] . "</td>";
        echo "<td>" . $row['Key'] . "</td>";
        echo "<td>" . ($row['Default'] ?? 'NULL') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "✗ Table 'users' does NOT exist<br>";
    echo "<strong>Solution:</strong> Run the setup_database.sql file to create the table<br>";
}

// Test 6: Test db.php file
echo "<h3>Test 6: db.php File</h3>";
if (file_exists(__DIR__ . '/db.php')) {
    echo "✓ db.php file exists<br>";
    
    // Try to require it
    try {
        require_once __DIR__ . '/db.php';
        if (isset($conn) && $conn instanceof mysqli && !$conn->connect_error) {
            echo "✓ db.php connection works correctly<br>";
        } else {
            echo "✗ db.php connection has errors<br>";
        }
    } catch (Exception $e) {
        echo "✗ Error requiring db.php: " . $e->getMessage() . "<br>";
    }
} else {
    echo "✗ db.php file not found<br>";
}

$conn->close();

echo "<hr>";
echo "<h3 style='color: green;'>✓ All tests completed!</h3>";
echo "<p>If all tests passed, your database is ready to use.</p>";
echo "<p><strong>Next steps:</strong></p>";
echo "<ul>";
echo "<li>If database or table doesn't exist, import setup_database.sql in phpMyAdmin</li>";
echo "<li>You can now use the login and registration features</li>";
echo "</ul>";

