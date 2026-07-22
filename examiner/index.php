<?php
require_once '../config/config.php';
checkRole(['examiner']);

// Ensure session is started and variables are set
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Initialize variables with default values
$user_id = $_SESSION['user_id'] ?? 0;
$department = $_SESSION['department'] ?? 'Unknown Department';
$first_name = $_SESSION['first_name'] ?? 'User';
$last_name = $_SESSION['last_name'] ?? '';

// Initialize stats array with default values
$stats = [
    'assigned_projects' => 0,
    'pending_evaluations' => 0,
    'graded_projects' => 0,
    'completed_evaluations' => 0,
    'awaiting_feedback' => 0,
    'total_comments' => 0
];

// Get examiner statistics
try {
    $queries = [
        'assigned_projects' => "SELECT COUNT(*) as count FROM projects WHERE examiner_id = :user_id",
        'pending_evaluations' => "SELECT COUNT(*) as count FROM projects WHERE examiner_id = :user_id AND status = 'under_review' AND examiner_grade = 0",
        'graded_projects' => "SELECT COUNT(*) as count FROM projects WHERE examiner_id = :user_id AND examiner_grade > 0",
        'completed_evaluations' => "SELECT COUNT(*) as count FROM projects WHERE examiner_id = :user_id AND status = 'completed'",
        'awaiting_feedback' => "SELECT COUNT(*) as count FROM projects WHERE examiner_id = :user_id AND status = 'under_review' AND examiner_grade > 0",
        'total_comments' => "SELECT COUNT(*) as count FROM comments c JOIN projects p ON c.project_id = p.project_id WHERE p.examiner_id = :user_id AND c.user_id = :user_id"
    ];

    foreach ($queries as $key => $query) {
        $stmt = $db->prepare($query);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $stats[$key] = $result['count'] ?? 0;
    }
} catch (PDOException $e) {
    error_log("Database error in examiner dashboard: " . $e->getMessage());
}

// Get assigned projects for evaluation
$assigned_projects = [];
try {
    $query = "SELECT p.*, u.first_name, u.last_name, u.username, u.email as student_email,
                     ua.first_name as advisor_first, ua.last_name as advisor_last,
                     at.title as available_title,
                     (SELECT COUNT(*) FROM documents d WHERE d.project_id = p.project_id) as document_count,
                     (SELECT COUNT(*) FROM comments c WHERE c.project_id = p.project_id AND c.comment_type = 'examiner_feedback') as feedback_count
              FROM projects p 
              JOIN users u ON p.student_id = u.user_id 
              LEFT JOIN users ua ON p.advisor_id = ua.user_id
              LEFT JOIN available_titles at ON p.title_id = at.title_id
              WHERE p.examiner_id = :user_id 
              ORDER BY p.created_at DESC 
              LIMIT 6";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":user_id", $user_id);
    $stmt->execute();
    $assigned_projects = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching assigned projects: " . $e->getMessage());
}

// Get recent comments
$recent_comments = [];
try {
    $query = "SELECT c.*, p.custom_title, p.project_id, u.first_name, u.last_name
              FROM comments c
              JOIN projects p ON c.project_id = p.project_id
              JOIN users u ON p.student_id = u.user_id
              WHERE c.user_id = :user_id
              ORDER BY c.commented_on DESC
              LIMIT 5";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":user_id", $user_id);
    $stmt->execute();
    $recent_comments = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching recent comments: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Examiner Dashboard - DKU Project System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700;800;900&family=Playfair+Display:wght@400;500;600;700&display=swap" rel="stylesheet">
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

        .stat-card {
            background: linear-gradient(135deg, #ffffff 0%, #f8f9ff 100%);
            border-radius: 18px;
            padding: 30px;
            margin-bottom: 25px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            border: 1px solid rgba(255,255,255,0.8);
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary-blue), var(--gold));
            transform: scaleX(0);
            transition: transform 0.4s ease;
        }

        .stat-card:hover {
            transform: translateY(-10px) scale(1.02);
            box-shadow: 0 20px 40px rgba(0,0,0,0.15);
        }

        .stat-card:hover::before {
            transform: scaleX(1);
        }

        .stat-card.primary { border-top: 4px solid var(--primary-blue); }
        .stat-card.success { border-top: 4px solid #28a745; }
        .stat-card.info { border-top: 4px solid #17a2b8; }
        .stat-card.warning { border-top: 4px solid var(--gold); }
        .stat-card.danger { border-top: 4px solid #dc3545; }
        .stat-card.secondary { border-top: 4px solid #6c757d; }

        .stat-number {
            font-size: 2.8rem;
            font-weight: 800;
            margin-bottom: 8px;
            background: linear-gradient(135deg, var(--primary-blue), var(--accent-blue));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            line-height: 1;
        }

        .stat-label {
            color: #6c757d;
            font-size: 0.95rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .stat-icon {
            font-size: 3rem;
            opacity: 0.9;
            float: right;
            color: var(--primary-blue);
            margin-top: -10px;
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

        .btn-success, .btn-danger, .btn-warning {
            border-radius: 8px;
            transition: all 0.3s ease;
            font-weight: 600;
            padding: 8px 16px;
        }

        .btn-success:hover, .btn-danger:hover, .btn-warning:hover {
            transform: translateY(-2px);
        }

        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 25px;
            margin-top: 25px;
        }

        .action-card {
            background: linear-gradient(135deg, #ffffff 0%, #f8f9ff 100%);
            border-radius: 16px;
            padding: 30px 20px;
            text-align: center;
            box-shadow: 0 6px 20px rgba(0,0,0,0.08);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            border: 2px solid transparent;
            text-decoration: none;
            color: inherit;
            position: relative;
            overflow: hidden;
        }

        .action-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary-blue), var(--gold));
            transform: scaleX(0);
            transition: transform 0.4s ease;
        }

        .action-card:hover {
            transform: translateY(-10px) scale(1.05);
            box-shadow: 0 20px 35px rgba(0,0,0,0.15);
            border-color: rgba(26, 35, 126, 0.1);
            color: inherit;
            text-decoration: none;
        }

        .action-card:hover::before {
            transform: scaleX(1);
        }

        .action-icon {
            font-size: 2.5rem;
            color: var(--primary-blue);
            margin-bottom: 20px;
            transition: all 0.4s ease;
        }

        .action-card:hover .action-icon {
            transform: scale(1.2) rotate(5deg);
            color: var(--gold);
        }

        .action-title {
            font-weight: 700;
            margin-bottom: 12px;
            color: var(--primary-blue);
            font-size: 1.1rem;
        }

        .action-desc {
            font-size: 0.9rem;
            color: #6c757d;
            line-height: 1.5;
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

        .system-overview {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }

        .system-metric {
            background: linear-gradient(135deg, #f8f9ff 0%, #e8eaf6 100%);
            padding: 20px;
            border-radius: 15px;
            border-left: 4px solid var(--primary-blue);
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        }

        .metric-label {
            font-size: 0.9rem;
            color: #6c757d;
            margin-bottom: 8px;
            font-weight: 600;
        }

        .metric-value {
            font-size: 1.4rem;
            font-weight: 700;
            color: var(--primary-blue);
        }

        .progress {
            height: 10px;
            margin-top: 12px;
            border-radius: 10px;
            background: rgba(0,0,0,0.1);
        }

        .progress-bar {
            border-radius: 10px;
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

        @media (max-width: 768px) {
            .quick-actions {
                grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
            }
            .stat-number {
                font-size: 2.2rem;
            }
            .main-content {
                padding: 20px;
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

        .pulse {
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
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
                            <a class="nav-link active" href="index.php">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="evaluate_projects.php">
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
                            <h1 class="h2 mb-2">Examiner Dashboard</h1>
                            <p class="text-muted mb-0">Welcome back, <?php echo htmlspecialchars($first_name . ' ' . $last_name); ?>!</p>
                            <div class="mt-3">
                                <span class="department-badge">
                                    <i class="fas fa-building me-2"></i><?php echo htmlspecialchars($department); ?> Department
                                </span>
                                <span class="badge bg-warning text-dark ms-2">
                                    <i class="fas fa-percentage me-1"></i>70% Grade Weight
                                </span>
                            </div>
                        </div>
                        <div class="col-md-4 text-end">
                            <div class="d-flex align-items-center justify-content-end">
                                <div class="me-3 text-end">
                                    <small class="text-muted">Last login:</small>
                                    <div class="fw-bold"><?php echo date('M j, Y g:i A'); ?></div>
                                    <small class="text-muted">Examiner since <?php echo date('M Y', strtotime('-3 months')); ?></small>
                                </div>
                                <div class="user-avatar pulse">
                                    <?php echo strtoupper(substr($first_name, 0, 1) . substr($last_name, 0, 1)); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Statistics Cards -->
                <div class="row fade-in">
                    <div class="col-xl-2 col-md-4 col-sm-6">
                        <div class="stat-card primary">
                            <div class="stat-number"><?php echo $stats['assigned_projects']; ?></div>
                            <div class="stat-label">Assigned Projects</div>
                            <div class="stat-icon">
                                <i class="fas fa-project-diagram"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-sm-6">
                        <div class="stat-card warning">
                            <div class="stat-number"><?php echo $stats['pending_evaluations']; ?></div>
                            <div class="stat-label">Pending Evaluation</div>
                            <div class="stat-icon">
                                <i class="fas fa-clock"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-sm-6">
                        <div class="stat-card info">
                            <div class="stat-number"><?php echo $stats['graded_projects']; ?></div>
                            <div class="stat-label">Graded Projects</div>
                            <div class="stat-icon">
                                <i class="fas fa-check-circle"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-sm-6">
                        <div class="stat-card success">
                            <div class="stat-number"><?php echo $stats['completed_evaluations']; ?></div>
                            <div class="stat-label">Completed</div>
                            <div class="stat-icon">
                                <i class="fas fa-flag-checkered"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-sm-6">
                        <div class="stat-card danger">
                            <div class="stat-number"><?php echo $stats['awaiting_feedback']; ?></div>
                            <div class="stat-label">Awaiting Feedback</div>
                            <div class="stat-icon">
                                <i class="fas fa-comment"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-sm-6">
                        <div class="stat-card secondary">
                            <div class="stat-number"><?php echo $stats['total_comments']; ?></div>
                            <div class="stat-label">Total Comments</div>
                            <div class="stat-icon">
                                <i class="fas fa-comments"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <!-- Assigned Projects -->
                    <div class="col-lg-6">
                        <div class="dashboard-card fade-in">
                            <div class="card-header">
                                <h5 class="card-title">
                                    <i class="fas fa-project-diagram me-2 text-primary"></i>Assigned Projects for Evaluation
                                </h5>
                                <a href="evaluate_projects.php" class="btn btn-sm btn-primary">View All</a>
                            </div>
                            <div class="card-body">
                                <?php if (count($assigned_projects) > 0): ?>
                                    <?php foreach ($assigned_projects as $project): 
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
                                    ?>
                                    <div class="project-item">
                                        <div class="project-title">
                                            <?php echo htmlspecialchars($project['custom_title'] ?: ($project['available_title'] ?? 'No Title')); ?>
                                        </div>
                                        <div class="project-meta">
                                            <strong><?php echo htmlspecialchars($project['first_name'] . ' ' . $project['last_name']); ?></strong> • 
                                            <span class="badge bg-<?php echo $status_class; ?> status-badge">
                                                <?php echo ucfirst(str_replace('_', ' ', $project['status'] ?? 'draft')); ?>
                                            </span>
                                        </div>
                                        <div class="project-meta">
                                            <?php if ($project['advisor_first']): ?>
                                                <i class="fas fa-user-tie me-1"></i>Advisor: <?php echo htmlspecialchars($project['advisor_first'] . ' ' . $project['advisor_last']); ?> •
                                            <?php endif; ?>
                                            <i class="fas fa-file me-1"></i>Docs: <?php echo $project['document_count']; ?> •
                                            <i class="fas fa-comment me-1"></i>Feedback: <?php echo $project['feedback_count']; ?>
                                        </div>
                                        <div class="mt-2">
                                            <?php if ($project['examiner_grade'] > 0): ?>
                                                <span class="badge bg-info">Your Grade: <?php echo $project['examiner_grade']; ?>%</span>
                                            <?php else: ?>
                                                <span class="badge bg-warning">Not Graded</span>
                                            <?php endif; ?>
                                            
                                            <?php if ($project['advisor_grade'] > 0): ?>
                                                <span class="badge bg-success">Advisor: <?php echo $project['advisor_grade']; ?>%</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="mt-3">
                                            <a href="evaluate_projects.php?project_id=<?php echo $project['project_id']; ?>" 
                                               class="btn btn-sm btn-primary">
                                                <i class="fas fa-search me-1"></i> Evaluate
                                            </a>
                                            <a href="assign_grades.php?project_id=<?php echo $project['project_id']; ?>" 
                                               class="btn btn-sm btn-success ms-2">
                                                <i class="fas fa-percentage me-1"></i> Grade (70%)
                                            </a>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="text-center py-4 text-muted">
                                        <i class="fas fa-folder-open fa-3x mb-3"></i>
                                        <h5>No Projects Assigned</h5>
                                        <p>No projects assigned for evaluation at this time</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Comments & System Overview -->
                    <div class="col-lg-6">
                        <div class="dashboard-card fade-in">
                            <div class="card-header">
                                <h5 class="card-title">
                                    <i class="fas fa-comments me-2 text-info"></i>Recent Feedback Comments
                                </h5>
                                <a href="project_comments.php" class="btn btn-sm btn-primary">View All</a>
                            </div>
                            <div class="card-body">
                                <?php if (count($recent_comments) > 0): ?>
                                    <?php foreach ($recent_comments as $comment): ?>
                                    <div class="comment-item">
                                        <div class="comment-text">
                                            <?php echo htmlspecialchars($comment['comment_text']); ?>
                                        </div>
                                        <div class="comment-meta">
                                            <strong><?php echo htmlspecialchars($comment['first_name'] . ' ' . $comment['last_name']); ?></strong> • 
                                            <?php echo htmlspecialchars($comment['custom_title'] ?? 'Project'); ?> • 
                                            <?php echo date('M d, Y H:i', strtotime($comment['commented_on'])); ?>
                                        </div>
                                        <div class="mt-2">
                                            <a href="evaluate_projects.php?project_id=<?php echo $comment['project_id']; ?>" 
                                               class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-edit me-1"></i> Edit Comment
                                            </a>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="text-center py-3 text-muted">
                                        <i class="fas fa-comments fa-2x mb-2"></i>
                                        <p>No feedback comments yet</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- System Overview -->
                        <div class="dashboard-card fade-in mt-4">
                            <div class="card-header">
                                <h5 class="card-title">
                                    <i class="fas fa-chart-bar me-2 text-success"></i>Evaluation Overview
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="system-overview">
                                    <div class="system-metric">
                                        <div class="metric-label">Evaluation Progress</div>
                                        <div class="metric-value">
                                            <?php 
                                                $total = $stats['assigned_projects'];
                                                $graded = $stats['graded_projects'];
                                                $progress = $total > 0 ? round(($graded / $total) * 100, 1) : 0;
                                                echo $progress . '%';
                                            ?>
                                        </div>
                                        <div class="progress">
                                            <div class="progress-bar bg-success" role="progressbar" style="width: <?php echo $progress; ?>%"></div>
                                        </div>
                                    </div>
                                    <div class="system-metric">
                                        <div class="metric-label">Avg. Grading Time</div>
                                        <div class="metric-value">3.2 days</div>
                                        <div class="progress">
                                            <div class="progress-bar bg-info" role="progressbar" style="width: 65%"></div>
                                        </div>
                                    </div>
                                    <div class="system-metric">
                                        <div class="metric-label">Quality Score</div>
                                        <div class="metric-value">94%</div>
                                        <div class="progress">
                                            <div class="progress-bar bg-primary" role="progressbar" style="width: 94%"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="dashboard-card fade-in">
                    <div class="card-header">
                        <h5 class="card-title">
                            <i class="fas fa-bolt me-2 text-warning"></i>Quick Actions
                        </h5>
                        <span class="badge bg-primary"><?php echo $stats['pending_evaluations']; ?> Pending</span>
                    </div>
                    <div class="card-body">
                        <div class="quick-actions">
                            <a href="evaluate_projects.php" class="action-card">
                                <div class="action-icon">
                                    <i class="fas fa-search"></i>
                                </div>
                                <div class="action-title">Evaluate Projects</div>
                                <div class="action-desc">Review and evaluate assigned student projects</div>
                            </a>
                            
                            <a href="assign_grades.php" class="action-card">
                                <div class="action-icon">
                                    <i class="fas fa-percentage"></i>
                                </div>
                                <div class="action-title">Assign Grades</div>
                                <div class="action-desc">Assign grades with 70% examination weight</div>
                            </a>
                            
                            <a href="submit_results.php" class="action-card">
                                <div class="action-icon">
                                    <i class="fas fa-paper-plane"></i>
                                </div>
                                <div class="action-title">Submit Results</div>
                                <div class="action-desc">Submit final evaluation results to department head</div>
                            </a>
                            
                            <a href="project_comments.php" class="action-card">
                                <div class="action-icon">
                                    <i class="fas fa-comments"></i>
                                </div>
                                <div class="action-title">Project Comments</div>
                                <div class="action-desc">Manage feedback and comments on projects</div>
                            </a>
                            
                            <a href="evaluation_reports.php" class="action-card">
                                <div class="action-icon">
                                    <i class="fas fa-chart-bar"></i>
                                </div>
                                <div class="action-title">Evaluation Reports</div>
                                <div class="action-desc">View evaluation statistics and performance reports</div>
                            </a>
                            
                            <a href="profile.php" class="action-card">
                                <div class="action-icon">
                                    <i class="fas fa-user-circle"></i>
                                </div>
                                <div class="action-title">My Profile</div>
                                <div class="action-desc">Update your personal information and settings</div>
                            </a>
                            
                            <a href="change_password.php" class="action-card">
                                <div class="action-icon">
                                    <i class="fas fa-key"></i>
                                </div>
                                <div class="action-title">Change Password</div>
                                <div class="action-desc">Update your account password for security</div>
                            </a>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Enhanced animations for page elements
        document.addEventListener('DOMContentLoaded', function() {
            // Animate stat cards with staggered delay
            const statCards = document.querySelectorAll('.stat-card');
            statCards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(30px) scale(0.95)';
                
                setTimeout(() => {
                    card.style.transition = 'all 0.6s cubic-bezier(0.4, 0, 0.2, 1)';
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0) scale(1)';
                }, index * 150);
            });

            // Add hover effects to interactive elements
            const interactiveElements = document.querySelectorAll('.action-card, .btn, .nav-link, .project-item, .comment-item');
            interactiveElements.forEach(element => {
                element.addEventListener('mouseenter', function() {
                    this.style.transform = 'scale(1.03)';
                });
                element.addEventListener('mouseleave', function() {
                    this.style.transform = 'scale(1)';
                });
            });

            // Add click animation to buttons
            const buttons = document.querySelectorAll('.btn');
            buttons.forEach(button => {
                button.addEventListener('click', function() {
                    this.style.transform = 'scale(0.95)';
                    setTimeout(() => {
                        this.style.transform = 'scale(1)';
                    }, 150);
                });
            });

            // Auto-update the time every minute
            function updateTime() {
                const timeElements = document.querySelectorAll('.comment-meta');
                timeElements.forEach(element => {
                    // This would normally update relative times
                    // For demo purposes, we'll just add a visual indicator
                    element.classList.add('text-primary');
                    setTimeout(() => {
                        element.classList.remove('text-primary');
                    }, 1000);
                });
            }
            
            setInterval(updateTime, 60000);
        });

        // Add loading animation for page transitions
        document.addEventListener('DOMContentLoaded', function() {
            // Add loading class to body
            document.body.classList.add('loading');
            
            // Remove loading class after page is fully loaded
            window.addEventListener('load', function() {
                setTimeout(() => {
                    document.body.classList.remove('loading');
                }, 500);
            });
        });
    </script>
</body>
</html>