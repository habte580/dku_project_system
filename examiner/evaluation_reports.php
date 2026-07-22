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

// Get evaluation statistics
$evaluation_stats = [
    'total_projects' => 0,
    'graded_projects' => 0,
    'pending_evaluations' => 0,
    'average_grade' => 0,
    'completion_rate' => 0
];

// Get grading distribution
$grade_distribution = [
    'A' => 0, 'B' => 0, 'C' => 0, 'D' => 0, 'F' => 0
];

// Get recent evaluations
$recent_evaluations = [];

// Get performance metrics
$performance_metrics = [];

try {
    // Total projects assigned
    $query = "SELECT COUNT(*) as count FROM projects WHERE examiner_id = :user_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":user_id", $user_id);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $evaluation_stats['total_projects'] = $result['count'] ?? 0;

    // Graded projects
    $query = "SELECT COUNT(*) as count FROM projects WHERE examiner_id = :user_id AND examiner_grade > 0";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":user_id", $user_id);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $evaluation_stats['graded_projects'] = $result['count'] ?? 0;

    // Pending evaluations
    $query = "SELECT COUNT(*) as count FROM projects WHERE examiner_id = :user_id AND examiner_grade = 0 AND status = 'under_review'";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":user_id", $user_id);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $evaluation_stats['pending_evaluations'] = $result['count'] ?? 0;

    // Average grade
    $query = "SELECT AVG(examiner_grade) as avg_grade FROM projects WHERE examiner_id = :user_id AND examiner_grade > 0";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":user_id", $user_id);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $evaluation_stats['average_grade'] = round($result['avg_grade'] ?? 0, 2);

    // Completion rate
    if ($evaluation_stats['total_projects'] > 0) {
        $evaluation_stats['completion_rate'] = round(($evaluation_stats['graded_projects'] / $evaluation_stats['total_projects']) * 100, 1);
    }

    // Grade distribution
    $query = "SELECT 
                CASE 
                    WHEN final_grade >= 90 THEN 'A'
                    WHEN final_grade >= 80 THEN 'B'
                    WHEN final_grade >= 70 THEN 'C'
                    WHEN final_grade >= 60 THEN 'D'
                    ELSE 'F'
                END as grade_band,
                COUNT(*) as count
              FROM projects 
              WHERE examiner_id = :user_id AND final_grade > 0
              GROUP BY grade_band
              ORDER BY grade_band";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":user_id", $user_id);
    $stmt->execute();
    $grade_results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($grade_results as $row) {
        $grade_distribution[$row['grade_band']] = $row['count'];
    }

    // Recent evaluations
    $query = "SELECT p.*, u.first_name, u.last_name, u.email,
                     at.title as available_title,
                     p.final_grade,
                     (SELECT COUNT(*) FROM comments c WHERE c.project_id = p.project_id AND c.user_id = :user_id) as comment_count
              FROM projects p 
              JOIN users u ON p.student_id = u.user_id 
              LEFT JOIN available_titles at ON p.title_id = at.title_id
              WHERE p.examiner_id = :user_id AND p.examiner_grade > 0
              ORDER BY p.updated_at DESC 
              LIMIT 8";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":user_id", $user_id);
    $stmt->execute();
    $recent_evaluations = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Performance metrics (monthly data)
    $query = "SELECT 
                DATE_FORMAT(updated_at, '%Y-%m') as month,
                COUNT(*) as evaluations,
                AVG(examiner_grade) as avg_grade
              FROM projects 
              WHERE examiner_id = :user_id AND examiner_grade > 0 AND updated_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
              GROUP BY DATE_FORMAT(updated_at, '%Y-%m')
              ORDER BY month DESC
              LIMIT 6";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":user_id", $user_id);
    $stmt->execute();
    $performance_metrics = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Error fetching evaluation reports: " . $e->getMessage());
}

// Calculate grade distribution percentages
$total_graded = array_sum($grade_distribution);
$grade_percentages = [];
foreach ($grade_distribution as $grade => $count) {
    $grade_percentages[$grade] = $total_graded > 0 ? round(($count / $total_graded) * 100, 1) : 0;
}

// Get grade color classes
$grade_colors = [
    'A' => 'success',
    'B' => 'info', 
    'C' => 'warning',
    'D' => 'primary',
    'F' => 'danger'
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Evaluation Reports - DKU Project System</title>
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
            text-align: center;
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

        .stat-card:hover::before {
            transform: scaleX(1);
        }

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

        .grade-badge {
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 700;
            font-size: 0.9rem;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }

        .grade-A { background: linear-gradient(135deg, #28a745, #20c997); color: white; }
        .grade-B { background: linear-gradient(135deg, #17a2b8, #0dcaf0); color: white; }
        .grade-C { background: linear-gradient(135deg, #ffc107, #ffca2c); color: black; }
        .grade-D { background: linear-gradient(135deg, #fd7e14, #ff922b); color: white; }
        .grade-F { background: linear-gradient(135deg, #dc3545, #e35d6a); color: white; }

        .progress {
            height: 12px;
            border-radius: 10px;
            background: rgba(0,0,0,0.1);
            margin-bottom: 10px;
        }

        .progress-bar {
            border-radius: 10px;
            transition: width 1s ease-in-out;
        }

        .metric-item {
            padding: 15px;
            border-radius: 12px;
            background: linear-gradient(135deg, #f8f9ff 0%, #ffffff 100%);
            margin-bottom: 15px;
            border-left: 4px solid var(--primary-blue);
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
        }

        .metric-item:hover {
            transform: translateX(5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }

        .evaluation-item {
            padding: 18px;
            border-radius: 12px;
            background: linear-gradient(135deg, #f8f9ff 0%, #ffffff 100%);
            margin-bottom: 15px;
            border-left: 4px solid var(--primary-blue);
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
        }

        .evaluation-item:hover {
            transform: translateX(5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }

        /* Chart container styles */
        .chart-container {
            background: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            height: 300px;
            position: relative;
        }

        .chart-placeholder {
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100%;
            color: #6c757d;
            font-size: 1.1rem;
            text-align: center;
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
                            <a class="nav-link" href="index.php">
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
                            <a class="nav-link active" href="evaluation_reports.php">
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
                            <h1 class="h2 mb-2">Evaluation Reports & Analytics</h1>
                            <p class="text-muted mb-0">Comprehensive analysis of your evaluation performance and statistics</p>
                            <div class="mt-3">
                                <span class="department-badge">
                                    <i class="fas fa-building me-2"></i><?php echo htmlspecialchars($department); ?> Department
                                </span>
                                <span class="badge bg-info text-dark ms-2">
                                    <i class="fas fa-chart-bar me-1"></i>Analytics Dashboard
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

                <!-- Evaluation Statistics -->
                <div class="row fade-in">
                    <div class="col-xl-2 col-md-4 col-sm-6">
                        <div class="stat-card">
                            <div class="stat-number"><?php echo $evaluation_stats['total_projects']; ?></div>
                            <div class="stat-label">Total Projects</div>
                            <div class="mt-3">
                                <i class="fas fa-project-diagram fa-2x text-primary"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-sm-6">
                        <div class="stat-card">
                            <div class="stat-number"><?php echo $evaluation_stats['graded_projects']; ?></div>
                            <div class="stat-label">Graded Projects</div>
                            <div class="mt-3">
                                <i class="fas fa-check-circle fa-2x text-success"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-sm-6">
                        <div class="stat-card">
                            <div class="stat-number"><?php echo $evaluation_stats['pending_evaluations']; ?></div>
                            <div class="stat-label">Pending Evaluations</div>
                            <div class="mt-3">
                                <i class="fas fa-clock fa-2x text-warning"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-sm-6">
                        <div class="stat-card">
                            <div class="stat-number"><?php echo $evaluation_stats['average_grade']; ?>%</div>
                            <div class="stat-label">Average Grade</div>
                            <div class="mt-3">
                                <i class="fas fa-percentage fa-2x text-info"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-sm-6">
                        <div class="stat-card">
                            <div class="stat-number"><?php echo $evaluation_stats['completion_rate']; ?>%</div>
                            <div class="stat-label">Completion Rate</div>
                            <div class="mt-3">
                                <i class="fas fa-flag-checkered fa-2x text-primary"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-sm-6">
                        <div class="stat-card">
                            <div class="stat-number"><?php echo $total_graded; ?></div>
                            <div class="stat-label">Finalized Grades</div>
                            <div class="mt-3">
                                <i class="fas fa-star fa-2x text-warning"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <!-- Grade Distribution -->
                    <div class="col-lg-6">
                        <div class="dashboard-card fade-in">
                            <div class="card-header">
                                <h5 class="card-title">
                                    <i class="fas fa-chart-pie me-2 text-primary"></i>Grade Distribution
                                </h5>
                                <span class="badge bg-primary"><?php echo $total_graded; ?> Projects</span>
                            </div>
                            <div class="card-body">
                                <?php if ($total_graded > 0): ?>
                                    <?php foreach ($grade_distribution as $grade => $count): 
                                        if ($count > 0):
                                    ?>
                                    <div class="metric-item">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <div class="d-flex align-items-center">
                                                <span class="grade-badge grade-<?php echo $grade; ?> me-3">
                                                    <?php echo $grade; ?>
                                                </span>
                                                <div>
                                                    <div class="fw-bold"><?php echo $count; ?> projects</div>
                                                    <small class="text-muted"><?php echo $grade_percentages[$grade]; ?>% of total</small>
                                                </div>
                                            </div>
                                            <div class="text-end">
                                                <div class="fw-bold text-<?php echo $grade_colors[$grade]; ?>"><?php echo $grade_percentages[$grade]; ?>%</div>
                                            </div>
                                        </div>
                                        <div class="progress">
                                            <div class="progress-bar bg-<?php echo $grade_colors[$grade]; ?>" 
                                                 role="progressbar" 
                                                 style="width: <?php echo $grade_percentages[$grade]; ?>%"
                                                 aria-valuenow="<?php echo $grade_percentages[$grade]; ?>" 
                                                 aria-valuemin="0" 
                                                 aria-valuemax="100">
                                            </div>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="text-center py-4 text-muted">
                                        <i class="fas fa-chart-pie fa-3x mb-3"></i>
                                        <h5>No Grade Data</h5>
                                        <p>No projects have been graded yet.</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Recent Evaluations -->
                        <div class="dashboard-card fade-in">
                            <div class="card-header">
                                <h5 class="card-title">
                                    <i class="fas fa-history me-2 text-info"></i>Recent Evaluations
                                </h5>
                                <a href="evaluate_projects.php" class="btn btn-sm btn-primary">View All</a>
                            </div>
                            <div class="card-body">
                                <?php if (count($recent_evaluations) > 0): ?>
                                    <?php foreach ($recent_evaluations as $evaluation): 
                                        $final_grade = $evaluation['final_grade'];
                                        if ($final_grade >= 90) {
                                            $grade_class = 'grade-A';
                                            $grade_letter = 'A';
                                        } elseif ($final_grade >= 80) {
                                            $grade_class = 'grade-B';
                                            $grade_letter = 'B';
                                        } elseif ($final_grade >= 70) {
                                            $grade_class = 'grade-C';
                                            $grade_letter = 'C';
                                        } elseif ($final_grade >= 60) {
                                            $grade_class = 'grade-D';
                                            $grade_letter = 'D';
                                        } else {
                                            $grade_class = 'grade-F';
                                            $grade_letter = 'F';
                                        }
                                    ?>
                                    <div class="evaluation-item">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <div>
                                                <h6 class="mb-1"><?php echo htmlspecialchars($evaluation['custom_title'] ?: ($evaluation['available_title'] ?? 'No Title')); ?></h6>
                                                <small class="text-muted">
                                                    <?php echo htmlspecialchars($evaluation['first_name'] . ' ' . $evaluation['last_name']); ?>
                                                </small>
                                            </div>
                                            <span class="grade-badge <?php echo $grade_class; ?>">
                                                <?php echo $grade_letter; ?> (<?php echo $final_grade; ?>%)
                                            </span>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <small class="text-muted">
                                                <i class="fas fa-comment me-1"></i>
                                                <?php echo $evaluation['comment_count']; ?> comments
                                            </small>
                                            <small class="text-muted">
                                                <?php echo date('M d, Y', strtotime($evaluation['updated_at'])); ?>
                                            </small>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="text-center py-3 text-muted">
                                        <i class="fas fa-history fa-2x mb-2"></i>
                                        <p>No recent evaluations found</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Performance Metrics & Charts -->
                    <div class="col-lg-6">
                        <!-- Performance Trends -->
                        <div class="dashboard-card fade-in">
                            <div class="card-header">
                                <h5 class="card-title">
                                    <i class="fas fa-chart-line me-2 text-success"></i>Performance Trends (Last 6 Months)
                                </h5>
                                <span class="badge bg-success">Monthly Analysis</span>
                            </div>
                            <div class="card-body">
                                <?php if (count($performance_metrics) > 0): ?>
                                    <?php foreach (array_reverse($performance_metrics) as $metric): ?>
                                    <div class="metric-item">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <div class="fw-bold text-primary">
                                                <?php echo date('F Y', strtotime($metric['month'] . '-01')); ?>
                                            </div>
                                            <div class="text-end">
                                                <span class="badge bg-primary"><?php echo $metric['evaluations']; ?> evaluations</span>
                                            </div>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <small class="text-muted">
                                                Average Grade: <strong><?php echo round($metric['avg_grade'], 2); ?>%</strong>
                                            </small>
                                            <div class="progress" style="width: 60%; height: 8px;">
                                                <div class="progress-bar bg-success" 
                                                     role="progressbar" 
                                                     style="width: <?php echo $metric['avg_grade']; ?>%"
                                                     aria-valuenow="<?php echo $metric['avg_grade']; ?>" 
                                                     aria-valuemin="0" 
                                                     aria-valuemax="100">
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="text-center py-4 text-muted">
                                        <i class="fas fa-chart-line fa-3x mb-3"></i>
                                        <h5>No Performance Data</h5>
                                        <p>Insufficient data for trend analysis.</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Evaluation Insights -->
                        <div class="dashboard-card fade-in">
                            <div class="card-header">
                                <h5 class="card-title">
                                    <i class="fas fa-lightbulb me-2 text-warning"></i>Evaluation Insights
                                </h5>
                                <span class="badge bg-warning">Analysis</span>
                            </div>
                            <div class="card-body">
                                <?php if ($evaluation_stats['total_projects'] > 0): ?>
                                    <div class="metric-item">
                                        <div class="d-flex align-items-center">
                                            <i class="fas fa-tachometer-alt fa-2x text-primary me-3"></i>
                                            <div>
                                                <h6 class="mb-1">Evaluation Efficiency</h6>
                                                <p class="mb-0 text-muted">
                                                    <?php if ($evaluation_stats['completion_rate'] >= 80): ?>
                                                        Excellent! You've completed <?php echo $evaluation_stats['completion_rate']; ?>% of assigned projects.
                                                    <?php elseif ($evaluation_stats['completion_rate'] >= 60): ?>
                                                        Good progress. <?php echo $evaluation_stats['completion_rate']; ?>% of projects evaluated.
                                                    <?php else: ?>
                                                        Keep going! <?php echo $evaluation_stats['pending_evaluations']; ?> projects awaiting evaluation.
                                                    <?php endif; ?>
                                                </p>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="metric-item">
                                        <div class="d-flex align-items-center">
                                            <i class="fas fa-balance-scale fa-2x text-info me-3"></i>
                                            <div>
                                                <h6 class="mb-1">Grading Consistency</h6>
                                                <p class="mb-0 text-muted">
                                                    Average grade of <?php echo $evaluation_stats['average_grade']; ?>% across all evaluations.
                                                    <?php if ($evaluation_stats['average_grade'] >= 75): ?>
                                                        This indicates rigorous but fair assessment standards.
                                                    <?php else: ?>
                                                        Consider reviewing evaluation criteria for consistency.
                                                    <?php endif; ?>
                                                </p>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="metric-item">
                                        <div class="d-flex align-items-center">
                                            <i class="fas fa-chart-bar fa-2x text-success me-3"></i>
                                            <div>
                                                <h6 class="mb-1">Grade Distribution</h6>
                                                <p class="mb-0 text-muted">
                                                    <?php
                                                    $top_grades = $grade_distribution['A'] + $grade_distribution['B'];
                                                    $top_percentage = $total_graded > 0 ? round(($top_grades / $total_graded) * 100, 1) : 0;
                                                    ?>
                                                    <?php echo $top_percentage; ?>% of projects achieved A or B grades.
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center py-3 text-muted">
                                        <i class="fas fa-lightbulb fa-2x mb-2"></i>
                                        <p>No evaluation data available for insights.</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Export Options -->
                        <div class="dashboard-card fade-in">
                            <div class="card-header">
                                <h5 class="card-title">
                                    <i class="fas fa-download me-2 text-primary"></i>Export Reports
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="row g-2">
                                    <div class="col-md-6">
                                        <a href="export_evaluation_report.php?format=pdf" class="btn btn-outline-danger w-100">
                                            <i class="fas fa-file-pdf me-2"></i> PDF Report
                                        </a>
                                    </div>
                                    <div class="col-md-6">
                                        <a href="export_evaluation_report.php?format=excel" class="btn btn-outline-success w-100">
                                            <i class="fas fa-file-excel me-2"></i> Excel Data
                                        </a>
                                    </div>
                                    <div class="col-md-6">
                                        <a href="export_evaluation_report.php?format=csv" class="btn btn-outline-info w-100">
                                            <i class="fas fa-file-csv me-2"></i> CSV Export
                                        </a>
                                    </div>
                                    <div class="col-md-6">
                                        <a href="export_evaluation_report.php?format=summary" class="btn btn-outline-warning w-100">
                                            <i class="fas fa-chart-bar me-2"></i> Summary
                                        </a>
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
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-3">
                                <a href="evaluate_projects.php" class="btn btn-primary w-100 py-3">
                                    <i class="fas fa-search me-2"></i> Evaluate Projects
                                </a>
                            </div>
                            <div class="col-md-3">
                                <a href="assign_grades.php" class="btn btn-success w-100 py-3">
                                    <i class="fas fa-percentage me-2"></i> Assign Grades
                                </a>
                            </div>
                            <div class="col-md-3">
                                <a href="project_comments.php" class="btn btn-info w-100 py-3">
                                    <i class="fas fa-comments me-2"></i> View Comments
                                </a>
                            </div>
                            <div class="col-md-3">
                                <a href="submit_results.php" class="btn btn-warning w-100 py-3">
                                    <i class="fas fa-paper-plane me-2"></i> Submit Results
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Add interactive effects and animations
        document.addEventListener('DOMContentLoaded', function() {
            // Animate progress bars on page load
            const progressBars = document.querySelectorAll('.progress-bar');
            progressBars.forEach(bar => {
                const width = bar.style.width;
                bar.style.width = '0';
                setTimeout(() => {
                    bar.style.transition = 'width 1.5s ease-in-out';
                    bar.style.width = width;
                }, 300);
            });

            // Add hover effects to metric items
            const metricItems = document.querySelectorAll('.metric-item, .evaluation-item');
            metricItems.forEach(item => {
                item.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateX(8px)';
                });
                item.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateX(0)';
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

            // Auto-refresh data every 5 minutes
            setInterval(() => {
                // This would typically make an AJAX call to refresh data
                console.log('Data refresh triggered');
                
                // Visual indicator
                const statCards = document.querySelectorAll('.stat-card');
                statCards.forEach(card => {
                    card.classList.add('pulse');
                    setTimeout(() => {
                        card.classList.remove('pulse');
                    }, 1000);
                });
            }, 300000); // 5 minutes
        });

        // Print report function
        function printReport() {
            window.print();
        }

        // Export data function (placeholder)
        function exportData(format) {
            alert(`Exporting data in ${format} format...`);
            // In a real implementation, this would make an AJAX call to generate the export
        }
    </script>
</body>
</html>