<?php
require_once '../config/config.php';
checkRole(['student']);

$user_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Get student's active project
$query = "SELECT p.*, at.title as available_title 
          FROM projects p 
          LEFT JOIN available_titles at ON p.title_id = at.title_id 
          WHERE p.student_id = :user_id AND p.status IN ('title_approved', 'in_progress', 'under_review')";
$stmt = $db->prepare($query);
$stmt->bindParam(":user_id", $user_id);
$stmt->execute();
$project = $stmt->fetch(PDO::FETCH_ASSOC);

// Initialize documents array
$documents = [];

if (!$project) {
    $error = "You don't have an active project. Please submit a title first.";
} else {
    // Handle file upload only if project exists
    if ($_POST && isset($_POST['upload_document'])) {
        $document_type = $_POST['document_type'];
        $description = $_POST['description'] ?? ''; // Optional description
        
        // File upload handling
        if (isset($_FILES['document_file']) && $_FILES['document_file']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['document_file'];
            
            // Validate file type
            $allowed_types = ['pdf', 'doc', 'docx', 'zip', 'txt'];
            $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            
            if (!in_array($file_extension, $allowed_types)) {
                $error = "Invalid file type. Allowed types: " . implode(', ', $allowed_types);
            } elseif ($file['size'] > 10 * 1024 * 1024) { // 10MB limit
                $error = "File size too large. Maximum size is 10MB.";
            } else {
                // Create uploads directory if not exists
                $upload_dir = '../assets/uploads/projects/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                // Generate unique filename
                $filename = 'project_' . $project['project_id'] . '_' . time() . '_' . uniqid() . '.' . $file_extension;
                $file_path = $upload_dir . $filename;
                
                if (move_uploaded_file($file['tmp_name'], $file_path)) {
                    // Save to database - REMOVED DESCRIPTION COLUMN
                    try {
                        $query = "INSERT INTO documents (project_id, document_type, file_name, file_path, uploaded_by) 
                                  VALUES (:project_id, :document_type, :file_name, :file_path, :uploaded_by)";
                        
                        $stmt = $db->prepare($query);
                        $stmt->bindParam(":project_id", $project['project_id']);
                        $stmt->bindParam(":document_type", $document_type);
                        $stmt->bindParam(":file_name", $file['name']);
                        $stmt->bindParam(":file_path", $file_path);
                        $stmt->bindParam(":uploaded_by", $user_id);
                        
                        if ($stmt->execute()) {
                            // Update project status if needed
                            if ($document_type == 'final_project' && $project['status'] != 'completed') {
                                $update_query = "UPDATE projects SET status = 'under_review' WHERE project_id = :project_id";
                                $update_stmt = $db->prepare($update_query);
                                $update_stmt->bindParam(":project_id", $project['project_id']);
                                $update_stmt->execute();
                            }
                            
                            $success = "Document uploaded successfully!";
                            logActivity('document_upload', "Uploaded $document_type: " . $file['name']);
                            
                            // Notify advisor
                            if ($project['advisor_id']) {
                                sendNotification($project['advisor_id'], "Student uploaded a new document: " . $file['name']);
                            }
                            
                            // Refresh the page to show the new document
                            header("Location: upload_project.php");
                            exit;
                        } else {
                            $error = "Error saving document to database.";
                        }
                    } catch (PDOException $e) {
                        $error = "Database error: " . $e->getMessage();
                    }
                } else {
                    $error = "Error uploading file. Please try again.";
                }
            }
        } else {
            $error = "Please select a file to upload.";
        }
    }

    // Get uploaded documents only if project exists
    $query = "SELECT * FROM documents WHERE project_id = :project_id ORDER BY upload_date DESC";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":project_id", $project['project_id']);
    $stmt->execute();
    $documents = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Project - DKU Project & Research System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-blue: #1a237e;
            --accent-blue: #283593;
            --light-blue: #e8eaf6;
            --gold: #ffd700;
            --dark-gold: #b8860b;
            --white: #ffffff;
            --light-gray: #f8f9fa;
            --dark-gray: #343a40;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f7fb;
            color: #333;
        }

        .sidebar {
            background: linear-gradient(135deg, var(--primary-blue), var(--accent-blue));
            color: white;
            height: 100vh;
            position: fixed;
            padding-top: 20px;
            box-shadow: 3px 0 10px rgba(0,0,0,0.1);
        }

        .sidebar .nav-link {
            color: rgba(255,255,255,0.8);
            padding: 12px 20px;
            margin: 5px 15px;
            border-radius: 8px;
            transition: all 0.3s;
        }

        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            background: rgba(255,255,255,0.1);
            color: white;
        }

        .sidebar .nav-link i {
            width: 25px;
            text-align: center;
            margin-right: 10px;
        }

        .main-content {
            margin-left: 250px;
            padding: 20px;
        }

        .dashboard-header {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 25px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            border-left: 4px solid var(--gold);
            background-image: linear-gradient(to right, white 97%, var(--gold) 3%);
        }

        .dashboard-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 25px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        }

        .dashboard-card .card-header {
            background: transparent;
            border-bottom: 1px solid #eaeaea;
            padding: 15px 0;
            margin-bottom: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .dashboard-card .card-title {
            font-weight: 600;
            color: var(--primary-blue);
            margin: 0;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--light-blue);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            color: var(--primary-blue);
        }

        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .status-title-approved { background: #28a745; color: white; }
        .status-in-progress { background: #fd7e14; color: white; }
        .status-under-review { background: #ffc107; color: black; }

        .file-upload-area {
            border: 2px dashed #dee2e6;
            border-radius: 10px;
            padding: 40px 20px;
            text-align: center;
            transition: all 0.3s;
            background: #f8f9fa;
        }

        .file-upload-area:hover {
            border-color: var(--primary-blue);
            background: var(--light-blue);
        }

        .file-upload-area.dragover {
            border-color: var(--primary-blue);
            background: var(--light-blue);
        }

        .document-type-badge {
            font-size: 0.75rem;
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }
            .main-content {
                margin-left: 0;
            }
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 d-md-block sidebar collapse">
                <div class="position-sticky pt-3">
                    <div class="text-center mb-4">
                        <h4><i class="fas fa-user-graduate me-2"></i>Student Portal</h4>
                        <hr style="border-color: rgba(255,255,255,0.2);">
                    </div>
                    
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link" href="index.php">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="submit_title.php">
                                <i class="fas fa-edit"></i> Submit Title
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="upload_project.php">
                                <i class="fas fa-upload"></i> Upload Project
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="progress_tracking.php">
                                <i class="fas fa-chart-line"></i> Progress Tracking
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="view_results.php">
                                <i class="fas fa-chart-bar"></i> View Results
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="documents.php">
                                <i class="fas fa-file"></i> My Documents
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="notifications.php">
                                <i class="fas fa-bell"></i> Notifications
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="profile.php">
                                <i class="fas fa-user"></i> My Profile
                            </a>
                        </li>
                        <li class="nav-item mt-4">
                            <a class="nav-link" href="../logout.php">
                                <i class="fas fa-sign-out-alt"></i> Logout
                            </a>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Main Content -->
            <main class="col-md-9 col-lg-10 main-content">
                <!-- Dashboard Header -->
                <div class="dashboard-header">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h1 class="h3 mb-1">Upload Project Documents</h1>
                            <p class="text-muted mb-0">Manage your project files and submissions</p>
                        </div>
                        <div class="col-md-4 text-end">
                            <div class="d-flex align-items-center justify-content-end">
                                <div class="me-3 text-end">
                                    <small class="text-muted">Project Status:</small>
                                    <div>
                                        <?php if (isset($project['status'])): ?>
                                            <span class="status-badge status-<?php echo str_replace('_', '-', $project['status']); ?>">
                                                <?php echo ucfirst(str_replace('_', ' ', $project['status'])); ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="text-muted">No active project</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="user-avatar">
                                    <?php echo strtoupper(substr($_SESSION['first_name'], 0, 1) . substr($_SESSION['last_name'], 0, 1)); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>

                <?php if ($project): ?>
                    <!-- Project Info -->
                    <div class="dashboard-card">
                        <div class="card-header">
                            <h5 class="card-title">Current Project</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-8">
                                    <h5 class="text-primary">
                                        <?php 
                                        $project_title = !empty($project['custom_title']) ? $project['custom_title'] : 
                                                       (!empty($project['available_title']) ? $project['available_title'] : 'Untitled Project');
                                        echo htmlspecialchars($project_title);
                                        ?>
                                    </h5>
                                    <?php if (!empty($project['description'])): ?>
                                        <p class="text-muted"><?php echo htmlspecialchars($project['description']); ?></p>
                                    <?php endif; ?>
                                </div>
                                <div class="col-md-4">
                                    <table class="table table-sm table-borderless">
                                        <tr>
                                            <th>Project Type:</th>
                                            <td>
                                                <span class="badge bg-<?php echo ($project['project_type'] ?? 'project') == 'project' ? 'primary' : 'info'; ?>">
                                                    <?php echo ucfirst($project['project_type'] ?? 'project'); ?>
                                                </span>
                                            </td>
                                        </tr>
                                        <tr>
                                            <th>Advisor:</th>
                                            <td>
                                                <?php if (!empty($project['advisor_id'])): ?>
                                                    <span class="text-success"><i class="fas fa-check-circle me-1"></i>Assigned</span>
                                                <?php else: ?>
                                                    <span class="text-warning"><i class="fas fa-clock me-1"></i>Pending</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <tr>
                                            <th>Documents:</th>
                                            <td>
                                                <span class="badge bg-secondary"><?php echo count($documents); ?> uploaded</span>
                                            </td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <!-- Upload Form -->
                        <div class="col-lg-7">
                            <div class="dashboard-card">
                                <div class="card-header">
                                    <h5 class="card-title"><i class="fas fa-upload me-2"></i>Upload New Document</h5>
                                </div>
                                <div class="card-body">
                                    <form method="POST" enctype="multipart/form-data" id="uploadForm">
                                        <div class="mb-3">
                                            <label class="form-label">Document Type</label>
                                            <select class="form-control" name="document_type" required>
                                                <option value="">Select Document Type</option>
                                                <option value="concept_note">Concept Note</option>
                                                <option value="proposal">Project Proposal</option>
                                                <option value="progress_report">Progress Report</option>
                                                <option value="final_project">Final Project</option>
                                                <option value="research_paper">Research Paper</option>
                                                <option value="other">Other Document</option>
                                            </select>
                                        </div>
                                        <!-- REMOVED DESCRIPTION FIELD -->
                                        <div class="mb-3">
                                            <label class="form-label">Select File</label>
                                            <div class="file-upload-area" id="dropZone">
                                                <i class="fas fa-cloud-upload-alt fa-3x text-muted mb-3"></i>
                                                <h5>Drag & Drop your file here</h5>
                                                <p class="text-muted">or click to browse</p>
                                                <input type="file" class="form-control d-none" name="document_file" id="document_file" accept=".pdf,.doc,.docx,.zip,.txt" required>
                                                <button type="button" class="btn btn-outline-primary mt-2" onclick="document.getElementById('document_file').click()">
                                                    <i class="fas fa-folder-open me-2"></i>Choose File
                                                </button>
                                                <div class="form-text mt-2">
                                                    Allowed file types: PDF, DOC, DOCX, ZIP, TXT (Max: 10MB)
                                                </div>
                                            </div>
                                            <div id="fileInfo" class="mt-2"></div>
                                        </div>
                                        <button type="submit" name="upload_document" class="btn btn-success btn-lg w-100">
                                            <i class="fas fa-upload me-2"></i> Upload Document
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <!-- Upload Guidelines -->
                        <div class="col-lg-5">
                            <div class="dashboard-card">
                                <div class="card-header">
                                    <h5 class="card-title"><i class="fas fa-info-circle me-2"></i>Upload Guidelines</h5>
                                </div>
                                <div class="card-body">
                                    <h6>Document Types:</h6>
                                    <ul class="small mb-4">
                                        <li><strong>Concept Note:</strong> Initial project idea and scope (1-2 pages)</li>
                                        <li><strong>Project Proposal:</strong> Detailed project plan and methodology</li>
                                        <li><strong>Progress Report:</strong> Regular updates on project development</li>
                                        <li><strong>Final Project:</strong> Complete project submission</li>
                                        <li><strong>Research Paper:</strong> Academic research document</li>
                                    </ul>
                                    
                                    <h6>Requirements:</h6>
                                    <ul class="small mb-4">
                                        <li>File size must not exceed 10MB</li>
                                        <li>Use descriptive filenames</li>
                                        <li>Include proper documentation</li>
                                        <li>Follow university formatting guidelines</li>
                                        <li>Ensure proper citations and references</li>
                                    </ul>
                                    
                                    <div class="alert alert-info">
                                        <small>
                                            <i class="fas fa-bell me-2"></i>
                                            <strong>Notification:</strong> Your advisor will be automatically notified when you upload new documents.
                                        </small>
                                    </div>

                                    <div class="alert alert-warning">
                                        <small>
                                            <i class="fas fa-exclamation-triangle me-2"></i>
                                            <strong>Important:</strong> Uploading "Final Project" will change your project status to "Under Review".
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Uploaded Documents -->
                    <div class="dashboard-card">
                        <div class="card-header">
                            <h5 class="card-title"><i class="fas fa-files me-2"></i>Uploaded Documents</h5>
                            <span class="badge bg-primary"><?php echo count($documents); ?> files</span>
                        </div>
                        <div class="card-body">
                            <?php if (count($documents) > 0): ?>
                                <div class="table-responsive">
                                    <table class="table table-striped">
                                        <thead>
                                            <tr>
                                                <th>Document Type</th>
                                                <th>File Name</th>
                                                <th>Upload Date</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($documents as $doc): ?>
                                            <tr>
                                                <td>
                                                    <span class="badge document-type-badge bg-primary">
                                                        <?php echo ucwords(str_replace('_', ' ', $doc['document_type'])); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <i class="fas fa-file me-2 text-muted"></i> 
                                                    <?php echo htmlspecialchars($doc['file_name']); ?>
                                                </td>
                                                <td><?php echo date('M d, Y H:i', strtotime($doc['upload_date'])); ?></td>
                                                <td>
                                                    <div class="btn-group btn-group-sm">
                                                        <a href="../download_document.php?id=<?php echo $doc['document_id']; ?>" 
                                                           class="btn btn-outline-primary" title="Download">
                                                            <i class="fas fa-download"></i>
                                                        </a>
                                                        <button onclick="deleteDocument(<?php echo $doc['document_id']; ?>)" 
                                                                class="btn btn-outline-danger" title="Delete">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <div class="text-center py-5 text-muted">
                                    <i class="fas fa-folder-open fa-3x mb-3"></i>
                                    <h5>No documents uploaded yet</h5>
                                    <p>Start by uploading your first document using the form above.</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="dashboard-card">
                        <div class="card-body text-center py-5">
                            <i class="fas fa-folder-plus fa-3x text-warning mb-3"></i>
                            <h5 class="text-warning">No Active Project</h5>
                            <p class="text-muted mb-4">You need to have an approved project title before you can upload documents.</p>
                            <a href="submit_title.php" class="btn btn-primary me-2">
                                <i class="fas fa-edit me-2"></i>Submit Project Title
                            </a>
                            <a href="progress_tracking.php" class="btn btn-outline-primary">
                                <i class="fas fa-chart-line me-2"></i>Check Status
                            </a>
                        </div>
                    </div>
                <?php endif; ?>
            </main>
        </div>
    </div>

    <script>
        function deleteDocument(docId) {
            if (confirm('Are you sure you want to delete this document? This action cannot be undone.')) {
                window.location.href = 'delete_document.php?id=' + docId;
            }
        }

        // File upload drag and drop functionality
        document.addEventListener('DOMContentLoaded', function() {
            const dropZone = document.getElementById('dropZone');
            const fileInput = document.getElementById('document_file');
            const fileInfo = document.getElementById('fileInfo');

            if (fileInput) {
                fileInput.addEventListener('change', function(e) {
                    if (this.files.length > 0) {
                        showFileInfo(this.files[0]);
                    }
                });
            }

            if (dropZone) {
                dropZone.addEventListener('click', function() {
                    fileInput.click();
                });

                ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
                    dropZone.addEventListener(eventName, preventDefaults, false);
                });

                function preventDefaults(e) {
                    e.preventDefault();
                    e.stopPropagation();
                }

                ['dragenter', 'dragover'].forEach(eventName => {
                    dropZone.addEventListener(eventName, highlight, false);
                });

                ['dragleave', 'drop'].forEach(eventName => {
                    dropZone.addEventListener(eventName, unhighlight, false);
                });

                function highlight() {
                    dropZone.classList.add('dragover');
                }

                function unhighlight() {
                    dropZone.classList.remove('dragover');
                }

                dropZone.addEventListener('drop', handleDrop, false);

                function handleDrop(e) {
                    const dt = e.dataTransfer;
                    const files = dt.files;
                    fileInput.files = files;
                    if (files.length > 0) {
                        showFileInfo(files[0]);
                    }
                }
            }

            function showFileInfo(file) {
                const fileSize = (file.size / (1024 * 1024)).toFixed(2);
                fileInfo.innerHTML = `
                    <div class="alert alert-info">
                        <i class="fas fa-file me-2"></i>
                        <strong>${file.name}</strong> (${fileSize} MB)
                        <br><small>Ready for upload</small>
                    </div>
                `;
            }
        });
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>