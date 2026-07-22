<?php
require_once '../config/config.php';
checkRole(['admin']);

// Validation functions
function validateName($name) {
    return preg_match('/^[a-zA-Z\s\-\.\']+$/', $name) && strlen($name) >= 2 && strlen($name) <= 50;
}

function validateUsername($username) {
    return preg_match('/^[a-zA-Z0-9_]+$/', $username) && strlen($username) >= 3 && strlen($username) <= 30;
}

function validatePassword($password) {
    return strlen($password) >= 6 && strlen($password) <= 255;
}

function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) && strlen($email) <= 100;
}

function validateDepartment($department) {
    return preg_match('/^[a-zA-Z\s\-\.\']+$/', $department) && strlen($department) <= 100;
}

function validateEthiopianPhone($phone) {
    // Ethiopian phone number formats:
    // +251XXXXXXXXX (international format)
    // 09XXXXXXXX (local format with 09)
    // 011XXXXXXXX (landline format)
    $pattern = '/^(\+2519\d{8}|09\d{8}|011\d{6,7})$/';
    return preg_match($pattern, $phone) && strlen($phone) <= 13;
}

function validateRole($role) {
    $valid_roles = ['admin', 'department_head', 'coordinator', 'advisor', 'examiner', 'student'];
    return in_array($role, $valid_roles);
}

// Handle user actions
if (isset($_GET['action'])) {
    $action = $_GET['action'];
    $user_id = $_GET['id'] ?? 0;
    
    // Validate user ID
    if (!is_numeric($user_id) || $user_id <= 0) {
        $_SESSION['error'] = "Invalid user ID!";
        header("Location: manage_users.php");
        exit;
    }
    
    switch($action) {
        case 'delete':
            $query = "UPDATE users SET status = 'inactive' WHERE user_id = :user_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(":user_id", $user_id, PDO::PARAM_INT);
            if ($stmt->execute()) {
                $_SESSION['success'] = "User deactivated successfully!";
                logActivity('user_deactivate', "Deactivated user ID: $user_id");
            } else {
                $_SESSION['error'] = "Error deactivating user!";
            }
            break;
            
        case 'activate':
            $query = "UPDATE users SET status = 'active' WHERE user_id = :user_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(":user_id", $user_id, PDO::PARAM_INT);
            if ($stmt->execute()) {
                $_SESSION['success'] = "User activated successfully!";
                logActivity('user_activate', "Activated user ID: $user_id");
            } else {
                $_SESSION['error'] = "Error activating user!";
            }
            break;
    }
    
    header("Location: manage_users.php");
    exit;
}

// Add new user
if ($_POST && isset($_POST['add_user'])) {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $role = $_POST['role'];
    $email = trim($_POST['email']);
    $department = trim($_POST['department']);
    $phone = trim($_POST['phone']);
    
    // Server-side validation
    $errors = [];
    
    if (!validateName($first_name)) {
        $errors[] = "First name must contain only letters, spaces, hyphens, dots, and apostrophes (2-50 characters).";
    }
    
    if (!validateName($last_name)) {
        $errors[] = "Last name must contain only letters, spaces, hyphens, dots, and apostrophes (2-50 characters).";
    }
    
    if (!validateUsername($username)) {
        $errors[] = "Username must contain only letters, numbers, and underscores (3-30 characters).";
    } else {
        // Check if username already exists
        $check_query = "SELECT user_id FROM users WHERE username = :username";
        $check_stmt = $db->prepare($check_query);
        $check_stmt->bindParam(":username", $username);
        $check_stmt->execute();
        if ($check_stmt->fetch()) {
            $errors[] = "Username already exists!";
        }
    }
    
    if (!validatePassword($password)) {
        $errors[] = "Password must be at least 6 characters long.";
    }
    
    if (!validateRole($role)) {
        $errors[] = "Invalid role selected!";
    }
    
    if (!empty($email) && !validateEmail($email)) {
        $errors[] = "Invalid email format!";
    } else if (!empty($email)) {
        // Check if email already exists
        $check_query = "SELECT user_id FROM users WHERE email = :email";
        $check_stmt = $db->prepare($check_query);
        $check_stmt->bindParam(":email", $email);
        $check_stmt->execute();
        if ($check_stmt->fetch()) {
            $errors[] = "Email already exists!";
        }
    }
    
    if (!empty($department) && !validateDepartment($department)) {
        $errors[] = "Department must contain only letters, spaces, hyphens, dots, and apostrophes.";
    }
    
    if (!empty($phone) && !validateEthiopianPhone($phone)) {
        $errors[] = "Invalid Ethiopian phone number format! Valid formats: +2519XXXXXXXX, 09XXXXXXXX, or 011XXXXXXX";
    }
    
    if (empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $query = "INSERT INTO users (first_name, last_name, username, password, role, email, department, phone) 
                  VALUES (:first_name, :last_name, :username, :password, :role, :email, :department, :phone)";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(":first_name", $first_name);
        $stmt->bindParam(":last_name", $last_name);
        $stmt->bindParam(":username", $username);
        $stmt->bindParam(":password", $hashed_password);
        $stmt->bindParam(":role", $role);
        $stmt->bindParam(":email", $email);
        $stmt->bindParam(":department", $department);
        $stmt->bindParam(":phone", $phone);
        
        if ($stmt->execute()) {
            $_SESSION['success'] = "User added successfully!";
            logActivity('user_add', "Added new user: $username");
        } else {
            $_SESSION['error'] = "Error adding user!";
        }
    } else {
        $_SESSION['error'] = implode("<br>", $errors);
    }
    
    header("Location: manage_users.php");
    exit;
}

// Update user
if ($_POST && isset($_POST['update_user'])) {
    $user_id = $_POST['user_id'];
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $username = trim($_POST['username']);
    $role = $_POST['role'];
    $email = trim($_POST['email']);
    $department = trim($_POST['department']);
    $phone = trim($_POST['phone']);
    $password = $_POST['password'];
    
    // Server-side validation
    $errors = [];
    
    if (!validateName($first_name)) {
        $errors[] = "First name must contain only letters, spaces, hyphens, dots, and apostrophes (2-50 characters).";
    }
    
    if (!validateName($last_name)) {
        $errors[] = "Last name must contain only letters, spaces, hyphens, dots, and apostrophes (2-50 characters).";
    }
    
    if (!validateUsername($username)) {
        $errors[] = "Username must contain only letters, numbers, and underscores (3-30 characters).";
    } else {
        // Check if username already exists (excluding current user)
        $check_query = "SELECT user_id FROM users WHERE username = :username AND user_id != :user_id";
        $check_stmt = $db->prepare($check_query);
        $check_stmt->bindParam(":username", $username);
        $check_stmt->bindParam(":user_id", $user_id, PDO::PARAM_INT);
        $check_stmt->execute();
        if ($check_stmt->fetch()) {
            $errors[] = "Username already exists!";
        }
    }
    
    if (!empty($password) && !validatePassword($password)) {
        $errors[] = "Password must be at least 6 characters long.";
    }
    
    if (!validateRole($role)) {
        $errors[] = "Invalid role selected!";
    }
    
    if (!empty($email) && !validateEmail($email)) {
        $errors[] = "Invalid email format!";
    } else if (!empty($email)) {
        // Check if email already exists (excluding current user)
        $check_query = "SELECT user_id FROM users WHERE email = :email AND user_id != :user_id";
        $check_stmt = $db->prepare($check_query);
        $check_stmt->bindParam(":email", $email);
        $check_stmt->bindParam(":user_id", $user_id, PDO::PARAM_INT);
        $check_stmt->execute();
        if ($check_stmt->fetch()) {
            $errors[] = "Email already exists!";
        }
    }
    
    if (!empty($department) && !validateDepartment($department)) {
        $errors[] = "Department must contain only letters, spaces, hyphens, dots, and apostrophes.";
    }
    
    if (!empty($phone) && !validateEthiopianPhone($phone)) {
        $errors[] = "Invalid Ethiopian phone number format! Valid formats: +2519XXXXXXXX, 09XXXXXXXX, or 011XXXXXXX";
    }
    
    if (empty($errors)) {
        // Update password only if provided
        if (!empty($password)) {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $query = "UPDATE users SET first_name = :first_name, last_name = :last_name, username = :username, 
                      password = :password, role = :role, email = :email, department = :department, phone = :phone 
                      WHERE user_id = :user_id";
        } else {
            $query = "UPDATE users SET first_name = :first_name, last_name = :last_name, username = :username, 
                      role = :role, email = :email, department = :department, phone = :phone 
                      WHERE user_id = :user_id";
        }
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(":first_name", $first_name);
        $stmt->bindParam(":last_name", $last_name);
        $stmt->bindParam(":username", $username);
        $stmt->bindParam(":role", $role);
        $stmt->bindParam(":email", $email);
        $stmt->bindParam(":department", $department);
        $stmt->bindParam(":phone", $phone);
        $stmt->bindParam(":user_id", $user_id, PDO::PARAM_INT);
        
        if (!empty($password)) {
            $stmt->bindParam(":password", $hashed_password);
        }
        
        if ($stmt->execute()) {
            $_SESSION['success'] = "User updated successfully!";
            logActivity('user_update', "Updated user: $username (ID: $user_id)");
        } else {
            $_SESSION['error'] = "Error updating user!";
        }
    } else {
        $_SESSION['error'] = implode("<br>", $errors);
    }
    
    header("Location: manage_users.php");
    exit;
}

// Get all users
$query = "SELECT * FROM users ORDER BY created_at DESC";
$stmt = $db->prepare($query);
$stmt->execute();
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - DKU Project System</title>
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

        .table-responsive {
            border-radius: 10px;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        .table {
            margin-bottom: 0;
            width: 100%;
        }

        .table thead th {
            background: var(--light-blue);
            border-bottom: 2px solid var(--primary-blue);
            color: var(--primary-blue);
            font-weight: 600;
            padding: 15px;
            white-space: nowrap;
        }

        .table tbody td {
            padding: 15px;
            vertical-align: middle;
            white-space: nowrap;
        }

        .table tbody tr {
            transition: all 0.3s;
        }

        .table tbody tr:hover {
            background-color: #f8f9fa;
        }

        .badge {
            font-size: 0.75rem;
            padding: 6px 12px;
            border-radius: 20px;
        }

        /* Action buttons styling */
        .action-buttons {
            display: flex;
            gap: 6px;
            flex-wrap: nowrap;
            justify-content: flex-start;
            align-items: center;
            min-width: 120px;
        }

        .action-buttons .btn {
            border-radius: 6px;
            transition: all 0.3s;
            width: 38px;
            height: 38px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: none;
            color: white;
            font-size: 0.85rem;
            text-decoration: none !important;
            flex-shrink: 0;
        }

        .action-buttons .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
            color: white;
        }

        .action-buttons .btn-warning {
            background: linear-gradient(135deg, #ffc107, #e0a800);
        }

        .action-buttons .btn-danger {
            background: linear-gradient(135deg, #dc3545, #c82333);
        }

        .action-buttons .btn-success {
            background: linear-gradient(135deg, #28a745, #218838);
        }

        .action-buttons .btn-dark {
            background: linear-gradient(135deg, #343a40, #23272b);
        }

        /* Ensure actions column is always visible */
        .table td:last-child,
        .table th:last-child {
            position: sticky;
            right: 0;
            background: white;
            z-index: 1;
            border-left: 2px solid #dee2e6;
        }

        .table tbody tr:hover td:last-child {
            background: #f8f9fa;
        }

        .modal-content {
            border-radius: 15px;
            border: none;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .modal-header {
            background: linear-gradient(135deg, var(--primary-blue), var(--accent-blue));
            color: white;
            border-radius: 15px 15px 0 0;
            padding: 20px;
        }

        .modal-title {
            font-weight: 600;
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

        .form-control.is-invalid {
            border-color: #dc3545;
        }

        .form-control.is-valid {
            border-color: #198754;
        }

        .form-label {
            font-weight: 500;
            color: var(--primary-blue);
            margin-bottom: 8px;
        }

        .invalid-feedback {
            display: none;
            font-size: 0.875rem;
            color: #dc3545;
        }

        .was-validated .form-control:invalid ~ .invalid-feedback,
        .form-control.is-invalid ~ .invalid-feedback {
            display: block;
        }

        .phone-format-hint {
            font-size: 0.75rem;
            color: #6c757d;
            margin-top: 4px;
        }

        /* Mobile responsiveness */
        @media (max-width: 1200px) {
            .action-buttons {
                min-width: 110px;
            }
            
            .action-buttons .btn {
                width: 36px;
                height: 36px;
                font-size: 0.8rem;
            }
        }

        @media (max-width: 992px) {
            .main-content {
                margin-left: 0;
            }
            
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }
            
            .action-buttons {
                min-width: 100px;
            }
            
            .action-buttons .btn {
                width: 34px;
                height: 34px;
                font-size: 0.75rem;
            }
        }

        @media (max-width: 768px) {
            .table-responsive {
                font-size: 0.875rem;
            }
            
            .action-buttons {
                min-width: 90px;
                gap: 4px;
            }
            
            .action-buttons .btn {
                width: 32px;
                height: 32px;
                font-size: 0.7rem;
            }
            
            .table td:last-child,
            .table th:last-child {
                position: relative;
                border-left: none;
            }
        }

        @media (max-width: 576px) {
            .action-buttons {
                flex-direction: row;
                min-width: 80px;
            }
            
            .action-buttons .btn {
                width: 30px;
                height: 30px;
                font-size: 0.65rem;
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
                            <a class="nav-link active" href="manage_users.php">
                                <i class="fas fa-users"></i> User Management
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="activity_logs.php">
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
                            <h1 class="h3 mb-1">User Management</h1>
                            <p class="text-muted mb-0">Manage system users and their permissions</p>
                        </div>
                        <div class="col-md-4 text-end">
                            <div class="d-flex align-items-center justify-content-end">
                                <div class="me-3">
                                    <small class="text-muted">Total Users:</small>
                                    <div class="fw-bold"><?php echo count($users); ?></div>
                                </div>
                                <div class="user-avatar">
                                    <?php 
                                    $first_initial = isset($_SESSION['first_name']) ? substr($_SESSION['first_name'], 0, 1) : 'A';
                                    $last_initial = isset($_SESSION['last_name']) ? substr($_SESSION['last_name'], 0, 1) : 'A';
                                    echo strtoupper($first_initial . $last_initial); 
                                    ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i>
                        <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="dashboard-card">
                    <div class="card-header">
                        <h5 class="card-title">
                            <i class="fas fa-users me-2"></i>System Users
                        </h5>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addUserModal">
                            <i class="fas fa-plus me-2"></i>Add New User
                        </button>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Name</th>
                                        <th>Username</th>
                                        <th>Role</th>
                                        <th>Department</th>
                                        <th>Email</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($users as $user): ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($user['user_id']); ?></strong></td>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="user-avatar me-3" style="width: 35px; height: 35px; font-size: 0.8rem;">
                                                    <?php 
                                                    $first_initial = substr($user['first_name'], 0, 1);
                                                    $last_initial = substr($user['last_name'], 0, 1);
                                                    echo strtoupper($first_initial . $last_initial); 
                                                    ?>
                                                </div>
                                                <div>
                                                    <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>
                                                    <br><small class="text-muted">Created: <?php echo date('M j, Y', strtotime($user['created_at'])); ?></small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <code><?php echo htmlspecialchars($user['username']); ?></code>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?php 
                                                switch($user['role']) {
                                                    case 'admin': echo 'danger'; break;
                                                    case 'department_head': echo 'warning'; break;
                                                    case 'coordinator': echo 'info'; break;
                                                    case 'advisor': echo 'primary'; break;
                                                    case 'examiner': echo 'secondary'; break;
                                                    case 'student': echo 'success'; break;
                                                    default: echo 'dark';
                                                }
                                            ?>"><?php echo ucfirst($user['role']); ?></span>
                                        </td>
                                        <td><?php echo $user['department'] ? htmlspecialchars($user['department']) : '<span class="text-muted">N/A</span>'; ?></td>
                                        <td>
                                            <?php if ($user['email']): ?>
                                                <a href="mailto:<?php echo htmlspecialchars($user['email']); ?>" class="text-decoration-none">
                                                    <?php echo htmlspecialchars($user['email']); ?>
                                                </a>
                                            <?php else: ?>
                                                <span class="text-muted">N/A</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?php echo $user['status'] == 'active' ? 'success' : 'danger'; ?>">
                                                <i class="fas fa-<?php echo $user['status'] == 'active' ? 'check' : 'times'; ?> me-1"></i>
                                                <?php echo ucfirst($user['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="action-buttons">
                                                <!-- Edit Button -->
                                                <button class="btn btn-warning edit-user-btn" 
                                                        data-bs-toggle="modal" 
                                                        data-bs-target="#editUserModal"
                                                        data-user-id="<?php echo $user['user_id']; ?>"
                                                        data-first-name="<?php echo htmlspecialchars($user['first_name']); ?>"
                                                        data-last-name="<?php echo htmlspecialchars($user['last_name']); ?>"
                                                        data-username="<?php echo htmlspecialchars($user['username']); ?>"
                                                        data-role="<?php echo $user['role']; ?>"
                                                        data-email="<?php echo htmlspecialchars($user['email']); ?>"
                                                        data-department="<?php echo htmlspecialchars($user['department']); ?>"
                                                        data-phone="<?php echo htmlspecialchars($user['phone']); ?>"
                                                        title="Edit User">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                
                                                <!-- Status Toggle Button -->
                                                <?php if ($user['status'] == 'active'): ?>
                                                    <a href="manage_users.php?action=delete&id=<?php echo $user['user_id']; ?>" 
                                                       class="btn btn-danger" 
                                                       onclick="return confirm('Are you sure you want to deactivate this user?')" 
                                                       title="Deactivate User">
                                                        <i class="fas fa-user-slash"></i>
                                                    </a>
                                                <?php else: ?>
                                                    <a href="manage_users.php?action=activate&id=<?php echo $user['user_id']; ?>" 
                                                       class="btn btn-success" 
                                                       onclick="return confirm('Are you sure you want to activate this user?')" 
                                                       title="Activate User">
                                                        <i class="fas fa-user-check"></i>
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Add User Modal -->
    <div class="modal fade" id="addUserModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-user-plus me-2"></i>Add New User
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" id="addUserForm" novalidate>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">First Name *</label>
                                <input type="text" class="form-control" name="first_name" id="add_first_name" required 
                                       pattern="[a-zA-Z\s\-\.']{2,50}" 
                                       title="First name must contain only letters, spaces, hyphens, dots, and apostrophes (2-50 characters)">
                                <div class="invalid-feedback">
                                    Please enter a valid first name (2-50 letters, spaces, hyphens, dots, or apostrophes only).
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Last Name *</label>
                                <input type="text" class="form-control" name="last_name" id="add_last_name" required 
                                       pattern="[a-zA-Z\s\-\.']{2,50}"
                                       title="Last name must contain only letters, spaces, hyphens, dots, and apostrophes (2-50 characters)">
                                <div class="invalid-feedback">
                                    Please enter a valid last name (2-50 letters, spaces, hyphens, dots, or apostrophes only).
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Username *</label>
                                <input type="text" class="form-control" name="username" id="add_username" required 
                                       pattern="[a-zA-Z0-9_]{3,30}"
                                       title="Username must contain only letters, numbers, and underscores (3-30 characters)">
                                <div class="invalid-feedback">
                                    Please enter a valid username (3-30 letters, numbers, and underscores only).
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Password *</label>
                                <input type="password" class="form-control" name="password" id="add_password" required 
                                       minlength="6" maxlength="255">
                                <div class="invalid-feedback">
                                    Password must be at least 6 characters long.
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Role *</label>
                                <select class="form-control" name="role" id="add_role" required>
                                    <option value="">Select Role</option>
                                    <option value="admin">Admin</option>
                                    <option value="department_head">Department Head</option>
                                    <option value="coordinator">Project Coordinator</option>
                                    <option value="advisor">Advisor</option>
                                    <option value="examiner">Examiner</option>
                                    <option value="student">Student</option>
                                </select>
                                <div class="invalid-feedback">
                                    Please select a valid role.
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Department</label>
                                <input type="text" class="form-control" name="department" id="add_department"
                                       pattern="[a-zA-Z\s\-\.']{0,100}"
                                       title="Department must contain only letters, spaces, hyphens, dots, and apostrophes">
                                <div class="invalid-feedback">
                                    Department must contain only letters, spaces, hyphens, dots, and apostrophes.
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" class="form-control" name="email" id="add_email"
                                       maxlength="100">
                                <div class="invalid-feedback">
                                    Please enter a valid email address.
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Phone</label>
                                <input type="text" class="form-control" name="phone" id="add_phone"
                                       pattern="^(\+2519\d{8}|09\d{8}|011\d{6,7})$"
                                       title="Ethiopian phone number formats: +2519XXXXXXXX, 09XXXXXXXX, or 011XXXXXXX">
                                <div class="invalid-feedback">
                                    Please enter a valid Ethiopian phone number (e.g., +251912345678, 0912345678, or 0111234567).
                                </div>
                                <div class="phone-format-hint">
                                    Valid formats: +2519XXXXXXXX, 09XXXXXXXX, or 011XXXXXXX
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_user" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Add User
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit User Modal -->
    <div class="modal fade" id="editUserModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-user-edit me-2"></i>Edit User
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" id="editUserForm" novalidate>
                    <div class="modal-body">
                        <input type="hidden" name="user_id" id="edit_user_id">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">First Name *</label>
                                <input type="text" class="form-control" name="first_name" id="edit_first_name" required 
                                       pattern="[a-zA-Z\s\-\.']{2,50}" 
                                       title="First name must contain only letters, spaces, hyphens, dots, and apostrophes (2-50 characters)">
                                <div class="invalid-feedback">
                                    Please enter a valid first name (2-50 letters, spaces, hyphens, dots, or apostrophes only).
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Last Name *</label>
                                <input type="text" class="form-control" name="last_name" id="edit_last_name" required 
                                       pattern="[a-zA-Z\s\-\.']{2,50}"
                                       title="Last name must contain only letters, spaces, hyphens, dots, and apostrophes (2-50 characters)">
                                <div class="invalid-feedback">
                                    Please enter a valid last name (2-50 letters, spaces, hyphens, dots, or apostrophes only).
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Username *</label>
                                <input type="text" class="form-control" name="username" id="edit_username" required 
                                       pattern="[a-zA-Z0-9_]{3,30}"
                                       title="Username must contain only letters, numbers, and underscores (3-30 characters)">
                                <div class="invalid-feedback">
                                    Please enter a valid username (3-30 letters, numbers, and underscores only).
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Password (leave blank to keep current)</label>
                                <input type="password" class="form-control" name="password" id="edit_password"
                                       minlength="6" maxlength="255"
                                       placeholder="Leave blank to keep current password">
                                <div class="invalid-feedback">
                                    Password must be at least 6 characters long.
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Role *</label>
                                <select class="form-control" name="role" id="edit_role" required>
                                    <option value="">Select Role</option>
                                    <option value="admin">Admin</option>
                                    <option value="department_head">Department Head</option>
                                    <option value="coordinator">Project Coordinator</option>
                                    <option value="advisor">Advisor</option>
                                    <option value="examiner">Examiner</option>
                                    <option value="student">Student</option>
                                </select>
                                <div class="invalid-feedback">
                                    Please select a valid role.
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Department</label>
                                <input type="text" class="form-control" name="department" id="edit_department"
                                       pattern="[a-zA-Z\s\-\.']{0,100}"
                                       title="Department must contain only letters, spaces, hyphens, dots, and apostrophes">
                                <div class="invalid-feedback">
                                    Department must contain only letters, spaces, hyphens, dots, and apostrophes.
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" class="form-control" name="email" id="edit_email"
                                       maxlength="100">
                                <div class="invalid-feedback">
                                    Please enter a valid email address.
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Phone</label>
                                <input type="text" class="form-control" name="phone" id="edit_phone"
                                       pattern="^(\+2519\d{8}|09\d{8}|011\d{6,7})$"
                                       title="Ethiopian phone number formats: +2519XXXXXXXX, 09XXXXXXXX, or 011XXXXXXX">
                                <div class="invalid-feedback">
                                    Please enter a valid Ethiopian phone number (e.g., +251912345678, 0912345678, or 0111234567).
                                </div>
                                <div class="phone-format-hint">
                                    Valid formats: +2519XXXXXXXX, 09XXXXXXXX, or 011XXXXXXX
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="update_user" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Update User
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Edit user functionality
            const editButtons = document.querySelectorAll('.edit-user-btn');
            
            editButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const userId = this.getAttribute('data-user-id');
                    const firstName = this.getAttribute('data-first-name');
                    const lastName = this.getAttribute('data-last-name');
                    const username = this.getAttribute('data-username');
                    const role = this.getAttribute('data-role');
                    const email = this.getAttribute('data-email');
                    const department = this.getAttribute('data-department');
                    const phone = this.getAttribute('data-phone');
                    
                    document.getElementById('edit_user_id').value = userId;
                    document.getElementById('edit_first_name').value = firstName;
                    document.getElementById('edit_last_name').value = lastName;
                    document.getElementById('edit_username').value = username;
                    document.getElementById('edit_role').value = role;
                    document.getElementById('edit_email').value = email || '';
                    document.getElementById('edit_department').value = department || '';
                    document.getElementById('edit_phone').value = phone || '';
                    
                    // Reset validation state
                    const editForm = document.getElementById('editUserForm');
                    editForm.classList.remove('was-validated');
                    const inputs = editForm.querySelectorAll('.form-control');
                    inputs.forEach(input => {
                        input.classList.remove('is-invalid', 'is-valid');
                    });
                });
            });

            // Form validation for add user form
            const addUserForm = document.getElementById('addUserForm');
            addUserForm.addEventListener('submit', function(event) {
                if (!addUserForm.checkValidity()) {
                    event.preventDefault();
                    event.stopPropagation();
                }
                addUserForm.classList.add('was-validated');
            });

            // Form validation for edit user form
            const editUserForm = document.getElementById('editUserForm');
            editUserForm.addEventListener('submit', function(event) {
                if (!editUserForm.checkValidity()) {
                    event.preventDefault();
                    event.stopPropagation();
                }
                editUserForm.classList.add('was-validated');
            });

            // Real-time validation for add form
            const addFormInputs = addUserForm.querySelectorAll('.form-control');
            addFormInputs.forEach(input => {
                input.addEventListener('input', function() {
                    if (input.checkValidity()) {
                        input.classList.remove('is-invalid');
                        input.classList.add('is-valid');
                    } else {
                        input.classList.remove('is-valid');
                        input.classList.add('is-invalid');
                    }
                });
            });

            // Real-time validation for edit form
            const editFormInputs = editUserForm.querySelectorAll('.form-control');
            editFormInputs.forEach(input => {
                input.addEventListener('input', function() {
                    if (input.checkValidity()) {
                        input.classList.remove('is-invalid');
                        input.classList.add('is-valid');
                    } else {
                        input.classList.remove('is-valid');
                        input.classList.add('is-invalid');
                    }
                });
            });

            // Reset form when modal is closed
            const addUserModal = document.getElementById('addUserModal');
            addUserModal.addEventListener('hidden.bs.modal', function () {
                addUserForm.reset();
                addUserForm.classList.remove('was-validated');
                const inputs = addUserForm.querySelectorAll('.form-control');
                inputs.forEach(input => {
                    input.classList.remove('is-invalid', 'is-valid');
                });
            });

            const editUserModal = document.getElementById('editUserModal');
            editUserModal.addEventListener('hidden.bs.modal', function () {
                editUserForm.classList.remove('was-validated');
                const inputs = editUserForm.querySelectorAll('.form-control');
                inputs.forEach(input => {
                    input.classList.remove('is-invalid', 'is-valid');
                });
            });

            // Simple confirmation for all action links
            const actionLinks = document.querySelectorAll('a[href*="action="]');
            actionLinks.forEach(link => {
                link.addEventListener('click', function(e) {
                    if (!confirm('Are you sure you want to perform this action?')) {
                        e.preventDefault();
                    }
                });
            });

            // Phone number formatting helper
            function formatEthiopianPhone(phone) {
                // Remove all non-digit characters except +
                let cleaned = phone.replace(/[^\d+]/g, '');
                
                // Format based on input
                if (cleaned.startsWith('+2519') && cleaned.length === 13) {
                    return cleaned; // Already in international format
                } else if (cleaned.startsWith('09') && cleaned.length === 10) {
                    return '+251' + cleaned.substring(1); // Convert to international format
                } else if (cleaned.startsWith('011') && (cleaned.length === 9 || cleaned.length === 10)) {
                    return cleaned; // Keep landline format
                }
                return phone; // Return original if doesn't match patterns
            }

            // Auto-format phone numbers on blur
            const phoneInputs = document.querySelectorAll('input[name="phone"]');
            phoneInputs.forEach(input => {
                input.addEventListener('blur', function() {
                    if (this.value.trim()) {
                        const formatted = formatEthiopianPhone(this.value);
                        if (formatted !== this.value) {
                            this.value = formatted;
                            // Trigger validation after formatting
                            if (this.checkValidity()) {
                                this.classList.remove('is-invalid');
                                this.classList.add('is-valid');
                            }
                        }
                    }
                });
            });
        });
    </script>
</body>
</html>