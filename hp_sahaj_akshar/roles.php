<?php
require_once 'config/db.php';
require_once 'config/auth.php';
requireOwner();
verifyCsrf();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $allowedIds = $_POST['perms'] ?? [];
    $pdo->query("UPDATE role_permissions SET is_allowed = 0");
    if (!empty($allowedIds)) {
        $placeholders = implode(',', array_fill(0, count($allowedIds), '?'));
        $stmt = $pdo->prepare("UPDATE role_permissions SET is_allowed = 1 WHERE id IN ($placeholders)");
        $stmt->execute(array_map('intval', $allowedIds));
    }
    $success = "Role permissions updated successfully!";
}

$perms = $pdo->query("SELECT * FROM role_permissions ORDER BY role, id")->fetchAll();
$pageTitle = "Role & Permission Control (Owner Only)";
include 'includes/header.php';
?>

<div class="card card-stat p-4 bg-white">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-1">Dynamic Role Permission Matrix</h5>
            <p class="text-muted small mb-0">Only the <strong>OWNER</strong> can modify access privileges for ADMIN and USER roles.</p>
        </div>
        <span class="badge bg-danger">OWNER EXCLUSIVE</span>
    </div>

    <?php if (!empty($success)): ?>
        <div class="alert alert-success py-2"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
        <div class="row g-4">
            <?php foreach (['ADMIN', 'USER'] as $targetRole): ?>
                <div class="col-md-6">
                    <div class="border rounded-4 p-3 h-100">
                        <h6 class="fw-bold text-primary border-bottom pb-2 mb-3">
                            <?= $targetRole === 'ADMIN' ? 'ADMIN (Limited Access)' : 'USER (View Only)' ?>
                        </h6>
                        <?php foreach ($perms as $p): if ($p['role'] !== $targetRole) continue; ?>
                            <div class="form-check form-switch mb-2">
                                <input class="form-check-input" type="checkbox" name="perms[]" value="<?= $p['id'] ?>" id="perm_<?= $p['id'] ?>" <?= $p['is_allowed'] ? 'checked' : '' ?>>
                                <label class="form-check-label fw-medium" for="perm_<?= $p['id'] ?>">
                                    <?= htmlspecialchars($p['permission_label']) ?>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <button type="submit" class="btn btn-primary mt-4 px-4"><i class="bi bi-save me-1"></i> Save Permissions</button>
    </form>
</div>

</div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body></html>
