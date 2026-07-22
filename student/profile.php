<?php
require_once '../config/config.php';
checkRole(['student']);

// Ensure session is started and variables are set
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Initialize variables with default values
$user_id = $_SESSION['user_id'] ?? 0;
$department = $_SESSION['department'] ?? 'Unknown Department';
$first_name = $_SESSION['first_name'] ?? 'User';
$last_name = $_SESSION['last_name'] ?? '';
$email = $_SESSION['email'] ?? '';
$username = $_SESSION['username'] ?? '';

// Initialize error and success messages
$error = '';
$success = '';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $new_first_name = trim($_POST['first_name']);
    $new_last_name = trim($_POST['last_name']);
    $new_email = trim($_POST['email']);
    
    // Validate inputs
    if (empty($new_first_name) || empty($new_last_name) || empty($new_email)) {
        $error = "All fields are required.";
    } elseif (!filter_var($new_email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {
        try {
            // Check if email is already taken by another user
            $stmt = $db->prepare("SELECT user_id FROM users WHERE email = :email AND user_id != :user_id");
            $stmt->bindParam(":email", $new_email);
            $stmt->bindParam(":user_id", $user_id);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                $error = "This email is already registered to another user.";
            } else {
                // Update user profile
                $stmt = $db->prepare("UPDATE users SET first_name = :first_name, last_name = :last_name, email = :email WHERE user_id = :user_id");
                $stmt->bindParam(":first_name", $new_first_name);
                $stmt->bindParam(":last_name", $new_last_name);
                $stmt->bindParam(":email", $new_email);
                $stmt->bindParam(":user_id", $user_id);
                
                if ($stmt->execute()) {
                    // Update session variables
                    $_SESSION['first_name'] = $new_first_name;
                    $_SESSION['last_name'] = $new_last_name;
                    $_SESSION['email'] = $new_email;
                    
                    $first_name = $new_first_name;
                    $last_name = $new_last_name;
                    $email = $new_email;
                    
                    $success = "Profile updated successfully!";
                } else {
                    $error = "Failed to update profile. Please try again.";
                }
            }
        } catch (PDOException $e) {
            error_log("Database error in profile update: " . $e->getMessage());
            $error = "An error occurred while updating your profile.";
        }
    }
}

// Handle profile image upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_image']) && isset($_FILES['profile_image'])) {
    $uploadDir = '../uploads/profile_images/';
    
    // Create directory if it doesn't exist
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    
    $file = $_FILES['profile_image'];
    $fileName = $file['name'];
    $fileTmpName = $file['tmp_name'];
    $fileSize = $file['size'];
    $fileError = $file['error'];
    $fileType = $file['type'];
    
    // Check if file was uploaded without errors
    if ($fileError === 0) {
        // Validate file type
        $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
        if (in_array($fileType, $allowedTypes)) {
            // Validate file size (max 5MB)
            if ($fileSize <= 5 * 1024 * 1024) {
                // Generate unique filename
                $fileExt = pathinfo($fileName, PATHINFO_EXTENSION);
                $newFileName = "profile_" . $user_id . "_" . time() . "." . $fileExt;
                $fileDestination = $uploadDir . $newFileName;
                
                // Move uploaded file
                if (move_uploaded_file($fileTmpName, $fileDestination)) {
                    // Update database with image path
                    try {
                        $stmt = $db->prepare("UPDATE users SET profile_image = :profile_image WHERE user_id = :user_id");
                        $stmt->bindParam(":profile_image", $newFileName);
                        $stmt->bindParam(":user_id", $user_id);
                        
                        if ($stmt->execute()) {
                            $_SESSION['profile_image'] = $newFileName;
                            $success = "Profile image updated successfully!";
                        } else {
                            $error = "Failed to update profile image in database.";
                        }
                    } catch (PDOException $e) {
                        error_log("Database error in profile image update: " . $e->getMessage());
                        $error = "An error occurred while updating your profile image.";
                    }
                } else {
                    $error = "Failed to upload image. Please try again.";
                }
            } else {
                $error = "File size too large. Maximum size is 5MB.";
            }
        } else {
            $error = "Invalid file type. Only JPG, JPEG, PNG, and GIF files are allowed.";
        }
    } else {
        $error = "Error uploading file. Please try again.";
    }
}

// Get current profile data including image
$profile_image = '';
$member_since = '';
$student_id = '';

try {
    $stmt = $db->prepare("SELECT profile_image, created_at, student_id FROM users WHERE user_id = :user_id");
    $stmt->bindParam(":user_id", $user_id);
    $stmt->execute();
    $student_data = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($student_data) {
        $profile_image = $student_data['profile_image'] ?? '';
        $member_since = $student_data['created_at'] ?? '';
        $student_id = $student_data['student_id'] ?? 'STD-' . str_pad($user_id, 4, '0', STR_PAD_LEFT);
    } else {
        // Fallback values if no data found
        $student_id = 'STD-' . str_pad($user_id, 4, '0', STR_PAD_LEFT);
    }
} catch (PDOException $e) {
    error_log("Database error in profile data fetch: " . $e->getMessage());
    // Set fallback values
    $student_id = 'STD-' . str_pad($user_id, 4, '0', STR_PAD_LEFT);
}

// Get academic statistics
$academic_stats = [];
try {
    // Get current semester projects count
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM projects WHERE student_id = :user_id");
    $stmt->bindParam(":user_id", $user_id);
    $stmt->execute();
    $academic_stats['total_projects'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Get completed projects
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM projects WHERE student_id = :user_id AND status = 'completed'");
    $stmt->bindParam(":user_id", $user_id);
    $stmt->execute();
    $academic_stats['completed_projects'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Get average grade
    $stmt = $db->prepare("SELECT AVG(final_grade) as avg_grade FROM projects WHERE student_id = :user_id AND final_grade > 0");
    $stmt->bindParam(":user_id", $user_id);
    $stmt->execute();
    $avg_grade = $stmt->fetch(PDO::FETCH_ASSOC)['avg_grade'];
    $academic_stats['average_grade'] = $avg_grade ? round($avg_grade, 1) : 0;
    
    // Get pending submissions
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM projects WHERE student_id = :user_id AND status IN ('title_submitted', 'concept_submitted', 'under_review')");
    $stmt->bindParam(":user_id", $user_id);
    $stmt->execute();
    $academic_stats['pending_submissions'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
} catch (PDOException $e) {
    error_log("Database error in academic stats fetch: " . $e->getMessage());
    // Set default values
    $academic_stats = [
        'total_projects' => 0,
        'completed_projects' => 0,
        'average_grade' => 0,
        'pending_submissions' => 0
    ];
}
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

        .profile-card .card-header {
            background: transparent;
            border-bottom: 2px solid #f0f0f0;
            padding: 20px 0;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .profile-card .card-title {
            font-weight: 800;
            color: var(--primary-blue);
            margin: 0;
            font-family: 'Playfair Display', serif;
            font-size: 1.4rem;
        }

        .user-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-blue), var(--accent-blue));
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            color: white;
            box-shadow: 0 6px 15px rgba(0,0,0,0.2);
            font-size: 2.5rem;
            border: 5px solid white;
            margin: 0 auto 20px;
            overflow: hidden;
            position: relative;
        }

        .user-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .profile-info {
            background: linear-gradient(135deg, #f8f9ff 0%, #e8eaf6 100%);
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 25px;
            border-left: 4px solid var(--primary-blue);
        }

        .info-label {
            font-weight: 600;
            color: var(--primary-blue);
            margin-bottom: 5px;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .info-value {
            font-size: 1.1rem;
            font-weight: 500;
            margin-bottom: 15px;
            color: #333;
        }

        .form-control {
            border-radius: 10px;
            padding: 12px 15px;
            border: 2px solid #e8eaf6;
            transition: all 0.3s ease;
            font-size: 1rem;
        }

        .form-control:focus {
            border-color: var(--primary-blue);
            box-shadow: 0 0 0 0.2rem rgba(26, 35, 126, 0.25);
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

        .btn-outline-primary {
            border: 2px solid var(--primary-blue);
            color: var(--primary-blue);
            border-radius: 10px;
            padding: 10px 20px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-outline-primary:hover {
            background: var(--primary-blue);
            color: white;
            transform: translateY(-2px);
        }

        .image-upload-container {
            position: relative;
            display: inline-block;
            width: 100%;
            text-align: center;
        }

        .image-preview {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-blue), var(--accent-blue));
            margin: 0 auto 20px;
            overflow: hidden;
            position: relative;
            border: 5px solid white;
            box-shadow: 0 6px 15px rgba(0,0,0,0.2);
        }

        .image-preview img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .image-preview .initials {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            height: 100%;
            font-size: 3rem;
            font-weight: 700;
            color: white;
        }

        .upload-btn {
            display: inline-block;
            padding: 10px 20px;
            background: linear-gradient(135deg, var(--primary-blue), var(--accent-blue));
            color: white;
            border-radius: 25px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 600;
            box-shadow: 0 4px 15px rgba(26, 35, 126, 0.2);
        }

        .upload-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(26, 35, 126, 0.3);
            background: linear-gradient(135deg, var(--accent-blue), var(--primary-blue));
        }

        .file-input {
            display: none;
        }

        .alert {
            border-radius: 12px;
            padding: 15px 20px;
            border: none;
            font-weight: 500;
        }

        .alert-success {
            background: linear-gradient(135deg, #d4edda, #c3e6cb);
            color: #155724;
        }

        .alert-danger {
            background: linear-gradient(135deg, #f8d7da, #f5c6cb);
            color: #721c24;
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

        .academic-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }

        .academic-metric {
            background: linear-gradient(135deg, #f8f9ff 0%, #e8eaf6 100%);
            padding: 20px;
            border-radius: 15px;
            border-left: 4px solid var(--primary-blue);
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            text-align: center;
        }

        .metric-label {
            font-size: 0.9rem;
            color: #6c757d;
            margin-bottom: 8px;
            font-weight: 600;
        }

        .metric-value {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--primary-blue);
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
            .academic-stats {
                grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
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
                            <?php 
                            if (!empty($profile_image)) {
                                echo '<img src="../uploads/profile_images/' . htmlspecialchars($profile_image) . '" alt="Profile Image">';
                            } else {
                                echo strtoupper(substr($first_name, 0, 1) . substr($last_name, 0, 1));
                            }
                            ?>
                        </div>
                        <h5 class="mb-1"><?php echo htmlspecialchars($first_name . ' ' . $last_name); ?></h5>
                        <p class="text-light mb-0">Student</p>
                        <span class="badge bg-warning mt-2"><?php echo htmlspecialchars($department); ?></span>
                        <hr style="border-color: rgba(255,255,255,0.3);">
                    </div>
                    
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link" href="index.php">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="submit_title.php">
                                <i class="fas fa-edit"></i> Submit Title
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="upload_project.php">
                                <i class="fas fa-upload"></i> Upload Project
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="progress_tracking.php">
                                <i class="fas fa-chart-line"></i> Progress Tracking
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="view_results.php">
                                <i class="fas fa-chart-bar"></i> View Results
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="documents.php">
                                <i class="fas fa-file"></i> My Documents
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="notifications.php">
                                <i class="fas fa-bell"></i> Notifications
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
                            <p class="text-muted mb-0">Manage your personal information and academic profile</p>
                            <div class="mt-3">
                                <span class="department-badge">
                                    <i class="fas fa-building me-2"></i><?php echo htmlspecialchars($department); ?> Department
                                </span>
                                <span class="badge bg-warning text-dark ms-2">
                                    <i class="fas fa-user-graduate me-1"></i>Student
                                </span>
                            </div>
                        </div>
                        <div class="col-md-4 text-end">
                            <div class="d-flex align-items-center justify-content-end">
                                <div class="me-3 text-end">
                                    <small class="text-muted">Member since:</small>
                                    <div class="fw-bold"><?php echo !empty($member_since) ? date('M j, Y', strtotime($member_since)) : date('M j, Y'); ?></div>
                                    <small class="text-muted">Last updated: <?php echo date('M j, Y'); ?></small>
                                </div>
                                <div class="user-avatar pulse">
                                    <?php 
                                    if (!empty($profile_image)) {
                                        echo '<img src="../uploads/profile_images/' . htmlspecialchars($profile_image) . '" alt="Profile Image">';
                                    } else {
                                        echo strtoupper(substr($first_name, 0, 1) . substr($last_name, 0, 1));
                                    }
                                    ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Display Messages -->
                <?php if (!empty($success)): ?>
                    <div class="alert alert-success fade-in mb-4">
                        <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger fade-in mb-4">
                        <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <div class="row">
                    <!-- Profile Image Section -->
                    <div class="col-lg-4">
                        <div class="profile-card fade-in">
                            <div class="card-header">
                                <h5 class="card-title">
                                    <i class="fas fa-user-circle me-2 text-primary"></i>Profile Image
                                </h5>
                            </div>
                            <div class="card-body text-center">
                                <div class="image-preview mb-4">
                                    <?php if (!empty($profile_image)): ?>
                                        <img src="../uploads/profile_images/<?php echo htmlspecialchars($profile_image); ?>" alt="Profile Image">
                                    <?php else: ?>
                                        <div class="initials">
                                            <?php echo strtoupper(substr($first_name, 0, 1) . substr($last_name, 0, 1)); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <form method="POST" enctype="multipart/form-data">
                                    <div class="image-upload-container">
                                        <label for="profile_image" class="upload-btn">
                                            <i class="fas fa-upload me-2"></i>Upload New Image
                                        </label>
                                        <input type="file" id="profile_image" name="profile_image" class="file-input" accept="image/*">
                                        <div class="mt-2">
                                            <small class="text-muted">JPG, PNG, GIF (Max 5MB)</small>
                                        </div>
                                    </div>
                                    
                                    <div class="mt-4">
                                        <button type="submit" name="update_image" class="btn btn-primary">
                                            <i class="fas fa-save me-2"></i>Save Image
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>

                        <!-- Academic Information -->
                        <div class="profile-card fade-in">
                            <div class="card-header">
                                <h5 class="card-title">
                                    <i class="fas fa-graduation-cap me-2 text-success"></i>Academic Information
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="academic-stats">
                                    <div class="academic-metric">
                                        <div class="metric-label">Total Projects</div>
                                        <div class="metric-value"><?php echo $academic_stats['total_projects']; ?></div>
                                    </div>
                                    <div class="academic-metric">
                                        <div class="metric-label">Completed</div>
                                        <div class="metric-value"><?php echo $academic_stats['completed_projects']; ?></div>
                                    </div>
                                    <div class="academic-metric">
                                        <div class="metric-label">Avg Grade</div>
                                        <div class="metric-value"><?php echo $academic_stats['average_grade']; ?>%</div>
                                    </div>
                                    <div class="academic-metric">
                                        <div class="metric-label">Pending</div>
                                        <div class="metric-value"><?php echo $academic_stats['pending_submissions']; ?></div>
                                    </div>
                                </div>
                                
                                <div class="profile-info mt-4">
                                    <div class="info-label">Student ID</div>
                                    <div class="info-value"><?php echo htmlspecialchars($student_id); ?></div>
                                    
                                    <div class="info-label">Department</div>
                                    <div class="info-value"><?php echo htmlspecialchars($department); ?></div>
                                    
                                    <div class="info-label">Member Since</div>
                                    <div class="info-value"><?php echo !empty($member_since) ? date('F j, Y', strtotime($member_since)) : date('F j, Y'); ?></div>
                                </div>
                                
                                <div class="text-center mt-4">
                                    <a href="change_password.php" class="btn btn-outline-primary">
                                        <i class="fas fa-key me-2"></i>Change Password
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Profile Information -->
                    <div class="col-lg-8">
                        <div class="profile-card fade-in">
                            <div class="card-header">
                                <h5 class="card-title">
                                    <i class="fas fa-user-edit me-2 text-success"></i>Personal Information
                                </h5>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <div class="row mb-4">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="first_name" class="form-label">First Name</label>
                                                <input type="text" class="form-control" id="first_name" name="first_name" 
                                                       value="<?php echo htmlspecialchars($first_name); ?>" required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="last_name" class="form-label">Last Name</label>
                                                <input type="text" class="form-control" id="last_name" name="last_name" 
                                                       value="<?php echo htmlspecialchars($last_name); ?>" required>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-4">
                                        <label for="email" class="form-label">Email Address</label>
                                        <input type="email" class="form-control" id="email" name="email" 
                                               value="<?php echo htmlspecialchars($email); ?>" required>
                                    </div>
                                    
                                    <div class="mb-4">
                                        <label for="username" class="form-label">Username</label>
                                        <input type="text" class="form-control" id="username" 
                                               value="<?php echo htmlspecialchars($username); ?>" disabled>
                                        <div class="form-text">Username cannot be changed</div>
                                    </div>
                                    
                                    <div class="mb-4">
                                        <label for="department" class="form-label">Department</label>
                                        <input type="text" class="form-control" id="department" 
                                               value="<?php echo htmlspecialchars($department); ?>" disabled>
                                        <div class="form-text">Department cannot be changed here. Contact administration for department changes.</div>
                                    </div>
                                    
                                    <div class="d-flex justify-content-end">
                                        <button type="submit" name="update_profile" class="btn btn-primary">
                                            <i class="fas fa-save me-2"></i>Update Profile
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>

                        <!-- Academic Performance -->
                        <div class="profile-card fade-in">
                            <div class="card-header">
                                <h5 class="card-title">
                                    <i class="fas fa-chart-line me-2 text-warning"></i>Academic Performance
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="row text-center">
                                    <div class="col-md-4 mb-3">
                                        <div class="profile-info">
                                            <div class="info-label">Current Semester</div>
                                            <div class="info-value" style="font-size: 1.8rem; font-weight: 700;">Spring 2024</div>
                                            <small class="text-muted">Active Semester</small>
                                        </div>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <div class="profile-info">
                                            <div class="info-label">CGPA</div>
                                            <div class="info-value" style="font-size: 1.8rem; font-weight: 700;">3.75</div>
                                            <small class="text-muted">Out of 4.00</small>
                                        </div>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <div class="profile-info">
                                            <div class="info-label">Attendance</div>
                                            <div class="info-value" style="font-size: 1.8rem; font-weight: 700;">94%</div>
                                            <small class="text-muted">This Semester</small>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mt-4">
                                    <h6 class="mb-3">Recent Academic Activities</h6>
                                    <ul class="list-group list-group-flush">
                                        <li class="list-group-item d-flex justify-content-between align-items-center">
                                            <span><i class="fas fa-check-circle text-success me-2"></i>Project "AI in Healthcare" submitted</span>
                                            <small class="text-muted">2 days ago</small>
                                        </li>
                                        <li class="list-group-item d-flex justify-content-between align-items-center">
                                            <span><i class="fas fa-comment text-info me-2"></i>Received feedback on "Blockchain Security"</span>
                                            <small class="text-muted">1 week ago</small>
                                        </li>
                                        <li class="list-group-item d-flex justify-content-between align-items-center">
                                            <span><i class="fas fa-star text-warning me-2"></i>Project "Web Development" graded A</span>
                                            <small class="text-muted">2 weeks ago</small>
                                        </li>
                                        <li class="list-group-item d-flex justify-content-between align-items-center">
                                            <span><i class="fas fa-user-check text-primary me-2"></i>Profile updated</span>
                                            <small class="text-muted">3 weeks ago</small>
                                        </li>
                                    </ul>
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
        // Image preview functionality
        document.addEventListener('DOMContentLoaded', function() {
            const fileInput = document.getElementById('profile_image');
            const imagePreview = document.querySelector('.image-preview');
            
            if (fileInput) {
                fileInput.addEventListener('change', function() {
                    const file = this.files[0];
                    if (file) {
                        const reader = new FileReader();
                        
                        reader.addEventListener('load', function() {
                            // Replace the content with the new image
                            imagePreview.innerHTML = `<img src="${reader.result}" alt="Preview">`;
                        });
                        
                        reader.readAsDataURL(file);
                    }
                });
            }
            
            // Add animation to profile cards
            const profileCards = document.querySelectorAll('.profile-card');
            profileCards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                
                setTimeout(() => {
                    card.style.transition = 'all 0.6s ease';
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 200);
            });
        });
    </script>
</body>
</html>