<?php
require_once '../config/config.php';
checkRole(['examiner']);

// Ensure session is started and variables are set
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

$user_id = $_SESSION['user_id'] ?? 0;
$first_name = $_SESSION['first_name'] ?? 'User';
$last_name = $_SESSION['last_name'] ?? '';
$department = $_SESSION['department'] ?? 'Unknown Department';
$success = '';
$error = '';

// Handle project evaluation and comments
if ($_POST) {
    if (isset($_POST['add_comment'])) {
        $project_id = $_POST['project_id'] ?? 0;
        $comment_text = $_POST['comment_text'] ?? '';
        
        try {
            $query = "INSERT INTO comments (project_id, user_id, comment_type, comment_text, is_public) 
                      VALUES (:project_id, :user_id, 'examiner_feedback', :comment_text, 1)";
            $stmt = $db->prepare($query);
            $stmt->bindParam(":project_id", $project_id);
            $stmt->bindParam(":user_id", $user_id);
            $stmt->bindParam(":comment_text", $comment_text);
            
            if ($stmt->execute()) {
                $success = "Comment added successfully!";
                if (function_exists('logActivity')) {
                    logActivity('add_examiner_comment', "Added comment to project $project_id");
                }
            }
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}

// Get project details if project_id is provided
$project = null;
$project_documents = [];
$project_comments = [];

if (isset($_GET['project_id'])) {
    $project_id = $_GET['project_id'];
    
    try {
        // Get project details
        $query = "SELECT p.*, u.first_name, u.last_name, u.username, u.email,
                         ua.first_name as advisor_first, ua.last_name as advisor_last,
                         at.title as available_title
                  FROM projects p 
                  JOIN users u ON p.student_id = u.user_id 
                  LEFT JOIN users ua ON p.advisor_id = ua.user_id
                  LEFT JOIN available_titles at ON p.title_id = at.title_id
                  WHERE p.project_id = :project_id AND p.examiner_id = :user_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(":project_id", $project_id);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->execute();
        $project = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($project) {
            // Get project documents
            $doc_query = "SELECT * FROM documents WHERE project_id = :project_id ORDER BY upload_date DESC";
            $doc_stmt = $db->prepare($doc_query);
            $doc_stmt->bindParam(":project_id", $project_id);
            $doc_stmt->execute();
            $project_documents = $doc_stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Get project comments
            $comment_query = "SELECT c.*, u.first_name, u.last_name, u.role 
                             FROM comments c 
                             JOIN users u ON c.user_id = u.user_id 
                             WHERE c.project_id = :project_id 
                             ORDER BY c.commented_on DESC";
            $comment_stmt = $db->prepare($comment_query);
            $comment_stmt->bindParam(":project_id", $project_id);
            $comment_stmt->execute();
            $project_comments = $comment_stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    } catch (PDOException $e) {
        error_log("Error fetching project details: " . $e->getMessage());
    }
}

// Get all assigned projects for the dropdown
$assigned_projects = [];
try {
    $query = "SELECT p.project_id, p.custom_title, at.title as available_title, u.first_name, u.last_name
              FROM projects p 
              JOIN users u ON p.student_id = u.user_id 
              LEFT JOIN available_titles at ON p.title_id = at.title_id
              WHERE p.examiner_id = :user_id 
              ORDER BY p.created_at DESC";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":user_id", $user_id);
    $stmt->execute();
    $assigned_projects = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching assigned projects: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Evaluate Projects - DKU Project System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700;800;900&family=Playfair+Display:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* Include the same CSS as dashboard */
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
            font-family: 'Montserrat', sans-serif;
            background: linear-gradient(135deg, #f5f7fb 0%, #e8eaf6 100%);
            color: #333;
            overflow-x: hidden;
            min-height: 100vh;
        }

        .back-home {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1000;
            background: linear-gradient(135deg, var(--primary-blue), var(--accent-blue));
            color: white;
            text-decoration: none;
            padding: 12px 24px;
            border-radius: 50px;
            font-weight: 600;
            font-size: 0.9rem;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
            border: 2px solid rgba(255, 255, 255, 0.3);
        }

        .back-home:hover {
            transform: translateY(-3px);
            background: linear-gradient(135deg, var(--accent-blue), var(--primary-blue));
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.3);
            color: var(--gold);
        }

        .sidebar {
            background: linear-gradient(180deg, var(--primary-blue) 0%, var(--accent-blue) 100%);
            color: white;
            height: 100vh;
            position: fixed;
            padding-top: 30px;
            box-shadow: 4px 0 20px rgba(0,0,0,0.15);
            border-right: 3px solid var(--gold);
            overflow-y: auto;
        }

        .sidebar .nav-link {
            color: rgba(255,255,255,0.85);
            padding: 15px 20px;
            margin: 8px 15px;
            border-radius: 12px;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
            font-weight: 500;
            border: 1px solid transparent;
        }

        .sidebar .nav-link:hover {
            background: rgba(255,255,255,0.15);
            color: white;
            transform: translateX(8px);
            border-color: rgba(255,255,255,0.2);
        }

        .sidebar .nav-link.active {
            background: linear-gradient(135deg, var(--gold), var(--dark-gold));
            color: var(--primary-blue);
            font-weight: 700;
            transform: translateX(8px);
            box-shadow: 0 4px 15px rgba(255, 215, 0, 0.3);
        }

        .sidebar .nav-link i {
            width: 25px;
            text-align: center;
            margin-right: 12px;
            font-size: 1.1rem;
        }

        .main-content {
            margin-left: 280px;
            padding: 30px;
            transition: all 0.3s ease;
        }

        .dashboard-header {
            background: linear-gradient(135deg, rgba(255,255,255,0.95) 0%, rgba(255,255,255,0.98) 100%);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            border-left: 5px solid var(--gold);
            position: relative;
            overflow: hidden;
        }

        .dashboard-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary-blue), var(--gold), var(--accent-blue));
        }

        .dashboard-card {
            background: linear-gradient(135deg, #ffffff 0%, #f8f9ff 100%);
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            position: relative;
            overflow: hidden;
            border: 1px solid rgba(255,255,255,0.8);
        }

        .dashboard-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary-blue), var(--gold));
        }

        .dashboard-card .card-header {
            background: transparent;
            border-bottom: 2px solid #f0f0f0;
            padding: 20px 0;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .dashboard-card .card-title {
            font-weight: 800;
            color: var(--primary-blue);
            margin: 0;
            font-family: 'Playfair Display', serif;
            font-size: 1.4rem;
        }

        .user-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-blue), var(--accent-blue));
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            color: white;
            box-shadow: 0 6px 15px rgba(0,0,0,0.2);
            font-size: 1.2rem;
            border: 3px solid white;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-blue), var(--accent-blue));
            border: none;
            border-radius: 10px;
            padding: 12px 24px;
            font-weight: 600;
            transition: all 0.3s ease;
            font-size: 0.95rem;
            box-shadow: 0 4px 15px rgba(26, 35, 126, 0.2);
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(26, 35, 126, 0.3);
            background: linear-gradient(135deg, var(--accent-blue), var(--primary-blue));
        }

        .department-badge {
            background: linear-gradient(135deg, var(--primary-blue), var(--accent-blue));
            color: white;
            padding: 8px 16px;
            border-radius: 25px;
            font-size: 0.85rem;
            font-weight: 700;
            box-shadow: 0 4px 12px rgba(26, 35, 126, 0.3);
            border: 2px solid rgba(255,255,255,0.3);
        }

        .project-item {
            padding: 18px 0;
            border-bottom: 1px solid #f0f0f0;
            transition: all 0.3s ease;
        }

        .project-item:hover {
            background: linear-gradient(90deg, rgba(232, 234, 246, 0.4) 0%, transparent 100%);
            border-radius: 12px;
            padding-left: 15px;
            padding-right: 15px;
            transform: translateX(5px);
        }

        .project-item:last-child {
            border-bottom: none;
        }

        .project-title {
            font-weight: 700;
            margin-bottom: 8px;
            color: var(--primary-blue);
            font-size: 1.1rem;
            line-height: 1.4;
        }

        .project-meta {
            font-size: 0.9rem;
            color: #6c757d;
            font-weight: 500;
        }

        .status-badge {
            padding: 6px 12px;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .comment-item {
            padding: 18px 0;
            border-bottom: 1px solid #f0f0f0;
            transition: all 0.3s ease;
        }

        .comment-item:hover {
            background: linear-gradient(90deg, rgba(232, 234, 246, 0.4) 0%, transparent 100%);
            border-radius: 12px;
            padding-left: 15px;
            padding-right: 15px;
            transform: translateX(5px);
        }

        .comment-item:last-child {
            border-bottom: none;
        }

        .comment-text {
            font-size: 0.9rem;
            margin-bottom: 8px;
            line-height: 1.5;
        }

        .comment-meta {
            font-size: 0.8rem;
            color: #6c757d;
            font-weight: 500;
        }

        /* Responsive Design */
        @media (max-width: 1200px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }
            .main-content {
                margin-left: 0;
            }
            .back-home {
                position: relative;
                top: auto;
                right: auto;
                margin-bottom: 20px;
                display: inline-block;
            }
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 10px;
        }

        ::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 10px;
        }

        ::-webkit-scrollbar-thumb {
            background: linear-gradient(135deg, var(--primary-blue), var(--accent-blue));
            border-radius: 10px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: linear-gradient(135deg, var(--accent-blue), var(--primary-blue));
        }

        /* Animation Classes */
        .fade-in {
            animation: fadeIn 0.8s ease-in-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body>
    <a href="../index.php" class="back-home">
        <i class="fas fa-home me-2"></i>Back to Home
    </a>

    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 d-md-block sidebar collapse">
                <div class="position-sticky pt-3">
                    <div class="text-center mb-5">
                        <div class="user-avatar mx-auto mb-3">
                            <?php echo strtoupper(substr($first_name, 0, 1) . substr($last_name, 0, 1)); ?>
                        </div>
                        <h5 class="mb-1"><?php echo htmlspecialchars($first_name . ' ' . $last_name); ?></h5>
                        <p class="text-light mb-0">Project Examiner</p>
                        <span class="badge bg-warning mt-2"><?php echo htmlspecialchars($department); ?></span>
                        <hr style="border-color: rgba(255,255,255,0.3);">
                    </div>
                    
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link" href="index.php">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="evaluate_projects.php">
                                <i class="fas fa-search"></i> Evaluate Projects
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="assign_grades.php">
                                <i class="fas fa-percentage"></i> Assign Grades (70%)
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="submit_results.php">
                                <i class="fas fa-paper-plane"></i> Submit Results
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="project_comments.php">
                                <i class="fas fa-comments"></i> Project Comments
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="evaluation_reports.php">
                                <i class="fas fa-chart-bar"></i> Evaluation Reports
                            </a>
                        </li>
                        <li class="nav-item mt-3">
                            <a class="nav-link" href="profile.php">
                                <i class="fas fa-user-circle"></i> My Profile
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="change_password.php">
                                <i class="fas fa-key"></i> Change Password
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
                <div class="dashboard-header fade-in">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h1 class="h2 mb-2">Evaluate Projects & Research</h1>
                            <p class="text-muted mb-0">Review and provide feedback on assigned student projects</p>
                            <div class="mt-3">
                                <span class="department-badge">
                                    <i class="fas fa-building me-2"></i><?php echo htmlspecialchars($department); ?> Department
                                </span>
                                <span class="badge bg-info text-dark ms-2">
                                    <i class="fas fa-search me-1"></i>Evaluation Mode
                                </span>
                            </div>
                        </div>
                        <div class="col-md-4 text-end">
                            <div class="d-flex align-items-center justify-content-end">
                                <div class="me-3 text-end">
                                    <small class="text-muted">Welcome back,</small>
                                    <div class="fw-bold"><?php echo htmlspecialchars($first_name . ' ' . $last_name); ?></div>
                                    <small class="text-muted">Project Examiner</small>
                                </div>
                                <div class="user-avatar">
                                    <?php echo strtoupper(substr($first_name, 0, 1) . substr($last_name, 0, 1)); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if ($success): ?>
                    <div class="alert alert-success d-flex align-items-center fade-in">
                        <i class="fas fa-check-circle me-3 fs-5"></i>
                        <div class="fw-medium"><?php echo htmlspecialchars($success); ?></div>
                    </div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger d-flex align-items-center fade-in">
                        <i class="fas fa-exclamation-triangle me-3 fs-5"></i>
                        <div class="fw-medium"><?php echo htmlspecialchars($error); ?></div>
                    </div>
                <?php endif; ?>

                <!-- Project Selection -->
                <div class="dashboard-card fade-in">
                    <div class="card-header">
                        <h5 class="card-title">
                            <i class="fas fa-list me-2 text-primary"></i>Select Project to Evaluate
                        </h5>
                        <span class="badge bg-primary"><?php echo count($assigned_projects); ?> Projects</span>
                    </div>
                    <div class="card-body">
                        <form method="GET" class="row g-3">
                            <div class="col-md-8">
                                <select name="project_id" class="form-control form-select" onchange="this.form.submit()">
                                    <option value="">Choose a project to evaluate...</option>
                                    <?php foreach ($assigned_projects as $proj): ?>
                                        <option value="<?php echo $proj['project_id']; ?>" 
                                                <?php echo (isset($_GET['project_id']) && $_GET['project_id'] == $proj['project_id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($proj['custom_title'] ?: ($proj['available_title'] ?? 'No Title')); ?> 
                                            - <?php echo htmlspecialchars($proj['first_name'] . ' ' . $proj['last_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <button type="submit" class="btn btn-primary w-100 py-2">
                                    <i class="fas fa-search me-2"></i> Load Project
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <?php if ($project): ?>
                <!-- Project Details -->
                <div class="dashboard-card fade-in">
                    <div class="card-header">
                        <h5 class="card-title">
                            <i class="fas fa-info-circle me-2 text-info"></i>Project Details
                        </h5>
                        <span class="badge bg-<?php echo $project['project_type'] == 'project' ? 'primary' : 'info'; ?>">
                            <?php echo ucfirst($project['project_type']); ?>
                        </span>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <h6 class="text-primary mb-3">Student Information</h6>
                                <div class="project-meta mb-2">
                                    <i class="fas fa-user me-2 text-primary"></i>
                                    <strong>Name:</strong> <?php echo htmlspecialchars($project['first_name'] . ' ' . $project['last_name']); ?>
                                </div>
                                <div class="project-meta mb-2">
                                    <i class="fas fa-envelope me-2 text-primary"></i>
                                    <strong>Email:</strong> <?php echo htmlspecialchars($project['email']); ?>
                                </div>
                                
                                <h6 class="text-primary mt-4 mb-3">Project Information</h6>
                                <div class="project-meta mb-2">
                                    <i class="fas fa-heading me-2 text-primary"></i>
                                    <strong>Title:</strong> <?php echo htmlspecialchars($project['custom_title'] ?: ($project['available_title'] ?? 'No Title')); ?>
                                </div>
                                <div class="project-meta mb-2">
                                    <i class="fas fa-tag me-2 text-primary"></i>
                                    <strong>Status:</strong> 
                                    <span class="status-badge bg-<?php 
                                        $status_class = [
                                            'draft' => 'secondary',
                                            'title_submitted' => 'warning',
                                            'title_approved' => 'info',
                                            'concept_submitted' => 'primary',
                                            'in_progress' => 'primary',
                                            'under_review' => 'warning',
                                            'completed' => 'success',
                                            'archived' => 'secondary'
                                        ][$project['status'] ?? 'draft'] ?? 'secondary';
                                        echo $status_class;
                                    ?>">
                                        <?php echo ucfirst(str_replace('_', ' ', $project['status'])); ?>
                                    </span>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <h6 class="text-primary mb-3">Evaluation Information</h6>
                                <div class="project-meta mb-2">
                                    <i class="fas fa-user-tie me-2 text-primary"></i>
                                    <strong>Advisor:</strong> 
                                    <?php if ($project['advisor_first']): ?>
                                        <?php echo htmlspecialchars($project['advisor_first'] . ' ' . $project['advisor_last']); ?>
                                    <?php else: ?>
                                        <span class="text-muted">Not assigned</span>
                                    <?php endif; ?>
                                </div>
                                <div class="project-meta mb-2">
                                    <i class="fas fa-percentage me-2 text-primary"></i>
                                    <strong>Advisor Grade:</strong> 
                                    <?php if ($project['advisor_grade'] > 0): ?>
                                        <span class="badge bg-success p-2"><?php echo $project['advisor_grade']; ?>%</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary p-2">Pending</span>
                                    <?php endif; ?>
                                </div>
                                <div class="project-meta mb-2">
                                    <i class="fas fa-percentage me-2 text-primary"></i>
                                    <strong>Your Grade:</strong> 
                                    <?php if ($project['examiner_grade'] > 0): ?>
                                        <span class="badge bg-info p-2"><?php echo $project['examiner_grade']; ?>%</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning p-2">Not graded</span>
                                    <?php endif; ?>
                                </div>
                                <div class="project-meta mb-2">
                                    <i class="fas fa-star me-2 text-primary"></i>
                                    <strong>Final Grade:</strong> 
                                    <?php if ($project['final_grade'] > 0): ?>
                                        <strong class="text-primary"><?php echo $project['final_grade']; ?>%</strong>
                                    <?php else: ?>
                                        <span class="text-muted">Pending</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <?php if (!empty($project['description'])): ?>
                            <div class="mt-4">
                                <h6 class="text-primary mb-3">Project Description</h6>
                                <div class="p-3 bg-light rounded">
                                    <p class="mb-0"><?php echo nl2br(htmlspecialchars($project['description'])); ?></p>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($project['concept_note'])): ?>
                            <div class="mt-4">
                                <h6 class="text-primary mb-3">Concept Note</h6>
                                <div class="p-3 bg-light rounded">
                                    <p class="mb-0"><?php echo nl2br(htmlspecialchars($project['concept_note'])); ?></p>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Project Documents -->
                <div class="dashboard-card fade-in">
                    <div class="card-header">
                        <h5 class="card-title">
                            <i class="fas fa-file-alt me-2 text-warning"></i>Project Documents
                        </h5>
                        <span class="badge bg-warning"><?php echo count($project_documents); ?> Files</span>
                    </div>
                    <div class="card-body">
                        <?php if (count($project_documents) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Document Type</th>
                                            <th>File Name</th>
                                            <th>Upload Date</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($project_documents as $doc): ?>
                                        <tr>
                                            <td>
                                                <span class="badge bg-primary p-2">
                                                    <?php echo ucwords(str_replace('_', ' ', $doc['document_type'])); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <i class="fas fa-file me-2 text-primary"></i>
                                                <?php echo htmlspecialchars($doc['file_name']); ?>
                                            </td>
                                            <td><?php echo date('M d, Y H:i', strtotime($doc['upload_date'])); ?></td>
                                            <td>
                                                <a href="<?php echo htmlspecialchars($doc['file_path']); ?>" 
                                                   class="btn btn-primary btn-sm" target="_blank">
                                                    <i class="fas fa-download me-1"></i> Download
                                                </a>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-4 text-muted">
                                <i class="fas fa-folder-open fa-3x mb-3"></i>
                                <h5>No Documents Available</h5>
                                <p>No documents uploaded for this project.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Add Comment -->
                <div class="dashboard-card fade-in">
                    <div class="card-header">
                        <h5 class="card-title">
                            <i class="fas fa-comment me-2 text-success"></i>Add Evaluation Feedback
                        </h5>
                        <span class="badge bg-success">New Feedback</span>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="project_id" value="<?php echo $project['project_id']; ?>">
                            <div class="mb-3">
                                <label class="form-label fw-bold">Evaluation Feedback</label>
                                <textarea class="form-control" name="comment_text" rows="4" 
                                          placeholder="Provide detailed feedback about the project, including strengths, areas for improvement, and specific recommendations..."></textarea>
                                <div class="form-text">Your feedback will be visible to the student and advisor.</div>
                            </div>
                            <div class="d-flex gap-2">
                                <button type="submit" name="add_comment" class="btn btn-success">
                                    <i class="fas fa-comment me-2"></i> Add Feedback
                                </button>
                                <a href="assign_grades.php?project_id=<?php echo $project['project_id']; ?>" 
                                   class="btn btn-primary">
                                    <i class="fas fa-percentage me-2"></i> Assign Grade (70%)
                                </a>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Existing Comments -->
                <div class="dashboard-card fade-in">
                    <div class="card-header">
                        <h5 class="card-title">
                            <i class="fas fa-comments me-2 text-secondary"></i>Previous Feedback
                        </h5>
                        <span class="badge bg-secondary"><?php echo count($project_comments); ?> Comments</span>
                    </div>
                    <div class="card-body">
                        <?php if (count($project_comments) > 0): ?>
                            <?php foreach ($project_comments as $comment): ?>
                            <div class="comment-item">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <div>
                                        <strong class="d-flex align-items-center">
                                            <?php echo htmlspecialchars($comment['first_name'] . ' ' . $comment['last_name']); ?>
                                            <span class="badge bg-<?php echo $comment['role'] == 'examiner' ? 'info' : 'primary'; ?> ms-2">
                                                <?php echo ucfirst($comment['role']); ?>
                                            </span>
                                        </strong>
                                    </div>
                                    <small class="text-muted">
                                        <?php echo date('M d, Y H:i', strtotime($comment['commented_on'])); ?>
                                    </small>
                                </div>
                                <p class="comment-text"><?php echo htmlspecialchars($comment['comment_text']); ?></p>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="text-center py-4 text-muted">
                                <i class="fas fa-comments fa-3x mb-3"></i>
                                <h5>No Feedback Yet</h5>
                                <p>No feedback comments have been added to this project.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Add interactive effects
        document.addEventListener('DOMContentLoaded', function() {
            // Add hover effects to table rows
            const tableRows = document.querySelectorAll('tbody tr');
            tableRows.forEach(row => {
                row.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateX(5px)';
                    this.style.transition = 'all 0.3s ease';
                });
                row.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateX(0)';
                });
            });

            // Add focus effect to textarea
            const textarea = document.querySelector('textarea[name="comment_text"]');
            if (textarea) {
                textarea.addEventListener('focus', function() {
                    this.style.borderColor = '#1a237e';
                    this.style.boxShadow = '0 0 0 0.2rem rgba(26, 35, 126, 0.25)';
                });
                textarea.addEventListener('blur', function() {
                    this.style.borderColor = '';
                    this.style.boxShadow = '';
                });
            }
        });
    </script>
</body>
</html>