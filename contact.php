<?php
session_start();
require_once 'config/config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us - DKU Project System</title>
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
            min-height: 50vh;
            display: flex;
            align-items: center;
            position: relative;
            overflow: hidden;
            background: linear-gradient(135deg, #1a237e 0%, #283593 50%, #5c6bc0 100%);
            padding: 120px 0 60px;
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

        /* Contact Content */
        .contact-content {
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

        /* Glass Morphism Form */
        .contact-form {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 20px;
            padding: 3rem;
            transition: all 0.4s ease;
            position: relative;
            overflow: hidden;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
        }

        .contact-form::before {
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

        .contact-form:hover {
            transform: translateY(-10px);
            border-color: rgba(255, 215, 0, 0.5);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.2);
        }

        .contact-form:hover::before {
            opacity: 1;
        }

        /* Contact Info Cards */
        .contact-info {
            padding-left: 2rem;
        }

        .contact-item {
            display: flex;
            align-items: flex-start;
            margin-bottom: 2rem;
            padding: 2rem;
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 20px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            transition: all 0.4s ease;
            position: relative;
            overflow: hidden;
        }

        .contact-item::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.4), transparent);
            transition: left 0.5s;
        }

        .contact-item:hover::before {
            left: 100%;
        }

        .contact-item:hover {
            transform: translateY(-10px) scale(1.02);
            border-color: rgba(255, 215, 0, 0.5);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.2);
        }

        .contact-icon {
            width: 70px;
            height: 70px;
            background: linear-gradient(135deg, var(--primary-blue), var(--accent-blue));
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--white);
            font-size: 1.8rem;
            margin-right: 1.5rem;
            flex-shrink: 0;
            box-shadow: 0 5px 15px rgba(26, 35, 126, 0.3);
            transition: all 0.3s ease;
        }

        .contact-item:hover .contact-icon {
            transform: scale(1.2) rotate(10deg);
            background: linear-gradient(135deg, var(--gold), var(--dark-gold));
        }

        .contact-details h5 {
            font-weight: 600;
            margin-bottom: 0.8rem;
            color: var(--primary-blue);
        }

        .contact-details p {
            color: #666;
            margin: 0;
            line-height: 1.6;
        }

        /* Modern Form Controls */
        .form-control {
            border-radius: 15px;
            padding: 15px 20px;
            border: 2px solid rgba(255, 255, 255, 0.3);
            background: rgba(255, 255, 255, 0.9);
            transition: all 0.3s ease;
            font-size: 1rem;
        }

        .form-control:focus {
            border-color: var(--primary-blue);
            background: var(--white);
            box-shadow: 0 0 0 0.3rem rgba(26, 35, 126, 0.15);
            transform: translateY(-2px);
        }

        .form-label {
            font-weight: 600;
            color: var(--primary-blue);
            margin-bottom: 0.8rem;
        }

        /* Modern Buttons */
        .btn-gold {
            background: linear-gradient(135deg, var(--gold), var(--dark-gold));
            color: var(--primary-blue);
            border: none;
            padding: 15px 35px;
            border-radius: 15px;
            font-weight: 600;
            font-size: 1.1rem;
            transition: all 0.3s ease;
            box-shadow: 0 5px 20px rgba(255, 215, 0, 0.4);
            position: relative;
            overflow: hidden;
            width: 100%;
        }

        .btn-gold:hover {
            transform: translateY(-3px) scale(1.05);
            box-shadow: 0 10px 30px rgba(255, 215, 0, 0.6);
            color: var(--primary-blue);
        }

        .btn-gold::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
            transition: left 0.5s;
        }

        .btn-gold:hover::before {
            left: 100%;
        }

        /* Map Container */
        .map-container {
            margin-top: 80px;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 15px 40px rgba(0,0,0,0.1);
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            padding: 3rem;
            text-align: center;
            transition: all 0.4s ease;
        }

        .map-container:hover {
            transform: translateY(-10px);
            border-color: rgba(255, 215, 0, 0.5);
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.2);
        }

        .map-icon {
            font-size: 4rem;
            color: var(--primary-blue);
            margin-bottom: 1.5rem;
            animation: bounce 2s infinite;
        }

        @keyframes bounce {
            0%, 20%, 50%, 80%, 100% {transform: translateY(0);}
            40% {transform: translateY(-10px);}
            60% {transform: translateY(-5px);}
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

            .contact-form {
                padding: 2rem;
            }

            .contact-info {
                padding-left: 0;
                margin-top: 3rem;
            }

            .contact-item {
                padding: 1.5rem;
            }

            .contact-icon {
                width: 50px;
                height: 50px;
                font-size: 1.3rem;
                margin-right: 1rem;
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
                        <a class="nav-link" href="about.php">About Us</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="contact.php">Contact Us</a>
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
                        <h1 class="page-title">Contact Us</h1>
                        <p class="page-subtitle">
                            Get in touch with Debark University - We're here to help you with any inquiries about our programs, research, or campus facilities.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Contact Content -->
    <section class="contact-content">
        <div class="container">
            <h2 class="section-title">Get In Touch</h2>
            
            <div class="row">
                <div class="col-lg-8">
                    <div class="contact-form">
                        <h3 class="mb-4" style="color: var(--primary-blue); font-weight: 600;">
                            <i class="fas fa-paper-plane me-2"></i>Send us a Message
                        </h3>
                        <form id="contactForm">
                            <div class="row">
                                <div class="col-md-6 mb-4">
                                    <label for="name" class="form-label">Full Name</label>
                                    <input type="text" class="form-control" id="name" required placeholder="Enter your full name">
                                </div>
                                <div class="col-md-6 mb-4">
                                    <label for="email" class="form-label">Email Address</label>
                                    <input type="email" class="form-control" id="email" required placeholder="Enter your email address">
                                </div>
                            </div>
                            <div class="mb-4">
                                <label for="subject" class="form-label">Subject</label>
                                <input type="text" class="form-control" id="subject" required placeholder="What is this regarding?">
                            </div>
                            <div class="mb-4">
                                <label for="department" class="form-label">Department</label>
                                <select class="form-control" id="department">
                                    <option value="">Select Department</option>
                                    <option value="computer-science">Computer Science</option>
                                    <option value="information-technology">Information Technology</option>
                                    <option value="engineering">Engineering</option>
                                    <option value="business">Business Administration</option>
                                    <option value="education">Education</option>
                                    <option value="research">Research Office</option>
                                    <option value="admissions">Admissions</option>
                                    <option value="student-affairs">Student Affairs</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>
                            <div class="mb-4">
                                <label for="message" class="form-label">Message</label>
                                <textarea class="form-control" id="message" rows="6" required placeholder="Please describe your inquiry in detail..."></textarea>
                            </div>
                            <button type="submit" class="btn-gold">
                                <i class="fas fa-paper-plane me-2"></i>Send Message
                            </button>
                        </form>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="contact-info">
                        <h3 class="mb-4" style="color: var(--primary-blue); font-weight: 600;">
                            <i class="fas fa-info-circle me-2"></i>Contact Information
                        </h3>
                        
                        <div class="contact-item">
                            <div class="contact-icon">
                                <i class="fas fa-map-marker-alt"></i>
                            </div>
                            <div class="contact-details">
                                <h5>Main Campus</h5>
                                <p>
                                    Debark Town<br>
                                    North Gondar Zone<br>
                                    Amhara Region, Ethiopia
                                </p>
                            </div>
                        </div>

                        <div class="contact-item">
                            <div class="contact-icon">
                                <i class="fas fa-phone"></i>
                            </div>
                            <div class="contact-details">
                                <h5>Phone Numbers</h5>
                                <p>
                                    Main: +251 XXX XXX XXX<br>
                                    Admin: +251 XXX XXX XXX<br>
                                    Emergency: +251 XXX XXX XXX
                                </p>
                            </div>
                        </div>

                        <div class="contact-item">
                            <div class="contact-icon">
                                <i class="fas fa-envelope"></i>
                            </div>
                            <div class="contact-details">
                                <h5>Email Addresses</h5>
                                <p>
                                    General: info@dku.edu.et<br>
                                    Admissions: admission@dku.edu.et<br>
                                    Support: support@dku.edu.et
                                </p>
                            </div>
                        </div>

                        <div class="contact-item">
                            <div class="contact-icon">
                                <i class="fas fa-clock"></i>
                            </div>
                            <div class="contact-details">
                                <h5>Working Hours</h5>
                                <p>
                                    Monday - Friday: 8:00 AM - 5:00 PM<br>
                                    Saturday: 8:00 AM - 12:00 PM<br>
                                    Sunday: Closed
                                </p>
                            </div>
                        </div>

                        <div class="contact-item">
                            <div class="contact-icon">
                                <i class="fas fa-university"></i>
                            </div>
                            <div class="contact-details">
                                <h5>Quick Links</h5>
                                <p>
                                    • Academic Calendar<br>
                                    • Department Directory<br>
                                    • Staff Portal<br>
                                    • Student Portal
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Map Section -->
            <div class="map-container">
                <div class="row align-items-center">
                    <div class="col-md-6">
                        <i class="fas fa-map-marked-alt map-icon"></i>
                        <h4 style="color: var(--primary-blue); margin-bottom: 1rem;">Campus Location</h4>
                        <p style="color: #666; line-height: 1.6;">
                            Debark Town, North Gondar Zone, Ethiopia<br>
                            Near the majestic Simian Mountains National Park
                        </p>
                        <div class="mt-4">
                            <h6 style="color: var(--primary-blue);">Getting Here:</h6>
                            <p style="color: #666; font-size: 0.9rem;">
                                • Located 100km from Gondar city<br>
                                • Accessible via the Gondar-Debark highway<br>
                                • Public transport available daily
                            </p>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div style="background: linear-gradient(135deg, var(--light-blue), #f8f9fa); padding: 80px 20px; border-radius: 15px; text-align: center;">
                            <i class="fas fa-map fa-3x text-muted mb-3"></i>
                            <p class="text-muted">Interactive Campus Map</p>
                            <small class="text-muted">Map integration would be implemented here</small>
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

        // Enhanced animations with Intersection Observer
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    if (entry.target.classList.contains('contact-form') || 
                        entry.target.classList.contains('contact-item') ||
                        entry.target.classList.contains('map-container')) {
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

            // Animate elements with enhanced effects
            const animatedElements = document.querySelectorAll('.contact-form, .contact-item, .map-container');
            animatedElements.forEach((element, index) => {
                element.style.opacity = '0';
                element.style.transform = 'translateY(30px)';
                element.style.transition = `all 0.6s ease ${index * 0.1}s`;
                observer.observe(element);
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

            // Contact form submission
            document.getElementById('contactForm').addEventListener('submit', function(e) {
                e.preventDefault();
                
                // Show success message
                const submitBtn = this.querySelector('button[type="submit"]');
                const originalText = submitBtn.innerHTML;
                
                submitBtn.innerHTML = '<i class="fas fa-check me-2"></i>Message Sent!';
                submitBtn.style.background = 'linear-gradient(135deg, #28a745, #20c997)';
                
                setTimeout(() => {
                    submitBtn.innerHTML = originalText;
                    submitBtn.style.background = 'linear-gradient(135deg, var(--gold), var(--dark-gold))';
                    this.reset();
                    
                    // Show success notification
                    alert('Thank you for your message! We will get back to you within 24 hours.');
                }, 2000);
            });

            // Add hover effects to all interactive elements
            const interactiveElements = document.querySelectorAll('.btn-gold, .nav-link, .contact-form, .contact-item, .map-container');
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