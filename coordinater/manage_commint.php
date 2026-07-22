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

// Handle committee member assignment
if ($_POST && isset($_POST['assign_committee'])) {
    $coordinator_id = $_POST['coordinator_id'] ?? 0;
    $assigned_user_id = $_POST['assigned_user_id'] ?? 0;
    $assignment_type = $_POST['assignment_type'] ?? '';
    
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
            $success = "Committee member assigned successfully!";
            if (function_exists('logActivity')) {
                logActivity('assign_committee', "Assigned $assignment_type: $assigned_user_id");
            }
        } else {
            $error = "Error assigning committee member!";
        }
    } catch (PDOException $e) {
        $error = "Database error: " . $e->getMessage();
        error_log("Committee assignment error: " . $e->getMessage());
    }
}

// Handle committee member removal
if (isset($_GET['action']) && isset($_GET['id'])) {
    $action = $_GET['action'] ?? '';
    $assignment_id = $_GET['id'] ?? 0;
    
    if ($action === 'remove') {
        try {
            $query = "DELETE FROM assignments WHERE assignment_id = :assignment_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(":assignment_id", $assignment_id);
            
            if ($stmt->execute()) {
                $success = "Committee member removed successfully!";
                if (function_exists('logActivity')) {
                    logActivity('remove_committee', "Removed assignment ID: $assignment_id");
                }
            }
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
            error_log("Committee removal error: " . $e->getMessage());
        }
    }
}

// Get current committee assignments
$committee_assignments = [];
try {
    $query = "SELECT a.*, 
                     u1.first_name as coordinator_first, u1.last_name as coordinator_last,
                     u2.first_name as assigned_first, u2.last_name as assigned_last,
                     u2.role as assigned_role
              FROM assignments a
              JOIN users u1 ON a.coordinator_id = u1.user_id
              JOIN users u2 ON a.assigned_user_id = u2.user_id
              WHERE a.department = :department
              ORDER BY a.assigned_at DESC";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":department", $department);
    $stmt->execute();
    $committee_assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching committee assignments: " . $e->getMessage());
}

// Get available coordinators
$coordinators = [];
try {
    $query = "SELECT * FROM users WHERE role = 'coordinator' AND department = :department AND status = 'active'";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":department", $department);
    $stmt->execute();
    $coordinators = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching coordinators: " . $e->getMessage());
}

// Get available advisors and examiners
$committee_members = [];
try {
    $query = "SELECT * FROM users WHERE role IN ('advisor', 'examiner') AND department = :department AND status = 'active'";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":department", $department);
    $stmt->execute();
    $committee_members = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching committee members: " . $e->getMessage());
}

// Get committee statistics
$stats = [
    'total_advisors' => 0,
    'total_examiners' => 0,
    'active_projects' => 0,
    'assigned_projects' => 0
];

try {
    // Count advisors
    $query = "SELECT COUNT(*) as count FROM users WHERE role = 'advisor' AND department = :department AND status = 'active'";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":department", $department);
    $stmt->execute();
    $stats['total_advisors'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;

    // Count examiners
    $query = "SELECT COUNT(*) as count FROM users WHERE role = 'examiner' AND department = :department AND status = 'active'";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":department", $department);
    $stmt->execute();
    $stats['total_examiners'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;

    // Count active projects
    $query = "SELECT COUNT(*) as count FROM projects WHERE status NOT IN ('completed', 'archived')";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $stats['active_projects'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;

    // Count assigned projects
    $query = "SELECT COUNT(*) as count FROM projects WHERE advisor_id IS NOT NULL OR examiner_id IS NOT NULL";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $stats['assigned_projects'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;

} catch (PDOException $e) {
    error_log("Error fetching committee stats: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Committee - DKU Project System</title>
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
                            <a class="nav-link" href="manage_pro_rease.php">
                                <i class="fas fa-tasks"></i> Manage Projects
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="manage_commint.php">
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
                    <h1 class="h2">Manage Project Committee</h1>
                    <span class="badge bg-primary"><?php echo htmlspecialchars($department); ?> Department</span>
                </div>

                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <!-- Committee Statistics -->
                <div class="row">
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-number text-primary"><?php echo $stats['total_advisors']; ?></div>
                            <div class="stat-label">Total Advisors</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-number text-info"><?php echo $stats['total_examiners']; ?></div>
                            <div class="stat-label">Total Examiners</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-number text-warning"><?php echo $stats['active_projects']; ?></div>
                            <div class="stat-label">Active Projects</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-number text-success"><?php echo $stats['assigned_projects']; ?></div>
                            <div class="stat-label">Assigned Projects</div>
                        </div>
                    </div>
                </div>

                <!-- Assign Committee Member -->
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">Assign Committee Member</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Coordinator</label>
                                    <select class="form-control" name="coordinator_id" required>
                                        <option value="">Select Coordinator</option>
                                        <?php foreach ($coordinators as $coordinator): ?>
                                            <option value="<?php echo $coordinator['user_id']; ?>">
                                                <?php echo htmlspecialchars($coordinator['first_name'] . ' ' . $coordinator['last_name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Committee Member</label>
                                    <select class="form-control" name="assigned_user_id" required>
                                        <option value="">Select Member</option>
                                        <?php foreach ($committee_members as $member): ?>
                                            <option value="<?php echo $member['user_id']; ?>">
                                                <?php echo htmlspecialchars($member['first_name'] . ' ' . $member['last_name']); ?>
                                                (<?php echo ucfirst($member['role']); ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Assignment Type</label>
                                    <select class="form-control" name="assignment_type" required>
                                        <option value="">Select Type</option>
                                        <option value="advisor">Advisor</option>
                                        <option value="examiner">Examiner</option>
                                        <option value="coordinator">Coordinator</option>
                                    </select>
                                </div>
                            </div>
                            <button type="submit" name="assign_committee" class="btn btn-success">
                                <i class="fas fa-user-plus"></i> Assign Committee Member
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Current Committee Assignments -->
                <div class="card">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0">
                            Current Committee Assignments
                            <span class="badge bg-light text-dark"><?php echo count($committee_assignments); ?> assignments</span>
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (count($committee_assignments) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Coordinator</th>
                                            <th>Assigned Member</th>
                                            <th>Role</th>
                                            <th>Assignment Type</th>
                                            <th>Assigned Date</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($committee_assignments as $assignment): ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo htmlspecialchars($assignment['coordinator_first'] . ' ' . $assignment['coordinator_last']); ?></strong>
                                            </td>
                                            <td>
                                                <?php echo htmlspecialchars($assignment['assigned_first'] . ' ' . $assignment['assigned_last']); ?>
                                                <br>
                                                <span class="badge bg-secondary"><?php echo ucfirst($assignment['assigned_role']); ?></span>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?php echo $assignment['assigned_role'] == 'advisor' ? 'primary' : 'info'; ?>">
                                                    <?php echo ucfirst($assignment['assigned_role']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?php echo $assignment['assignment_type'] == 'advisor' ? 'warning' : ($assignment['assignment_type'] == 'examiner' ? 'success' : 'info'); ?>">
                                                    <?php echo ucfirst($assignment['assignment_type']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo date('M d, Y', strtotime($assignment['assigned_at'])); ?></td>
                                            <td>
                                                <button class="btn btn-danger btn-sm" 
                                                        onclick="removeAssignment(<?php echo $assignment['assignment_id']; ?>)">
                                                    <i class="fas fa-trash"></i> Remove
                                                </button>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p class="text-muted text-center py-3">No committee assignments found.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Available Committee Members -->
                <div class="card">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0">
                            Available Committee Members
                            <span class="badge bg-light text-dark"><?php echo count($committee_members); ?> members</span>
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (count($committee_members) > 0): ?>
                            <div class="row">
                                <?php foreach ($committee_members as $member): ?>
                                <div class="col-md-4 mb-3">
                                    <div class="card border-0 shadow-sm">
                                        <div class="card-body text-center">
                                            <div class="mb-3">
                                                <i class="fas fa-user-circle fa-3x text-<?php echo $member['role'] == 'advisor' ? 'primary' : 'info'; ?>"></i>
                                            </div>
                                            <h6 class="card-title"><?php echo htmlspecialchars($member['first_name'] . ' ' . $member['last_name']); ?></h6>
                                            <span class="badge bg-<?php echo $member['role'] == 'advisor' ? 'primary' : 'info'; ?>">
                                                <?php echo ucfirst($member['role']); ?>
                                            </span>
                                            <p class="small text-muted mt-2 mb-1"><?php echo htmlspecialchars($member['email']); ?></p>
                                            <p class="small text-muted"><?php echo htmlspecialchars($member['department']); ?></p>
                                            <span class="badge bg-<?php echo $member['status'] == 'active' ? 'success' : 'secondary'; ?>">
                                                <?php echo ucfirst($member['status']); ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p class="text-muted text-center py-3">No committee members available.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script>
        function removeAssignment(assignmentId) {
            if (confirm('Are you sure you want to remove this committee assignment?')) {
                window.location.href = 'manage_commint.php?action=remove&id=' + assignmentId;
            }
        }
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>