<?php
require_once '../config/config.php';
checkRole(['admin']);

// Handle filters
$filter_type = $_GET['type'] ?? '';
$filter_user = $_GET['user'] ?? '';
$filter_date = $_GET['date'] ?? '';

// Build query with filters
$query = "SELECT l.*, u.first_name, u.last_name, u.role, u.username 
          FROM user_activity_logs l 
          JOIN users u ON l.user_id = u.user_id 
          WHERE 1=1";

$params = [];

if (!empty($filter_type)) {
    $query .= " AND l.activity_type = ?";
    $params[] = $filter_type;
}

if (!empty($filter_user)) {
    $query .= " AND u.username LIKE ?";
    $params[] = "%$filter_user%";
}

if (!empty($filter_date)) {
    $query .= " AND DATE(l.created_at) = ?";
    $params[] = $filter_date;
}

$query .= " ORDER BY l.created_at DESC";

$stmt = $db->prepare($query);
$stmt->execute($params);
$activities = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get unique activity types for filter
$type_query = "SELECT DISTINCT activity_type FROM user_activity_logs ORDER BY activity_type";
$type_stmt = $db->prepare($type_query);
$type_stmt->execute();
$activity_types = $type_stmt->fetchAll(PDO::FETCH_COLUMN);

// Get total logs count
try {
    $total_stmt = $db->prepare("SELECT COUNT(*) as total FROM user_activity_logs");
    $total_stmt->execute();
    $total_logs = $total_stmt->fetch(PDO::FETCH_ASSOC)['total'];
} catch (PDOException $e) {
    $total_logs = 0;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Activity Logs - DKU Project System</title>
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

        .btn-outline-primary {
            border: 2px solid var(--primary-blue);
            color: var(--primary-blue);
            border-radius: 8px;
            padding: 8px 16px;
            font-weight: 500;
            transition: all 0.3s;
        }

        .btn-outline-primary:hover {
            background: var(--primary-blue);
            color: white;
            transform: translateY(-2px);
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

        .form-control {
            border-radius: 8px;
            padding: 12px 15px;
            border: 2px solid #e9ecef;
            transition: all 0.3s;
        }

        .form-control:focus {
            border-color: var(--primary-blue);
            box-shadow: 0 0 0 0.2rem rgba(26, 35, 126, 0.25);
        }

        .form-label {
            font-weight: 500;
            color: var(--primary-blue);
            margin-bottom: 8px;
        }

        .filter-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 25px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        }

        .stats-badge {
            background: linear-gradient(135deg, var(--primary-blue), var(--accent-blue));
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 600;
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

        .activity-type-badge {
            background: #6c757d;
            color: white;
        }

        .user-agent-tooltip {
            cursor: help;
            border-bottom: 1px dotted #6c757d;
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
                            <a class="nav-link active" href="activity_logs.php">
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
                            <h1 class="h3 mb-1">Activity Logs</h1>
                            <p class="text-muted mb-0">Monitor system activities and user actions</p>
                        </div>
                        <div class="col-md-4 text-end">
                            <div class="d-flex align-items-center justify-content-end">
                                <div class="me-3">
                                    <small class="text-muted">Total Logs:</small>
                                    <div class="fw-bold"><?php echo $total_logs; ?></div>
                                </div>
                                <div class="user-avatar">
                                    <?php echo strtoupper(substr($_SESSION['first_name'], 0, 1) . substr($_SESSION['last_name'], 0, 1)); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Filters Card -->
                <div class="filter-card">
                    <div class="card-header">
                        <h5 class="card-title">
                            <i class="fas fa-filter me-2"></i>Filter Logs
                        </h5>
                    </div>
                    <div class="card-body">
                        <form method="GET" class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label">Activity Type</label>
                                <select name="type" class="form-select">
                                    <option value="">All Types</option>
                                    <?php foreach ($activity_types as $type): ?>
                                        <option value="<?php echo $type; ?>" <?php echo $filter_type == $type ? 'selected' : ''; ?>>
                                            <?php echo ucwords(str_replace('_', ' ', $type)); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Username</label>
                                <input type="text" name="user" class="form-control" value="<?php echo htmlspecialchars($filter_user); ?>" placeholder="Search username...">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Date</label>
                                <input type="date" name="date" class="form-control" value="<?php echo htmlspecialchars($filter_date); ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">&nbsp;</label>
                                <div class="d-grid gap-2">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-filter me-2"></i>Apply Filters
                                    </button>
                                    <a href="activity_logs.php" class="btn btn-outline-primary">
                                        <i class="fas fa-times me-2"></i>Clear Filters
                                    </a>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Activity Logs Table -->
                <div class="dashboard-card">
                    <div class="card-header">
                        <h5 class="card-title">
                            <i class="fas fa-list-alt me-2"></i>Activity Records
                        </h5>
                        <div class="d-flex align-items-center">
                            <span class="stats-badge me-3">
                                <i class="fas fa-database me-2"></i><?php echo count($activities); ?> / <?php echo $total_logs; ?> entries
                            </span>
                            <div class="btn-group">
                                <button class="btn btn-sm btn-outline-primary" onclick="exportLogs()">
                                    <i class="fas fa-download me-2"></i>Export
                                </button>
                                <button class="btn btn-sm btn-outline-danger" onclick="clearOldLogs()">
                                    <i class="fas fa-trash me-2"></i>Clear Old
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if (count($activities) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-striped table-hover">
                                    <thead>
                                        <tr>
                                            <th>Timestamp</th>
                                            <th>User</th>
                                            <th>Role</th>
                                            <th>Activity Type</th>
                                            <th>Description</th>
                                            <th>IP Address</th>
                                            <th>User Agent</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($activities as $activity): ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex flex-column">
                                                    <small class="fw-bold"><?php echo date('M d, Y', strtotime($activity['created_at'])); ?></small>
                                                    <small class="text-muted"><?php echo date('H:i:s', strtotime($activity['created_at'])); ?></small>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <div class="user-avatar me-3" style="width: 35px; height: 35px; font-size: 0.8rem;">
                                                        <?php echo strtoupper(substr($activity['first_name'], 0, 1) . substr($activity['last_name'], 0, 1)); ?>
                                                    </div>
                                                    <div>
                                                        <strong><?php echo $activity['first_name'] . ' ' . $activity['last_name']; ?></strong>
                                                        <br><small class="text-muted">@<?php echo $activity['username']; ?></small>
                                                    </div>
                                                </div>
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
                                                <span class="badge activity-type-badge">
                                                    <?php echo ucwords(str_replace('_', ' ', $activity['activity_type'])); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <small><?php echo htmlspecialchars($activity['description']); ?></small>
                                            </td>
                                            <td>
                                                <code class="bg-light p-1 rounded"><?php echo $activity['ip_address']; ?></code>
                                            </td>
                                            <td>
                                                <small class="text-muted user-agent-tooltip" title="<?php echo htmlspecialchars($activity['user_agent']); ?>">
                                                    <?php 
                                                    $user_agent = $activity['user_agent'];
                                                    if (strlen($user_agent) > 35) {
                                                        echo substr($user_agent, 0, 35) . '...';
                                                    } else {
                                                        echo $user_agent;
                                                    }
                                                    ?>
                                                </small>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-5">
                                <i class="fas fa-clipboard-list fa-4x text-muted mb-3"></i>
                                <h4 class="text-muted">No activity logs found</h4>
                                <p class="text-muted mb-4">No activities match your current filters.</p>
                                <a href="activity_logs.php" class="btn btn-primary">
                                    <i class="fas fa-times me-2"></i>Clear Filters
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script>
        function exportLogs() {
            if (confirm('Export all activity logs to CSV?')) {
                // Add current filters to export URL
                const urlParams = new URLSearchParams(window.location.search);
                window.location.href = 'export_logs.php?' + urlParams.toString();
            }
        }

        function clearOldLogs() {
            if (confirm('Clear activity logs older than 30 days? This action cannot be undone.')) {
                window.location.href = 'clear_logs.php';
            }
        }

        // Add animation to table rows
        document.addEventListener('DOMContentLoaded', function() {
            const tableRows = document.querySelectorAll('tbody tr');
            tableRows.forEach((row, index) => {
                row.style.opacity = '0';
                row.style.transform = 'translateX(-20px)';
                
                setTimeout(() => {
                    row.style.transition = 'all 0.5s ease';
                    row.style.opacity = '1';
                    row.style.transform = 'translateX(0)';
                }, index * 50);
            });

            // Initialize tooltips
            const tooltipTriggerList = [].slice.call(document.querySelectorAll('[title]'));
            tooltipTriggerList.map(function (tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });
        });
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>