<?php
require_once '../config/config.php';
checkRole(['student']);

$user_id = $_SESSION['user_id'];

// Get student's projects with grades
$query = "SELECT p.*, at.title as available_title,
                 ua.first_name as advisor_first, ua.last_name as advisor_last,
                 ue.first_name as examiner_first, ue.last_name as examiner_last
          FROM projects p 
          LEFT JOIN available_titles at ON p.title_id = at.title_id
          LEFT JOIN users ua ON p.advisor_id = ua.user_id
          LEFT JOIN users ue ON p.examiner_id = ue.user_id
          WHERE p.student_id = :user_id 
          ORDER BY p.created_at DESC";
$stmt = $db->prepare($query);
$stmt->bindParam(":user_id", $user_id);
$stmt->execute();
$projects = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get comments for the student's projects
$comments = [];
if (count($projects) > 0) {
    $project_ids = array_column($projects, 'project_id');
    $placeholders = str_repeat('?,', count($project_ids) - 1) . '?';
    
    $query = "SELECT c.*, u.first_name, u.last_name, u.role 
              FROM comments c 
              JOIN users u ON c.user_id = u.user_id 
              WHERE c.project_id IN ($placeholders) 
              ORDER BY c.commented_on DESC";
    $stmt = $db->prepare($query);
    $stmt->execute($project_ids);
    $comments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Group comments by project_id
    $comments_by_project = [];
    foreach ($comments as $comment) {
        $comments_by_project[$comment['project_id']][] = $comment;
    }
}

// Calculate statistics
$total_projects = count($projects);
$graded_projects = array_filter($projects, function($p) { return $p['final_grade'] > 0; });
$average_grade = $total_projects > 0 ? array_sum(array_column($projects, 'final_grade')) / $total_projects : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Results - DKU Project & Research System</title>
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

        .grade-badge {
            font-size: 1.1rem;
            padding: 8px 16px;
            border-radius: 20px;
        }

        .grade-A { background: linear-gradient(135deg, #28a745, #20c997); color: white; }
        .grade-B { background: linear-gradient(135deg, #007bff, #17a2b8); color: white; }
        .grade-C { background: linear-gradient(135deg, #ffc107, #fd7e14); color: black; }
        .grade-D { background: linear-gradient(135deg, #ff6b6b, #ee5a24); color: white; }
        .grade-F { background: linear-gradient(135deg, #dc3545, #c82333); color: white; }

        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .status-draft { background: #6c757d; color: white; }
        .status-title-submitted { background: #17a2b8; color: white; }
        .status-title-approved { background: #28a745; color: white; }
        .status-concept-submitted { background: #007bff; color: white; }
        .status-in-progress { background: #fd7e14; color: white; }
        .status-under-review { background: #ffc107; color: black; }
        .status-completed { background: #20c997; color: white; }

        .comment-card {
            border-left: 4px solid var(--primary-blue);
            background: var(--light-blue);
            border-radius: 0 8px 8px 0;
            margin-bottom: 10px;
        }

        .comment-advisor { border-left-color: #28a745; background: #f8fff8; }
        .comment-examiner { border-left-color: #17a2b8; background: #f0f8ff; }

        .progress-grade {
            height: 25px;
            border-radius: 12px;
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
                            <a class="nav-link active" href="view_results.php">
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
                            <h1 class="h3 mb-1">My Project Results</h1>
                            <p class="text-muted mb-0">View your grades, feedback, and evaluation results</p>
                        </div>
                        <div class="col-md-4 text-end">
                            <div class="d-flex align-items-center justify-content-end">
                                <div class="me-3 text-end">
                                    <small class="text-muted">Academic Performance</small>
                                    <div>
                                        <?php if ($total_projects > 0): ?>
                                            <strong class="text-primary"><?php echo count($graded_projects); ?>/<?php echo $total_projects; ?> Graded</strong>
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

                <!-- Statistics Cards -->
                <?php if ($total_projects > 0): ?>
                <div class="row">
                    <div class="col-md-3">
                        <div class="stat-card primary">
                            <div class="stat-number"><?php echo $total_projects; ?></div>
                            <div class="stat-label">Total Projects</div>
                            <div class="stat-icon">
                                <i class="fas fa-project-diagram text-primary"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card success">
                            <div class="stat-number"><?php echo count($graded_projects); ?></div>
                            <div class="stat-label">Graded Projects</div>
                            <div class="stat-icon">
                                <i class="fas fa-check-circle text-success"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card info">
                            <div class="stat-number"><?php echo round($average_grade, 1); ?>%</div>
                            <div class="stat-label">Average Grade</div>
                            <div class="stat-icon">
                                <i class="fas fa-chart-line text-info"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card warning">
                            <div class="stat-number"><?php echo count($comments); ?></div>
                            <div class="stat-label">Total Comments</div>
                            <div class="stat-icon">
                                <i class="fas fa-comments text-warning"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <?php if (count($projects) > 0): ?>
                    <?php foreach ($projects as $project): 
                        $final_grade = $project['final_grade'];
                        $grade_letter = '';
                        $grade_class = '';
                        if ($final_grade >= 90) { $grade_letter = 'A'; $grade_class = 'grade-A'; }
                        elseif ($final_grade >= 80) { $grade_letter = 'B'; $grade_class = 'grade-B'; }
                        elseif ($final_grade >= 70) { $grade_letter = 'C'; $grade_class = 'grade-C'; }
                        elseif ($final_grade >= 60) { $grade_letter = 'D'; $grade_class = 'grade-D'; }
                        else { $grade_letter = 'F'; $grade_class = 'grade-F'; }
                    ?>
                    <div class="dashboard-card">
                        <div class="card-header">
                            <h5 class="card-title">
                                <i class="fas fa-file-alt me-2"></i>
                                <?php echo htmlspecialchars($project['custom_title'] ?: $project['available_title']); ?>
                            </h5>
                            <div class="d-flex align-items-center">
                                <?php if ($project['final_grade'] > 0): ?>
                                    <span class="<?php echo $grade_class; ?> grade-badge me-2">
                                        <?php echo $grade_letter; ?> (<?php echo $final_grade; ?>%)
                                    </span>
                                <?php endif; ?>
                                <span class="status-badge status-<?php echo str_replace('_', '-', $project['status']); ?>">
                                    <?php echo ucfirst(str_replace('_', ' ', $project['status'])); ?>
                                </span>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <!-- Project Information -->
                                <div class="col-md-6">
                                    <div class="dashboard-card" style="box-shadow: none; border: 1px solid #eaeaea;">
                                        <div class="card-header" style="padding: 10px 0;">
                                            <h6 class="card-title mb-0"><i class="fas fa-info-circle me-2"></i>Project Information</h6>
                                        </div>
                                        <div class="card-body p-0 pt-2">
                                            <table class="table table-sm table-borderless">
                                                <tr>
                                                    <th width="40%">Project Type:</th>
                                                    <td>
                                                        <span class="badge bg-<?php echo $project['project_type'] == 'project' ? 'primary' : 'info'; ?>">
                                                            <?php echo ucfirst($project['project_type']); ?>
                                                        </span>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <th>Advisor:</th>
                                                    <td>
                                                        <?php if ($project['advisor_first']): ?>
                                                            <i class="fas fa-user-tie me-1 text-success"></i>
                                                            <?php echo htmlspecialchars($project['advisor_first'] . ' ' . $project['advisor_last']); ?>
                                                        <?php else: ?>
                                                            <span class="text-muted">Not assigned</span>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <th>Examiner:</th>
                                                    <td>
                                                        <?php if ($project['examiner_first']): ?>
                                                            <i class="fas fa-user-graduate me-1 text-info"></i>
                                                            <?php echo htmlspecialchars($project['examiner_first'] . ' ' . $project['examiner_last']); ?>
                                                        <?php else: ?>
                                                            <span class="text-muted">Not assigned</span>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <th>Submission Date:</th>
                                                    <td><?php echo date('M d, Y', strtotime($project['created_at'])); ?></td>
                                                </tr>
                                            </table>
                                        </div>
                                    </div>
                                </div>

                                <!-- Grading Information -->
                                <div class="col-md-6">
                                    <div class="dashboard-card" style="box-shadow: none; border: 1px solid #eaeaea;">
                                        <div class="card-header" style="padding: 10px 0;">
                                            <h6 class="card-title mb-0"><i class="fas fa-chart-bar me-2"></i>Evaluation Results</h6>
                                        </div>
                                        <div class="card-body p-0 pt-2">
                                            <table class="table table-sm table-borderless">
                                                <tr>
                                                    <th width="50%">Advisor Grade (30%):</th>
                                                    <td width="50%">
                                                        <?php if ($project['advisor_grade'] > 0): ?>
                                                            <div class="d-flex align-items-center">
                                                                <div class="flex-grow-1 me-2">
                                                                    <div class="progress progress-grade">
                                                                        <div class="progress-bar bg-success" 
                                                                             style="width: <?php echo $project['advisor_grade']; ?>%">
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                                <strong class="text-success"><?php echo $project['advisor_grade']; ?>%</strong>
                                                            </div>
                                                        <?php else: ?>
                                                            <span class="text-muted"><i class="fas fa-clock me-1"></i>Pending</span>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <th>Examiner Grade (70%):</th>
                                                    <td>
                                                        <?php if ($project['examiner_grade'] > 0): ?>
                                                            <div class="d-flex align-items-center">
                                                                <div class="flex-grow-1 me-2">
                                                                    <div class="progress progress-grade">
                                                                        <div class="progress-bar bg-info" 
                                                                             style="width: <?php echo $project['examiner_grade']; ?>%">
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                                <strong class="text-info"><?php echo $project['examiner_grade']; ?>%</strong>
                                                            </div>
                                                        <?php else: ?>
                                                            <span class="text-muted"><i class="fas fa-clock me-1"></i>Pending</span>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <th>Final Grade:</th>
                                                    <td>
                                                        <?php if ($project['final_grade'] > 0): ?>
                                                            <div class="d-flex align-items-center">
                                                                <strong class="text-primary" style="font-size: 1.3em;"><?php echo $project['final_grade']; ?>%</strong>
                                                                <span class="grade-badge <?php echo $grade_class; ?> ms-2">
                                                                    <?php echo $grade_letter; ?>
                                                                </span>
                                                            </div>
                                                            <small class="text-muted">
                                                                (Advisor <?php echo $project['advisor_grade']; ?>% × 30%) + 
                                                                (Examiner <?php echo $project['examiner_grade']; ?>% × 70%)
                                                            </small>
                                                        <?php else: ?>
                                                            <span class="text-muted"><i class="fas fa-calculator me-1"></i>Calculation pending</span>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Comments Section -->
                            <?php if (isset($comments_by_project[$project['project_id']])): ?>
                                <div class="mt-4">
                                    <div class="dashboard-card" style="box-shadow: none; border: 1px solid #eaeaea;">
                                        <div class="card-header" style="padding: 10px 0;">
                                            <h6 class="card-title mb-0">
                                                <i class="fas fa-comments me-2"></i>Feedback & Comments
                                                <span class="badge bg-primary ms-2"><?php echo count($comments_by_project[$project['project_id']]); ?></span>
                                            </h6>
                                        </div>
                                        <div class="card-body p-0 pt-2">
                                            <div class="comments-section">
                                                <?php foreach ($comments_by_project[$project['project_id']] as $comment): 
                                                    $comment_class = $comment['role'] == 'advisor' ? 'comment-advisor' : 
                                                                   ($comment['role'] == 'examiner' ? 'comment-examiner' : 'comment-card');
                                                ?>
                                                    <div class="card mb-3 <?php echo $comment_class; ?>">
                                                        <div class="card-body py-3">
                                                            <div class="d-flex justify-content-between align-items-start mb-2">
                                                                <div>
                                                                    <strong class="d-block">
                                                                        <?php echo htmlspecialchars($comment['first_name'] . ' ' . $comment['last_name']); ?>
                                                                    </strong>
                                                                    <span class="badge bg-<?php 
                                                                        switch($comment['role']) {
                                                                            case 'advisor': echo 'success'; break;
                                                                            case 'examiner': echo 'info'; break;
                                                                            default: echo 'secondary';
                                                                        }
                                                                    ?>">
                                                                        <?php echo ucfirst($comment['role']); ?>
                                                                    </span>
                                                                </div>
                                                                <small class="text-muted">
                                                                    <i class="fas fa-clock me-1"></i>
                                                                    <?php echo date('M d, Y H:i', strtotime($comment['commented_on'])); ?>
                                                                </small>
                                                            </div>
                                                            <p class="mb-0 mt-2"><?php echo htmlspecialchars($comment['comment_text']); ?></p>
                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="text-center py-4 text-muted">
                                    <i class="fas fa-comment-slash fa-2x mb-2"></i>
                                    <p>No feedback comments yet</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="dashboard-card">
                        <div class="card-body text-center py-5">
                            <i class="fas fa-folder-open fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No Projects Found</h5>
                            <p class="text-muted mb-4">You haven't submitted any projects yet. Start by submitting a project title.</p>
                            <a href="submit_title.php" class="btn btn-primary">
                                <i class="fas fa-plus me-2"></i>Submit Your First Project
                            </a>
                        </div>
                    </div>
                <?php endif; ?>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Animation for stat cards
        document.addEventListener('DOMContentLoaded', function() {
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