<?php
require_once '../config/config.php';
checkRole(['admin']);

// Get system statistics
$stats = [];
$queries = [
    'total_users' => "SELECT COUNT(*) as count FROM users",
    'active_users' => "SELECT COUNT(*) as count FROM users WHERE status = 'active'",
    'total_projects' => "SELECT COUNT(*) as count FROM projects",
    'completed_projects' => "SELECT COUNT(*) as count FROM projects WHERE status = 'completed'",
    'pending_titles' => "SELECT COUNT(*) as count FROM projects WHERE status = 'title_submitted'",
    'today_logins' => "SELECT COUNT(*) as count FROM user_activity_logs WHERE activity_type = 'login' AND DATE(created_at) = CURDATE()"
];

foreach ($queries as $key => $query) {
    try {
        $stmt = $db->prepare($query);
        $stmt->execute();
        $stats[$key] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    } catch (PDOException $e) {
        $stats[$key] = 0;
    }
}

// Get recent activities
try {
    $query = "SELECT l.*, u.first_name, u.last_name, u.role 
              FROM user_activity_logs l 
              JOIN users u ON l.user_id = u.user_id 
              ORDER BY l.created_at DESC 
              LIMIT 50";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $activities = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $activities = [];
}

// Get system usage by role
try {
    $query = "SELECT role, COUNT(*) as count FROM users WHERE status = 'active' GROUP BY role";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $role_distribution = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $role_distribution = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Monitoring - DKU Project System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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

        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            transition: transform 0.3s, box-shadow 0.3s;
            border-top: 4px solid;
            text-align: center;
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

        .stat-card.dark {
            border-top-color: #343a40;
        }

        .stat-card.secondary {
            border-top-color: #6c757d;
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .stat-label {
            color: #6c757d;
            font-size: 0.9rem;
            font-weight: 500;
        }

        .stat-icon {
            font-size: 2.5rem;
            opacity: 0.7;
            margin-bottom: 15px;
        }

        .dashboard-card {
            background: white;
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        }

        .dashboard-card .card-header {
            background: transparent;
            border-bottom: 1px solid #eaeaea;
            padding: 15px 0;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .dashboard-card .card-title {
            font-weight: 600;
            color: var(--primary-blue);
            margin: 0;
            font-size: 1.25rem;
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

        .table-responsive {
            border-radius: 10px;
            overflow: hidden;
        }

        .table {
            margin-bottom: 0;
        }

        .table thead th {
            background: var(--light-blue);
            border-bottom: 2px solid var(--primary-blue);
            color: var(--primary-blue);
            font-weight: 600;
            padding: 15px;
        }

        .table tbody td {
            padding: 15px;
            vertical-align: middle;
        }

        .table tbody tr {
            transition: all 0.3s;
        }

        .table tbody tr:hover {
            background-color: #f8f9fa;
            transform: translateX(5px);
        }

        .badge {
            font-size: 0.75rem;
            padding: 6px 12px;
            border-radius: 20px;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-blue), var(--accent-blue));
            border: none;
            border-radius: 8px;
            padding: 10px 20px;
            font-weight: 500;
            transition: all 0.3s;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(26, 35, 126, 0.3);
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

        .chart-container {
            position: relative;
            height: 300px;
            width: 100%;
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
                        <h4><i class="fas fa-graduation-cap me-2"></i>DKU Admin</h4>
                        <hr style="border-color: rgba(255,255,255,0.2);">
                    </div>
                    
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link" href="index.php">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="manage_users.php">
                                <i class="fas fa-users"></i> User Management
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="activity_logs.php">
                                <i class="fas fa-history"></i> Activity Logs
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="system_monitoring.php">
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
                            <h1 class="h3 mb-1">System Monitoring</h1>
                            <p class="text-muted mb-0">Real-time system performance and activity monitoring</p>
                        </div>
                        <div class="col-md-4 text-end">
                            <div class="d-flex align-items-center justify-content-end">
                                <div class="me-3">
                                    <small class="text-muted">System Status:</small>
                                    <div class="badge bg-success">Online</div>
                                </div>
                                <div class="user-avatar">
                                    <?php echo strtoupper(substr($_SESSION['first_name'], 0, 1) . substr($_SESSION['last_name'], 0, 1)); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- System Statistics -->
                <div class="row">
                    <div class="col-md-2">
                        <div class="stat-card primary">
                            <div class="stat-icon text-primary">
                                <i class="fas fa-users"></i>
                            </div>
                            <div class="stat-number"><?php echo $stats['total_users']; ?></div>
                            <div class="stat-label">Total Users</div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="stat-card success">
                            <div class="stat-icon text-success">
                                <i class="fas fa-user-check"></i>
                            </div>
                            <div class="stat-number"><?php echo $stats['active_users']; ?></div>
                            <div class="stat-label">Active Users</div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="stat-card info">
                            <div class="stat-icon text-info">
                                <i class="fas fa-project-diagram"></i>
                            </div>
                            <div class="stat-number"><?php echo $stats['total_projects']; ?></div>
                            <div class="stat-label">Total Projects</div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="stat-card warning">
                            <div class="stat-icon text-warning">
                                <i class="fas fa-tasks"></i>
                            </div>
                            <div class="stat-number"><?php echo $stats['pending_titles']; ?></div>
                            <div class="stat-label">Pending Titles</div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="stat-card dark">
                            <div class="stat-icon text-dark">
                                <i class="fas fa-sign-in-alt"></i>
                            </div>
                            <div class="stat-number"><?php echo $stats['today_logins']; ?></div>
                            <div class="stat-label">Today Logins</div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="stat-card secondary">
                            <div class="stat-icon text-secondary">
                                <i class="fas fa-database"></i>
                            </div>
                            <div class="stat-number">Online</div>
                            <div class="stat-label">Database</div>
                        </div>
                    </div>
                </div>

                <!-- Charts Row -->
                <div class="row">
                    <div class="col-md-6">
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h5 class="card-title">
                                    <i class="fas fa-chart-pie me-2"></i>User Distribution by Role
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="chart-container">
                                    <canvas id="roleChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h5 class="card-title">
                                    <i class="fas fa-chart-bar me-2"></i>Project Status Distribution
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="chart-container">
                                    <canvas id="projectChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Activities -->
                <div class="dashboard-card">
                    <div class="card-header">
                        <h5 class="card-title">
                            <i class="fas fa-history me-2"></i>Recent System Activities
                        </h5>
                        <span class="badge bg-primary">
                            <i class="fas fa-database me-1"></i>
                            <?php 
                            try {
                                $total_stmt = $db->prepare("SELECT COUNT(*) as total FROM user_activity_logs");
                                $total_stmt->execute();
                                echo $total_stmt->fetch(PDO::FETCH_ASSOC)['total'] . ' Total Logs';
                            } catch (PDOException $e) {
                                echo '0 Total Logs';
                            }
                            ?>
                        </span>
                    </div>
                    <div class="card-body">
                        <?php if (count($activities) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-striped table-hover">
                                    <thead>
                                        <tr>
                                            <th>Time</th>
                                            <th>User</th>
                                            <th>Role</th>
                                            <th>Activity</th>
                                            <th>IP Address</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($activities as $activity): ?>
                                        <tr>
                                            <td>
                                                <small><?php echo date('M d, H:i', strtotime($activity['created_at'])); ?></small>
                                            </td>
                                            <td>
                                                <strong><?php echo $activity['first_name'] . ' ' . $activity['last_name']; ?></strong>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?php 
                                                    switch($activity['role']) {
                                                        case 'admin': echo 'danger'; break;
                                                        case 'department_head': echo 'warning'; break;
                                                        case 'coordinator': echo 'info'; break;
                                                        case 'advisor': echo 'primary'; break;
                                                        case 'examiner': echo 'secondary'; break;
                                                        case 'student': echo 'success'; break;
                                                        default: echo 'dark';
                                                    }
                                                ?>"><?php echo ucfirst($activity['role']); ?></span>
                                            </td>
                                            <td>
                                                <small><?php echo $activity['description']; ?></small>
                                            </td>
                                            <td>
                                                <code><?php echo $activity['ip_address']; ?></code>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-4 text-muted">
                                <i class="fas fa-clipboard-list fa-3x mb-3"></i>
                                <h5>No activity logs found</h5>
                                <p>System activities will appear here once users start using the system.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script>
        // Role Distribution Chart
        const roleCtx = document.getElementById('roleChart').getContext('2d');
        const roleChart = new Chart(roleCtx, {
            type: 'doughnut',
            data: {
                labels: [<?php echo implode(',', array_map(function($item) { return "'" . ucfirst($item['role']) . "'"; }, $role_distribution)); ?>],
                datasets: [{
                    data: [<?php echo implode(',', array_column($role_distribution, 'count')); ?>],
                    backgroundColor: [
                        '#dc3545', '#ffc107', '#17a2b8', '#007bff', '#6c757d', '#28a745'
                    ],
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 20,
                            usePointStyle: true
                        }
                    }
                }
            }
        });

        // Project Status Chart
        const projectCtx = document.getElementById('projectChart').getContext('2d');
        const projectChart = new Chart(projectCtx, {
            type: 'bar',
            data: {
                labels: ['Draft', 'Title Submitted', 'In Progress', 'Under Review', 'Completed'],
                datasets: [{
                    label: 'Projects',
                    data: [<?php
                        $statuses = ['draft', 'title_submitted', 'in_progress', 'under_review', 'completed'];
                        $counts = [];
                        foreach ($statuses as $status) {
                            try {
                                $stmt = $db->prepare("SELECT COUNT(*) as count FROM projects WHERE status = ?");
                                $stmt->execute([$status]);
                                $counts[] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
                            } catch (PDOException $e) {
                                $counts[] = 0;
                            }
                        }
                        echo implode(',', $counts);
                    ?>],
                    backgroundColor: '#007bff',
                    borderColor: '#0056b3',
                    borderWidth: 1,
                    borderRadius: 5
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                }
            }
        });

        // Add animation to stat cards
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>