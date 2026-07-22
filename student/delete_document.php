<?php
require_once '../config/config.php';
checkRole(['student']);

$user_id = $_SESSION['user_id'];
$document_id = $_GET['id'] ?? 0;

if ($document_id) {
    // Verify ownership
    $query = "SELECT d.* FROM documents d 
              JOIN projects p ON d.project_id = p.project_id 
              WHERE d.document_id = :document_id AND p.student_id = :student_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":document_id", $document_id);
    $stmt->bindParam(":student_id", $user_id);
    $stmt->execute();
    $document = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($document) {
        // Delete file from server
        if (file_exists($document['file_path'])) {
            unlink($document['file_path']);
        }
        
        // Delete database record
        $delete_query = "DELETE FROM documents WHERE document_id = :document_id";
        $delete_stmt = $db->prepare($delete_query);
        $delete_stmt->bindParam(":document_id", $document_id);
        
        if ($delete_stmt->execute()) {
            $_SESSION['success'] = "Document deleted successfully!";
            logActivity('document_delete', "Deleted document: " . $document['file_name']);
        } else {
            $_SESSION['error'] = "Error deleting document!";
        }
    } else {
        $_SESSION['error'] = "Document not found or access denied!";
    }
}

header("Location: upload_project.php");
exit;
?>