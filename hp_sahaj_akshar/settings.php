<?php
require_once 'config/db.php';
require_once 'config/auth.php';
requireOwner();
verifyCsrf();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($_POST['settings'] as $k => $v) {
        $stmt = $pdo->prepare("REPLACE INTO settings (setting_key, setting_value) VALUES (?, ?)");
        $stmt->execute([$k, trim($v)]);
    }
    $saved = true;
}
$pageTitle = "System Settings (Owner Only)";
include 'includes/header.php';
?>
<div class="card card-stat p-4 bg-white" style="max-width:600px;">
    <?php if (!empty($saved)): ?><div class="alert alert-success py-2">Settings updated!</div><?php endif; ?>
    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
        <div class="mb-3">
            <label class="form-label fw-semibold">Website Title</label>
            <input type="text" name="settings[site_title]" class="form-control" value="<?= htmlspecialchars(getSetting($pdo, 'site_title')) ?>" required>
        </div>
        <div class="mb-3">
            <label class="form-label fw-semibold">Mandal Name</label>
            <input type="text" name="settings[mandal_name]" class="form-control" value="<?= htmlspecialchars(getSetting($pdo, 'mandal_name')) ?>" required>
        </div>
        <div class="mb-3">
            <label class="form-label fw-semibold">Contact Email</label>
            <input type="email" name="settings[contact_email]" class="form-control" value="<?= htmlspecialchars(getSetting($pdo, 'contact_email')) ?>" required>
        </div>
        <button class="btn btn-primary">Save Settings</button>
    </form>
</div>
</div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body></html>
