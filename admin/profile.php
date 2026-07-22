<?php
require_once '../config/config.php';
checkRole(['admin']);

$error = '';
$success = '';

// Create profiles directory if it doesn't exist
$profiles_dir = '../assets/uploads/profiles/';
if (!is_dir($profiles_dir)) {
    mkdir($profiles_dir, 0755, true);
}

// Get current user data
$user_id = $_SESSION['user_id'];
$query = "SELECT * FROM users WHERE user_id = :user_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $department = trim($_POST['department']);

    // Validate inputs
    if (empty($first_name) || empty($last_name) || empty($email)) {
        $error = "First name, last name, and email are required!";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address!";
    } else {
        try {
            // Check if email already exists (excluding current user)
            $email_check_query = "SELECT COUNT(*) FROM users WHERE email = :email AND user_id != :user_id";
            $email_check_stmt = $db->prepare($email_check_query);
            $email_check_stmt->bindParam(':email', $email);
            $email_check_stmt->bindParam(':user_id', $user_id);
            $email_check_stmt->execute();
            
            if ($email_check_stmt->fetchColumn() > 0) {
                $error = "Email address is already in use by another user!";
            } else {
                // Handle profile picture upload
                $profile_image = $user['profile_image']; // Keep existing image by default
                
                if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
                    $allowed_types = ['image/jpeg', 'image/jpg', 'image/png']; // Removed GIF support
                    $max_size = 2 * 1024 * 1024; // 2MB
                    
                    $file_type = $_FILES['profile_image']['type'];
                    $file_size = $_FILES['profile_image']['size'];
                    $file_tmp = $_FILES['profile_image']['tmp_name'];
                    $file_name = $_FILES['profile_image']['name'];
                    
                    // Validate file type
                    if (!in_array($file_type, $allowed_types)) {
                        $error = "Only JPG, JPEG, and PNG files are allowed!";
                    } 
                    // Validate file size
                    elseif ($file_size > $max_size) {
                        $error = "File size must be less than 2MB!";
                    } 
                    // Validate image
                    else {
                        $image_info = getimagesize($file_tmp);
                        if ($image_info === false) {
                            $error = "Uploaded file is not a valid image!";
                        } else {
                            // Generate unique filename
                            $file_extension = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                            $new_filename = 'profile_' . $user_id . '_' . time() . '.' . $file_extension;
                            $upload_path = $profiles_dir . $new_filename;
                            
                            // Handle image upload based on available GD functions
                            if (handleImageUpload($file_tmp, $upload_path, $file_extension, 200, 200)) {
                                // Delete old profile image if it exists and is not the default
                                if (!empty($user['profile_image']) && file_exists($profiles_dir . $user['profile_image'])) {
                                    unlink($profiles_dir . $user['profile_image']);
                                }
                                $profile_image = $new_filename;
                            } else {
                                // Fallback: move the file without processing
                                if (move_uploaded_file($file_tmp, $upload_path)) {
                                    $profile_image = $new_filename;
                                } else {
                                    $error = "Failed to upload profile image!";
                                }
                            }
                        }
                    }
                }
                
                // If no error with image upload, proceed with profile update
                if (empty($error)) {
                    // Update user profile
                    $update_query = "UPDATE users SET first_name = :first_name, last_name = :last_name, 
                                    email = :email, phone = :phone, department = :department, 
                                    profile_image = :profile_image 
                                    WHERE user_id = :user_id";
                    $update_stmt = $db->prepare($update_query);
                    $update_stmt->bindParam(':first_name', $first_name);
                    $update_stmt->bindParam(':last_name', $last_name);
                    $update_stmt->bindParam(':email', $email);
                    $update_stmt->bindParam(':phone', $phone);
                    $update_stmt->bindParam(':department', $department);
                    $update_stmt->bindParam(':profile_image', $profile_image);
                    $update_stmt->bindParam(':user_id', $user_id);
                    $update_stmt->execute();

                    // Update session variables
                    $_SESSION['first_name'] = $first_name;
                    $_SESSION['last_name'] = $last_name;
                    $_SESSION['email'] = $email;
                    $_SESSION['department'] = $department;
                    $_SESSION['profile_image'] = $profile_image;

                    // Log the action
                    logActivity('update_profile', 'Updated profile information');

                    $success = "Profile updated successfully!";
                    
                    // Refresh user data
                    $stmt->execute();
                    $user = $stmt->fetch(PDO::FETCH_ASSOC);
                }
            }
            
        } catch (PDOException $e) {
            $error = "Error updating profile: " . $e->getMessage();
        }
    }
}

// Function to handle image upload with fallbacks
function handleImageUpload($source_path, $destination_path, $extension, $max_width, $max_height) {
    // Check if GD is available
    if (!extension_loaded('gd') || !function_exists('gd_info')) {
        return false; // GD not available, use fallback
    }
    
    $image_info = getimagesize($source_path);
    if (!$image_info) {
        return false;
    }

    $mime_type = $image_info['mime'];
    
    // Create image based on type
    switch ($mime_type) {
        case 'image/jpeg':
            if (!function_exists('imagecreatefromjpeg')) return false;
            $image = imagecreatefromjpeg($source_path);
            break;
        case 'image/png':
            if (!function_exists('imagecreatefrompng')) return false;
            $image = imagecreatefrompng($source_path);
            break;
        default:
            return false; // Unsupported type
    }

    if (!$image) {
        return false;
    }

    $orig_width = imagesx($image);
    $orig_height = imagesy($image);

    // Calculate new dimensions while maintaining aspect ratio
    $ratio = $orig_width / $orig_height;
    if ($max_width / $max_height > $ratio) {
        $new_width = $max_height * $ratio;
        $new_height = $max_height;
    } else {
        $new_width = $max_width;
        $new_height = $max_width / $ratio;
    }

    // Create new image
    $new_image = imagecreatetruecolor($new_width, $new_height);
    
    // Preserve transparency for PNG
    if ($mime_type == 'image/png') {
        imagecolortransparent($new_image, imagecolorallocatealpha($new_image, 0, 0, 0, 127));
        imagealphablending($new_image, false);
        imagesavealpha($new_image, true);
    }

    // Resize image
    imagecopyresampled($new_image, $image, 0, 0, 0, 0, $new_width, $new_height, $orig_width, $orig_height);

    // Save image with compression
    $result = false;
    switch ($mime_type) {
        case 'image/jpeg':
            $result = imagejpeg($new_image, $destination_path, 85);
            break;
        case 'image/png':
            $result = imagepng($new_image, $destination_path, 8);
            break;
    }

    // Free memory
    imagedestroy($image);
    imagedestroy($new_image);

    return $result;
}

// Get user statistics for profile
$user_stats_query = "
    SELECT 
        (SELECT COUNT(*) FROM projects WHERE student_id = :user_id) as total_projects,
        (SELECT COUNT(*) FROM projects WHERE student_id = :user_id AND status = 'completed') as completed_projects,
        (SELECT COUNT(*) FROM comments WHERE user_id = :user_id) as total_comments,
        (SELECT created_at FROM users WHERE user_id = :user_id) as member_since
";
$user_stats_stmt = $db->prepare($user_stats_query);
$user_stats_stmt->bindParam(':user_id', $user_id);
$user_stats_stmt->execute();
$user_stats = $user_stats_stmt->fetch(PDO::FETCH_ASSOC);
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
            background-color: #f5f7fb;
            color: #333;
            overflow-x: hidden;
        }

        .back-home {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1000;
            background: linear-gradient(135deg, var(--primary-blue), var(--accent-blue));
            color: white;
            text-decoration: none;
            padding: 10px 20px;
            border-radius: 50px;
            font-weight: 600;
            font-size: 0.9rem;
            transition: all 0.3s ease;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .back-home:hover {
            transform: translateY(-2px);
            background: linear-gradient(135deg, var(--accent-blue), var(--primary-blue));
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.2);
            color: var(--gold);
        }

        .sidebar {
            background: linear-gradient(135deg, var(--primary-blue), var(--accent-blue));
            color: white;
            height: 100vh;
            position: fixed;
            padding-top: 20px;
            box-shadow: 3px 0 15px rgba(0,0,0,0.1);
            border-right: 2px solid var(--gold);
        }

        .sidebar .nav-link {
            color: rgba(255,255,255,0.8);
            padding: 12px 20px;
            margin: 5px 15px;
            border-radius: 8px;
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
        }

        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            background: rgba(255,255,255,0.1);
            color: white;
            transform: translateX(5px);
        }

        .sidebar .nav-link i {
            width: 25px;
            text-align: center;
            margin-right: 10px;
        }

        .sidebar .nav-link.active {
            background: linear-gradient(135deg, var(--gold), var(--dark-gold));
            color: var(--primary-blue);
            font-weight: 600;
        }

        .main-content {
            margin-left: 250px;
            padding: 20px;
            transition: all 0.3s ease;
        }

        .dashboard-header {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.05);
            border-left: 4px solid var(--gold);
            position: relative;
            overflow: hidden;
        }

        .dashboard-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, var(--primary-blue), var(--gold), var(--accent-blue));
        }

        .profile-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 25px;
            box-shadow: 0 8px 20px rgba(0,0,0,0.08);
            position: relative;
            overflow: hidden;
        }

        .profile-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, var(--primary-blue), var(--gold));
        }

        .profile-header {
            text-align: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #f0f0f0;
        }

        .profile-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-blue), var(--accent-blue));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 3rem;
            margin: 0 auto 20px;
            border: 4px solid var(--gold);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
            position: relative;
            overflow: hidden;
            background-size: cover;
            background-position: center;
        }

        .profile-avatar.has-image {
            background-image: none;
        }

        .profile-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 50%;
        }

        .avatar-edit {
            position: absolute;
            bottom: 5px;
            right: 5px;
            background: var(--gold);
            color: var(--primary-blue);
            border-radius: 50%;
            width: 30px;
            height: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s ease;
            border: 2px solid white;
        }

        .avatar-edit:hover {
            transform: scale(1.1);
            background: var(--dark-gold);
        }

        .image-preview-container {
            text-align: center;
            margin-bottom: 20px;
        }

        .image-preview {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid var(--primary-blue);
            margin: 0 auto 10px;
            display: none;
        }

        .file-upload-wrapper {
            position: relative;
            margin-bottom: 20px;
        }

        .file-upload-label {
            display: block;
            padding: 12px 20px;
            background: linear-gradient(135deg, var(--primary-blue), var(--accent-blue));
            color: white;
            border-radius: 8px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 500;
        }

        .file-upload-label:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(26, 35, 126, 0.3);
        }

        .file-upload-input {
            position: absolute;
            left: -9999px;
        }

        .upload-help {
            font-size: 0.8rem;
            color: #6c757d;
            text-align: center;
            margin-top: 5px;
        }

        .stat-card {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            border-left: 4px solid var(--primary-blue);
            transition: all 0.3s ease;
            height: 100%;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.1);
        }

        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: var(--primary-blue);
            margin-bottom: 5px;
        }

        .stat-label {
            color: #6c757d;
            font-size: 0.9rem;
            font-weight: 500;
        }

        .form-section {
            margin-bottom: 25px;
        }

        .section-title {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--primary-blue);
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #f0f0f0;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-blue), var(--accent-blue));
            border: none;
            border-radius: 8px;
            padding: 10px 25px;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(26, 35, 126, 0.3);
            background: linear-gradient(135deg, var(--accent-blue), var(--primary-blue));
        }

        .form-control {
            border-radius: 8px;
            border: 1px solid #e0e0e0;
            padding: 10px 15px;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            border-color: var(--primary-blue);
            box-shadow: 0 0 0 0.2rem rgba(26, 35, 126, 0.15);
        }

        .alert {
            border-radius: 10px;
            border: none;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }

        .quick-actions .btn {
            border-radius: 8px;
            padding: 10px 15px;
            transition: all 0.3s ease;
        }

        .quick-actions .btn:hover {
            transform: translateY(-2px);
        }

        /* Responsive Design */
        @media (max-width: 992px) {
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

        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
        }

        ::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 10px;
        }

        ::-webkit-scrollbar-thumb {
            background: linear-gradient(135deg, var(--primary-blue), var(--accent-blue));
            border-radius: 10px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: linear-gradient(135deg, var(--accent-blue), var(--primary-blue));
        }
    </style>
</head>
<body>
    <a href="../index.php" class="back-home">
        <i class="fas fa-home me-2"></i>Back to Home
    </a>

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
                            <a class="nav-link" href="manage_users.php">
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
                                    <small class="text-muted">Last login:</small>
                                    <div><?php echo date('M j, Y g:i A'); ?></div>
                                </div>
                                <div class="user-avatar" style="width: 50px; height: 50px; border-radius: 50%; background: linear-gradient(135deg, var(--primary-blue), var(--accent-blue)); display: flex; align-items: center; justify-content: center; font-weight: 600; color: white; box-shadow: 0 4px 10px rgba(0,0,0,0.1);">
                                    <?php 
                                    if (!empty($user['profile_image'])) {
                                        echo '<img src="../assets/uploads/profiles/' . htmlspecialchars($user['profile_image']) . '" alt="Profile" style="width: 100%; height: 100%; border-radius: 50%; object-fit: cover;">';
                                    } else {
                                        echo strtoupper(substr($_SESSION['first_name'], 0, 1) . substr($_SESSION['last_name'], 0, 1));
                                    }
                                    ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <?php echo $error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i>
                        <?php echo $success; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="row">
                    <!-- Profile Information -->
                    <div class="col-lg-8">
                        <div class="profile-card">
                            <div class="profile-header">
                                <div class="profile-avatar <?php echo !empty($user['profile_image']) ? 'has-image' : ''; ?>">
                                    <?php if (!empty($user['profile_image'])): ?>
                                        <img src="../assets/uploads/profiles/<?php echo htmlspecialchars($user['profile_image']); ?>" alt="Profile Picture">
                                    <?php else: ?>
                                        <?php echo strtoupper(substr($user['first_name'], 0, 1) . substr($user['last_name'], 0, 1)); ?>
                                    <?php endif; ?>
                                    <div class="avatar-edit" onclick="document.getElementById('profile_image').click()">
                                        <i class="fas fa-camera"></i>
                                    </div>
                                </div>
                                <h3><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></h3>
                                <p class="text-muted mb-1">
                                    <i class="fas fa-user-tag me-2"></i>
                                    <?php echo htmlspecialchars(ucfirst($user['role'])); ?>
                                </p>
                                <p class="text-muted">
                                    <i class="fas fa-building me-2"></i>
                                    <?php echo htmlspecialchars($user['department'] ?? 'Not specified'); ?>
                                </p>
                            </div>

                            <form method="POST" enctype="multipart/form-data">
                                <!-- Profile Image Upload -->
                                <div class="form-section">
                                    <h5 class="section-title">
                                        <i class="fas fa-camera me-2"></i>Profile Picture
                                    </h5>
                                    <div class="file-upload-wrapper">
                                        <label for="profile_image" class="file-upload-label">
                                            <i class="fas fa-cloud-upload-alt me-2"></i>Choose Profile Image
                                        </label>
                                        <input type="file" class="file-upload-input" id="profile_image" name="profile_image" accept="image/jpeg,image/jpg,image/png">
                                        <div class="upload-help">
                                            Maximum file size: 2MB | Allowed formats: JPG, JPEG, PNG
                                        </div>
                                    </div>
                                    <div class="image-preview-container">
                                        <img id="imagePreview" class="image-preview" src="<?php echo !empty($user['profile_image']) ? '../assets/uploads/profiles/' . htmlspecialchars($user['profile_image']) : ''; ?>" alt="Image Preview" <?php echo !empty($user['profile_image']) ? 'style="display: block;"' : 'style="display: none;"'; ?>>
                                    </div>
                                </div>

                                <div class="form-section">
                                    <h5 class="section-title">
                                        <i class="fas fa-user-edit me-2"></i>Personal Information
                                    </h5>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="first_name" class="form-label fw-bold">First Name</label>
                                            <input type="text" class="form-control" id="first_name" name="first_name" 
                                                   value="<?php echo htmlspecialchars($user['first_name']); ?>" required>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="last_name" class="form-label fw-bold">Last Name</label>
                                            <input type="text" class="form-control" id="last_name" name="last_name" 
                                                   value="<?php echo htmlspecialchars($user['last_name']); ?>" required>
                                        </div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="email" class="form-label fw-bold">Email Address</label>
                                            <input type="email" class="form-control" id="email" name="email" 
                                                   value="<?php echo htmlspecialchars($user['email']); ?>" required>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="phone" class="form-label fw-bold">Phone Number</label>
                                            <input type="text" class="form-control" id="phone" name="phone" 
                                                   value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="department" class="form-label fw-bold">Department</label>
                                        <input type="text" class="form-control" id="department" name="department" 
                                               value="<?php echo htmlspecialchars($user['department'] ?? ''); ?>">
                                    </div>
                                </div>

                                <div class="form-section">
                                    <h5 class="section-title">
                                        <i class="fas fa-user-shield me-2"></i>Account Information
                                    </h5>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label fw-bold">Username</label>
                                            <input type="text" class="form-control" value="<?php echo htmlspecialchars($user['username']); ?>" disabled>
                                            <small class="form-text text-muted">Username cannot be changed.</small>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label fw-bold">User Role</label>
                                            <input type="text" class="form-control" value="<?php echo htmlspecialchars(ucfirst($user['role'])); ?>" disabled>
                                        </div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label fw-bold">Account Status</label>
                                            <input type="text" class="form-control" value="<?php echo htmlspecialchars(ucfirst($user['status'])); ?>" disabled>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label fw-bold">Member Since</label>
                                            <input type="text" class="form-control" value="<?php echo date('F j, Y', strtotime($user['created_at'])); ?>" disabled>
                                        </div>
                                    </div>
                                </div>

                                <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save me-2"></i> Update Profile
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Statistics Sidebar -->
                    <div class="col-lg-4">
                        <div class="profile-card">
                            <h5 class="section-title">
                                <i class="fas fa-chart-bar me-2"></i>Profile Statistics
                            </h5>
                            
                            <div class="row g-3 mb-4">
                                <div class="col-6">
                                    <div class="stat-card">
                                        <div class="stat-number"><?php echo $user_stats['total_projects'] ?? 0; ?></div>
                                        <div class="stat-label">Total Projects</div>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="stat-card">
                                        <div class="stat-number"><?php echo $user_stats['completed_projects'] ?? 0; ?></div>
                                        <div class="stat-label">Completed</div>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="stat-card">
                                        <div class="stat-number"><?php echo $user_stats['total_comments'] ?? 0; ?></div>
                                        <div class="stat-label">Comments</div>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="stat-card">
                                        <div class="stat-number">
                                            <?php 
                                            $member_since = $user_stats['member_since'] ?? $user['created_at'];
                                            $days = round((time() - strtotime($member_since)) / (60 * 60 * 24));
                                            echo $days;
                                            ?>
                                        </div>
                                        <div class="stat-label">Days Active</div>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-4">
                                <h6 class="section-title">Quick Actions</h6>
                                <div class="quick-actions d-grid gap-2">
                                    <a href="change_password.php" class="btn btn-outline-primary">
                                        <i class="fas fa-key me-2"></i> Change Password
                                    </a>
                                    <a href="activity_logs.php" class="btn btn-outline-info">
                                        <i class="fas fa-history me-2"></i> View Activity Logs
                                    </a>
                                    <a href="index.php" class="btn btn-outline-secondary">
                                        <i class="fas fa-tachometer-alt me-2"></i> Go to Dashboard
                                    </a>
                                </div>
                            </div>

                            <div class="mt-4 pt-3 border-top">
                                <h6 class="section-title">Account Security</h6>
                                <div class="small">
                                    <div class="d-flex justify-content-between py-2 border-bottom">
                                        <span class="text-muted">Last login:</span>
                                        <span class="fw-bold"><?php echo date('M j, Y g:i A'); ?></span>
                                    </div>
                                    <div class="d-flex justify-content-between py-2 border-bottom">
                                        <span class="text-muted">Account status:</span>
                                        <span class="fw-bold text-success">Active</span>
                                    </div>
                                    <div class="d-flex justify-content-between py-2">
                                        <span class="text-muted">Session timeout:</span>
                                        <span class="fw-bold">60 minutes</span>
                                    </div>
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
        // Enhanced form validation and image preview
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.querySelector('form');
            const profileImageInput = document.getElementById('profile_image');
            const imagePreview = document.getElementById('imagePreview');
            const statCards = document.querySelectorAll('.stat-card');
            
            // Image preview functionality
            profileImageInput.addEventListener('change', function() {
                const file = this.files[0];
                if (file) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        imagePreview.src = e.target.result;
                        imagePreview.style.display = 'block';
                    }
                    reader.readAsDataURL(file);
                }
            });

            // Animate stat cards
            statCards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                
                setTimeout(() => {
                    card.style.transition = 'all 0.5s ease';
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 100);
            });

            // Form validation
            form.addEventListener('submit', function(e) {
                const firstName = document.getElementById('first_name').value.trim();
                const lastName = document.getElementById('last_name').value.trim();
                const email = document.getElementById('email').value.trim();
                
                if (!firstName || !lastName || !email) {
                    e.preventDefault();
                    showAlert('Please fill in all required fields.', 'danger');
                    return false;
                }
                
                if (!validateEmail(email)) {
                    e.preventDefault();
                    showAlert('Please enter a valid email address.', 'danger');
                    return false;
                }

                // File validation
                const fileInput = document.getElementById('profile_image');
                if (fileInput.files.length > 0) {
                    const file = fileInput.files[0];
                    const maxSize = 2 * 1024 * 1024; // 2MB
                    const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png'];
                    
                    if (!allowedTypes.includes(file.type)) {
                        e.preventDefault();
                        showAlert('Only JPG, JPEG, and PNG files are allowed.', 'danger');
                        return false;
                    }
                    
                    if (file.size > maxSize) {
                        e.preventDefault();
                        showAlert('File size must be less than 2MB.', 'danger');
                        return false;
                    }
                }
            });
            
            function validateEmail(email) {
                const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                return re.test(email);
            }
            
            function showAlert(message, type) {
                // Remove existing alerts
                const existingAlerts = document.querySelectorAll('.alert');
                existingAlerts.forEach(alert => alert.remove());
                
                const alertDiv = document.createElement('div');
                alertDiv.className = `alert alert-${type} alert-dismissible fade show`;
                alertDiv.innerHTML = `
                    <i class="fas fa-${type === 'danger' ? 'exclamation-triangle' : 'check-circle'} me-2"></i>
                    ${message}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                `;
                form.parentNode.insertBefore(alertDiv, form);
                
                // Auto remove after 5 seconds
                setTimeout(() => {
                    if (alertDiv.parentNode) {
                        alertDiv.remove();
                    }
                }, 5000);
            }

            // Add click effect to avatar edit button
            const avatarEdit = document.querySelector('.avatar-edit');
            if (avatarEdit) {
                avatarEdit.addEventListener('click', function() {
                    this.style.transform = 'scale(0.9)';
                    setTimeout(() => {
                        this.style.transform = 'scale(1)';
                    }, 150);
                });
            }
        });
    </script>
</body>
</html>