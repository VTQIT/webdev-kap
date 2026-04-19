<?php
/**
 * Database Configuration
 * Update these settings according to your XAMPP configuration
 */

define('DB_HOST', 'localhost');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', '');          // Default XAMPP password is empty
define('DB_NAME', 'ecommerce_db');

/**
 * Create database connection
 * @return mysqli
 */
function getDBConnection() {
    $conn = new mysqli(DB_HOST, DB_USERNAME, DB_PASSWORD, DB_NAME);
    
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    
    $conn->set_charset("utf8mb4");
    return $conn;
}

/**
 * Close database connection
 * @param mysqli $conn
 */
function closeDBConnection($conn) {
    $conn->close();
}
?>
