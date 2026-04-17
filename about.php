<?php
require_once 'config/config.php';
require_once 'config/session.php';
require_once 'config/database.php';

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
    <title>About Us - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/main.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        /* Glassmorphism and Neumorphism Utilities */
        .glass-card {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 20px;
            padding: 3rem;
            box-shadow: 0 8px 32px 0 rgba(31, 38, 135, 0.37);
        }
        .neumorph-card {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 20px 20px 60px rgba(0,0,0,0.1), -20px -20px 60px rgba(255,255,255,0.05);
            transition: transform 0.3s ease;
        }
        .neumorph-card:hover {
            transform: translateY(-5px);
        }
        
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
        .about-hero {
            background: linear-gradient(135deg, #1e293b 0%, #0f172a 50%, #451a1a 100%);
            color: white;
            padding: 5rem 2rem;
            position: relative;
            overflow: hidden;
        }
        .about-hero::before {
            content: '';
            position: absolute;
            bottom: 0;
            right: 0;
            width: 50%;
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
        }
        .about-hero h1 {
            font-size: 3.5rem;
            margin-bottom: 1.5rem;
        }
        .about-hero h1 .highlight {
            color: #dc2626;
        }
        .about-hero p {
            font-size: 1.125rem;
            line-height: 1.7;
            opacity: 0.9;
            margin-bottom: 2rem;
        }
        .hero-image {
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
        
        /* Stats Section */
        .stats {
            padding: 4rem 2rem;
            background: white;
        }
        .stats-grid {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 2rem;
            text-align: center;
        }
        .stat-item {
            padding: 2rem 1rem;
            border-radius: 16px;
            transition: transform 0.3s, box-shadow 0.3s;
            opacity: 0;
            transform: translateY(20px);
        }
        .stat-item.visible {
            animation: statFadeIn 0.6s ease-out forwards;
        }
        .stat-item:nth-child(2).visible { animation-delay: 0.1s; }
        .stat-item:nth-child(3).visible { animation-delay: 0.2s; }
        .stat-item:nth-child(4).visible { animation-delay: 0.3s; }
        @keyframes statFadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .stat-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(220,38,38,0.1);
        }
        .stat-item .number {
            font-size: 3rem;
            font-weight: 700;
            color: #dc2626;
            margin-bottom: 0.5rem;
            transition: transform 0.3s;
        }
        .stat-item:hover .number {
            transform: scale(1.08);
        }
        .stat-item .label {
            color: #6b7280;
            font-size: 1rem;
        }
        
        /* Mission Vision */
        .mission-vision {
            padding: 5rem 2rem;
            background: #f9fafb;
        }
        .mv-grid {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 2rem;
        }
        .mv-card {
            background: white;
            padding: 3rem;
            border-radius: 20px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            opacity: 0;
            transform: translateY(25px);
            transition: transform 0.3s, box-shadow 0.3s;
        }
        .mv-card.visible {
            animation: mvFadeIn 0.6s ease-out forwards;
        }
        .mv-card:nth-child(2).visible {
            animation-delay: 0.15s;
        }
        .mv-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 30px rgba(0,0,0,0.1);
        }
        @keyframes mvFadeIn {
            from { opacity: 0; transform: translateY(25px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .mv-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 1.5rem;
            transition: transform 0.3s, box-shadow 0.3s;
        }
        .mv-card:hover .mv-icon {
            transform: scale(1.1) rotate(5deg);
            box-shadow: 0 6px 16px rgba(220,38,38,0.15);
        }
        .mv-card h2 {
            font-size: 1.75rem;
            margin-bottom: 1rem;
            color: #1f2937;
        }
        .mv-card p {
            color: #6b7280;
            line-height: 1.7;
        }
        
        /* Values Section */
        .values {
            padding: 5rem 2rem;
            background: white;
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
        .values-grid {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 2rem;
        }
        .value-card {
            background: #f9fafb;
            padding: 2.5rem 2rem;
            border-radius: 20px;
            text-align: center;
            transition: transform 0.3s, box-shadow 0.3s;
            opacity: 0;
            transform: translateY(25px);
        }
        .value-card.visible {
            animation: valFadeIn 0.6s ease-out forwards;
        }
        .value-card:nth-child(2).visible { animation-delay: 0.1s; }
        .value-card:nth-child(3).visible { animation-delay: 0.2s; }
        .value-card:nth-child(4).visible { animation-delay: 0.3s; }
        @keyframes valFadeIn {
            from { opacity: 0; transform: translateY(25px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .value-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        .value-icon {
            width: 70px;
            height: 70px;
            background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            font-size: 1.75rem;
            color: #dc2626;
            transition: transform 0.3s;
        }
        .value-card:hover .value-icon {
            transform: scale(1.1);
        }
        .value-card h3 {
            font-size: 1.25rem;
            margin-bottom: 0.75rem;
            color: #1f2937;
        }
        .value-card p {
            color: #6b7280;
            font-size: 0.875rem;
            line-height: 1.6;
        }
        
        /* Team Section */
        .team {
            padding: 5rem 2rem;
            background: #f9fafb;
        }
        .team-grid {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 2rem;
        }
        .team-card {
            background: white;
            padding: 2rem;
            border-radius: 20px;
            text-align: center;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            transition: transform 0.3s;
        }
        .team-card:hover {
            transform: translateY(-5px);
        }
        .team-avatar {
            width: 100px;
            height: 100px;
            background: linear-gradient(135deg, #dc2626 0%, #2563eb 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            color: white;
            font-size: 2rem;
            font-weight: 700;
        }
        .team-card h3 {
            font-size: 1.125rem;
            margin-bottom: 0.25rem;
            color: #1f2937;
        }
        .team-card .role {
            color: #6b7280;
            font-size: 0.875rem;
        }
        
        /* AI Technology Section */
        .ai-tech {
            background: radial-gradient(circle at top left, #1e293b, #451a1a, #0f172a);
            color: white;
            padding: 7rem 2rem;
            position: relative;
            overflow: hidden;
        }
        .ai-tech::after {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(220, 38, 38, 0.1) 0%, transparent 70%);
            z-index: 1;
        }
        .tech-container {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: 1.5fr 1fr;
            gap: 4rem;
            align-items: center;
        }
        .ai-tech h2 {
            font-size: 2.5rem;
            margin-bottom: 1.5rem;
        }
        .ai-tech p {
            font-size: 1.125rem;
            line-height: 1.7;
            opacity: 0.95;
            margin-bottom: 2rem;
        }
        .tech-features {
            list-style: none;
        }
        .tech-features li {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 0.75rem 0;
            font-size: 1rem;
        }
        .tech-features li::before {
            content: '🎯';
            font-size: 1.25rem;
        }
        .tech-stats {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 2rem;
        }
        .tech-stat {
            text-align: center;
        }
        .tech-stat-icon {
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
        }
        .tech-stat-value {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 0.25rem;
        }
        .tech-stat-label {
            font-size: 0.875rem;
            opacity: 0.9;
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
        
        /* Responsive */
        @media (max-width: 968px) {
            .hero-container, .mv-grid, .tech-container { grid-template-columns: 1fr; }
            .values-grid, .team-grid, .stats-grid { grid-template-columns: repeat(2, 1fr); }
            .about-hero h1 { font-size: 2.5rem; }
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

    <!-- Hero -->
    <section class="about-hero">
        <div class="hero-container">
            <div>
                <h1><span class="highlight">About QuickMed</span></h1>
                <p>We are revolutionizing emergency healthcare in India through AI-powered ambulance services. Our mission is to ensure that no life is lost due to delayed medical response.</p>
                <a href="register.php" class="btn btn-secondary btn-lg">🚑 Join Our Network</a>
            </div>
            <div class="hero-image">
                <img src="assets/images/illustrations/ambulance_scene.png" alt="Emergency Services">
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

    <!-- Mission & Vision -->
    <section class="mission-vision">
        <div class="mv-grid">
            <div class="mv-card">
                <div class="mv-icon">🎯</div>
                <h2>Our Mission</h2>
                <p>To provide swift, reliable, and affordable emergency medical transportation services across India, leveraging cutting-edge technology to reduce response times and save lives. We aim to make quality emergency healthcare accessible to every citizen, regardless of their location or economic status.</p>
            </div>
            <div class="mv-card">
                <div class="mv-icon">👁️</div>
                <h2>Our Vision</h2>
                <p>To become India's most trusted emergency healthcare platform, where every emergency receives a response within minutes. We envision a future where AI-powered dispatch systems, trained medical professionals, and advanced ambulances work together to create a seamless emergency response ecosystem.</p>
            </div>
        </div>
    </section>

    <!-- Values -->
    <section class="values">
        <div class="section-header">
            <h2>Our <span class="highlight">Values</span></h2>
            <p>The principles that guide everything we do at QuickMed.</p>
        </div>
        <div class="values-grid">
            <div class="value-card">
                <div class="value-icon">❤️</div>
                <h3>Compassion</h3>
                <p>We treat every patient with empathy, understanding the stress of medical emergencies.</p>
            </div>
            <div class="value-card">
                <div class="value-icon">⚡</div>
                <h3>Speed</h3>
                <p>Every second counts in emergencies. We're committed to the fastest response times.</p>
            </div>
            <div class="value-card">
                <div class="value-icon">🛡️</div>
                <h3>Safety</h3>
                <p>Patient safety is paramount. All our ambulances meet strict safety standards.</p>
            </div>
            <div class="value-card">
                <div class="value-icon">💡</div>
                <h3>Innovation</h3>
                <p>We leverage AI and technology to continuously improve emergency healthcare.</p>
            </div>
        </div>
    </section>

    <!-- Team -->
    <section class="team">
        <div class="section-header">
            <h2>Our <span class="highlight">Team</span></h2>
            <p>Meet the dedicated professionals behind QuickMed.</p>
        </div>
        <div class="team-grid">
            <div class="team-card">
                <div class="team-avatar">AS</div>
                <h3>Dr. Ananya Sharma</h3>
                <p class="role">Chief Medical Officer</p>
            </div>
            <div class="team-card">
                <div class="team-avatar">RV</div>
                <h3>Rajesh Verma</h3>
                <p class="role">Operations Head</p>
            </div>
            <div class="team-card">
                <div class="team-avatar">PS</div>
                <h3>Priya Singh</h3>
                <p class="role">Technology Lead</p>
            </div>
            <div class="team-card">
                <div class="team-avatar">AK</div>
                <h3>Amit Kumar</h3>
                <p class="role">Fleet Manager</p>
            </div>
        </div>
    </section>

    <!-- AI Technology -->
    <section class="ai-tech">
        <div class="tech-container" style="position: relative; z-index: 2;">
            <div class="glass-card">
                <h2 style="font-size: 3rem; margin-bottom: 1.5rem; background: linear-gradient(to right, #fff, #fca5a5); -webkit-background-clip: text; background-clip: text; -webkit-text-fill-color: transparent;">Powered by AI Technology</h2>
                <p style="font-size: 1.25rem; line-height: 1.7; opacity: 0.9; margin-bottom: 2rem;">Our AI-powered dispatch system analyzes emergency calls, patient conditions, and traffic patterns to assign the nearest and most suitable ambulance, reducing response times significantly.</p>
                <ul class="tech-features">
                    <li>Smart triage system for accurate severity assessment</li>
                    <li>Real-time traffic optimization for fastest routes</li>
                    <li>Predictive analytics for ambulance positioning</li>
                    <li>Automated hospital pre-alerts for faster admission</li>
                </ul>
            </div>
            <div class="tech-stats" style="padding-left: 2rem;">
                <div class="tech-stat neumorph-card">
                    <div class="tech-stat-icon">⏱️</div>
                    <div class="tech-stat-value">5 min</div>
                    <div class="tech-stat-label">Avg Response</div>
                </div>
                <div class="tech-stat neumorph-card">
                    <div class="tech-stat-icon">📍</div>
                    <div class="tech-stat-value">500+</div>
                    <div class="tech-stat-label">Cities Covered</div>
                </div>
                <div class="tech-stat neumorph-card">
                    <div class="tech-stat-icon">🏆</div>
                    <div class="tech-stat-value">99.9%</div>
                    <div class="tech-stat-label">Uptime</div>
                </div>
                <div class="tech-stat neumorph-card">
                    <div class="tech-stat-icon">👥</div>
                    <div class="tech-stat-value">10K+</div>
                    <div class="tech-stat-label">Daily Users</div>
                </div>
            </div>
        </div>
    </section>

    <?php include 'includes/footer.php'; ?>

    <script>
    // Scroll-triggered animations for Mission/Vision & Values cards
    const animObserver = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('visible');
                animObserver.unobserve(entry.target);
            }
        });
    }, { threshold: 0.15 });

    document.querySelectorAll('.mv-card, .value-card, .stat-item').forEach(el => {
        animObserver.observe(el);
    });
    </script>
</body>
</html>
