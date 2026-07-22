<?php
require_once 'config/config.php';

// Redirect if already logged in
if (isLoggedIn()) {
    // Redirect based on user role
    switch ($_SESSION['role']) {
        case 'admin':
            header("Location: admin/index.php");
            break;
        case 'department_head':
            header("Location: department_head/index.php");
            break;
        case 'coordinator':
            header("Location: coordinater/index.php");
            break;
        case 'advisor':
            header("Location: advisor/index.php");
            break;
        case 'examiner':
            header("Location: examiner/index.php");
            break;
        case 'student':
            header("Location: student/index.php");
            break;
        default:
            header("Location: dashboard.php");
    }
    exit;
}

$error = '';
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    
    // Basic validation
    if (empty($username) || empty($password)) {
        $error = "Please enter both username and password!";
    } else {
        try {
            // Prepare SQL query to find user
            $query = "SELECT user_id, first_name, last_name, username, password, role, email, department, status 
                      FROM users 
                      WHERE username = :username AND status = 'active' 
                      LIMIT 1";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(":username", $username);
            $stmt->execute();
            
            if ($stmt->rowCount() == 1) {
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
                
                // Verify password
                if (password_verify($password, $user['password'])) {
                    // Set session variables
                    $_SESSION['user_id'] = $user['user_id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['role'] = $user['role'];
                    $_SESSION['first_name'] = $user['first_name'];
                    $_SESSION['last_name'] = $user['last_name'];
                    $_SESSION['email'] = $user['email'];
                    $_SESSION['department'] = $user['department'];
                    
                    // Log the login activity
                    logActivity('login', 'User logged in successfully');
                    
                    // Set success message for redirect
                    $_SESSION['login_success'] = "Welcome back, " . $user['first_name'] . "!";
                    
                    // Redirect based on user role
                    switch ($user['role']) {
                        case 'admin':
                            header("Location: admin/index.php");
                            break;
                        case 'department_head':
                            header("Location: department_head/index.php");
                            break;
                        case 'coordinator':
                            header("Location: coordinater/index.php");
                            break;
                        case 'advisor':
                            header("Location: advisor/index.php");
                            break;
                        case 'examiner':
                            header("Location: examiner/index.php");
                            break;
                        case 'student':
                            header("Location: student/index.php");
                            break;
                        default:
                            header("Location: dashboard.php");
                    }
                    exit;
                    
                } else {
                    $error = "Invalid password! Please try again.";
                    logActivity('failed_login', "Failed login attempt for username: $username (invalid password)");
                }
            } else {
                $error = "Username not found or account is inactive!";
                logActivity('failed_login', "Failed login attempt for non-existent username: $username");
            }
            
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}

// Check for logout message
if (isset($_SESSION['logout_message'])) {
    $success = $_SESSION['logout_message'];
    unset($_SESSION['logout_message']);
}

// Check for session timeout
if (isset($_SESSION['session_timeout'])) {
    $error = "Your session has expired. Please login again.";
    unset($_SESSION['session_timeout']);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Debark University Project System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --primary: #4361ee;
            --secondary: #3a0ca3;
            --accent: #7209b7;
            --light: #f8f9fa;
            --dark: #212529;
            --success: #4cc9f0;
            --danger: #f72585;
            --warning: #f8961e;
            --info: #4895ef;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(-45deg, #ee7752, #e73c7e, #23a6d5, #23d5ab);
            background-size: 400% 400%;
            animation: gradient 15s ease infinite;
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }

        @keyframes gradient {
            0% {
                background-position: 0% 50%;
            }
            50% {
                background-position: 100% 50%;
            }
            100% {
                background-position: 0% 50%;
            }
        }

        .login-container {
            display: flex;
            width: 90%;
            max-width: 1200px;
            height: 80vh;
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.2);
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .welcome-section {
            flex: 1;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            padding: 40px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }

        .welcome-section::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, rgba(255,255,255,0) 70%);
            animation: pulse 8s infinite alternate;
        }

        @keyframes pulse {
            0% {
                transform: scale(0.8);
                opacity: 0.5;
            }
            100% {
                transform: scale(1.2);
                opacity: 0.8;
            }
        }

        .logo {
            font-size: 3rem;
            margin-bottom: 20px;
            text-align: center;
            animation: float 3s ease-in-out infinite;
        }

        @keyframes float {
            0% {
                transform: translateY(0px);
            }
            50% {
                transform: translateY(-10px);
            }
            100% {
                transform: translateY(0px);
            }
        }

        .welcome-section h1 {
            font-size: 2.5rem;
            margin-bottom: 10px;
            font-weight: 700;
        }

        .welcome-section p {
            font-size: 1.1rem;
            opacity: 0.9;
            margin-bottom: 30px;
        }

        .features {
            list-style: none;
            margin-top: 30px;
        }

        .features li {
            margin-bottom: 15px;
            display: flex;
            align-items: center;
        }

        .features i {
            margin-right: 10px;
            color: var(--success);
            font-size: 1.2rem;
        }

        .login-section {
            flex: 1;
            background: white;
            padding: 40px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            position: relative;
        }

        .login-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .login-header h2 {
            color: var(--primary);
            font-weight: 700;
            margin-bottom: 10px;
        }

        .login-header p {
            color: var(--dark);
            opacity: 0.7;
        }

        .form-group {
            position: relative;
            margin-bottom: 25px;
        }

        .form-control {
            border: none;
            border-bottom: 2px solid #e0e0e0;
            border-radius: 0;
            padding: 10px 0;
            font-size: 1rem;
            transition: all 0.3s;
            background: transparent;
        }

        .form-control:focus {
            box-shadow: none;
            border-bottom-color: var(--primary);
        }

        .form-label {
            position: absolute;
            top: 10px;
            left: 0;
            transition: all 0.3s;
            color: #999;
            pointer-events: none;
        }

        .form-control:focus + .form-label,
        .form-control:not(:placeholder-shown) + .form-label {
            top: -15px;
            font-size: 0.8rem;
            color: var(--primary);
        }

        .password-toggle {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #999;
            cursor: pointer;
        }

        .btn-login {
            background: linear-gradient(135deg, var(--primary), var(--accent));
            border: none;
            border-radius: 50px;
            padding: 12px;
            font-weight: 600;
            color: white;
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
        }

        .btn-login:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(67, 97, 238, 0.3);
        }

        .btn-login:active {
            transform: translateY(-1px);
        }

        .btn-login::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: 0.5s;
        }

        .btn-login:hover::before {
            left: 100%;
        }

        .additional-options {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 20px;
            font-size: 0.9rem;
        }

        .remember-me {
            display: flex;
            align-items: center;
        }

        .remember-me input {
            margin-right: 5px;
        }

        .forgot-password {
            color: var(--primary);
            text-decoration: none;
        }

        .forgot-password:hover {
            text-decoration: underline;
        }

        .role-badges {
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 30px;
        }

        .role-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .floating-elements {
            position: absolute;
            width: 100%;
            height: 100%;
            top: 0;
            left: 0;
            overflow: hidden;
            z-index: -1;
        }

        .floating-element {
            position: absolute;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            animation: floatAround 15s infinite linear;
        }

        @keyframes floatAround {
            0% {
                transform: translate(0, 0) rotate(0deg);
            }
            33% {
                transform: translate(30px, -50px) rotate(120deg);
            }
            66% {
                transform: translate(-20px, 20px) rotate(240deg);
            }
            100% {
                transform: translate(0, 0) rotate(360deg);
            }
        }

        .alert {
            border-radius: 10px;
            border: none;
            padding: 15px;
            margin-bottom: 20px;
        }

        .alert-success {
            background: rgba(76, 201, 240, 0.1);
            color: #0c5460;
            border-left: 4px solid var(--success);
        }

        .alert-danger {
            background: rgba(247, 37, 133, 0.1);
            color: #721c24;
            border-left: 4px solid var(--danger);
        }

        .system-info {
            text-align: center;
            margin-top: 30px;
            color: #6c757d;
            font-size: 0.8rem;
        }

        /* Responsive adjustments */
        @media (max-width: 992px) {
            .login-container {
                flex-direction: column;
                height: auto;
                margin: 20px;
            }
            
            .welcome-section, .login-section {
                padding: 30px;
            }
            
            .welcome-section {
                border-radius: 20px 20px 0 0;
            }
            
            .login-section {
                border-radius: 0 0 20px 20px;
            }
        }

        @media (max-width: 576px) {
            .welcome-section h1 {
                font-size: 2rem;
            }
            
            .additional-options {
                flex-direction: column;
                gap: 10px;
                align-items: flex-start;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <!-- Welcome Section -->
        <div class="welcome-section">
            <div class="floating-elements">
                <div class="floating-element" style="width: 80px; height: 80px; top: 10%; left: 10%; animation-delay: 0s;"></div>
                <div class="floating-element" style="width: 60px; height: 60px; top: 70%; left: 80%; animation-delay: 2s;"></div>
                <div class="floating-element" style="width: 100px; height: 100px; top: 40%; left: 70%; animation-delay: 4s;"></div>
                <div class="floating-element" style="width: 50px; height: 50px; top: 80%; left: 20%; animation-delay: 6s;"></div>
                <div class="floating-element" style="width: 70px; height: 70px; top: 20%; left: 50%; animation-delay: 8s;"></div>
            </div>
            
            <div class="logo">
                <i class="fas fa-graduation-cap"></i>
            </div>
            <h1>DEBARK UNIVERSITY</h1>
            <p>Project & Research Management System</p>
            
            <ul class="features">
                <li><i class="fas fa-check-circle"></i> Streamlined project management</li>
                <li><i class="fas fa-check-circle"></i> Real-time collaboration</li>
                <li><i class="fas fa-check-circle"></i> Advanced research tracking</li>
                <li><i class="fas fa-check-circle"></i> Secure data management</li>
            </ul>
            
            <div class="role-badges">
                <span class="badge bg-light text-dark role-badge">Admin</span>
                <span class="badge bg-info role-badge">Department Head</span>
                <span class="badge bg-warning role-badge">Coordinator</span>
                <span class="badge bg-success role-badge">Advisor</span>
                <span class="badge bg-secondary role-badge">Examiner</span>
                <span class="badge bg-dark role-badge">Student</span>
            </div>
        </div>
        
        <!-- Login Form Section -->
        <div class="login-section">
            <div class="login-header">
                <h2>Welcome Back</h2>
                <p>Sign in to access your account</p>
            </div>
            
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle me-2"></i> <?php echo $success; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-triangle me-2"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" id="loginForm" autocomplete="off">
                <div class="form-group">
                    <input type="text" class="form-control" id="username" name="username" 
                           placeholder=" " required autofocus autocomplete="new-username">
                    <label for="username" class="form-label">
                        <i class="fas fa-user me-1"></i> Username
                    </label>
                </div>
                
                <div class="form-group">
                    <input type="password" class="form-control" id="password" name="password" 
                           placeholder=" " required autocomplete="new-password">
                    <label for="password" class="form-label">
                        <i class="fas fa-lock me-1"></i> Password
                    </label>
                    <button type="button" class="password-toggle" id="showPassword">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
                
                <div class="additional-options">
                    <div class="remember-me">
                        <input type="checkbox" id="remember" disabled>
                        <label for="remember" style="opacity: 0.5;">Remember me (disabled)</label>
                    </div>
                    <a href="#" class="forgot-password">Forgot Password?</a>
                </div>
                
                <button type="submit" class="btn btn-login w-100 mt-3">
                    <i class="fas fa-sign-in-alt me-2"></i> Sign In
                </button>
            </form>
            
            <div class="system-info">
                <p>&copy; 2024 Debark University. All rights reserved.</p>
                <p>Project & Research Information Management System v2.0</p>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Show/Hide Password
            const showPasswordBtn = document.getElementById('showPassword');
            const passwordInput = document.getElementById('password');
            const passwordIcon = showPasswordBtn.querySelector('i');
            
            showPasswordBtn.addEventListener('click', function() {
                if (passwordInput.type === 'password') {
                    passwordInput.type = 'text';
                    passwordIcon.classList.remove('fa-eye');
                    passwordIcon.classList.add('fa-eye-slash');
                } else {
                    passwordInput.type = 'password';
                    passwordIcon.classList.remove('fa-eye-slash');
                    passwordIcon.classList.add('fa-eye');
                }
            });
            
            // Form validation
            const loginForm = document.getElementById('loginForm');
            loginForm.addEventListener('submit', function(e) {
                const username = document.getElementById('username').value.trim();
                const password = document.getElementById('password').value;
                
                if (!username || !password) {
                    e.preventDefault();
                    // Add shake animation to empty fields
                    if (!username) {
                        document.getElementById('username').classList.add('is-invalid');
                        setTimeout(() => {
                            document.getElementById('username').classList.remove('is-invalid');
                        }, 1000);
                    }
                    if (!password) {
                        document.getElementById('password').classList.add('is-invalid');
                        setTimeout(() => {
                            document.getElementById('password').classList.remove('is-invalid');
                        }, 1000);
                    }
                    return false;
                }
                
                // Add loading state to button
                const submitBtn = this.querySelector('button[type="submit"]');
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Signing In...';
                submitBtn.disabled = true;
            });
            
            // Auto-focus username field
            document.getElementById('username').focus();
            
            // Add floating label functionality
            const formInputs = document.querySelectorAll('.form-control');
            formInputs.forEach(input => {
                input.addEventListener('focus', function() {
                    this.parentElement.classList.add('focused');
                });
                
                input.addEventListener('blur', function() {
                    if (this.value === '') {
                        this.parentElement.classList.remove('focused');
                    }
                });
                
                // Check if input has value on page load
                if (input.value !== '') {
                    input.parentElement.classList.add('focused');
                }
            });
            
            // Create additional floating elements dynamically
            const floatingContainer = document.querySelector('.floating-elements');
            for (let i = 0; i < 5; i++) {
                const size = Math.random() * 60 + 30;
                const top = Math.random() * 100;
                const left = Math.random() * 100;
                const delay = Math.random() * 10;
                
                const element = document.createElement('div');
                element.className = 'floating-element';
                element.style.width = `${size}px`;
                element.style.height = `${size}px`;
                element.style.top = `${top}%`;
                element.style.left = `${left}%`;
                element.style.animationDelay = `${delay}s`;
                
                floatingContainer.appendChild(element);
            }
        });
    </script>
</body>
</html>