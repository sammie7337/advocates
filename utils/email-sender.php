<?php
require_once '../includes/config.php';

class EmailSender {
    private $to;
    private $subject;
    private $message;
    private $headers;
    
    public function __construct() {
        $this->headers = "MIME-Version: 1.0" . "\r\n";
        $this->headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
        $this->headers .= 'From: ' . SMTP_FROM_NAME . ' <' . SMTP_FROM . '>' . "\r\n";
        $this->headers .= 'Reply-To: ' . SMTP_FROM . "\r\n";
        $this->headers .= 'X-Mailer: PHP/' . phpversion();
    }
    
    public function sendWelcomeEmail($to, $name) {
        $this->to = $to;
        $this->subject = "Welcome to The Advocate's Hub!";
        
        $this->message = "
        <!DOCTYPE html>
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #1a365d; color: white; padding: 30px; text-align: center; border-radius: 8px 8px 0 0; }
                .header h1 { margin: 0; color: #d4af37; }
                .content { background: #f8f9fa; padding: 30px; border-radius: 0 0 8px 8px; }
                .button { display: inline-block; padding: 12px 24px; background: #d4af37; color: #1a365d; 
                          text-decoration: none; border-radius: 4px; font-weight: bold; margin: 20px 0; }
                .footer { margin-top: 30px; text-align: center; color: #6c757d; font-size: 12px; }
                .features { display: flex; justify-content: space-between; margin: 30px 0; }
                .feature { text-align: center; padding: 15px; }
                .feature i { font-size: 24px; color: #2d6a4f; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>The Advocate's Hub</h1>
                </div>
                <div class='content'>
                    <h2>Welcome, $name!</h2>
                    <p>Thank you for joining The Advocate's Hub. We're excited to have you on board!</p>
                    
                    <div class='features'>
                        <div class='feature'>
                            <i class='fas fa-search'></i>
                            <h3>Find Lawyers</h3>
                            <p>Browse qualified legal experts</p>
                        </div>
                        <div class='feature'>
                            <i class='fas fa-calendar'></i>
                            <h3>Book Consultations</h3>
                            <p>Schedule appointments online</p>
                        </div>
                        <div class='feature'>
                            <i class='fas fa-star'></i>
                            <h3>Leave Reviews</h3>
                            <p>Share your experience</p>
                        </div>
                    </div>
                    
                    <div style='text-align: center;'>
                        <a href='" . BASE_URL . "' class='button'>Get Started Now</a>
                    </div>
                    
                    <p>Best regards,<br>The Advocate's Hub Team</p>
                </div>
                <div class='footer'>
                    <p>&copy; " . date('Y') . " The Advocate's Hub. All rights reserved.</p>
                    <p>This email was sent to you as a registered member of The Advocate's Hub.</p>
                </div>
            </div>
        </body>
        </html>
        ";
        
        return $this->send();
    }
    
    public function sendAppointmentConfirmation($appointment_id) {
        global $conn;
        
        // Get appointment details
        $sql = "SELECT a.*, c.full_name as client_name, c.email, l.full_name as lawyer_name,
                l.hourly_rate, u.phone as lawyer_phone
                FROM appointments a 
                JOIN users c ON a.client_id = c.id 
                JOIN lawyers l ON a.lawyer_id = l.id 
                JOIN users u ON l.user_id = u.id
                WHERE a.id = ?";
        
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'i', $appointment_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $appointment = mysqli_fetch_assoc($result);
        
        $this->to = $appointment['email'];
        $this->subject = "Appointment Confirmation - The Advocate's Hub";
        
        $this->message = "
        <!DOCTYPE html>
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #1a365d; color: white; padding: 30px; text-align: center; border-radius: 8px 8px 0 0; }
                .content { background: #f8f9fa; padding: 30px; border-radius: 0 0 8px 8px; }
                .appointment-details { background: white; padding: 20px; border-radius: 8px; margin: 20px 0; }
                .detail-row { display: flex; margin-bottom: 10px; }
                .detail-label { font-weight: bold; width: 120px; color: #1a365d; }
                .button { display: inline-block; padding: 12px 24px; background: #d4af37; color: #1a365d; 
                          text-decoration: none; border-radius: 4px; font-weight: bold; margin: 20px 0; }
                .footer { margin-top: 30px; text-align: center; color: #6c757d; font-size: 12px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>The Advocate's Hub</h1>
                </div>
                <div class='content'>
                    <h2>Appointment Confirmed!</h2>
                    <p>Dear {$appointment['client_name']},</p>
                    <p>Your appointment has been confirmed with the following details:</p>
                    
                    <div class='appointment-details'>
                        <div class='detail-row'>
                            <span class='detail-label'>Lawyer:</span>
                            <span>{$appointment['lawyer_name']}</span>
                        </div>
                        <div class='detail-row'>
                            <span class='detail-label'>Date:</span>
                            <span>" . date('l, F j, Y', strtotime($appointment['appointment_date'])) . "</span>
                        </div>
                        <div class='detail-row'>
                            <span class='detail-label'>Time:</span>
                            <span>" . date('g:i A', strtotime($appointment['appointment_date'])) . "</span>
                        </div>
                        <div class='detail-row'>
                            <span class='detail-label'>Duration:</span>
                            <span>{$appointment['duration_minutes']} minutes</span>
                        </div>
                        <div class='detail-row'>
                            <span class='detail-label'>Purpose:</span>
                            <span>{$appointment['purpose']}</span>
                        </div>
                        <div class='detail-row'>
                            <span class='detail-label'>Contact:</span>
                            <span>{$appointment['lawyer_phone']}</span>
                        </div>
                        <div class='detail-row'>
                            <span class='detail-label'>Fee:</span>
                            <span>$" . number_format($appointment['duration_minutes'] / 60 * $appointment['hourly_rate'], 2) . "</span>
                        </div>
                    </div>
                    
                    <div style='text-align: center;'>
                        <a href='" . BASE_URL . "my-appointments.php' class='button'>View My Appointments</a>
                    </div>
                    
                    <p><strong>Need to reschedule?</strong><br>
                    You can reschedule or cancel your appointment up to 24 hours before the scheduled time.</p>
                    
                    <p>Best regards,<br>The Advocate's Hub Team</p>
                </div>
                <div class='footer'>
                    <p>&copy; " . date('Y') . " The Advocate's Hub. All rights reserved.</p>
                </div>
            </div>
        </body>
        </html>
        ";
        
        return $this->send();
    }
    
    public function sendLawyerVerificationEmail($to, $name) {
        $this->to = $to;
        $this->subject = "Lawyer Verification Approved - The Advocate's Hub";
        
        $this->message = "
        <!DOCTYPE html>
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #1a365d; color: white; padding: 30px; text-align: center; border-radius: 8px 8px 0 0; }
                .content { background: #f8f9fa; padding: 30px; border-radius: 0 0 8px 8px; }
                .badge { background: #28a745; color: white; padding: 10px 20px; border-radius: 30px; display: inline-block; }
                .button { display: inline-block; padding: 12px 24px; background: #d4af37; color: #1a365d; 
                          text-decoration: none; border-radius: 4px; font-weight: bold; margin: 20px 0; }
                .footer { margin-top: 30px; text-align: center; color: #6c757d; font-size: 12px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>The Advocate's Hub</h1>
                </div>
                <div class='content'>
                    <h2>Congratulations, $name!</h2>
                    <div style='text-align: center; margin-bottom: 30px;'>
                        <span class='badge'>✓ VERIFIED</span>
                    </div>
                    
                    <p>We are pleased to inform you that your lawyer profile has been <strong>verified</strong> on The Advocate's Hub platform.</p>
                    
                    <p>You now have full access to:</p>
                    <ul>
                        <li>Accept client appointments</li>
                        <li>Take on new cases</li>
                        <li>Receive client reviews</li>
                        <li>Be featured in lawyer search results</li>
                    </ul>
                    
                    <div style='text-align: center;'>
                        <a href='" . BASE_URL . "lawyer-dashboard.php' class='button'>Access Your Dashboard</a>
                    </div>
                    
                    <p>Welcome to our community of verified legal professionals!</p>
                    
                    <p>Best regards,<br>The Advocate's Hub Team</p>
                </div>
                <div class='footer'>
                    <p>&copy; " . date('Y') . " The Advocate's Hub. All rights reserved.</p>
                </div>
            </div>
        </body>
        </html>
        ";
        
        return $this->send();
    }
    
    public function sendLawyerRejectionEmail($to, $name, $reason) {
        $this->to = $to;
        $this->subject = "Lawyer Verification Status - The Advocate's Hub";
        
        $this->message = "
        <!DOCTYPE html>
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #1a365d; color: white; padding: 30px; text-align: center; border-radius: 8px 8px 0 0; }
                .content { background: #f8f9fa; padding: 30px; border-radius: 0 0 8px 8px; }
                .reason-box { background: #fff3cd; border: 1px solid #ffeeba; padding: 20px; border-radius: 8px; margin: 20px 0; }
                .button { display: inline-block; padding: 12px 24px; background: #d4af37; color: #1a365d; 
                          text-decoration: none; border-radius: 4px; font-weight: bold; margin: 20px 0; }
                .footer { margin-top: 30px; text-align: center; color: #6c757d; font-size: 12px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>The Advocate's Hub</h1>
                </div>
                <div class='content'>
                    <h2>Verification Status Update</h2>
                    <p>Dear $name,</p>
                    
                    <p>Thank you for your interest in joining The Advocate's Hub as a verified lawyer.</p>
                    
                    <p>After reviewing your application, we regret to inform you that we are unable to verify your profile at this time.</p>
                    
                    <div class='reason-box'>
                        <strong>Reason for rejection:</strong>
                        <p>$reason</p>
                    </div>
                    
                    <p>You can address these issues and resubmit your application for verification. If you have any questions or believe this decision was made in error, please contact our support team.</p>
                    
                    <div style='text-align: center;'>
                        <a href='" . BASE_URL . "contact.php' class='button'>Contact Support</a>
                    </div>
                    
                    <p>Best regards,<br>The Advocate's Hub Team</p>
                </div>
                <div class='footer'>
                    <p>&copy; " . date('Y') . " The Advocate's Hub. All rights reserved.</p>
                </div>
            </div>
        </body>
        </html>
        ";
        
        return $this->send();
    }
    
    public function sendPasswordResetEmail($to, $name, $token) {
        $this->to = $to;
        $this->subject = "Password Reset Request - The Advocate's Hub";
        
        $reset_link = BASE_URL . "reset-password.php?token=" . $token;
        
        $this->message = "
        <!DOCTYPE html>
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #1a365d; color: white; padding: 30px; text-align: center; border-radius: 8px 8px 0 0; }
                .content { background: #f8f9fa; padding: 30px; border-radius: 0 0 8px 8px; }
                .reset-link { background: white; padding: 15px; border-radius: 4px; word-break: break-all; margin: 20px 0; 
                              border: 1px solid #dee2e6; }
                .warning { background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; padding: 15px; border-radius: 8px; }
                .footer { margin-top: 30px; text-align: center; color: #6c757d; font-size: 12px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>The Advocate's Hub</h1>
                </div>
                <div class='content'>
                    <h2>Password Reset Request</h2>
                    <p>Dear $name,</p>
                    
                    <p>We received a request to reset the password for your account associated with this email address.</p>
                    
                    <p>Click the button below to reset your password:</p>
                    
                    <div style='text-align: center;'>
                        <a href='$reset_link' class='button'>Reset Password</a>
                    </div>
                    
                    <div class='reset-link'>
                        <strong>Or copy this link:</strong><br>
                        <a href='$reset_link'>$reset_link</a>
                    </div>
                    
                    <div class='warning'>
                        <strong>⚠️ Security Notice:</strong><br>
                        This password reset link will expire in 1 hour. If you did not request a password reset, please ignore this email and ensure your account is secure.
                    </div>
                    
                    <p>Best regards,<br>The Advocate's Hub Team</p>
                </div>
                <div class='footer'>
                    <p>&copy; " . date('Y') . " The Advocate's Hub. All rights reserved.</p>
                </div>
            </div>
        </body>
        </html>
        ";
        
        return $this->send();
    }
    
    private function send() {
        // Use PHP's mail function
        if (mail($this->to, $this->subject, $this->message, $this->headers)) {
            return true;
        }
        
        // If mail() fails, log the error
        error_log("Failed to send email to: " . $this->to);
        return false;
    }
}

// Helper functions for backward compatibility
function sendWelcomeEmail($email, $name) {
    $mailer = new EmailSender();
    return $mailer->sendWelcomeEmail($email, $name);
}

function sendAppointmentConfirmation($appointment_id) {
    $mailer = new EmailSender();
    return $mailer->sendAppointmentConfirmation($appointment_id);
}

function sendLawyerVerificationEmail($email, $name) {
    $mailer = new EmailSender();
    return $mailer->sendLawyerVerificationEmail($email, $name);
}

function sendLawyerRejectionEmail($email, $name, $reason) {
    $mailer = new EmailSender();
    return $mailer->sendLawyerRejectionEmail($email, $name, $reason);
}

function sendPasswordResetEmail($email, $name, $token) {
    $mailer = new EmailSender();
    return $mailer->sendPasswordResetEmail($email, $name, $token);
}
?>