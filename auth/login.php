<?php
// auth/login.php - Login Page (EMAIL ONLY for ALL users)
session_start();
include '../config/database.php';
include '../includes/functions.php';

$system = new SalonSystem();
$conn = $system->getConnection();
$error = '';
$success = isset($_GET['registered']) ? 'Registration complete. Please sign in with your email.' : '';

if($_SERVER['REQUEST_METHOD'] == 'POST'){
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    if(empty($email) || empty($password)){
        $error = 'Please enter email and password';
    } else {
        // ========== CHECK CUSTOMER (using email) ==========
        $stmt = $conn->prepare("
            SELECT *, CONCAT(firstName, ' ', lastName) as fullname, 'customer' as type
            FROM customer
            WHERE email = :email AND password = :pass AND accountStatus = 'active' AND is_verified = 1
        ");
        $stmt->execute([':email' => $email, ':pass' => $password]);
        $customer = $stmt->fetch();

        if($customer){
            $_SESSION['user_id'] = $customer['customerID'];
            $_SESSION['email'] = $customer['email'];
            $_SESSION['user_name'] = $customer['fullname'];
            $_SESSION['user_role'] = 'customer';
            $_SESSION['user_type'] = 'customer';

            $system->addSystemLog('customer', $customer['customerID'], 'login', 'Customer logged in');
            header("Location: ../customer/services.php");
            exit();
        }

        // ========== CHECK STAFF (using email) ==========
        $stmt = $conn->prepare("
            SELECT *, CONCAT(firstName, ' ', lastName) as fullname, 'staff' as type
            FROM salon_staff
            WHERE email = :email AND password = :pass AND is_active = 1
        ");
        $stmt->execute([':email' => $email, ':pass' => $password]);
        $staff = $stmt->fetch();

        if($staff){
            $_SESSION['user_id'] = $staff['staffID'];
            $_SESSION['email'] = $staff['email'];
            $_SESSION['user_name'] = $staff['fullname'];
            $_SESSION['user_role'] = strtolower($staff['role']);
            $_SESSION['user_type'] = 'staff';
            $_SESSION['staff_role'] = $staff['role'];
            $_SESSION['staff_specialization'] = $staff['specialization'];

            $system->addSystemLog('staff', $staff['staffID'], 'login', "{$staff['role']} logged in");

            if(strtolower($staff['role']) == 'owner'){
                header("Location: ../owner/dashboard.php");
            } elseif(strtolower($staff['role']) == 'manager'){
                header("Location: ../manager/dashboard.php");
            } else {
                header("Location: ../staff/dashboard.php");
            }
            exit();
        }

        $error = 'Invalid email/password, or the account has not been verified yet.';
        $success = '';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Janet's Beauty Salon</title>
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
            position: fixed;
            inset: 0;
            background:
                radial-gradient(ellipse 60% 50% at 8% 15%, rgba(139,58,82,0.07) 0%, transparent 65%),
                radial-gradient(ellipse 55% 65% at 92% 85%, rgba(197,161,91,0.09) 0%, transparent 65%);
            pointer-events: none;
        }

        .petal {
            position: fixed;
            border-radius: 50% 0 50% 0;
            opacity: 0;
            pointer-events: none;
            animation: floatUp linear infinite;
        }

        @keyframes floatUp {
            0% { transform: translateY(105vh) rotate(0deg); opacity: 0; }
            8% { opacity: 0.45; }
            92% { opacity: 0.18; }
            100% { transform: translateY(-8vh) rotate(800deg); opacity: 0; }
        }

        .login-shell {
            width: 100%;
            min-height: 100vh;
            display: grid;
            grid-template-columns: minmax(360px, 38vw) 1fr;
            overflow: hidden;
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
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            overflow: hidden;
        }

        .side-left::before {
            content: '';
            position: absolute;
            inset: 0;
            background-image: repeating-linear-gradient(45deg, rgba(255,255,255,0.015) 0px, rgba(255,255,255,0.015) 1px, transparent 1px, transparent 28px);
        }

        .side-left::after {
            content: '';
            position: absolute;
            width: 320px;
            height: 320px;
            border-radius: 50%;
            background: rgba(255,255,255,0.03);
            bottom: -100px;
            right: -100px;
        }

        .brand, .hero-copy, .login-steps { position: relative; z-index: 1; }

        .brand-name {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.7rem;
            font-weight: 600;
            color: #fff;
            line-height: 1.15;
        }

        .brand-name em {
            display: block;
            font-weight: 300;
            font-style: italic;
            color: var(--rose-gold-lt);
            font-size: 1.05rem;
        }

        .brand-line {
            width: 36px;
            height: 1px;
            background: var(--rose-gold);
            opacity: 0.7;
            margin: 16px 0;
        }

        .brand-loc {
            font-size: 0.75rem;
            letter-spacing: 2px;
            text-transform: uppercase;
            color: rgba(255,255,255,0.45);
        }

        .hero-copy h2 {
            font-family: 'Cormorant Garamond', serif;
            font-size: 2.7rem;
            font-weight: 300;
            color: #fff;
            line-height: 1.12;
            margin-bottom: 14px;
        }

        .hero-copy h2 em {
            font-style: italic;
            color: var(--rose-gold-lt);
        }

        .hero-copy p {
            color: rgba(255,255,255,0.58);
            font-size: 0.875rem;
            line-height: 1.7;
            max-width: 280px;
        }

        .login-steps {
            display: grid;
            gap: 12px;
            color: rgba(255,255,255,0.58);
            font-size: 0.82rem;
        }

        .login-step {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .login-step i {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: rgba(255,255,255,0.12);
            color: var(--rose-gold-lt);
            border: 1px solid rgba(255,255,255,0.22);
            flex-shrink: 0;
        }

        .side-right {
            background: #fff;
            padding: 56px clamp(32px, 7vw, 108px);
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .back-lnk {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            color: var(--muted);
            font-size: 0.82rem;
            text-decoration: none;
            margin-bottom: 26px;
            transition: color 0.2s;
        }

        .back-lnk:hover { color: var(--primary); }

        .form-hd {
            margin-bottom: 28px;
            max-width: 520px;
        }

        .form-hd h3 {
            font-family: 'Cormorant Garamond', serif;
            font-size: 2.2rem;
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 4px;
        }

        .form-hd p {
            font-size: 0.9rem;
            color: var(--muted);
        }

        .alert {
            display: flex;
            align-items: flex-start;
            gap: 9px;
            padding: 11px 15px;
            border-radius: 10px;
            font-size: 0.86rem;
            margin-bottom: 20px;
            max-width: 560px;
            animation: pop 0.3s ease;
        }

        @keyframes pop {
            from { opacity: 0; transform: translateY(-5px); }
            to { opacity: 1; transform: none; }
        }

        .alert-err { background: #fff0f0; color: #b91c1c; border: 1px solid #fecaca; }
        .alert-ok { background: #f0fff4; color: #166534; border: 1px solid #bbf7d0; }
        .alert i { margin-top: 1px; flex-shrink: 0; }

        .login-form {
            width: 100%;
            max-width: 560px;
            display: grid;
            gap: 16px;
        }

        .field {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .field label {
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--primary-dark);
            letter-spacing: 0.6px;
            text-transform: uppercase;
        }

        .field small {
            color: var(--muted);
            font-size: 0.78rem;
        }

        .iw { position: relative; }

        .iw .ico {
            position: absolute;
            left: 13px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--primary-light);
            font-size: 12px;
            pointer-events: none;
            transition: color 0.2s;
        }

        .iw input {
            width: 100%;
            padding: 12px 40px 12px 38px;
            border: 1.5px solid var(--border);
            border-radius: 10px;
            font-family: 'DM Sans', sans-serif;
            font-size: 0.95rem;
            color: var(--dark);
            background: #fff;
            outline: none;
            transition: border-color 0.2s, box-shadow 0.2s;
        }

        .iw input::placeholder { color: #cbb4bb; }
        .iw input:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(139,58,82,0.07); }
        .iw input:focus ~ .ico { color: var(--primary); }

        .eye {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--primary-light);
            cursor: pointer;
            font-size: 12px;
            transition: color 0.2s;
        }

        .eye:hover { color: var(--primary); }

        .btn-main {
            width: 100%;
            padding: 13px;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: #fff;
            border: none;
            border-radius: 10px;
            font-family: 'DM Sans', sans-serif;
            font-size: 0.95rem;
            font-weight: 600;
            cursor: pointer;
            letter-spacing: 0.2px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .btn-main:hover {
            transform: translateY(-1px);
            box-shadow: 0 10px 28px rgba(139,58,82,0.32);
        }

        .btn-main:active { transform: none; }

        .foot {
            margin-top: 18px;
            font-size: 0.83rem;
            color: var(--muted);
            max-width: 560px;
            display: flex;
            gap: 14px;
            flex-wrap: wrap;
        }

        .foot a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
        }

        .foot a:hover { text-decoration: underline; }

        .login-hint {
            width: 100%;
            max-width: 560px;
            margin-top: 24px;
            background: #fdf6f8;
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 16px;
        }

        .login-hint h4 {
            color: var(--primary-dark);
            font-size: 0.88rem;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .credential-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px;
        }

        .credential {
            border: 1px solid rgba(139,58,82,0.1);
            border-radius: 9px;
            background: #fff;
            padding: 10px;
        }

        .credential strong {
            display: block;
            color: var(--primary);
            font-size: 0.74rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 3px;
        }

        .credential span {
            display: block;
            color: var(--dark);
            font-size: 0.78rem;
            overflow-wrap: anywhere;
        }

        @media (max-width: 820px) {
            .login-shell {
                grid-template-columns: 1fr;
                min-height: 100vh;
            }

            .side-left {
                padding: 28px 24px;
                gap: 28px;
            }

            .hero-copy h2 { font-size: 2rem; }
            .side-right { padding: 30px 22px; }
            .credential-grid { grid-template-columns: 1fr; }
            .foot { flex-direction: column; gap: 8px; }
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

    <div class="login-shell">
        <div class="side-left">
            <div class="brand">
                <div class="brand-name">Janet's<em>Beauty Salon</em></div>
                <div class="brand-line"></div>
                <div class="brand-loc">Baguio City, Philippines</div>
            </div>

            <div class="hero-copy">
                <h2>Welcome<br><em>back</em><br>beautiful.</h2>
                <p>Sign in to manage appointments, bookings, services, and your salon experience.</p>
            </div>

            <div class="login-steps">
                <div class="login-step"><i class="fas fa-envelope"></i><span>Use your registered email address</span></div>
                <div class="login-step"><i class="fas fa-shield-alt"></i><span>Verified customers and active staff only</span></div>
            </div>
        </div>

        <div class="side-right">
            <a href="../index.php" class="back-lnk"><i class="fas fa-arrow-left"></i> Back to home</a>
            <div class="form-hd">
                <h3>Sign in</h3>
                <p>Access your Janet's Beauty Salon account</p>
            </div>

            <?php if($error): ?>
                <div class="alert alert-err"><i class="fas fa-exclamation-circle"></i><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <?php if($success): ?>
                <div class="alert alert-ok"><i class="fas fa-check-circle"></i><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>

            <form method="POST" class="login-form">
                <div class="field">
                    <label>Email Address</label>
                    <div class="iw">
                        <input type="email" name="email" placeholder="you@example.com" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                        <i class="fas fa-envelope ico"></i>
                    </div>
                    <small>All users login with their email address</small>
                </div>

                <div class="field">
                    <label>Password</label>
                    <div class="iw">
                        <input type="password" name="password" id="pwd" placeholder="Enter password" required>
                        <i class="fas fa-lock ico"></i>
                        <button type="button" class="eye" onclick="togglePwd('pwd','ep1')" aria-label="Toggle password visibility"><i id="ep1" class="fas fa-eye"></i></button>
                    </div>
                </div>

                <button type="submit" class="btn-main">
                    <i class="fas fa-sign-in-alt"></i> Sign In
                </button>
            </form>

            <div class="foot">
                <a href="register.php">Create customer account</a>
                <a href="forgot_password.php">Forgot password?</a>
            </div>

            <div class="login-hint">
                <h4><i class="fas fa-info-circle"></i> Demo Login Credentials</h4>
                <div class="credential-grid">
                    <div class="credential"><strong>Owner</strong><span>janet@salon.com / owner123</span></div>
                    <div class="credential"><strong>Manager</strong><span>hace@salon.com / manager123</span></div>
                    <div class="credential"><strong>Staff</strong><span>aurelia@salon.com / staff123</span></div>
                    <div class="credential"><strong>Staff</strong><span>pau@salon.com / staff123</span></div>
                    <div class="credential"><strong>Staff</strong><span>jean@salon.com / staff123</span></div>
                    <div class="credential"><strong>Customer</strong><span>maria@gmail.com / customer123</span></div>
                    <div class="credential"><strong>Customer</strong><span>john@gmail.com / customer123</span></div>
                    <div class="credential"><strong>Customer</strong><span>lara@gmail.com / customer123</span></div>
                </div>
            </div>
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
    </script>
</body>
</html>
