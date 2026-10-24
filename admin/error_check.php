<?php
// error_check.php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

echo "<h1>PHP Error Test</h1>";

// Test 1: Check PHP version
echo "<p>PHP Version: " . phpversion() . "</p>";

// Test 2: Check session
session_start();
echo "<p>Session started: " . (session_status() === PHP_SESSION_ACTIVE ? 'Yes' : 'No') . "</p>";

// Test 3: Check config.php
echo "<p>Checking config.php...</p>";
if(file_exists('config.php')) {
    require 'config.php';
    echo "<p style='color:green;'>✓ config.php loaded</p>";
    
    if($conn) {
        echo "<p style='color:green;'>✓ Database connected</p>";
        
        // Test query
        $test = $conn->query("SELECT 1");
        if($test) {
            echo "<p style='color:green;'>✓ Query works</p>";
        } else {
            echo "<p style='color:red;'>✗ Query failed: " . $conn->error . "</p>";
        }
    } else {
        echo "<p style='color:red;'>✗ Database connection failed</p>";
    }
} else {
    echo "<p style='color:red;'>✗ config.php not found</p>";
}

// Test 4: Check news table
echo "<h2>Checking News Table</h2>";
$tables = $conn->query("SHOW TABLES LIKE 'news'");
if($tables->num_rows > 0) {
    echo "<p style='color:green;'>✓ News table exists</p>";
    
    // Show some data
    $data = $conn->query("SELECT id, title, status FROM news LIMIT 5");
    echo "<table border='1'><tr><th>ID</th><th>Title</th><th>Status</th></tr>";
    while($row = $data->fetch_assoc()) {
        echo "<tr><td>{$row['id']}</td><td>{$row['title']}</td><td>{$row['status']}</td></tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color:red;'>✗ News table not found</p>";
}
?>