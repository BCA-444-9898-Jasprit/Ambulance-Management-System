<?php
require_once 'config/config.php';
require_once 'config/session.php';
require_once 'config/mail.php'; // Include mail configuration

$success_msg = '';
$error_msg = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $subject = trim($_POST['subject']);
    $message = trim($_POST['message']);

    // Send email to admin
    $to_email = 'codecpp019@gmail.com';
    $mail = new PHPMailer\PHPMailer\PHPMailer(true);

    try {
        // Server settings (Same as config/mail.php but simplified for this use case if needed, or re-use config logic)
        // Since config/mail.php defines a function sendOTP, we should verify if we can reuse it or need raw PHPMailer
        // The existing config/mail.php imports PHPMailer classes globally.
        
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'codecpp019@gmail.com';
        $mail->Password   = 'wkil hhwi wjqz ioyc'; // Using provided credentials
        $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port       = 465;

        // Recipients
        $mail->setFrom('codecpp019@gmail.com', 'QuickMed Contact Form');
        $mail->addAddress('codecpp019@gmail.com'); // Send to admin
        $mail->addReplyTo($email, $full_name); // User's email for reply

        // Content
        $mail->isHTML(true);
        $mail->Subject = "New Contact Inquiry: $subject";
        $mail->Body    = "
            <h2>New Message from QuickMed Contact Form</h2>
            <p><strong>Name:</strong> $full_name</p>
            <p><strong>Email:</strong> $email</p>
            <p><strong>Phone:</strong> $phone</p>
            <p><strong>Subject:</strong> $subject</p>
            <p><strong>Message:</strong><br>$message</p>
        ";

        $mail->send();
        $success_msg = "Thank you! Your message has been sent successfully.";
    } catch (Exception $e) {
        $error_msg = "Message could not be sent. Mailer Error: {$mail->ErrorInfo}";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/main.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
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
        .contact-hero {
            background: linear-gradient(135deg, #1e293b 0%, #0f172a 50%, #451a1a 100%);
            color: white;
            padding: 5rem 2rem;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        .contact-hero::before {
            content: '';
            position: absolute;
            bottom: 0;
            right: 0;
            width: 60%;
            height: 100%;
            background: linear-gradient(135deg, transparent 0%, rgba(244, 63, 94, 0.1) 100%);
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
        .contact-hero h1 {
            font-size: 3.5rem;
            margin-bottom: 1rem;
        }
        .contact-hero h1 .highlight {
            color: #dc2626;
        }
        .contact-hero p {
            font-size: 1.125rem;
            opacity: 0.8;
            max-width: 600px;
            margin: 0 auto;
        }
        
        /* Contact Cards */
        .contact-cards {
            background: white;
            padding: 0 2rem;
            margin-top: -4rem;
            position: relative;
            z-index: 10;
        }
        .cards-grid {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1.5rem;
        }
        .contact-card {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            text-align: center;
            transition: transform 0.3s;
        }
        .contact-card:hover {
            transform: translateY(-5px);
        }
        .card-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            font-size: 1.5rem;
            color: #dc2626;
        }
        .contact-card h3 {
            font-size: 1.125rem;
            margin-bottom: 0.75rem;
            color: #1f2937;
        }
        .contact-card .value {
            font-size: 1.25rem;
            font-weight: 700;
            color: #dc2626;
            margin-bottom: 0.5rem;
        }
        .contact-card .sub {
            font-size: 0.875rem;
            color: #6b7280;
        }
        
        /* Form Section */
        .form-section {
            padding: 5rem 2rem;
            background: #f9fafb;
        }
        .form-container {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 3rem;
        }
        .form-side h2 {
            font-size: 2rem;
            margin-bottom: 2rem;
            color: #1f2937;
        }
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin-bottom: 1rem;
        }
        .form-group {
            margin-bottom: 1rem;
        }
        .form-group label {
            display: block;
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: #374151;
        }
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 0.875rem;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            font-family: inherit;
            transition: border-color 0.3s;
        }
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #dc2626;
        }
        .form-group textarea {
            resize: vertical;
            min-height: 120px;
        }
        
        /* Info Side */
        .info-side {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }
        .map-card {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            text-align: center;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        }
        .map-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            font-size: 2rem;
            color: #dc2626;
        }
        .partnership-cards {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }
        .partner-card {
            background: white;
            padding: 1.5rem;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            transition: transform 0.3s, box-shadow 0.3s;
            cursor: pointer;
            opacity: 0;
            transform: translateY(20px);
        }
        .partner-card.visible {
            animation: contactFadeIn 0.6s ease-out forwards;
        }
        @keyframes contactFadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .partner-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }
        .partner-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1rem;
            font-size: 1.25rem;
            transition: transform 0.3s;
        }
        .partner-card:hover .partner-icon {
            transform: scale(1.1) rotate(5deg);
        }
        .partner-card h4 {
            font-size: 1rem;
            margin-bottom: 0.25rem;
            color: #1f2937;
        }
        .partner-card p {
            font-size: 0.875rem;
            color: #6b7280;
        }
        
        .hours-card {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            transition: transform 0.3s, box-shadow 0.3s;
            opacity: 0;
            transform: translateY(20px);
        }
        .hours-card.visible {
            animation: contactFadeIn 0.6s ease-out 0.15s forwards;
        }
        .hours-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.08);
        }
        .hours-card h3 {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-size: 1.125rem;
            margin-bottom: 1.5rem;
            color: #1f2937;
        }
        .hours-item {
            display: flex;
            justify-content: space-between;
            padding: 0.75rem 0;
            border-bottom: 1px solid #e5e7eb;
            transition: background 0.2s, padding-left 0.2s;
        }
        .hours-item:hover {
            background: #f9fafb;
            padding-left: 0.5rem;
            border-radius: 6px;
        }
        .hours-item:last-child {
            border-bottom: none;
        }
        .hours-item .label {
            color: #6b7280;
        }
        .hours-item .time {
            font-weight: 600;
            color: #1f2937;
        }
        .hours-item .time.emergency {
            color: #16a34a;
        }
        
        /* FAQ Section */
        .faq-section {
            padding: 5rem 2rem;
            background: white;
        }
        .faq-header {
            text-align: center;
            max-width: 700px;
            margin: 0 auto 4rem;
        }
        .faq-header h2 {
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }
        .faq-header h2 .highlight {
            color: #dc2626;
        }
        .faq-grid {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 2rem;
        }
        .faq-card {
            background: #f9fafb;
            padding: 2rem;
            border-radius: 15px;
            border-left: 4px solid #dc2626;
            opacity: 0;
            transform: translateY(20px);
            transition: transform 0.3s, box-shadow 0.3s, border-left-color 0.3s;
        }
        .faq-card.visible {
            animation: contactFadeIn 0.6s ease-out forwards;
        }
        .faq-card:nth-child(2).visible { animation-delay: 0.1s; }
        .faq-card:nth-child(3).visible { animation-delay: 0.2s; }
        .faq-card:nth-child(4).visible { animation-delay: 0.3s; }
        .faq-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.08);
            border-left-color: #ef4444;
        }
        .faq-card h3 {
            display: flex;
            align-items: flex-start;
            gap: 0.75rem;
            font-size: 1.125rem;
            margin-bottom: 1rem;
            color: #1f2937;
        }
        .faq-card h3::before {
            content: '❓';
            font-size: 1rem;
            color: #dc2626;
        }
        .faq-card p {
            color: #6b7280;
            line-height: 1.6;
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
            .cards-grid { grid-template-columns: repeat(2, 1fr); }
            .form-container { grid-template-columns: 1fr; }
            .faq-grid { grid-template-columns: 1fr; }
            .contact-hero h1 { font-size: 2.5rem; }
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
    <section class="contact-hero">
        <div class="hero-badge">
            💬 We're Here to Help
        </div>
        <h1><span class="highlight">Contact Us</span> </h1>
        <p>Have questions or need assistance? Our team is available 24/7 for emergencies to help with any inquiries.</p>
    </section>

    <!-- Contact Cards -->
    <section class="contact-cards">
        <div class="cards-grid">
            <div class="contact-card">
                <div class="card-icon">📞</div>
                <h3>Emergency Hotline</h3>
                <div class="value">108</div>
                <div class="sub">24/7 Emergency Services</div>
            </div>
            <div class="contact-card">
                <div class="card-icon">☎️</div>
                <h3>Customer Support</h3>
                <div class="value">+91 912 233 1565</div>
                <div class="sub">Mon-Sat: 9 AM - 6 PM</div>
            </div>
            <div class="contact-card">
                <div class="card-icon">✉️</div>
                <h3>Email Us</h3>
                <div class="value">support@quickmed.in</div>
                <div class="sub">We respond within 24 hours</div>
            </div>
            <div class="contact-card">
                <div class="card-icon">📍</div>
                <h3>Head Office</h3>
                <div class="value">Patna, Bihar, India</div>
                <div class="sub">Indrapuri, Near atal path</div>
            </div>
        </div>
    </section>

    <!-- Form Section -->
    <section class="form-section">
        <div class="form-container">
            <div class="form-side">
                <h2>Send us a Message</h2>
                <?php if($success_msg): ?>
                    <div style="background-color: #d1fae5; color: #065f46; padding: 1rem; border-radius: 0.5rem; margin-bottom: 1rem;">
                        <?php echo $success_msg; ?>
                    </div>
                <?php endif; ?>
                <?php if($error_msg): ?>
                    <div style="background-color: #fee2e2; color: #991b1b; padding: 1rem; border-radius: 0.5rem; margin-bottom: 1rem;">
                        <?php echo $error_msg; ?>
                    </div>
                <?php endif; ?>
                <form method="POST" action="">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Full Name</label>
                            <input type="text" name="full_name" placeholder="Your name" required>
                        </div>
                        <div class="form-group">
                            <label>Email</label>
                            <input type="email" name="email" placeholder="you@example.com" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Phone</label>
                            <input type="tel" name="phone" placeholder="+91 98765 43210" required>
                        </div>
                        <div class="form-group">
                            <label>Subject</label>
                            <select name="subject" required>
                                <option value="">Select subject</option>
                                <option value="general">General Inquiry</option>
                                <option value="booking">Booking Issue</option>
                                <option value="driver">Driver Partnership</option>
                                <option value="complaint">Complaint</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Message</label>
                        <textarea name="message" placeholder="Tell us how we can help..." required></textarea>
                    </div>
                    <button type="submit" class="btn btn-secondary btn-lg">✉️ Send Message</button>
                </form>
            </div>
            
            <div class="info-side">
                <div class="map-card" style="padding: 0; overflow: hidden; height: 300px;">
                    <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d115132.86107235146!2d85.07300262451011!3d25.608175570498305!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x39f29937c52d4f05%3A0x831a0e05f607b270!2sPatna%2C%20Bihar!5e0!3m2!1sen!2sin!4v1708430000000!5m2!1sen!2sin" width="100%" height="100%" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
                </div>
                
                <div class="partnership-cards" style="grid-template-columns: 1fr;">
                    <div class="partner-card" onclick="location.href='register.php'">
                        <div class="partner-icon">🚑</div>
                        <h4>Join as Driver</h4>
                        <p>Earn with us</p>
                    </div>
                </div>
                
                <div class="hours-card">
                    <h3>🕐 Operating Hours</h3>
                    <div class="hours-item">
                        <span class="label">Emergency Services</span>
                        <span class="time emergency">24/7</span>
                    </div>
                    <div class="hours-item">
                        <span class="label">Customer Support</span>
                        <span class="time">9 AM - 6 PM</span>
                    </div>
                    <div class="hours-item">
                        <span class="label">Office Hours</span>
                        <span class="time">Mon - Sat</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- FAQ Section -->
    <section class="faq-section">
        <div class="faq-header">
            <h2>Frequently Asked <span class="highlight">Questions</span></h2>
        </div>
        <div class="faq-grid">
            <div class="faq-card">
                <h3>How do I book an ambulance?</h3>
                <p>You can book an ambulance through our app, website, or by calling 108. The nearest available ambulance will be dispatched immediately.</p>
            </div>
            <div class="faq-card">
                <h3>What are your service areas?</h3>
                <p>We currently operate in Patna and surrounding areas. We're expanding to other cities in Bihar soon.</p>
            </div>
            <div class="faq-card">
                <h3>How can I become a driver partner?</h3>
                <p>Register as a driver on our platform, submit required documents, and complete our verification process. We'll contact you within 48 hours.</p>
            </div>
            <div class="faq-card">
                <h3>What payment methods do you accept?</h3>
                <p>We accept cash, UPI, credit/debit cards, and net banking. Corporate billing is also available.</p>
            </div>
        </div>
    </section>

    <?php include 'includes/footer.php'; ?>

    <script>
    // Scroll-triggered fade-in animations
    const contactObserver = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('visible');
                contactObserver.unobserve(entry.target);
            }
        });
    }, { threshold: 0.15 });

    document.querySelectorAll('.partner-card, .hours-card, .faq-card').forEach(el => {
        contactObserver.observe(el);
    });
    </script>
</body>
</html>
