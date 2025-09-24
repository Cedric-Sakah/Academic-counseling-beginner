<?php
/**
 * Main Configuration File
 * Academic Counseling System
 */

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Define constants
define('BASE_URL', 'http://localhost/academic_counseling_system/');
define('INCLUDES_PATH', __DIR__ . '/../../includes/');
define('PAGES_PATH', __DIR__ . '/../../pages/');
define('ASSETS_PATH', __DIR__ . '/../../assets/');

// Include database configuration
require_once __DIR__ . '/database.php';

// Error reporting (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Timezone
date_default_timezone_set('Africa/Douala');

// Initialize database connection
try {
    $database = new Database();
    $db = $database->getConnection();
} catch (PDOException $e) {
    // If connection fails, display a user-friendly error page and stop execution.
    // In a production environment, you would log this error and show a generic error page.
    die("<h1>Database Connection Error</h1><p>Could not connect to the database. Please check your configuration in 'config/database.php' and ensure your database server is running.</p><p><strong>Error details:</strong> " . $e->getMessage() . "</p>");
}

// Helper functions
function redirect($url) {
    header("Location: " . $url);
    exit();
}

function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function requireLogin($loginUrl = '../../login.php') {
    if (!isLoggedIn()) {
        redirect($loginUrl);
        exit();
    }
}

function getUserType() {
    return isset($_SESSION['user_type']) ? $_SESSION['user_type'] : null;
}

function checkUserType($required_type) {
    if (getUserType() !== $required_type) {
        redirect('../../login.php');
    }
}

function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

function formatDate($date) {
    return date('M d, Y', strtotime($date));
}

function formatDateTime($datetime) {
    return date('M d, Y g:i A', strtotime($datetime));
}
?>
