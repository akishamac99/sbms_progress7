<?php
include __DIR__ . '/../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class OtpService {
    private $conn;
    private $otp_validity_minutes = 15;

    private $senderEmail = 'kishanaysa@gmail.com';
    private $senderPassword = 'yfvk rfuy uhyv pyaw';
    private $senderName = "SBMS";

    public function __construct($conn) {
        $this->conn = $conn;
        $this->initializeOtpTable();
    }

    private function initializeOtpTable() {
        $sql = "CREATE TABLE IF NOT EXISTS otp_storage (
            id INT PRIMARY KEY AUTO_INCREMENT,
            contact_number VARCHAR(255) NOT NULL,
            otp_code VARCHAR(10) NOT NULL,
            otp_type VARCHAR(50) NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            expires_at DATETIME NOT NULL,
            is_used TINYINT(1) DEFAULT 0,
            used_at DATETIME NULL,
            attempts INT DEFAULT 0
        )";

        $this->conn->exec($sql);
    }

    private function generateOtpCode() {
        return rand(100000, 999999);
    }

    public function generateAndSaveOtp($contact, $type = 'registration') {
        try {
            $this->clearOtp($contact);

            $otp = $this->generateOtpCode();
            $expiresAt = date('Y-m-d H:i:s', strtotime("+{$this->otp_validity_minutes} minutes"));

            $stmt = $this->conn->prepare("
                INSERT INTO otp_storage (contact_number, otp_code, otp_type, expires_at)
                VALUES (:contact, :otp, :type, :expires)
            ");

            $stmt->execute([
                ':contact' => $contact,
                ':otp' => $otp,
                ':type' => $type,
                ':expires' => $expiresAt
            ]);

            return $otp;
        } catch(Exception $e) {
            error_log("Generate OTP error: " . $e->getMessage());
            return false;
        }
    }

    public function verifyOtp($contact, $otp) {
        try {
            $now = date('Y-m-d H:i:s');

            $stmt = $this->conn->prepare("
                SELECT * FROM otp_storage
                WHERE contact_number = :contact
                AND is_used = 0
                AND expires_at > :now
                ORDER BY created_at DESC
                LIMIT 1
            ");

            $stmt->execute([
                ':contact' => $contact,
                ':now' => $now
            ]);

            $otpRecord = $stmt->fetch(PDO::FETCH_ASSOC);

            if(!$otpRecord) {
                return [
                    'success' => false,
                    'message' => 'OTP has expired or not found. Please request a new one.',
                    'customer' => null
                ];
            }

            if($otpRecord['attempts'] >= 3) {
                return [
                    'success' => false,
                    'message' => 'Too many failed attempts. Please request a new OTP.',
                    'customer' => null
                ];
            }

            if($otpRecord['otp_code'] != $otp) {
                $attemptStmt = $this->conn->prepare("
                    UPDATE otp_storage 
                    SET attempts = attempts + 1 
                    WHERE id = :id
                ");

                $attemptStmt->execute([':id' => $otpRecord['id']]);

                return [
                    'success' => false,
                    'message' => 'Incorrect OTP. Please try again.',
                    'customer' => null
                ];
            }

            $useStmt = $this->conn->prepare("
                UPDATE otp_storage
                SET is_used = 1, used_at = :now
                WHERE id = :id
            ");

            $useStmt->execute([
                ':now' => $now,
                ':id' => $otpRecord['id']
            ]);

            return [
                'success' => true,
                'message' => 'OTP verified successfully.',
                'customer' => null
            ];

        } catch(Exception $e) {
            error_log("Verify OTP error: " . $e->getMessage());

            return [
                'success' => false,
                'message' => 'An error occurred while verifying OTP.',
                'customer' => null
            ];
        }
    }

    public function clearOtp($contact) {
        try {
            $stmt = $this->conn->prepare("
                DELETE FROM otp_storage 
                WHERE contact_number = :contact 
                AND is_used = 0
            ");

            return $stmt->execute([':contact' => $contact]);
        } catch(Exception $e) {
            error_log("Clear OTP error: " . $e->getMessage());
            return false;
        }
    }

    public function resendOtp($contact, $type = 'registration') {
        return $this->generateAndSaveOtp($contact, $type);
    }

    public function sendEmailOtp($email, $otp) {
        $mail = new PHPMailer(true);

        try {
            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = $this->senderEmail;
            $mail->Password = $this->senderPassword;
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = 587;

            $mail->Timeout = 8;
            $mail->SMTPKeepAlive = false;

            $mail->setFrom($this->senderEmail, $this->senderName);
            $mail->addAddress($email);

            $mail->isHTML(false);
            $mail->Subject = 'Your OTP Code';
            $mail->Body = "Your SBMS OTP code is: " . $otp . "\n\nThis code is valid for 15 minutes.";

            return $mail->send();

        } catch(Exception $e) {
            error_log("Email OTP error: " . $mail->ErrorInfo);
            return false;
        }
    }
}
?>