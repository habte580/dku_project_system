<?php
require_once '../config/config.php';
checkRole(['coordinator']);

$user_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Get coordinator details
$query = "SELECT * FROM users WHERE user_id = :user_id";
$stmt = $db->prepare($query);
$stmt->bindParam(":user_id", $user_id);
$stmt->execute();
$coordinator = $stmt->fetch(PDO::FETCH_ASSOC);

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
            $profile_image = $coordinator['profile_image']; // Keep existing image by default
            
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
                            if (!empty($coordinator['profile_image']) && file_exists($coordinator['profile_image'])) {
                                unlink($coordinator['profile_image']);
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
                    
                    // Refresh coordinator data
                    $stmt->execute();
                    $coordinator = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    logActivity('profile_update', "Updated coordinator profile");
                } else {
                    $error = "Error updating profile!";
                }
            }
        }
    }
}

// Handle password change
if ($_POST && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Verify current password
    if (!password_verify($current_password, $coordinator['password'])) {
        $error = "Current password is incorrect!";
    } elseif ($new_password !== $confirm_password) {
        $error = "New passwords do not match!";
    } elseif (strlen($new_password) < 6) {
        $error = "New password must be at least 6 characters long!";
    } else {
        // Update password
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $password_query = "UPDATE users SET password = :password WHERE user_id = :user_id";
        $password_stmt = $db->prepare($password_query);
        $password_stmt->bindParam(":password", $hashed_password);
        $password_stmt->bindParam(":user_id", $user_id);
        
        if ($password_stmt->execute()) {
            $success = "Password changed successfully!";
            logActivity('password_change', "Changed coordinator password");
        } else {
            $error = "Error changing password!";
        }
    }
}

// Handle photo removal
if ($_POST && isset($_POST['remove_photo'])) {
    if (!empty($coordinator['profile_image']) && file_exists($coordinator['profile_image'])) {
        unlink($coordinator['profile_image']);
    }
    
    $remove_query = "UPDATE users SET profile_image = NULL WHERE user_id = :user_id";
    $remove_stmt = $db->prepare($remove_query);
    $remove_stmt->bindParam(":user_id", $user_id);
    
    if ($remove_stmt->execute()) {
        $success = "Profile photo removed successfully!";
        // Refresh coordinator data
        $stmt->execute();
        $coordinator = $stmt->fetch(PDO::FETCH_ASSOC);
        logActivity('photo_remove', "Removed profile photo");
    } else {
        $error = "Error removing profile photo!";
    }
}

// Get coordinator statistics
$stats_query = "SELECT 
    COUNT(*) as total_projects,
    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_projects,
    SUM(CASE WHEN status = 'title_submitted' THEN 1 ELSE 0 END) as pending_titles,
    COUNT(DISTINCT student_id) as total_students
    FROM projects WHERE coordinator_id = :coordinator_id";
$stats_stmt = $db->prepare($stats_query);
$stats_stmt->bindParam(":coordinator_id", $user_id);
$stats_stmt->execute();
$stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);

// Get additional coordinator stats
$advisor_stats_query = "SELECT COUNT(*) as total_advisors FROM users WHERE role = 'advisor' AND department = :department";
$advisor_stmt = $db->prepare($advisor_stats_query);
$advisor_stmt->bindParam(":department", $coordinator['department']);
$advisor_stmt->execute();
$advisor_stats = $advisor_stmt->fetch(PDO::FETCH_ASSOC);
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
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            border: 1px solid rgba(255,255,255,0.8);
            position: relative;
            overflow: hidden;
            border-top: 4px solid;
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
            transform: translateY(-8px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.15);
        }

        .stat-card:hover::before {
            transform: scaleX(1);
        }

        .stat-card.primary { border-top-color: var(--primary-blue); }
        .stat-card.success { border-top-color: #28a745; }
        .stat-card.info { border-top-color: #17a2b8; }
        .stat-card.warning { border-top-color: var(--gold); }

        .stat-number {
            font-size: 2.5rem;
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
            font-size: 0.9rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .stat-icon {
            font-size: 2.5rem;
            opacity: 0.9;
            float: right;
            color: var(--primary-blue);
            margin-top: -10px;
        }

        .profile-card {
            background: linear-gradient(135deg, #ffffff 0%, #f8f9ff 100%);
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            position: relative;
            overflow: hidden;
            border: 1px solid rgba(255,255,255,0.8);
        }

        .profile-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary-blue), var(--gold));
        }

        .user-avatar {
            width: 50px;
            height: 50px;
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
            border: 5px solid white;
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

        .form-control {
            border-radius: 10px;
            padding: 12px 15px;
            border: 2px solid #e8eaf6;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            border-color: var(--primary-blue);
            box-shadow: 0 0 0 0.2rem rgba(26, 35, 126, 0.25);
        }

        .alert {
            border-radius: 15px;
            border: none;
            padding: 15px 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .profile-section {
            background: linear-gradient(135deg, #f8f9ff 0%, #f0f2ff 100%);
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 30px;
            border-left: 4px solid var(--primary-blue);
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        }

        .info-card {
            background: linear-gradient(135deg, #f8f9ff 0%, #e8eaf6 100%);
            border-radius: 15px;
            padding: 20px;
            border-left: 4px solid var(--primary-blue);
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            margin-bottom: 20px;
        }

        .info-label {
            font-size: 0.9rem;
            color: #6c757d;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .info-value {
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--primary-blue);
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
            .main-content {
                padding: 20px;
            }
            .stat-number {
                font-size: 2rem;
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
                            <?php if (!empty($coordinator['profile_image'])): ?>
                                <img src="<?php echo $coordinator['profile_image']; ?>" alt="Profile Photo">
                            <?php else: ?>
                                <?php echo strtoupper(substr($coordinator['first_name'], 0, 1) . substr($coordinator['last_name'], 0, 1)); ?>
                            <?php endif; ?>
                        </div>
                        <h5 class="mb-1"><?php echo htmlspecialchars($coordinator['first_name'] . ' ' . $coordinator['last_name']); ?></h5>
                        <p class="text-light mb-0">Coordinator</p>
                        <span class="badge bg-warning mt-2"><?php echo htmlspecialchars($coordinator['department']); ?></span>
                        <hr style="border-color: rgba(255,255,255,0.3);">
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
                            <a class="nav-link" href="manage_commint.php">
                                <i class="fas fa-users"></i> Manage Committee
                            </a>
                        </li>
                        <li class="nav-item mt-3">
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
                                    <i class="fas fa-building me-2"></i><?php echo htmlspecialchars($coordinator['department']); ?> Department
                                </span>
                            </div>
                        </div>
                        <div class="col-md-4 text-end">
                            <div class="d-flex align-items-center justify-content-end">
                                <div class="me-3 text-end">
                                    <small class="text-muted">Last updated:</small>
                                    <div class="fw-bold"><?php echo date('M j, Y g:i A', strtotime($coordinator['updated_at'] ?? 'now')); ?></div>
                                </div>
                                <div class="user-avatar pulse">
                                    <?php if (!empty($coordinator['profile_image'])): ?>
                                        <img src="<?php echo $coordinator['profile_image']; ?>" alt="Profile Photo">
                                    <?php else: ?>
                                        <?php echo strtoupper(substr($coordinator['first_name'], 0, 1) . substr($coordinator['last_name'], 0, 1)); ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Success/Error Messages -->
                <?php if ($success): ?>
                    <div class="alert alert-success alert-dismissible fade show fade-in" role="alert">
                        <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show fade-in" role="alert">
                        <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <!-- Statistics -->
                <div class="row fade-in">
                    <div class="col-md-3">
                        <div class="stat-card primary">
                            <div class="stat-number"><?php echo $stats['total_projects'] ?: 0; ?></div>
                            <div class="stat-label">Total Projects</div>
                            <div class="stat-icon">
                                <i class="fas fa-project-diagram"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card success">
                            <div class="stat-number"><?php echo $stats['completed_projects'] ?: 0; ?></div>
                            <div class="stat-label">Completed</div>
                            <div class="stat-icon">
                                <i class="fas fa-check-circle"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card info">
                            <div class="stat-number"><?php echo $stats['pending_titles'] ?: 0; ?></div>
                            <div class="stat-label">Pending Titles</div>
                            <div class="stat-icon">
                                <i class="fas fa-clock"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card warning">
                            <div class="stat-number"><?php echo $advisor_stats['total_advisors'] ?: 0; ?></div>
                            <div class="stat-label">Total Advisors</div>
                            <div class="stat-icon">
                                <i class="fas fa-user-tie"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <!-- Profile Information -->
                    <div class="col-lg-8">
                        <div class="profile-section fade-in">
                            <div class="text-center mb-4">
                                <div class="user-avatar-large">
                                    <?php if (!empty($coordinator['profile_image'])): ?>
                                        <img src="<?php echo $coordinator['profile_image']; ?>" alt="Profile Photo">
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
                                        <?php echo strtoupper(substr($coordinator['first_name'], 0, 1) . substr($coordinator['last_name'], 0, 1)); ?>
                                    <?php endif; ?>
                                </div>
                                <h3 class="fw-bold"><?php echo $coordinator['first_name'] . ' ' . $coordinator['last_name']; ?></h3>
                                <p class="text-muted">Coordinator • <?php echo $coordinator['department']; ?> Department</p>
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
                                               value="<?php echo htmlspecialchars($coordinator['first_name']); ?>" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-medium">Last Name</label>
                                        <input type="text" class="form-control" name="last_name" 
                                               value="<?php echo htmlspecialchars($coordinator['last_name']); ?>" required>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-medium">Email Address</label>
                                        <input type="email" class="form-control" name="email" 
                                               value="<?php echo htmlspecialchars($coordinator['email']); ?>" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-medium">Phone Number</label>
                                        <input type="tel" class="form-control" name="phone" 
                                               value="<?php echo htmlspecialchars($coordinator['phone'] ?: ''); ?>">
                                    </div>
                                </div>
                                <div class="mb-4">
                                    <label class="form-label fw-medium">Department</label>
                                    <input type="text" class="form-control" name="department" 
                                           value="<?php echo htmlspecialchars($coordinator['department'] ?: ''); ?>">
                                </div>
                                <div class="d-flex justify-content-end">
                                    <button type="submit" name="update_profile" class="btn btn-primary px-4">
                                        <i class="fas fa-save me-2"></i> Update Profile
                                    </button>
                                </div>
                            </form>
                        </div>

                        <!-- Change Password -->
                        <div class="profile-section fade-in">
                            <h4 class="mb-4"><i class="fas fa-lock me-2 text-warning"></i>Change Password</h4>
                            <form method="POST">
                                <div class="row">
                                    <div class="col-md-12 mb-3">
                                        <label class="form-label fw-medium">Current Password</label>
                                        <input type="password" class="form-control" name="current_password" required>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-medium">New Password</label>
                                        <input type="password" class="form-control" name="new_password" required 
                                               minlength="6">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-medium">Confirm New Password</label>
                                        <input type="password" class="form-control" name="confirm_password" required 
                                               minlength="6">
                                    </div>
                                </div>
                                <div class="d-flex justify-content-end">
                                    <button type="submit" name="change_password" class="btn btn-warning px-4">
                                        <i class="fas fa-key me-2"></i> Change Password
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Account Information -->
                    <div class="col-lg-4">
                        <div class="profile-card fade-in">
                            <div class="card-header d-flex justify-content-between align-items-center mb-4">
                                <h4 class="mb-0"><i class="fas fa-info-circle me-2 text-info"></i>Account Information</h4>
                                <span class="badge bg-primary">Coordinator</span>
                            </div>
                            <div class="card-body">
                                <div class="info-card">
                                    <div class="info-label">Username</div>
                                    <div class="info-value"><?php echo $coordinator['username']; ?></div>
                                </div>
                                
                                <div class="info-card">
                                    <div class="info-label">Role</div>
                                    <div class="info-value">Coordinator</div>
                                </div>
                                
                                <div class="info-card">
                                    <div class="info-label">Status</div>
                                    <div class="info-value">
                                        <span class="badge bg-<?php echo $coordinator['status'] == 'active' ? 'success' : 'secondary'; ?>">
                                            <?php echo ucfirst($coordinator['status']); ?>
                                        </span>
                                    </div>
                                </div>
                                
                                <div class="info-card">
                                    <div class="info-label">Member Since</div>
                                    <div class="info-value"><?php echo date('M d, Y', strtotime($coordinator['created_at'])); ?></div>
                                </div>
                                
                                <div class="info-card">
                                    <div class="info-label">Last Login</div>
                                    <div class="info-value"><?php echo date('M d, Y g:i A'); ?></div>
                                </div>
                            </div>
                        </div>

                        <!-- Quick Actions -->
                        <div class="profile-card fade-in">
                            <div class="card-header mb-4">
                                <h4 class="mb-0"><i class="fas fa-bolt me-2 text-warning"></i>Quick Actions</h4>
                            </div>
                            <div class="card-body">
                                <div class="d-grid gap-2">
                                    <a href="assign_advisors.php" class="btn btn-outline-primary text-start">
                                        <i class="fas fa-user-check me-2"></i> Assign Advisors
                                    </a>
                                    <a href="manage_titles.php" class="btn btn-outline-success text-start">
                                        <i class="fas fa-edit me-2"></i> Manage Titles
                                    </a>
                                    <a href="manage_pro_rease.php" class="btn btn-outline-info text-start">
                                        <i class="fas fa-tasks me-2"></i> Manage Projects
                                    </a>
                                    <a href="create_schedule.php" class="btn btn-outline-warning text-start">
                                        <i class="fas fa-calendar-alt me-2"></i> Create Schedule
                                    </a>
                                </div>
                            </div>
                        </div>

                        <!-- System Information -->
                        <div class="profile-card fade-in">
                            <div class="card-header mb-4">
                                <h4 class="mb-0"><i class="fas fa-cog me-2 text-secondary"></i>System Information</h4>
                            </div>
                            <div class="card-body">
                                <div class="info-card">
                                    <div class="info-label">Department</div>
                                    <div class="info-value"><?php echo $coordinator['department']; ?></div>
                                </div>
                                
                                <div class="info-card">
                                    <div class="info-label">Total Students</div>
                                    <div class="info-value"><?php echo $stats['total_students'] ?: 0; ?></div>
                                </div>
                                
                                <div class="info-card">
                                    <div class="info-label">System Version</div>
                                    <div class="info-value">2.1.0</div>
                                </div>
                                
                                <div class="info-card">
                                    <div class="info-label">Last Updated</div>
                                    <div class="info-value"><?php echo date('M d, Y'); ?></div>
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
            // Add hover effects to interactive elements
            const interactiveElements = document.querySelectorAll('.btn, .nav-link, .stat-card, .info-card');
            interactiveElements.forEach(element => {
                element.addEventListener('mouseenter', function() {
                    this.style.transform = 'scale(1.02)';
                });
                element.addEventListener('mouseleave', function() {
                    this.style.transform = 'scale(1)';
                });
            });

            // Add click animation to buttons
            const buttons = document.querySelectorAll('.btn');
            buttons.forEach(button => {
                button.addEventListener('click', function() {
                    this.style.transform = 'scale(0.98)';
                    setTimeout(() => {
                        this.style.transform = 'scale(1)';
                    }, 150);
                });
            });

            // Password confirmation validation
            const passwordForm = document.querySelector('form[action*="change_password"]');
            if (passwordForm) {
                passwordForm.addEventListener('submit', function(e) {
                    const newPassword = document.querySelector('input[name="new_password"]');
                    const confirmPassword = document.querySelector('input[name="confirm_password"]');
                    
                    if (newPassword.value !== confirmPassword.value) {
                        e.preventDefault();
                        alert('New passwords do not match!');
                        confirmPassword.focus();
                    }
                });
            }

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