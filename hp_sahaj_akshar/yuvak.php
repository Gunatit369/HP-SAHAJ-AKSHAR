<?php
require_once 'config/db.php';
require_once 'config/auth.php';
requirePermission($pdo, 'manage_yuvak');
verifyCsrf();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $phone    = trim($_POST['phone'] ?? '');
    $userId   = !empty($_POST['user_id']) ? (int)$_POST['user_id'] : null;

    if ($fullName === '' || $phone === '') {
        $error = "Please enter both Name and Number.";
    } else {
        $chk = $pdo->prepare("SELECT id FROM yuvaks WHERE full_name = ? AND phone = ?");
        $chk->execute([$fullName, $phone]);

        if ($chk->fetch()) {
            $error = "This Name and Number already exists. Single data entry only (no re-entry allowed).";
        } else {
            $stmt = $pdo->prepare("INSERT INTO yuvaks (user_id, full_name, phone, created_by) VALUES (?, ?, ?, ?)");
            $stmt->execute([$userId, $fullName, $phone, $_SESSION['user_id']]);
            $success = "Saved single entry: " . htmlspecialchars($fullName) . " (" . htmlspecialchars($phone) . ")";
        }
    }
}

$yuvaks = $pdo->query("SELECT y.*, u.email AS linked_email FROM yuvaks y LEFT JOIN users u ON y.user_id = u.id ORDER BY y.id DESC")->fetchAll();
$userAccounts = $pdo->query("SELECT id, full_name, email FROM users WHERE role = 'USER'")->fetchAll();
$pageTitle = "Yuvak Single Entry (Name & Number)";
include 'includes/header.php';
?>

<?php if ($success): ?><div class="alert alert-success rounded-3"><?= $success ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger rounded-3"><?= htmlspecialchars($error) ?></div><?php endif; ?>

<div class="card card-stat p-4 bg-white mb-4">
    <h6 class="fw-bold mb-3">Add Name & Number (Single Entry Only)</h6>
    <form method="POST" class="row g-2">
        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
        <div class="col-md-4">
            <input type="text" name="full_name" class="form-control" placeholder="Enter Name" required>
        </div>
        <div class="col-md-3">
            <input type="text" name="phone" class="form-control" placeholder="Enter Number" required>
        </div>
        <div class="col-md-3">
            <select name="user_id" class="form-select">
                <option value="">Link User Login (Optional)</option>
                <?php foreach ($userAccounts as $ua): ?>
                    <option value="<?= $ua['id'] ?>"><?= htmlspecialchars($ua['full_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-primary w-100">Save Once</button>
        </div>
    </form>
</div>

<div class="card card-stat p-4 bg-white">
    <h6 class="fw-bold mb-3">Saved Entries</h6>
    <table class="table align-middle">
        <thead>
            <tr><th>#</th><th>Name</th><th>Number</th><th>Linked Account</th></tr>
        </thead>
        <tbody>
        <?php foreach ($yuvaks as $i => $y): ?>
            <tr>
                <td><?= $i + 1 ?></td>
                <td class="fw-semibold"><?= htmlspecialchars($y['full_name']) ?></td>
                <td><?= htmlspecialchars($y['phone']) ?></td>
                <td><?= $y['linked_email'] ? htmlspecialchars($y['linked_email']) : '<span class="text-muted small">-</span>' ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

</div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body></html>
