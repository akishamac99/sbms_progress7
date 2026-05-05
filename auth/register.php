<?php
session_start();
include '../config/database.php';
include '../includes/functions.php';
include '../includes/OtpService.php';

$system = new SalonSystem();
$conn = $system->getConnection();
$otpService = new OtpService($conn);

$error = '';
$success = '';

if(isset($_GET['reset'])){
    unset($_SESSION['temp_registration']);
    unset($_SESSION['reg_step']);
    unset($_SESSION['reg_email']);
    header('Location: register.php');
    exit();
}

$step = isset($_SESSION['reg_step']) ? $_SESSION['reg_step'] : 1;

if($step == 2 && empty($_SESSION['reg_email'])){
    unset($_SESSION['temp_registration']);
    unset($_SESSION['reg_step']);
    $step = 1;
}

if($_SERVER['REQUEST_METHOD'] == 'POST'){

    if(isset($_POST['send_otp'])){
        $firstName = trim($_POST['first_name']);
        $lastName = trim($_POST['last_name']);
        $email = trim($_POST['email']);
        $password = trim($_POST['password']);
        $confirmPassword = trim($_POST['confirm_password']);
        $contactNumber = trim($_POST['contact_number']);

        if(empty($firstName) || empty($lastName) || empty($email) || empty($password) || empty($confirmPassword) || empty($contactNumber)){
            $error = 'All fields are required';
            $step = 1;
        } elseif(!filter_var($email, FILTER_VALIDATE_EMAIL)){
            $error = 'Please enter a valid email address';
            $step = 1;
        } elseif($password !== $confirmPassword){
            $error = 'Passwords do not match';
            $step = 1;
        } elseif(strlen($password) < 6){
            $error = 'Password must be at least 6 characters';
            $step = 1;
        } else {
            $stmt = $conn->prepare("SELECT * FROM customer WHERE email = :email");
            $stmt->execute([':email' => $email]);

            if($stmt->fetch()){
                $error = 'Email already registered';
                $step = 1;
            } else {
                $stmt = $conn->prepare("SELECT * FROM customer WHERE contactNumber = :contact");
                $stmt->execute([':contact' => $contactNumber]);

                if($stmt->fetch()){
                    $error = 'Contact number already registered';
                    $step = 1;
                } else {
                    $_SESSION['temp_registration'] = [
                        'firstName' => $firstName,
                        'lastName' => $lastName,
                        'email' => $email,
                        'password' => $password,
                        'contactNumber' => $contactNumber
                    ];

                    $generatedOtp = $otpService->generateAndSaveOtp($email, 'registration');

                    if($generatedOtp && $otpService->sendEmailOtp($email, $generatedOtp)){
                        $_SESSION['reg_step'] = 2;
                        $_SESSION['reg_email'] = $email;
                        $step = 2;
                        $success = 'OTP sent to your email. Please verify below.';
                    } else {
                        $error = 'OTP could not be sent to your email. Please try again.';
                        $step = 1;
                    }
                }
            }
        }
    }

    if(isset($_POST['verify_otp'])){
        $step = 2;
        $otpCode = trim($_POST['otp_code']);
        $email = $_SESSION['reg_email'] ?? '';

        if(empty($email) || empty($_SESSION['temp_registration'])){
            $error = 'Registration session expired. Please register again.';
            unset($_SESSION['temp_registration']);
            unset($_SESSION['reg_step']);
            unset($_SESSION['reg_email']);
            $step = 1;
        } elseif(empty($otpCode)){
            $error = 'Please enter the OTP code.';
            $step = 2;
        } else {
            $verification = $otpService->verifyOtp($email, $otpCode);

            if($verification['success']){
                $tempData = $_SESSION['temp_registration'];

                $result = $system->registerCustomer(
                    $tempData['firstName'],
                    $tempData['lastName'],
                    $tempData['email'],
                    $tempData['password'],
                    $tempData['contactNumber']
                );

                if($result){
                    $stmt = $conn->prepare("SELECT customerID FROM customer WHERE email = :email");
                    $stmt->execute([':email' => $tempData['email']]);
                    $customer = $stmt->fetch(PDO::FETCH_ASSOC);

                    if($customer){
                        $system->verifyCustomer($customer['customerID']);
                        $system->addSystemLog('customer', $customer['customerID'], 'register', 'Customer registered via email OTP');
                    }

                    unset($_SESSION['temp_registration']);
                    unset($_SESSION['reg_step']);
                    unset($_SESSION['reg_email']);

                    header('Location: login.php?registered=1');
                    exit();
                } else {
                    $error = 'Registration failed. Please try again.';
                    $step = 2;
                }
            } else {
                $error = $verification['message'];
                $step = 2;
            }
        }
    }

    if(isset($_POST['resend_otp'])){
        $step = 2;
        $email = $_SESSION['reg_email'] ?? '';

        if(empty($email)){
            $error = 'Registration session expired. Please register again.';
            unset($_SESSION['temp_registration']);
            unset($_SESSION['reg_step']);
            unset($_SESSION['reg_email']);
            $step = 1;
        } else {
            $generatedOtp = $otpService->resendOtp($email, 'registration');

            if($generatedOtp && $otpService->sendEmailOtp($email, $generatedOtp)){
                $success = 'New OTP sent to your email.';
                $step = 2;
            } else {
                $error = 'OTP could not be resent. Please try again.';
                $step = 2;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account - Janet's Beauty Salon</title>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,300;1,400&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        :root {
            --primary: #8B3A52;
            --primary-dark: #6B2A3E;
            --primary-light: #D4939F;
            --rose-gold: #C5A15B;
            --rose-gold-lt: #ecdcb0;
            --cream: #fdf6f0;
            --dark: #1e1014;
            --muted: #9e7a84;
            --border: rgba(139,58,82,0.15);
        }
        *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'DM Sans', sans-serif;
            background: var(--cream);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow-x: hidden;
        }
        body::before {
            content: '';
            position: fixed; inset: 0;
            background:
                radial-gradient(ellipse 60% 50% at 8% 15%, rgba(139,58,82,0.07) 0%, transparent 65%),
                radial-gradient(ellipse 55% 65% at 92% 85%, rgba(197,161,91,0.09) 0%, transparent 65%);
            pointer-events: none;
        }
        .petal {
            position: fixed; border-radius: 50% 0 50% 0;
            opacity: 0; pointer-events: none;
            animation: floatUp linear infinite;
        }
        @keyframes floatUp {
            0% { transform: translateY(105vh) rotate(0deg); opacity: 0; }
            8% { opacity: 0.45; }
            92% { opacity: 0.18; }
            100% { transform: translateY(-8vh) rotate(800deg); opacity: 0; }
        }
        .register-card {
            width: 100%;
            min-height: 100vh;
            display: grid;
            grid-template-columns: minmax(360px, 38vw) 1fr;
            border-radius: 0;
            overflow: hidden;
            box-shadow: none;
            animation: rise 0.65s cubic-bezier(.22,1,.36,1) both;
            position: relative;
            z-index: 1;
        }
        @keyframes rise {
            from { opacity: 0; transform: translateY(36px); }
            to { opacity: 1; transform: none; }
        }
        .side-left {
            background: linear-gradient(155deg, #5a1f30 0%, var(--primary) 50%, #a84f68 100%);
            padding: 64px 56px;
            display: flex; flex-direction: column; justify-content: space-between;
            position: relative; overflow: hidden;
        }
        .side-left::before {
            content: '';
            position: absolute; inset: 0;
            background-image: repeating-linear-gradient(45deg, rgba(255,255,255,0.015) 0px, rgba(255,255,255,0.015) 1px, transparent 1px, transparent 28px);
        }
        .side-left::after {
            content: '';
            position: absolute;
            width: 320px; height: 320px; border-radius: 50%;
            background: rgba(255,255,255,0.03);
            bottom: -100px; right: -100px;
        }
        .brand, .hero-copy, .steps { position: relative; z-index: 1; }
        .brand-name {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.7rem; font-weight: 600;
            color: #fff; line-height: 1.15;
        }
        .brand-name em {
            display: block; font-weight: 300; font-style: italic;
            color: var(--rose-gold-lt); font-size: 1.05rem;
        }
        .brand-line { width: 36px; height: 1px; background: var(--rose-gold); opacity: 0.7; margin: 16px 0; }
        .brand-loc { font-size: 0.75rem; letter-spacing: 2px; text-transform: uppercase; color: rgba(255,255,255,0.45); }
        .hero-copy h2 {
            font-family: 'Cormorant Garamond', serif;
            font-size: 2.7rem; font-weight: 300;
            color: #fff; line-height: 1.12; margin-bottom: 14px;
        }
        .hero-copy h2 em { font-style: italic; color: var(--rose-gold-lt); }
        .hero-copy p { color: rgba(255,255,255,0.58); font-size: 0.875rem; line-height: 1.7; max-width: 250px; }
        .step-row { display: flex; align-items: center; gap: 13px; margin-bottom: 12px; }
        .step-dot {
            width: 30px; height: 30px; border-radius: 50%; flex-shrink: 0;
            border: 1.5px solid rgba(255,255,255,0.25);
            display: flex; align-items: center; justify-content: center;
            font-size: 11px; color: rgba(255,255,255,0.4); font-weight: 600;
            transition: all 0.4s;
        }
        .step-dot.active { background: var(--rose-gold); border-color: var(--rose-gold); color: #3a2008; box-shadow: 0 0 0 5px rgba(197,161,91,0.2); }
        .step-dot.done { background: rgba(255,255,255,0.12); border-color: rgba(255,255,255,0.4); color: #fff; }
        .step-label { font-size: 0.8rem; color: rgba(255,255,255,0.45); }
        .step-label.active { color: #fff; font-weight: 500; }
        .side-right {
            background: #fff;
            padding: 56px clamp(32px, 7vw, 108px);
            display: flex; flex-direction: column; justify-content: center;
        }
        .back-lnk {
            display: inline-flex; align-items: center; gap: 6px;
            color: var(--muted); font-size: 0.82rem; text-decoration: none;
            margin-bottom: 26px; transition: color 0.2s;
        }
        .back-lnk:hover { color: var(--primary); }
        .form-hd { margin-bottom: 28px; }
        .form-hd h3 { font-family: 'Cormorant Garamond', serif; font-size: 2rem; font-weight: 600; color: var(--dark); margin-bottom: 4px; }
        .form-hd p { font-size: 0.87rem; color: var(--muted); }
        .alert {
            display: flex; align-items: flex-start; gap: 9px;
            padding: 11px 15px; border-radius: 10px;
            font-size: 0.86rem; margin-bottom: 20px;
            animation: pop 0.3s ease;
        }
        @keyframes pop {
            from { opacity: 0; transform: translateY(-5px); }
            to { opacity: 1; transform: none; }
        }
        .alert-err { background: #fff0f0; color: #b91c1c; border: 1px solid #fecaca; }
        .alert-ok { background: #f0fff4; color: #166534; border: 1px solid #bbf7d0; }
        .alert i { margin-top: 1px; flex-shrink: 0; }
        .fgrid { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
        .fgrid .full { grid-column: 1 / -1; }
        .field { display: flex; flex-direction: column; gap: 5px; }
        .field label { font-size: 0.75rem; font-weight: 600; color: var(--primary-dark); letter-spacing: 0.6px; text-transform: uppercase; }
        .iw { position: relative; }
        .iw .ico {
            position: absolute; left: 13px; top: 50%; transform: translateY(-50%);
            color: var(--primary-light); font-size: 12px; pointer-events: none; transition: color 0.2s;
        }
        .iw input {
            width: 100%; padding: 11px 38px 11px 36px;
            border: 1.5px solid var(--border); border-radius: 10px;
            font-family: 'DM Sans', sans-serif; font-size: 0.9rem; color: var(--dark);
            background: #fff; outline: none; transition: border-color 0.2s, box-shadow 0.2s;
        }
        .iw input::placeholder { color: #cbb4bb; }
        .iw input:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(139,58,82,0.07); }
        .iw input:focus ~ .ico { color: var(--primary); }
        .eye {
            position: absolute; right: 12px; top: 50%; transform: translateY(-50%);
            background: none; border: none; color: var(--primary-light); cursor: pointer;
            font-size: 12px; transition: color 0.2s;
        }
        .eye:hover { color: var(--primary); }
        .bars { display: flex; gap: 4px; margin-top: 5px; }
        .bar { flex: 1; height: 3px; border-radius: 3px; background: #f0e4e7; transition: background 0.3s; }
        .bar.w { background: #ef4444; }
        .bar.f { background: #f59e0b; }
        .bar.g { background: #10b981; }
        .bar.s { background: #059669; }
        .btn-main {
            width: 100%; padding: 13px;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: #fff; border: none; border-radius: 10px;
            font-family: 'DM Sans', sans-serif; font-size: 0.95rem; font-weight: 600;
            cursor: pointer; letter-spacing: 0.2px; margin-top: 6px;
            display: flex; align-items: center; justify-content: center; gap: 8px;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .btn-main:hover { transform: translateY(-1px); box-shadow: 0 10px 28px rgba(139,58,82,0.32); }
        .btn-main:active { transform: none; }
        .btn-ghost {
            background: none; border: 1.5px solid var(--border);
            color: var(--primary); font-family: 'DM Sans', sans-serif;
            font-size: 0.84rem; font-weight: 500;
            padding: 9px 18px; border-radius: 8px; cursor: pointer;
            display: inline-flex; align-items: center; gap: 6px;
            transition: all 0.2s;
        }
        .btn-ghost:hover { background: var(--cream); border-color: var(--primary-light); }
        .foot { margin-top: 18px; text-align: center; font-size: 0.83rem; color: var(--muted); }
        .foot a { color: var(--primary); text-decoration: none; font-weight: 500; }
        .foot a:hover { text-decoration: underline; }
        .otp-top { text-align: center; margin-bottom: 24px; }
        .otp-ico {
            width: 62px; height: 62px; border-radius: 50%; margin: 0 auto 14px;
            background: linear-gradient(135deg, #fce8ed, #fdf0f0);
            border: 1.5px solid var(--border);
            display: flex; align-items: center; justify-content: center;
            font-size: 24px; color: var(--primary);
        }
        .otp-badge {
            display: inline-block; background: #fdf6f8;
            border: 1px solid var(--border); border-radius: 6px;
            padding: 3px 12px; font-size: 0.81rem;
            color: var(--primary-dark); font-weight: 500; margin-top: 4px;
        }
        .otp-row { display: flex; gap: 9px; justify-content: center; margin: 22px 0; }
        .odig {
            width: 52px; height: 60px; border-radius: 10px;
            border: 1.5px solid var(--border); background: #fafafa;
            font-family: 'Cormorant Garamond', serif; font-size: 1.85rem; font-weight: 600;
            color: var(--primary-dark); text-align: center; outline: none;
            transition: border-color 0.2s, box-shadow 0.2s, background 0.2s;
        }
        .odig:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(139,58,82,0.08); background: #fff; }
        .odig.on { border-color: var(--primary-light); background: #fff8fa; }
        .timer-ln { font-size: 0.82rem; color: var(--muted); text-align: center; margin-bottom: 6px; }
        .timer-ln span { color: var(--primary); font-weight: 600; }
        .resend-row { display: flex; align-items: center; justify-content: center; gap: 10px; margin-top: 14px; }
        @media (max-width: 700px) {
            .register-card { grid-template-columns: 1fr; margin: 0; border-radius: 0; min-height: 100vh; }
            .side-left { padding: 28px 24px; gap: 28px; }
            .hero-copy h2 { font-size: 2rem; }
            .side-right { padding: 30px 22px; }
            .fgrid { grid-template-columns: 1fr; }
            .otp-row { gap: 6px; }
            .odig { width: 42px; height: 54px; }
            .resend-row { flex-direction: column; }
        }
    </style>
</head>
<body>
<?php
$pcolors = ['rgba(139,58,82,0.22)', 'rgba(197,161,91,0.28)', 'rgba(212,147,159,0.26)'];
for($i = 0; $i < 10; $i++):
    $c = $pcolors[$i % 3];
    $l = rand(2, 98);
    $dur = rand(13, 24);
    $del = rand(0, 12);
    $sz = rand(5, 12);
?>
    <div class="petal" style="left:<?= $l ?>%;background:<?= $c ?>;width:<?= $sz ?>px;height:<?= $sz ?>px;animation-duration:<?= $dur ?>s;animation-delay:<?= $del ?>s;"></div>
<?php endfor; ?>

    <div class="register-card">
        <div class="side-left">
            <div class="brand">
                <div class="brand-name">Janet's<em>Beauty Salon</em></div>
                <div class="brand-line"></div>
                <div class="brand-loc">Baguio City, Philippines</div>
            </div>

            <div class="hero-copy">
                <h2>Begin your<br><em>beauty</em><br>journey.</h2>
                <p>Create an account to book appointments, track services, and enjoy exclusive member perks.</p>
            </div>

            <div class="steps">
                <div class="step-row">
                    <div class="step-dot <?= $step > 1 ? 'done' : 'active' ?>">
                        <?= $step > 1 ? '<i class="fas fa-check" style="font-size:10px"></i>' : '1' ?>
                    </div>
                    <span class="step-label <?= $step == 1 ? 'active' : '' ?>">Your details</span>
                </div>
                <div class="step-row">
                    <div class="step-dot <?= $step == 2 ? 'active' : '' ?>">2</div>
                    <span class="step-label <?= $step == 2 ? 'active' : '' ?>">Verify email</span>
                </div>
            </div>
        </div>

        <div class="side-right">
            <?php if($step == 1): ?>
                <a href="../index.php" class="back-lnk"><i class="fas fa-arrow-left"></i> Back to home</a>
                <div class="form-hd">
                    <h3>Create account</h3>
                    <p>Fill in your details to get started</p>
                </div>

                <?php if($error): ?>
                    <div class="alert alert-err"><i class="fas fa-exclamation-circle"></i><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <form method="POST">
                    <div class="fgrid">
                        <div class="field">
                            <label>First Name</label>
                            <div class="iw">
                                <input type="text" name="first_name" placeholder="Maria" required value="<?= htmlspecialchars($_POST['first_name'] ?? '') ?>">
                                <i class="fas fa-user ico"></i>
                            </div>
                        </div>
                        <div class="field">
                            <label>Last Name</label>
                            <div class="iw">
                                <input type="text" name="last_name" placeholder="Santos" required value="<?= htmlspecialchars($_POST['last_name'] ?? '') ?>">
                                <i class="fas fa-user ico"></i>
                            </div>
                        </div>
                        <div class="field full">
                            <label>Email Address</label>
                            <div class="iw">
                                <input type="email" name="email" placeholder="you@example.com" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                                <i class="fas fa-envelope ico"></i>
                            </div>
                        </div>
                        <div class="field full">
                            <label>Contact Number</label>
                            <div class="iw">
                                <input type="tel" name="contact_number" placeholder="09XX XXX XXXX" pattern="09[0-9]{9}" required value="<?= htmlspecialchars($_POST['contact_number'] ?? '') ?>">
                                <i class="fas fa-phone ico"></i>
                            </div>
                        </div>
                        <div class="field">
                            <label>Password</label>
                            <div class="iw">
                                <input type="password" name="password" id="pwd" placeholder="Min. 6 characters" required minlength="6">
                                <i class="fas fa-lock ico"></i>
                                <button type="button" class="eye" onclick="togglePwd('pwd','ep1')" aria-label="Toggle password visibility"><i id="ep1" class="fas fa-eye"></i></button>
                            </div>
                            <div class="bars"><div class="bar" id="b1"></div><div class="bar" id="b2"></div><div class="bar" id="b3"></div><div class="bar" id="b4"></div></div>
                        </div>
                        <div class="field">
                            <label>Confirm Password</label>
                            <div class="iw">
                                <input type="password" name="confirm_password" id="cpwd" placeholder="Re-enter password" required minlength="6">
                                <i class="fas fa-lock ico"></i>
                                <button type="button" class="eye" onclick="togglePwd('cpwd','ep2')" aria-label="Toggle confirm password visibility"><i id="ep2" class="fas fa-eye"></i></button>
                            </div>
                        </div>
                    </div>
                    <br>
                    <button type="submit" name="send_otp" class="btn-main">
                        <i class="fas fa-paper-plane"></i> Send Verification Code
                    </button>
                </form>

                <div class="foot">Already have an account? <a href="login.php">Sign in</a></div>
            <?php else: ?>
                <a href="register.php?reset=1" class="back-lnk" onclick="return confirm('Go back? Your progress will be lost.')">
                    <i class="fas fa-arrow-left"></i> Back
                </a>

                <div class="otp-top">
                    <div class="otp-ico"><i class="fas fa-envelope-open-text"></i></div>
                    <div class="form-hd" style="margin-bottom:8px;">
                        <h3>Check your email</h3>
                        <p>We sent a 6-digit code to</p>
                    </div>
                    <span class="otp-badge"><?= htmlspecialchars($_SESSION['reg_email'] ?? '') ?></span>
                </div>

                <?php if($error): ?>
                    <div class="alert alert-err"><i class="fas fa-exclamation-circle"></i><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                <?php if($success): ?>
                    <div class="alert alert-ok"><i class="fas fa-check-circle"></i><?= htmlspecialchars($success) ?></div>
                <?php endif; ?>

                <form method="POST" id="otpForm">
                    <div class="otp-row">
                        <?php for($d = 1; $d <= 6; $d++): ?>
                            <input type="text" class="odig" id="d<?= $d ?>" maxlength="1" inputmode="numeric" autocomplete="off">
                        <?php endfor; ?>
                    </div>
                    <input type="hidden" name="otp_code" id="otp_code">

                    <div class="timer-ln">Code expires in <span id="cd">15:00</span></div>

                    <button type="submit" name="verify_otp" class="btn-main">
                        <i class="fas fa-shield-alt"></i> Verify & Create Account
                    </button>

                    <div class="resend-row">
                        <span style="font-size:0.83rem;color:var(--muted);">Didn't receive it?</span>
                        <button type="submit" name="resend_otp" class="btn-ghost" formnovalidate>
                            <i class="fas fa-redo"></i> Resend Code
                        </button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function togglePwd(id, eid) {
            const input = document.getElementById(id);
            const icon = document.getElementById(eid);
            input.type = input.type === 'password' ? 'text' : 'password';
            icon.classList.toggle('fa-eye');
            icon.classList.toggle('fa-eye-slash');
        }

        const pwdEl = document.getElementById('pwd');
        if (pwdEl) {
            pwdEl.addEventListener('input', () => {
                const value = pwdEl.value;
                const bars = ['b1', 'b2', 'b3', 'b4'].map(id => document.getElementById(id));
                bars.forEach(bar => { bar.className = 'bar'; });
                let strength = 0;
                if (value.length >= 6) strength++;
                if (value.length >= 10) strength++;
                if (/[A-Z]/.test(value) && /[0-9]/.test(value)) strength++;
                if (/[^A-Za-z0-9]/.test(value)) strength++;
                const classes = ['w', 'f', 'g', 's'];
                for (let i = 0; i < strength; i++) {
                    bars[i].classList.add(classes[strength - 1]);
                }
            });
        }

        const digits = document.querySelectorAll('.odig');
        const hiddenOtp = document.getElementById('otp_code');
        if (digits.length) {
            const syncOtp = () => {
                if (hiddenOtp) {
                    hiddenOtp.value = Array.from(digits).map(digit => digit.value).join('');
                }
            };

            digits.forEach((digit, index) => {
                digit.addEventListener('input', () => {
                    digit.value = digit.value.replace(/\D/g, '').slice(-1);
                    digit.classList.toggle('on', !!digit.value);
                    if (digit.value && index < digits.length - 1) {
                        digits[index + 1].focus();
                    }
                    syncOtp();
                });

                digit.addEventListener('keydown', event => {
                    if (event.key === 'Backspace' && !digit.value && index > 0) {
                        digits[index - 1].value = '';
                        digits[index - 1].classList.remove('on');
                        digits[index - 1].focus();
                        syncOtp();
                    }
                });

                digit.addEventListener('paste', event => {
                    event.preventDefault();
                    const text = (event.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '').slice(0, 6);
                    text.split('').forEach((char, charIndex) => {
                        if (digits[charIndex]) {
                            digits[charIndex].value = char;
                            digits[charIndex].classList.add('on');
                        }
                    });
                    syncOtp();
                    digits[Math.min(text.length, digits.length - 1)].focus();
                });
            });

            digits[0].focus();

            const otpForm = document.getElementById('otpForm');
            if (otpForm) {
                otpForm.addEventListener('submit', event => {
                    syncOtp();
                    if (event.submitter && event.submitter.name === 'resend_otp') {
                        return;
                    }
                    if (hiddenOtp.value.length < 6) {
                        event.preventDefault();
                        alert('Please enter all 6 digits.');
                    }
                });
            }
        }

        const countdownEl = document.getElementById('cd');
        if (countdownEl) {
            let seconds = 900;
            const timer = setInterval(() => {
                seconds--;
                if (seconds <= 0) {
                    clearInterval(timer);
                    countdownEl.textContent = 'Expired';
                    countdownEl.style.color = '#ef4444';
                    return;
                }
                countdownEl.textContent = String(Math.floor(seconds / 60)).padStart(2, '0') + ':' + String(seconds % 60).padStart(2, '0');
            }, 1000);
        }
    </script>
</body>
</html>
