<?php
session_start();
include '../config/database.php';
include '../includes/functions.php';
include '../includes/OtpService.php';

$system = new SalonSystem();
$conn = $system->getConnection();
$otpService = new OtpService($conn);

$error = '';
$email = $_SESSION['reset_email'] ?? '';

if(!$email){
    header("Location: forgot_password.php");
    exit();
}

if($_SERVER['REQUEST_METHOD'] == 'POST'){
    $otp = trim($_POST['otp']);
    $newPassword = trim($_POST['new_password']);
    $confirmPassword = trim($_POST['confirm_password']);

    if(empty($otp)){
        $error = "Please enter the OTP code.";
    } elseif(strlen($newPassword) < 6){
        $error = "Password must be at least 6 characters.";
    } elseif($newPassword != $confirmPassword){
        $error = "Passwords do not match.";
    } else {
        $verification = $otpService->verifyOtp($email, $otp);

        if($verification['success']){
            $customer = $verification['customer'];

            if($customer){
                $system->updatePassword($email, $newPassword);
                $otpService->clearOtp($email);

                $system->addSystemLog(
                    'customer',
                    $customer['customerID'],
                    'reset_password',
                    'Password reset via email OTP'
                );

                $_SESSION['user_id'] = $customer['customerID'];
                $_SESSION['email'] = $customer['email'];
                $_SESSION['user_name'] = $customer['firstName'] . ' ' . $customer['lastName'];
                $_SESSION['user_role'] = 'customer';
                $_SESSION['user_type'] = 'customer';

                unset($_SESSION['reset_email']);
                unset($_SESSION['reset_generated_otp']);

                header("Location: ../customer/services.php");
                exit();
            } else {
                $error = "Account not found. Please try again.";
            }
        } else {
            $error = $verification['message'];
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Verify OTP - Janet's Beauty Salon</title>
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
    </style>
</head>

<body class="auth-body">
    <div class="auth-container">
        <div class="auth-card">

            <div class="auth-left">
                <h2>Verify OTP</h2>
                <p>Enter the verification code sent to your email</p>
                <i class="fas fa-envelope" style="font-size: 48px; opacity: 0.8; margin-top: 20px;"></i>
            </div>

            <div class="auth-right">
                <?php if($error): ?>
                    <div class="error-msg">
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <div class="otp-display">
                    <p><strong>Verification Code</strong></p>
                    <p>Please check your email for the 6-digit OTP.</p>
                    <p style="font-size: 12px; color: #777;">
                        Sent to: <?php echo htmlspecialchars($email); ?>
                    </p>
                </div>

                <form method="POST" class="auth-form">
                    <div class="form-group">
                        <label>OTP Code</label>
                        <input 
                            type="text" 
                            name="otp" 
                            class="form-control" 
                            placeholder="Enter 6-digit code" 
                            maxlength="6" 
                            pattern="[0-9]{6}"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label>New Password</label>
                        <input 
                            type="password" 
                            name="new_password" 
                            class="form-control" 
                            placeholder="Minimum 6 characters" 
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label>Confirm New Password</label>
                        <input 
                            type="password" 
                            name="confirm_password" 
                            class="form-control" 
                            required
                        >
                    </div>

                    <button type="submit" class="btn-primary">
                        Verify & Reset Password
                    </button>
                </form>

                <div class="auth-links">
                    <a href="forgot_password.php?method=otp">Resend OTP</a>
                    <a href="login.php">Back to Login</a>
                </div>
            </div>

        </div>
    </div>
</body>
</html>