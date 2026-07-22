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

// Handle project status updates
if (isset($_GET['action']) && isset($_GET['id'])) {
    $action = $_GET['action'] ?? '';
    $project_id = $_GET['id'] ?? 0;
    $new_status = '';
    
    try {
        switch($action) {
            case 'approve_concept':
                $new_status = 'in_progress';
                break;
            case 'reject_concept':
                $new_status = 'concept_submitted'; // Allow resubmission
                break;
            case 'mark_completed':
                $new_status = 'completed';
                break;
            case 'mark_archived':
                $new_status = 'archived';
                break;
            case 'reopen':
                $new_status = 'in_progress';
                break;
        }
        
        if ($new_status) {
            $query = "UPDATE projects SET status = :status WHERE project_id = :project_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(":status", $new_status);
            $stmt->bindParam(":project_id", $project_id);
            
            if ($stmt->execute()) {
                $success = "Project status updated successfully!";
                if (function_exists('logActivity')) {
                    logActivity('update_project_status', "Updated project $project_id to $new_status");
                }
                
                // Notify student about status change
                $student_query = "SELECT student_id FROM projects WHERE project_id = :project_id";
                $student_stmt = $db->prepare($student_query);
                $student_stmt->bindParam(":project_id", $project_id);
                $student_stmt->execute();
                $project = $student_stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($project && function_exists('sendNotification')) {
                    $status_message = [
                        'in_progress' => "Your concept note has been approved. You can now start working on your project.",
                        'completed' => "Your project has been marked as completed.",
                        'archived' => "Your project has been archived.",
                        'concept_submitted' => "Your concept note requires revisions. Please check comments from your advisor."
                    ][$new_status] ?? "Your project status has been updated to " . str_replace('_', ' ', $new_status);
                    
                    sendNotification($project['student_id'], $status_message);
                }
            }
        }
        
        header("Location: manage_pro_rease.php");
        exit;
    } catch (PDOException $e) {
        $error = "Database error: " . $e->getMessage();
        error_log("Project status update error: " . $e->getMessage());
    }
}

// Handle examiner assignment
if ($_POST && isset($_POST['assign_examiner'])) {
    $project_id = $_POST['project_id'] ?? 0;
    $examiner_id = $_POST['examiner_id'] ?? 0;
    
    try {
        $query = "UPDATE projects SET examiner_id = :examiner_id, status = 'under_review' WHERE project_id = :project_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(":examiner_id", $examiner_id);
        $stmt->bindParam(":project_id", $project_id);
        
        if ($stmt->execute()) {
            $success = "Examiner assigned successfully!";
            if (function_exists('logActivity')) {
                logActivity('assign_examiner', "Assigned examiner $examiner_id to project $project_id");
            }
            
            // Notify examiner
            if (function_exists('sendNotification')) {
                sendNotification($examiner_id, "You have been assigned as examiner for a student project.");
            }
        } else {
            $error = "Error assigning examiner!";
        }
    } catch (PDOException $e) {
        $error = "Database error: " . $e->getMessage();
        error_log("Examiner assignment error: " . $e->getMessage());
    }
}

// Get all projects with detailed information
$projects = [];
try {
    $query = "SELECT p.*, 
                     u.first_name, u.last_name, u.username, u.email as student_email,
                     a.first_name as advisor_first, a.last_name as advisor_last,
                     e.first_name as examiner_first, e.last_name as examiner_last,
                     at.title as available_title,
                     (SELECT COUNT(*) FROM documents d WHERE d.project_id = p.project_id) as document_count,
                     (SELECT COUNT(*) FROM comments c WHERE c.project_id = p.project_id) as comment_count
              FROM projects p 
              JOIN users u ON p.student_id = u.user_id 
              LEFT JOIN users a ON p.advisor_id = a.user_id
              LEFT JOIN users e ON p.examiner_id = e.user_id
              LEFT JOIN available_titles at ON p.title_id = at.title_id
              WHERE u.department = :department
              ORDER BY p.created_at DESC";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":department", $department);
    $stmt->execute();
    $projects = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching projects: " . $e->getMessage());
}

// Get available examiners
$examiners = [];
try {
    $query = "SELECT * FROM users WHERE role = 'examiner' AND department = :department AND status = 'active'";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":department", $department);
    $stmt->execute();
    $examiners = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching examiners: " . $e->getMessage());
}

// Get project statistics
$project_stats = [
    'total_projects' => 0,
    'in_progress' => 0,
    'under_review' => 0,
    'completed' => 0,
    'needs_examiner' => 0
];

try {
    // Total projects
    $query = "SELECT COUNT(*) as count FROM projects p 
              JOIN users u ON p.student_id = u.user_id 
              WHERE u.department = :department";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":department", $department);
    $stmt->execute();
    $project_stats['total_projects'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;

    // In progress
    $query = "SELECT COUNT(*) as count FROM projects p 
              JOIN users u ON p.student_id = u.user_id 
              WHERE u.department = :department AND p.status = 'in_progress'";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":department", $department);
    $stmt->execute();
    $project_stats['in_progress'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;

    // Under review
    $query = "SELECT COUNT(*) as count FROM projects p 
              JOIN users u ON p.student_id = u.user_id 
              WHERE u.department = :department AND p.status = 'under_review'";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":department", $department);
    $stmt->execute();
    $project_stats['under_review'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;

    // Completed
    $query = "SELECT COUNT(*) as count FROM projects p 
              JOIN users u ON p.student_id = u.user_id 
              WHERE u.department = :department AND p.status = 'completed'";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":department", $department);
    $stmt->execute();
    $project_stats['completed'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;

    // Needs examiner (completed projects without examiner)
    $query = "SELECT COUNT(*) as count FROM projects p 
              JOIN users u ON p.student_id = u.user_id 
              WHERE u.department = :department AND p.status = 'in_progress' AND p.examiner_id IS NULL";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":department", $department);
    $stmt->execute();
    $project_stats['needs_examiner'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;

} catch (PDOException $e) {
    error_log("Error fetching project stats: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Projects - DKU Project System</title>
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

        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            text-align: center;
            transition: transform 0.3s, box-shadow 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 15px rgba(0,0,0,0.1);
        }

        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .stat-label {
            color: #6c757d;
            font-size: 0.9rem;
        }

        .project-card {
            border-left: 4px solid;
            transition: all 0.3s;
        }

        .project-card:hover {
            transform: translateX(5px);
        }

        .status-draft { border-left-color: #6c757d; }
        .status-title_submitted { border-left-color: #ffc107; }
        .status-title_approved { border-left-color: #17a2b8; }
        .status-concept_submitted { border-left-color: #0dcaf0; }
        .status-in_progress { border-left-color: #0d6efd; }
        .status-under_review { border-left-color: #fd7e14; }
        .status-completed { border-left-color: #198754; }
        .status-archived { border-left-color: #6c757d; }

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
                            <a class="nav-link" href="manage_titles.php">
                                <i class="fas fa-edit"></i> Manage Titles
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="manage_pro_rease.php">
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
                    <h1 class="h2">Manage Projects & Research</h1>
                    <span class="badge bg-primary"><?php echo htmlspecialchars($department); ?> Department</span>
                </div>

                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <!-- Project Statistics -->
                <div class="row">
                    <div class="col-md-2">
                        <div class="stat-card">
                            <div class="stat-number text-primary"><?php echo $project_stats['total_projects']; ?></div>
                            <div class="stat-label">Total Projects</div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="stat-card">
                            <div class="stat-number text-info"><?php echo $project_stats['in_progress']; ?></div>
                            <div class="stat-label">In Progress</div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="stat-card">
                            <div class="stat-number text-warning"><?php echo $project_stats['under_review']; ?></div>
                            <div class="stat-label">Under Review</div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="stat-card">
                            <div class="stat-number text-success"><?php echo $project_stats['completed']; ?></div>
                            <div class="stat-label">Completed</div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="stat-card">
                            <div class="stat-number text-danger"><?php echo $project_stats['needs_examiner']; ?></div>
                            <div class="stat-label">Need Examiner</div>
                        </div>
                    </div>
                </div>

                <!-- Projects Table -->
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">
                            All Projects & Research
                            <span class="badge bg-light text-dark"><?php echo count($projects); ?> projects</span>
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (count($projects) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Student</th>
                                            <th>Project Title</th>
                                            <th>Type</th>
                                            <th>Advisor</th>
                                            <th>Examiner</th>
                                            <th>Status</th>
                                            <th>Documents</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($projects as $project): 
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
                                        <tr>
                                            <td>
                                                <strong><?php echo htmlspecialchars($project['first_name'] . ' ' . $project['last_name']); ?></strong>
                                                <br><small class="text-muted"><?php echo htmlspecialchars($project['student_email']); ?></small>
                                            </td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($project['custom_title'] ?: ($project['available_title'] ?? 'No Title')); ?></strong>
                                                <?php if (!empty($project['description'])): ?>
                                                    <br><small class="text-muted"><?php echo htmlspecialchars(substr($project['description'], 0, 100)); ?>...</small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?php echo $project['project_type'] == 'project' ? 'primary' : 'info'; ?>">
                                                    <?php echo ucfirst($project['project_type']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ($project['advisor_first']): ?>
                                                    <?php echo htmlspecialchars($project['advisor_first'] . ' ' . $project['advisor_last']); ?>
                                                <?php else: ?>
                                                    <span class="text-muted">Not assigned</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($project['examiner_first']): ?>
                                                    <?php echo htmlspecialchars($project['examiner_first'] . ' ' . $project['examiner_last']); ?>
                                                <?php else: ?>
                                                    <?php if ($project['status'] == 'in_progress'): ?>
                                                        <form method="POST" class="d-flex">
                                                            <input type="hidden" name="project_id" value="<?php echo $project['project_id']; ?>">
                                                            <select name="examiner_id" class="form-control form-control-sm me-1" required>
                                                                <option value="">Select Examiner</option>
                                                                <?php foreach ($examiners as $examiner): ?>
                                                                    <option value="<?php echo $examiner['user_id']; ?>">
                                                                        <?php echo htmlspecialchars($examiner['first_name'] . ' ' . $examiner['last_name']); ?>
                                                                    </option>
                                                                <?php endforeach; ?>
                                                            </select>
                                                            <button type="submit" name="assign_examiner" class="btn btn-success btn-sm">
                                                                <i class="fas fa-user-plus"></i>
                                                            </button>
                                                        </form>
                                                    <?php else: ?>
                                                        <span class="text-muted">Not assigned</span>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?php echo $status_class; ?>">
                                                    <?php echo ucfirst(str_replace('_', ' ', $project['status'])); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge bg-info"><?php echo $project['document_count']; ?> docs</span>
                                                <span class="badge bg-secondary"><?php echo $project['comment_count']; ?> comments</span>
                                            </td>
                                            <td>
                                                <div class="btn-group">
                                                    <?php if ($project['status'] == 'concept_submitted'): ?>
                                                        <a href="manage_pro_rease.php?action=approve_concept&id=<?php echo $project['project_id']; ?>" 
                                                           class="btn btn-success btn-sm" title="Approve Concept">
                                                            <i class="fas fa-check"></i>
                                                        </a>
                                                        <a href="manage_pro_rease.php?action=reject_concept&id=<?php echo $project['project_id']; ?>" 
                                                           class="btn btn-warning btn-sm" title="Request Revision">
                                                            <i class="fas fa-redo"></i>
                                                        </a>
                                                    <?php elseif ($project['status'] == 'in_progress'): ?>
                                                        <a href="manage_pro_rease.php?action=mark_completed&id=<?php echo $project['project_id']; ?>" 
                                                           class="btn btn-success btn-sm" title="Mark Completed">
                                                            <i class="fas fa-flag-checkered"></i>
                                                        </a>
                                                    <?php elseif ($project['status'] == 'completed'): ?>
                                                        <a href="manage_pro_rease.php?action=mark_archived&id=<?php echo $project['project_id']; ?>" 
                                                           class="btn btn-secondary btn-sm" title="Archive">
                                                            <i class="fas fa-archive"></i>
                                                        </a>
                                                    <?php elseif ($project['status'] == 'archived'): ?>
                                                        <a href="manage_pro_rease.php?action=reopen&id=<?php echo $project['project_id']; ?>" 
                                                           class="btn btn-info btn-sm" title="Reopen">
                                                            <i class="fas fa-folder-open"></i>
                                                        </a>
                                                    <?php endif; ?>
                                                    <button class="btn btn-primary btn-sm" title="View Details">
                                                        <i class="fas fa-eye"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p class="text-muted text-center py-4">No projects found in your department.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Quick Filters -->
                <div class="card">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0">Quick Filters</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3 mb-2">
                                <a href="manage_pro_rease.php?filter=in_progress" class="btn btn-outline-primary w-100">
                                    <i class="fas fa-spinner"></i> In Progress (<?php echo $project_stats['in_progress']; ?>)
                                </a>
                            </div>
                            <div class="col-md-3 mb-2">
                                <a href="manage_pro_rease.php?filter=under_review" class="btn btn-outline-warning w-100">
                                    <i class="fas fa-search"></i> Under Review (<?php echo $project_stats['under_review']; ?>)
                                </a>
                            </div>
                            <div class="col-md-3 mb-2">
                                <a href="manage_pro_rease.php?filter=completed" class="btn btn-outline-success w-100">
                                    <i class="fas fa-check-circle"></i> Completed (<?php echo $project_stats['completed']; ?>)
                                </a>
                            </div>
                            <div class="col-md-3 mb-2">
                                <a href="manage_pro_rease.php?filter=needs_examiner" class="btn btn-outline-danger w-100">
                                    <i class="fas fa-user-plus"></i> Need Examiner (<?php echo $project_stats['needs_examiner']; ?>)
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
        // Confirm actions
        document.addEventListener('DOMContentLoaded', function() {
            const actionLinks = document.querySelectorAll('a[href*="action="]');
            actionLinks.forEach(link => {
                link.addEventListener('click', function(e) {
                    const action = this.getAttribute('href').includes('approve') ? 'approve' : 
                                 this.getAttribute('href').includes('reject') ? 'reject' :
                                 this.getAttribute('href').includes('completed') ? 'mark as completed' :
                                 this.getAttribute('href').includes('archived') ? 'archive' : 'reopen';
                    
                    if (!confirm(`Are you sure you want to ${action} this project?`)) {
                        e.preventDefault();
                    }
                });
            });
        });
    </script>
</body>
</html>