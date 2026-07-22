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
$profile_image = $_SESSION['profile_image'] ?? '';

// Initialize error and success messages
$error = '';
$success = '';

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validate inputs
    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $error = "All fields are required.";
    } elseif ($new_password !== $confirm_password) {
        $error = "New password and confirmation do not match.";
    } elseif (strlen($new_password) < 8) {
        $error = "New password must be at least 8 characters long.";
    } else {
        try {
            // Get current password hash from database
            $stmt = $db->prepare("SELECT password FROM users WHERE user_id = :user_id");
            $stmt->bindParam(":user_id", $user_id);
            $stmt->execute();
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user && password_verify($current_password, $user['password'])) {
                // Current password is correct, update to new password
                $new_password_hash = password_hash($new_password, PASSWORD_DEFAULT);
                
                $stmt = $db->prepare("UPDATE users SET password = :password WHERE user_id = :user_id");
                $stmt->bindParam(":password", $new_password_hash);
                $stmt->bindParam(":user_id", $user_id);
                
                if ($stmt->execute()) {
                    $success = "Password changed successfully!";
                    
                    // Clear form fields
                    $_POST = array();
                } else {
                    $error = "Failed to change password. Please try again.";
                }
            } else {
                $error = "Current password is incorrect.";
            }
        } catch (PDOException $e) {
            error_log("Database error in password change: " . $e->getMessage());
            $error = "An error occurred while changing your password.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Password - DKU Project System</title>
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

        .password-card {
            background: linear-gradient(135deg, #ffffff 0%, #f8f9ff 100%);
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            position: relative;
            overflow: hidden;
            border: 1px solid rgba(255,255,255,0.8);
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
        }

        .password-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary-blue), var(--gold));
        }

        .password-card .card-header {
            background: transparent;
            border-bottom: 2px solid #f0f0f0;
            padding: 20px 0;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .password-card .card-title {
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

        .password-strength {
            height: 5px;
            border-radius: 5px;
            margin-top: 5px;
            background: #e0e0e0;
            overflow: hidden;
        }

        .password-strength-bar {
            height: 100%;
            border-radius: 5px;
            transition: all 0.3s ease;
        }

        .password-requirements {
            font-size: 0.85rem;
            color: #6c757d;
            margin-top: 10px;
        }

        .requirement {
            display: flex;
            align-items: center;
            margin-bottom: 5px;
        }

        .requirement i {
            margin-right: 5px;
            font-size: 0.8rem;
        }

        .requirement.met {
            color: #28a745;
        }

        .requirement.unmet {
            color: #6c757d;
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
            .password-card {
                padding: 20px;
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
                            <a class="nav-link" href="profile.php">
                                <i class="fas fa-user-circle"></i> My Profile
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="change_password.php">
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
                            <h1 class="h2 mb-2">Change Password</h1>
                            <p class="text-muted mb-0">Update your account password for security</p>
                            <div class="mt-3">
                                <span class="department-badge">
                                    <i class="fas fa-building me-2"></i><?php echo htmlspecialchars($department); ?> Department
                                </span>
                                <span class="badge bg-warning text-dark ms-2">
                                    <i class="fas fa-shield-alt me-1"></i>Security
                                </span>
                            </div>
                        </div>
                        <div class="col-md-4 text-end">
                            <div class="d-flex align-items-center justify-content-end">
                                <div class="me-3 text-end">
                                    <small class="text-muted">Last password change:</small>
                                    <div class="fw-bold"><?php echo date('M j, Y', strtotime('-3 months')); ?></div>
                                    <small class="text-muted">Recommend changing every 90 days</small>
                                </div>
                                <div class="user-avatar pulse">
                                    <i class="fas fa-key"></i>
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

                <!-- Password Change Form -->
                <div class="password-card fade-in">
                    <div class="card-header">
                        <h5 class="card-title">
                            <i class="fas fa-key me-2 text-primary"></i>Update Password
                        </h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" id="passwordForm">
                            <div class="mb-4">
                                <label for="current_password" class="form-label">Current Password</label>
                                <input type="password" class="form-control" id="current_password" name="current_password" required>
                            </div>
                            
                            <div class="mb-4">
                                <label for="new_password" class="form-label">New Password</label>
                                <input type="password" class="form-control" id="new_password" name="new_password" required>
                                <div class="password-strength mt-2">
                                    <div class="password-strength-bar" id="passwordStrengthBar"></div>
                                </div>
                                <div class="password-requirements">
                                    <div class="requirement unmet" id="lengthReq">
                                        <i class="fas fa-circle"></i> At least 8 characters
                                    </div>
                                    <div class="requirement unmet" id="uppercaseReq">
                                        <i class="fas fa-circle"></i> At least one uppercase letter
                                    </div>
                                    <div class="requirement unmet" id="lowercaseReq">
                                        <i class="fas fa-circle"></i> At least one lowercase letter
                                    </div>
                                    <div class="requirement unmet" id="numberReq">
                                        <i class="fas fa-circle"></i> At least one number
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mb-4">
                                <label for="confirm_password" class="form-label">Confirm New Password</label>
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                                <div class="mt-2" id="passwordMatch"></div>
                            </div>
                            
                            <div class="d-flex justify-content-between align-items-center">
                                <a href="profile.php" class="btn btn-outline-primary">
                                    <i class="fas fa-arrow-left me-2"></i>Back to Profile
                                </a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>Change Password
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Security Tips -->
                <div class="password-card fade-in">
                    <div class="card-header">
                        <h5 class="card-title">
                            <i class="fas fa-shield-alt me-2 text-warning"></i>Password Security Tips
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="d-flex align-items-start mb-3">
                                    <i class="fas fa-check-circle text-success mt-1 me-3"></i>
                                    <div>
                                        <h6 class="mb-1">Use a strong password</h6>
                                        <p class="mb-0 text-muted">Combine uppercase, lowercase, numbers, and symbols</p>
                                    </div>
                                </div>
                                <div class="d-flex align-items-start mb-3">
                                    <i class="fas fa-check-circle text-success mt-1 me-3"></i>
                                    <div>
                                        <h6 class="mb-1">Avoid common words</h6>
                                        <p class="mb-0 text-muted">Don't use easily guessable words or phrases</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="d-flex align-items-start mb-3">
                                    <i class="fas fa-check-circle text-success mt-1 me-3"></i>
                                    <div>
                                        <h6 class="mb-1">Change regularly</h6>
                                        <p class="mb-0 text-muted">Update your password every 90 days</p>
                                    </div>
                                </div>
                                <div class="d-flex align-items-start mb-3">
                                    <i class="fas fa-check-circle text-success mt-1 me-3"></i>
                                    <div>
                                        <h6 class="mb-1">Don't reuse passwords</h6>
                                        <p class="mb-0 text-muted">Use unique passwords for different accounts</p>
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
        document.addEventListener('DOMContentLoaded', function() {
            const newPasswordInput = document.getElementById('new_password');
            const confirmPasswordInput = document.getElementById('confirm_password');
            const passwordStrengthBar = document.getElementById('passwordStrengthBar');
            const passwordMatch = document.getElementById('passwordMatch');
            
            // Password strength checker
            newPasswordInput.addEventListener('input', function() {
                const password = this.value;
                let strength = 0;
                
                // Check password length
                if (password.length >= 8) {
                    strength += 25;
                    document.getElementById('lengthReq').classList.remove('unmet');
                    document.getElementById('lengthReq').classList.add('met');
                    document.getElementById('lengthReq').innerHTML = '<i class="fas fa-check-circle"></i> At least 8 characters';
                } else {
                    document.getElementById('lengthReq').classList.remove('met');
                    document.getElementById('lengthReq').classList.add('unmet');
                    document.getElementById('lengthReq').innerHTML = '<i class="fas fa-circle"></i> At least 8 characters';
                }
                
                // Check for uppercase letters
                if (/[A-Z]/.test(password)) {
                    strength += 25;
                    document.getElementById('uppercaseReq').classList.remove('unmet');
                    document.getElementById('uppercaseReq').classList.add('met');
                    document.getElementById('uppercaseReq').innerHTML = '<i class="fas fa-check-circle"></i> At least one uppercase letter';
                } else {
                    document.getElementById('uppercaseReq').classList.remove('met');
                    document.getElementById('uppercaseReq').classList.add('unmet');
                    document.getElementById('uppercaseReq').innerHTML = '<i class="fas fa-circle"></i> At least one uppercase letter';
                }
                
                // Check for lowercase letters
                if (/[a-z]/.test(password)) {
                    strength += 25;
                    document.getElementById('lowercaseReq').classList.remove('unmet');
                    document.getElementById('lowercaseReq').classList.add('met');
                    document.getElementById('lowercaseReq').innerHTML = '<i class="fas fa-check-circle"></i> At least one lowercase letter';
                } else {
                    document.getElementById('lowercaseReq').classList.remove('met');
                    document.getElementById('lowercaseReq').classList.add('unmet');
                    document.getElementById('lowercaseReq').innerHTML = '<i class="fas fa-circle"></i> At least one lowercase letter';
                }
                
                // Check for numbers
                if (/[0-9]/.test(password)) {
                    strength += 25;
                    document.getElementById('numberReq').classList.remove('unmet');
                    document.getElementById('numberReq').classList.add('met');
                    document.getElementById('numberReq').innerHTML = '<i class="fas fa-check-circle"></i> At least one number';
                } else {
                    document.getElementById('numberReq').classList.remove('met');
                    document.getElementById('numberReq').classList.add('unmet');
                    document.getElementById('numberReq').innerHTML = '<i class="fas fa-circle"></i> At least one number';
                }
                
                // Update strength bar
                passwordStrengthBar.style.width = strength + '%';
                
                if (strength < 50) {
                    passwordStrengthBar.style.backgroundColor = '#dc3545';
                } else if (strength < 75) {
                    passwordStrengthBar.style.backgroundColor = '#ffc107';
                } else {
                    passwordStrengthBar.style.backgroundColor = '#28a745';
                }
            });
            
            // Password match checker
            confirmPasswordInput.addEventListener('input', function() {
                const newPassword = newPasswordInput.value;
                const confirmPassword = this.value;
                
                if (confirmPassword === '') {
                    passwordMatch.innerHTML = '';
                } else if (newPassword === confirmPassword) {
                    passwordMatch.innerHTML = '<span class="text-success"><i class="fas fa-check-circle me-1"></i>Passwords match</span>';
                } else {
                    passwordMatch.innerHTML = '<span class="text-danger"><i class="fas fa-times-circle me-1"></i>Passwords do not match</span>';
                }
            });
            
            // Form submission validation
            document.getElementById('passwordForm').addEventListener('submit', function(e) {
                const newPassword = newPasswordInput.value;
                const confirmPassword = confirmPasswordInput.value;
                
                if (newPassword !== confirmPassword) {
                    e.preventDefault();
                    alert('Passwords do not match. Please check and try again.');
                    return false;
                }
                
                if (newPassword.length < 8) {
                    e.preventDefault();
                    alert('Password must be at least 8 characters long.');
                    return false;
                }
            });
        });
    </script>
</body>
</html>