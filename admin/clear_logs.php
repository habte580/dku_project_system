<?php
require_once '../config/config.php';
checkRole(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Clear activity logs
        $clear_query = "DELETE FROM user_activity_logs";
        $stmt = $db->prepare($clear_query);
        $stmt->execute();
        
        // Log the action
        logActivity('clear_logs', 'Cleared all activity logs');
        
        $_SESSION['success'] = "Activity logs cleared successfully!";
        header("Location: system_monitoring.php");
        exit;
        
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error clearing logs: " . $e->getMessage();
        header("Location: system_monitoring.php");
        exit;
    }
} else {
    header("Location: system_monitoring.php");
    exit;
}
?>