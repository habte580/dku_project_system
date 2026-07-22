<?php
require_once '../config/config.php';
checkRole(['advisor']);

$user_id = $_SESSION['user_id'];

// Get advisor statistics
$stats = [];
$queries = [
    'assigned_projects' => "SELECT COUNT(*) as count FROM projects WHERE advisor_id = :user_id",
    'pending_reviews' => "SELECT COUNT(*) as count FROM projects WHERE advisor_id = :user_id AND status = 'concept_submitted'",
    'in_progress' => "SELECT COUNT(*) as count FROM projects WHERE advisor_id = :user_id AND status = 'in_progress'",
    'graded_projects' => "SELECT COUNT(*) as count FROM projects WHERE advisor_id = :user_id AND advisor_grade > 0"
];

foreach ($queries as $key => $query) {
    $stmt = $db->prepare($query);
    $stmt->bindParam(":user_id", $user_id);
    $stmt->execute();
    $stats[$key] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
}

// Get assigned projects
$query = "SELECT p.*, u.first_name, u.last_name, u.username 
          FROM projects p 
          JOIN users u ON p.student_id = u.user_id 
          WHERE p.advisor_id = :user_id 
          ORDER BY p.created_at DESC 
          LIMIT 5";
$stmt = $db->prepare($query);
$stmt->bindParam(":user_id", $user_id);
$stmt->execute();
$assigned_projects = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get recent activities
try {
    $activity_query = "SELECT ual.*, u.username, u.first_name, u.last_name 
                       FROM user_activity_logs ual 
                       LEFT JOIN users u ON ual.user_id = u.user_id 
                       WHERE ual.user_id = :user_id OR ual.activity_type LIKE '%advisor%'
                       ORDER BY ual.created_at DESC LIMIT 6";
    $activity_stmt = $db->prepare($activity_query);
    $activity_stmt->bindParam(":user_id", $user_id);
    $activity_stmt->execute();
    $activities = $activity_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $activities = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Advisor Dashboard - DKU Project System</title>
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
            background-color: #f5f7fb;
            color: #333;
            overflow-x: hidden;
        }

        .back-home {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1000;
            background: linear-gradient(135deg, var(--primary-blue), var(--accent-blue));
            color: white;
            text-decoration: none;
            padding: 10px 20px;
            border-radius: 50px;
            font-weight: 600;
            font-size: 0.9rem;
            transition: all 0.3s ease;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .back-home:hover {
            transform: translateY(-2px);
            background: linear-gradient(135deg, var(--accent-blue), var(--primary-blue));
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.2);
            color: var(--gold);
        }

        .sidebar {
            background: linear-gradient(135deg, var(--primary-blue), var(--accent-blue));
            color: white;
            height: 100vh;
            position: fixed;
            padding-top: 20px;
            box-shadow: 3px 0 15px rgba(0,0,0,0.1);
            border-right: 2px solid var(--gold);
        }

        .sidebar .nav-link {
            color: rgba(255,255,255,0.8);
            padding: 12px 20px;
            margin: 5px 15px;
            border-radius: 8px;
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
        }

        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            background: rgba(255,255,255,0.1);
            color: white;
            transform: translateX(5px);
        }

        .sidebar .nav-link i {
            width: 25px;
            text-align: center;
            margin-right: 10px;
        }

        .sidebar .nav-link.active {
            background: linear-gradient(135deg, var(--gold), var(--dark-gold));
            color: var(--primary-blue);
            font-weight: 600;
        }

        .main-content {
            margin-left: 250px;
            padding: 20px;
            transition: all 0.3s ease;
        }

        .dashboard-header {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.05);
            border-left: 4px solid var(--gold);
            position: relative;
            overflow: hidden;
        }

        .dashboard-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, var(--primary-blue), var(--gold), var(--accent-blue));
        }

        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: 0 8px 20px rgba(0,0,0,0.08);
            transition: transform 0.3s, box-shadow 0.3s;
            border-top: 4px solid;
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, var(--primary-blue), var(--gold));
            transform: scaleX(0);
            transition: transform 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.12);
        }

        .stat-card:hover::before {
            transform: scaleX(1);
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
            border-top-color: var(--gold);
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 5px;
            background: linear-gradient(135deg, var(--primary-blue), var(--accent-blue));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .stat-label {
            color: #6c757d;
            font-size: 0.9rem;
            font-weight: 500;
        }

        .stat-icon {
            font-size: 2.5rem;
            opacity: 0.7;
            float: right;
            color: var(--primary-blue);
        }

        .dashboard-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 8px 20px rgba(0,0,0,0.08);
            position: relative;
            overflow: hidden;
        }

        .dashboard-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, var(--primary-blue), var(--gold));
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
            font-weight: 700;
            color: var(--primary-blue);
            margin: 0;
            font-family: 'Playfair Display', serif;
        }

        .user-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-blue), var(--accent-blue));
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            color: white;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }

        .activity-item {
            padding: 15px 0;
            border-bottom: 1px solid #f0f0f0;
            transition: all 0.3s ease;
        }

        .activity-item:hover {
            background: rgba(232, 234, 246, 0.3);
            border-radius: 8px;
            padding-left: 10px;
            padding-right: 10px;
        }

        .activity-item:last-child {
            border-bottom: none;
        }

        .activity-time {
            font-size: 0.8rem;
            color: #6c757d;
        }

        .system-metric {
            padding: 15px;
            border-radius: 10px;
            background: var(--light-gray);
            margin-bottom: 15px;
            border-left: 3px solid var(--primary-blue);
        }

        .metric-label {
            font-size: 0.9rem;
            color: #6c757d;
            margin-bottom: 5px;
            font-weight: 500;
        }

        .metric-value {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--primary-blue);
        }

        .progress {
            height: 8px;
            margin-top: 10px;
            border-radius: 10px;
        }

        .progress-bar {
            border-radius: 10px;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-blue), var(--accent-blue));
            border: none;
            border-radius: 8px;
            padding: 8px 16px;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(26, 35, 126, 0.3);
            background: linear-gradient(135deg, var(--accent-blue), var(--primary-blue));
        }

        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }

        .action-card {
            background: white;
            border-radius: 12px;
            padding: 25px 20px;
            text-align: center;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            transition: all 0.3s;
            border: 1px solid #eaeaea;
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
            height: 3px;
            background: linear-gradient(90deg, var(--primary-blue), var(--gold));
            transform: scaleX(0);
            transition: transform 0.3s ease;
        }

        .action-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 25px rgba(0,0,0,0.1);
            color: inherit;
            text-decoration: none;
        }

        .action-card:hover::before {
            transform: scaleX(1);
        }

        .action-icon {
            font-size: 2.2rem;
            color: var(--primary-blue);
            margin-bottom: 15px;
            transition: all 0.3s ease;
        }

        .action-card:hover .action-icon {
            transform: scale(1.2);
            color: var(--gold);
        }

        .action-title {
            font-weight: 600;
            margin-bottom: 8px;
            color: var(--primary-blue);
        }

        .action-desc {
            font-size: 0.85rem;
            color: #6c757d;
            line-height: 1.4;
        }

        .project-status-badge {
            font-size: 0.75rem;
            padding: 5px 10px;
            border-radius: 20px;
        }

        /* Responsive Design */
        @media (max-width: 992px) {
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
                grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            }
            .stat-number {
                font-size: 2rem;
            }
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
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
                    <div class="text-center mb-4">
                        <h4><i class="fas fa-user-tie me-2"></i>DKU Advisor</h4>
                        <hr style="border-color: rgba(255,255,255,0.2);">
                    </div>
                    
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link active" href="index.php">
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
                <div class="dashboard-header">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h1 class="h3 mb-1">Advisor Dashboard</h1>
                            <p class="text-muted mb-0">Welcome back, <?php echo $_SESSION['first_name'] . ' ' . $_SESSION['last_name']; ?>!</p>
                            <span class="badge bg-primary mt-1" style="background: linear-gradient(135deg, var(--primary-blue), var(--accent-blue)) !important;">30% Grade Weight</span>
                        </div>
                        <div class="col-md-4 text-end">
                            <div class="d-flex align-items-center justify-content-end">
                                <div class="me-3">
                                    <small class="text-muted">Last login:</small>
                                    <div><?php echo date('M j, Y g:i A'); ?></div>
                                </div>
                                <div class="user-avatar">
                                    <?php echo strtoupper(substr($_SESSION['first_name'], 0, 1) . substr($_SESSION['last_name'], 0, 1)); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Statistics Cards -->
                <div class="row">
                    <div class="col-md-3">
                        <div class="stat-card primary">
                            <div class="stat-number"><?php echo $stats['assigned_projects']; ?></div>
                            <div class="stat-label">Assigned Projects</div>
                            <div class="stat-icon">
                                <i class="fas fa-project-diagram"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card warning">
                            <div class="stat-number"><?php echo $stats['pending_reviews']; ?></div>
                            <div class="stat-label">Pending Reviews</div>
                            <div class="stat-icon">
                                <i class="fas fa-file-alt"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card info">
                            <div class="stat-number"><?php echo $stats['in_progress']; ?></div>
                            <div class="stat-label">In Progress</div>
                            <div class="stat-icon">
                                <i class="fas fa-spinner"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card success">
                            <div class="stat-number"><?php echo $stats['graded_projects']; ?></div>
                            <div class="stat-label">Graded Projects</div>
                            <div class="stat-icon">
                                <i class="fas fa-check-circle"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <!-- Recent Activity -->
                    <div class="col-lg-6">
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h5 class="card-title">Recent Activity</h5>
                                <a href="activity_logs.php" class="btn btn-sm btn-primary">View All</a>
                            </div>
                            <div class="card-body">
                                <?php if (count($activities) > 0): ?>
                                    <?php foreach ($activities as $activity): ?>
                                    <div class="activity-item">
                                        <div class="d-flex justify-content-between">
                                            <div>
                                                <?php if ($activity['username']): ?>
                                                    <strong><?php echo htmlspecialchars($activity['username']); ?></strong>
                                                <?php else: ?>
                                                    <strong>System</strong>
                                                <?php endif; ?>
                                                <span class="text-muted"><?php echo htmlspecialchars($activity['activity_type']); ?></span>
                                                <?php if ($activity['description']): ?>
                                                    <div class="small text-muted"><?php echo htmlspecialchars($activity['description']); ?></div>
                                                <?php endif; ?>
                                            </div>
                                            <div class="activity-time">
                                                <?php echo date('M j, g:i A', strtotime($activity['created_at'])); ?>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="text-center py-3 text-muted">
                                        <i class="fas fa-info-circle fa-2x mb-2"></i>
                                        <p>No recent activity found</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Assigned Projects -->
                    <div class="col-lg-6">
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h5 class="card-title">Your Assigned Projects</h5>
                                <a href="review_projects.php" class="btn btn-sm btn-primary">View All</a>
                            </div>
                            <div class="card-body">
                                <?php if (count($assigned_projects) > 0): ?>
                                    <div class="table-responsive">
                                        <table class="table table-striped table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Student</th>
                                                    <th>Title</th>
                                                    <th>Status</th>
                                                    <th>Your Grade</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($assigned_projects as $project): ?>
                                                <tr>
                                                    <td>
                                                        <div class="d-flex align-items-center">
                                                            <div class="user-avatar me-2" style="width: 30px; height: 30px; font-size: 0.8rem;">
                                                                <?php echo strtoupper(substr($project['first_name'], 0, 1) . substr($project['last_name'], 0, 1)); ?>
                                                            </div>
                                                            <div>
                                                                <div class="fw-bold"><?php echo $project['first_name'] . ' ' . $project['last_name']; ?></div>
                                                                <small class="text-muted"><?php echo $project['username']; ?></small>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td><strong><?php echo $project['custom_title'] ?: 'Available Title'; ?></strong></td>
                                                    <td>
                                                        <?php
                                                        $status_class = '';
                                                        switch($project['status']) {
                                                            case 'completed': $status_class = 'bg-success'; break;
                                                            case 'under_review': $status_class = 'bg-warning'; break;
                                                            case 'in_progress': $status_class = 'bg-info'; break;
                                                            case 'concept_submitted': $status_class = 'bg-primary'; break;
                                                            default: $status_class = 'bg-secondary';
                                                        }
                                                        ?>
                                                        <span class="project-status-badge badge <?php echo $status_class; ?>">
                                                            <?php echo ucfirst(str_replace('_', ' ', $project['status'])); ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <?php if ($project['advisor_grade'] > 0): ?>
                                                            <strong class="text-success"><?php echo $project['advisor_grade']; ?>%</strong>
                                                        <?php else: ?>
                                                            <span class="text-muted">Not graded</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <div class="btn-group">
                                                            <a href="review_projects.php?project_id=<?php echo $project['project_id']; ?>" 
                                                               class="btn btn-sm btn-outline-primary">
                                                                <i class="fas fa-eye"></i>
                                                            </a>
                                                            <a href="assign_grades.php?project_id=<?php echo $project['project_id']; ?>" 
                                                               class="btn btn-sm btn-outline-success">
                                                                <i class="fas fa-percentage"></i>
                                                            </a>
                                                        </div>
                                                    </td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center py-4 text-muted">
                                        <i class="fas fa-folder-open fa-3x mb-3"></i>
                                        <p>No projects assigned to you yet.</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="dashboard-card">
                    <div class="card-header">
                        <h5 class="card-title">Quick Actions</h5>
                    </div>
                    <div class="card-body">
                        <div class="quick-actions">
                            <a href="review_projects.php" class="action-card">
                                <div class="action-icon">
                                    <i class="fas fa-file-alt"></i>
                                </div>
                                <div class="action-title">Review Projects</div>
                                <div class="action-desc">Review and provide feedback on student projects</div>
                            </a>
                            
                            <a href="assign_grades.php" class="action-card">
                                <div class="action-icon">
                                    <i class="fas fa-percentage"></i>
                                </div>
                                <div class="action-title">Assign Grades</div>
                                <div class="action-desc">Grade student projects and research</div>
                            </a>
                            
                            <a href="my_students.php" class="action-card">
                                <div class="action-icon">
                                    <i class="fas fa-users"></i>
                                </div>
                                <div class="action-title">My Students</div>
                                <div class="action-desc">View and manage your assigned students</div>
                            </a>
                            
                            <a href="feedback.php" class="action-card">
                                <div class="action-icon">
                                    <i class="fas fa-comments"></i>
                                </div>
                                <div class="action-title">Feedback</div>
                                <div class="action-desc">Provide feedback to students</div>
                            </a>
                            
                            <a href="profile.php" class="action-card">
                                <div class="action-icon">
                                    <i class="fas fa-user"></i>
                                </div>
                                <div class="action-title">My Profile</div>
                                <div class="action-desc">Update personal information</div>
                            </a>
                            
                            <a href="change_password.php" class="action-card">
                                <div class="action-icon">
                                    <i class="fas fa-key"></i>
                                </div>
                                <div class="action-title">Change Password</div>
                                <div class="action-desc">Update your account password</div>
                            </a>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Enhanced animation for stats cards on page load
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

            // Add hover effects to all interactive elements
            const interactiveElements = document.querySelectorAll('.action-card, .btn, .nav-link');
            interactiveElements.forEach(element => {
                element.addEventListener('mouseenter', function() {
                    this.style.transform = 'scale(1.02)';
                });
                element.addEventListener('mouseleave', function() {
                    this.style.transform = 'scale(1)';
                });
            });
        });
    </script>
</body>
</html>