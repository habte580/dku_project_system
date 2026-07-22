<?php
require_once 'config/config.php';

if (isLoggedIn()) {
    $user_name = $_SESSION['first_name'] . ' ' . $_SESSION['last_name'];
    logActivity('logout', 'User logged out successfully');
}

session_destroy();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Logged Out - DKU Project System</title>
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
            --light-gray: #f5f5f5;
            --neon-blue: #00f3ff;
            --electric-purple: #b967ff;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Montserrat', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            color: #333;
            overflow-x: hidden;
        }

        /* Modern Navigation */
        .navbar {
            background: rgba(26, 35, 126, 0.95);
            backdrop-filter: blur(20px);
            padding: 1rem 0;
            transition: all 0.3s ease;
            border-bottom: 2px solid var(--gold);
            box-shadow: 0 4px 30px rgba(0, 0, 0, 0.1);
        }

        .navbar-brand {
            font-family: 'Playfair Display', serif;
            font-weight: 700;
            color: var(--white) !important;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .university-logo {
            height: 50px;
            width: auto;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.3);
            transition: all 0.3s ease;
            border: 2px solid var(--gold);
        }

        .university-logo:hover {
            transform: scale(1.05);
            box-shadow: 0 6px 20px rgba(255,215,0,0.4);
        }

        .brand-text {
            display: flex;
            flex-direction: column;
        }

        .brand-main {
            font-size: 1.3rem;
            line-height: 1.2;
        }

        .brand-sub {
            font-size: 0.7rem;
            opacity: 0.8;
            font-weight: 400;
        }

        .nav-link {
            font-weight: 500;
            margin: 0 0.5rem;
            color: var(--white) !important;
            transition: all 0.3s ease;
            position: relative;
            padding: 0.5rem 1rem !important;
            border-radius: 25px;
        }

        .nav-link:hover {
            color: var(--gold) !important;
            background: rgba(255, 215, 0, 0.1);
        }

        .nav-link.active {
            background: linear-gradient(135deg, var(--gold), var(--dark-gold));
            color: var(--primary-blue) !important;
            font-weight: 600;
        }

        /* Logout Container */
        .logout-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
            padding: 100px 0 50px;
        }

        .logout-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: 
                radial-gradient(circle at 20% 80%, rgba(255, 215, 0, 0.15) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(255, 215, 0, 0.15) 0%, transparent 50%),
                radial-gradient(circle at 40% 40%, rgba(255, 255, 255, 0.1) 0%, transparent 50%);
            animation: float 6s ease-in-out infinite;
        }

        /* Glass Morphism Logout Card */
        .logout-card {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 25px;
            padding: 3rem;
            transition: all 0.4s ease;
            position: relative;
            overflow: hidden;
            box-shadow: 0 15px 50px rgba(0, 0, 0, 0.2);
            max-width: 500px;
            width: 100%;
            z-index: 2;
            text-align: center;
        }

        .logout-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.4), transparent);
            transition: left 0.5s;
        }

        .logout-card:hover::before {
            left: 100%;
        }

        .logout-card:hover {
            transform: translateY(-10px);
            border-color: rgba(255, 215, 0, 0.5);
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
        }

        .logout-icon {
            font-size: 5rem;
            color: var(--gold);
            margin-bottom: 2rem;
            animation: bounce 2s infinite;
        }

        @keyframes bounce {
            0%, 20%, 50%, 80%, 100% {transform: translateY(0);}
            40% {transform: translateY(-10px);}
            60% {transform: translateY(-5px);}
        }

        .logout-title {
            font-family: 'Playfair Display', serif;
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 1rem;
            background: linear-gradient(135deg, #ffffff, #e8eaf6);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .logout-message {
            color: rgba(255, 255, 255, 0.9);
            font-size: 1.2rem;
            margin-bottom: 2.5rem;
            line-height: 1.6;
        }

        /* Modern Buttons */
        .btn-gold {
            background: linear-gradient(135deg, var(--gold), var(--dark-gold));
            color: var(--primary-blue);
            border: none;
            padding: 15px 30px;
            border-radius: 15px;
            font-weight: 600;
            font-size: 1.1rem;
            transition: all 0.3s ease;
            box-shadow: 0 5px 20px rgba(255, 215, 0, 0.4);
            position: relative;
            overflow: hidden;
            text-decoration: none;
            display: inline-block;
            margin: 0.5rem;
        }

        .btn-gold:hover {
            transform: translateY(-3px) scale(1.05);
            box-shadow: 0 10px 30px rgba(255, 215, 0, 0.6);
            color: var(--primary-blue);
        }

        .btn-outline-light {
            border: 2px solid rgba(255, 255, 255, 0.3);
            color: var(--white);
            padding: 15px 30px;
            border-radius: 15px;
            font-weight: 600;
            font-size: 1.1rem;
            transition: all 0.3s ease;
            backdrop-filter: blur(10px);
            text-decoration: none;
            display: inline-block;
            margin: 0.5rem;
        }

        .btn-outline-light:hover {
            background: rgba(255, 255, 255, 0.1);
            border-color: var(--gold);
            color: var(--gold);
            transform: translateY(-3px);
        }

        /* Security Notice */
        .security-notice {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 15px;
            padding: 1.5rem;
            margin-top: 2rem;
            text-align: center;
        }

        .security-notice i {
            color: var(--gold);
            font-size: 1.2rem;
            margin-bottom: 0.5rem;
        }

        /* Particle Background */
        .particles-container {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 1;
            pointer-events: none;
        }

        .particle {
            position: absolute;
            background: rgba(255, 255, 255, 0.5);
            border-radius: 50%;
            animation: floatParticle 6s infinite ease-in-out;
        }

        @keyframes floatParticle {
            0%, 100% { transform: translate(0, 0) rotate(0deg); }
            25% { transform: translate(20px, -20px) rotate(90deg); }
            50% { transform: translate(0, -40px) rotate(180deg); }
            75% { transform: translate(-20px, -20px) rotate(270deg); }
        }

        /* Footer */
        .logout-footer {
            position: absolute;
            bottom: 20px;
            left: 0;
            right: 0;
            text-align: center;
            color: rgba(255, 255, 255, 0.7);
            z-index: 2;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .logout-card {
                margin: 1rem;
                padding: 2rem;
            }

            .logout-title {
                font-size: 2rem;
            }

            .logout-icon {
                font-size: 4rem;
            }

            .btn-gold, .btn-outline-light {
                display: block;
                width: 100%;
                margin: 0.5rem 0;
            }
        }

        /* Decorative Elements */
        .decoration-circle {
            position: absolute;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(255,215,0,0.1), transparent);
            z-index: 1;
        }

        .circle-1 {
            width: 200px;
            height: 200px;
            top: 10%;
            left: 5%;
            animation: float 8s ease-in-out infinite;
        }

        .circle-2 {
            width: 150px;
            height: 150px;
            bottom: 20%;
            right: 10%;
            animation: float 6s ease-in-out infinite reverse;
        }

        .circle-3 {
            width: 100px;
            height: 100px;
            top: 50%;
            left: 15%;
            animation: float 7s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(5deg); }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark fixed-top">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <img src="image/download.jpg" alt="Debark University Logo" class="university-logo">
                <div class="brand-text">
                    <span class="brand-main">DEBARK UNIVERSITY</span>
                    <small class="brand-sub">Excellence in Education</small>
                </div>
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="about.php">About Us</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="contact.php">Contact Us</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="login.php">Login</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Logout Container -->
    <section class="logout-container">
        <!-- Particle Background -->
        <div class="particles-container" id="particles"></div>
        
        <!-- Decorative Elements -->
        <div class="decoration-circle circle-1"></div>
        <div class="decoration-circle circle-2"></div>
        <div class="decoration-circle circle-3"></div>
        
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-8 col-lg-6">
                    <div class="logout-card">
                        <!-- Logout Icon -->
                        <div class="logout-icon">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        
                        <!-- Logout Message -->
                        <h1 class="logout-title">Successfully Logged Out</h1>
                        <p class="logout-message">
                            <?php if (isset($user_name)): ?>
                                Goodbye, <strong><?php echo htmlspecialchars($user_name); ?></strong>! You have been successfully logged out of the system.
                            <?php else: ?>
                                You have been successfully logged out of the system.
                            <?php endif; ?>
                        </p>

                        <!-- Action Buttons -->
                        <div class="button-group">
                            <a href="login.php" class="btn-gold">
                                <i class="fas fa-sign-in-alt me-2"></i>Login Again
                            </a>
                            <a href="index.php" class="btn-outline-light">
                                <i class="fas fa-home me-2"></i>Back to Homepage
                            </a>
                        </div>

                        <!-- Security Notice -->
                        <div class="security-notice">
                            <i class="fas fa-shield-alt"></i>
                            <p class="mb-0 small">
                                For security reasons, please close your browser window.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="logout-footer">
            <p class="mb-1">&copy; 2024 Debark University. All rights reserved.</p>
            <p class="small">Project & Research Information Management System v2.0</p>
        </div>
    </section>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Particle background generator
        function createParticles() {
            const container = document.getElementById('particles');
            const particleCount = 25;

            for (let i = 0; i < particleCount; i++) {
                const particle = document.createElement('div');
                particle.className = 'particle';
                
                // Random properties
                const size = Math.random() * 6 + 2;
                const posX = Math.random() * 100;
                const posY = Math.random() * 100;
                const delay = Math.random() * 6;
                const duration = Math.random() * 4 + 4;
                
                particle.style.width = `${size}px`;
                particle.style.height = `${size}px`;
                particle.style.left = `${posX}%`;
                particle.style.top = `${posY}%`;
                particle.style.animationDelay = `${delay}s`;
                particle.style.animationDuration = `${duration}s`;
                particle.style.opacity = Math.random() * 0.6 + 0.2;
                
                container.appendChild(particle);
            }
        }

        // Initialize features
        document.addEventListener('DOMContentLoaded', function() {
            // Create particle background
            createParticles();

            // Add hover effects to interactive elements
            const interactiveElements = document.querySelectorAll('.btn-gold, .btn-outline-light, .logout-card');
            interactiveElements.forEach(element => {
                element.addEventListener('mouseenter', function() {
                    this.style.transform = 'scale(1.02)';
                });
                element.addEventListener('mouseleave', function() {
                    this.style.transform = 'scale(1)';
                });
            });

            // Auto-redirect to login page after 8 seconds
            setTimeout(function() {
                window.location.href = 'login.php';
            }, 8000);
        });

        // Enhanced floating animation for decorative elements
        document.querySelectorAll('.decoration-circle').forEach((circle, index) => {
            circle.style.animation = `float ${6 + index * 2}s ease-in-out infinite`;
        });
    </script>
</body>
</html>