<?php
require_once 'config/db.php';
require_once 'config/auth.php';
verifyCsrf();

$stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'OWNER'");
$ownerExists = $stmt->fetchColumn() > 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$ownerExists) {
    $name  = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $pass  = password_hash($_POST['password'], PASSWORD_BCRYPT);

    $insert = $pdo->prepare("INSERT INTO users (full_name, email, phone, password_hash, role) VALUES (?, ?, ?, ?, 'OWNER')");
    $insert->execute([$name, $email, $phone, $pass]);
    header("Location: login.php?setup=1");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Owner Setup | HP SAHAJ AKSHAR</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center vh-100">
<div class="container" style="max-width: 450px;">
    <div class="card card-stat p-4">
        <h4 class="fw-bold text-primary mb-1">HP SAHAJ AKSHAR</h4>
        <p class="text-muted small mb-4">Initialize Master OWNER Account</p>
        <?php if ($ownerExists): ?>
            <div class="alert alert-warning">Owner account already exists. <a href="login.php">Go to Login</a></div>
        <?php else: ?>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                <div class="mb-3"><label class="form-label">Owner Full Name</label><input type="text" name="full_name" class="form-control" required></div>
                <div class="mb-3"><label class="form-label">Email</label><input type="email" name="email" class="form-control" required></div>
                <div class="mb-3"><label class="form-label">Phone</label><input type="text" name="phone" class="form-control" required></div>
                <div class="mb-3"><label class="form-label">Password</label><input type="password" name="password" class="form-control" required></div>
                <button class="btn btn-primary w-100">Create Owner Account</button>
            </form>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
