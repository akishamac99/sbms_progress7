<?php
// auth/forgot_password.php - Forgot Password (Email only for all users)
session_start();
include '../config/database.php';
include '../includes/functions.php';
include '../includes/OtpService.php';

$system = new SalonSystem();
$conn = $system->getConnection();
$otpService = new OtpService($conn);
$error = '';
$success = '';
$method = isset($_GET['method']) ? $_GET['method'] : 'email';

// For customers - password reset via email
if($method == 'email' && $_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['send_email_reset'])){
    $email = trim($_POST['email']);
    
    // Check customer
    $customer = $system->getCustomerByEmail($email);
    
    if($customer){
        $token = $system->generateResetToken($email);
        $resetLink = "http://" . $_SERVER['HTTP_HOST'] . "/sbms/auth/reset_password.php?token=" . $token;
        
        $message = "
            <html>
            <body style='font-family: Arial, sans-serif;'>
                <h2 style='color: #8B3A52;'>Reset Your Password</h2>
                <p>Hello {$customer['firstName']},</p>
                <p>Click the link below to reset your password:</p>
                <p><a href='{$resetLink}' style='background: #8B3A52; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Reset Password</a></p>
                <p>This link expires in 1 hour.</p>
            </body>
            </html>
        ";
        
        $system->sendEmail($email, "Password Reset Request", $message);
        $success = "Password reset link has been sent to your email.";
    } else {
        $error = "Email not found in our records.";
    }
}

// For all users - password reset via OTP to contact number (staff also have contact numbers)
if($method == 'otp' && $_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['send_otp'])){
    $contact = trim($_POST['contact']);
    
    // Check customer first
    $customer = $system->getCustomerByContact($contact);
    
    if(!$customer){
        // Check staff
        $stmt = $conn->prepare("SELECT * FROM salon_staff WHERE contactNumber = :contact");
        $stmt->execute([':contact' => $contact]);
        $staff = $stmt->fetch();
        if($staff){
            $customer = $staff;
            $customer['customerID'] = $staff['staffID'];
            $customer['firstName'] = $staff['firstName'];
            $customer['lastName'] = $staff['lastName'];
            $customer['email'] = $staff['email'];
        }
    }
    
    if($customer){
        $generatedOtp = $otpService->generateAndSaveOtp($contact, 'password_reset');
        $_SESSION['reset_step'] = 2;
        $_SESSION['reset_contact'] = $contact;
        $_SESSION['reset_customer_id'] = $customer['customerID'];
        $_SESSION['reset_type'] = isset($staff) ? 'staff' : 'customer';
        $_SESSION['reset_generated_otp'] = $generatedOtp;
        
        // In production, send SMS here
        // sendSMS($contact, "Your OTP for password reset: $generatedOtp");
        
        header("Location: forgot_password.php?method=otp");
        exit();
    } else {
        $error = "Contact number not found in our records.";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Forgot Password - Janet's Beauty Salon</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .otp-display {
            background: rgba(139, 58, 82, 0.08);
            border: 2px dashed var(--rose-gold);
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            margin: 20px 0;
        }
        .otp-code {
            font-size: 32px;
            font-weight: bold;
            letter-spacing: 8px;
            color: var(--primary);
            font-family: monospace;
        }
        .password-reset-form {
            margin-top: 20px;
        }
    </style>
</head>
<body class="auth-body">
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-left">
                <h2>Reset Password</h2>
                <p>Choose how to reset your password</p>
                <i class="fas fa-key" style="font-size: 48px; opacity: 0.8; margin-top: 20px;"></i>
            </div>
            <div class="auth-right">
                <div class="auth-tabs">
                    <a href="?method=email" class="auth-tab <?php echo $method == 'email' ? 'active' : ''; ?>">Reset via Email</a>
                    <a href="?method=otp" class="auth-tab <?php echo $method == 'otp' ? 'active' : ''; ?>">Reset via SMS</a>
                </div>
                
                <?php if($error): ?>
                    <div class="error-msg"><?php echo $error; ?></div>
                <?php endif; ?>
                <?php if($success): ?>
                    <div class="success-msg"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <?php if($method == 'email'): ?>
                <form method="POST" class="auth-form">
                    <div class="form-group">
                        <label>Email Address</label>
                        <input type="email" name="email" class="form-control" placeholder="Enter your registered email" required>
                    </div>
                    <button type="submit" name="send_email_reset" class="btn-primary">Send Reset Link</button>
                </form>
                
                <?php elseif(!isset($_SESSION['reset_step']) || $_SESSION['reset_step'] == 1): ?>
                <form method="POST" class="auth-form">
                    <div class="form-group">
                        <label>Contact Number</label>
                        <input type="tel" name="contact" class="form-control" placeholder="Enter your registered contact number" required>
                    </div>
                    <button type="submit" name="send_otp" class="btn-primary">Send OTP</button>
                </form>
                
                <?php else: ?>
                <div class="otp-display">
                    <p><strong>📱 Verification Code</strong></p>
                    <div class="otp-code"><?php echo $_SESSION['reset_generated_otp'] ?? 'XXXXXX'; ?></div>
                    <p style="margin-top: 10px; font-size: 12px;">Enter this code to reset your password</p>
                </div>
                
                <form method="POST" class="auth-form" style="margin-top: 20px;" action="verify_otp.php">
                    <div class="form-group">
                        <label>Enter OTP Code</label>
                        <input type="text" name="otp" class="form-control" placeholder="Enter 6-digit code" maxlength="6" required>
                    </div>
                    <div class="form-group">
                        <label>New Password</label>
                        <input type="password" name="new_password" class="form-control" placeholder="Minimum 6 characters" required>
                    </div>
                    <div class="form-group">
                        <label>Confirm New Password</label>
                        <input type="password" name="confirm_password" class="form-control" required>
                    </div>
                    <button type="submit" class="btn-primary">Verify & Reset Password</button>
                </form>
                <?php endif; ?>
                
                <div class="auth-links">
                    <a href="login.php">Back to Login</a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>