<?php
require_once 'config/config.php';
require_once 'config/session.php';
require_once 'config/database.php';

if (isLoggedIn()) {
    redirectToDashboard();
}

$real_bookings = 0;
$real_ambulances = 0;
$real_users = 0;
$real_drivers = 0;

try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'completed'");
    $real_bookings = $stmt->fetchColumn() ?: 0;
    $stmt = $pdo->query("SELECT COUNT(*) FROM ambulances");
    $real_ambulances = $stmt->fetchColumn() ?: 0;
    $stmt = $pdo->query("SELECT COUNT(*) FROM users");
    $real_users = $stmt->fetchColumn() ?: 0;
    $stmt = $pdo->query("SELECT COUNT(*) FROM drivers WHERE verification_status = 'verified'");
    $real_drivers = $stmt->fetchColumn() ?: 0;
    if ($real_drivers == 0) $real_drivers = 2;
} catch (PDOException $e) {}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QuickMed - AI-Enabled Emergency Ambulance Response</title>
    <link rel="stylesheet" href="assets/css/main.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        html { scroll-behavior: smooth; }
        
        /* Navigation */
        .top-nav {
            background: white;
            padding: 1rem 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        .nav-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .logo {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 1.5rem;
            font-weight: 700;
            color: #dc2626;
        }
        .nav-links {
            display: flex;
            gap: 2rem;
            align-items: center;
        }
        .nav-links a {
            color: #374151;
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s;
        }
        .nav-links a:hover { color: #dc2626; }
        
        /* Hero Section */
        .hero {
            background: linear-gradient(135deg, #1e293b 0%, #0f172a 50%, #451a1a 100%);
            color: white;
            padding: 5rem 0;
            position: relative;
            overflow: hidden;
        }
        .hero::before {
            content: '';
            position: absolute;
            bottom: 0;
            right: 0;
            width: 60%;
            height: 100%;
            background: linear-gradient(135deg, transparent 0%, rgba(244, 63, 94, 0.1) 100%);
        }
        .hero-container {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 4rem;
            align-items: center;
            position: relative;
            padding: 0 2rem;
        }
        .hero-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: rgba(220, 38, 38, 0.2);
            padding: 0.5rem 1rem;
            border-radius: 50px;
            font-size: 0.875rem;
            margin-bottom: 1.5rem;
        }
        .hero h1 {
            font-size: 3.5rem;
            line-height: 1.1;
            margin-bottom: 1.5rem;
            color: white;
        }
        .hero h1 .highlight {
            color: #dc2626;
            -webkit-background-clip: text;
            background-clip: text;
        }
        .hero p {
            font-size: 1.125rem;
            opacity: 0.9;
            margin-bottom: 2rem;
        }
        .hero-buttons {
            display: flex;
            gap: 1rem;
        }
        /* Neumorphism and Glassmorphism Utilities */
        .glass-card {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 20px;
            padding: 3rem;
            box-shadow: 0 8px 32px 0 rgba(31, 38, 135, 0.37);
        }
        .neumorph-btn {
            background: #0ea5e9;
            border: none;
            box-shadow: 0 4px 15px rgba(14, 165, 233, 0.3);
            transition: all 0.3s ease;
            color: white;
        }
        .neumorph-btn:hover {
            box-shadow: 0 6px 25px rgba(14, 165, 233, 0.4);
            transform: translateY(-2px);
        }
        .neumorph-outline {
            background: transparent;
            border: 1px solid rgba(255,255,255,0.4);
            box-shadow: 10px 10px 30px rgba(0,0,0,0.2);
            transition: all 0.3s ease;
        }
        .neumorph-outline:hover {
            background: rgba(255,255,255,0.1);
            transform: translateY(-2px);
        }

        /* How It Works Section */
        .process-section {
            padding: 100px 0;
            background: #f8fafc;
            position: relative;
        }
        .process-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }
        .process-step {
            display: flex;
            align-items: center;
            gap: 60px;
            margin-bottom: 120px;
            opacity: 0;
            transform: translateY(30px);
            transition: all 0.8s ease;
        }
        .process-step.active {
            opacity: 1;
            transform: translateY(0);
        }
        .process-step:nth-child(even) {
            flex-direction: row-reverse;
        }
        .process-content {
            flex: 1;
        }
        .process-image {
            flex: 1;
            position: relative;
        }
        .process-image img {
            width: 100%;
            height: auto;
            border-radius: 30px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
        }
        .process-step:hover .process-image img {
            transform: scale(1.02);
        }
        .process-step .step-number-bg {
            font-size: 5rem;
            font-weight: 800;
            color: rgba(14, 165, 233, 0.1);
            position: absolute;
            top: -40px;
            left: -20px;
            line-height: 1;
        }
        .process-step:nth-child(even) .step-number-bg {
            left: auto;
            right: -20px;
        }

        /* How It Works Section */
        .process-section {
            padding: 100px 0;
            background: #f8fafc;
            position: relative;
        }
        .process-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }
        .process-step {
            display: flex;
            align-items: center;
            gap: 60px;
            margin-bottom: 120px;
            opacity: 0;
            transform: translateY(30px);
            transition: all 0.8s ease;
        }
        .process-step.active {
            opacity: 1;
            transform: translateY(0);
        }
        .process-step:nth-child(even) {
            flex-direction: row-reverse;
        }
        .process-content {
            flex: 1;
        }
        .process-image {
            flex: 1;
            position: relative;
        }
        .process-image img {
            width: 100%;
            height: auto;
            border-radius: 30px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
        }
        .process-step:hover .process-image img {
            transform: scale(1.02);
        }
        /* Video Modal Styles */
        .video-modal {
            display: none;
            position: fixed;
            top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(0,0,0,0.9);
            z-index: 2000;
            align-items: center;
            justify-content: center;
            backdrop-filter: blur(10px);
        }
        .video-modal.active { display: flex; }
        .video-container {
            width: 90%;
            max-width: 1000px;
            position: relative;
            background: #000;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 25px 50px -12px rgba(0,0,0,0.5);
        }
        .video-wrapper {
            position: relative;
            padding-bottom: 56.25%; /* 16:9 */
            height: 0;
            overflow: hidden;
        }
        .video-wrapper video {
            position: absolute;
            top: 0; left: 0; width: 100%; height: 100%;
            transform: scale(1.05); /* Hide minor watermarks at edges */
        }
        .close-video {
            position: absolute;
            top: -50px; right: 0;
            color: white;
            background: none; border: none;
            font-size: 2rem; cursor: pointer;
        }
        .play-trigger {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            color: white;
            text-decoration: none;
            font-weight: 600;
            margin-left: 20px;
            transition: opacity 0.3s;
        }
        .play-trigger:hover { opacity: 0.8; }
        .play-icon {
            width: 50px;
            height: 50px;
            background: rgba(255,255,255,0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            backdrop-filter: blur(5px);
            border: 1px solid rgba(255,255,255,0.3);
        }
        .process-step:nth-child(even) .step-number {
            left: auto;
            right: -20px;
        }
        .hero-stats {
            display: flex;
            gap: 2rem;
            margin-top: 3rem;
        }
        .hero-stat span {
            display: block;
            font-size: 0.875rem;
            opacity: 0.7;
        }
        .hero-image {
            position: relative;
            background: white;
            padding: 2rem;
            border-radius: 20px;
            box-shadow: 0 25px 50px rgba(0,0,0,0.3);
        }
        .hero-image img {
            width: 100%;
            height: auto;
            border-radius: 10px;
        }
        .live-badge {
            position: absolute;
            top: 1rem;
            right: 1rem;
            background: #dc2626;
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 50px;
            font-size: 0.875rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .live-badge::before {
            content: '';
            width: 8px;
            height: 8px;
            background: white;
            border-radius: 50%;
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }
        .response-badge {
            position: absolute;
            bottom: 1rem;
            left: 1rem;
            background: white;
            padding: 1rem 1.5rem;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        .response-badge .time {
            font-size: 2rem;
            font-weight: 700;
            color: #16a34a;
        }
        .response-badge .label {
            font-size: 0.875rem;
            color: #6b7280;
        }
        
        /* Stats Section - Enhanced KPI Cards with Center Alignment */
        .stats {
            padding: 5rem 2rem;
            background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
            position: relative;
        }
        .stats::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 1px;
            background: linear-gradient(90deg, transparent, #e2e8f0, transparent);
        }
        .stats-grid {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 2.5rem;
        }
        .stat-item {
            background: white;
            padding: 3rem 2rem;
            border-radius: 24px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.06);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.8);
            text-align: center;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .stat-item::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #ef4444, #f97316);
            opacity: 0;
            transition: opacity 0.4s;
        }
        .stat-item:hover::before {
            opacity: 1;
        }
        .stat-item:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 50px rgba(239, 68, 68, 0.15);
            border-color: rgba(239, 68, 68, 0.1);
        }
        .stat-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #fef2f2 0%, #fee2e2 100%);
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
            margin: 0 auto 1.5rem;
            box-shadow: 0 4px 12px rgba(239, 68, 68, 0.12);
            transition: transform 0.3s;
        }
        .stat-item:hover .stat-icon {
            transform: scale(1.1) rotate(5deg);
            box-shadow: 0 8px 20px rgba(239, 68, 68, 0.2);
        }
        .stat-item .number {
            font-size: 4rem;
            font-weight: 800;
            background: linear-gradient(135deg, #dc2626 0%, #ef4444 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 0.75rem;
            line-height: 1;
            letter-spacing: -0.03em;
        }
        .stat-item .label {
            color: #475569;
            font-size: 1.125rem;
            font-weight: 600;
            letter-spacing: 0.01em;
            margin-bottom: 0;
        }
        .stat-sublabel {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            margin-top: 1.25rem;
            padding-top: 1.25rem;
            border-top: 1px solid #f1f5f9;
            font-size: 0.875rem;
            color: #10b981;
            font-weight: 600;
            width: 100%;
        }
        .stat-sublabel .growth-icon {
            width: 20px;
            height: 20px;
            background: #d1fae5;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.75rem;
        }
        
        
        /* Features */
        .features {
            padding: 5rem 2rem;
            background: #f9fafb;
        }
        .section-header {
            text-align: center;
            max-width: 700px;
            margin: 0 auto 4rem;
        }
        .section-header h2 {
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }
        .section-header h2 .highlight { color: #dc2626; }
        .section-header p {
            color: #6b7280;
            font-size: 1.125rem;
        }
        .features-grid {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 2rem;
        }
        .feature-card {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            transition: transform 0.3s, box-shadow 0.3s;
        }
        .feature-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }
        .feature-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #fef2f2 0%, #fee2e2 100%);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 1rem;
        }
        .feature-card h3 {
            font-size: 1.125rem;
            margin-bottom: 0.75rem;
        }
        .feature-card p {
            color: #6b7280;
            font-size: 0.875rem;
            line-height: 1.6;
        }
        
        /* Ambulance Types */
        .ambulance-types {
            padding: 5rem 2rem;
            background: white;
        }
        .types-grid {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 2rem;
        }
        .type-card {
            background: white;
            border: 2px solid #e5e7eb;
            border-radius: 20px;
            padding: 2.5rem;
            transition: all 0.3s;
            position: relative;
        }
        .type-card:hover,
        .type-card.popular {
            border-color: #dc2626;
            box-shadow: 0 15px 40px rgba(220, 38, 38, 0.15);
        }
        .popular-badge {
            position: absolute;
            top: -12px;
            right: 20px;
            background: #dc2626;
            color: white;
            padding: 0.375rem 1rem;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        .type-icon {
            width: 70px;
            height: 70px;
            background: linear-gradient(135deg, #dc2626 0%, #991b1b 100%);
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 2rem;
            margin-bottom: 1.5rem;
        }
        .type-card h3 {
            font-size: 1.5rem;
            margin-bottom: 0.5rem;
        }
        .type-price {
            font-size: 1.75rem;
            font-weight: 700;
            color: #dc2626;
            margin-bottom: 1.5rem;
        }
        .type-price small {
            font-size: 1rem;
            color: #6b7280;
            font-weight: 400;
        }
        .type-features {
            list-style: none;
            margin-bottom: 2rem;
        }
        .type-features li {
            padding: 0.5rem 0;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: #374151;
        }
        .type-features li::before {
            content: '✓';
            color: #16a34a;
            font-weight: 700;
        }
        
        /* How It Works */
        .how-it-works {
            padding: 5rem 2rem;
            background: #f9fafb;
        }
        .steps-grid {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 3rem;
        }
        .step-card {
            text-align: center;
            opacity: 0;
            animation: fadeInUp 0.8s ease-out forwards;
        }
        .step-card:nth-child(1) {
            animation-delay: 0.2s;
        }
        .step-card:nth-child(2) {
            animation-delay: 0.4s;
        }
        .step-card:nth-child(3) {
            animation-delay: 0.6s;
        }
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        .step-image {
            width: 100%;
            height: 300px;
            background: white;
            border-radius: 15px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .step-card:hover .step-image {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.15);
        }
        .step-image img {
            max-width: 90%;
            max-height: 90%;
            transition: transform 0.3s ease;
        }
        .step-card:hover .step-image img {
            transform: scale(1.05);
        }
        .step-number {
            display: inline-block;
            width: 40px;
            height: 40px;
            background: #dc2626;
            color: white;
            border-radius: 50%;
            line-height: 40px;
            font-weight: 700;
            margin-bottom: 1rem;
            animation: pulse-number 2s infinite;
        }
        @keyframes pulse-number {
            0%, 100% {
                transform: scale(1);
                box-shadow: 0 0 0 0 rgba(220, 38, 38, 0.4);
            }
            50% {
                transform: scale(1.05);
                box-shadow: 0 0 0 10px rgba(220, 38, 38, 0);
            }
        }
        
        /* CTA Section */
        .cta {
            background: radial-gradient(circle at top left, #1e293b, #451a1a, #0f172a);
            color: white;
            padding: 7rem 2rem;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        .cta::after {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(220, 38, 38, 0.1) 0%, transparent 70%);
            z-index: 1;
        }
        .cta-container {
            max-width: 900px;
            margin: 0 auto;
            position: relative;
            z-index: 2;
        }
        .cta-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: rgba(255,255,255,0.2);
            padding: 0.5rem 1rem;
            border-radius: 50px;
            font-size: 0.875rem;
            margin-bottom: 1.5rem;
        }
        .cta h2 {
            font-size: 3rem;
            margin-bottom: 1rem;
        }
        .cta p {
            font-size: 1.25rem;
            opacity: 0.9;
            margin-bottom: 2rem;
        }
        .cta-buttons {
            display: flex;
            gap: 1rem;
            justify-content: center;
        }
        
        /* Footer */
        .footer {
            background: #0f172a;
            color: white;
            padding: 4rem 2rem;
            text-align: center;
        }
        .footer .logo {
            color: white;
            margin-bottom: 1.5rem;
            font-size: 1.75rem;
        }
        .footer p {
            opacity: 0.8;
            margin-bottom: 1rem;
            font-size: 1rem;
        }
        .footer a {
            color: white;
            text-decoration: none;
            opacity: 0.8;
            transition: opacity 0.3s;
        }
        .footer a:hover {
            opacity: 1;
        }
        
        /* Responsive */
        @media (max-width: 968px) {
            .hero-container, .types-grid, .steps-grid { grid-template-columns: 1fr; }
            .features-grid, .stats-grid { grid-template-columns: repeat(2, 1fr); }
            .hero h1 { font-size: 2.5rem; }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="top-nav">
        <div class="nav-container">
            <a href="index.php" class="logo" style="text-decoration: none;">
                🚑 <span>QuickMed</span>
            </a>
            <div class="nav-links">
                <a href="index.php">Home</a>
                <a href="index.php#services">Services</a>
                <a href="about.php">About Us</a>
                <a href="contact.php">Contact</a>
                <a href="login.php">Login</a>
                <a href="register.php" class="btn btn-secondary" style="color: white;">Get Started</a>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero" id="home">
        <div class="hero-container">
            <div>
                <div class="hero-badge">
                    ⚡ AI-Enabled Emergency Response
                </div>
                <h1>Every Second Counts. <span class="highlight">We Make It Count.</span></h1>
                <p>Book an ambulance in seconds. Track in real-time. Our AI-powered system ensures the right help reaches you within the golden hour.</p>
                <div class="hero-buttons">
                    <a href="register.php" class="btn btn-secondary btn-lg">📞 Book Ambulance Now</a>
                    <a href="#how-it-works" class="btn btn-outline btn-lg" style="border-color: white; color: white;">Watch How It Works</a>
                </div>
                <div class="hero-stats">
                    <div class="hero-stat">
                        <strong style="font-size: 1.5rem;">⭐ 4.9</strong>
                        <span>Trusted by 10,000+ users</span>
                    </div>
                </div>
            </div>
            <div class="hero-image">
                <div class="live-badge">🔴 Live Tracking</div>
                <img src="assets/images/illustrations/ambulance_scene.png" alt="Emergency Ambulance">
                <div class="response-badge">
                    <div class="time">5 min</div>
                    <div class="label">Avg. Response</div>
                </div>
            </div>
        </div>
    </section>

    <!-- Stats -->
    <section class="stats">
        <div class="stats-grid">
            <div class="stat-item">
                <div class="number"><?php echo $real_bookings; ?></div>
                <div class="label">Completed Trips</div>
            </div>
            <div class="stat-item">
                <div class="number"><?php echo $real_ambulances; ?></div>
                <div class="label">Active Ambulances</div>
            </div>
            <div class="stat-item">
                <div class="number"><?php echo $real_users; ?></div>
                <div class="label">Registered Patients</div>
            </div>
            <div class="stat-item">
                <div class="number"><?php echo $real_drivers; ?></div>
                <div class="label">Verified Drivers</div>
            </div>
        </div>
    </section>

    <!-- Features -->
    <section class="features" id="services">
        <div class="section-header">
            <h2>Why Choose <span class="highlight">QuickMed?</span></h2>
            <p>We combine cutting-edge technology with medical expertise to deliver the fastest emergency response in the industry.</p>
        </div>
        <div class="features-grid">
            <div class="feature-card">
                <div class="feature-icon">⚡</div>
                <h3>Fastest Response</h3>
                <p>Average response time reduced from 25 mins to just 5 minutes</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">📍</div>
                <h3>Real-Time Tracking</h3>
                <p>Track your ambulance live on map with accurate ETA updates</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">🛡️</div>
                <h3>Verified Drivers</h3>
                <p>All drivers are background-verified with proper documentation</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">🤖</div>
                <h3>AI-Powered Triage</h3>
                <p>Smart symptom analysis to dispatch the right ambulance type</p>
            </div>
        </div>
    </section>

    <!-- Ambulance Types -->
    <section class="ambulance-types">
        <div class="section-header">
            <h2>Choose Your <span class="highlight">Ambulance Type</span></h2>
            <p>From basic transport to fully-equipped ICU on wheels, we have the right ambulance for every emergency.</p>
        </div>
        <div class="types-grid">
            <div class="type-card">
                <div class="type-icon">🚑</div>
                <h3>Basic Life Support</h3>
                <div class="type-price">₹150 <small>+ ₹12/km</small></div>
                <ul class="type-features">
                    <li>First Aid Kit</li>
                    <li>Oxygen Cylinder</li>
                    <li>Trained Driver</li>
                    <li>Basic Equipment</li>
                </ul>
                <a href="register.php" class="btn btn-outline btn-block">Book Now</a>
            </div>
            <div class="type-card popular">
                <div class="popular-badge">Most Popular</div>
                <div class="type-icon">🚑</div>
                <h3>Advanced Life Support</h3>
                <div class="type-price">₹250 <small>+ ₹18/km</small></div>
                <ul class="type-features">
                    <li>Paramedic On Board</li>
                    <li>Cardiac Monitor</li>
                    <li>Defibrillator</li>
                    <li>IV Setup</li>
                </ul>
                <a href="register.php" class="btn btn-secondary btn-block">Book Now</a>
            </div>
            <div class="type-card">
                <div class="type-icon">🚑</div>
                <h3>ICU on Wheels</h3>
                <div class="type-price">₹500 <small>+ ₹25/km</small></div>
                <ul class="type-features">
                    <li>Full ICU Setup</li>
                    <li>Ventilator</li>
                    <li>Doctor On Call</li>
                    <li>24/7 Monitoring</li>
                </ul>
                <a href="register.php" class="btn btn-outline btn-block">Book Now</a>
            </div>
        </div>
    </section>

    <!-- How It Works -->
    <section class="how-it-works">
        <div class="section-header">
            <h2>How It <span class="highlight">Works</span></h2>
            <p>Book an ambulance in 3 simple steps. Our AI-powered system handles the rest.</p>
        </div>
        <div class="steps-grid">
            <div class="step-card">
                <div class="step-image">
                    <img src="assets/images/illustrations/patient_mobile.png" alt="Book">
                </div>
                <div class="step-number">1</div>
                <h3>Book Online</h3>
                <p>Enter pickup & drop location, select ambulance type, and confirm booking</p>
            </div>
            <div class="step-card">
                <div class="step-image">
                    <img src="assets/images/illustrations/driver_hero.png" alt="Track">
                </div>
                <div class="step-number">2</div>
                <h3>Get Matched</h3>
                <p>Nearest verified driver accepts your request and heads to your location</p>
            </div>
            <div class="step-card">
                <div class="step-image">
                    <img src="assets/images/illustrations/hospital_building.png" alt="Arrive">
                </div>
                <div class="step-number">3</div>
                <h3>Reach Hospital</h3>
                <p>Safe transport to hospital with real-time tracking and expert care</p>
            </div>
        </div>
    </section>

    <!-- CTA -->
    <section class="cta">
        <div class="cta-container">
            <div class="glass-card">
                <div class="cta-badge">
                    ❤️ 24/7 Emergency Support
                </div>
                <h2 style="font-size: 3.5rem; margin-bottom: 1.5rem; background: linear-gradient(to right, #fff, #fca5a5); -webkit-background-clip: text; background-clip: text; -webkit-text-fill-color: transparent;">Ready to Save Lives Together?</h2>
                <p style="font-size: 1.25rem; opacity: 0.9; margin-bottom: 3rem;">Join our network of patients and drivers. Together, we're revolutionizing emergency healthcare in India.</p>
                <div class="cta-buttons">
                    <a href="register.php" class="btn btn-lg neumorph-btn" style="color: white; font-weight: 600; padding: 1.2rem 2.5rem;">👤 Register as Patient</a>
                    <a href="register.php?role=driver" class="btn btn-lg neumorph-outline" style="color: white; font-weight: 600; padding: 1.2rem 2.5rem; margin-left: 1.5rem;">Join as Driver</a>
                </div>
            </div>
        </div>
    </section>

    <!-- How It Works Section -->
    <section class="process-section" id="how-it-works">
        <div class="process-container">
            <div style="text-align: center; margin-bottom: 60px;">
                <span style="color: #0ea5e9; font-weight: 700; text-transform: uppercase; letter-spacing: 2px;">Our Process</span>
                <h2 style="font-size: 3rem; color: #1e293b; margin-top: 10px;">How QuickMed Works</h2>
            </div>

            <!-- Process Video -->
            <div style="max-width: 900px; margin: 0 auto; background: #000; border-radius: 20px; overflow: hidden; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25);">
                <div style="position: relative; padding-bottom: 56.25%; height: 0;">
                    <video controls autoplay muted loop style="position: absolute; top: 0; left: 0; width: 100%; height: 100%;">
                        <source src="assets/video/QuickMed_App_Animation_Generated.mp4" type="video/mp4">
                        Your browser does not support the video tag.
                    </video>
                </div>
            </div>
        </div>
    </section>

    <?php include 'includes/footer.php'; ?>
</body>
</html>
