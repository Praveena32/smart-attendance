<?php
// Database configuration
ini_set('display_errors', 0);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
// TiDB Cloud Connection
define('DB_HOST', '75.2.106.174');
define('DB_USER', '2Nwg7edTxLRFpKu.root');
define('DB_PASS', 'EWwNvRvJ46ksc5BX');
define('DB_NAME', 'suams_db');
define('DB_PORT', '4000');

function getDBConnection()
{
    $conn = mysqli_init();

    // TiDB requires SSL
    mysqli_ssl_set($conn, NULL, NULL, NULL, NULL, NULL);

    // Establish the connection
    if (!mysqli_real_connect($conn, DB_HOST, DB_USER, DB_PASS, DB_NAME, (int) DB_PORT, NULL, MYSQLI_CLIENT_SSL)) {
        die("Connect Error (" . mysqli_connect_errno() . ") " . mysqli_connect_error());
    }

    return $conn;
}

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
function isLoggedIn()
{
    return isset($_SESSION['user_id']);
}

// Redirect if not logged in
// Redirect if not logged in
function requireLogin()
{
    if (!isLoggedIn()) {
        header("Location: login.php");
        exit();
    }
}

// Check user role
function checkRole($requiredRole)
{
    if (!isset($_SESSION['role']) || $_SESSION['role'] != $requiredRole) {
        header("Location: login.php?error=unauthorized");
        exit();
    }
}

// Get user role
function getUserRole()
{
    return isset($_SESSION['role']) ? $_SESSION['role'] : 'guest';
}

// Get user name
function getUserName()
{
    return isset($_SESSION['name']) ? $_SESSION['name'] : 'Guest';
}
?>