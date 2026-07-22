<?php
require_once '../config/config.php';
checkRole(['student']);

$user_id = $_SESSION['user_id'];
$success = $_SESSION['success'] ?? '';
$error = $_SESSION['error'] ?? '';
unset($_SESSION['success'], $_SESSION['error']);

// Initialize variables with default values
$total_size_mb = 0;
$documents = [];
$doc_stats = [];

// Get student's active projects
$query = "SELECT p.*, at.title as available_title 
          FROM projects p 
          LEFT JOIN available_titles at ON p.title_id = at.title_id 
          WHERE p.student_id = :user_id 
          ORDER BY p.created_at DESC";
$stmt = $db->prepare($query);
$stmt->bindParam(":user_id", $user_id);
$stmt->execute();
$projects = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get all documents for the student's projects
$total_size = 0;
if (count($projects) > 0) {
    $project_ids = array_column($projects, 'project_id');
    $placeholders = str_repeat('?,', count($project_ids) - 1) . '?';
    
    $query = "SELECT d.*, p.custom_title, p.project_id, at.title as available_title,
                     u.first_name, u.last_name
              FROM documents d 
              JOIN projects p ON d.project_id = p.project_id
              LEFT JOIN available_titles at ON p.title_id = at.title_id
              LEFT JOIN users u ON d.uploaded_by = u.user_id
              WHERE d.project_id IN ($placeholders) 
              ORDER BY d.upload_date DESC";
    $stmt = $db->prepare($query);
    $stmt->execute($project_ids);
    $documents = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calculate total storage used
    foreach ($documents as $doc) {
        if (file_exists($doc['file_path'])) {
            $total_size += filesize($doc['file_path']);
        }
    }
    $total_size_mb = round($total_size / (1024 * 1024), 2);
}

// Get document statistics by type
if (count($documents) > 0) {
    foreach ($documents as $doc) {
        $type = $doc['document_type'];
        if (!isset($doc_stats[$type])) {
            $doc_stats[$type] = 0;
        }
        $doc_stats[$type]++;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Documents - DKU Project & Research System</title>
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

        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            transition: transform 0.3s, box-shadow 0.3s;
            border-top: 4px solid;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 15px rgba(0,0,0,0.1);
        }

        .stat-card.primary {
            border-top-color: var(--primary-blue);
        }

        .stat-card.success {
            border-top-color: #28a745;
        }

        .stat-card.info {
            border-top-color: #17a2b8;
        }

        .stat-card.warning {
            border-top-color: #ffc107;
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .stat-label {
            color: #6c757d;
            font-size: 0.9rem;
        }

        .stat-icon {
            font-size: 2.5rem;
            opacity: 0.7;
            float: right;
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

        .document-type-badge {
            font-size: 0.75rem;
            padding: 4px 8px;
        }

        .file-icon {
            width: 40px;
            height: 40px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 12px;
        }

        .file-icon.pdf { background: #ffebee; color: #f44336; }
        .file-icon.doc { background: #e3f2fd; color: #2196f3; }
        .file-icon.docx { background: #e3f2fd; color: #2196f3; }
        .file-icon.zip { background: #fff3e0; color: #ff9800; }
        .file-icon.txt { background: #f5f5f5; color: #757575; }
        .file-icon.default { background: #e8eaf6; color: var(--primary-blue); }

        .document-card {
            border: 1px solid #eaeaea;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
            transition: all 0.3s;
        }

        .document-card:hover {
            border-color: var(--primary-blue);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }

        .storage-progress {
            height: 8px;
            border-radius: 4px;
        }

        .document-actions .btn {
            padding: 4px 8px;
            margin-left: 5px;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #6c757d;
        }

        .empty-state i {
            font-size: 4rem;
            margin-bottom: 20px;
            opacity: 0.5;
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
                            <a class="nav-link" href="upload_project.php">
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
                            <a class="nav-link active" href="documents.php">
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
                            <h1 class="h3 mb-1">My Documents</h1>
                            <p class="text-muted mb-0">Manage all your project documents and files in one place</p>
                        </div>
                        <div class="col-md-4 text-end">
                            <div class="d-flex align-items-center justify-content-end">
                                <div class="me-3 text-end">
                                    <small class="text-muted">Storage Used</small>
                                    <div><strong><?php echo $total_size_mb; ?> MB</strong></div>
                                </div>
                                <div class="user-avatar">
                                    <?php echo strtoupper(substr($_SESSION['first_name'], 0, 1) . substr($_SESSION['last_name'], 0, 1)); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if ($success): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <!-- Statistics Cards -->
                <div class="row">
                    <div class="col-md-3">
                        <div class="stat-card primary">
                            <div class="stat-number"><?php echo count($documents); ?></div>
                            <div class="stat-label">Total Documents</div>
                            <div class="stat-icon">
                                <i class="fas fa-file text-primary"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card success">
                            <div class="stat-number"><?php echo count($projects); ?></div>
                            <div class="stat-label">Active Projects</div>
                            <div class="stat-icon">
                                <i class="fas fa-project-diagram text-success"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card info">
                            <div class="stat-number"><?php echo $total_size_mb; ?> MB</div>
                            <div class="stat-label">Storage Used</div>
                            <div class="stat-icon">
                                <i class="fas fa-database text-info"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card warning">
                            <div class="stat-number"><?php echo count($doc_stats); ?></div>
                            <div class="stat-label">Document Types</div>
                            <div class="stat-icon">
                                <i class="fas fa-folder text-warning"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <!-- Document List -->
                    <div class="col-lg-8">
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h5 class="card-title">
                                    <i class="fas fa-files me-2"></i>All Documents
                                </h5>
                                <a href="upload_project.php" class="btn btn-primary btn-sm">
                                    <i class="fas fa-plus me-1"></i>Upload New
                                </a>
                            </div>
                            <div class="card-body">
                                <?php if (count($documents) > 0): ?>
                                    <!-- Filter and Search -->
                                    <div class="row mb-3">
                                        <div class="col-md-6">
                                            <select class="form-control form-control-sm" id="documentFilter">
                                                <option value="">All Document Types</option>
                                                <option value="concept_note">Concept Notes</option>
                                                <option value="proposal">Project Proposals</option>
                                                <option value="progress_report">Progress Reports</option>
                                                <option value="final_project">Final Projects</option>
                                                <option value="research_paper">Research Papers</option>
                                                <option value="other">Other Documents</option>
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <input type="text" class="form-control form-control-sm" id="documentSearch" placeholder="Search documents...">
                                        </div>
                                    </div>

                                    <!-- Documents List -->
                                    <div class="documents-list">
                                        <?php foreach ($documents as $document): 
                                            $file_extension = strtolower(pathinfo($document['file_name'], PATHINFO_EXTENSION));
                                            $file_icon_class = in_array($file_extension, ['pdf', 'doc', 'docx', 'zip', 'txt']) ? $file_extension : 'default';
                                            $file_size = file_exists($document['file_path']) ? round(filesize($document['file_path']) / 1024, 1) : 0;
                                        ?>
                                        <div class="document-card" data-type="<?php echo $document['document_type']; ?>" data-name="<?php echo strtolower($document['file_name']); ?>">
                                            <div class="d-flex align-items-center">
                                                <div class="file-icon <?php echo $file_icon_class; ?>">
                                                    <i class="fas fa-file-<?php echo $file_icon_class == 'docx' ? 'word' : $file_icon_class; ?> fa-lg"></i>
                                                </div>
                                                <div class="flex-grow-1">
                                                    <div class="d-flex justify-content-between align-items-start">
                                                        <div>
                                                            <h6 class="mb-1"><?php echo htmlspecialchars($document['file_name']); ?></h6>
                                                            <p class="mb-1 small text-muted">
                                                                <strong>Project:</strong> <?php echo htmlspecialchars($document['custom_title'] ?: ($document['available_title'] ?: 'Untitled Project')); ?>
                                                            </p>
                                                            <p class="mb-0 small text-muted">
                                                                <strong>Type:</strong> 
                                                                <span class="badge document-type-badge bg-primary">
                                                                    <?php echo ucwords(str_replace('_', ' ', $document['document_type'])); ?>
                                                                </span>
                                                                • 
                                                                <strong>Size:</strong> <?php echo $file_size; ?> KB
                                                                •
                                                                <strong>Uploaded:</strong> <?php echo date('M d, Y', strtotime($document['upload_date'])); ?>
                                                            </p>
                                                            <!-- REMOVED DESCRIPTION SECTION - Column doesn't exist in database -->
                                                        </div>
                                                        <div class="document-actions">
                                                            <a href="../download_document.php?id=<?php echo $document['document_id']; ?>" 
                                                               class="btn btn-outline-primary btn-sm" title="Download">
                                                                <i class="fas fa-download"></i>
                                                            </a>
                                                            <button onclick="deleteDocument(<?php echo $document['document_id']; ?>)" 
                                                                    class="btn btn-outline-danger btn-sm" title="Delete">
                                                                <i class="fas fa-trash"></i>
                                                            </button>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="empty-state">
                                        <i class="fas fa-folder-open"></i>
                                        <h5>No Documents Found</h5>
                                        <p class="text-muted mb-4">You haven't uploaded any documents yet. Start by uploading your first document.</p>
                                        <a href="upload_project.php" class="btn btn-primary">
                                            <i class="fas fa-upload me-2"></i>Upload Your First Document
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Document Statistics and Info -->
                    <div class="col-lg-4">
                        <!-- Document Types -->
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h5 class="card-title">
                                    <i class="fas fa-chart-pie me-2"></i>Document Types
                                </h5>
                            </div>
                            <div class="card-body">
                                <?php if (count($doc_stats) > 0): ?>
                                    <?php foreach ($doc_stats as $type => $count): ?>
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="small">
                                            <i class="fas fa-file me-2 text-primary"></i>
                                            <?php echo ucwords(str_replace('_', ' ', $type)); ?>
                                        </span>
                                        <span class="badge bg-primary"><?php echo $count; ?></span>
                                    </div>
                                    <div class="progress mb-3 storage-progress">
                                        <div class="progress-bar bg-primary" 
                                             style="width: <?php echo ($count / count($documents)) * 100; ?>%">
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <p class="text-muted text-center small">No document types available</p>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Storage Usage -->
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h5 class="card-title">
                                    <i class="fas fa-hdd me-2"></i>Storage Usage
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="text-center mb-3">
                                    <h4 class="text-primary"><?php echo $total_size_mb; ?> MB</h4>
                                    <small class="text-muted">Total Storage Used</small>
                                </div>
                                <div class="progress storage-progress mb-2">
                                    <div class="progress-bar bg-success" 
                                         style="width: <?php echo min(($total_size_mb / 100) * 100, 100); ?>%"
                                         title="<?php echo $total_size_mb; ?> MB used">
                                    </div>
                                </div>
                                <small class="text-muted d-block text-center">
                                    <?php echo round(($total_size_mb / 100) * 100, 1); ?>% of 100 MB limit
                                </small>
                            </div>
                        </div>

                        <!-- Quick Actions -->
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h5 class="card-title">
                                    <i class="fas fa-bolt me-2"></i>Quick Actions
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="d-grid gap-2">
                                    <a href="upload_project.php" class="btn btn-outline-primary text-start">
                                        <i class="fas fa-upload me-2"></i> Upload New Document
                                    </a>
                                    <a href="progress_tracking.php" class="btn btn-outline-info text-start">
                                        <i class="fas fa-chart-line me-2"></i> Track Project Progress
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function deleteDocument(docId) {
            if (confirm('Are you sure you want to delete this document? This action cannot be undone.')) {
                window.location.href = 'delete_document.php?id=' + docId;
            }
        }

        // Document filtering and search functionality
        document.addEventListener('DOMContentLoaded', function() {
            const filterSelect = document.getElementById('documentFilter');
            const searchInput = document.getElementById('documentSearch');
            const documentCards = document.querySelectorAll('.document-card');

            function filterDocuments() {
                const filterValue = filterSelect.value.toLowerCase();
                const searchValue = searchInput.value.toLowerCase();

                documentCards.forEach(card => {
                    const docType = card.getAttribute('data-type');
                    const docName = card.getAttribute('data-name');
                    
                    const typeMatch = !filterValue || docType === filterValue;
                    const nameMatch = !searchValue || docName.includes(searchValue);
                    
                    if (typeMatch && nameMatch) {
                        card.style.display = 'block';
                    } else {
                        card.style.display = 'none';
                    }
                });
            }

            filterSelect.addEventListener('change', filterDocuments);
            searchInput.addEventListener('input', filterDocuments);

            // Animation for stat cards
            const statCards = document.querySelectorAll('.stat-card');
            statCards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                
                setTimeout(() => {
                    card.style.transition = 'all 0.5s ease';
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 100);
            });
        });
    </script>
</body>
</html>