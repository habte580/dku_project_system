<?php
require_once 'config/config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];

// Get document ID from URL parameter
$document_id = $_GET['id'] ?? 0;

if (!$document_id) {
    $_SESSION['error'] = "Invalid document ID.";
    header("Location: " . ($_SERVER['HTTP_REFERER'] ?? '../index.php'));
    exit;
}

try {
    // Query to get document details with proper access control
    $query = "SELECT d.*, p.student_id, p.advisor_id, p.coordinator_id, 
                     u.department as student_department,
                     a.department as advisor_department,
                     c.department as coordinator_department
              FROM documents d
              LEFT JOIN projects p ON d.project_id = p.project_id
              LEFT JOIN users u ON p.student_id = u.user_id
              LEFT JOIN users a ON p.advisor_id = a.user_id
              LEFT JOIN users c ON p.coordinator_id = c.user_id
              WHERE d.document_id = :document_id";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(":document_id", $document_id, PDO::PARAM_INT);
    $stmt->execute();
    $document = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$document) {
        $_SESSION['error'] = "Document not found.";
        header("Location: " . ($_SERVER['HTTP_REFERER'] ?? '../index.php'));
        exit;
    }

    // Check if user has permission to download this document
    $has_permission = false;

    switch ($user_role) {
        case 'student':
            // Students can download their own documents or documents from their projects
            if ($document['uploaded_by'] == $user_id || $document['student_id'] == $user_id) {
                $has_permission = true;
            }
            break;

        case 'advisor':
            // Advisors can download documents from projects they're advising
            if ($document['advisor_id'] == $user_id) {
                $has_permission = true;
            }
            // Or if they're in the same department as the student
            elseif ($document['advisor_department'] == $_SESSION['department']) {
                $has_permission = true;
            }
            break;

        case 'coordinator':
            // Coordinators can download documents from their department
            if ($document['coordinator_department'] == $_SESSION['department'] || 
                $document['student_department'] == $_SESSION['department']) {
                $has_permission = true;
            }
            break;

        case 'department_head':
            // Department heads can download documents from their department
            if ($document['student_department'] == $_SESSION['department'] ||
                $document['advisor_department'] == $_SESSION['department'] ||
                $document['coordinator_department'] == $_SESSION['department']) {
                $has_permission = true;
            }
            break;

        case 'admin':
            // Admins can download any document
            $has_permission = true;
            break;

        case 'examiner':
            // Examiners can download documents from projects they're examining
            $examiner_query = "SELECT COUNT(*) FROM projects WHERE project_id = :project_id AND examiner_id = :user_id";
            $examiner_stmt = $db->prepare($examiner_query);
            $examiner_stmt->bindParam(":project_id", $document['project_id']);
            $examiner_stmt->bindParam(":user_id", $user_id);
            $examiner_stmt->execute();
            if ($examiner_stmt->fetchColumn() > 0) {
                $has_permission = true;
            }
            break;
    }

    if (!$has_permission) {
        $_SESSION['error'] = "You don't have permission to download this document.";
        header("Location: " . ($_SERVER['HTTP_REFERER'] ?? '../index.php'));
        exit;
    }

    // Check if file exists
    $file_path = $document['file_path'];
    
    if (!file_exists($file_path)) {
        $_SESSION['error'] = "File not found on server. Please contact administrator.";
        header("Location: " . ($_SERVER['HTTP_REFERER'] ?? '../index.php'));
        exit;
    }

    // Log the download activity
    logActivity('document_download', "Downloaded document: " . $document['file_name'], $user_id);

    // Set headers for file download
    header('Content-Description: File Transfer');
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . basename($document['file_name']) . '"');
    header('Content-Transfer-Encoding: binary');
    header('Expires: 0');
    header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
    header('Pragma: public');
    header('Content-Length: ' . filesize($file_path));
    
    // Clear output buffer
    ob_clean();
    flush();
    
    // Read the file and output it
    readfile($file_path);
    exit;

} catch (PDOException $e) {
    error_log("Database error in download_document.php: " . $e->getMessage());
    $_SESSION['error'] = "Database error occurred. Please try again.";
    header("Location: " . ($_SERVER['HTTP_REFERER'] ?? '../index.php'));
    exit;
} catch (Exception $e) {
    error_log("Error in download_document.php: " . $e->getMessage());
    $_SESSION['error'] = "An error occurred while downloading the file.";
    header("Location: " . ($_SERVER['HTTP_REFERER'] ?? '../index.php'));
    exit;
}
?>