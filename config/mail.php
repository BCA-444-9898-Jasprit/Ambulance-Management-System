<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\SMTP;

require_once __DIR__ . '/../PHPMailer/src/Exception.php';
require_once __DIR__ . '/../PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/../PHPMailer/src/SMTP.php';

function sendOTP($to_email, $otp, $name = 'User', $purpose = 'registration') {
    $mail = new PHPMailer(true);

    try {

        // Server settings
        $mail->isSMTP();                                            // Send using SMTP
        $mail->Host       = 'smtp.gmail.com';                       // Set the SMTP server to send through
        $mail->SMTPAuth   = true;                                   // Enable SMTP authentication
        $mail->Username   = 'codecpp019@gmail.com';                 // SMTP username
        $mail->Password   = 'wkil hhwi wjqz ioyc';                  // SMTP password
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;            // Enable implicit TLS encryption
        $mail->Port       = 465;                                    // TCP port to connect to

        // Recipients
        $mail->setFrom('codecpp019@gmail.com', 'QuickMed Ambulance');
        $mail->addAddress($to_email, $name);                        // Add a recipient

        // Custom Content based on purpose
        $subject = 'Verify Your Email - QuickMed';
        $message_text = 'Thank you for registering with QuickMed. Please use the following OTP to verify your email address:';
        
        if ($purpose === 'reset_password') {
            $subject = 'Reset Your Password - QuickMed';
            $message_text = 'You have requested to reset your password. Use the following OTP to proceed:';
        }

        // Content
        $mail->isHTML(true);                                        // Set email format to HTML
        $mail->Subject = $subject;
        $mail->Body    = "
            <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #e0e0e0; border-radius: 10px;'>
                <h2 style='color: #2563eb; text-align: center;'>QuickMed</h2>
                <hr style='border: 0; border-top: 1px solid #eee;'>
                <p>Hello $name,</p>
                <p>$message_text</p>
                <div style='text-align: center; margin: 30px 0;'>
                    <span style='font-size: 32px; font-weight: bold; color: #2563eb; letter-spacing: 5px; background: #f0f7ff; padding: 10px 20px; border-radius: 5px;'>$otp</span>
                </div>
                <p>This OTP is valid for 10 minutes. Do not share this with anyone.</p>
                <p>If you did not request this, please ignore this email.</p>
                <hr style='border: 0; border-top: 1px solid #eee; margin-top: 30px;'>
                <p style='font-size: 12px; color: #888; text-align: center;'>&copy; " . date('Y') . " QuickMed Ambulance Service</p>
            </div>
        ";
        $mail->AltBody = "Hello $name, Your OTP is: $otp";

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Message could not be sent. Mailer Error: {$mail->ErrorInfo}");
        return false;
    }
}
