<?php
require_once '../config/config.php';
checkRole(['department_head']);

$user_id = $_SESSION['user_id'];
$department = $_SESSION['department'];
$success = '';
$error = '';

// Handle examiner assignment
if ($_POST && isset($_POST['assign_examiner'])) {
    $project_id = $_POST['project_id'];
    $examiner_id = $_POST['examiner_id'];
    
    try {
        // Update project with examiner
        $query = "UPDATE projects SET examiner_id = :examiner_id, status = 'under_review' WHERE project_id = :project_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(":examiner_id", $examiner_id);
        $stmt->bindParam(":project_id", $project_id);
        
        if ($stmt->execute()) {
            $success = "Examiner assigned successfully! (70% weight)";
            logActivity('assign_examiner', "Assigned examiner to project $project_id");
            
            // Get project details for notification
            $project_query = "SELECT p.*, u.first_name, u.last_name 
                             FROM projects p 
                             JOIN users u ON p.student_id = u.user_id 
                             WHERE p.project_id = :project_id";
            $project_stmt = $db->prepare($project_query);
            $project_stmt->bindParam(":project_id", $project_id);
            $project_stmt->execute();
            $project = $project_stmt->fetch(PDO::FETCH_ASSOC);
            
            // Notify student
            sendNotification($project['student_id'], "An examiner has been assigned to your project for evaluation (70% weight).");
            
            // Notify examiner
            sendNotification($examiner_id, "You have been assigned as examiner for a project in the $department department.");
        } else {
            $error = "Error assigning examiner!";
        }
    } catch (PDOException $e) {
        $error = "Database error: " . $e->getMessage();
    }
}

// Get available examiners
$examiners_query = "SELECT user_id, first_name, last_name, username, email, 
                    (SELECT COUNT(*) FROM projects WHERE examiner_id = users.user_id) as current_assignments
                    FROM users 
                    WHERE role = 'examiner' AND department = :department AND status = 'active'";
$examiners_stmt = $db->prepare($examiners_query);
$examiners_stmt->bindParam(":department", $department);
$examiners_stmt->execute();
$examiners = $examiners_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get projects needing examiners
$projects_query = "SELECT p.*, u.first_name, u.last_name, u.username,
                   a.first_name as advisor_first, a.last_name as advisor_last
                   FROM projects p 
                   JOIN users u ON p.student_id = u.user_id 
                   LEFT JOIN users a ON p.advisor_id = a.user_id
                   WHERE u.department = :department 
                   AND p.examiner_id IS NULL 
                   AND p.status IN ('concept_submitted', 'in_progress', 'under_review')
                   ORDER BY p.created_at DESC";
$projects_stmt = $db->prepare($projects_query);
$projects_stmt->bindParam(":department", $department);
$projects_stmt->execute();
$projects = $projects_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get current examiner assignments
$assignments_query = "SELECT p.*, u.first_name, u.last_name, u.username,
                      e.first_name as examiner_first, e.last_name as examiner_last
                      FROM projects p
                      JOIN users u ON p.student_id = u.user_id
                      JOIN users e ON p.examiner_id = e.user_id
                      WHERE u.department = :department 
                      AND p.examiner_id IS NOT NULL
                      ORDER BY p.created_at DESC
                      LIMIT 10";
$assignments_stmt = $db->prepare($assignments_query);
$assignments_stmt->bindParam(":department", $department);
$assignments_stmt->execute();
$current_assignments = $assignments_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assign Examiners - DKU Project System</title>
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

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-blue), var(--accent-blue));
            border: none;
            border-radius: 6px;
            padding: 10px 20px;
            font-weight: 500;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(26, 35, 126, 0.3);
        }

        .form-control {
            border-radius: 8px;
            padding: 12px 15px;
            border: 1px solid #e0e0e0;
            transition: all 0.3s;
        }

        .form-control:focus {
            border-color: var(--primary-blue);
            box-shadow: 0 0 0 0.2rem rgba(26, 35, 126, 0.15);
        }

        .alert {
            border-radius: 10px;
            border: none;
            padding: 15px 20px;
        }

        .table {
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }

        .table th {
            background-color: var(--light-blue);
            border: none;
            padding: 15px;
            font-weight: 600;
            color: var(--primary-blue);
        }

        .table td {
            padding: 15px;
            border-color: #f0f0f0;
            vertical-align: middle;
        }

        .assignment-section {
            background: linear-gradient(135deg, #f8f9ff, #f0f2ff);
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 25px;
            border-left: 4px solid var(--primary-blue);
        }

        .project-card {
            background: white;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 15px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            border-left: 4px solid var(--light-blue);
        }

        .project-status-badge {
            font-size: 0.75rem;
            padding: 6px 12px;
            border-radius: 20px;
        }

        .examiner-card {
            background: white;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 15px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            border-left: 4px solid var(--light-blue);
        }

        .workload-badge {
            font-size: 0.7rem;
            padding: 4px 8px;
            border-radius: 12px;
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
                        <h4><i class="fas fa-user-cog me-2"></i>DKU Head</h4>
                        <hr style="border-color: rgba(255,255,255,0.2);">
                    </div>
                    
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link" href="index.php">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="assign_coordinators.php">
                                <i class="fas fa-user-tie"></i> Assign Coordinators
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="assign_examiners.php">
                                <i class="fas fa-user-check"></i> Assign Examiners
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="view_results.php">
                                <i class="fas fa-chart-bar"></i> View Results
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="department_reports.php">
                                <i class="fas fa-file-alt"></i> Department Reports
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="manage_staff.php">
                                <i class="fas fa-users"></i> Manage Staff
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
                            <h1 class="h3 mb-1">Assign Examiners (70% Weight)</h1>
                            <p class="text-muted mb-0">Assign examiners to evaluate student projects</p>
                            <span class="badge bg-warning mt-2">Examiner Evaluation - 70% Weight</span>
                        </div>
                        <div class="col-md-4 text-end">
                            <div class="d-flex align-items-center justify-content-end">
                                <div class="me-3 text-end">
                                    <small class="text-muted">Department Head:</small>
                                    <div class="fw-bold"><?php echo $_SESSION['first_name'] . ' ' . $_SESSION['last_name']; ?></div>
                                </div>
                                <div class="user-avatar">
                                    <?php echo strtoupper(substr($_SESSION['first_name'], 0, 1) . substr($_SESSION['last_name'], 0, 1)); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if ($success): ?>
                    <div class="alert alert-success d-flex align-items-center">
                        <i class="fas fa-check-circle me-3 fs-5"></i>
                        <div class="fw-medium"><?php echo $success; ?></div>
                    </div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger d-flex align-items-center">
                        <i class="fas fa-exclamation-triangle me-3 fs-5"></i>
                        <div class="fw-medium"><?php echo $error; ?></div>
                    </div>
                <?php endif; ?>

                <div class="row">
                    <!-- Assign Examiner Form -->
                    <div class="col-lg-6">
                        <div class="assignment-section">
                            <h4 class="mb-4"><i class="fas fa-user-check me-2 text-primary"></i>Assign Examiner</h4>
                            <form method="POST">
                                <div class="mb-4">
                                    <label class="form-label fw-medium">Select Project</label>
                                    <select class="form-control" name="project_id" required>
                                        <option value="">Choose a project...</option>
                                        <?php foreach ($projects as $project): ?>
                                        <option value="<?php echo $project['project_id']; ?>">
                                            <?php echo $project['first_name'] . ' ' . $project['last_name']; ?> - 
                                            <?php echo $project['custom_title'] ?: 'Available Title'; ?>
                                            (<?php echo ucfirst($project['status']); ?>)
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <?php if (count($projects) == 0): ?>
                                    <div class="form-text text-warning">
                                        <i class="fas fa-info-circle me-1"></i>
                                        No projects currently require examiner assignment.
                                    </div>
                                    <?php endif; ?>
                                </div>
                                <div class="mb-4">
                                    <label class="form-label fw-medium">Select Examiner</label>
                                    <select class="form-control" name="examiner_id" required>
                                        <option value="">Choose an examiner...</option>
                                        <?php foreach ($examiners as $examiner): ?>
                                        <option value="<?php echo $examiner['user_id']; ?>">
                                            <?php echo $examiner['first_name'] . ' ' . $examiner['last_name']; ?> 
                                            (<?php echo $examiner['current_assignments']; ?> current assignments)
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="d-flex justify-content-end">
                                    <button type="submit" name="assign_examiner" class="btn btn-primary px-4" <?php echo count($projects) == 0 ? 'disabled' : ''; ?>>
                                        <i class="fas fa-user-check me-2"></i> Assign Examiner (70%)
                                    </button>
                                </div>
                            </form>
                        </div>

                        <!-- Projects Needing Examiners -->
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h5 class="card-title"><i class="fas fa-file-alt me-2 text-warning"></i>Projects Needing Examiners</h5>
                                <span class="badge bg-warning"><?php echo count($projects); ?> Projects</span>
                            </div>
                            <div class="card-body">
                                <?php if (count($projects) > 0): ?>
                                    <?php foreach ($projects as $project): ?>
                                    <div class="project-card">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <h6 class="fw-bold text-primary"><?php echo $project['custom_title'] ?: 'Available Title'; ?></h6>
                                            <?php
                                            $status_class = '';
                                            switch($project['status']) {
                                                case 'completed': $status_class = 'bg-success'; break;
                                                case 'under_review': $status_class = 'bg-warning'; break;
                                                case 'in_progress': $status_class = 'bg-info'; break;
                                                case 'concept_submitted': $status_class = 'bg-primary'; break;
                                                default: $status_class = 'bg-secondary';
                                            }
                                            ?>
                                            <span class="project-status-badge <?php echo $status_class; ?>">
                                                <?php echo ucfirst(str_replace('_', ' ', $project['status'])); ?>
                                            </span>
                                        </div>
                                        
                                        <div class="d-flex align-items-center mb-2">
                                            <div class="user-avatar me-2" style="width: 35px; height: 35px; font-size: 0.8rem;">
                                                <?php echo strtoupper(substr($project['first_name'], 0, 1) . substr($project['last_name'], 0, 1)); ?>
                                            </div>
                                            <div>
                                                <div class="fw-medium"><?php echo $project['first_name'] . ' ' . $project['last_name']; ?></div>
                                                <small class="text-muted">@<?php echo $project['username']; ?></small>
                                            </div>
                                        </div>
                                        
                                        <?php if ($project['advisor_first']): ?>
                                        <div class="mb-2">
                                            <small class="text-muted">
                                                <i class="fas fa-user-tie me-1"></i>
                                                Advisor: <?php echo $project['advisor_first'] . ' ' . $project['advisor_last']; ?>
                                            </small>
                                        </div>
                                        <?php endif; ?>
                                        
                                        <div class="d-flex justify-content-between align-items-center">
                                            <small class="text-muted">
                                                <?php echo date('M d, Y', strtotime($project['created_at'])); ?>
                                            </small>
                                            <?php if ($project['advisor_grade'] > 0): ?>
                                                <small class="text-success fw-bold">
                                                    Advisor Grade: <?php echo $project['advisor_grade']; ?>%
                                                </small>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="text-center py-4 text-muted">
                                        <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                                        <h5>All Projects Assigned</h5>
                                        <p class="mb-0">All projects have examiners assigned.</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Available Examiners & Current Assignments -->
                    <div class="col-lg-6">
                        <!-- Available Examiners -->
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h5 class="card-title"><i class="fas fa-users me-2 text-info"></i>Available Examiners</h5>
                                <span class="badge bg-primary"><?php echo count($examiners); ?> Examiners</span>
                            </div>
                            <div class="card-body">
                                <?php if (count($examiners) > 0): ?>
                                    <?php foreach ($examiners as $examiner): ?>
                                    <div class="examiner-card">
                                        <div class="row align-items-center">
                                            <div class="col-md-8">
                                                <div class="d-flex align-items-center">
                                                    <div class="user-avatar me-3" style="width: 45px; height: 45px;">
                                                        <?php echo strtoupper(substr($examiner['first_name'], 0, 1) . substr($examiner['last_name'], 0, 1)); ?>
                                                    </div>
                                                    <div>
                                                        <h6 class="fw-bold mb-1"><?php echo $examiner['first_name'] . ' ' . $examiner['last_name']; ?></h6>
                                                        <p class="text-muted mb-1">
                                                            <i class="fas fa-user me-1"></i>@<?php echo $examiner['username']; ?>
                                                            • <i class="fas fa-envelope me-1"></i><?php echo $examiner['email']; ?>
                                                        </p>
                                                        <div>
                                                            <span class="role-badge bg-info text-white me-1">Examiner</span>
                                                            <span class="workload-badge bg-<?php 
                                                                echo $examiner['current_assignments'] == 0 ? 'success' : 
                                                                ($examiner['current_assignments'] < 3 ? 'warning' : 'danger'); 
                                                            ?>">
                                                                <?php echo $examiner['current_assignments']; ?> assignments
                                                            </span>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-md-4 text-end">
                                                <span class="badge bg-success">Active</span>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="text-center py-4 text-muted">
                                        <i class="fas fa-user-check fa-3x text-muted mb-3"></i>
                                        <h5>No Examiners Available</h5>
                                        <p class="mb-0">No active examiners found in your department.</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Current Assignments -->
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h5 class="card-title"><i class="fas fa-list-check me-2 text-success"></i>Current Examiner Assignments</h5>
                            </div>
                            <div class="card-body">
                                <?php if (count($current_assignments) > 0): ?>
                                    <div class="table-responsive">
                                        <table class="table table-sm">
                                            <thead>
                                                <tr>
                                                    <th>Student</th>
                                                    <th>Examiner</th>
                                                    <th>Status</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($current_assignments as $assignment): ?>
                                                <tr>
                                                    <td>
                                                        <strong><?php echo $assignment['first_name'] . ' ' . $assignment['last_name']; ?></strong>
                                                        <br>
                                                        <small class="text-muted"><?php echo $assignment['custom_title']; ?></small>
                                                    </td>
                                                    <td>
                                                        <?php echo $assignment['examiner_first'] . ' ' . $assignment['examiner_last']; ?>
                                                    </td>
                                                    <td>
                                                        <?php
                                                        $status_class = '';
                                                        switch($assignment['status']) {
                                                            case 'completed': $status_class = 'bg-success'; break;
                                                            case 'under_review': $status_class = 'bg-warning'; break;
                                                            case 'in_progress': $status_class = 'bg-info'; break;
                                                            default: $status_class = 'bg-secondary';
                                                        }
                                                        ?>
                                                        <span class="project-status-badge <?php echo $status_class; ?>">
                                                            <?php echo ucfirst(str_replace('_', ' ', $assignment['status'])); ?>
                                                        </span>
                                                    </td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center py-4 text-muted">
                                        <i class="fas fa-clipboard-list fa-3x text-muted mb-3"></i>
                                        <p>No current examiner assignments</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Grade Weight Information -->
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h5 class="card-title"><i class="fas fa-scale-balanced me-2 text-warning"></i>Grade Weight Information</h5>
                            </div>
                            <div class="card-body">
                                <div class="text-center mb-3">
                                    <div class="h2 fw-bold text-warning">70%</div>
                                    <p class="text-muted">Examiner's grade contributes 70% to final score</p>
                                </div>
                                <div class="progress mb-3">
                                    <div class="progress-bar bg-success" style="width: 30%">Advisor (30%)</div>
                                    <div class="progress-bar bg-warning" style="width: 70%">Examiner (70%)</div>
                                </div>
                                <small class="text-muted">
                                    <i class="fas fa-info-circle me-1"></i>
                                    Final grade = (Advisor Grade × 0.3) + (Examiner Grade × 0.7)
                                </small>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Form validation
        document.addEventListener('DOMContentLoaded', function() {
            const projectSelect = document.querySelector('select[name="project_id"]');
            const examinerSelect = document.querySelector('select[name="examiner_id"]');
            
            if (projectSelect && examinerSelect) {
                projectSelect.addEventListener('change', function() {
                    if (this.value) {
                        this.classList.remove('is-invalid');
                        this.classList.add('is-valid');
                    }
                });
                
                examinerSelect.addEventListener('change', function() {
                    if (this.value) {
                        this.classList.remove('is-invalid');
                        this.classList.add('is-valid');
                    }
                });
            }
        });
    </script>
</body>
</html>