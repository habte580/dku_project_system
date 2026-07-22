<?php
require_once '../config/config.php';
checkRole(['student']);

$user_id = $_SESSION['user_id'];
$success = $_SESSION['success'] ?? '';
$error = $_SESSION['error'] ?? '';
unset($_SESSION['success'], $_SESSION['error']);

// Handle marking notifications as read
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['mark_all_read'])) {
        try {
            $query = "UPDATE notifications SET status = 'read' WHERE receiver_id = :user_id AND status = 'unread'";
            $stmt = $db->prepare($query);
            $stmt->bindParam(":user_id", $user_id);
            $stmt->execute();
            
            $success = "All notifications marked as read!";
        } catch (PDOException $e) {
            $error = "Error updating notifications: " . $e->getMessage();
        }
    } elseif (isset($_POST['mark_as_read'])) {
        $notification_id = $_POST['notification_id'] ?? 0;
        if ($notification_id) {
            try {
                $query = "UPDATE notifications SET status = 'read' WHERE notification_id = :notification_id AND receiver_id = :user_id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(":notification_id", $notification_id);
                $stmt->bindParam(":user_id", $user_id);
                $stmt->execute();
                
                $success = "Notification marked as read!";
            } catch (PDOException $e) {
                $error = "Error updating notification: " . $e->getMessage();
            }
        }
    } elseif (isset($_POST['delete_notification'])) {
        $notification_id = $_POST['notification_id'] ?? 0;
        if ($notification_id) {
            try {
                $query = "DELETE FROM notifications WHERE notification_id = :notification_id AND receiver_id = :user_id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(":notification_id", $notification_id);
                $stmt->bindParam(":user_id", $user_id);
                $stmt->execute();
                
                $success = "Notification deleted successfully!";
            } catch (PDOException $e) {
                $error = "Error deleting notification: " . $e->getMessage();
            }
        }
    }
}

// Get notifications for the student
try {
    // Get unread notifications count
    $unread_query = "SELECT COUNT(*) as unread_count FROM notifications WHERE receiver_id = :user_id AND status = 'unread'";
    $unread_stmt = $db->prepare($unread_query);
    $unread_stmt->bindParam(":user_id", $user_id);
    $unread_stmt->execute();
    $unread_count = $unread_stmt->fetch(PDO::FETCH_ASSOC)['unread_count'];

    // Get all notifications - FIXED QUERY (removed sender_id join)
    $query = "SELECT n.* 
              FROM notifications n 
              WHERE n.receiver_id = :user_id 
              ORDER BY n.created_at DESC";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":user_id", $user_id);
    $stmt->execute();
    $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get notification statistics
    $total_notifications = count($notifications);
    $today_count = 0;
    $week_count = 0;
    $month_count = 0;
    
    $today = date('Y-m-d');
    $week_ago = date('Y-m-d', strtotime('-7 days'));
    $month_ago = date('Y-m-d', strtotime('-30 days'));
    
    foreach ($notifications as $notification) {
        $notification_date = date('Y-m-d', strtotime($notification['created_at']));
        if ($notification_date == $today) {
            $today_count++;
        }
        if ($notification_date >= $week_ago) {
            $week_count++;
        }
        if ($notification_date >= $month_ago) {
            $month_count++;
        }
    }

} catch (PDOException $e) {
    $error = "Error loading notifications: " . $e->getMessage();
    $notifications = [];
    $unread_count = 0;
    $total_notifications = 0;
    $today_count = $week_count = $month_count = 0;
}

// Helper function to display time in "time ago" format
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

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - DKU Project & Research System</title>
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

        .stat-card.danger {
            border-top-color: #dc3545;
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

        .notification-item {
            border-left: 4px solid transparent;
            padding: 15px;
            margin-bottom: 10px;
            border-radius: 8px;
            transition: all 0.3s;
            background: #f8f9fa;
        }

        .notification-item.unread {
            border-left-color: var(--primary-blue);
            background: white;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }

        .notification-item:hover {
            background: var(--light-blue);
            transform: translateX(5px);
        }

        .notification-item.unread:hover {
            background: #e3f2fd;
        }

        .notification-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
            flex-shrink: 0;
        }

        .notification-icon.info {
            background: #e3f2fd;
            color: #2196f3;
        }

        .notification-icon.success {
            background: #e8f5e8;
            color: #4caf50;
        }

        .notification-icon.warning {
            background: #fff3e0;
            color: #ff9800;
        }

        .notification-icon.danger {
            background: #ffebee;
            color: #f44336;
        }

        .notification-actions {
            opacity: 0;
            transition: opacity 0.3s;
        }

        .notification-item:hover .notification-actions {
            opacity: 1;
        }

        .notification-time {
            font-size: 0.8rem;
            color: #6c757d;
        }

        .notification-badge {
            font-size: 0.7rem;
            padding: 3px 8px;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #6c757d;
        }

        .empty-state i {
            font-size: 4rem;
            margin-bottom: 20px;
            opacity: 0.5;
        }

        .nav-tabs .nav-link {
            color: #6c757d;
            font-weight: 500;
            border: none;
            padding: 12px 20px;
        }

        .nav-tabs .nav-link.active {
            color: var(--primary-blue);
            border-bottom: 3px solid var(--primary-blue);
            background: transparent;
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
                            <a class="nav-link" href="view_results.php">
                                <i class="fas fa-chart-bar"></i> View Results
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="documents.php">
                                <i class="fas fa-file"></i> My Documents
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="notifications.php">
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
                            <h1 class="h3 mb-1">Notifications</h1>
                            <p class="text-muted mb-0">Stay updated with your project activities and important announcements</p>
                        </div>
                        <div class="col-md-4 text-end">
                            <div class="d-flex align-items-center justify-content-end">
                                <div class="me-3 text-end">
                                    <small class="text-muted">Unread Notifications</small>
                                    <div>
                                        <?php if ($unread_count > 0): ?>
                                            <span class="badge bg-danger"><?php echo $unread_count; ?> unread</span>
                                        <?php else: ?>
                                            <span class="text-success">All caught up!</span>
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

                <?php if ($success): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <!-- Statistics Cards -->
                <div class="row">
                    <div class="col-md-3">
                        <div class="stat-card primary">
                            <div class="stat-number"><?php echo $total_notifications; ?></div>
                            <div class="stat-label">Total Notifications</div>
                            <div class="stat-icon">
                                <i class="fas fa-bell text-primary"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card danger">
                            <div class="stat-number"><?php echo $unread_count; ?></div>
                            <div class="stat-label">Unread Notifications</div>
                            <div class="stat-icon">
                                <i class="fas fa-envelope text-danger"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card success">
                            <div class="stat-number"><?php echo $today_count; ?></div>
                            <div class="stat-label">Today</div>
                            <div class="stat-icon">
                                <i class="fas fa-calendar-day text-success"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card info">
                            <div class="stat-number"><?php echo $week_count; ?></div>
                            <div class="stat-label">This Week</div>
                            <div class="stat-icon">
                                <i class="fas fa-calendar-week text-info"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <!-- Notifications List -->
                    <div class="col-lg-8">
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h5 class="card-title">
                                    <i class="fas fa-list me-2"></i>All Notifications
                                </h5>
                                <?php if ($unread_count > 0): ?>
                                <form method="POST" class="d-inline">
                                    <button type="submit" name="mark_all_read" class="btn btn-success btn-sm">
                                        <i class="fas fa-check-double me-1"></i>Mark All as Read
                                    </button>
                                </form>
                                <?php endif; ?>
                            </div>
                            <div class="card-body">
                                <?php if (count($notifications) > 0): ?>
                                    <!-- Notification Filters -->
                                    <div class="row mb-3">
                                        <div class="col-md-6">
                                            <select class="form-control form-control-sm" id="notificationFilter">
                                                <option value="all">All Notifications</option>
                                                <option value="unread">Unread Only</option>
                                                <option value="read">Read Only</option>
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <input type="text" class="form-control form-control-sm" id="notificationSearch" placeholder="Search notifications...">
                                        </div>
                                    </div>

                                    <!-- Notifications List -->
                                    <div class="notifications-list">
                                        <?php foreach ($notifications as $notification): 
                                            $is_unread = $notification['status'] === 'unread';
                                            $notification_class = $is_unread ? 'unread' : '';
                                            
                                            // Determine icon and color based on message content
                                            $icon_class = 'info';
                                            $icon = 'fa-info-circle';
                                            
                                            if (strpos(strtolower($notification['message']), 'approved') !== false || 
                                                strpos(strtolower($notification['message']), 'completed') !== false ||
                                                strpos(strtolower($notification['message']), 'success') !== false) {
                                                $icon_class = 'success';
                                                $icon = 'fa-check-circle';
                                            } elseif (strpos(strtolower($notification['message']), 'warning') !== false || 
                                                     strpos(strtolower($notification['message']), 'reminder') !== false) {
                                                $icon_class = 'warning';
                                                $icon = 'fa-exclamation-triangle';
                                            } elseif (strpos(strtolower($notification['message']), 'rejected') !== false || 
                                                     strpos(strtolower($notification['message']), 'error') !== false) {
                                                $icon_class = 'danger';
                                                $icon = 'fa-times-circle';
                                            }
                                        ?>
                                        <div class="notification-item <?php echo $notification_class; ?>" 
                                             data-status="<?php echo $notification['status']; ?>" 
                                             data-message="<?php echo strtolower($notification['message']); ?>">
                                            <div class="d-flex align-items-start">
                                                <div class="notification-icon <?php echo $icon_class; ?>">
                                                    <i class="fas <?php echo $icon; ?>"></i>
                                                </div>
                                                <div class="flex-grow-1">
                                                    <div class="d-flex justify-content-between align-items-start">
                                                        <div>
                                                            <p class="mb-1"><?php echo htmlspecialchars($notification['message']); ?></p>
                                                            <div class="notification-time">
                                                                <i class="fas fa-clock me-1"></i>
                                                                <?php echo time_elapsed_string($notification['created_at']); ?>
                                                            </div>
                                                        </div>
                                                        <div class="notification-actions">
                                                            <?php if ($is_unread): ?>
                                                            <form method="POST" class="d-inline">
                                                                <input type="hidden" name="notification_id" value="<?php echo $notification['notification_id']; ?>">
                                                                <button type="submit" name="mark_as_read" class="btn btn-sm btn-outline-success" title="Mark as Read">
                                                                    <i class="fas fa-check"></i>
                                                                </button>
                                                            </form>
                                                            <?php endif; ?>
                                                            <form method="POST" class="d-inline">
                                                                <input type="hidden" name="notification_id" value="<?php echo $notification['notification_id']; ?>">
                                                                <button type="submit" name="delete_notification" class="btn btn-sm btn-outline-danger" title="Delete"
                                                                        onclick="return confirm('Are you sure you want to delete this notification?')">
                                                                    <i class="fas fa-trash"></i>
                                                                </button>
                                                            </form>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="empty-state">
                                        <i class="fas fa-bell-slash"></i>
                                        <h5>No Notifications</h5>
                                        <p class="text-muted mb-4">You don't have any notifications yet. Notifications about your projects will appear here.</p>
                                        <a href="index.php" class="btn btn-primary">
                                            <i class="fas fa-tachometer-alt me-2"></i>Go to Dashboard
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Notification Management -->
                    <div class="col-lg-4">
                        <!-- Quick Actions -->
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h5 class="card-title">
                                    <i class="fas fa-bolt me-2"></i>Quick Actions
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="d-grid gap-2">
                                    <a href="upload_project.php" class="btn btn-outline-primary text-start">
                                        <i class="fas fa-upload me-2"></i> Upload New Document
                                    </a>
                                    <a href="progress_tracking.php" class="btn btn-outline-info text-start">
                                        <i class="fas fa-chart-line me-2"></i> Check Project Progress
                                    </a>
                                    <a href="documents.php" class="btn btn-outline-success text-start">
                                        <i class="fas fa-file me-2"></i> View My Documents
                                    </a>
                                    <a href="view_results.php" class="btn btn-outline-warning text-start">
                                        <i class="fas fa-chart-bar me-2"></i> Check Results
                                    </a>
                                </div>
                            </div>
                        </div>

                        <!-- Notification Types -->
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h5 class="card-title">
                                    <i class="fas fa-info-circle me-2"></i>Notification Types
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <div class="d-flex align-items-center mb-2">
                                        <div class="notification-icon info me-3">
                                            <i class="fas fa-info-circle"></i>
                                        </div>
                                        <div>
                                            <small class="fw-bold">Information</small>
                                            <div class="small text-muted">General updates and information</div>
                                        </div>
                                    </div>
                                    <div class="d-flex align-items-center mb-2">
                                        <div class="notification-icon success me-3">
                                            <i class="fas fa-check-circle"></i>
                                        </div>
                                        <div>
                                            <small class="fw-bold">Success</small>
                                            <div class="small text-muted">Approvals and completions</div>
                                        </div>
                                    </div>
                                    <div class="d-flex align-items-center mb-2">
                                        <div class="notification-icon warning me-3">
                                            <i class="fas fa-exclamation-triangle"></i>
                                        </div>
                                        <div>
                                            <small class="fw-bold">Warning</small>
                                            <div class="small text-muted">Reminders and alerts</div>
                                        </div>
                                    </div>
                                    <div class="d-flex align-items-center">
                                        <div class="notification-icon danger me-3">
                                            <i class="fas fa-times-circle"></i>
                                        </div>
                                        <div>
                                            <small class="fw-bold">Important</small>
                                            <div class="small text-muted">Rejections and issues</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Help Section -->
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h5 class="card-title">
                                    <i class="fas fa-question-circle me-2"></i>Need Help?
                                </h5>
                            </div>
                            <div class="card-body">
                                <p class="small text-muted mb-3">
                                    If you have questions about your notifications or need assistance, please contact your advisor or the project coordinator.
                                </p>
                                <div class="d-grid gap-2">
                                    <a href="profile.php" class="btn btn-outline-primary btn-sm">
                                        <i class="fas fa-user me-2"></i> View Advisor Contact
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Notification filtering and search functionality
        document.addEventListener('DOMContentLoaded', function() {
            const filterSelect = document.getElementById('notificationFilter');
            const searchInput = document.getElementById('notificationSearch');
            const notificationItems = document.querySelectorAll('.notification-item');

            function filterNotifications() {
                const filterValue = filterSelect.value.toLowerCase();
                const searchValue = searchInput.value.toLowerCase();

                notificationItems.forEach(item => {
                    const status = item.getAttribute('data-status');
                    const message = item.getAttribute('data-message');
                    
                    const statusMatch = filterValue === 'all' || 
                                      (filterValue === 'unread' && status === 'unread') ||
                                      (filterValue === 'read' && status === 'read');
                    const searchMatch = !searchValue || message.includes(searchValue);
                    
                    if (statusMatch && searchMatch) {
                        item.style.display = 'block';
                    } else {
                        item.style.display = 'none';
                    }
                });
            }

            filterSelect.addEventListener('change', filterNotifications);
            searchInput.addEventListener('input', filterNotifications);

            // Animation for stat cards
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