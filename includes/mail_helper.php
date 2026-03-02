<?php
require_once __DIR__ . '/../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function send_certificate_email($to_email, $resident_name, $pdf_path) {
    $mail = new PHPMailer(true);
    
    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'cristinatinasas96@gmail.com'; // IYONG GMAIL
        $mail->Password   = 'kvdu evnr ksiz itkg';   // APP PASSWORD
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;
        
        // Recipients
        $mail->setFrom('noreply@barangaysanroque.gov.ph', 'Barangay San Roque');
        $mail->addAddress($to_email, $resident_name);
        
        // Attach PDF
        $full_path = __DIR__ . '/../' . $pdf_path;
        if (file_exists($full_path)) {
            $mail->addAttachment($full_path);
        }
        
        // Content
        $mail->isHTML(true);
        $mail->Subject = 'Your Certificate Request has been Approved';
        $mail->Body    = "
            <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
                <div style='background-color: #556B2F; color: white; padding: 20px; text-align: center;'>
                    <h2>Barangay San Roque</h2>
                </div>
                <div style='padding: 30px; background-color: #f9f9f9;'>
                    <h3>Good day, $resident_name!</h3>
                    <p>Your certificate request has been <strong style='color: #556B2F;'>APPROVED</strong>.</p>
                    <p>Please find attached your certificate in PDF format.</p>
                    <p>You may also download it from your resident portal.</p>
                    <br>
                    <p>Thank you,</p>
                    <p><strong>Barangay San Roque</strong></p>
                </div>
                <div style='text-align: center; padding: 20px; color: #666; font-size: 12px;'>
                    <p>&copy; " . date('Y') . " Barangay San Roque. All rights reserved.</p>
                </div>
            </div>
        ";
        
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Mail error: " . $mail->ErrorInfo);
        return false;
    }
}
?>