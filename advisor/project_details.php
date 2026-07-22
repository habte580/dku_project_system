<?php
require_once '../config/config.php';

checkRole(['advisor']);

$user_id = $_SESSION['user_id'];
$project_id = isset($_GET['project_id']) ? intval($_GET['project_id']) : 0;

if (!$project_id) {
    header("Location: review_projects.php");
    exit();
}

// Verify the advisor is assigned to this project
$verify_query = "SELECT p.*, u.first_name, u.last_name, u.username, u.email, u.department as student_department,
                        at.title as available_title, 
                        advisor.first_name as advisor_first, advisor.last_name as advisor_last,
                        examiner.first_name as examiner_first, examiner.last_name as examiner_last
                 FROM projects p 
                 JOIN users u ON p.student_id = u.user_id 
                 LEFT JOIN available_titles at ON p.title_id = at.title_id
                 LEFT JOIN users advisor ON p.advisor_id = advisor.user_id
                 LEFT JOIN users examiner ON p.examiner_id = examiner.user_id
                 WHERE p.project_id = :project_id AND p.advisor_id = :advisor_id";
$verify_stmt = $db->prepare($verify_query);
$verify_stmt->bindParam(":project_id", $project_id);
$verify_stmt->bindParam(":advisor_id", $user_id);
$verify_stmt->execute();

if ($verify_stmt->rowCount() === 0) {
    header("Location: review_projects.php?error=access_denied");
    exit();
}

$project = $verify_stmt->fetch(PDO::FETCH_ASSOC);

// Get project documents
$documents_query = "SELECT * FROM documents WHERE project_id = :project_id ORDER BY upload_date DESC";
$documents_stmt = $db->prepare($documents_query);
$documents_stmt->bindParam(":project_id", $project_id);
$documents_stmt->execute();
$documents = $documents_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get project comments
$comments_query = "SELECT c.*, u.first_name, u.last_name, u.role 
                   FROM comments c 
                   JOIN users u ON c.user_id = u.user_id 
                   WHERE c.project_id = :project_id 
                   ORDER BY c.commented_on DESC";
$comments_stmt = $db->prepare($comments_query);
$comments_stmt->bindParam(":project_id", $project_id);
$comments_stmt->execute();
$comments = $comments_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get project progress
$progress_query = "SELECT * FROM project_progress WHERE project_id = :project_id ORDER BY updated_at DESC";
$progress_stmt = $db->prepare($progress_query);
$progress_stmt->bindParam(":project_id", $project_id);
$progress_stmt->execute();
$progress = $progress_stmt->fetchAll(PDO::FETCH_ASSOC);

$success = isset($_GET['success']) ? $_GET['success'] : '';
$error = isset($_GET['error']) ? $_GET['error'] : '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Project Details - DKU Project System</title>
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

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-blue), var(--accent-blue));
            border: none;
            border-radius: 6px;
            padding: 8px 16px;
            font-weight: 500;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(26, 35, 126, 0.3);
        }

        .btn-success {
            background: linear-gradient(135deg, #28a745, #20c997);
            border: none;
            border-radius: 6px;
            padding: 8px 16px;
            font-weight: 500;
        }

        .btn-success:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(40, 167, 69, 0.3);
        }

        .alert {
            border-radius: 10px;
            border: none;
            padding: 15px 20px;
        }

        .project-status-badge {
            font-size: 0.75rem;
            padding: 6px 12px;
            border-radius: 20px;
        }

        .document-card {
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
            transition: all 0.3s;
        }

        .document-card:hover {
            border-color: var(--primary-blue);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }

        .comment-card {
            border-left: 4px solid var(--light-blue);
            padding: 15px;
            margin-bottom: 15px;
            background: #fafafa;
            border-radius: 0 8px 8px 0;
        }

        .comment-card.advisor-comment {
            border-left-color: var(--primary-blue);
            background: #e8eaf6;
        }

        .comment-card.student-comment {
            border-left-color: #4caf50;
            background: #e8f5e8;
        }

        .progress-bar {
            border-radius: 4px;
        }

        .timeline {
            position: relative;
            padding-left: 30px;
        }

        .timeline::before {
            content: '';
            position: absolute;
            left: 15px;
            top: 0;
            bottom: 0;
            width: 2px;
            background: var(--light-blue);
        }

        .timeline-item {
            position: relative;
            margin-bottom: 20px;
        }

        .timeline-item::before {
            content: '';
            position: absolute;
            left: -23px;
            top: 5px;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: var(--primary-blue);
            border: 2px solid white;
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
                        <h4><i class="fas fa-user-tie me-2"></i>DKU Advisor</h4>
                        <hr style="border-color: rgba(255,255,255,0.2);">
                    </div>
                    
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link" href="index.php">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="review_projects.php">
                                <i class="fas fa-file-alt"></i> Review Projects
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="assign_grades.php">
                                <i class="fas fa-percentage"></i> Assign Grades
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="my_students.php">
                                <i class="fas fa-users"></i> My Students
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="feedback.php">
                                <i class="fas fa-comments"></i> Feedback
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
                            <div class="d-flex align-items-center">
                                <a href="review_projects.php" class="btn btn-outline-secondary me-3">
                                    <i class="fas fa-arrow-left"></i>
                                </a>
                                <div>
                                    <h1 class="h3 mb-1">Project Details</h1>
                                    <p class="text-muted mb-0">View complete project information and student submissions</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 text-end">
                            <div class="d-flex align-items-center justify-content-end">
                                <div class="me-3 text-end">
                                    <small class="text-muted">Advisor:</small>
                                    <div class="fw-bold"><?php echo $_SESSION['first_name'] . ' ' . $_SESSION['last_name']; ?></div>
                                </div>
                                <div class="user-avatar">
                                    <?php echo strtoupper(substr($_SESSION['first_name'], 0, 1) . substr($_SESSION['last_name'], 0, 1)); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if ($success): ?>
                    <div class="alert alert-success d-flex align-items-center">
                        <i class="fas fa-check-circle me-3 fs-5"></i>
                        <div class="fw-medium"><?php echo htmlspecialchars($success); ?></div>
                    </div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger d-flex align-items-center">
                        <i class="fas fa-exclamation-triangle me-3 fs-5"></i>
                        <div class="fw-medium"><?php echo htmlspecialchars($error); ?></div>
                    </div>
                <?php endif; ?>

                <!-- Project Overview -->
                <div class="dashboard-card">
                    <div class="card-header">
                        <h5 class="card-title"><i class="fas fa-info-circle me-2 text-primary"></i>Project Overview</h5>
                        <?php
                        $status_class = '';
                        switch($project['status']) {
                            case 'completed': $status_class = 'bg-success'; break;
                            case 'under_review': $status_class = 'bg-warning'; break;
                            case 'in_progress': $status_class = 'bg-info'; break;
                            case 'concept_submitted': $status_class = 'bg-primary'; break;
                            case 'title_approved': $status_class = 'bg-secondary'; break;
                            case 'title_submitted': $status_class = 'bg-secondary'; break;
                            default: $status_class = 'bg-secondary';
                        }
                        ?>
                        <span class="project-status-badge <?php echo $status_class; ?>">
                            <i class="fas fa-circle me-1" style="font-size: 0.5rem;"></i>
                            <?php echo ucfirst(str_replace('_', ' ', $project['status'])); ?>
                        </span>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-8">
                                <h4 class="text-primary mb-3"><?php echo htmlspecialchars($project['custom_title'] ?: $project['available_title']); ?></h4>
                                
                                <?php if ($project['description']): ?>
                                    <div class="mb-4">
                                        <h6 class="fw-bold">Project Description</h6>
                                        <p class="text-muted"><?php echo nl2br(htmlspecialchars($project['description'])); ?></p>
                                    </div>
                                <?php endif; ?>

                                <?php if ($project['concept_note']): ?>
                                    <div class="mb-4">
                                        <h6 class="fw-bold">Concept Note</h6>
                                        <div class="bg-light p-3 rounded">
                                            <p class="mb-0"><?php echo nl2br(htmlspecialchars($project['concept_note'])); ?></p>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="col-md-4">
                                <div class="bg-light p-3 rounded">
                                    <h6 class="fw-bold border-bottom pb-2">Project Information</h6>
                                    
                                    <div class="mb-3">
                                        <small class="text-muted d-block">Project Type</small>
                                        <span class="fw-medium"><?php echo ucfirst($project['project_type']); ?></span>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <small class="text-muted d-block">Created Date</small>
                                        <span class="fw-medium"><?php echo date('M d, Y', strtotime($project['created_at'])); ?></span>
                                    </div>
                                    
                                    <?php if ($project['submission_date']): ?>
                                    <div class="mb-3">
                                        <small class="text-muted d-block">Submission Date</small>
                                        <span class="fw-medium"><?php echo date('M d, Y', strtotime($project['submission_date'])); ?></span>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <div class="mb-3">
                                        <small class="text-muted d-block">Grades</small>
                                        <div class="d-flex justify-content-between">
                                            <span>Advisor:</span>
                                            <span class="fw-medium <?php echo $project['advisor_grade'] > 0 ? 'text-success' : 'text-warning'; ?>">
                                                <?php echo $project['advisor_grade'] > 0 ? $project['advisor_grade'] . '%' : 'Pending'; ?>
                                            </span>
                                        </div>
                                        <div class="d-flex justify-content-between">
                                            <span>Examiner:</span>
                                            <span class="fw-medium <?php echo $project['examiner_grade'] > 0 ? 'text-success' : 'text-warning'; ?>">
                                                <?php echo $project['examiner_grade'] > 0 ? $project['examiner_grade'] . '%' : 'Pending'; ?>
                                            </span>
                                        </div>
                                        <div class="d-flex justify-content-between border-top pt-1">
                                            <span>Final:</span>
                                            <span class="fw-medium <?php echo $project['final_grade'] > 0 ? 'text-success' : 'text-warning'; ?>">
                                                <?php echo $project['final_grade'] > 0 ? $project['final_grade'] . '%' : 'Pending'; ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Team Information -->
                <div class="row">
                    <div class="col-md-4">
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h5 class="card-title"><i class="fas fa-user-graduate me-2 text-success"></i>Student Information</h5>
                            </div>
                            <div class="card-body">
                                <div class="d-flex align-items-center mb-3">
                                    <div class="user-avatar me-3">
                                        <?php echo strtoupper(substr($project['first_name'], 0, 1) . substr($project['last_name'], 0, 1)); ?>
                                    </div>
                                    <div>
                                        <h6 class="mb-0"><?php echo htmlspecialchars($project['first_name'] . ' ' . $project['last_name']); ?></h6>
                                        <small class="text-muted">@<?php echo htmlspecialchars($project['username']); ?></small>
                                    </div>
                                </div>
                                
                                <div class="mb-2">
                                    <small class="text-muted d-block">Email</small>
                                    <span class="fw-medium"><?php echo htmlspecialchars($project['email']); ?></span>
                                </div>
                                
                                <div class="mb-2">
                                    <small class="text-muted d-block">Department</small>
                                    <span class="fw-medium"><?php echo htmlspecialchars($project['student_department']); ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h5 class="card-title"><i class="fas fa-user-tie me-2 text-primary"></i>Advisor Information</h5>
                            </div>
                            <div class="card-body">
                                <div class="d-flex align-items-center mb-3">
                                    <div class="user-avatar me-3 bg-primary text-white">
                                        <?php echo strtoupper(substr($project['advisor_first'], 0, 1) . substr($project['advisor_last'], 0, 1)); ?>
                                    </div>
                                    <div>
                                        <h6 class="mb-0"><?php echo htmlspecialchars($project['advisor_first'] . ' ' . $project['advisor_last']); ?></h6>
                                        <small class="text-muted">Advisor</small>
                                    </div>
                                </div>
                                
                                <div class="alert alert-info">
                                    <small>
                                        <i class="fas fa-info-circle me-1"></i>
                                        You are assigned as the advisor for this project with 30% grading weight.
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h5 class="card-title"><i class="fas fa-user-check me-2 text-warning"></i>Examiner Information</h5>
                            </div>
                            <div class="card-body">
                                <?php if ($project['examiner_first']): ?>
                                    <div class="d-flex align-items-center mb-3">
                                        <div class="user-avatar me-3 bg-warning text-white">
                                            <?php echo strtoupper(substr($project['examiner_first'], 0, 1) . substr($project['examiner_last'], 0, 1)); ?>
                                        </div>
                                        <div>
                                            <h6 class="mb-0"><?php echo htmlspecialchars($project['examiner_first'] . ' ' . $project['examiner_last']); ?></h6>
                                            <small class="text-muted">Examiner</small>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center text-muted py-3">
                                        <i class="fas fa-user-times fa-2x mb-2"></i>
                                        <p class="mb-0">No examiner assigned yet</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Project Documents -->
                <div class="dashboard-card">
                    <div class="card-header">
                        <h5 class="card-title"><i class="fas fa-file-alt me-2 text-info"></i>Project Documents</h5>
                        <span class="badge bg-primary"><?php echo count($documents); ?> Files</span>
                    </div>
                    <div class="card-body">
                        <?php if (count($documents) > 0): ?>
                            <div class="row">
                                <?php foreach ($documents as $document): ?>
                                <div class="col-md-6 col-lg-4 mb-3">
                                    <div class="document-card">
                                        <div class="d-flex align-items-start">
                                            <div class="me-3">
                                                <?php
                                                $file_icon = 'fa-file';
                                                $file_ext = strtolower(pathinfo($document['file_name'], PATHINFO_EXTENSION));
                                                
                                                if (in_array($file_ext, ['pdf'])) {
                                                    $file_icon = 'fa-file-pdf text-danger';
                                                } elseif (in_array($file_ext, ['doc', 'docx'])) {
                                                    $file_icon = 'fa-file-word text-primary';
                                                } elseif (in_array($file_ext, ['xls', 'xlsx'])) {
                                                    $file_icon = 'fa-file-excel text-success';
                                                } elseif (in_array($file_ext, ['ppt', 'pptx'])) {
                                                    $file_icon = 'fa-file-powerpoint text-warning';
                                                } elseif (in_array($file_ext, ['zip', 'rar'])) {
                                                    $file_icon = 'fa-file-archive text-secondary';
                                                }
                                                ?>
                                                <i class="fas <?php echo $file_icon; ?> fa-2x"></i>
                                            </div>
                                            <div class="flex-grow-1">
                                                <h6 class="mb-1"><?php echo htmlspecialchars($document['file_name']); ?></h6>
                                                <small class="text-muted d-block">
                                                    <span class="badge bg-light text-dark"><?php echo ucfirst(str_replace('_', ' ', $document['document_type'])); ?></span>
                                                </small>
                                                <small class="text-muted">
                                                    Uploaded: <?php echo date('M d, Y g:i A', strtotime($document['upload_date'])); ?>
                                                </small>
                                            </div>
                                        </div>
                                        <div class="mt-3">
                                            <?php if ($document['file_path']): ?>
                                                <a href="<?php echo htmlspecialchars($document['file_path']); ?>" 
                                                   class="btn btn-sm btn-outline-primary" target="_blank">
                                                    <i class="fas fa-download me-1"></i> Download
                                                </a>
                                                <a href="<?php echo htmlspecialchars($document['file_path']); ?>" 
                                                   class="btn btn-sm btn-outline-info" target="_blank">
                                                    <i class="fas fa-eye me-1"></i> View
                                                </a>
                                            <?php else: ?>
                                                <span class="text-warning">
                                                    <i class="fas fa-exclamation-triangle me-1"></i> File path not available
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-5 text-muted">
                                <i class="fas fa-file-export fa-4x text-muted mb-3"></i>
                                <h5>No Documents Uploaded</h5>
                                <p class="mb-0">The student hasn't uploaded any project documents yet.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Project Progress -->
                <div class="dashboard-card">
                    <div class="card-header">
                        <h5 class="card-title"><i class="fas fa-tasks me-2 text-success"></i>Project Progress</h5>
                    </div>
                    <div class="card-body">
                        <?php if (count($progress) > 0): ?>
                            <div class="timeline">
                                <?php foreach ($progress as $prog): ?>
                                <div class="timeline-item">
                                    <h6 class="fw-bold"><?php echo htmlspecialchars($prog['milestone']); ?></h6>
                                    <div class="d-flex justify-content-between mb-2">
                                        <span class="text-muted">
                                            <?php echo date('M d, Y g:i A', strtotime($prog['updated_at'])); ?>
                                        </span>
                                        <span class="fw-medium text-primary">
                                            <?php echo $prog['completion_percentage']; ?>% Complete
                                        </span>
                                    </div>
                                    <div class="progress mb-2">
                                        <div class="progress-bar bg-success" 
                                             style="width: <?php echo $prog['completion_percentage']; ?>%">
                                        </div>
                                    </div>
                                    <?php if ($prog['notes']): ?>
                                        <p class="mb-0"><?php echo nl2br(htmlspecialchars($prog['notes'])); ?></p>
                                    <?php endif; ?>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-4 text-muted">
                                <i class="fas fa-chart-line fa-3x text-muted mb-2"></i>
                                <p class="mb-0">No progress updates recorded yet.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Comments & Feedback -->
                <div class="dashboard-card">
                    <div class="card-header">
                        <h5 class="card-title"><i class="fas fa-comments me-2 text-warning"></i>Comments & Feedback</h5>
                        <span class="badge bg-primary"><?php echo count($comments); ?> Comments</span>
                    </div>
                    <div class="card-body">
                        <?php if (count($comments) > 0): ?>
                            <?php foreach ($comments as $comment): ?>
                            <div class="comment-card <?php echo $comment['role'] == 'advisor' ? 'advisor-comment' : ($comment['role'] == 'student' ? 'student-comment' : ''); ?>">
                                <div class="d-flex justify-content-between mb-2">
                                    <div class="fw-bold">
                                        <?php echo htmlspecialchars($comment['first_name'] . ' ' . $comment['last_name']); ?>
                                        <span class="badge bg-light text-dark ms-2"><?php echo ucfirst($comment['role']); ?></span>
                                    </div>
                                    <small class="text-muted">
                                        <?php echo date('M d, Y g:i A', strtotime($comment['commented_on'])); ?>
                                    </small>
                                </div>
                                <p class="mb-0"><?php echo nl2br(htmlspecialchars($comment['comment_text'])); ?></p>
                                <?php if ($comment['comment_type']): ?>
                                    <small class="text-muted mt-1 d-block">
                                        Type: <?php echo ucfirst(str_replace('_', ' ', $comment['comment_type'])); ?>
                                    </small>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="text-center py-4 text-muted">
                                <i class="fas fa-comment-slash fa-3x text-muted mb-2"></i>
                                <p class="mb-0">No comments or feedback yet.</p>
                            </div>
                        <?php endif; ?>
                        
                        <div class="mt-4">
                            <a href="review_projects.php" class="btn btn-primary">
                                <i class="fas fa-comment me-1"></i> Add Feedback
                            </a>
                            <a href="assign_grades.php?project_id=<?php echo $project_id; ?>" class="btn btn-success">
                                <i class="fas fa-percentage me-1"></i> Assign Grade
                            </a>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>