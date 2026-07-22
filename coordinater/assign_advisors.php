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

// Get projects needing advisor assignment
$unassigned_projects = [];
try {
    $query = "SELECT p.*, u.first_name, u.last_name, u.username, u.email,
                     at.title as available_title
              FROM projects p 
              JOIN users u ON p.student_id = u.user_id 
              LEFT JOIN available_titles at ON p.title_id = at.title_id
              WHERE p.status = 'title_approved' AND p.advisor_id IS NULL 
              AND u.department = :department
              ORDER BY p.created_at DESC";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":department", $department);
    $stmt->execute();
    $unassigned_projects = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching unassigned projects: " . $e->getMessage());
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

// Get advisor workload
$advisor_workload = [];
try {
    $workload_query = "SELECT advisor_id, COUNT(*) as project_count 
                       FROM projects 
                       WHERE advisor_id IS NOT NULL 
                       GROUP BY advisor_id";
    $workload_stmt = $db->prepare($workload_query);
    $workload_stmt->execute();
    foreach ($workload_stmt->fetchAll(PDO::FETCH_ASSOC) as $workload) {
        $advisor_workload[$workload['advisor_id']] = $workload['project_count'];
    }
} catch (PDOException $e) {
    error_log("Error fetching advisor workload: " . $e->getMessage());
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
                logActivity('assign_advisor', "Assigned advisor $advisor_id to project $project_id");
            }
            
            // Notify student
            $student_query = "SELECT student_id FROM projects WHERE project_id = :project_id";
            $student_stmt = $db->prepare($student_query);
            $student_stmt->bindParam(":project_id", $project_id);
            $student_stmt->execute();
            $student = $student_stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($student && function_exists('sendNotification')) {
                sendNotification($student['student_id'], "An advisor has been assigned to your project. You can now submit concept notes.");
            }
            
            // Notify advisor
            if (function_exists('sendNotification')) {
                sendNotification($advisor_id, "You have been assigned as advisor for a student project.");
            }
            
        } else {
            $error = "Error assigning advisor!";
        }
        
        header("Location: assign_advisors.php");
        exit;
    } catch (PDOException $e) {
        $error = "Database error: " . $e->getMessage();
        error_log("Advisor assignment error: " . $e->getMessage());
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assign Advisors - DKU Project System</title>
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

        .progress {
            height: 8px;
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
                            <a class="nav-link active" href="assign_advisors.php">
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
                    <h1 class="h2">Assign Advisors to Projects</h1>
                    <span class="badge bg-primary"><?php echo htmlspecialchars($department); ?> Department</span>
                </div>

                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <!-- Projects Needing Advisor Assignment -->
                <div class="card mb-4">
                    <div class="card-header bg-warning text-dark">
                        <h5 class="mb-0">
                            Projects Needing Advisor Assignment
                            <span class="badge bg-danger"><?php echo count($unassigned_projects); ?> pending</span>
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (count($unassigned_projects) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Student</th>
                                            <th>Project Title</th>
                                            <th>Project Type</th>
                                            <th>Submitted</th>
                                            <th>Select Advisor</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($unassigned_projects as $project): ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo htmlspecialchars($project['first_name'] . ' ' . $project['last_name']); ?></strong>
                                                <br><small class="text-muted"><?php echo htmlspecialchars($project['email']); ?></small>
                                            </td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($project['custom_title'] ?: ($project['available_title'] ?? 'No Title')); ?></strong>
                                                <?php if (!empty($project['description'])): ?>
                                                    <br><small class="text-muted"><?php echo htmlspecialchars(substr($project['description'], 0, 100)); ?>...</small>
                                                <?php endif; ?>
                                            </td>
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
                                                        <option value="">Choose Advisor...</option>
                                                        <?php foreach ($advisors as $advisor): 
                                                            $workload = $advisor_workload[$advisor['user_id']] ?? 0;
                                                        ?>
                                                            <option value="<?php echo $advisor['user_id']; ?>">
                                                                <?php echo htmlspecialchars($advisor['first_name'] . ' ' . $advisor['last_name']); ?>
                                                                (<?php echo $workload; ?> projects)
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                            </td>
                                            <td>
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
                            <div class="text-center py-4">
                                <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                                <h5>All Caught Up!</h5>
                                <p class="text-muted">No projects currently need advisor assignment.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Advisor Workload Overview -->
                <div class="card">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0">Advisor Workload Distribution</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <?php foreach ($advisors as $advisor): 
                                $workload = $advisor_workload[$advisor['user_id']] ?? 0;
                                $workload_class = $workload >= 10 ? 'danger' : ($workload >= 5 ? 'warning' : 'success');
                            ?>
                            <div class="col-md-4 mb-3">
                                <div class="card">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <h6 class="card-title mb-1"><?php echo htmlspecialchars($advisor['first_name'] . ' ' . $advisor['last_name']); ?></h6>
                                                <small class="text-muted"><?php echo htmlspecialchars($advisor['email']); ?></small>
                                            </div>
                                            <span class="badge bg-<?php echo $workload_class; ?>">
                                                <?php echo $workload; ?> projects
                                            </span>
                                        </div>
                                        <div class="progress mt-2" style="height: 8px;">
                                            <div class="progress-bar bg-<?php echo $workload_class; ?>" 
                                                 style="width: <?php echo min($workload * 10, 100); ?>%">
                                            </div>
                                        </div>
                                        <small class="text-muted">
                                            Workload: <?php echo $workload_class == 'success' ? 'Light' : ($workload_class == 'warning' ? 'Moderate' : 'Heavy'); ?>
                                        </small>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Quick Stats -->
                <div class="row mt-4">
                    <div class="col-md-3">
                        <div class="stat-card text-white bg-primary">
                            <div class="stat-number"><?php echo count($advisors); ?></div>
                            <div class="stat-label">Total Advisors</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card text-white bg-success">
                            <div class="stat-number"><?php echo array_sum($advisor_workload); ?></div>
                            <div class="stat-label">Assigned Projects</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card text-white bg-warning">
                            <div class="stat-number"><?php echo count($unassigned_projects); ?></div>
                            <div class="stat-label">Pending Assignment</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card text-white bg-info">
                            <div class="stat-number"><?php echo count($advisors) > 0 ? round(array_sum($advisor_workload) / count($advisors), 1) : 0; ?></div>
                            <div class="stat-label">Average Load</div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>