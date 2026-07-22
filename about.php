<?php
session_start();
require_once 'config/config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us - DKU Project System</title>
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
        .page-header {
            min-height: 60vh;
            display: flex;
            align-items: center;
            position: relative;
            overflow: hidden;
            background: linear-gradient(135deg, #1a237e 0%, #283593 50%, #5c6bc0 100%);
            padding: 120px 0 80px;
        }

        .page-header::before {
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

        .page-title {
            font-family: 'Playfair Display', serif;
            font-size: 4rem;
            font-weight: 700;
            line-height: 1.1;
            margin-bottom: 1rem;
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

        .page-subtitle {
            font-size: 1.4rem;
            margin-bottom: 2rem;
            color: rgba(255, 255, 255, 0.9);
            font-weight: 300;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
            line-height: 1.6;
            position: relative;
            z-index: 2;
        }

        /* About Content */
        .about-content {
            padding: 100px 0;
            background: var(--white);
        }

        .section-title {
            font-family: 'Playfair Display', serif;
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--primary-blue);
            margin-bottom: 3rem;
            text-align: center;
            position: relative;
        }

        .section-title::after {
            content: '';
            position: absolute;
            bottom: -15px;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 4px;
            background: linear-gradient(90deg, var(--gold), var(--dark-gold));
            border-radius: 2px;
        }

        /* Glass Morphism Cards */
        .content-card {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 20px;
            padding: 2.5rem 2rem;
            transition: all 0.4s ease;
            position: relative;
            overflow: hidden;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            margin-bottom: 2rem;
        }

        .content-card::before {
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

        .content-card:hover {
            transform: translateY(-10px) scale(1.02);
            border-color: rgba(255, 215, 0, 0.5);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.2);
        }

        .content-card:hover::before {
            opacity: 1;
        }

        /* Mission & Vision Section */
        .mission-vision {
            padding: 80px 0;
            background: linear-gradient(135deg, var(--light-blue), #f8f9fa);
            position: relative;
        }

        .mission-card, .vision-card {
            text-align: center;
            padding: 3rem 2rem;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(15px);
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            transition: all 0.4s ease;
            border: 1px solid rgba(255,255,255,0.3);
            position: relative;
            overflow: hidden;
        }

        .mission-card::before, .vision-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.4), transparent);
            transition: left 0.5s;
        }

        .mission-card:hover::before, .vision-card:hover::before {
            left: 100%;
        }

        .mission-card:hover, .vision-card:hover {
            transform: translateY(-15px);
            box-shadow: 0 20px 50px rgba(0,0,0,0.15);
        }

        .mission-icon, .vision-icon {
            width: 100px;
            height: 100px;
            background: linear-gradient(135deg, var(--primary-blue), var(--accent-blue));
            border-radius: 25px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 2rem;
            color: var(--white);
            font-size: 2.5rem;
            box-shadow: 0 8px 25px rgba(26, 35, 126, 0.4);
            transition: all 0.3s ease;
        }

        .mission-card:hover .mission-icon, .vision-card:hover .vision-icon {
            transform: rotateY(180deg) scale(1.1);
            background: linear-gradient(135deg, var(--gold), var(--dark-gold));
        }

        /* Values Grid */
        .values-grid {
            padding: 80px 0;
        }

        .value-card {
            text-align: center;
            padding: 2.5rem 2rem;
            border-radius: 20px;
            transition: all 0.4s ease;
            position: relative;
            overflow: hidden;
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            margin-bottom: 2rem;
        }

        .value-card::before {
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

        .value-card:hover::before {
            opacity: 1;
        }

        .value-card:hover {
            transform: translateY(-10px) scale(1.05);
            border-color: rgba(255, 215, 0, 0.5);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.2);
        }

        .value-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, var(--primary-blue), var(--accent-blue));
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            color: var(--white);
            font-size: 2rem;
            box-shadow: 0 5px 15px rgba(26, 35, 126, 0.3);
            transition: all 0.3s ease;
        }

        .value-card:hover .value-icon {
            transform: scale(1.2) rotate(10deg);
            background: linear-gradient(135deg, var(--gold), var(--dark-gold));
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
        .footer {
            background: var(--primary-blue);
            color: var(--white);
            padding: 60px 0 20px;
            position: relative;
        }

        .footer::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 2px;
            background: linear-gradient(90deg, transparent, var(--gold), transparent);
        }

        .footer-logo {
            height: 60px;
            width: auto;
            border-radius: 10px;
            margin-bottom: 1rem;
            border: 2px solid var(--gold);
            box-shadow: 0 4px 15px rgba(0,0,0,0.3);
        }

        .social-links {
            display: flex;
            gap: 1rem;
        }

        .social-links a {
            width: 40px;
            height: 40px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--white);
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .social-links a:hover {
            background: var(--gold);
            transform: translateY(-3px);
        }

        .footer-bottom {
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            padding-top: 20px;
            margin-top: 40px;
            text-align: center;
            color: rgba(255, 255, 255, 0.7);
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .page-title {
                font-size: 2.5rem;
            }
            
            .page-subtitle {
                font-size: 1.1rem;
            }

            .section-title {
                font-size: 2rem;
            }

            .mission-card, .vision-card {
                padding: 2rem 1rem;
                margin-bottom: 2rem;
            }

            .mission-icon, .vision-icon {
                width: 80px;
                height: 80px;
                font-size: 2rem;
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
                        <a class="nav-link active" href="about.php">About Us</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="contact.php">Contact Us</a>
                    </li>
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="dashboard.php">Dashboard</a>
                        </li>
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

    <!-- Page Header -->
    <section class="page-header">
        <!-- Particle Background -->
        <div class="particles-container" id="particles"></div>
        
        <!-- Decorative Elements -->
        <div class="decoration-circle circle-1"></div>
        <div class="decoration-circle circle-2"></div>
        <div class="decoration-circle circle-3"></div>
        
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-10">
                    <div class="text-center">
                        <h1 class="page-title">About Debark University</h1>
                        <p class="page-subtitle">
                            Excellence in Education, Innovation in Research - Transforming futures through academic excellence and cutting-edge research initiatives.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- About Content -->
    <section class="about-content">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-10">
                    <h2 class="section-title">Our Story</h2>
                    
                    <div class="content-card">
                        <h4 class="mb-4" style="color: var(--primary-blue); font-weight: 600;">
                            <i class="fas fa-map-marker-alt me-2"></i>Strategic Location
                        </h4>
                        <p class="lead" style="color: #666; line-height: 1.8;">
                            Nestled near the majestic Simian Mountains National Park, a UNESCO World Heritage Site, 
                            our university benefits from a unique geographical position that inspires academic 
                            exploration and research innovation. This strategic location provides unparalleled 
                            opportunities for environmental and ecological studies.
                        </p>
                    </div>

                    <div class="content-card">
                        <h4 class="mb-4" style="color: var(--primary-blue); font-weight: 600;">
                            <i class="fas fa-graduation-cap me-2"></i>Academic Excellence
                        </h4>
                        <p class="lead" style="color: #666; line-height: 1.8;">
                            Beginning with 1,173 students across four colleges and seventeen departments, 
                            Debark University has grown into a comprehensive institution offering diverse 
                            academic programs while maintaining our commitment to quality education. 
                            We continue to expand our academic offerings to meet evolving global demands.
                        </p>
                    </div>

                    <div class="content-card">
                        <h4 class="mb-4" style="color: var(--primary-blue); font-weight: 600;">
                            <i class="fas fa-flask me-2"></i>Research Focus
                        </h4>
                        <p class="lead" style="color: #666; line-height: 1.8;">
                            Our proximity to the Simian Mountains provides unparalleled opportunities for 
                            research in highland agriculture, biodiversity, tourism, and environmental studies, 
                            making us a hub for specialized academic inquiry and innovative research solutions.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Mission & Vision -->
            <div class="mission-vision">
                <div class="container">
                    <h2 class="section-title">Our Mission & Vision</h2>
                    <div class="row">
                        <div class="col-lg-6 mb-4">
                            <div class="mission-card">
                                <div class="mission-icon">
                                    <i class="fas fa-bullseye"></i>
                                </div>
                                <h3 style="color: var(--primary-blue); margin-bottom: 1.5rem;">Our Mission</h3>
                                <p style="color: #666; line-height: 1.8;">
                                    To provide quality education, conduct relevant research, and offer 
                                    community services that contribute to the development of Ethiopia 
                                    and the global community through innovative academic programs and 
                                    cutting-edge research initiatives that address real-world challenges.
                                </p>
                            </div>
                        </div>
                        <div class="col-lg-6 mb-4">
                            <div class="vision-card">
                                <div class="vision-icon">
                                    <i class="fas fa-eye"></i>
                                </div>
                                <h3 style="color: var(--primary-blue); margin-bottom: 1.5rem;">Our Vision</h3>
                                <p style="color: #666; line-height: 1.8;">
                                    To become a center of excellence in higher education and research, 
                                    recognized for our commitment to academic innovation, sustainable 
                                    development, and the production of competent graduates who can 
                                    compete globally and contribute meaningfully to society.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Core Values -->
            <div class="values-grid">
                <div class="container">
                    <h2 class="section-title">Our Core Values</h2>
                    <div class="row">
                        <div class="col-md-4 mb-4">
                            <div class="value-card">
                                <div class="value-icon">
                                    <i class="fas fa-graduation-cap"></i>
                                </div>
                                <h5 style="color: var(--primary-blue); font-weight: 600; margin-bottom: 1rem;">Excellence</h5>
                                <p style="color: #666; line-height: 1.6;">
                                    Commitment to the highest standards in teaching, research, and community service, 
                                    ensuring quality education and meaningful impact.
                                </p>
                            </div>
                        </div>
                        <div class="col-md-4 mb-4">
                            <div class="value-card">
                                <div class="value-icon">
                                    <i class="fas fa-lightbulb"></i>
                                </div>
                                <h5 style="color: var(--primary-blue); font-weight: 600; margin-bottom: 1rem;">Innovation</h5>
                                <p style="color: #666; line-height: 1.6;">
                                    Fostering creativity and embracing new technologies in education and research, 
                                    driving progress and transformative solutions.
                                </p>
                            </div>
                        </div>
                        <div class="col-md-4 mb-4">
                            <div class="value-card">
                                <div class="value-icon">
                                    <i class="fas fa-users"></i>
                                </div>
                                <h5 style="color: var(--primary-blue); font-weight: 600; margin-bottom: 1rem;">Collaboration</h5>
                                <p style="color: #666; line-height: 1.6;">
                                    Building partnerships with local and international institutions for mutual growth, 
                                    knowledge sharing, and collective impact.
                                </p>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4 mb-4">
                            <div class="value-card">
                                <div class="value-icon">
                                    <i class="fas fa-shield-alt"></i>
                                </div>
                                <h5 style="color: var(--primary-blue); font-weight: 600; margin-bottom: 1rem;">Integrity</h5>
                                <p style="color: #666; line-height: 1.6;">
                                    Upholding the highest ethical standards in all academic and research activities, 
                                    fostering trust and credibility.
                                </p>
                            </div>
                        </div>
                        <div class="col-md-4 mb-4">
                            <div class="value-card">
                                <div class="value-icon">
                                    <i class="fas fa-handshake"></i>
                                </div>
                                <h5 style="color: var(--primary-blue); font-weight: 600; margin-bottom: 1rem;">Service</h5>
                                <p style="color: #666; line-height: 1.6;">
                                    Dedicated to serving our community and society through meaningful outreach 
                                    programs and practical solutions.
                                </p>
                            </div>
                        </div>
                        <div class="col-md-4 mb-4">
                            <div class="value-card">
                                <div class="value-icon">
                                    <i class="fas fa-globe"></i>
                                </div>
                                <h5 style="color: var(--primary-blue); font-weight: 600; margin-bottom: 1rem;">Sustainability</h5>
                                <p style="color: #666; line-height: 1.6;">
                                    Committed to sustainable practices and environmental stewardship in all 
                                    university operations and research initiatives.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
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
                    <div class="social-links mt-4">
                        <a href="#"><i class="fab fa-facebook-f"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="#"><i class="fab fa-linkedin-in"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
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
            <div class="footer-bottom">
                <p>&copy; 2024 Debark University. All rights reserved. | Project & Research Information Management System v2.0</p>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Particle background generator
        function createParticles() {
            const container = document.getElementById('particles');
            const particleCount = 30;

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
                    if (entry.target.classList.contains('content-card') || 
                        entry.target.classList.contains('mission-card') || 
                        entry.target.classList.contains('vision-card') ||
                        entry.target.classList.contains('value-card')) {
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

            // Animate cards with enhanced effects
            const animatedCards = document.querySelectorAll('.content-card, .mission-card, .vision-card, .value-card');
            animatedCards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(30px)';
                card.style.transition = `all 0.6s ease ${index * 0.1}s`;
                observer.observe(card);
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

            // Add hover effects to all interactive elements
            const interactiveElements = document.querySelectorAll('.btn, .nav-link, .content-card, .mission-card, .vision-card, .value-card');
            interactiveElements.forEach(element => {
                element.addEventListener('mouseenter', function() {
                    this.style.transform = 'scale(1.02)';
                });
                element.addEventListener('mouseleave', function() {
                    if (!this.classList.contains('active')) {
                        this.style.transform = 'scale(1)';
                    }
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