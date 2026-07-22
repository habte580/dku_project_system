<?php
require_once '../config/config.php';
checkRole(['department_head']);

$user_id = $_SESSION['user_id'];
$department = $_SESSION['department'];
$success = '';
$error = '';

// Handle coordinator assignment
if ($_POST && isset($_POST['assign_coordinator'])) {
    $coordinator_id = $_POST['coordinator_id'];
    $assigned_user_id = $_POST['assigned_user_id'];
    $assignment_type = $_POST['assignment_type'];
    
    try {
        $query = "INSERT INTO assignments (coordinator_id, assigned_user_id, assignment_type, department, assigned_by) 
                  VALUES (:coordinator_id, :assigned_user_id, :assignment_type, :department, :assigned_by)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(":coordinator_id", $coordinator_id);
        $stmt->bindParam(":assigned_user_id", $assigned_user_id);
        $stmt->bindParam(":assignment_type", $assignment_type);
        $stmt->bindParam(":department", $department);
        $stmt->bindParam(":assigned_by", $user_id);
        
        if ($stmt->execute()) {
            $success = "Coordinator assigned successfully!";
            logActivity('assign_coordinator', "Assigned coordinator to user $assigned_user_id");
        } else {
            $error = "Error assigning coordinator!";
        }
    } catch (PDOException $e) {
        $error = "Database error: " . $e->getMessage();
    }
}

// Get available coordinators
$coordinators_query = "SELECT user_id, first_name, last_name, username, email 
                       FROM users 
                       WHERE role = 'coordinator' AND department = :department AND status = 'active'";
$coordinators_stmt = $db->prepare($coordinators_query);
$coordinators_stmt->bindParam(":department", $department);
$coordinators_stmt->execute();
$coordinators = $coordinators_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get staff for assignment
$staff_query = "SELECT user_id, first_name, last_name, username, role 
                FROM users 
                WHERE department = :department AND status = 'active' 
                AND role IN ('advisor', 'examiner', 'student')";
$staff_stmt = $db->prepare($staff_query);
$staff_stmt->bindParam(":department", $department);
$staff_stmt->execute();
$staff = $staff_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get current assignments
$assignments_query = "SELECT a.*, 
                      c.first_name as coordinator_first, c.last_name as coordinator_last,
                      u.first_name as user_first, u.last_name as user_last, u.role as user_role
                      FROM assignments a
                      JOIN users c ON a.coordinator_id = c.user_id
                      JOIN users u ON a.assigned_user_id = u.user_id
                      WHERE a.department = :department
                      ORDER BY a.assigned_at DESC";
$assignments_stmt = $db->prepare($assignments_query);
$assignments_stmt->bindParam(":department", $department);
$assignments_stmt->execute();
$assignments = $assignments_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assign Coordinators - DKU Project System</title>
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

        .staff-card {
            background: white;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 15px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            border-left: 4px solid var(--light-blue);
        }

        .role-badge {
            font-size: 0.75rem;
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
                            <a class="nav-link active" href="assign_coordinators.php">
                                <i class="fas fa-user-tie"></i> Assign Coordinators
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="assign_examiners.php">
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
                            <h1 class="h3 mb-1">Assign Coordinators</h1>
                            <p class="text-muted mb-0">Manage coordinator assignments for your department</p>
                            <span class="badge bg-primary mt-2"><?php echo $department; ?> Department</span>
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
                    <!-- Assign Coordinator Form -->
                    <div class="col-lg-6">
                        <div class="assignment-section">
                            <h4 class="mb-4"><i class="fas fa-user-tie me-2 text-primary"></i>Assign New Coordinator</h4>
                            <form method="POST">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-medium">Select Coordinator</label>
                                        <select class="form-control" name="coordinator_id" required>
                                            <option value="">Choose a coordinator...</option>
                                            <?php foreach ($coordinators as $coordinator): ?>
                                            <option value="<?php echo $coordinator['user_id']; ?>">
                                                <?php echo $coordinator['first_name'] . ' ' . $coordinator['last_name']; ?> 
                                                (<?php echo $coordinator['username']; ?>)
                                            </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-medium">Assignment Type</label>
                                        <select class="form-control" name="assignment_type" required>
                                            <option value="coordinator">Project Coordinator</option>
                                            <option value="advisor">Advisor Supervisor</option>
                                            <option value="examiner">Examiner Manager</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="mb-4">
                                    <label class="form-label fw-medium">Assign To Staff/Student</label>
                                    <select class="form-control" name="assigned_user_id" required>
                                        <option value="">Select staff or student...</option>
                                        <?php foreach ($staff as $person): ?>
                                        <option value="<?php echo $person['user_id']; ?>">
                                            <?php echo $person['first_name'] . ' ' . $person['last_name']; ?> 
                                            - <?php echo ucfirst($person['role']); ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="d-flex justify-content-end">
                                    <button type="submit" name="assign_coordinator" class="btn btn-primary px-4">
                                        <i class="fas fa-user-tie me-2"></i> Assign Coordinator
                                    </button>
                                </div>
                            </form>
                        </div>

                        <!-- Available Coordinators -->
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h5 class="card-title"><i class="fas fa-users me-2 text-info"></i>Available Coordinators</h5>
                                <span class="badge bg-primary"><?php echo count($coordinators); ?> Coordinators</span>
                            </div>
                            <div class="card-body">
                                <?php if (count($coordinators) > 0): ?>
                                    <?php foreach ($coordinators as $coordinator): ?>
                                    <div class="staff-card">
                                        <div class="row align-items-center">
                                            <div class="col-md-8">
                                                <div class="d-flex align-items-center">
                                                    <div class="user-avatar me-3" style="width: 45px; height: 45px;">
                                                        <?php echo strtoupper(substr($coordinator['first_name'], 0, 1) . substr($coordinator['last_name'], 0, 1)); ?>
                                                    </div>
                                                    <div>
                                                        <h6 class="fw-bold mb-1"><?php echo $coordinator['first_name'] . ' ' . $coordinator['last_name']; ?></h6>
                                                        <p class="text-muted mb-1">
                                                            <i class="fas fa-user me-1"></i>@<?php echo $coordinator['username']; ?>
                                                            • <i class="fas fa-envelope me-1"></i><?php echo $coordinator['email']; ?>
                                                        </p>
                                                        <span class="role-badge bg-primary text-white">Coordinator</span>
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
                                        <i class="fas fa-user-tie fa-3x text-muted mb-3"></i>
                                        <h5>No Coordinators Available</h5>
                                        <p class="mb-0">No active coordinators found in your department.</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Current Assignments -->
                    <div class="col-lg-6">
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h5 class="card-title"><i class="fas fa-list-check me-2 text-success"></i>Current Assignments</h5>
                                <span class="badge bg-primary"><?php echo count($assignments); ?> Assignments</span>
                            </div>
                            <div class="card-body">
                                <?php if (count($assignments) > 0): ?>
                                    <div class="table-responsive">
                                        <table class="table table-sm">
                                            <thead>
                                                <tr>
                                                    <th>Coordinator</th>
                                                    <th>Assigned To</th>
                                                    <th>Type</th>
                                                    <th>Date</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($assignments as $assignment): ?>
                                                <tr>
                                                    <td>
                                                        <strong><?php echo $assignment['coordinator_first'] . ' ' . $assignment['coordinator_last']; ?></strong>
                                                    </td>
                                                    <td>
                                                        <?php echo $assignment['user_first'] . ' ' . $assignment['user_last']; ?>
                                                        <br>
                                                        <small class="text-muted">
                                                            <?php echo ucfirst($assignment['user_role']); ?>
                                                        </small>
                                                    </td>
                                                    <td>
                                                        <span class="badge bg-<?php 
                                                            switch($assignment['assignment_type']) {
                                                                case 'coordinator': echo 'primary'; break;
                                                                case 'advisor': echo 'info'; break;
                                                                case 'examiner': echo 'warning'; break;
                                                                default: echo 'secondary';
                                                            }
                                                        ?>">
                                                            <?php echo ucfirst($assignment['assignment_type']); ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <small class="text-muted">
                                                            <?php echo date('M d, Y', strtotime($assignment['assigned_at'])); ?>
                                                        </small>
                                                    </td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center py-4 text-muted">
                                        <i class="fas fa-clipboard-list fa-3x text-muted mb-3"></i>
                                        <h5>No Assignments</h5>
                                        <p class="mb-0">No coordinator assignments found.</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Assignment Statistics -->
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h5 class="card-title"><i class="fas fa-chart-pie me-2 text-warning"></i>Assignment Statistics</h5>
                            </div>
                            <div class="card-body">
                                <div class="row text-center">
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <div class="h4 text-primary fw-bold"><?php echo count($coordinators); ?></div>
                                            <div class="text-muted small">Total Coordinators</div>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <div class="h4 text-success fw-bold"><?php echo count($assignments); ?></div>
                                            <div class="text-muted small">Active Assignments</div>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <div class="h4 text-info fw-bold"><?php echo count($staff); ?></div>
                                            <div class="text-muted small">Available Staff</div>
                                        </div>
                                    </div>
                                </div>
                                <div class="progress mb-2">
                                    <div class="progress-bar bg-primary" style="width: <?php echo min(100, (count($assignments) / max(1, count($staff))) * 100); ?>%">
                                        Assignment Rate
                                    </div>
                                </div>
                                <small class="text-muted">
                                    <?php echo round((count($assignments) / max(1, count($staff))) * 100, 1); ?>% of staff have coordinator assignments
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
        // Form validation and enhancement
        document.addEventListener('DOMContentLoaded', function() {
            const coordinatorSelect = document.querySelector('select[name="coordinator_id"]');
            const staffSelect = document.querySelector('select[name="assigned_user_id"]');
            
            if (coordinatorSelect && staffSelect) {
                coordinatorSelect.addEventListener('change', function() {
                    if (this.value) {
                        this.classList.remove('is-invalid');
                        this.classList.add('is-valid');
                    }
                });
                
                staffSelect.addEventListener('change', function() {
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