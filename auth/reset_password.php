<?php
// auth/reset_password.php - Reset Password with Token
session_start();
include '../config/database.php';
include '../includes/functions.php';

$system = new SalonSystem();
$error = '';
$success = '';
$token = isset($_GET['token']) ? $_GET['token'] : '';

if($_SERVER['REQUEST_METHOD'] == 'POST'){
    $token = $_POST['token'];
    $newPassword = $_POST['new_password'];
    $confirmPassword = $_POST['confirm_password'];
    
    if(strlen($newPassword) < 6){
        $error = "Password must be at least 6 characters";
    } elseif($newPassword != $confirmPassword){
        $error = "Passwords do not match";
    } else {
        $customer = $system->verifyResetToken($token);
        if($customer){
            $system->resetPassword($token, $newPassword);
            $system->addSystemLog('customer', $customer['customerID'], 'reset_password', 'Password reset via email link');
            $success = "Password reset successfully! Please login with your new password.";
        } else {
            $error = "Invalid or expired reset token.";
        }
    }
}

$validToken = false;
if($token){
    $customer = $system->verifyResetToken($token);
    if($customer){
        $validToken = true;
    } else {
        $error = "Invalid or expired reset token.";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Reset Password - Janet's Beauty Salon</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="auth-body">
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-left">
                <h2>Reset Password</h2>
                <p>Create a new password for your account</p>
                <i class="fas fa-lock" style="font-size: 48px; opacity: 0.8; margin-top: 20px;"></i>
            </div>
            <div class="auth-right">
                <?php if($error): ?>
                    <div class="error-msg"><?php echo $error; ?></div>
                <?php endif; ?>
                <?php if($success): ?>
                    <div class="success-msg"><?php echo $success; ?></div>
                    <div style="margin-top: 15px;">
                        <a href="login.php" class="btn-primary">Go to Login</a>
                    </div>
                <?php elseif($validToken): ?>
                <h3>Enter New Password</h3>
                <form method="POST" class="auth-form">
                    <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
                    <div class="form-group">
                        <label>New Password</label>
                        <input type="password" name="new_password" class="form-control" placeholder="Minimum 6 characters" required>
                    </div>
                    <div class="form-group">
                        <label>Confirm New Password</label>
                        <input type="password" name="confirm_password" class="form-control" required>
                    </div>
                    <button type="submit" class="btn-primary">Reset Password</button>
                </form>
                <?php else: ?>
                    <div class="error-msg">Invalid or expired reset link. Please request a new one.</div>
                    <div class="auth-links">
                        <a href="forgot_password.php">Request New Reset Link</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>