<?php
require_once '../config/config.php';
checkRole(['department_head']);

$user_id = $_SESSION['user_id'];
$department = $_SESSION['department'];
$success = '';
$error = '';

// Handle staff management actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    try {
        switch($action) {
            case 'add_staff':
                $first_name = $_POST['first_name'] ?? '';
                $last_name = $_POST['last_name'] ?? '';
                $username = $_POST['username'] ?? '';
                $email = $_POST['email'] ?? '';
                $phone = $_POST['phone'] ?? '';
                $role = $_POST['role'] ?? '';
                $password = password_hash('default123', PASSWORD_DEFAULT); // Default password
                
                // Check if username already exists
                $check_query = "SELECT COUNT(*) FROM users WHERE username = :username";
                $check_stmt = $db->prepare($check_query);
                $check_stmt->bindParam(":username", $username);
                $check_stmt->execute();
                
                if ($check_stmt->fetchColumn() > 0) {
                    $error = "Username already exists. Please choose a different username.";
                } else {
                    $query = "INSERT INTO users (first_name, last_name, username, password, role, email, department, phone, status) 
                             VALUES (:first_name, :last_name, :username, :password, :role, :email, :department, :phone, 'active')";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(":first_name", $first_name);
                    $stmt->bindParam(":last_name", $last_name);
                    $stmt->bindParam(":username", $username);
                    $stmt->bindParam(":password", $password);
                    $stmt->bindParam(":role", $role);
                    $stmt->bindParam(":email", $email);
                    $stmt->bindParam(":department", $department);
                    $stmt->bindParam(":phone", $phone);
                    $stmt->execute();
                    
                    $success = "Staff member added successfully. Default password: default123";
                }
                break;
                
            case 'update_staff':
                $staff_id = $_POST['staff_id'] ?? '';
                $first_name = $_POST['first_name'] ?? '';
                $last_name = $_POST['last_name'] ?? '';
                $email = $_POST['email'] ?? '';
                $phone = $_POST['phone'] ?? '';
                $role = $_POST['role'] ?? '';
                $status = $_POST['status'] ?? '';
                
                $query = "UPDATE users SET first_name = :first_name, last_name = :last_name, 
                         email = :email, phone = :phone, role = :role, status = :status 
                         WHERE user_id = :staff_id AND department = :department";
                $stmt = $db->prepare($query);
                $stmt->bindParam(":first_name", $first_name);
                $stmt->bindParam(":last_name", $last_name);
                $stmt->bindParam(":email", $email);
                $stmt->bindParam(":phone", $phone);
                $stmt->bindParam(":role", $role);
                $stmt->bindParam(":status", $status);
                $stmt->bindParam(":staff_id", $staff_id);
                $stmt->bindParam(":department", $department);
                $stmt->execute();
                
                $success = "Staff member updated successfully";
                break;
                
            case 'delete_staff':
                $staff_id = $_POST['staff_id'] ?? '';
                
                // Don't allow deleting the current user
                if ($staff_id == $user_id) {
                    $error = "You cannot delete your own account.";
                } else {
                    $query = "DELETE FROM users WHERE user_id = :staff_id AND department = :department";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(":staff_id", $staff_id);
                    $stmt->bindParam(":department", $department);
                    $stmt->execute();
                    
                    $success = "Staff member deleted successfully";
                }
                break;
                
            case 'reset_password':
                $staff_id = $_POST['staff_id'] ?? '';
                $password = password_hash('default123', PASSWORD_DEFAULT);
                
                $query = "UPDATE users SET password = :password WHERE user_id = :staff_id AND department = :department";
                $stmt = $db->prepare($query);
                $stmt->bindParam(":password", $password);
                $stmt->bindParam(":staff_id", $staff_id);
                $stmt->bindParam(":department", $department);
                $stmt->execute();
                
                $success = "Password reset successfully. New password: default123";
                break;
        }
    } catch (PDOException $e) {
        $error = "Error performing action: " . $e->getMessage();
    }
}

// Get staff members in the department (excluding students)
$query = "SELECT user_id, first_name, last_name, username, email, phone, role, status, created_at 
          FROM users 
          WHERE department = :department AND role IN ('advisor', 'coordinator', 'examiner', 'department_head')
          ORDER BY role, first_name, last_name";
$stmt = $db->prepare($query);
$stmt->bindParam(":department", $department);
$stmt->execute();
$staff_members = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get staff statistics
$stats_query = "SELECT 
    COUNT(*) as total_staff,
    SUM(CASE WHEN role = 'advisor' THEN 1 ELSE 0 END) as total_advisors,
    SUM(CASE WHEN role = 'coordinator' THEN 1 ELSE 0 END) as total_coordinators,
    SUM(CASE WHEN role = 'examiner' THEN 1 ELSE 0 END) as total_examiners,
    SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_staff
    FROM users 
    WHERE department = :department AND role IN ('advisor', 'coordinator', 'examiner', 'department_head')";
$stats_stmt = $db->prepare($stats_query);
$stats_stmt->bindParam(":department", $department);
$stats_stmt->execute();
$stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Staff - DKU Project System</title>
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

        .table tr:hover {
            background-color: #f8f9fa;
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

        .form-control, .form-select {
            border-radius: 6px;
            border: 1px solid #ddd;
            padding: 10px 15px;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary-blue);
            box-shadow: 0 0 0 0.2rem rgba(26, 35, 126, 0.25);
        }

        .role-badge {
            font-size: 0.75rem;
            padding: 6px 12px;
            border-radius: 20px;
        }

        .role-advisor { background-color: #e3f2fd; color: #1565c0; }
        .role-coordinator { background-color: #e8f5e8; color: #2e7d32; }
        .role-examiner { background-color: #fff3e0; color: #ef6c00; }
        .role-department_head { background-color: #fce4ec; color: #c2185b; }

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
                            <a class="nav-link active" href="manage_staff.php">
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
                            <h1 class="h3 mb-1">Manage Department Staff</h1>
                            <p class="text-muted mb-0">Manage advisors, coordinators, and examiners in <?php echo $department; ?> Department</p>
                        </div>
                        <div class="col-md-4 text-end">
                            <div class="d-flex align-items-center justify-content-end">
                                <div class="me-3 text-end">
                                    <small class="text-muted">Department Head</small>
                                    <div><?php echo $_SESSION['first_name'] . ' ' . $_SESSION['last_name']; ?></div>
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

                <!-- Staff Statistics -->
                <div class="row">
                    <div class="col-md-3">
                        <div class="stat-card primary">
                            <div class="stat-number"><?php echo $stats['total_staff']; ?></div>
                            <div class="stat-label">Total Staff</div>
                            <div class="stat-icon">
                                <i class="fas fa-users text-primary"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card success">
                            <div class="stat-number"><?php echo $stats['active_staff']; ?></div>
                            <div class="stat-label">Active Staff</div>
                            <div class="stat-icon">
                                <i class="fas fa-user-check text-success"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card info">
                            <div class="stat-number"><?php echo $stats['total_advisors']; ?></div>
                            <div class="stat-label">Advisors</div>
                            <div class="stat-icon">
                                <i class="fas fa-user-graduate text-info"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card warning">
                            <div class="stat-number"><?php echo $stats['total_coordinators']; ?></div>
                            <div class="stat-label">Coordinators</div>
                            <div class="stat-icon">
                                <i class="fas fa-user-tie text-warning"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Add New Staff Form -->
                <div class="dashboard-card">
                    <div class="card-header">
                        <h5 class="card-title"><i class="fas fa-user-plus me-2 text-success"></i>Add New Staff Member</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" class="row g-3">
                            <input type="hidden" name="action" value="add_staff">
                            <div class="col-md-3">
                                <label for="first_name" class="form-label">First Name</label>
                                <input type="text" class="form-control" id="first_name" name="first_name" required>
                            </div>
                            <div class="col-md-3">
                                <label for="last_name" class="form-label">Last Name</label>
                                <input type="text" class="form-control" id="last_name" name="last_name" required>
                            </div>
                            <div class="col-md-2">
                                <label for="username" class="form-label">Username</label>
                                <input type="text" class="form-control" id="username" name="username" required>
                            </div>
                            <div class="col-md-4">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="email" name="email" required>
                            </div>
                            <div class="col-md-3">
                                <label for="phone" class="form-label">Phone</label>
                                <input type="text" class="form-control" id="phone" name="phone">
                            </div>
                            <div class="col-md-3">
                                <label for="role" class="form-label">Role</label>
                                <select class="form-select" id="role" name="role" required>
                                    <option value="">Select Role</option>
                                    <option value="advisor">Advisor</option>
                                    <option value="coordinator">Coordinator</option>
                                    <option value="examiner">Examiner</option>
                                </select>
                            </div>
                            <div class="col-md-6 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="fas fa-plus-circle me-2"></i> Add Staff Member
                                </button>
                            </div>
                        </form>
                        <div class="mt-2">
                            <small class="text-muted">
                                <i class="fas fa-info-circle me-1"></i>
                                Default password will be set to "default123". Staff members should change their password after first login.
                            </small>
                        </div>
                    </div>
                </div>

                <!-- Staff List -->
                <div class="dashboard-card">
                    <div class="card-header">
                        <h5 class="card-title"><i class="fas fa-list me-2 text-primary"></i>Department Staff</h5>
                        <span class="badge bg-primary"><?php echo count($staff_members); ?> staff members</span>
                    </div>
                    <div class="card-body">
                        <?php if (count($staff_members) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Name</th>
                                            <th>Username</th>
                                            <th>Email</th>
                                            <th>Phone</th>
                                            <th>Role</th>
                                            <th>Status</th>
                                            <th>Joined</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($staff_members as $staff): ?>
                                        <tr>
                                            <td>
                                                <div class="fw-bold"><?php echo $staff['first_name'] . ' ' . $staff['last_name']; ?></div>
                                            </td>
                                            <td>@<?php echo $staff['username']; ?></td>
                                            <td><?php echo $staff['email']; ?></td>
                                            <td><?php echo $staff['phone'] ?: 'N/A'; ?></td>
                                            <td>
                                                <span class="role-badge role-<?php echo $staff['role']; ?>">
                                                    <?php echo ucfirst(str_replace('_', ' ', $staff['role'])); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ($staff['status'] == 'active'): ?>
                                                    <span class="badge bg-success">Active</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">Inactive</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo date('M j, Y', strtotime($staff['created_at'])); ?></td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <button type="button" class="btn btn-sm btn-outline-primary" 
                                                            data-bs-toggle="modal" data-bs-target="#editStaffModal"
                                                            data-staff-id="<?php echo $staff['user_id']; ?>"
                                                            data-first-name="<?php echo $staff['first_name']; ?>"
                                                            data-last-name="<?php echo $staff['last_name']; ?>"
                                                            data-email="<?php echo $staff['email']; ?>"
                                                            data-phone="<?php echo $staff['phone']; ?>"
                                                            data-role="<?php echo $staff['role']; ?>"
                                                            data-status="<?php echo $staff['status']; ?>">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <button type="button" class="btn btn-sm btn-outline-warning" 
                                                            onclick="resetPassword(<?php echo $staff['user_id']; ?>, '<?php echo $staff['first_name'] . ' ' . $staff['last_name']; ?>')">
                                                        <i class="fas fa-key"></i>
                                                    </button>
                                                    <?php if ($staff['user_id'] != $user_id): ?>
                                                        <button type="button" class="btn btn-sm btn-outline-danger" 
                                                                onclick="confirmDelete(<?php echo $staff['user_id']; ?>, '<?php echo $staff['first_name'] . ' ' . $staff['last_name']; ?>')">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-4 text-muted">
                                <i class="fas fa-users fa-3x mb-3"></i>
                                <p>No staff members found in your department</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Edit Staff Modal -->
    <div class="modal fade" id="editStaffModal" tabindex="-1" aria-labelledby="editStaffModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editStaffModalLabel">Edit Staff Member</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST">
                    <input type="hidden" name="action" value="update_staff">
                    <input type="hidden" name="staff_id" id="edit_staff_id">
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="edit_first_name" class="form-label">First Name</label>
                                <input type="text" class="form-control" id="edit_first_name" name="first_name" required>
                            </div>
                            <div class="col-md-6">
                                <label for="edit_last_name" class="form-label">Last Name</label>
                                <input type="text" class="form-control" id="edit_last_name" name="last_name" required>
                            </div>
                            <div class="col-md-12">
                                <label for="edit_email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="edit_email" name="email" required>
                            </div>
                            <div class="col-md-6">
                                <label for="edit_phone" class="form-label">Phone</label>
                                <input type="text" class="form-control" id="edit_phone" name="phone">
                            </div>
                            <div class="col-md-6">
                                <label for="edit_role" class="form-label">Role</label>
                                <select class="form-select" id="edit_role" name="role" required>
                                    <option value="advisor">Advisor</option>
                                    <option value="coordinator">Coordinator</option>
                                    <option value="examiner">Examiner</option>
                                    <option value="department_head">Department Head</option>
                                </select>
                            </div>
                            <div class="col-md-12">
                                <label for="edit_status" class="form-label">Status</label>
                                <select class="form-select" id="edit_status" name="status" required>
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Staff</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Form -->
    <form method="POST" id="deleteForm">
        <input type="hidden" name="action" value="delete_staff">
        <input type="hidden" name="staff_id" id="delete_staff_id">
    </form>

    <!-- Reset Password Form -->
    <form method="POST" id="resetPasswordForm">
        <input type="hidden" name="action" value="reset_password">
        <input type="hidden" name="staff_id" id="reset_staff_id">
    </form>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Edit Staff Modal
        const editStaffModal = document.getElementById('editStaffModal');
        editStaffModal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            document.getElementById('edit_staff_id').value = button.getAttribute('data-staff-id');
            document.getElementById('edit_first_name').value = button.getAttribute('data-first-name');
            document.getElementById('edit_last_name').value = button.getAttribute('data-last-name');
            document.getElementById('edit_email').value = button.getAttribute('data-email');
            document.getElementById('edit_phone').value = button.getAttribute('data-phone') || '';
            document.getElementById('edit_role').value = button.getAttribute('data-role');
            document.getElementById('edit_status').value = button.getAttribute('data-status');
        });

        // Confirm Delete
        function confirmDelete(staffId, staffName) {
            if (confirm(`Are you sure you want to delete ${staffName}? This action cannot be undone.`)) {
                document.getElementById('delete_staff_id').value = staffId;
                document.getElementById('deleteForm').submit();
            }
        }

        // Reset Password
        function resetPassword(staffId, staffName) {
            if (confirm(`Reset password for ${staffName} to "default123"?`)) {
                document.getElementById('reset_staff_id').value = staffId;
                document.getElementById('resetPasswordForm').submit();
            }
        }

        // Simple animation for stats cards on page load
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
</body>
</html>