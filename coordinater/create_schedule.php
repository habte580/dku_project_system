<?php
require_once '../config/config.php';
checkRole(['coordinator']);

// Ensure session is started and variables are set
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Initialize variables with default values
$user_id = $_SESSION['user_id'] ?? 0;
$department = $_SESSION['department'] ?? 'Unknown Department';
$first_name = $_SESSION['first_name'] ?? 'User';
$last_name = $_SESSION['last_name'] ?? '';
$success = '';
$error = '';

// Handle schedule creation
if ($_POST && isset($_POST['create_schedule'])) {
    $event_title = $_POST['event_title'] ?? '';
    $event_type = $_POST['event_type'] ?? '';
    $description = $_POST['description'] ?? '';
    $start_date = $_POST['start_date'] ?? '';
    $end_date = $_POST['end_date'] ?? '';
    
    try {
        $query = "INSERT INTO schedules (event_title, event_type, description, start_date, end_date, created_by, department) 
                  VALUES (:event_title, :event_type, :description, :start_date, :end_date, :created_by, :department)";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(":event_title", $event_title);
        $stmt->bindParam(":event_type", $event_type);
        $stmt->bindParam(":description", $description);
        $stmt->bindParam(":start_date", $start_date);
        $stmt->bindParam(":end_date", $end_date);
        $stmt->bindParam(":created_by", $user_id);
        $stmt->bindParam(":department", $department);
        
        if ($stmt->execute()) {
            $schedule_id = $db->lastInsertId();
            $success = "Schedule created successfully!";
            
            if (function_exists('logActivity')) {
                logActivity('create_schedule', "Created schedule: $event_title");
            }
            
            // Notify relevant users based on event type
            $notification_message = "New schedule: $event_title - " . date('M d, Y', strtotime($start_date));
            
            if (function_exists('sendNotification')) {
                switch ($event_type) {
                    case 'title_submission':
                        // Notify all students in department
                        $student_query = "SELECT user_id FROM users WHERE role = 'student' AND department = :department";
                        $student_stmt = $db->prepare($student_query);
                        $student_stmt->bindParam(":department", $department);
                        $student_stmt->execute();
                        $students = $student_stmt->fetchAll(PDO::FETCH_ASSOC);
                        foreach ($students as $student) {
                            sendNotification($student['user_id'], $notification_message);
                        }
                        break;
                        
                    case 'project_submission':
                        // Notify all students and advisors
                        $user_query = "SELECT user_id FROM users WHERE role IN ('student', 'advisor') AND department = :department";
                        $user_stmt = $db->prepare($user_query);
                        $user_stmt->bindParam(":department", $department);
                        $user_stmt->execute();
                        $users = $user_stmt->fetchAll(PDO::FETCH_ASSOC);
                        foreach ($users as $user) {
                            sendNotification($user['user_id'], $notification_message);
                        }
                        break;
                }
            }
            
        } else {
            $error = "Error creating schedule!";
        }
    } catch (PDOException $e) {
        $error = "Database error: " . $e->getMessage();
        error_log("Schedule creation error: " . $e->getMessage());
    }
}

// Get existing schedules
$schedules = [];
try {
    $query = "SELECT s.*, u.first_name, u.last_name 
              FROM schedules s 
              JOIN users u ON s.created_by = u.user_id 
              WHERE s.department = :department 
              ORDER BY s.start_date DESC";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":department", $department);
    $stmt->execute();
    $schedules = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching schedules: " . $e->getMessage());
}

// Get upcoming events
$upcoming_events = [];
try {
    $upcoming_query = "SELECT * FROM schedules 
                      WHERE department = :department 
                      AND start_date >= NOW() 
                      ORDER BY start_date ASC 
                      LIMIT 5";
    $upcoming_stmt = $db->prepare($upcoming_query);
    $upcoming_stmt->bindParam(":department", $department);
    $upcoming_stmt->execute();
    $upcoming_events = $upcoming_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching upcoming events: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Schedule - DKU Project System</title>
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

        .card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 25px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            border: none;
        }

        .card-header {
            background: transparent;
            border-bottom: 1px solid #eaeaea;
            padding: 15px 0;
            margin-bottom: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .card-title {
            font-weight: 600;
            color: var(--primary-blue);
            margin: 0;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-blue), var(--accent-blue));
            border: none;
            border-radius: 6px;
            padding: 8px 16px;
            font-weight: 500;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(26, 35, 126, 0.3);
        }

        .form-control {
            border-radius: 6px;
            border: 1px solid #ddd;
            padding: 10px;
        }

        .form-control:focus {
            border-color: var(--primary-blue);
            box-shadow: 0 0 0 0.2rem rgba(26, 35, 126, 0.25);
        }

        .table th {
            background-color: var(--light-blue);
            color: var(--primary-blue);
            font-weight: 600;
        }

        .badge {
            padding: 6px 12px;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .alert {
            border-radius: 8px;
            border: none;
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
                        <h4><i class="fas fa-user-tie me-2"></i>Coordinator</h4>
                        <hr style="border-color: rgba(255,255,255,0.2);">
                    </div>
                    
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link" href="index.php">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="assign_advisors.php">
                                <i class="fas fa-user-check"></i> Assign Advisors
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="create_schedule.php">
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
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Create Project Schedule</h1>
                    <span class="badge bg-primary"><?php echo htmlspecialchars($department); ?> Department</span>
                </div>

                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <div class="row">
                    <!-- Schedule Creation Form -->
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0">Create New Schedule</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <div class="mb-3">
                                        <label class="form-label">Event Title</label>
                                        <input type="text" class="form-control" name="event_title" 
                                               placeholder="e.g., Final Project Submission Deadline" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Event Type</label>
                                        <select class="form-control" name="event_type" required>
                                            <option value="">Select Event Type</option>
                                            <option value="title_submission">Title Submission Deadline</option>
                                            <option value="project_submission">Project Submission Deadline</option>
                                            <option value="evaluation">Evaluation Period</option>
                                            <option value="meeting">Department Meeting</option>
                                            <option value="general">General Announcement</option>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Description</label>
                                        <textarea class="form-control" name="description" rows="3" 
                                                  placeholder="Detailed description of the event..."></textarea>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Start Date</label>
                                            <input type="datetime-local" class="form-control" name="start_date" required>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">End Date</label>
                                            <input type="datetime-local" class="form-control" name="end_date">
                                        </div>
                                    </div>
                                    <button type="submit" name="create_schedule" class="btn btn-success w-100">
                                        <i class="fas fa-calendar-plus"></i> Create Schedule
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Schedule Guidelines -->
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header bg-info text-white">
                                <h5 class="mb-0">Schedule Guidelines</h5>
                            </div>
                            <div class="card-body">
                                <h6>Event Types:</h6>
                                <ul class="small">
                                    <li><strong>Title Submission:</strong> Students submit project titles</li>
                                    <li><strong>Project Submission:</strong> Final project submission deadline</li>
                                    <li><strong>Evaluation:</strong> Advisor/examiner evaluation period</li>
                                    <li><strong>Meeting:</strong> Department or committee meetings</li>
                                    <li><strong>General:</strong> Other important dates</li>
                                </ul>
                                
                                <h6>Best Practices:</h6>
                                <ul class="small">
                                    <li>Set realistic deadlines</li>
                                    <li>Provide clear descriptions</li>
                                    <li>Consider academic calendar</li>
                                    <li>Allow buffer time for reviews</li>
                                    <li>Notify users well in advance</li>
                                </ul>
                                
                                <div class="alert alert-warning">
                                    <small>
                                        <i class="fas fa-bell"></i>
                                        <strong>Automatic Notifications:</strong> Students and advisors will be 
                                        automatically notified based on event type.
                                    </small>
                                </div>
                            </div>
                        </div>

                        <!-- Upcoming Events -->
                        <div class="card mt-4">
                            <div class="card-header bg-warning text-dark">
                                <h5 class="mb-0">Upcoming Events</h5>
                            </div>
                            <div class="card-body">
                                <?php if (count($upcoming_events) > 0): ?>
                                    <?php foreach ($upcoming_events as $event): ?>
                                    <div class="mb-3 p-2 border rounded">
                                        <strong><?php echo htmlspecialchars($event['event_title']); ?></strong>
                                        <br>
                                        <small class="text-muted">
                                            <i class="fas fa-calendar"></i>
                                            <?php echo date('M d, Y H:i', strtotime($event['start_date'] ?? 'now')); ?>
                                        </small>
                                        <br>
                                        <span class="badge bg-secondary"><?php echo ucwords(str_replace('_', ' ', $event['event_type'] ?? 'general')); ?></span>
                                    </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <p class="text-muted text-center">No upcoming events</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Existing Schedules -->
                <div class="card mt-4">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0">Existing Schedules</h5>
                    </div>
                    <div class="card-body">
                        <?php if (count($schedules) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Event Title</th>
                                            <th>Type</th>
                                            <th>Start Date</th>
                                            <th>End Date</th>
                                            <th>Created By</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($schedules as $schedule): 
                                            $is_past = strtotime($schedule['end_date'] ?? 'now') < time();
                                        ?>
                                        <tr class="<?php echo $is_past ? 'table-secondary' : ''; ?>">
                                            <td>
                                                <strong><?php echo htmlspecialchars($schedule['event_title']); ?></strong>
                                                <?php if (!empty($schedule['description'])): ?>
                                                    <br><small class="text-muted"><?php echo htmlspecialchars($schedule['description']); ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?php 
                                                    switch($schedule['event_type'] ?? 'general') {
                                                        case 'title_submission': echo 'primary'; break;
                                                        case 'project_submission': echo 'warning'; break;
                                                        case 'evaluation': echo 'info'; break;
                                                        case 'meeting': echo 'success'; break;
                                                        default: echo 'secondary';
                                                    }
                                                ?>">
                                                    <?php echo ucwords(str_replace('_', ' ', $schedule['event_type'] ?? 'general')); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php echo date('M d, Y H:i', strtotime($schedule['start_date'] ?? 'now')); ?>
                                            </td>
                                            <td>
                                                <?php echo !empty($schedule['end_date']) ? date('M d, Y H:i', strtotime($schedule['end_date'])) : 'N/A'; ?>
                                            </td>
                                            <td><?php echo htmlspecialchars(($schedule['first_name'] ?? '') . ' ' . ($schedule['last_name'] ?? '')); ?></td>
                                            <td>
                                                <div class="btn-group">
                                                    <button class="btn btn-sm btn-outline-primary">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <button class="btn btn-sm btn-outline-danger" 
                                                            onclick="deleteSchedule(<?php echo $schedule['schedule_id'] ?? 0; ?>)">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p class="text-muted text-center py-4">No schedules created yet.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script>
        function deleteSchedule(scheduleId) {
            if (confirm('Are you sure you want to delete this schedule?')) {
                window.location.href = 'delete_schedule.php?id=' + scheduleId;
            }
        }
        
        // Set default datetime to current time + 1 hour
        document.addEventListener('DOMContentLoaded', function() {
            const now = new Date();
            now.setHours(now.getHours() + 1);
            now.setMinutes(0);
            
            const startDateInput = document.querySelector('input[name="start_date"]');
            const endDateInput = document.querySelector('input[name="end_date"]');
            
            // Format to YYYY-MM-DDTHH:MM
            const formatDate = (date) => {
                return date.toISOString().slice(0, 16);
            };
            
            if (startDateInput) {
                startDateInput.value = formatDate(now);
            }
            
            // Set end date to start date + 2 hours by default
            if (endDateInput) {
                const endDate = new Date(now);
                endDate.setHours(endDate.getHours() + 2);
                endDateInput.value = formatDate(endDate);
            }
        });
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>