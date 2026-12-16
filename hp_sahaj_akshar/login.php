<?php
require_once 'config/db.php';
require_once 'config/auth.php';
verifyCsrf();

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND status = 'ACTIVE'");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id']   = $user['id'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['role']      = $user['role'];
        header("Location: index.php");
        exit;
    } else {
        $error = "Invalid email, password, or inactive account.";
    }
}
$siteTitle = getSetting($pdo, 'site_title', 'HP SAHAJ AKSHAR');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | <?= htmlspecialchars($siteTitle) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Plus Jakarta Sans', sans-serif; }
        body {
            background: #060913;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }
        .orb-1, .orb-2 {
            position: absolute;
            border-radius: 50%;
            filter: blur(90px);
            z-index: 0;
            animation: floatOrb 8s infinite alternate ease-in-out;
        }
        .orb-1 { width: 380px; height: 380px; background: rgba(79, 70, 229, 0.45); top: -80px; left: -80px; }
        .orb-2 { width: 350px; height: 350px; background: rgba(245, 158, 11, 0.35); bottom: -80px; right: -80px; animation-delay: 2s; }
        @keyframes floatOrb {
            from { transform: translate(0, 0) scale(1); }
            to { transform: translate(30px, 25px) scale(1.1); }
        }
        .glass-login {
            position: relative;
            z-index: 1;
            background: rgba(255, 255, 255, 0.06);
            backdrop-filter: blur(22px);
            -webkit-backdrop-filter: blur(22px);
            border: 1px solid rgba(255, 255, 255, 0.14);
            border-radius: 28px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.6);
            max-width: 430px;
            width: 100%;
            color: #fff;
        }
        .logo-badge {
            width: 64px; height: 64px;
            border-radius: 18px;
            background: linear-gradient(135deg, #f59e0b, #ea580c);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 10px 25px rgba(245, 158, 11, 0.45);
        }
        .dark-input {
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.15);
            color: #fff;
            border-radius: 14px;
            padding: 12px 16px;
        }
        .dark-input::placeholder { color: #94a3b8; }
        .dark-input:focus {
            background: rgba(255, 255, 255, 0.12);
            border-color: #f59e0b;
            color: #fff;
            box-shadow: 0 0 0 4px rgba(245, 158, 11, 0.18);
        }
        .btn-glow {
            background: linear-gradient(135deg, #4f46e5 0%, #6366f1 100%);
            border: none;
            border-radius: 14px;
            padding: 13px;
            font-weight: 700;
            letter-spacing: 0.02em;
            box-shadow: 0 10px 25px -5px rgba(99, 102, 241, 0.6);
            transition: 0.25s;
        }
        .btn-glow:hover { transform: translateY(-2px); box-shadow: 0 15px 30px -5px rgba(99, 102, 241, 0.8); }
    </style>
</head>
<body>
<div class="orb-1"></div>
<div class="orb-2"></div>

<div class="glass-login p-4 p-md-5 m-3">
    <div class="text-center mb-4">
        <div class="logo-badge mb-3"><i class="bi bi-flame fs-2 text-white"></i></div>
        <h3 class="fw-extrabold mb-1" style="letter-spacing:-0.02em;"><?= htmlspecialchars($siteTitle) ?></h3>
        <p class="text-secondary small mb-0">Secure Yuvak Attendance & Mandal System</p>
    </div>

    <?php if (isset($_GET['setup'])): ?>
        <div class="alert alert-success py-2 small rounded-3">Owner account ready! Sign in below.</div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger py-2 small rounded-3"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
        <div class="mb-3">
            <label class="form-label small text-light fw-semibold">Email Address</label>
            <input type="email" name="email" class="form-control dark-input" placeholder="owner@hpsahajakshar.org" required>
        </div>
        <div class="mb-4">
            <label class="form-label small text-light fw-semibold">Password</label>
            <input type="password" name="password" class="form-control dark-input" placeholder="••••••••" required>
        </div>
        <button type="submit" class="btn btn-primary btn-glow w-100 text-white">
            Sign In to Portal <i class="bi bi-arrow-right ms-1"></i>
        </button>
    </form>
</div>
</body>
</html>
