<?php
session_start();
require_once 'config/config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DKU - Project & Research Management System</title>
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

        /* Modern Hero Section */
        .hero {
            min-height: 100vh;
            display: flex;
            align-items: center;
            position: relative;
            overflow: hidden;
            background: linear-gradient(135deg, #1a237e 0%, #283593 50%, #5c6bc0 100%);
        }

        .hero::before {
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

        .hero-content {
            position: relative;
            z-index: 2;
            text-align: center;
            color: var(--white);
            padding: 2rem;
        }

        .hero-logo {
            height: 120px;
            width: auto;
            border-radius: 20px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.3);
            margin-bottom: 2rem;
            border: 3px solid var(--gold);
            animation: logoGlow 3s ease-in-out infinite alternate;
        }

        @keyframes logoGlow {
            0% { box-shadow: 0 8px 32px rgba(255,215,0,0.3); }
            100% { box-shadow: 0 12px 40px rgba(255,215,0,0.6); }
        }

        .university-badge {
            background: linear-gradient(135deg, rgba(255, 215, 0, 0.2), rgba(255, 215, 0, 0.1));
            backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 215, 0, 0.4);
            border-radius: 50px;
            padding: 0.8rem 2rem;
            display: inline-block;
            margin-bottom: 2rem;
            font-weight: 600;
            color: var(--gold);
            text-transform: uppercase;
            letter-spacing: 2px;
            font-size: 0.9rem;
            box-shadow: 0 8px 25px rgba(0,0,0,0.2);
            position: relative;
            overflow: hidden;
        }

        .university-badge::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
            transition: left 0.5s;
        }

        .university-badge:hover::before {
            left: 100%;
        }

        .main-title {
            font-family: 'Playfair Display', serif;
            font-size: 4rem;
            font-weight: 700;
            line-height: 1.1;
            margin-bottom: 2rem;
            text-shadow: 3px 3px 6px rgba(0,0,0,0.3);
            background: linear-gradient(135deg, #ffffff, #e8eaf6, #ffffff);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            position: relative;
            animation: textGlow 3s ease-in-out infinite alternate;
        }

        @keyframes textGlow {
            0% { text-shadow: 0 0 20px rgba(255,255,255,0.3); }
            100% { text-shadow: 0 0 30px rgba(255,255,255,0.6), 0 0 40px rgba(255,255,255,0.4); }
        }

        /* Modern Marquee Section */
        .modern-marquee {
            background: linear-gradient(90deg, var(--primary-blue), var(--accent-blue));
            padding: 1.5rem 0;
            position: relative;
            overflow: hidden;
            border-top: 2px solid var(--gold);
            border-bottom: 2px solid var(--gold);
        }

        .marquee-container {
            display: flex;
            animation: marqueeScroll 30s linear infinite;
            white-space: nowrap;
        }

        .marquee-item {
            display: inline-flex;
            align-items: center;
            padding: 0 3rem;
            color: var(--white);
            font-weight: 500;
            font-size: 1.1rem;
            position: relative;
        }

        .marquee-item i {
            color: var(--gold);
            margin-right: 10px;
            font-size: 1.2rem;
        }

        .marquee-item::after {
            content: '•';
            color: var(--gold);
            margin-left: 3rem;
            font-size: 1.5rem;
        }

        .marquee-item:last-child::after {
            display: none;
        }

        @keyframes marqueeScroll {
            0% { transform: translateX(0); }
            100% { transform: translateX(-50%); }
        }

        .marquee-container:hover {
            animation-play-state: paused;
        }

        /* Glass Morphism Cards */
        .feature-item {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 20px;
            padding: 2.5rem 2rem;
            text-align: center;
            transition: all 0.4s ease;
            position: relative;
            overflow: hidden;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
        }

        .feature-item::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(255,255,255,0.1), rgba(255,255,255,0.05));
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .feature-item:hover {
            transform: translateY(-15px) scale(1.02);
            border-color: rgba(255, 215, 0, 0.5);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.2);
        }

        .feature-item:hover::before {
            opacity: 1;
        }

        .feature-icon {
            width: 90px;
            height: 90px;
            background: linear-gradient(135deg, var(--primary-blue), var(--accent-blue));
            border-radius: 25px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            color: var(--white);
            font-size: 2.2rem;
            box-shadow: 0 8px 25px rgba(26, 35, 126, 0.4);
            transition: all 0.3s ease;
            position: relative;
        }

        .feature-item:hover .feature-icon {
            transform: rotateY(180deg) scale(1.1);
            background: linear-gradient(135deg, var(--gold), var(--dark-gold));
        }

        /* Modern Buttons */
        .btn-gold {
            background: linear-gradient(135deg, var(--gold), var(--dark-gold));
            color: var(--primary-blue);
            border: none;
            padding: 1rem 2.5rem;
            border-radius: 50px;
            font-weight: 600;
            font-size: 1.1rem;
            transition: all 0.3s ease;
            box-shadow: 0 5px 20px rgba(255, 215, 0, 0.4);
            position: relative;
            overflow: hidden;
        }

        .btn-gold:hover {
            transform: translateY(-3px) scale(1.05);
            box-shadow: 0 10px 30px rgba(255, 215, 0, 0.6);
            color: var(--primary-blue);
        }

        /* Holographic Effect */
        .holographic-card {
            position: relative;
            background: linear-gradient(135deg, 
                rgba(255,255,255,0.1), 
                rgba(255,255,255,0.05));
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: 20px;
            overflow: hidden;
        }

        .holographic-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, 
                transparent, 
                rgba(255,255,255,0.4), 
                transparent);
            transition: left 0.5s;
        }

        .holographic-card:hover::before {
            left: 100%;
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

        /* Modern Stats */
        .stat-item {
            text-align: center;
            position: relative;
            z-index: 2;
            padding: 2rem;
        }

        .stat-number {
            font-size: 3.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            background: linear-gradient(135deg, var(--gold), var(--neon-blue));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
            animation: countUp 2s ease-out;
        }

        @keyframes countUp {
            from { transform: scale(0.5); opacity: 0; }
            to { transform: scale(1); opacity: 1; }
        }

        /* 3D Transform Effects */
        .feature-3d {
            transform-style: preserve-3d;
            perspective: 1000px;
        }

        .feature-3d .feature-icon {
            transform: translateZ(20px);
        }

        .feature-3d:hover {
            transform: rotateY(10deg) rotateX(5deg);
        }

        /* Footer Logo */
        .footer-logo {
            height: 60px;
            width: auto;
            border-radius: 10px;
            margin-bottom: 1rem;
            border: 2px solid var(--gold);
            box-shadow: 0 4px 15px rgba(0,0,0,0.3);
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .main-title {
                font-size: 2.5rem;
            }
            
            .marquee-item {
                font-size: 0.9rem;
                padding: 0 1.5rem;
            }

            .feature-item {
                padding: 2rem 1rem;
            }

            .stat-number {
                font-size: 2.5rem;
            }

            .hero-logo {
                height: 80px;
            }

            .university-logo {
                height: 35px;
            }

            .brand-main {
                font-size: 1rem;
            }

            .brand-sub {
                font-size: 0.6rem;
            }
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 12px;
        }

        ::-webkit-scrollbar-track {
            background: linear-gradient(135deg, var(--primary-blue), var(--accent-blue));
        }

        ::-webkit-scrollbar-thumb {
            background: linear-gradient(135deg, var(--gold), var(--dark-gold));
            border-radius: 6px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: linear-gradient(135deg, var(--dark-gold), var(--gold));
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
                        <a class="nav-link active" href="index.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="about.php">About Us</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="contact.php">Contact Us</a>
                    </li>
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <li class="nav-item">
            
                        <li class="nav-item">
                            <a class="nav-link" href="logout.php">Logout</a>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="login.php">Login</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero">
        <!-- Particle Background -->
        <div class="particles-container" id="particles"></div>
        
        <!-- Decorative Elements -->
        <div class="decoration-circle circle-1"></div>
        <div class="decoration-circle circle-2"></div>
        <div class="decoration-circle circle-3"></div>
        
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-10">
                    <div class="hero-content">
                        
                        <div class="university-badge glowing">
                            <i class="fas fa-star me-2"></i>Excellence in Education & Innovation
                        </div>
                        
                        <h1 class="main-title">
                            DEBARK UNIVERSITY<br>
                            <span style="font-size: 3.5rem; display: block; margin-top: 1rem;">
                                PROJECT AND RESEARCH<br>
                                INFORMATION MANAGEMENT<br>
                                SYSTEM
                            </span>
                        </h1>
                        
                        <p class="subtitle" style="font-size: 1.4rem; margin-bottom: 3rem; color: rgba(255, 255, 255, 0.9);">
                            Transforming academic excellence through cutting-edge digital solutions. 
                            Empowering students and faculty with intelligent project and research management.
                        </p>
                        
                        <div class="hero-buttons">
                            
                        
                                <a href="login.php" class="btn btn-gold me-3">
                                    <i class="fas fa-sign-in-alt me-2"></i>Access System
                                </a>
                            
                            <a href="#features" class="btn btn-outline-light">
                                <i class="fas fa-rocket me-2"></i>Explore Features
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Modern Marquee Section -->
    <section class="modern-marquee">
        <div class="marquee-container">
            <div class="marquee-item">
                <i class="fas fa-bullhorn"></i>
                <span>Welcome to Debark University Project Management System</span>
            </div>
            <div class="marquee-item">
                <i class="fas fa-star"></i>
                <span>Excellence in Education and Research Innovation</span>
            </div>
            <div class="marquee-item">
                <i class="fas fa-clock"></i>
                <span>24/7 System Access Available for All Users</span>
            </div>
            <div class="marquee-item">
                <i class="fas fa-award"></i>
                <span>Recognized as Top Research University 2024</span>
            </div>
            <div class="marquee-item">
                <i class="fas fa-users"></i>
                <span>Join Our Community of 1500+ Active Users</span>
            </div>
            <div class="marquee-item">
                <i class="fas fa-bullhorn"></i>
                <span>Welcome to Debark University Project Management System</span>
            </div>
            <div class="marquee-item">
                <i class="fas fa-star"></i>
                <span>Excellence in Education and Research Innovation</span>
            </div>
            <div class="marquee-item">
                <i class="fas fa-clock"></i>
                <span>24/7 System Access Available for All Users</span>
            </div>
            <div class="marquee-item">
                <i class="fas fa-award"></i>
                <span>Recognized as Top Research University 2024</span>
            </div>
            <div class="marquee-item">
                <i class="fas fa-users"></i>
                <span>Join Our Community of 1500+ Active Users</span>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="features-grid" id="features" style="padding: 100px 0; background: var(--white);">
        <div class="container">
            <div class="section-title">
                <h2 style="font-family: 'Playfair Display', serif; font-size: 2.5rem; font-weight: 700; color: var(--primary-blue); margin-bottom: 1rem; text-align: center;">Advanced System Features</h2>
                <p style="font-size: 1.1rem; color: #666; max-width: 600px; margin: 0 auto; text-align: center;">Comprehensive tools for managing academic projects and research activities</p>
            </div>
            <div class="row g-4">
                <div class="col-md-6 col-lg-4">
                    <div class="feature-item feature-3d holographic-card">
                        <div class="feature-icon">
                            <i class="fas fa-project-diagram"></i>
                        </div>
                        <h4 style="font-weight: 600; margin-bottom: 1rem; color: var(--primary-blue);">Project Management</h4>
                        <p style="color: #666; line-height: 1.6;">End-to-end project lifecycle management from proposal to final submission and evaluation.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4">
                    <div class="feature-item feature-3d holographic-card">
                        <div class="feature-icon">
                            <i class="fas fa-users-cog"></i>
                        </div>
                        <h4 style="font-weight: 600; margin-bottom: 1rem; color: var(--primary-blue);">Role-Based Access</h4>
                        <p style="color: #666; line-height: 1.6;">Dedicated interfaces for Students, Advisors, Examiners, Coordinators, and Administrators.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4">
                    <div class="feature-item feature-3d holographic-card">
                        <div class="feature-icon">
                            <i class="fas fa-file-upload"></i>
                        </div>
                        <h4 style="font-weight: 600; margin-bottom: 1rem; color: var(--primary-blue);">Document Management</h4>
                        <p style="color: #666; line-height: 1.6;">Secure upload, storage, and management of project documents and research materials.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4">
                    <div class="feature-item feature-3d holographic-card">
                        <div class="feature-icon">
                            <i class="fas fa-comments"></i>
                        </div>
                        <h4 style="font-weight: 600; margin-bottom: 1rem; color: var(--primary-blue);">Collaboration Tools</h4>
                        <p style="color: #666; line-height: 1.6;">Real-time communication and feedback system between students and advisors.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4">
                    <div class="feature-item feature-3d holographic-card">
                        <div class="feature-icon">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <h4 style="font-weight: 600; margin-bottom: 1rem; color: var(--primary-blue);">Progress Tracking</h4>
                        <p style="color: #666; line-height: 1.6;">Visual progress monitoring with milestones and completion status updates.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4">
                    <div class="feature-item feature-3d holographic-card">
                        <div class="feature-icon">
                            <i class="fas fa-percentage"></i>
                        </div>
                        <h4 style="font-weight: 600; margin-bottom: 1rem; color: var(--primary-blue);">Grading System</h4>
                        <p style="color: #666; line-height: 1.6;">Automated grading with weighted evaluation (Advisor 30%, Examiner 70%).</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="stats-section" style="background: linear-gradient(135deg, var(--primary-blue), var(--accent-blue)); color: var(--white); padding: 80px 0; position: relative; overflow: hidden;">
        <div class="container">
            <div class="row text-center">
                <div class="col-md-3 col-6 mb-4">
                    <div class="stat-item">
                        <div class="stat-number" data-count="1500">0</div>
                        <div class="stat-label" style="font-size: 1.1rem; opacity: 0.9; font-weight: 500;">Active Users</div>
                    </div>
                </div>
                <div class="col-md-3 col-6 mb-4">
                    <div class="stat-item">
                        <div class="stat-number" data-count="750">0</div>
                        <div class="stat-label" style="font-size: 1.1rem; opacity: 0.9; font-weight: 500;">Projects Managed</div>
                    </div>
                </div>
                <div class="col-md-3 col-6 mb-4">
                    <div class="stat-item">
                        <div class="stat-number" data-count="98">0</div>
                        <div class="stat-label" style="font-size: 1.1rem; opacity: 0.9; font-weight: 500;">Success Rate</div>
                    </div>
                </div>
                <div class="col-md-3 col-6 mb-4">
                    <div class="stat-item">
                        <div class="stat-number" data-count="24">0</div>
                        <div class="stat-label" style="font-size: 1.1rem; opacity: 0.9; font-weight: 500;">/7 Support</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer" style="background: var(--primary-blue); color: var(--white); padding: 60px 0 20px; position: relative;">
        <div class="container">
            <div class="row">
                <div class="col-lg-4 mb-4 mb-lg-0">
                    <img src="image/download.jpg" alt="Debark University Logo" class="footer-logo">
                    <h5 style="font-weight: 600; margin-bottom: 1.5rem; color: var(--gold);">
                        DEBARK UNIVERSITY
                    </h5>
                    <p class="mt-3" style="color: rgba(255, 255, 255, 0.7);">
                        Committed to academic excellence and innovation in education. 
                        Empowering students and faculty through cutting-edge technology solutions.
                    </p>
                    <div class="social-links mt-4" style="display: flex; gap: 1rem;">
                        <a href="#" style="width: 40px; height: 40px; background: rgba(255, 255, 255, 0.1); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: var(--white); text-decoration: none; transition: all 0.3s ease;"><i class="fab fa-facebook-f"></i></a>
                        <a href="#" style="width: 40px; height: 40px; background: rgba(255, 255, 255, 0.1); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: var(--white); text-decoration: none; transition: all 0.3s ease;"><i class="fab fa-twitter"></i></a>
                        <a href="#" style="width: 40px; height: 40px; background: rgba(255, 255, 255, 0.1); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: var(--white); text-decoration: none; transition: all 0.3s ease;"><i class="fab fa-linkedin-in"></i></a>
                        <a href="#" style="width: 40px; height: 40px; background: rgba(255, 255, 255, 0.1); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: var(--white); text-decoration: none; transition: all 0.3s ease;"><i class="fab fa-instagram"></i></a>
                    </div>
                </div>
                <div class="col-lg-2 col-6 mb-4 mb-lg-0">
                    <h5 style="font-weight: 600; margin-bottom: 1.5rem; color: var(--gold);">Quick Links</h5>
                    <ul class="footer-links" style="list-style: none; padding: 0;">
                        <li style="margin-bottom: 0.5rem;"><a href="index.php" style="color: rgba(255, 255, 255, 0.7); text-decoration: none; transition: color 0.3s ease;">Home</a></li>
                        <li style="margin-bottom: 0.5rem;"><a href="about.php" style="color: rgba(255, 255, 255, 0.7); text-decoration: none; transition: color 0.3s ease;">About Us</a></li>
                        <li style="margin-bottom: 0.5rem;"><a href="#features" style="color: rgba(255, 255, 255, 0.7); text-decoration: none; transition: color 0.3s ease;">Features</a></li>
                        <li style="margin-bottom: 0.5rem;"><a href="contact.php" style="color: rgba(255, 255, 255, 0.7); text-decoration: none; transition: color 0.3s ease;">Contact</a></li>
                    </ul>
                </div>
                <div class="col-lg-2 col-6 mb-4 mb-lg-0">
                    <h5 style="font-weight: 600; margin-bottom: 1.5rem; color: var(--gold);">System Access</h5>
                    <ul class="footer-links" style="list-style: none; padding: 0;">
                        <?php if (isset($_SESSION['user_id'])): ?>
                            <li style="margin-bottom: 0.5rem;"><a href="dashboard.php" style="color: rgba(255, 255, 255, 0.7); text-decoration: none; transition: color 0.3s ease;">Dashboard</a></li>
                            <li style="margin-bottom: 0.5rem;"><a href="logout.php" style="color: rgba(255, 255, 255, 0.7); text-decoration: none; transition: color 0.3s ease;">Logout</a></li>
                        <?php else: ?>
                            <li style="margin-bottom: 0.5rem;"><a href="login.php" style="color: rgba(255, 255, 255, 0.7); text-decoration: none; transition: color 0.3s ease;">Login</a></li>
                            <li style="margin-bottom: 0.5rem;"><a href="login.php" style="color: rgba(255, 255, 255, 0.7); text-decoration: none; transition: color 0.3s ease;">Register</a></li>
                        <?php endif; ?>
                        <li style="margin-bottom: 0.5rem;"><a href="#" style="color: rgba(255, 255, 255, 0.7); text-decoration: none; transition: color 0.3s ease;">Support</a></li>
                        <li style="margin-bottom: 0.5rem;"><a href="#" style="color: rgba(255, 255, 255, 0.7); text-decoration: none; transition: color 0.3s ease;">Help Desk</a></li>
                    </ul>
                </div>
                <div class="col-lg-4">
                    <h5 style="font-weight: 600; margin-bottom: 1.5rem; color: var(--gold);">Contact Information</h5>
                    <div style="color: rgba(255, 255, 255, 0.7);">
                        <p class="mb-2">
                            <i class="fas fa-map-marker-alt me-2"></i>
                            Debark Town, North Gondar Zone, Ethiopia
                        </p>
                        <p class="mb-2">
                            <i class="fas fa-phone me-2"></i>
                            +251 XXX XXX XXX
                        </p>
                        <p class="mb-2">
                            <i class="fas fa-envelope me-2"></i>
                            info@dku.edu.et
                        </p>
                    </div>
                </div>
            </div>
            <div class="footer-bottom" style="border-top: 1px solid rgba(255, 255, 255, 0.1); padding-top: 20px; margin-top: 40px; text-align: center; color: rgba(255, 255, 255, 0.7);">
                <p>&copy; 2024 Debark University. All rights reserved. | Project & Research Information Management System v2.0</p>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Enhanced animated counter
        function animateCounter() {
            const counters = document.querySelectorAll('.stat-number');
            const speed = 200;

            counters.forEach(counter => {
                const target = +counter.getAttribute('data-count');
                const count = +counter.innerText;
                const increment = target / speed;

                if (count < target) {
                    counter.innerText = Math.ceil(count + increment);
                    setTimeout(animateCounter, 1);
                } else {
                    counter.innerText = target;
                }
            });
        }

        // Particle background generator
        function createParticles() {
            const container = document.getElementById('particles');
            const particleCount = 50;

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

        // Enhanced animations with Intersection Observer
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    if (entry.target.classList.contains('stats-section')) {
                        animateCounter();
                    }
                    if (entry.target.classList.contains('feature-item')) {
                        entry.target.style.opacity = '1';
                        entry.target.style.transform = 'translateY(0)';
                    }
                }
            });
        }, { threshold: 0.1 });

        // Initialize all enhanced features
        document.addEventListener('DOMContentLoaded', function() {
            // Create particle background
            createParticles();

            // Animate feature cards with enhanced effects
            const featureItems = document.querySelectorAll('.feature-item');
            featureItems.forEach((item, index) => {
                item.style.opacity = '0';
                item.style.transform = 'translateY(30px)';
                item.style.transition = `all 0.6s ease ${index * 0.1}s`;
                observer.observe(item);
            });

            // Enhanced smooth scrolling
            document.querySelectorAll('a[href^="#"]').forEach(anchor => {
                anchor.addEventListener('click', function (e) {
                    e.preventDefault();
                    const target = document.querySelector(this.getAttribute('href'));
                    if (target) {
                        target.scrollIntoView({
                            behavior: 'smooth',
                            block: 'start'
                        });
                    }
                });
            });

            // Dynamic navbar background
            window.addEventListener('scroll', function() {
                const navbar = document.querySelector('.navbar');
                const scrollY = window.scrollY;
                
                if (scrollY > 100) {
                    navbar.style.background = 'rgba(26, 35, 126, 0.98)';
                    navbar.style.backdropFilter = 'blur(25px)';
                } else {
                    navbar.style.background = 'rgba(26, 35, 126, 0.95)';
                    navbar.style.backdropFilter = 'blur(20px)';
                }
            });

            // Initialize stats animation observer
            const statsSection = document.querySelector('.stats-section');
            if (statsSection) {
                observer.observe(statsSection);
            }

            // Add hover effects to all interactive elements
            const interactiveElements = document.querySelectorAll('.btn, .feature-item, .nav-link');
            interactiveElements.forEach(element => {
                element.addEventListener('mouseenter', function() {
                    this.style.transform = 'scale(1.05)';
                });
                element.addEventListener('mouseleave', function() {
                    this.style.transform = 'scale(1)';
                });
            });
        });

        // Enhanced floating animation for decorative elements
        document.querySelectorAll('.decoration-circle').forEach((circle, index) => {
            circle.style.animation = `float ${6 + index * 2}s ease-in-out infinite`;
        });
    </script>
</body>
</html>