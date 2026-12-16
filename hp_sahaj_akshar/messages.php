<?php
require_once 'config/db.php';
require_once 'config/auth.php';
requirePermission($pdo, 'group_message');
verifyCsrf();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $pdo->prepare("INSERT INTO group_messages (title, message, target_role, sent_by) VALUES (?, ?, ?, ?)");
    $stmt->execute([trim($_POST['title']), trim($_POST['message']), $_POST['target_role'], $_SESSION['user_id']]);
    header("Location: messages.php");
    exit;
}

$messages = $pdo->query("SELECT gm.*, u.full_name FROM group_messages gm LEFT JOIN users u ON gm.sent_by = u.id ORDER BY gm.created_at DESC")->fetchAll();
$pageTitle = "Group Messages";
include 'includes/header.php';
?>
<div class="card card-stat p-4 bg-white mb-4">
    <h6 class="fw-bold mb-3">Broadcast Group Message</h6>
    <form method="POST" class="row g-2">
        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
        <div class="col-md-4"><input type="text" name="title" class="form-control" placeholder="Subject / Title" required></div>
        <div class="col-md-3">
            <select name="target_role" class="form-select">
                <option value="ALL">All Members</option>
                <option value="USER">Yuvak Users Only</option>
                <option value="ADMIN">Admins Only</option>
            </select>
        </div>
        <div class="col-md-12"><textarea name="message" class="form-control" rows="2" placeholder="Write message..." required></textarea></div>
        <div class="col-md-2"><button class="btn btn-primary w-100">Send Message</button></div>
    </form>
</div>

<div class="card card-stat p-4 bg-white">
    <?php foreach ($messages as $m): ?>
        <div class="border-bottom pb-3 mb-3">
            <div class="d-flex justify-content-between">
                <h6 class="fw-bold mb-1"><?= htmlspecialchars($m['title']) ?> <span class="badge bg-light text-dark border"><?= $m['target_role'] ?></span></h6>
                <small class="text-muted"><?= htmlspecialchars($m['created_at']) ?> — <?= htmlspecialchars($m['full_name'] ?? 'Admin') ?></small>
            </div>
            <p class="mb-0 text-secondary"><?= nl2br(htmlspecialchars($m['message'])) ?></p>
        </div>
    <?php endforeach; ?>
</div>
</div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body></html>
