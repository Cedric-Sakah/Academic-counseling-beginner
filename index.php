<?php
require_once __DIR__ . '/includes/config/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

// If user is already logged in, redirect to appropriate portal
if (isLoggedIn()) {
    $user_type = getUserType();
    switch($user_type) {
        case 'student':
            redirect('pages/student/dashboard.php');
            break;
        case 'counselor':
            redirect('pages/counselor/dashboard.php');
            break;
        case 'administrator':
            redirect('pages/admin/dashboard.php');
            break;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Academic Counseling System</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
    :root {
        --primary: #2E5BFF;
        --primary-dark: #1A365D;
        --secondary: #008080;
        --secondary-light: #4DC0B5;
        --accent: #FF6B6B;
        --light: #F5F7FA;
        --dark: #1A202C;
        --gray: #718096;
        --light-gray: #E2E8F0;
    }
    
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }
    
    body {
        font-family: 'Inter', sans-serif;
        line-height: 1.6;
        color: var(--dark);
        background-color: var(--light);
        overflow-x: hidden;
    }
    
    .container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 0 20px;
    }
    
    .section-title {
        font-size: 2.5rem;
        font-weight: 700;
        color: var(--primary-dark);
        margin-bottom: 1rem;
        text-align: center;
    }
    
    .section-description {
        font-size: 1.1rem;
        color: var(--gray);
        text-align: center;
        max-width: 700px;
        margin: 0 auto 3rem;
        line-height: 1.6;
    }
    
    /* Navigation */
    .navbar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 1.2rem 5%;
        background: white;
        box-shadow: 0 2px 15px rgba(0,0,0,0.08);
        position: sticky;
        top: 0;
        z-index: 100;
    }
    
    .logo {
        display: flex;
        align-items: center;
        gap: 12px;
    }
    
    .logo-icon {
        font-size: 2.2rem;
        color: var(--primary);
    }
    
    .logo-text h1 {
        font-size: 1.6rem;
        font-weight: 700;
        color: var(--primary-dark);
        margin: 0;
        line-height: 1.2;
    }
    
    .logo-text p {
        font-size: 0.85rem;
        color: var(--gray);
        margin: 0;
    }
    
    .nav-links {
        display: flex;
        list-style: none;
        gap: 28px;
        margin: 0;
        padding: 0;
    }
    
    .nav-links a {
        text-decoration: none;
        color: var(--dark);
        font-weight: 500;
        padding: 0.5rem 0.8rem;
        border-radius: 6px;
        transition: all 0.3s ease;
        position: relative;
    }
    
    .nav-links a:hover {
        color: var(--primary);
    }
    
    .nav-links a::after {
        content: '';
        position: absolute;
        width: 0;
        height: 2px;
        bottom: 0;
        left: 50%;
        background-color: var(--primary);
        transition: all 0.3s ease;
    }
    
    .nav-links a:hover::after {
        width: 80%;
        left: 10%;
    }
    
    /* Hero Section */
    .hero {
        padding: 6rem 5%;
        background: linear-gradient(135deg, #f0f4ff 0%, #e8f2ff 100%);
        position: relative;
        overflow: hidden;
    }
    
    .hero-content {
        max-width: 1200px;
        margin: 0 auto;
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 4rem;
        align-items: center;
    }
    
    .hero-text {
        padding-right: 2rem;
    }
    
    .hero-badge {
        display: inline-block;
        background: linear-gradient(to right, var(--primary), var(--secondary));
        color: white;
        padding: 0.5rem 1.2rem;
        border-radius: 30px;
        font-size: 0.9rem;
        font-weight: 600;
        margin-bottom: 1.5rem;
        box-shadow: 0 4px 12px rgba(46, 91, 255, 0.2);
    }
    
    .hero-title {
        font-size: 3.2rem;
        font-weight: 800;
        color: var(--primary-dark);
        margin-bottom: 1.5rem;
        line-height: 1.2;
    }
    
    .hero-title span {
        background: linear-gradient(135deg, var(--primary), var(--secondary));
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }
    
    .hero-description {
        font-size: 1.2rem;
        color: var(--gray);
        margin-bottom: 2.5rem;
        line-height: 1.6;
    }
    
    .hero-buttons {
        display: flex;
        gap: 1rem;
        flex-wrap: wrap;
    }
    
    .btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 1rem 2.2rem;
        border-radius: 10px;
        text-decoration: none;
        font-weight: 600;
        transition: all 0.3s ease;
        border: none;
        cursor: pointer;
        font-size: 1rem;
        gap: 8px;
    }
    
    .btn-primary {
        background: var(--primary);
        color: white;
        box-shadow: 0 4px 14px rgba(46, 91, 255, 0.4);
    }
    
    .btn-primary:hover {
        background: #1a4dff;
        transform: translateY(-3px);
        box-shadow: 0 6px 18px rgba(46, 91, 255, 0.5);
    }
    
    .btn-secondary {
        border: 2px solid var(--primary);
        color: var(--primary);
        background: transparent;
    }
    
    .btn-secondary:hover {
        background: var(--primary);
        color: white;
        transform: translateY(-3px);
    }
    
    .hero-image {
        position: relative;
        display: flex;
        justify-content: center;
        align-items: center;
    }
    
    .image-container {
        width: 100%;
        height: 400px;
        background: linear-gradient(135deg, #e8f2ff 0%, #d9e6ff 100%);
        border-radius: 20px;
        display: flex;
        justify-content: center;
        align-items: center;
        overflow: hidden;
        box-shadow: 0 20px 40px rgba(0,0,0,0.1);
        position: relative;
    }
    
    .image-container::before {
        content: '';
        position: absolute;
        width: 200px;
        height: 200px;
        background: linear-gradient(135deg, var(--primary), var(--secondary));
        border-radius: 50%;
        filter: blur(80px);
        opacity: 0.3;
        top: -50px;
        left: -50px;
        z-index: 0;
    }
    
    .image-container::after {
        content: '';
        position: absolute;
        width: 150px;
        height: 150px;
        background: linear-gradient(135deg, var(--secondary-light), var(--accent));
        border-radius: 50%;
        filter: blur(60px);
        opacity: 0.2;
        bottom: -30px;
        right: -30px;
        z-index: 0;
    }
    
    .hero-img {
        font-size: 10rem;
        color: var(--primary);
        opacity: 0.7;
        z-index: 1;
    }
    
    /* Stats Section */
    .stats {
        padding: 5rem 5%;
        background: white;
    }
    
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 2rem;
    }
    
    .stat-card {
        background: var(--light);
        padding: 2.5rem 2rem;
        border-radius: 16px;
        text-align: center;
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        border: 1px solid var(--light-gray);
    }
    
    .stat-card:hover {
        transform: translateY(-8px);
        box-shadow: 0 15px 30px rgba(0,0,0,0.1);
    }
    
    .stat-icon {
        font-size: 3rem;
        color: var(--primary);
        margin-bottom: 1.5rem;
        display: inline-flex;
        justify-content: center;
        align-items: center;
        width: 80px;
        height: 80px;
        background: rgba(46, 91, 255, 0.1);
        border-radius: 50%;
    }
    
    .stat-number {
        font-size: 2.5rem;
        font-weight: 700;
        color: var(--primary-dark);
        margin-bottom: 0.5rem;
    }
    
    .stat-text {
        color: var(--gray);
        font-size: 1.1rem;
        font-weight: 500;
    }
    
    /* Features Section */
    .features {
        padding: 6rem 5%;
        background: linear-gradient(to bottom, white 0%, #f8faff 100%);
    }
    
    .features-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 2.5rem;
        margin-top: 3rem;
    }
    
    .feature-card {
        background: white;
        padding: 2.5rem;
        border-radius: 16px;
        box-shadow: 0 10px 25px rgba(0,0,0,0.06);
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        border: 1px solid var(--light-gray);
        display: flex;
        flex-direction: column;
        height: 100%;
    }
    
    .feature-card:hover {
        transform: translateY(-8px);
        box-shadow: 0 15px 35px rgba(0,0,0,0.1);
    }
    
    .feature-icon {
        width: 70px;
        height: 70px;
        background: linear-gradient(135deg, var(--primary), var(--secondary));
        border-radius: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 1.5rem;
        color: white;
        font-size: 1.8rem;
    }
    
    .feature-title {
        font-size: 1.5rem;
        font-weight: 700;
        color: var(--primary-dark);
        margin-bottom: 1rem;
    }
    
    .feature-description {
        color: var(--gray);
        line-height: 1.6;
        margin-bottom: 1.5rem;
        flex-grow: 1;
    }
    
    .feature-link {
        color: var(--primary);
        text-decoration: none;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 8px;
        transition: gap 0.3s ease;
    }
    
    .feature-link:hover {
        gap: 12px;
    }
    
    /* Portals Section */
    .portals {
        padding: 6rem 5%;
        background: white;
    }
    
    .portals-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 2.5rem;
        margin-top: 3rem;
    }
    
    .portal-card {
        background: var(--light);
        padding: 3rem 2.5rem;
        border-radius: 16px;
        text-align: center;
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        border: 1px solid var(--light-gray);
        display: flex;
        flex-direction: column;
        align-items: center;
    }
    
    .portal-card:hover {
        transform: translateY(-8px);
        box-shadow: 0 15px 35px rgba(0,0,0,0.1);
    }
    
    .portal-icon {
        width: 90px;
        height: 90px;
        background: linear-gradient(135deg, var(--primary), var(--secondary));
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 1.5rem;
        color: white;
        font-size: 2.5rem;
    }
    
    .portal-title {
        font-size: 1.6rem;
        font-weight: 700;
        color: var(--primary-dark);
        margin-bottom: 1rem;
    }
    
    .portal-description {
        color: var(--gray);
        margin-bottom: 2rem;
        line-height: 1.6;
        flex-grow: 1;
    }
    
    /* Benefits Section */
    .benefits {
        padding: 6rem 5%;
        background: linear-gradient(to bottom, #f8faff 0%, #f0f4ff 100%);
    }
    
    .benefits-container {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 4rem;
        align-items: center;
    }
    
    .benefits-content {
        padding-right: 2rem;
    }
    
    .benefits-list {
        display: grid;
        grid-template-columns: 1fr;
        gap: 1.2rem;
        margin-top: 2rem;
    }
    
    .benefit-item {
        display: flex;
        align-items: center;
        gap: 1rem;
    }
    
    .benefit-icon {
        width: 24px;
        height: 24px;
        color: var(--primary);
        flex-shrink: 0;
    }
    
    .benefit-text {
        color: var(--dark);
        font-weight: 500;
    }
    
    .benefits-cards {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 1.5rem;
    }
    
    .benefit-card {
        padding: 2rem;
        border-radius: 16px;
        text-align: center;
        box-shadow: 0 8px 20px rgba(0,0,0,0.08);
    }
    
    .benefit-card.secure {
        background: rgba(46, 91, 255, 0.05);
        border: 1px solid rgba(46, 91, 255, 0.2);
    }
    
    .benefit-card.realtime {
        background: rgba(0, 128, 128, 0.05);
        border: 1px solid rgba(0, 128, 128, 0.2);
    }
    
    .benefit-card.analytics {
        background: rgba(77, 192, 181, 0.05);
        border: 1px solid rgba(77, 192, 181, 0.2);
    }
    
    .benefit-card.collaborative {
        background: rgba(46, 91, 255, 0.05);
        border: 1px solid rgba(46, 91, 255, 0.2);
    }
    
    .benefit-card-icon {
        font-size: 2.5rem;
        margin-bottom: 1rem;
    }
    
    .secure .benefit-card-icon {
        color: var(--primary);
    }
    
    .realtime .benefit-card-icon {
        color: var(--secondary);
    }
    
    .analytics .benefit-card-icon {
        color: var(--secondary-light);
    }
    
    .collaborative .benefit-card-icon {
        color: var(--primary);
    }
    
    .benefit-card-title {
        font-size: 1.2rem;
        font-weight: 600;
        color: var(--primary-dark);
        margin-bottom: 0.5rem;
    }
    
    .benefit-card-description {
        color: var(--gray);
        font-size: 0.95rem;
    }
    
    /* About Section */
    .about {
        padding: 6rem 5%;
        background: white;
    }
    
    .about-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 2.5rem;
        margin-top: 3rem;
    }
    
    .about-card {
        text-align: center;
        padding: 2.5rem 2rem;
        border-radius: 16px;
        background: var(--light);
        transition: transform 0.3s ease;
        border: 1px solid var(--light-gray);
    }
    
    .about-card:hover {
        transform: translateY(-8px);
    }
    
    .about-icon {
        width: 80px;
        height: 80px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 1.5rem;
        font-size: 2rem;
    }
    
    .about-card:nth-child(1) .about-icon {
        background: rgba(46, 91, 255, 0.1);
        color: var(--primary);
    }
    
    .about-card:nth-child(2) .about-icon {
        background: rgba(0, 128, 128, 0.1);
        color: var(--secondary);
    }
    
    .about-card:nth-child(3) .about-icon {
        background: rgba(77, 192, 181, 0.1);
        color: var(--secondary-light);
    }
    
    .about-title {
        font-size: 1.4rem;
        font-weight: 700;
        color: var(--primary-dark);
        margin-bottom: 1rem;
    }
    
    .about-description {
        color: var(--gray);
        line-height: 1.6;
    }
    
    /* Contact Section */
    .contact {
        padding: 6rem 5%;
        background: linear-gradient(to bottom, #f8faff 0%, #f0f4ff 100%);
    }
    
    .contact-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 2.5rem;
        margin-top: 3rem;
    }
    
    .contact-card {
        background: white;
        padding: 3rem 2.5rem;
        border-radius: 16px;
        text-align: center;
        box-shadow: 0 10px 25px rgba(0,0,0,0.06);
        transition: transform 0.3s ease;
        border: 1px solid var(--light-gray);
    }
    
    .contact-card:hover {
        transform: translateY(-8px);
    }
    
    .contact-icon {
        width: 80px;
        height: 80px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 1.5rem;
        font-size: 2rem;
    }
    
    .contact-card:nth-child(1) .contact-icon {
        background: rgba(46, 91, 255, 0.1);
        color: var(--primary);
    }
    
    .contact-card:nth-child(2) .contact-icon {
        background: rgba(0, 128, 128, 0.1);
        color: var(--secondary);
    }
    
    .contact-card:nth-child(3) .contact-icon {
        background: rgba(77, 192, 181, 0.1);
        color: var(--secondary-light);
    }
    
    .contact-title {
        font-size: 1.4rem;
        font-weight: 700;
        color: var(--primary-dark);
        margin-bottom: 1rem;
    }
    
    .contact-description {
        color: var(--gray);
        margin-bottom: 1.5rem;
    }
    
    .contact-info {
        font-size: 1.1rem;
        font-weight: 600;
    }
    
    .contact-card:nth-child(1) .contact-info {
        color: var(--primary);
    }
    
    .contact-card:nth-child(2) .contact-info {
        color: var(--secondary);
    }
    
    .contact-card:nth-child(3) .contact-info {
        color: var(--secondary-light);
    }
    
    /* Footer */
    .footer {
        background: var(--primary-dark);
        color: white;
        padding: 5rem 5% 2rem;
    }
    
    .footer-content {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 3rem;
        margin-bottom: 3rem;
    }
    
    .footer-logo {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 1.5rem;
    }
    
    .footer-logo-icon {
        font-size: 2.5rem;
        color: white;
    }
    
    .footer-logo-text {
        font-size: 1.5rem;
        font-weight: 700;
        color: white;
    }
    
    .footer-description {
        color: #cbd5e0;
        line-height: 1.6;
        margin-bottom: 1.5rem;
    }
    
    .footer-social {
        display: flex;
        gap: 1rem;
    }
    
    .social-link {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 40px;
        height: 40px;
        background: rgba(255,255,255,0.1);
        border-radius: 50%;
        color: white;
        text-decoration: none;
        transition: all 0.3s ease;
    }
    
    .social-link:hover {
        background: var(--primary);
        transform: translateY(-3px);
    }
    
    .footer-section h3 {
        color: white;
        margin-bottom: 1.5rem;
        font-size: 1.3rem;
        font-weight: 600;
    }
    
    .footer-links {
        list-style: none;
    }
    
    .footer-links li {
        margin-bottom: 0.8rem;
    }
    
    .footer-links a {
        color: #cbd5e0;
        text-decoration: none;
        transition: color 0.3s ease;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    
    .footer-links a:hover {
        color: white;
    }
    
    .footer-contact li {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 1rem;
        color: #cbd5e0;
    }
    
    .footer-bottom {
        text-align: center;
        padding-top: 2rem;
        border-top: 1px solid rgba(255,255,255,0.1);
        color: #a0aec0;
        font-size: 0.9rem;
    }
    
    /* Responsive */
    @media (max-width: 1024px) {
        .hero-content {
            grid-template-columns: 1fr;
            gap: 3rem;
            text-align: center;
        }
        
        .hero-text {
            padding-right: 0;
        }
        
        .benefits-container {
            grid-template-columns: 1fr;
            gap: 3rem;
        }
        
        .benefits-content {
            padding-right: 0;
        }
    }
    
    @media (max-width: 768px) {
        .navbar {
            flex-direction: column;
            gap: 1.5rem;
            padding: 1.5rem 5%;
        }
        
        .nav-links {
            flex-wrap: wrap;
            justify-content: center;
            gap: 1rem;
        }
        
        .hero-title {
            font-size: 2.5rem;
        }
        
        .hero-buttons {
            justify-content: center;
        }
        
        .about-grid {
            grid-template-columns: 1fr;
        }
        
        .section-title {
            font-size: 2rem;
        }
    }
    
    @media (max-width: 480px) {
        .hero-title {
            font-size: 2rem;
        }
        
        .hero-description {
            font-size: 1rem;
        }
        
        .btn {
            padding: 0.8rem 1.5rem;
            font-size: 0.9rem;
        }
        
        .stats-grid {
            grid-template-columns: 1fr;
        }
        
        .features-grid, .portals-grid, .contact-grid {
            grid-template-columns: 1fr;
        }
        
        .benefits-cards {
            grid-template-columns: 1fr;
        }
    }
</style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="logo">
            <i class="fas fa-graduation-cap logo-icon"></i>
            <div class="logo-text">
                <h1>Academic Counseling</h1>
                <p>Your Success Journey Starts Here</p>
            </div>
        </div>
        <ul class="nav-links">
            <li><a href="#home">Home</a></li>
            <li><a href="#features">Features</a></li>
            <li><a href="#portals">Portals</a></li>
            <li><a href="#benefits">Benefits</a></li>
            <li><a href="#about">About</a></li>
            <li><a href="#contact">Contact</a></li>
            <li><a href="login.php" class="btn btn-primary">Login</a></li>
        </ul>
    </nav>

    <!-- Hero Section -->
    <section class="hero" id="home">
        <div class="hero-content">
            <div class="hero-text">
                <div class="hero-badge">
                    <i class="fas fa-star"></i> Academic Excellence Made Easy
                </div>
                <h1 class="hero-title">Empowering Students Through <span>Smart Counseling</span></h1>
                <p class="hero-description">
                    Our comprehensive academic counseling system provides real-time guidance, personalized support, and streamlined communication between students, counselors, and administrators.
                </p>
                <div class="hero-buttons">
                    <a href="login.php" class="btn btn-primary">
                        <i class="fas fa-rocket"></i> Get Started
                    </a>
                    <a href="#features" class="btn btn-secondary">
                        <i class="fas fa-info-circle"></i> Learn More
                    </a>
                </div>
            </div>
            <div class="hero-image">
                <div class="image-container">
                  <img src="images/counseling.jpg" alt="Counseling"  style="width:100%; height:100%; object-fit:cover;">

                </div>
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="stats">
        <div class="container">
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-number">500+</div>
                    <div class="stat-text">Active Students</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-user-tie"></i>
                    </div>
                    <div class="stat-number">25+</div>
                    <div class="stat-text">Expert Counselors</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <div class="stat-number">1000+</div>
                    <div class="stat-text">Successful Sessions</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="stat-number">95%</div>
                    <div class="stat-text">Success Rate</div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="features" id="features">
        <div class="container">
            <h2 class="section-title">Comprehensive Academic Support</h2>
            <p class="section-description">
                Our platform offers a complete suite of tools designed to enhance the academic counseling experience for all users.
            </p>
            
            <div class="features-grid">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-calendar-alt"></i>
                    </div>
                    <h3 class="feature-title">Smart Scheduling</h3>
                    <p class="feature-description">
                        Effortlessly book and manage counseling appointments with real-time availability and automated reminders.
                    </p>
                    <a href="#" class="feature-link">
                        Learn more <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-chart-bar"></i>
                    </div>
                    <h3 class="feature-title">Progress Tracking</h3>
                    <p class="feature-description">
                        Monitor academic progress with detailed reports, GPA tracking, and personalized improvement recommendations.
                    </p>
                    <a href="#" class="feature-link">
                        Learn more <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-comments"></i>
                    </div>
                    <h3 class="feature-title">Real-time Communication</h3>
                    <p class="feature-description">
                        Stay connected with counselors through instant messaging, video calls, and collaborative planning tools.
                    </p>
                    <a href="#" class="feature-link">
                        Learn more <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <h3 class="feature-title">Secure & Private</h3>
                    <p class="feature-description">
                        Your academic information is protected with enterprise-grade security and privacy controls.
                    </p>
                    <a href="#" class="feature-link">
                        Learn more <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-mobile-alt"></i>
                    </div>
                    <h3 class="feature-title">Mobile Friendly</h3>
                    <p class="feature-description">
                        Access your counseling portal anywhere, anytime with our responsive mobile-optimized interface.
                    </p>
                    <a href="#" class="feature-link">
                        Learn more <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-brain"></i>
                    </div>
                    <h3 class="feature-title">AI-Powered Insights</h3>
                    <p class="feature-description">
                        Get personalized recommendations and insights powered by advanced analytics and machine learning.
                    </p>
                    <a href="#" class="feature-link">
                        Learn more <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Portals Section -->
    <section class="portals" id="portals">
        <div class="container">
            <h2 class="section-title">Access Your Portal</h2>
            <p class="section-description">
                Choose your role to access the appropriate dashboard with tailored features and functionality.
            </p>
            
            <div class="portals-grid">
                <div class="portal-card">
                    <div class="portal-icon">
                        <i class="fas fa-user-graduate"></i>
                    </div>
                    <h3 class="portal-title">Student Portal</h3>
                    <p class="portal-description">
                        Access your academic records, book appointments, track progress, and communicate with counselors.
                    </p>
                    <a href="login.php?type=student" class="btn btn-primary">Student Login</a>
                </div>
                
                <div class="portal-card">
                    <div class="portal-icon">
                        <i class="fas fa-chalkboard-teacher"></i>
                    </div>
                    <h3 class="portal-title">Counselor Portal</h3>
                    <p class="portal-description">
                        Manage student appointments, track progress, generate reports, and provide academic guidance.
                    </p>
                    <a href="login.php?type=counselor" class="btn btn-primary">Counselor Login</a>
                </div>
                
                <div class="portal-card">
                    <div class="portal-icon">
                        <i class="fas fa-user-cog"></i>
                    </div>
                    <h3 class="portal-title">Admin Portal</h3>
                    <p class="portal-description">
                        Oversee system operations, manage users, generate analytics, and configure system settings.
                    </p>
                    <a href="login.php?type=administrator" class="btn btn-primary">Admin Login</a>
                </div>
            </div>
        </div>
    </section>

    <!-- Benefits Section -->
    <section class="benefits" id="benefits">
        <div class="container">
            <div class="benefits-container">
                <div class="benefits-content">
                    <h2 class="section-title">Why Choose Our System?</h2>
                    <p class="section-description">
                        Our Academic Counseling System is designed to streamline educational processes, enhance student support, and provide comprehensive tools for academic success.
                    </p>
                    
                    <div class="benefits-list">
                        <div class="benefit-item">
                            <i class="fas fa-check-circle benefit-icon"></i>
                            <span class="benefit-text">Real-time academic performance monitoring</span>
                        </div>
                        <div class="benefit-item">
                            <i class="fas fa-check-circle benefit-icon"></i>
                            <span class="benefit-text">Automated attendance tracking system</span>
                        </div>
                        <div class="benefit-item">
                            <i class="fas fa-check-circle benefit-icon"></i>
                            <span class="benefit-text">Personalized counseling recommendations</span>
                        </div>
                        <div class="benefit-item">
                            <i class="fas fa-check-circle benefit-icon"></i>
                            <span class="benefit-text">Secure file and record management</span>
                        </div>
                        <div class="benefit-item">
                            <i class="fas fa-check-circle benefit-icon"></i>
                            <span class="benefit-text">Email and SMS notification system</span>
                        </div>
                        <div class="benefit-item">
                            <i class="fas fa-check-circle benefit-icon"></i>
                            <span class="benefit-text">Comprehensive reporting and analytics</span>
                        </div>
                        <div class="benefit-item">
                            <i class="fas fa-check-circle benefit-icon"></i>
                            <span class="benefit-text">Mobile-responsive design</span>
                        </div>
                        <div class="benefit-item">
                            <i class="fas fa-check-circle benefit-icon"></i>
                            <span class="benefit-text">Role-based access control</span>
                        </div>
                    </div>
                </div>
                
                <div class="benefits-cards">
                    <div class="benefit-card secure">
                        <div class="benefit-card-icon">
                            <i class="fas fa-shield-alt"></i>
                        </div>
                        <h3 class="benefit-card-title">Secure</h3>
                        <p class="benefit-card-description">Enterprise-grade security for all data</p>
                    </div>
                    
                    <div class="benefit-card realtime">
                        <div class="benefit-card-icon">
                            <i class="fas fa-clock"></i>
                        </div>
                        <h3 class="benefit-card-title">Real-time</h3>
                        <p class="benefit-card-description">Instant updates and notifications</p>
                    </div>
                    
                    <div class="benefit-card analytics">
                        <div class="benefit-card-icon">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <h3 class="benefit-card-title">Analytics</h3>
                        <p class="benefit-card-description">Comprehensive performance insights</p>
                    </div>
                    
                    <div class="benefit-card collaborative">
                        <div class="benefit-card-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <h3 class="benefit-card-title">Collaborative</h3>
                        <p class="benefit-card-description">Enhanced communication tools</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- About Section -->
    <section class="about" id="about">
        <div class="container">
            <h2 class="section-title">About the System</h2>
            <p class="section-description">
                The Student Academic Counseling System is a comprehensive web-based platform designed to revolutionize how educational institutions manage student support services.
            </p>
            
            <div class="about-grid">
                <div class="about-card">
                    <div class="about-icon">
                        <i class="fas fa-book-open"></i>
                    </div>
                    <h3 class="about-title">Academic Excellence</h3>
                    <p class="about-description">
                        Empowering students to achieve their academic goals through personalized guidance and support.
                    </p>
                </div>
                
                <div class="about-card">
                    <div class="about-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <h3 class="about-title">Collaborative Platform</h3>
                    <p class="about-description">
                        Fostering communication between students, counselors, and administrators for better outcomes.
                    </p>
                </div>
                
                <div class="about-card">
                    <div class="about-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <h3 class="about-title">Data-Driven Insights</h3>
                    <p class="about-description">
                        Leveraging analytics to provide actionable insights for improved academic performance.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- Contact Section -->
    <section class="contact" id="contact">
        <div class="container">
            <h2 class="section-title">Get in Touch</h2>
            <p class="section-description">
                Have questions about our Academic Counseling System? We're here to help you get started.
            </p>
            
            <div class="contact-grid">
                <div class="contact-card">
                    <div class="contact-icon">
                        <i class="fas fa-envelope"></i>
                    </div>
                    <h3 class="contact-title">Email Support</h3>
                    <p class="contact-description">Get help via email</p>
                    <p class="contact-info">colettebanla6@gmail.com</p>
                </div>
                
                <div class="contact-card">
                    <div class="contact-icon">
                        <i class="fas fa-phone"></i>
                    </div>
                    <h3 class="contact-title">Phone Support</h3>
                    <p class="contact-description">Call us directly</p>
                    <p class="contact-info">+237 672 510 927</p>
                </div>
                
                <div class="contact-card">
                    <div class="contact-icon">
                        <i class="fas fa-map-marker-alt"></i>
                    </div>
                    <h3 class="contact-title">Office Location</h3>
                    <p class="contact-description">Visit our campus</p>
                    <p class="contact-info">Cameroon-Yaoundé, Campus A at Carrefour Obili</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <div class="footer-logo">
                        <i class="fas fa-graduation-cap footer-logo-icon"></i>
                        <span class="footer-logo-text">Academic Counseling</span>
                    </div>
                    <p class="footer-description">
                        Empowering educational institutions with comprehensive academic counseling solutions for student success.
                    </p>
                    <div class="footer-social">
                        <a href="#" class="social-link"><i class="fab fa-facebook-f"></i></a>
                        <a href="#" class="social-link"><i class="fab fa-twitter"></i></a>
                        <a href="#" class="social-link"><i class="fab fa-linkedin-in"></i></a>
                        <a href="#" class="social-link"><i class="fab fa-instagram"></i></a>
                    </div>
                </div>
                
                <div class="footer-section">
                    <h3>Quick Links</h3>
                    <ul class="footer-links">
                        <li><a href="#home"><i class="fas fa-chevron-right"></i> Home</a></li>
                        <li><a href="#features"><i class="fas fa-chevron-right"></i> Features</a></li>
                        <li><a href="#portals"><i class="fas fa-chevron-right"></i> Portals</a></li>
                        <li><a href="#benefits"><i class="fas fa-chevron-right"></i> Benefits</a></li>
                        <li><a href="#about"><i class="fas fa-chevron-right"></i> About</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h3>Support</h3>
                    <ul class="footer-links">
                        <li><a href="#"><i class="fas fa-chevron-right"></i> Help Center</a></li>
                        <li><a href="#"><i class="fas fa-chevron-right"></i> Documentation</a></li>
                        <li><a href="#"><i class="fas fa-chevron-right"></i> Privacy Policy</a></li>
                        <li><a href="#"><i class="fas fa-chevron-right"></i> Terms of Service</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h3>Contact Info</h3>
                    <ul class="footer-contact">
                        <li><i class="fas fa-envelope"></i> colettebanla6@gmail.com</li>
                        <li><i class="fas fa-phone"></i> +237 672 510 927</li>
                        <li><i class="fas fa-map-marker-alt"></i> Yaoundé, Cameroon</li>
                    </ul>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; 2025 Academic Counseling System. All rights reserved.</p>
            </div>
        </div>
    </footer>
</body>
</html>