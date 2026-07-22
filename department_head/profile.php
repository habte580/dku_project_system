<?php
require_once '../config/config.php';
checkRole(['department_head']);

$user_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Get department head details
$query = "SELECT * FROM users WHERE user_id = :user_id";
$stmt = $db->prepare($query);
$stmt->bindParam(":user_id", $user_id);
$stmt->execute();
$department_head = $stmt->fetch(PDO::FETCH_ASSOC);

// Handle profile update
if ($_POST && isset($_POST['update_profile'])) {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $department = trim($_POST['department']);
    
    // Validate required fields
    if (empty($first_name) || empty($last_name) || empty($email)) {
        $error = "First name, last name, and email are required!";
    } else {
        // Check if email already exists (excluding current user)
        $email_check = "SELECT user_id FROM users WHERE email = :email AND user_id != :user_id";
        $email_stmt = $db->prepare($email_check);
        $email_stmt->bindParam(":email", $email);
        $email_stmt->bindParam(":user_id", $user_id);
        $email_stmt->execute();
        
        if ($email_stmt->rowCount() > 0) {
            $error = "Email address is already in use by another user!";
        } else {
            // Handle profile photo upload
            $profile_image = $department_head['profile_image']; // Keep existing image by default
            
            if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] == 0) {
                $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
                $max_size = 2 * 1024 * 1024; // 2MB
                
                $file_type = $_FILES['profile_image']['type'];
                $file_size = $_FILES['profile_image']['size'];
                
                if (in_array($file_type, $allowed_types)) {
                    if ($file_size <= $max_size) {
                        // Generate unique filename
                        $file_extension = pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION);
                        $new_filename = 'profile_' . $user_id . '_' . time() . '.' . $file_extension;
                        $upload_path = '../assets/uploads/profiles/' . $new_filename;
                        
                        // Create directory if it doesn't exist
                        if (!is_dir('../assets/uploads/profiles/')) {
                            mkdir('../assets/uploads/profiles/', 0777, true);
                        }
                        
                        if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $upload_path)) {
                            // Delete old profile image if it exists and is not the default
                            if (!empty($department_head['profile_image']) && file_exists($department_head['profile_image'])) {
                                unlink($department_head['profile_image']);
                            }
                            $profile_image = $upload_path;
                        } else {
                            $error = "Failed to upload profile image!";
                        }
                    } else {
                        $error = "Profile image must be less than 2MB!";
                    }
                } else {
                    $error = "Only JPG, PNG, and GIF images are allowed!";
                }
            }
            
            if (empty($error)) {
                // Update profile
                $update_query = "UPDATE users SET first_name = :first_name, last_name = :last_name, 
                                email = :email, phone = :phone, department = :department, 
                                profile_image = :profile_image 
                                WHERE user_id = :user_id";
                $update_stmt = $db->prepare($update_query);
                $update_stmt->bindParam(":first_name", $first_name);
                $update_stmt->bindParam(":last_name", $last_name);
                $update_stmt->bindParam(":email", $email);
                $update_stmt->bindParam(":phone", $phone);
                $update_stmt->bindParam(":department", $department);
                $update_stmt->bindParam(":profile_image", $profile_image);
                $update_stmt->bindParam(":user_id", $user_id);
                
                if ($update_stmt->execute()) {
                    $success = "Profile updated successfully!";
                    
                    // Update session data
                    $_SESSION['first_name'] = $first_name;
                    $_SESSION['last_name'] = $last_name;
                    $_SESSION['email'] = $email;
                    $_SESSION['department'] = $department;
                    
                    // Refresh department head data
                    $stmt->execute();
                    $department_head = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    logActivity('profile_update', "Updated department head profile");
                } else {
                    $error = "Error updating profile!";
                }
            }
        }
    }
}

// Handle photo removal
if ($_POST && isset($_POST['remove_photo'])) {
    if (!empty($department_head['profile_image']) && file_exists($department_head['profile_image'])) {
        unlink($department_head['profile_image']);
    }
    
    $remove_query = "UPDATE users SET profile_image = NULL WHERE user_id = :user_id";
    $remove_stmt = $db->prepare($remove_query);
    $remove_stmt->bindParam(":user_id", $user_id);
    
    if ($remove_stmt->execute()) {
        $success = "Profile photo removed successfully!";
        // Refresh department head data
        $stmt->execute();
        $department_head = $stmt->fetch(PDO::FETCH_ASSOC);
        logActivity('photo_remove', "Removed profile photo");
    } else {
        $error = "Error removing profile photo!";
    }
}

// Get department statistics
$stats_query = "SELECT 
    COUNT(*) as total_students,
    COUNT(*) as total_projects,
    SUM(CASE WHEN p.status = 'completed' THEN 1 ELSE 0 END) as completed_projects,
    COUNT(DISTINCT CASE WHEN u.role = 'advisor' THEN u.user_id END) as total_advisors,
    COUNT(DISTINCT CASE WHEN u.role = 'coordinator' THEN u.user_id END) as total_coordinators
    FROM users u 
    LEFT JOIN projects p ON u.user_id = p.student_id 
    WHERE u.department = :department AND u.role = 'student'";
$stats_stmt = $db->prepare($stats_query);
$stats_stmt->bindParam(":department", $department_head['department']);
$stats_stmt->execute();
$stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - DKU Project System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700;800;900&family=Playfair+Display:wght@400;500;600;700&display=swap" rel="stylesheet">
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
            font-family: 'Montserrat', sans-serif;
            background: linear-gradient(135deg, #f5f7fb 0%, #e8eaf6 100%);
            color: #333;
            overflow-x: hidden;
            min-height: 100vh;
        }

        .back-home {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1000;
            background: linear-gradient(135deg, var(--primary-blue), var(--accent-blue));
            color: white;
            text-decoration: none;
            padding: 12px 24px;
            border-radius: 50px;
            font-weight: 600;
            font-size: 0.9rem;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
            border: 2px solid rgba(255, 255, 255, 0.3);
        }

        .back-home:hover {
            transform: translateY(-3px);
            background: linear-gradient(135deg, var(--accent-blue), var(--primary-blue));
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.3);
            color: var(--gold);
        }

        .sidebar {
            background: linear-gradient(180deg, var(--primary-blue) 0%, var(--accent-blue) 100%);
            color: white;
            height: 100vh;
            position: fixed;
            padding-top: 30px;
            box-shadow: 4px 0 20px rgba(0,0,0,0.15);
            border-right: 3px solid var(--gold);
            overflow-y: auto;
        }

        .sidebar .nav-link {
            color: rgba(255,255,255,0.85);
            padding: 15px 20px;
            margin: 8px 15px;
            border-radius: 12px;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
            font-weight: 500;
            border: 1px solid transparent;
        }

        .sidebar .nav-link:hover {
            background: rgba(255,255,255,0.15);
            color: white;
            transform: translateX(8px);
            border-color: rgba(255,255,255,0.2);
        }

        .sidebar .nav-link.active {
            background: linear-gradient(135deg, var(--gold), var(--dark-gold));
            color: var(--primary-blue);
            font-weight: 700;
            transform: translateX(8px);
            box-shadow: 0 4px 15px rgba(255, 215, 0, 0.3);
        }

        .sidebar .nav-link i {
            width: 25px;
            text-align: center;
            margin-right: 12px;
            font-size: 1.1rem;
        }

        .main-content {
            margin-left: 280px;
            padding: 30px;
            transition: all 0.3s ease;
        }

        .dashboard-header {
            background: linear-gradient(135deg, rgba(255,255,255,0.95) 0%, rgba(255,255,255,0.98) 100%);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            border-left: 5px solid var(--gold);
            position: relative;
            overflow: hidden;
        }

        .dashboard-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary-blue), var(--gold), var(--accent-blue));
        }

        .stat-card {
            background: linear-gradient(135deg, #ffffff 0%, #f8f9ff 100%);
            border-radius: 18px;
            padding: 30px;
            margin-bottom: 25px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            border: 1px solid rgba(255,255,255,0.8);
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary-blue), var(--gold));
            transform: scaleX(0);
            transition: transform 0.4s ease;
        }

        .stat-card:hover {
            transform: translateY(-10px) scale(1.02);
            box-shadow: 0 20px 40px rgba(0,0,0,0.15);
        }

        .stat-card:hover::before {
            transform: scaleX(1);
        }

        .stat-card.primary { border-top: 4px solid var(--primary-blue); }
        .stat-card.success { border-top: 4px solid #28a745; }
        .stat-card.info { border-top: 4px solid #17a2b8; }
        .stat-card.warning { border-top: 4px solid var(--gold); }
        .stat-card.danger { border-top: 4px solid #dc3545; }

        .stat-number {
            font-size: 2.8rem;
            font-weight: 800;
            margin-bottom: 8px;
            background: linear-gradient(135deg, var(--primary-blue), var(--accent-blue));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            line-height: 1;
        }

        .stat-label {
            color: #6c757d;
            font-size: 0.95rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .stat-icon {
            font-size: 3rem;
            opacity: 0.9;
            float: right;
            color: var(--primary-blue);
            margin-top: -10px;
        }

        .dashboard-card {
            background: linear-gradient(135deg, #ffffff 0%, #f8f9ff 100%);
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            position: relative;
            overflow: hidden;
            border: 1px solid rgba(255,255,255,0.8);
        }

        .dashboard-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary-blue), var(--gold));
        }

        .dashboard-card .card-header {
            background: transparent;
            border-bottom: 2px solid #f0f0f0;
            padding: 20px 0;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .dashboard-card .card-title {
            font-weight: 800;
            color: var(--primary-blue);
            margin: 0;
            font-family: 'Playfair Display', serif;
            font-size: 1.4rem;
        }

        .user-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-blue), var(--accent-blue));
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            color: white;
            box-shadow: 0 6px 15px rgba(0,0,0,0.2);
            font-size: 1.2rem;
            border: 3px solid white;
            overflow: hidden;
        }

        .user-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .user-avatar-large {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-blue), var(--accent-blue));
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            color: white;
            font-size: 3rem;
            margin: 0 auto 20px;
            overflow: hidden;
            position: relative;
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
            border: 4px solid white;
        }

        .user-avatar-large img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .photo-actions {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            background: rgba(0,0,0,0.7);
            padding: 10px;
            display: flex;
            justify-content: center;
            gap: 15px;
            opacity: 0;
            transition: opacity 0.3s;
        }

        .user-avatar-large:hover .photo-actions {
            opacity: 1;
        }

        .photo-btn {
            background: none;
            border: none;
            color: white;
            cursor: pointer;
            padding: 8px;
            border-radius: 5px;
            transition: background 0.3s;
            font-size: 1.1rem;
        }

        .photo-btn:hover {
            background: rgba(255,255,255,0.2);
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-blue), var(--accent-blue));
            border: none;
            border-radius: 10px;
            padding: 12px 24px;
            font-weight: 600;
            transition: all 0.3s ease;
            font-size: 0.95rem;
            box-shadow: 0 4px 15px rgba(26, 35, 126, 0.2);
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(26, 35, 126, 0.3);
            background: linear-gradient(135deg, var(--accent-blue), var(--primary-blue));
        }

        .btn-warning {
            background: linear-gradient(135deg, var(--gold), var(--dark-gold));
            border: none;
            border-radius: 10px;
            padding: 12px 24px;
            font-weight: 600;
            transition: all 0.3s ease;
            color: var(--primary-blue);
        }

        .btn-warning:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(255, 215, 0, 0.3);
        }

        .form-control {
            border-radius: 10px;
            padding: 12px 15px;
            border: 1px solid #e0e0e0;
            transition: all 0.3s;
            font-size: 0.95rem;
        }

        .form-control:focus {
            border-color: var(--primary-blue);
            box-shadow: 0 0 0 0.2rem rgba(26, 35, 126, 0.15);
        }

        .form-label {
            font-weight: 600;
            color: var(--primary-blue);
            margin-bottom: 8px;
        }

        .alert {
            border-radius: 15px;
            border: none;
            padding: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            border-left: 4px solid;
        }

        .alert-success {
            background: linear-gradient(135deg, rgba(40, 167, 69, 0.1) 0%, rgba(40, 167, 69, 0.05) 100%);
            color: #155724;
            border-left-color: #28a745;
        }

        .alert-danger {
            background: linear-gradient(135deg, rgba(220, 53, 69, 0.1) 0%, rgba(220, 53, 69, 0.05) 100%);
            color: #721c24;
            border-left-color: #dc3545;
        }

        .profile-section {
            background: linear-gradient(135deg, #ffffff 0%, #f8f9ff 100%);
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            border-left: 4px solid var(--primary-blue);
        }

        .table {
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        }

        .table th {
            background: linear-gradient(135deg, var(--primary-blue), var(--accent-blue));
            color: white;
            border: none;
            padding: 15px;
            font-weight: 600;
        }

        .table td {
            padding: 15px;
            border-color: #f0f0f0;
            vertical-align: middle;
            transition: all 0.3s ease;
        }

        .table tr:hover td {
            background: rgba(232, 234, 246, 0.3);
        }

        .department-badge {
            background: linear-gradient(135deg, var(--primary-blue), var(--accent-blue));
            color: white;
            padding: 8px 16px;
            border-radius: 25px;
            font-size: 0.85rem;
            font-weight: 700;
            box-shadow: 0 4px 12px rgba(26, 35, 126, 0.3);
            border: 2px solid rgba(255,255,255,0.3);
        }

        /* Responsive Design */
        @media (max-width: 1200px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }
            .main-content {
                margin-left: 0;
            }
            .back-home {
                position: relative;
                top: auto;
                right: auto;
                margin-bottom: 20px;
                display: inline-block;
            }
        }

        @media (max-width: 768px) {
            .stat-number {
                font-size: 2.2rem;
            }
            .main-content {
                padding: 20px;
            }
            .user-avatar-large {
                width: 120px;
                height: 120px;
                font-size: 2.5rem;
            }
        }

        /* Animation Classes */
        .fade-in {
            animation: fadeIn 0.8s ease-in-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .pulse {
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }
    </style>
</head>
<body>
    <a href="index.php" class="back-home">
        <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
    </a>

    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 d-md-block sidebar collapse">
                <div class="position-sticky pt-3">
                    <div class="text-center mb-5">
                        <div class="user-avatar mx-auto mb-3">
                            <?php if (!empty($department_head['profile_image'])): ?>
                                <img src="<?php echo $department_head['profile_image']; ?>" alt="Profile Photo">
                            <?php else: ?>
                                <?php echo strtoupper(substr($_SESSION['first_name'], 0, 1) . substr($_SESSION['last_name'], 0, 1)); ?>
                            <?php endif; ?>
                        </div>
                        <h5 class="mb-1"><?php echo $_SESSION['first_name'] . ' ' . $_SESSION['last_name']; ?></h5>
                        <p class="text-light mb-0">Department Head</p>
                        <span class="badge bg-warning mt-2"><?php echo $department_head['department']; ?></span>
                        <hr style="border-color: rgba(255,255,255,0.3);">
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
                            <a class="nav-link" href="manage_staff.php">
                                <i class="fas fa-users"></i> Manage Staff
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="profile.php">
                                <i class="fas fa-user-circle"></i> My Profile
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="change_password.php">
                                <i class="fas fa-key"></i> Change Password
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
                <div class="dashboard-header fade-in">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h1 class="h2 mb-2">My Profile</h1>
                            <p class="text-muted mb-0">Manage your personal information and account settings</p>
                            <div class="mt-3">
                                <span class="department-badge">
                                    <i class="fas fa-building me-2"></i><?php echo $department_head['department']; ?> Department
                                </span>
                                <span class="badge bg-light text-dark ms-2">
                                    <i class="fas fa-user-cog me-1"></i>Department Head
                                </span>
                            </div>
                        </div>
                        <div class="col-md-4 text-end">
                            <div class="d-flex align-items-center justify-content-end">
                                <div class="me-3 text-end">
                                    <small class="text-muted">Last login:</small>
                                    <div class="fw-bold"><?php echo date('M j, Y g:i A'); ?></div>
                                    <small class="text-muted">Head since <?php echo date('M Y', strtotime($department_head['created_at'])); ?></small>
                                </div>
                                <div class="user-avatar pulse">
                                    <?php if (!empty($department_head['profile_image'])): ?>
                                        <img src="<?php echo $department_head['profile_image']; ?>" alt="Profile Photo">
                                    <?php else: ?>
                                        <?php echo strtoupper(substr($_SESSION['first_name'], 0, 1) . substr($_SESSION['last_name'], 0, 1)); ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if ($success): ?>
                    <div class="alert alert-success fade-in d-flex align-items-center">
                        <i class="fas fa-check-circle me-3 fs-4"></i>
                        <div class="fw-bold"><?php echo $success; ?></div>
                    </div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger fade-in d-flex align-items-center">
                        <i class="fas fa-exclamation-triangle me-3 fs-4"></i>
                        <div class="fw-bold"><?php echo $error; ?></div>
                    </div>
                <?php endif; ?>

                <!-- Statistics -->
                <div class="row fade-in">
                    <div class="col-xl-3 col-md-6">
                        <div class="stat-card primary">
                            <div class="stat-number"><?php echo $stats['total_students'] ?: 0; ?></div>
                            <div class="stat-label">Total Students</div>
                            <div class="stat-icon">
                                <i class="fas fa-user-graduate"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6">
                        <div class="stat-card success">
                            <div class="stat-number"><?php echo $stats['total_projects'] ?: 0; ?></div>
                            <div class="stat-label">Total Projects</div>
                            <div class="stat-icon">
                                <i class="fas fa-project-diagram"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6">
                        <div class="stat-card info">
                            <div class="stat-number"><?php echo $stats['completed_projects'] ?: 0; ?></div>
                            <div class="stat-label">Completed</div>
                            <div class="stat-icon">
                                <i class="fas fa-check-circle"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6">
                        <div class="stat-card warning">
                            <div class="stat-number"><?php echo $stats['total_advisors'] ?: 0; ?></div>
                            <div class="stat-label">Advisors</div>
                            <div class="stat-icon">
                                <i class="fas fa-chalkboard-teacher"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <!-- Profile Information -->
                    <div class="col-lg-8">
                        <div class="profile-section">
                            <div class="text-center mb-4">
                                <div class="user-avatar-large">
                                    <?php if (!empty($department_head['profile_image'])): ?>
                                        <img src="<?php echo $department_head['profile_image']; ?>" alt="Profile Photo">
                                        <div class="photo-actions">
                                            <button type="button" class="photo-btn" onclick="document.getElementById('profile_image').click()">
                                                <i class="fas fa-camera"></i>
                                            </button>
                                            <form method="POST" style="display: inline;">
                                                <button type="submit" name="remove_photo" class="photo-btn" onclick="return confirm('Are you sure you want to remove your profile photo?')">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    <?php else: ?>
                                        <?php echo strtoupper(substr($department_head['first_name'], 0, 1) . substr($department_head['last_name'], 0, 1)); ?>
                                    <?php endif; ?>
                                </div>
                                <h3 class="fw-bold"><?php echo $department_head['first_name'] . ' ' . $department_head['last_name']; ?></h3>
                                <p class="text-muted">Department Head • <?php echo $department_head['department']; ?> Department</p>
                            </div>

                            <form method="POST" enctype="multipart/form-data">
                                <h4 class="mb-4"><i class="fas fa-user-edit me-2 text-primary"></i>Personal Information</h4>
                                
                                <!-- Profile Photo Upload -->
                                <div class="mb-4">
                                    <label class="form-label fw-medium">Profile Photo</label>
                                    <input type="file" class="form-control" id="profile_image" name="profile_image" accept="image/*">
                                    <div class="form-text">Max file size: 2MB. Allowed formats: JPG, PNG, GIF</div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-medium">First Name</label>
                                        <input type="text" class="form-control" name="first_name" 
                                               value="<?php echo htmlspecialchars($department_head['first_name']); ?>" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-medium">Last Name</label>
                                        <input type="text" class="form-control" name="last_name" 
                                               value="<?php echo htmlspecialchars($department_head['last_name']); ?>" required>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-medium">Email Address</label>
                                        <input type="email" class="form-control" name="email" 
                                               value="<?php echo htmlspecialchars($department_head['email']); ?>" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-medium">Phone Number</label>
                                        <input type="tel" class="form-control" name="phone" 
                                               value="<?php echo htmlspecialchars($department_head['phone'] ?: ''); ?>">
                                    </div>
                                </div>
                                <div class="mb-4">
                                    <label class="form-label fw-medium">Department</label>
                                    <input type="text" class="form-control" name="department" 
                                           value="<?php echo htmlspecialchars($department_head['department'] ?: ''); ?>" required>
                                </div>
                                <div class="d-flex justify-content-end">
                                    <button type="submit" name="update_profile" class="btn btn-primary px-4">
                                        <i class="fas fa-save me-2"></i> Update Profile
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Account Information -->
                    <div class="col-lg-4">
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h5 class="card-title"><i class="fas fa-info-circle me-2 text-info"></i>Account Information</h5>
                            </div>
                            <div class="card-body">
                                <table class="table table-borderless">
                                    <tr>
                                        <td><strong>Username:</strong></td>
                                        <td><?php echo $department_head['username']; ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Role:</strong></td>
                                        <td><span class="badge bg-primary">Department Head</span></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Status:</strong></td>
                                        <td>
                                            <span class="badge bg-<?php echo $department_head['status'] == 'active' ? 'success' : 'secondary'; ?>">
                                                <?php echo ucfirst($department_head['status']); ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td><strong>Member Since:</strong></td>
                                        <td><?php echo date('M d, Y', strtotime($department_head['created_at'])); ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Last Login:</strong></td>
                                        <td><?php echo date('M d, Y g:i A'); ?></td>
                                    </tr>
                                </table>
                            </div>
                        </div>

                        <!-- Quick Actions -->
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h5 class="card-title"><i class="fas fa-bolt me-2 text-success"></i>Quick Actions</h5>
                            </div>
                            <div class="card-body">
                                <div class="d-grid gap-2">
                                    <a href="assign_coordinators.php" class="btn btn-outline-primary text-start">
                                        <i class="fas fa-user-tie me-2"></i> Assign Coordinators
                                    </a>
                                    <a href="assign_examiners.php" class="btn btn-outline-success text-start">
                                        <i class="fas fa-user-check me-2"></i> Assign Examiners
                                    </a>
                                    <a href="view_results.php" class="btn btn-outline-info text-start">
                                        <i class="fas fa-chart-bar me-2"></i> View Results
                                    </a>
                                    <a href="department_reports.php" class="btn btn-outline-warning text-start">
                                        <i class="fas fa-file-alt me-2"></i> Department Reports
                                    </a>
                                    <a href="manage_staff.php" class="btn btn-outline-danger text-start">
                                        <i class="fas fa-users me-2"></i> Manage Staff
                                    </a>
                                    <a href="change_password.php" class="btn btn-outline-secondary text-start">
                                        <i class="fas fa-key me-2"></i> Change Password
                                    </a>
                                </div>
                            </div>
                        </div>

                        <!-- System Information -->
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h5 class="card-title"><i class="fas fa-cog me-2 text-secondary"></i>System Information</h5>
                            </div>
                            <div class="card-body">
                                <div class="small text-muted">
                                    <p><strong>Exam Weight:</strong> 70%</p>
                                    <p><strong>Current Session:</strong> Department Head Dashboard</p>
                                    <p><strong>System Version:</strong> 2.1.0</p>
                                    <p><strong>Last Updated:</strong> <?php echo date('M d, Y'); ?></p>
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
        // Enhanced animations for page elements
        document.addEventListener('DOMContentLoaded', function() {
            // Animate stat cards with staggered delay
            const statCards = document.querySelectorAll('.stat-card');
            statCards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(30px) scale(0.95)';
                
                setTimeout(() => {
                    card.style.transition = 'all 0.6s cubic-bezier(0.4, 0, 0.2, 1)';
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0) scale(1)';
                }, index * 150);
            });

            // Add hover effects to interactive elements
            const interactiveElements = document.querySelectorAll('.btn, .nav-link');
            interactiveElements.forEach(element => {
                element.addEventListener('mouseenter', function() {
                    this.style.transform = 'scale(1.03)';
                });
                element.addEventListener('mouseleave', function() {
                    this.style.transform = 'scale(1)';
                });
            });

            // Add click animation to buttons
            const buttons = document.querySelectorAll('.btn');
            buttons.forEach(button => {
                button.addEventListener('click', function() {
                    this.style.transform = 'scale(0.95)';
                    setTimeout(() => {
                        this.style.transform = 'scale(1)';
                    }, 150);
                });
            });

            // Preview profile image before upload
            const profileImageInput = document.getElementById('profile_image');
            if (profileImageInput) {
                profileImageInput.addEventListener('change', function(e) {
                    const file = e.target.files[0];
                    if (file) {
                        const reader = new FileReader();
                        reader.onload = function(e) {
                            // You could add a preview functionality here if needed
                            console.log('File selected:', file.name);
                        }
                        reader.readAsDataURL(file);
                    }
                });
            }
        });
    </script>
</body>
</html>