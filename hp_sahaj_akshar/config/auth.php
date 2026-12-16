<?php
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    session_start();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function verifyCsrf(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf_token'] ?? '';
        if (!hash_equals($_SESSION['csrf_token'], $token)) {
            http_response_code(403);
            die("Security Error: Invalid CSRF Token.");
        }
    }
}

function requireLogin(): void {
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit;
    }
}

function requireOwner(): void {
    requireLogin();
    if ($_SESSION['role'] !== 'OWNER') {
        http_response_code(403);
        die("<div style='font-family:sans-serif;padding:40px;text-align:center;'>
                <h2 style='color:#dc3545;'>403 - Access Denied</h2>
                <p>Only the <strong>OWNER</strong> has permission to access this module.</p>
                <a href='index.php'>Return to Dashboard</a>
             </div>");
    }
}

function hasPermission(PDO $pdo, string $permissionKey): bool {
    if (!isset($_SESSION['role'])) return false;
    if ($_SESSION['role'] === 'OWNER') return true;

    $stmt = $pdo->prepare("SELECT is_allowed FROM role_permissions WHERE role = ? AND permission_key = ?");
    $stmt->execute([$_SESSION['role'], $permissionKey]);
    $row = $stmt->fetch();
    return $row && (int)$row['is_allowed'] === 1;
}

function requirePermission(PDO $pdo, string $permissionKey): void {
    requireLogin();
    if (!hasPermission($pdo, $permissionKey)) {
        http_response_code(403);
        die("<div style='font-family:sans-serif;padding:40px;text-align:center;'>
                <h2 style='color:#dc3545;'>403 - Permission Restricted</h2>
                <p>The OWNER has disabled access to <strong>" . htmlspecialchars($permissionKey) . "</strong> for your role.</p>
                <a href='index.php'>Return to Dashboard</a>
             </div>");
    }
}
