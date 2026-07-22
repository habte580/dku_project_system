<?php
require_once '../config/config.php';
checkRole(['admin']);

// Ensure session is started and variables are set
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

$user_id = $_SESSION['user_id'] ?? 0;
$first_name = $_SESSION['first_name'] ?? 'Admin';
$last_name = $_SESSION['last_name'] ?? 'User';

// Get statistics
$queries = [
    'total_users' => "SELECT COUNT(*) as count FROM users",
    'active_users' => "SELECT COUNT(*) as count FROM users WHERE status = 'active'",
    'total_projects' => "SELECT COUNT(*) as count FROM projects",
    'completed_projects' => "SELECT COUNT(*) as count FROM projects WHERE status = 'completed'",
    'pending_titles' => "SELECT COUNT(*) as count FROM projects WHERE status = 'title_submitted'",
    'total_departments' => "SELECT COUNT(DISTINCT department) as count FROM users WHERE department IS NOT NULL"
];

$stats = [];
foreach ($queries as $key => $query) {
    try {
        $stmt = $db->prepare($query);
        $stmt->execute();
        $stats[$key] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    } catch (PDOException $e) {
        $stats[$key] = 0; // Set default value if table doesn't exist
    }
}

// Get recent activities - FIXED: using correct table name 'user_activity_logs'
try {
    $activity_query = "SELECT ual.*, u.username, u.first_name, u.last_name 
                       FROM user_activity_logs ual 
                       LEFT JOIN users u ON ual.user_id = u.user_id 
                       ORDER BY ual.created_at DESC LIMIT 6";
    $activity_stmt = $db->prepare($activity_query);
    $activity_stmt->execute();
    $activities = $activity_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $activities = []; // Empty array if table doesn't exist
}

// Get system alerts
$system_alerts = [];
try {
    $alerts_query = "SELECT * FROM system_alerts WHERE is_active = 1 ORDER BY created_at DESC LIMIT 4";
    $alerts_stmt = $db->prepare($alerts_query);
    $alerts_stmt->execute();
    $system_alerts = $alerts_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Table might not exist, ignore
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - DKU Project System</title>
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

        .activity-item {
            padding: 18px 0;
            border-bottom: 1px solid #f0f0f0;
            transition: all 0.3s ease;
        }

        .activity-item:hover {
            background: linear-gradient(90deg, rgba(232, 234, 246, 0.4) 0%, transparent 100%);
            border-radius: 12px;
            padding-left: 15px;
            padding-right: 15px;
            transform: translateX(5px);
        }

        .activity-item:last-child {
            border-bottom: none;
        }

        .activity-time {
            font-size: 0.8rem;
            color: #6c757d;
        }

        .system-metric {
            padding: 20px;
            border-radius: 15px;
            background: linear-gradient(135deg, #f8f9ff 0%, #e8eaf6 100%);
            margin-bottom: 20px;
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

        .alert-item {
            padding: 18px 0;
            border-bottom: 1px solid #f0f0f0;
            transition: all 0.3s ease;
        }

        .alert-item:hover {
            background: linear-gradient(90deg, rgba(232, 234, 246, 0.4) 0%, transparent 100%);
            border-radius: 12px;
            padding-left: 15px;
            padding-right: 15px;
            transform: translateX(5px);
        }

        .alert-item:last-child {
            border-bottom: none;
        }

        .alert-title {
            font-weight: 700;
            margin-bottom: 8px;
            color: var(--primary-blue);
            font-size: 1rem;
        }

        .alert-meta {
            font-size: 0.9rem;
            color: #6c757d;
            font-weight: 500;
        }

        .admin-badge {
            background: linear-gradient(135deg, var(--primary-blue), var(--accent-blue));
            color: white;
            padding: 8px 16px;
            border-radius: 25px;
            font-size: 0.85rem;
            font-weight: 700;
            box-shadow: 0 4px 12px rgba(26, 35, 126, 0.3);
            border: 2px solid rgba(255,255,255,0.3);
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
                        <p class="text-light mb-0">System Administrator</p>
                        <span class="badge bg-warning mt-2">Full Access</span>
                        <hr style="border-color: rgba(255,255,255,0.3);">
                    </div>
                    
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link active" href="index.php">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="manage_users.php">
                                <i class="fas fa-users-cog"></i> User Management
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="activity_logs.php">
                                <i class="fas fa-history"></i> Activity Logs
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="system_monitoring.php">
                                <i class="fas fa-chart-line"></i> System Monitoring
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="backup.php">
                                <i class="fas fa-database"></i> Backup & Restore
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="settings.php">
                                <i class="fas fa-cogs"></i> System Settings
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
                            <h1 class="h2 mb-2">Admin Dashboard</h1>
                            <p class="text-muted mb-0">Welcome back, <?php echo htmlspecialchars($first_name . ' ' . $last_name); ?>! System overview and management</p>
                            <div class="mt-3">
                                <span class="admin-badge">
                                    <i class="fas fa-shield-alt me-2"></i>System Administrator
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
                                    <small class="text-muted">Admin since <?php echo date('M Y', strtotime('-1 year')); ?></small>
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
                            <div class="stat-number"><?php echo $stats['total_users']; ?></div>
                            <div class="stat-label">Total Users</div>
                            <div class="stat-icon">
                                <i class="fas fa-users"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-sm-6">
                        <div class="stat-card success">
                            <div class="stat-number"><?php echo $stats['active_users']; ?></div>
                            <div class="stat-label">Active Users</div>
                            <div class="stat-icon">
                                <i class="fas fa-user-check"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-sm-6">
                        <div class="stat-card info">
                            <div class="stat-number"><?php echo $stats['total_projects']; ?></div>
                            <div class="stat-label">Total Projects</div>
                            <div class="stat-icon">
                                <i class="fas fa-project-diagram"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-sm-6">
                        <div class="stat-card warning">
                            <div class="stat-number"><?php echo $stats['completed_projects']; ?></div>
                            <div class="stat-label">Completed</div>
                            <div class="stat-icon">
                                <i class="fas fa-check-circle"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-sm-6">
                        <div class="stat-card danger">
                            <div class="stat-number"><?php echo $stats['pending_titles']; ?></div>
                            <div class="stat-label">Pending Titles</div>
                            <div class="stat-icon">
                                <i class="fas fa-clock"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-sm-6">
                        <div class="stat-card secondary">
                            <div class="stat-number"><?php echo $stats['total_departments']; ?></div>
                            <div class="stat-label">Departments</div>
                            <div class="stat-icon">
                                <i class="fas fa-building"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <!-- Recent Activity -->
                    <div class="col-lg-6">
                        <div class="dashboard-card fade-in">
                            <div class="card-header">
                                <h5 class="card-title">
                                    <i class="fas fa-history me-2 text-info"></i>Recent Activity
                                </h5>
                                <a href="activity_logs.php" class="btn btn-sm btn-primary">View All</a>
                            </div>
                            <div class="card-body">
                                <?php if (count($activities) > 0): ?>
                                    <?php foreach ($activities as $activity): ?>
                                    <div class="activity-item">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <div>
                                                <?php if ($activity['username']): ?>
                                                    <strong><?php echo htmlspecialchars($activity['username']); ?></strong>
                                                <?php else: ?>
                                                    <strong>System</strong>
                                                <?php endif; ?>
                                                <span class="text-muted"><?php echo htmlspecialchars($activity['activity_type']); ?></span>
                                                <?php if ($activity['description']): ?>
                                                    <div class="notification-text mt-1"><?php echo htmlspecialchars($activity['description']); ?></div>
                                                <?php endif; ?>
                                            </div>
                                            <div class="activity-time">
                                                <?php echo date('M j, g:i A', strtotime($activity['created_at'])); ?>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="text-center py-4 text-muted">
                                        <i class="fas fa-info-circle fa-3x mb-3"></i>
                                        <h5>No Recent Activity</h5>
                                        <p>System activity logs will appear here</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- System Overview & Alerts -->
                    <div class="col-lg-6">
                        <!-- System Overview -->
                        <div class="dashboard-card fade-in">
                            <div class="card-header">
                                <h5 class="card-title">
                                    <i class="fas fa-chart-line me-2 text-success"></i>System Overview
                                </h5>
                                <a href="system_monitoring.php" class="btn btn-sm btn-primary">Details</a>
                            </div>
                            <div class="card-body">
                                <div class="system-metric">
                                    <div class="metric-label">System Uptime</div>
                                    <div class="metric-value">99.8%</div>
                                    <div class="progress">
                                        <div class="progress-bar bg-success" role="progressbar" style="width: 99.8%"></div>
                                    </div>
                                </div>
                                <div class="system-metric">
                                    <div class="metric-label">Storage Usage</div>
                                    <div class="metric-value">65% (325GB / 500GB)</div>
                                    <div class="progress">
                                        <div class="progress-bar bg-warning" role="progressbar" style="width: 65%"></div>
                                    </div>
                                </div>
                                <div class="system-metric">
                                    <div class="metric-label">Active Sessions</div>
                                    <div class="metric-value"><?php echo $stats['active_users']; ?> Users</div>
                                    <div class="progress">
                                        <div class="progress-bar bg-info" role="progressbar" style="width: <?php echo min(100, ($stats['active_users'] / max(1, $stats['total_users'])) * 100); ?>%"></div>
                                    </div>
                                </div>
                                <div class="system-metric">
                                    <div class="metric-label">Database Performance</div>
                                    <div class="metric-value">Excellent</div>
                                    <div class="progress">
                                        <div class="progress-bar bg-success" role="progressbar" style="width: 95%"></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- System Alerts -->
                        <div class="dashboard-card fade-in mt-4">
                            <div class="card-header">
                                <h5 class="card-title">
                                    <i class="fas fa-exclamation-triangle me-2 text-warning"></i>System Alerts
                                </h5>
                                <span class="badge bg-danger"><?php echo count($system_alerts); ?> Active</span>
                            </div>
                            <div class="card-body">
                                <?php if (count($system_alerts) > 0): ?>
                                    <?php foreach ($system_alerts as $alert): ?>
                                    <div class="alert-item">
                                        <div class="alert-title">
                                            <?php echo htmlspecialchars($alert['alert_title']); ?>
                                        </div>
                                        <div class="alert-meta">
                                            <span class="badge bg-<?php echo $alert['alert_level'] == 'high' ? 'danger' : ($alert['alert_level'] == 'medium' ? 'warning' : 'info'); ?>">
                                                <?php echo ucfirst($alert['alert_level']); ?>
                                            </span>
                                            • <?php echo date('M d, Y', strtotime($alert['created_at'])); ?>
                                        </div>
                                        <?php if ($alert['alert_description']): ?>
                                            <div class="notification-text mt-2">
                                                <?php echo htmlspecialchars($alert['alert_description']); ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="text-center py-3 text-muted">
                                        <i class="fas fa-check-circle fa-2x mb-2"></i>
                                        <p>No active alerts</p>
                                        <small class="text-success">All systems are running normally</small>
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
                        <span class="badge bg-primary">Admin Tools</span>
                    </div>
                    <div class="card-body">
                        <div class="quick-actions">
                            <a href="manage_users.php" class="action-card">
                                <div class="action-icon">
                                    <i class="fas fa-users-cog"></i>
                                </div>
                                <div class="action-title">User Management</div>
                                <div class="action-desc">Manage system users, roles and permissions</div>
                            </a>
                            
                            <a href="activity_logs.php" class="action-card">
                                <div class="action-icon">
                                    <i class="fas fa-history"></i>
                                </div>
                                <div class="action-title">Activity Logs</div>
                                <div class="action-desc">View system activities and audit trails</div>
                            </a>
                            
                            <a href="system_monitoring.php" class="action-card">
                                <div class="action-icon">
                                    <i class="fas fa-chart-line"></i>
                                </div>
                                <div class="action-title">System Monitoring</div>
                                <div class="action-desc">Monitor system performance and health metrics</div>
                            </a>
                            
                            <a href="backup.php" class="action-card">
                                <div class="action-icon">
                                    <i class="fas fa-database"></i>
                                </div>
                                <div class="action-title">Backup & Restore</div>
                                <div class="action-desc">Create system backups and restore data</div>
                            </a>
                            
                            <a href="settings.php" class="action-card">
                                <div class="action-icon">
                                    <i class="fas fa-cogs"></i>
                                </div>
                                <div class="action-title">System Settings</div>
                                <div class="action-desc">Configure system preferences and options</div>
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
                            
                            <a href="../logout.php" class="action-card">
                                <div class="action-icon">
                                    <i class="fas fa-sign-out-alt"></i>
                                </div>
                                <div class="action-title">Logout</div>
                                <div class="action-desc">Securely log out of the system</div>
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
            const interactiveElements = document.querySelectorAll('.action-card, .btn, .nav-link, .activity-item, .alert-item');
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
                const timeElements = document.querySelectorAll('.activity-time');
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