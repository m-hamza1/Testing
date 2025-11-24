<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Load PHPMailer from local includes folder
require_once __DIR__ . '/PHPMailer/Exception.php';
require_once __DIR__ . '/PHPMailer/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/SMTP.php';

class EmailHelper {
    public static function sendNotification($subject, $body) {
        global $conn;
        
        // Fetch settings
        $settings = [];
        $res = $conn->query("SELECT * FROM email_settings LIMIT 1");
        if ($res && $row = $res->fetch_assoc()) {
            $settings = $row;
        } else {
            error_log("EmailHelper: No email settings found in database");
            return false; // No settings
        }

        $mail = new PHPMailer(true);

        try {
            // Server settings
            $mail->CharSet = 'UTF-8';
            
            if (!empty($settings['smtp_host']) && !empty($settings['smtp_user'])) {
                // Use SMTP
                $mail->isSMTP();
                $mail->Host       = $settings['smtp_host'];
                $mail->SMTPAuth   = true;
                $mail->Username   = $settings['smtp_user'];
                $mail->Password   = $settings['smtp_pass'];
                
                // Encryption
                if ($settings['smtp_secure'] === 'ssl') {
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
                } elseif ($settings['smtp_secure'] === 'tls') {
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                }
                
                $mail->Port = $settings['smtp_port'];
                
                // Debug (optional - set to 0 for production)
                // $mail->SMTPDebug = 2;
            } else {
                // Use PHP mail()
                $mail->isMail();
            }

            // Recipients
            $mail->setFrom($settings['from_email'], $settings['from_name']);
            $mail->addAddress($settings['admin_email']);

            // Content
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = self::getTemplate($subject, $body);
            $mail->AltBody = strip_tags($body);

            $mail->send();
            return true;
        } catch (Exception $e) {
            error_log("EmailHelper Error: {$mail->ErrorInfo}");
            return false;
        }
    }

    private static function getTemplate($subject, $body) {
        return "
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; background: #f4f4f4; margin: 0; padding: 0; }
                .container { max-width: 600px; margin: 20px auto; background: white; border-radius: 10px; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
                .header { background: linear-gradient(135deg, #99CD34, #8DC63F); color: white; padding: 30px 20px; text-align: center; }
                .header h2 { margin: 0; font-size: 24px; font-weight: 600; }
                .content { padding: 30px 20px; }
                .content p { margin: 10px 0; color: #555; }
                .content strong { color: #333; }
                .footer { background: #f9f9f9; padding: 15px 20px; text-align: center; font-size: 12px; color: #777; border-top: 1px solid #eee; }
                .badge { display: inline-block; background: #e8f5e9; color: #2e7d32; padding: 5px 10px; border-radius: 5px; font-size: 12px; font-weight: 600; margin-top: 10px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h2>📧 " . htmlspecialchars($subject) . "</h2>
                </div>
                <div class='content'>
                    " . $body . "
                    <div class='badge'>PMEX eForms Suite</div>
                </div>
                <div class='footer'>
                    <p>This is an automated notification from your eForms Suite system.</p>
                    <p>&copy; " . date('Y') . " PMEX eForms Suite. All rights reserved.</p>
                </div>
            </div>
        </body>
        </html>
        ";
    }
}
?>
