<?php
require_once '../config/config.php';
checkRole(['advisor']);

$user_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Get advisor details
$query = "SELECT * FROM users WHERE user_id = :user_id";
$stmt = $db->prepare($query);
$stmt->bindParam(":user_id", $user_id);
$stmt->execute();
$advisor = $stmt->fetch(PDO::FETCH_ASSOC);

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
            $profile_image = $advisor['profile_image']; // Keep existing image by default
            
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
                            if (!empty($advisor['profile_image']) && file_exists($advisor['profile_image'])) {
                                unlink($advisor['profile_image']);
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
                    
                    // Refresh advisor data
                    $stmt->execute();
                    $advisor = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    logActivity('profile_update', "Updated advisor profile");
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
    if (!password_verify($current_password, $advisor['password'])) {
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
            logActivity('password_change', "Changed advisor password");
        } else {
            $error = "Error changing password!";
        }
    }
}

// Handle photo removal
if ($_POST && isset($_POST['remove_photo'])) {
    if (!empty($advisor['profile_image']) && file_exists($advisor['profile_image'])) {
        unlink($advisor['profile_image']);
    }
    
    $remove_query = "UPDATE users SET profile_image = NULL WHERE user_id = :user_id";
    $remove_stmt = $db->prepare($remove_query);
    $remove_stmt->bindParam(":user_id", $user_id);
    
    if ($remove_stmt->execute()) {
        $success = "Profile photo removed successfully!";
        // Refresh advisor data
        $stmt->execute();
        $advisor = $stmt->fetch(PDO::FETCH_ASSOC);
        logActivity('photo_remove', "Removed profile photo");
    } else {
        $error = "Error removing profile photo!";
    }
}

// Get advisor statistics
$stats_query = "SELECT 
    COUNT(*) as total_projects,
    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_projects,
    SUM(CASE WHEN advisor_grade > 0 THEN 1 ELSE 0 END) as graded_projects,
    AVG(CASE WHEN advisor_grade > 0 THEN advisor_grade ELSE NULL END) as average_grade
    FROM projects WHERE advisor_id = :advisor_id";
$stats_stmt = $db->prepare($stats_query);
$stats_stmt->bindParam(":advisor_id", $user_id);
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
            overflow: hidden;
        }

        .user-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .user-avatar-large {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-blue), var(--accent-blue));
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            color: white;
            font-size: 2.5rem;
            margin: 0 auto 20px;
            overflow: hidden;
            position: relative;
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
            padding: 5px;
            display: flex;
            justify-content: center;
            gap: 10px;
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
            padding: 5px;
            border-radius: 3px;
            transition: background 0.3s;
        }

        .photo-btn:hover {
            background: rgba(255,255,255,0.2);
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

        .profile-section {
            background: linear-gradient(135deg, #f8f9ff, #f0f2ff);
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 25px;
            border-left: 4px solid var(--primary-blue);
        }

        .current-photo {
            text-align: center;
            margin-bottom: 20px;
        }

        .photo-preview {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid var(--primary-blue);
            margin: 0 auto 10px;
            display: block;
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
                        <h4><i class="fas fa-user-tie me-2"></i>DKU Advisor</h4>
                        <hr style="border-color: rgba(255,255,255,0.2);">
                    </div>
                    
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link" href="index.php">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="review_projects.php">
                                <i class="fas fa-file-alt"></i> Review Projects
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="assign_grades.php">
                                <i class="fas fa-percentage"></i> Assign Grades
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="my_students.php">
                                <i class="fas fa-users"></i> My Students
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="feedback.php">
                                <i class="fas fa-comments"></i> Feedback
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="profile.php">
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
                            <h1 class="h3 mb-1">My Profile</h1>
                            <p class="text-muted mb-0">Manage your personal information and account settings</p>
                        </div>
                        <div class="col-md-4 text-end">
                            <div class="d-flex align-items-center justify-content-end">
                                <div class="me-3 text-end">
                                    <small class="text-muted">Advisor:</small>
                                    <div class="fw-bold"><?php echo $_SESSION['first_name'] . ' ' . $_SESSION['last_name']; ?></div>
                                </div>
                                <div class="user-avatar">
                                    <?php if (!empty($advisor['profile_image'])): ?>
                                        <img src="<?php echo $advisor['profile_image']; ?>" alt="Profile Photo">
                                    <?php else: ?>
                                        <?php echo strtoupper(substr($_SESSION['first_name'], 0, 1) . substr($_SESSION['last_name'], 0, 1)); ?>
                                    <?php endif; ?>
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

                <!-- Statistics -->
                <div class="row">
                    <div class="col-md-3">
                        <div class="stat-card primary">
                            <div class="stat-number"><?php echo $stats['total_projects'] ?: 0; ?></div>
                            <div class="stat-label">Total Projects</div>
                            <div class="stat-icon">
                                <i class="fas fa-project-diagram text-primary"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card success">
                            <div class="stat-number"><?php echo $stats['completed_projects'] ?: 0; ?></div>
                            <div class="stat-label">Completed</div>
                            <div class="stat-icon">
                                <i class="fas fa-check-circle text-success"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card info">
                            <div class="stat-number"><?php echo $stats['graded_projects'] ?: 0; ?></div>
                            <div class="stat-label">Graded</div>
                            <div class="stat-icon">
                                <i class="fas fa-percentage text-info"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card warning">
                            <div class="stat-number"><?php echo round($stats['average_grade'] ?: 0, 1); ?>%</div>
                            <div class="stat-label">Avg Grade</div>
                            <div class="stat-icon">
                                <i class="fas fa-chart-line text-warning"></i>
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
                                    <?php if (!empty($advisor['profile_image'])): ?>
                                        <img src="<?php echo $advisor['profile_image']; ?>" alt="Profile Photo">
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
                                        <?php echo strtoupper(substr($advisor['first_name'], 0, 1) . substr($advisor['last_name'], 0, 1)); ?>
                                    <?php endif; ?>
                                </div>
                                <h3 class="fw-bold"><?php echo $advisor['first_name'] . ' ' . $advisor['last_name']; ?></h3>
                                <p class="text-muted">Advisor • <?php echo $advisor['department']; ?> Department</p>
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
                                               value="<?php echo htmlspecialchars($advisor['first_name']); ?>" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-medium">Last Name</label>
                                        <input type="text" class="form-control" name="last_name" 
                                               value="<?php echo htmlspecialchars($advisor['last_name']); ?>" required>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-medium">Email Address</label>
                                        <input type="email" class="form-control" name="email" 
                                               value="<?php echo htmlspecialchars($advisor['email']); ?>" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-medium">Phone Number</label>
                                        <input type="tel" class="form-control" name="phone" 
                                               value="<?php echo htmlspecialchars($advisor['phone'] ?: ''); ?>">
                                    </div>
                                </div>
                                <div class="mb-4">
                                    <label class="form-label fw-medium">Department</label>
                                    <input type="text" class="form-control" name="department" 
                                           value="<?php echo htmlspecialchars($advisor['department'] ?: ''); ?>">
                                </div>
                                <div class="d-flex justify-content-end">
                                    <button type="submit" name="update_profile" class="btn btn-primary px-4">
                                        <i class="fas fa-save me-2"></i> Update Profile
                                    </button>
                                </div>
                            </form>
                        </div>

                        <!-- Change Password -->
                        <div class="profile-section">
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
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h5 class="card-title"><i class="fas fa-info-circle me-2 text-info"></i>Account Information</h5>
                            </div>
                            <div class="card-body">
                                <table class="table table-borderless">
                                    <tr>
                                        <td><strong>Username:</strong></td>
                                        <td><?php echo $advisor['username']; ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Role:</strong></td>
                                        <td><span class="badge bg-primary">Advisor</span></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Status:</strong></td>
                                        <td>
                                            <span class="badge bg-<?php echo $advisor['status'] == 'active' ? 'success' : 'secondary'; ?>">
                                                <?php echo ucfirst($advisor['status']); ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td><strong>Member Since:</strong></td>
                                        <td><?php echo date('M d, Y', strtotime($advisor['created_at'])); ?></td>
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
                                    <a href="review_projects.php" class="btn btn-outline-primary text-start">
                                        <i class="fas fa-file-alt me-2"></i> Review Projects
                                    </a>
                                    <a href="my_students.php" class="btn btn-outline-success text-start">
                                        <i class="fas fa-users me-2"></i> View My Students
                                    </a>
                                    <a href="feedback.php" class="btn btn-outline-info text-start">
                                        <i class="fas fa-comments me-2"></i> Provide Feedback
                                    </a>
                                    <a href="assign_grades.php" class="btn btn-outline-warning text-start">
                                        <i class="fas fa-percentage me-2"></i> Assign Grades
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
                                    <p><strong>Grade Weight:</strong> 30%</p>
                                    <p><strong>Current Session:</strong> Advisor Dashboard</p>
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
        // Password confirmation validation
        document.addEventListener('DOMContentLoaded', function() {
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