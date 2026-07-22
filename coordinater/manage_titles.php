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

// Handle title approval with radio button selection
if ($_POST && isset($_POST['approve_titles'])) {
    $student_id = $_POST['student_id'] ?? 0;
    $approved_submission_id = $_POST['approved_title'] ?? 0;
    $review_notes = $_POST['review_notes'] ?? '';
    
    if (!$approved_submission_id) {
        $error = "Please select one title to approve for the student.";
    } else {
        try {
            $db->beginTransaction();
            
            // Approve selected title
            $query = "UPDATE project_title_submissions 
                     SET status = 'approved', reviewed_at = NOW(), reviewed_by = :reviewer_id, review_notes = :notes 
                     WHERE submission_id = :submission_id AND student_id = :student_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(":submission_id", $approved_submission_id);
            $stmt->bindParam(":student_id", $student_id);
            $stmt->bindParam(":reviewer_id", $user_id);
            $stmt->bindParam(":notes", $review_notes);
            
            if ($stmt->execute()) {
                // Reject other titles for this student
                $reject_query = "UPDATE project_title_submissions 
                               SET status = 'rejected', reviewed_at = NOW(), reviewed_by = :reviewer_id 
                               WHERE student_id = :student_id AND submission_id != :submission_id";
                $reject_stmt = $db->prepare($reject_query);
                $reject_stmt->bindParam(":student_id", $student_id);
                $reject_stmt->bindParam(":submission_id", $approved_submission_id);
                $reject_stmt->bindParam(":reviewer_id", $user_id);
                $reject_stmt->execute();
                
                // Create project record for approved title
                $approved_title_query = "SELECT * FROM project_title_submissions WHERE submission_id = :submission_id";
                $title_stmt = $db->prepare($approved_title_query);
                $title_stmt->bindParam(":submission_id", $approved_submission_id);
                $title_stmt->execute();
                $approved_title = $title_stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($approved_title) {
                    // Check if project already exists
                    $check_project = "SELECT project_id FROM projects WHERE student_id = :student_id";
                    $check_stmt = $db->prepare($check_project);
                    $check_stmt->bindParam(":student_id", $student_id);
                    $check_stmt->execute();
                    
                    if ($check_stmt->rowCount() == 0) {
                        // Create new project
                        $project_query = "INSERT INTO projects 
                                        (student_id, coordinator_id, custom_title, description, project_type, status, created_at) 
                                        VALUES (:student_id, :coordinator_id, :title, :description, :project_type, 'title_approved', NOW())";
                        $project_stmt = $db->prepare($project_query);
                        $project_stmt->bindParam(":student_id", $student_id);
                        $project_stmt->bindParam(":coordinator_id", $user_id);
                        $project_stmt->bindParam(":title", $approved_title['title']);
                        $project_stmt->bindParam(":description", $approved_title['description']);
                        $project_stmt->bindParam(":project_type", $approved_title['project_type']);
                        $project_stmt->execute();
                    }
                }
                
                // Create notification for student
                $notification_query = "INSERT INTO notifications (receiver_id, message, created_at) 
                                      VALUES (:student_id, :message, NOW())";
                $notification_stmt = $db->prepare($notification_query);
                $message = "One of your project titles has been approved! The other titles were rejected. Please check your project status.";
                $notification_stmt->bindParam(":student_id", $student_id);
                $notification_stmt->bindParam(":message", $message);
                $notification_stmt->execute();
                
                $db->commit();
                $success = "Title approved successfully! Other titles rejected and student notified.";
                
                if (function_exists('logActivity')) {
                    logActivity($user_id, 'title_approval', "Approved title for student ID: $student_id");
                }
                
                // Refresh to show updated status
                header("Location: manage_titles.php?success=1");
                exit();
            }
        } catch (PDOException $e) {
            $db->rollBack();
            $error = "Database error: " . $e->getMessage();
            error_log("Title approval error: " . $e->getMessage());
        }
    }
}

// Handle advisor assignment
if ($_POST && isset($_POST['assign_advisor'])) {
    $project_id = $_POST['project_id'] ?? 0;
    $advisor_id = $_POST['advisor_id'] ?? 0;
    
    try {
        $query = "UPDATE projects SET advisor_id = :advisor_id, status = 'concept_submitted' WHERE project_id = :project_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(":advisor_id", $advisor_id);
        $stmt->bindParam(":project_id", $project_id);
        
        if ($stmt->execute()) {
            $success = "Advisor assigned successfully!";
            if (function_exists('logActivity')) {
                logActivity($user_id, 'assign_advisor', "Assigned advisor $advisor_id to project $project_id");
            }
            
            // Send notification to advisor
            if (function_exists('sendNotification')) {
                sendNotification($advisor_id, "You have been assigned as advisor for a new project.");
            }
        } else {
            $error = "Error assigning advisor!";
        }
    } catch (PDOException $e) {
        $error = "Database error: " . $e->getMessage();
        error_log("Advisor assignment error: " . $e->getMessage());
    }
}

// Get students with pending title submissions (grouped by student)
$students_with_titles = [];
try {
    $query = "SELECT pts.*, u.first_name, u.last_name, u.username, u.department,
                     COUNT(pts.submission_id) as title_count
              FROM project_title_submissions pts 
              JOIN users u ON pts.student_id = u.user_id 
              WHERE pts.status = 'submitted' AND u.department = :department
              GROUP BY pts.student_id
              HAVING title_count > 0
              ORDER BY pts.submitted_at DESC";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":department", $department);
    $stmt->execute();
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get titles for each student
    foreach ($students as $student) {
        $title_query = "SELECT * FROM project_title_submissions 
                       WHERE student_id = :student_id AND status = 'submitted'
                       ORDER BY submitted_at DESC";
        $title_stmt = $db->prepare($title_query);
        $title_stmt->bindParam(":student_id", $student['student_id']);
        $title_stmt->execute();
        $titles = $title_stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $students_with_titles[] = [
            'student_info' => [
                'student_id' => $student['student_id'],
                'first_name' => $student['first_name'],
                'last_name' => $student['last_name'],
                'username' => $student['username'],
                'department' => $student['department']
            ],
            'titles' => $titles
        ];
    }
} catch (PDOException $e) {
    error_log("Error fetching student titles: " . $e->getMessage());
}

// Get approved titles waiting for advisor assignment
$approved_titles = [];
try {
    $query = "SELECT p.*, u.first_name, u.last_name, u.username 
              FROM projects p 
              JOIN users u ON p.student_id = u.user_id 
              WHERE p.status = 'title_approved' AND p.advisor_id IS NULL";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $approved_titles = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching approved titles: " . $e->getMessage());
}

// Get available advisors
$advisors = [];
try {
    $query = "SELECT * FROM users WHERE role = 'advisor' AND department = :department AND status = 'active'";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":department", $department);
    $stmt->execute();
    $advisors = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching advisors: " . $e->getMessage());
}

// Get available titles
$available_titles = [];
try {
    $query = "SELECT * FROM available_titles WHERE department = :department ORDER BY created_at DESC";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":department", $department);
    $stmt->execute();
    $available_titles = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching available titles: " . $e->getMessage());
}

// Check for success parameter
if (isset($_GET['success']) && $_GET['success'] == 1) {
    $success = "Title approval processed successfully!";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Titles - DKU Project System</title>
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

        .student-section {
            border: 2px solid #e9ecef;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 25px;
            background: #f8f9fa;
        }

        .student-header {
            background: var(--primary-blue);
            color: white;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 15px;
        }

        .title-option {
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 10px;
            transition: all 0.3s;
            cursor: pointer;
        }

        .title-option:hover {
            border-color: var(--primary-blue);
            background-color: #f8f9fa;
        }

        .title-option.selected {
            border-color: var(--primary-blue);
            background-color: var(--light-blue);
        }

        .review-form {
            border-top: 1px solid #dee2e6;
            padding-top: 15px;
            margin-top: 15px;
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
                            <a class="nav-link active" href="manage_titles.php">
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
                    <h1 class="h2">Manage Student Titles & Assign Advisors</h1>
                    <span class="badge bg-primary"><?php echo htmlspecialchars($department); ?> Department</span>
                </div>

                <?php if ($success): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($success); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <!-- Pending Title Approvals (3 titles per student) -->
                <div class="card">
                    <div class="card-header bg-warning text-dark">
                        <h5 class="mb-0">
                            <i class="fas fa-clipboard-list me-2"></i>
                            Pending Title Approvals
                            <span class="badge bg-danger"><?php echo count($students_with_titles); ?> students</span>
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (count($students_with_titles) > 0): ?>
                            <?php foreach ($students_with_titles as $student_data): ?>
                                <div class="student-section">
                                    <div class="student-header">
                                        <h5 class="mb-0">
                                            <i class="fas fa-user-graduate me-2"></i>
                                            <?php echo htmlspecialchars($student_data['student_info']['first_name'] . ' ' . $student_data['student_info']['last_name']); ?>
                                            <small class="opacity-75">(<?php echo htmlspecialchars($student_data['student_info']['username']); ?>)</small>
                                        </h5>
                                        <small>Submitted <?php echo count($student_data['titles']); ?> title(s)</small>
                                    </div>

                                    <form method="POST" class="review-form">
                                        <input type="hidden" name="student_id" value="<?php echo $student_data['student_info']['student_id']; ?>">
                                        
                                        <h6 class="mb-3">Select one title to approve (other titles will be automatically rejected):</h6>
                                        
                                        <?php foreach ($student_data['titles'] as $index => $title): ?>
                                            <div class="title-option" onclick="selectTitle(<?php echo $student_data['student_info']['student_id']; ?>, <?php echo $title['submission_id']; ?>)">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="radio" 
                                                           name="approved_title" 
                                                           id="title_<?php echo $title['submission_id']; ?>" 
                                                           value="<?php echo $title['submission_id']; ?>" 
                                                           required>
                                                    <label class="form-check-label h6" for="title_<?php echo $title['submission_id']; ?>">
                                                        <?php echo htmlspecialchars($title['title']); ?>
                                                    </label>
                                                </div>
                                                <div class="ms-4">
                                                    <small class="text-muted">
                                                        <strong>Type:</strong> 
                                                        <span class="badge bg-secondary"><?php echo ucfirst($title['title_type']); ?></span> 
                                                        <span class="badge bg-info"><?php echo ucfirst($title['project_type']); ?></span>
                                                    </small>
                                                    <?php if ($title['description']): ?>
                                                        <br>
                                                        <small class="text-muted">
                                                            <strong>Description:</strong> <?php echo htmlspecialchars($title['description']); ?>
                                                        </small>
                                                    <?php endif; ?>
                                                    <br>
                                                    <small class="text-muted">
                                                        <strong>Submitted:</strong> <?php echo date('M j, Y g:i A', strtotime($title['submitted_at'])); ?>
                                                    </small>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>

                                        <div class="mt-3">
                                            <div class="mb-3">
                                                <label for="review_notes_<?php echo $student_data['student_info']['student_id']; ?>" class="form-label">Review Notes (Optional)</label>
                                                <textarea class="form-control" id="review_notes_<?php echo $student_data['student_info']['student_id']; ?>" name="review_notes" rows="3" placeholder="Add any comments or feedback for the student..."></textarea>
                                            </div>
                                            
                                            <button type="submit" name="approve_titles" class="btn btn-success">
                                                <i class="fas fa-check-circle me-2"></i>Approve Selected Title
                                            </button>
                                            <small class="text-muted ms-2">Other titles will be automatically rejected</small>
                                        </div>
                                    </form>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="text-muted text-center py-3">No pending title submissions from students.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Approved Titles Needing Advisors -->
                <div class="card">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-user-check me-2"></i>
                            Approved Titles - Assign Advisors
                            <span class="badge bg-warning"><?php echo count($approved_titles); ?> waiting</span>
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (count($approved_titles) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Student</th>
                                            <th>Approved Title</th>
                                            <th>Type</th>
                                            <th>Approved Date</th>
                                            <th>Assign Advisor</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($approved_titles as $project): ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo htmlspecialchars($project['first_name'] . ' ' . $project['last_name']); ?></strong>
                                                <br><small class="text-muted"><?php echo htmlspecialchars($project['username']); ?></small>
                                            </td>
                                            <td><strong><?php echo htmlspecialchars($project['custom_title'] ?: 'Available Title'); ?></strong></td>
                                            <td>
                                                <span class="badge bg-<?php echo ($project['project_type'] ?? 'project') == 'project' ? 'primary' : 'info'; ?>">
                                                    <?php echo ucfirst($project['project_type'] ?? 'project'); ?>
                                                </span>
                                            </td>
                                            <td><?php echo date('M d, Y', strtotime($project['created_at'] ?? 'now')); ?></td>
                                            <td>
                                                <form method="POST" class="d-flex">
                                                    <input type="hidden" name="project_id" value="<?php echo $project['project_id']; ?>">
                                                    <select name="advisor_id" class="form-control me-2" required>
                                                        <option value="">Select Advisor</option>
                                                        <?php foreach ($advisors as $advisor): ?>
                                                            <option value="<?php echo $advisor['user_id']; ?>">
                                                                <?php echo htmlspecialchars($advisor['first_name'] . ' ' . $advisor['last_name']); ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                    <button type="submit" name="assign_advisor" class="btn btn-success btn-sm">
                                                        <i class="fas fa-user-plus"></i> Assign
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p class="text-muted text-center py-3">No approved titles waiting for advisor assignment.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Available Titles -->
                <div class="card">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-list me-2"></i>
                            Available Titles
                            <span class="badge bg-light text-dark"><?php echo count($available_titles); ?> titles</span>
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (count($available_titles) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Title</th>
                                            <th>Category</th>
                                            <th>Description</th>
                                            <th>Status</th>
                                            <th>Created</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($available_titles as $title): ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($title['title']); ?></strong></td>
                                            <td>
                                                <span class="badge bg-<?php echo $title['category'] == 'project' ? 'primary' : 'info'; ?>">
                                                    <?php echo ucfirst($title['category']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if (!empty($title['description'])): ?>
                                                    <?php echo htmlspecialchars(substr($title['description'], 0, 100)); ?>...
                                                <?php else: ?>
                                                    <span class="text-muted">No description</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?php echo $title['status'] == 'available' ? 'success' : ($title['status'] == 'assigned' ? 'warning' : 'secondary'); ?>">
                                                    <?php echo ucfirst($title['status']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo date('M d, Y', strtotime($title['created_at'])); ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p class="text-muted text-center py-3">No available titles created yet.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Statistics -->
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="fas fa-chart-bar me-2"></i>Submission Statistics</h5>
                    </div>
                    <div class="card-body">
                        <div class="row text-center">
                            <div class="col-md-3">
                                <div class="border rounded p-3">
                                    <h3 class="text-primary mb-0">
                                        <?php 
                                        $total_query = "SELECT COUNT(DISTINCT student_id) as total FROM project_title_submissions pts 
                                                       JOIN users u ON pts.student_id = u.user_id 
                                                       WHERE u.department = :department";
                                        $stmt = $db->prepare($total_query);
                                        $stmt->bindParam(":department", $department);
                                        $stmt->execute();
                                        echo $stmt->fetch(PDO::FETCH_ASSOC)['total'];
                                        ?>
                                    </h3>
                                    <small class="text-muted">Total Students</small>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="border rounded p-3">
                                    <h3 class="text-warning mb-0">
                                        <?php echo count($students_with_titles); ?>
                                    </h3>
                                    <small class="text-muted">Pending Review</small>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="border rounded p-3">
                                    <h3 class="text-success mb-0">
                                        <?php 
                                        $approved_query = "SELECT COUNT(*) as approved FROM projects 
                                                          WHERE status = 'title_approved' AND coordinator_id = :coordinator_id";
                                        $stmt = $db->prepare($approved_query);
                                        $stmt->bindParam(":coordinator_id", $user_id);
                                        $stmt->execute();
                                        echo $stmt->fetch(PDO::FETCH_ASSOC)['approved'];
                                        ?>
                                    </h3>
                                    <small class="text-muted">Approved Projects</small>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="border rounded p-3">
                                    <h3 class="text-info mb-0">
                                        <?php echo count($advisors); ?>
                                    </h3>
                                    <small class="text-muted">Available Advisors</small>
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
        function selectTitle(studentId, submissionId) {
            // Uncheck all radios for this student
            const studentSection = document.querySelector(`input[name="student_id"][value="${studentId}"]`).closest('.student-section');
            const radios = studentSection.querySelectorAll('input[type="radio"]');
            radios.forEach(radio => radio.checked = false);
            
            // Check the selected radio
            const selectedRadio = document.getElementById(`title_${submissionId}`);
            selectedRadio.checked = true;
            
            // Update visual selection
            const titleOptions = studentSection.querySelectorAll('.title-option');
            titleOptions.forEach(option => option.classList.remove('selected'));
            selectedRadio.closest('.title-option').classList.add('selected');
        }

        // Initialize forms
        document.addEventListener('DOMContentLoaded', function() {
            // Add confirmation to form submission
            const forms = document.querySelectorAll('form');
            forms.forEach(form => {
                form.addEventListener('submit', function(e) {
                    if (this.querySelector('input[name="approve_titles"]')) {
                        const selectedRadio = this.querySelector('input[type="radio"]:checked');
                        if (!selectedRadio) {
                            e.preventDefault();
                            alert('Please select one title to approve.');
                            return false;
                        }
                        
                        if (!confirm('Are you sure you want to approve this title? Other titles for this student will be rejected.')) {
                            e.preventDefault();
                            return false;
                        }
                    }
                });
            });
        });
    </script>
</body>
</html>