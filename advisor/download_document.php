<?php
require_once 'config/config.php';

if (!isLoggedIn()) {
    header("Location: login.php");
    exit;
}

$document_id = $_GET['id'] ?? 0;

if ($document_id) {
    $query = "SELECT d.*, p.student_id, p.advisor_id, p.examiner_id 
              FROM documents d 
              JOIN projects p ON d.project_id = p.project_id 
              WHERE d.document_id = :document_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":document_id", $document_id);
    $stmt->execute();
    $document = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($document) {
        // Check permission
        $can_download = false;
        $user_id = $_SESSION['user_id'];
        $user_role = $_SESSION['role'];
        
        if ($user_role == 'admin') {
            $can_download = true;
        } elseif ($user_id == $document['student_id']) {
            $can_download = true;
        } elseif ($user_id == $document['advisor_id'] && $user_role == 'advisor') {
            $can_download = true;
        } elseif ($user_id == $document['examiner_id'] && $user_role == 'examiner') {
            $can_download = true;
        } elseif ($user_role == 'coordinator' || $user_role == 'department_head') {
            $can_download = true;
        }
        
        if ($can_download && file_exists($document['file_path'])) {
            // Log download activity
            logActivity('document_download', "Downloaded: " . $document['file_name']);
            
            // Set headers for download
            header('Content-Description: File Transfer');
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="' . basename($document['file_name']) . '"');
            header('Expires: 0');
            header('Cache-Control: must-revalidate');
            header('Pragma: public');
            header('Content-Length: ' . filesize($document['file_path']));
            readfile($document['file_path']);
            exit;
        } else {
            header("Location: unauthorized.php");
            exit;
        }
    }
}

header("Location: dashboard.php");
exit;
?>