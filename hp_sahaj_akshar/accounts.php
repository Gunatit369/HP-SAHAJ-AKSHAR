<?php
require_once 'config/db.php';
require_once 'config/auth.php';
requireOwner();
verifyCsrf();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'create') {
        $stmt = $pdo->prepare("INSERT INTO users (full_name, email, phone, password_hash, role, status) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            trim($_POST['full_name']),
            trim($_POST['email']),
            trim($_POST['phone']),
            password_hash($_POST['password'], PASSWORD_BCRYPT),
            $_POST['role'],
            $_POST['status']
        ]);
    } elseif ($action === 'delete') {
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND role != 'OWNER'");
        $stmt->execute([(int)$_POST['id']]);
    }
    header("Location: accounts.php");
    exit;
}

$users = $pdo->query("SELECT * FROM users ORDER BY FIELD(role,'OWNER','ADMIN','USER'), id DESC")->fetchAll();
$pageTitle = "Manage Admins & Users";
include 'includes/header.php';
?>

<div class="card card-stat p-4 bg-white mb-4">
    <h6 class="fw-bold mb-3">Create New Admin / User Account</h6>
    <form method="POST" class="row g-2">
        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
        <input type="hidden" name="action" value="create">
        <div class="col-md-2"><input type="text" name="full_name" class="form-control" placeholder="Full Name" required></div>
        <div class="col-md-2"><input type="email" name="email" class="form-control" placeholder="Email" required></div>
        <div class="col-md-2"><input type="text" name="phone" class="form-control" placeholder="Phone" required></div>
        <div class="col-md-2"><input type="password" name="password" class="form-control" placeholder="Password" required></div>
        <div class="col-md-2">
            <select name="role" class="form-select">
                <option value="ADMIN">ADMIN</option>
                <option value="USER">USER</option>
            </select>
        </div>
        <div class="col-md-1">
            <select name="status" class="form-select">
                <option value="ACTIVE">ACTIVE</option>
                <option value="INACTIVE">INACTIVE</option>
            </select>
        </div>
        <div class="col-md-1"><button class="btn btn-primary w-100">Add</button></div>
    </form>
</div>

<div class="card card-stat p-4 bg-white">
    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
                <tr><th>Name</th><th>Email</th><th>Phone</th><th>Role</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td class="fw-semibold"><?= htmlspecialchars($u['full_name']) ?></td>
                    <td><?= htmlspecialchars($u['email']) ?></td>
                    <td><?= htmlspecialchars($u['phone']) ?></td>
                    <td><span class="badge bg-<?= $u['role']==='OWNER'?'danger':($u['role']==='ADMIN'?'warning text-dark':'info text-dark') ?>"><?= $u['role'] ?></span></td>
                    <td><span class="badge bg-<?= $u['status']==='ACTIVE'?'success':'secondary' ?>"><?= $u['status'] ?></span></td>
                    <td>
                        <?php if ($u['role'] !== 'OWNER'): ?>
                            <form method="POST" class="d-inline" onsubmit="return confirm('Delete this account?');">
                                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= $u['id'] ?>">
                                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                            </form>
                        <?php else: ?>
                            <span class="text-muted small">Master Owner</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
</div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body></html>
