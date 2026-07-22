<?php
require_once '../config/config.php';
checkRole(['admin']);

// Ensure session is started and variables are set
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

$user_id = $_SESSION['user_id'] ?? 0;
$first_name = $_SESSION['first_name'] ?? 'Admin';
$last_name = $_SESSION['last_name'] ?? 'User';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validate inputs
    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $error = "All fields are required!";
    } elseif ($new_password !== $confirm_password) {
        $error = "New passwords do not match!";
    } elseif (strlen($new_password) < 6) {
        $error = "New password must be at least 6 characters long!";
    } else {
        try {
            // Get current user data
            $user_id = $_SESSION['user_id'];
            $query = "SELECT password FROM users WHERE user_id = :user_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->execute();
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Verify current password
            if (password_verify($current_password, $user['password'])) {
                // Update password
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $update_query = "UPDATE users SET password = :password, updated_at = NOW() WHERE user_id = :user_id";
                $update_stmt = $db->prepare($update_query);
                $update_stmt->bindParam(':password', $hashed_password);
                $update_stmt->bindParam(':user_id', $user_id);
                $update_stmt->execute();
                
                // Log the action
                logActivity('change_password', 'Password changed successfully');
                
                $success = "Password changed successfully!";
                
                // Clear form
                $_POST = array();
            } else {
                $error = "Current password is incorrect!";
            }
            
        } catch (PDOException $e) {
            $error = "Error changing password: " . $e->getMessage();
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
            padding: 40px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            position: relative;
            overflow: hidden;
            border: 1px solid rgba(255,255,255,0.8);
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

        .user-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-blue), var(--accent-blue));
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            color: white;
            box-shadow: 0 6px 15px rgba(0,0,0,0.2);
            font-size: 1.8rem;
            border: 4px solid white;
            margin: 0 auto 20px;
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

        .password-strength {
            height: 6px;
            border-radius: 3px;
            margin-top: 8px;
            transition: all 0.3s ease;
        }

        .password-requirements {
            background: linear-gradient(135deg, #f8f9ff 0%, #e8eaf6 100%);
            border-radius: 10px;
            padding: 15px;
            margin-top: 20px;
            border-left: 4px solid var(--primary-blue);
        }

        .requirement {
            display: flex;
            align-items: center;
            margin-bottom: 8px;
            font-size: 0.9rem;
        }

        .requirement i {
            margin-right: 8px;
            width: 16px;
            text-align: center;
        }

        .requirement.valid {
            color: #28a745;
        }

        .requirement.invalid {
            color: #6c757d;
        }

        .admin-badge {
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
            .password-card {
                padding: 25px;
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

        .shake {
            animation: shake 0.5s ease-in-out;
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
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
                            <?php echo strtoupper(substr($first_name, 0, 1) . substr($last_name, 0, 1)); ?>
                        </div>
                        <h5 class="mb-1"><?php echo htmlspecialchars($first_name . ' ' . $last_name); ?></h5>
                        <p class="text-light mb-0">System Administrator</p>
                        <span class="badge bg-warning mt-2">Full Access</span>
                        <hr style="border-color: rgba(255,255,255,0.3);">
                    </div>
                    
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link" href="index.php">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="manage_users.php">
                                <i class="fas fa-users-cog"></i> User Management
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
                                <span class="admin-badge">
                                    <i class="fas fa-shield-alt me-2"></i>System Administrator
                                </span>
                                <span class="badge bg-light text-dark ms-2">
                                    <i class="fas fa-user me-1"></i><?php echo htmlspecialchars($first_name . ' ' . $last_name); ?>
                                </span>
                            </div>
                        </div>
                        <div class="col-md-4 text-end">
                            <div class="d-flex align-items-center justify-content-end">
                                <div class="me-3 text-end">
                                    <small class="text-muted">Last password change:</small>
                                    <div class="fw-bold"><?php echo date('M j, Y'); ?></div>
                                </div>
                                <div class="user-avatar pulse">
                                    <?php echo strtoupper(substr($first_name, 0, 1) . substr($last_name, 0, 1)); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Success/Error Messages -->
                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show fade-in" role="alert">
                        <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="alert alert-success alert-dismissible fade show fade-in" role="alert">
                        <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <div class="row justify-content-center">
                    <div class="col-lg-8">
                        <div class="password-card fade-in">
                            <div class="card-header text-center mb-4">
                                <h4 class="mb-0"><i class="fas fa-key me-2 text-warning"></i>Change Your Password</h4>
                                <p class="text-muted mb-0 mt-2">For security reasons, please choose a strong password</p>
                            </div>
                            
                            <form method="POST" action="" id="passwordForm">
                                <div class="mb-4">
                                    <label for="current_password" class="form-label fw-semibold">Current Password</label>
                                    <div class="input-group">
                                        <input type="password" class="form-control" id="current_password" name="current_password" required>
                                        <button type="button" class="btn btn-outline-secondary toggle-password" data-target="current_password">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                </div>
                                
                                <div class="mb-4">
                                    <label for="new_password" class="form-label fw-semibold">New Password</label>
                                    <div class="input-group">
                                        <input type="password" class="form-control" id="new_password" name="new_password" required>
                                        <button type="button" class="btn btn-outline-secondary toggle-password" data-target="new_password">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                    <div class="password-strength" id="passwordStrength"></div>
                                </div>
                                
                                <div class="mb-4">
                                    <label for="confirm_password" class="form-label fw-semibold">Confirm New Password</label>
                                    <div class="input-group">
                                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                                        <button type="button" class="btn btn-outline-secondary toggle-password" data-target="confirm_password">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                    <div class="form-text" id="passwordMatch"></div>
                                </div>
                                
                                <!-- Password Requirements -->
                                <div class="password-requirements">
                                    <h6 class="fw-semibold mb-3">Password Requirements:</h6>
                                    <div class="requirement invalid" id="reqLength">
                                        <i class="fas fa-circle"></i>
                                        <span>At least 6 characters long</span>
                                    </div>
                                    <div class="requirement invalid" id="reqMatch">
                                        <i class="fas fa-circle"></i>
                                        <span>Passwords must match</span>
                                    </div>
                                </div>
                                
                                <div class="d-flex justify-content-between mt-4">
                                    <a href="profile.php" class="btn btn-outline-secondary">
                                        <i class="fas fa-arrow-left me-2"></i>Back to Profile
                                    </a>
                                    <button type="submit" name="change_password" class="btn btn-primary">
                                        <i class="fas fa-save me-2"></i>Change Password
                                    </button>
                                </div>
                            </form>
                        </div>
                        
                        <!-- Security Tips -->
                        <div class="password-card fade-in mt-4">
                            <div class="card-header mb-4">
                                <h5 class="mb-0"><i class="fas fa-shield-alt me-2 text-success"></i>Security Tips</h5>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="d-flex align-items-start mb-3">
                                        <i class="fas fa-check-circle text-success me-2 mt-1"></i>
                                        <div>
                                            <h6 class="mb-1">Use a strong password</h6>
                                            <p class="text-muted small mb-0">Include uppercase, lowercase, numbers, and symbols</p>
                                        </div>
                                    </div>
                                    <div class="d-flex align-items-start mb-3">
                                        <i class="fas fa-check-circle text-success me-2 mt-1"></i>
                                        <div>
                                            <h6 class="mb-1">Don't reuse passwords</h6>
                                            <p class="text-muted small mb-0">Use unique passwords for different accounts</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="d-flex align-items-start mb-3">
                                        <i class="fas fa-check-circle text-success me-2 mt-1"></i>
                                        <div>
                                            <h6 class="mb-1">Change regularly</h6>
                                            <p class="text-muted small mb-0">Update your password every 3-6 months</p>
                                        </div>
                                    </div>
                                    <div class="d-flex align-items-start mb-3">
                                        <i class="fas fa-check-circle text-success me-2 mt-1"></i>
                                        <div>
                                            <h6 class="mb-1">Keep it secure</h6>
                                            <p class="text-muted small mb-0">Never share your password with anyone</p>
                                        </div>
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
            // Toggle password visibility
            const toggleButtons = document.querySelectorAll('.toggle-password');
            toggleButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const targetId = this.getAttribute('data-target');
                    const passwordInput = document.getElementById(targetId);
                    const icon = this.querySelector('i');
                    
                    if (passwordInput.type === 'password') {
                        passwordInput.type = 'text';
                        icon.classList.remove('fa-eye');
                        icon.classList.add('fa-eye-slash');
                    } else {
                        passwordInput.type = 'password';
                        icon.classList.remove('fa-eye-slash');
                        icon.classList.add('fa-eye');
                    }
                });
            });

            // Password strength indicator
            const newPasswordInput = document.getElementById('new_password');
            const confirmPasswordInput = document.getElementById('confirm_password');
            const passwordStrength = document.getElementById('passwordStrength');
            const passwordMatch = document.getElementById('passwordMatch');
            const reqLength = document.getElementById('reqLength');
            const reqMatch = document.getElementById('reqMatch');

            newPasswordInput.addEventListener('input', function() {
                const password = this.value;
                
                // Check length requirement
                if (password.length >= 6) {
                    reqLength.classList.remove('invalid');
                    reqLength.classList.add('valid');
                    reqLength.innerHTML = '<i class="fas fa-check-circle"></i><span>At least 6 characters long</span>';
                } else {
                    reqLength.classList.remove('valid');
                    reqLength.classList.add('invalid');
                    reqLength.innerHTML = '<i class="fas fa-circle"></i><span>At least 6 characters long</span>';
                }
                
                // Calculate strength
                let strength = 0;
                if (password.length >= 6) strength += 25;
                if (password.match(/[a-z]/)) strength += 25;
                if (password.match(/[A-Z]/)) strength += 25;
                if (password.match(/[0-9]/)) strength += 25;
                
                // Update strength bar
                passwordStrength.style.width = strength + '%';
                if (strength < 50) {
                    passwordStrength.style.backgroundColor = '#dc3545';
                } else if (strength < 75) {
                    passwordStrength.style.backgroundColor = '#ffc107';
                } else {
                    passwordStrength.style.backgroundColor = '#28a745';
                }
                
                // Check password match
                checkPasswordMatch();
            });

            confirmPasswordInput.addEventListener('input', checkPasswordMatch);

            function checkPasswordMatch() {
                const newPassword = newPasswordInput.value;
                const confirmPassword = confirmPasswordInput.value;
                
                if (confirmPassword === '') {
                    passwordMatch.textContent = '';
                    reqMatch.classList.remove('valid', 'invalid');
                    reqMatch.innerHTML = '<i class="fas fa-circle"></i><span>Passwords must match</span>';
                } else if (newPassword === confirmPassword) {
                    passwordMatch.innerHTML = '<i class="fas fa-check-circle text-success me-1"></i> Passwords match';
                    reqMatch.classList.remove('invalid');
                    reqMatch.classList.add('valid');
                    reqMatch.innerHTML = '<i class="fas fa-check-circle"></i><span>Passwords match</span>';
                } else {
                    passwordMatch.innerHTML = '<i class="fas fa-times-circle text-danger me-1"></i> Passwords do not match';
                    reqMatch.classList.remove('valid');
                    reqMatch.classList.add('invalid');
                    reqMatch.innerHTML = '<i class="fas fa-circle"></i><span>Passwords must match</span>';
                }
            }

            // Form validation
            const form = document.getElementById('passwordForm');
            form.addEventListener('submit', function(e) {
                const newPassword = newPasswordInput.value;
                const confirmPassword = confirmPasswordInput.value;
                
                if (newPassword.length < 6) {
                    e.preventDefault();
                    newPasswordInput.focus();
                    newPasswordInput.classList.add('shake');
                    setTimeout(() => newPasswordInput.classList.remove('shake'), 500);
                } else if (newPassword !== confirmPassword) {
                    e.preventDefault();
                    confirmPasswordInput.focus();
                    confirmPasswordInput.classList.add('shake');
                    setTimeout(() => confirmPasswordInput.classList.remove('shake'), 500);
                }
            });

            // Add hover effects
            const interactiveElements = document.querySelectorAll('.btn, .nav-link');
            interactiveElements.forEach(element => {
                element.addEventListener('mouseenter', function() {
                    this.style.transform = 'scale(1.02)';
                });
                element.addEventListener('mouseleave', function() {
                    this.style.transform = 'scale(1)';
                });
            });
        });
    </script>
</body>
</html>