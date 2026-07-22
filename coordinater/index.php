<?php
require_once '../config/config.php';
checkRole(['coordinator']);

// Ensure session is started and variables are set
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

$user_id = $_SESSION['user_id'] ?? 0;
$department = $_SESSION['department'] ?? 'Unknown Department';
$first_name = $_SESSION['first_name'] ?? 'User';
$last_name = $_SESSION['last_name'] ?? '';

// Get coordinator statistics
$stats = [];
$queries = [
    'pending_titles' => "SELECT COUNT(*) as count FROM projects WHERE status = 'title_submitted'",
    'assigned_projects' => "SELECT COUNT(*) as count FROM projects WHERE coordinator_id = :user_id",
    'awaiting_review' => "SELECT COUNT(*) as count FROM projects WHERE status = 'under_review'",
    'completed_this_month' => "SELECT COUNT(*) as count FROM projects WHERE status = 'completed' AND MONTH(created_at) = MONTH(CURRENT_DATE())",
    'total_students' => "SELECT COUNT(*) as count FROM users WHERE role = 'student' AND department = :department",
    'active_advisors' => "SELECT COUNT(*) as count FROM users WHERE role = 'advisor' AND department = :department AND status = 'active'"
];

foreach ($queries as $key => $query) {
    try {
        $stmt = $db->prepare($query);
        if (strpos($query, ':user_id') !== false) {
            $stmt->bindParam(":user_id", $user_id);
        }
        if (strpos($query, ':department') !== false) {
            $stmt->bindParam(":department", $department);
        }
        $stmt->execute();
        $stats[$key] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    } catch (PDOException $e) {
        $stats[$key] = 0;
    }
}

// Get pending titles for approval
try {
    $pending_query = "SELECT p.*, u.first_name, u.last_name, u.username, at.title as available_title
                      FROM projects p 
                      JOIN users u ON p.student_id = u.user_id 
                      LEFT JOIN available_titles at ON p.title_id = at.title_id
                      WHERE p.status = 'title_submitted' 
                      ORDER BY p.created_at DESC LIMIT 5";
    $pending_stmt = $db->prepare($pending_query);
    $pending_stmt->execute();
    $pending_titles = $pending_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $pending_titles = [];
}

// Get recent project submissions
try {
    $recent_query = "SELECT p.*, u.first_name, u.last_name, at.title as available_title
                     FROM projects p 
                     JOIN users u ON p.student_id = u.user_id 
                     LEFT JOIN available_titles at ON p.title_id = at.title_id
                     ORDER BY p.created_at DESC LIMIT 6";
    $recent_stmt = $db->prepare($recent_query);
    $recent_stmt->execute();
    $recent_projects = $recent_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $recent_projects = [];
}

// Get recent notifications
$notifications = [];
try {
    $query = "SELECT * FROM notifications 
              WHERE receiver_id = :user_id 
              ORDER BY created_at DESC 
              LIMIT 6";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":user_id", $user_id);
    $stmt->execute();
    $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching notifications: " . $e->getMessage());
}

// Get upcoming deadlines
$upcoming_deadlines = [];
try {
    $query = "SELECT * FROM schedules 
              WHERE department = :department
              AND start_date >= NOW() 
              ORDER BY start_date ASC 
              LIMIT 4";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":department", $department);
    $stmt->execute();
    $upcoming_deadlines = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching deadlines: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Coordinator Dashboard - DKU Project System</title>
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

        .notification-item {
            padding: 18px 0;
            border-bottom: 1px solid #f0f0f0;
            transition: all 0.3s ease;
        }

        .notification-item:hover {
            background: linear-gradient(90deg, rgba(232, 234, 246, 0.4) 0%, transparent 100%);
            border-radius: 12px;
            padding-left: 15px;
            padding-right: 15px;
            transform: translateX(5px);
        }

        .notification-item:last-child {
            border-bottom: none;
        }

        .notification-text {
            font-size: 0.9rem;
            margin-bottom: 8px;
            line-height: 1.5;
        }

        .notification-meta {
            font-size: 0.8rem;
            color: #6c757d;
            font-weight: 500;
        }

        .deadline-item {
            padding: 18px 0;
            border-bottom: 1px solid #f0f0f0;
            transition: all 0.3s ease;
        }

        .deadline-item:hover {
            background: linear-gradient(90deg, rgba(232, 234, 246, 0.4) 0%, transparent 100%);
            border-radius: 12px;
            padding-left: 15px;
            padding-right: 15px;
            transform: translateX(5px);
        }

        .deadline-item:last-child {
            border-bottom: none;
        }

        .deadline-title {
            font-weight: 700;
            margin-bottom: 8px;
            color: var(--primary-blue);
            font-size: 1rem;
        }

        .deadline-meta {
            font-size: 0.9rem;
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
                        <p class="text-light mb-0">Coordinator</p>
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
                            <a class="nav-link" href="assign_advisors.php">
                                <i class="fas fa-user-check"></i> Assign Advisors
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="create_schedule.php">
                                <i class="fas fa-calendar-alt"></i> Create Schedule
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="create_title.php">
                                <i class="fas fa-plus-circle"></i> Create Title
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="manage_titles.php">
                                <i class="fas fa-edit"></i> Manage Titles
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="manage_pro_rease.php">
                                <i class="fas fa-tasks"></i> Manage Projects
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="manage_commint.php">
                                <i class="fas fa-users"></i> Manage Committee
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
                            <h1 class="h2 mb-2">Coordinator Dashboard</h1>
                            <p class="text-muted mb-0">Welcome back, <?php echo htmlspecialchars($first_name . ' ' . $last_name); ?>! Ready to manage your department?</p>
                            <div class="mt-3">
                                <span class="department-badge">
                                    <i class="fas fa-building me-2"></i><?php echo htmlspecialchars($department); ?> Department
                                </span>
                                <span class="badge bg-light text-dark ms-2">
                                    <i class="fas fa-calendar me-1"></i><?php echo date('F j, Y'); ?>
                                </span>
                            </div>
                        </div>
                        <div class="col-md-4 text-end">
                            <div class="d-flex align-items-center justify-content-end">
                                <div class="me-3 text-end">
                                    <small class="text-muted">Last login:</small>
                                    <div class="fw-bold"><?php echo date('M j, Y g:i A'); ?></div>
                                    <small class="text-muted">Coordinator since <?php echo date('M Y', strtotime('-1 year')); ?></small>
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
                        <div class="stat-card warning">
                            <div class="stat-number"><?php echo $stats['pending_titles']; ?></div>
                            <div class="stat-label">Pending Titles</div>
                            <div class="stat-icon">
                                <i class="fas fa-clock"></i>
                            </div>
                        </div>
                    </div>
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
                        <div class="stat-card info">
                            <div class="stat-number"><?php echo $stats['awaiting_review']; ?></div>
                            <div class="stat-label">Awaiting Review</div>
                            <div class="stat-icon">
                                <i class="fas fa-search"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-sm-6">
                        <div class="stat-card success">
                            <div class="stat-number"><?php echo $stats['completed_this_month']; ?></div>
                            <div class="stat-label">Completed This Month</div>
                            <div class="stat-icon">
                                <i class="fas fa-check-circle"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-sm-6">
                        <div class="stat-card secondary">
                            <div class="stat-number"><?php echo $stats['total_students']; ?></div>
                            <div class="stat-label">Total Students</div>
                            <div class="stat-icon">
                                <i class="fas fa-user-graduate"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-sm-6">
                        <div class="stat-card danger">
                            <div class="stat-number"><?php echo $stats['active_advisors']; ?></div>
                            <div class="stat-label">Active Advisors</div>
                            <div class="stat-icon">
                                <i class="fas fa-chalkboard-teacher"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <!-- Pending Title Approvals -->
                    <div class="col-lg-6">
                        <div class="dashboard-card fade-in">
                            <div class="card-header">
                                <h5 class="card-title">
                                    <i class="fas fa-edit me-2 text-warning"></i>Pending Title Approvals
                                </h5>
                                <div>
                                    <a href="manage_titles.php" class="btn btn-sm btn-primary">Manage All</a>
                                </div>
                            </div>
                            <div class="card-body">
                                <?php if (count($pending_titles) > 0): ?>
                                    <?php foreach ($pending_titles as $project): ?>
                                    <div class="project-item">
                                        <div class="project-title">
                                            <?php echo htmlspecialchars($project['custom_title'] ?: $project['available_title']); ?>
                                        </div>
                                        <div class="project-meta">
                                            <strong><?php echo $project['first_name'] . ' ' . $project['last_name']; ?></strong> • 
                                            <span class="badge bg-<?php echo $project['project_type'] == 'project' ? 'primary' : 'info'; ?> status-badge">
                                                <?php echo ucfirst($project['project_type']); ?>
                                            </span> • 
                                            <?php echo date('M d, Y', strtotime($project['created_at'])); ?>
                                        </div>
                                        <?php if ($project['description']): ?>
                                            <div class="notification-text mt-2">
                                                <?php echo htmlspecialchars(substr($project['description'], 0, 100)); ?>...
                                            </div>
                                        <?php endif; ?>
                                        <div class="mt-3">
                                            <a href="manage_titles.php?action=approve&id=<?php echo $project['project_id']; ?>" 
                                               class="btn btn-sm btn-success">
                                                <i class="fas fa-check me-1"></i> Approve
                                            </a>
                                            <a href="manage_titles.php?action=reject&id=<?php echo $project['project_id']; ?>" 
                                               class="btn btn-sm btn-danger ms-2">
                                                <i class="fas fa-times me-1"></i> Reject
                                            </a>
                                            <a href="manage_titles.php?action=view&id=<?php echo $project['project_id']; ?>" 
                                               class="btn btn-sm btn-primary ms-2">
                                                <i class="fas fa-eye me-1"></i> View Details
                                            </a>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="text-center py-4 text-muted">
                                        <i class="fas fa-check-circle fa-3x mb-3"></i>
                                        <h5>No Pending Title Approvals</h5>
                                        <p>All titles have been reviewed and processed</p>
                                        <a href="create_title.php" class="btn btn-primary mt-2">
                                            <i class="fas fa-plus me-2"></i>Create New Title
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Project Submissions & Notifications -->
                    <div class="col-lg-6">
                        <!-- Recent Project Submissions -->
                        <div class="dashboard-card fade-in">
                            <div class="card-header">
                                <h5 class="card-title">
                                    <i class="fas fa-project-diagram me-2 text-primary"></i>Recent Project Submissions
                                </h5>
                                <a href="manage_pro_rease.php" class="btn btn-sm btn-primary">View All</a>
                            </div>
                            <div class="card-body">
                                <?php if (count($recent_projects) > 0): ?>
                                    <?php foreach ($recent_projects as $project): 
                                        $status_class = [
                                            'draft' => 'secondary',
                                            'title_submitted' => 'warning',
                                            'title_approved' => 'info',
                                            'concept_submitted' => 'primary',
                                            'in_progress' => 'primary',
                                            'under_review' => 'warning',
                                            'completed' => 'success',
                                            'archived' => 'secondary'
                                        ][$project['status']] ?? 'secondary';
                                    ?>
                                    <div class="project-item">
                                        <div class="project-title">
                                            <?php echo htmlspecialchars($project['custom_title'] ?: $project['available_title']); ?>
                                        </div>
                                        <div class="project-meta">
                                            <strong><?php echo $project['first_name'] . ' ' . $project['last_name']; ?></strong> • 
                                            <span class="badge bg-<?php echo $status_class; ?> status-badge">
                                                <?php echo ucfirst(str_replace('_', ' ', $project['status'])); ?>
                                            </span> • 
                                            <?php echo date('M d, Y', strtotime($project['created_at'])); ?>
                                        </div>
                                        <div class="mt-2">
                                            <a href="manage_pro_rease.php?action=view&id=<?php echo $project['project_id']; ?>" 
                                               class="btn btn-sm btn-primary">
                                                <i class="fas fa-eye me-1"></i> View Details
                                            </a>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="text-center py-3 text-muted">
                                        <i class="fas fa-folder-open fa-2x mb-2"></i>
                                        <p>No recent project submissions</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Upcoming Deadlines -->
                        <div class="dashboard-card fade-in mt-4">
                            <div class="card-header">
                                <h5 class="card-title">
                                    <i class="fas fa-calendar-alt me-2 text-warning"></i>Upcoming Deadlines
                                </h5>
                                <a href="create_schedule.php" class="btn btn-sm btn-primary">Manage Calendar</a>
                            </div>
                            <div class="card-body">
                                <?php if (count($upcoming_deadlines) > 0): ?>
                                    <?php foreach ($upcoming_deadlines as $deadline): 
                                        $days_left = floor((strtotime($deadline['start_date']) - time()) / (60 * 60 * 24));
                                        $is_urgent = $days_left <= 3;
                                    ?>
                                    <div class="deadline-item">
                                        <div class="deadline-title">
                                            <?php echo htmlspecialchars($deadline['event_title']); ?>
                                        </div>
                                        <div class="deadline-meta">
                                            <i class="fas fa-clock me-1"></i>
                                            <?php echo date('M d, Y g:i A', strtotime($deadline['start_date'])); ?>
                                            <br>
                                            <span class="<?php echo $is_urgent ? 'text-danger' : 'text-warning'; ?>">
                                                <i class="fas fa-exclamation-circle me-1"></i>
                                                <?php echo $days_left == 0 ? 'Due Today' : ($days_left == 1 ? 'Due Tomorrow' : $days_left . ' days left'); ?>
                                            </span>
                                        </div>
                                        <?php if ($deadline['description']): ?>
                                            <div class="notification-text mt-2">
                                                <?php echo htmlspecialchars($deadline['description']); ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="text-center py-3 text-muted">
                                        <i class="fas fa-calendar fa-2x mb-2"></i>
                                        <p>No upcoming deadlines</p>
                                    </div>
                                <?php endif; ?>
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
                        <span class="badge bg-primary"><?php echo $stats['pending_titles']; ?> Pending</span>
                    </div>
                    <div class="card-body">
                        <div class="quick-actions">
                            <a href="assign_advisors.php" class="action-card">
                                <div class="action-icon">
                                    <i class="fas fa-user-check"></i>
                                </div>
                                <div class="action-title">Assign Advisors</div>
                                <div class="action-desc">Assign advisors to student projects</div>
                            </a>
                            
                            <a href="create_schedule.php" class="action-card">
                                <div class="action-icon">
                                    <i class="fas fa-calendar-alt"></i>
                                </div>
                                <div class="action-title">Create Schedule</div>
                                <div class="action-desc">Set project deadlines and milestones</div>
                            </a>
                            
                            <a href="create_title.php" class="action-card">
                                <div class="action-icon">
                                    <i class="fas fa-plus-circle"></i>
                                </div>
                                <div class="action-title">Create Title</div>
                                <div class="action-desc">Add new project/research titles</div>
                            </a>
                            
                            <a href="manage_titles.php" class="action-card">
                                <div class="action-icon">
                                    <i class="fas fa-edit"></i>
                                </div>
                                <div class="action-title">Manage Titles</div>
                                <div class="action-desc">Review and approve project titles</div>
                            </a>
                            
                            <a href="manage_pro_rease.php" class="action-card">
                                <div class="action-icon">
                                    <i class="fas fa-tasks"></i>
                                </div>
                                <div class="action-title">Manage Projects</div>
                                <div class="action-desc">Oversee all projects and research</div>
                            </a>
                            
                            <a href="manage_commint.php" class="action-card">
                                <div class="action-icon">
                                    <i class="fas fa-users"></i>
                                </div>
                                <div class="action-title">Manage Committee</div>
                                <div class="action-desc">Coordinate committee members</div>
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
            const interactiveElements = document.querySelectorAll('.action-card, .btn, .nav-link, .project-item, .notification-item, .deadline-item');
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
                const timeElements = document.querySelectorAll('.notification-meta');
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

<?php
// Helper function to format time
function time_elapsed_string($datetime, $full = false) {
    $now = new DateTime;
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);

    $diff->w = floor($diff->d / 7);
    $diff->d -= $diff->w * 7;

    $string = array(
        'y' => 'year',
        'm' => 'month',
        'w' => 'week',
        'd' => 'day',
        'h' => 'hour',
        'i' => 'minute',
        's' => 'second',
    );
    foreach ($string as $k => &$v) {
        if ($diff->$k) {
            $v = $diff->$k . ' ' . $v . ($diff->$k > 1 ? 's' : '');
        } else {
            unset($string[$k]);
        }
    }

    if (!$full) $string = array_slice($string, 0, 1);
    return $string ? implode(', ', $string) . ' ago' : 'just now';
}
?>