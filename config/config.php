<?php
// Check if session is not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'dku_project_research_db');
define('DB_USER', 'root');
define('DB_PASS', '');

// Create database connection with error handling
try {
    $db = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    // Log detailed error
    error_log("Database connection failed: " . $e->getMessage());
    
    // Show user-friendly message
    if (strpos($e->getMessage(), '1049') !== false) {
        die("Database 'dku_project_research_db' not found. Please create it first.");
    } elseif (strpos($e->getMessage(), '1045') !== false) {
        die("Access denied. Please check your database username and password.");
    } else {
        die("Database connection failed. Please check your configuration.");
    }
}

// Function to check user role
function checkRole($allowed_roles) {
    if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], $allowed_roles)) {
        header("Location: ../login.php");
        exit;
    }
}
// Function to send notifications
function sendNotification($receiver_id, $message) {
    global $db;
    
    try {
        $query = "INSERT INTO notifications (receiver_id, message) VALUES (:receiver_id, :message)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':receiver_id', $receiver_id);
        $stmt->bindParam(':message', $message);
        return $stmt->execute();
    } catch(PDOException $e) {
        error_log("Failed to send notification: " . $e->getMessage());
        return false;
    }
}

// Function to log activity
function logActivity($activity_type, $description) {
    global $db;
    $user_id = $_SESSION['user_id'] ?? null;
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
    
    try {
        $query = "INSERT INTO user_activity_logs (user_id, activity_type, description, ip_address, user_agent) 
                  VALUES (:user_id, :activity_type, :description, :ip_address, :user_agent)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->bindParam(':activity_type', $activity_type);
        $stmt->bindParam(':description', $description);
        $stmt->bindParam(':ip_address', $ip_address);
        $stmt->bindParam(':user_agent', $user_agent);
        $stmt->execute();
    } catch(PDOException $e) {
        error_log("Failed to log activity: " . $e->getMessage());
    }
}

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Get user full name
function getUserFullName($user_id = null) {
    global $db;
    if ($user_id === null) {
        $user_id = $_SESSION['user_id'] ?? null;
    }
    
    if (!$user_id) {
        return 'Unknown User';
    }
    
    try {
        $query = "SELECT first_name, last_name FROM users WHERE user_id = :user_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return $user ? $user['first_name'] . ' ' . $user['last_name'] : 'Unknown User';
    } catch(PDOException $e) {
        error_log("Failed to get user full name: " . $e->getMessage());
        return 'Unknown User';
    }
}
?>