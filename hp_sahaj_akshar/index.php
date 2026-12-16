<?php
require_once 'config/db.php';
require_once 'config/auth.php';
requireLogin();

if ($_SESSION['role'] === 'USER') {
    header("Location: user_portal.php");
    exit;
}

$pageTitle = $_SESSION['role'] === 'OWNER' ? 'Owner Dashboard (Full Access)' : 'Admin Dashboard';
include 'includes/header.php';

$totalYuvak  = $pdo->query("SELECT COUNT(*) FROM yuvaks")->fetchColumn();
$totalEvents = $pdo->query("SELECT COUNT(*) FROM events")->fetchColumn();
$totalAdmins = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'ADMIN'")->fetchColumn();
$totalUsers  = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'USER'")->fetchColumn();
$messages    = $pdo->query("SELECT gm.*, u.full_name FROM group_messages gm LEFT JOIN users u ON gm.sent_by = u.id ORDER BY gm.created_at DESC LIMIT 5")->fetchAll();
?>

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card card-stat p-3 bg-white">
            <div class="d-flex justify-content-between align-items-center">
                <div><small class="text-muted">Total Yuvaks</small><h3 class="fw-bold mb-0"><?= $totalYuvak ?></h3></div>
                <div class="bg-primary bg-opacity-10 text-primary p-3 rounded-3"><i class="bi bi-people fs-4"></i></div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card card-stat p-3 bg-white">
            <div class="d-flex justify-content-between align-items-center">
                <div><small class="text-muted">Total Events</small><h3 class="fw-bold mb-0"><?= $totalEvents ?></h3></div>
                <div class="bg-success bg-opacity-10 text-success p-3 rounded-3"><i class="bi bi-calendar-event fs-4"></i></div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card card-stat p-3 bg-white">
            <div class="d-flex justify-content-between align-items-center">
                <div><small class="text-muted">Active Admins</small><h3 class="fw-bold mb-0"><?= $totalAdmins ?></h3></div>
                <div class="bg-warning bg-opacity-10 text-warning p-3 rounded-3"><i class="bi bi-person-badge fs-4"></i></div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card card-stat p-3 bg-white">
            <div class="d-flex justify-content-between align-items-center">
                <div><small class="text-muted">User Logins</small><h3 class="fw-bold mb-0"><?= $totalUsers ?></h3></div>
                <div class="bg-info bg-opacity-10 text-info p-3 rounded-3"><i class="bi bi-person-check fs-4"></i></div>
            </div>
        </div>
    </div>
</div>

<div class="card card-stat p-4 bg-white">
    <h6 class="fw-bold mb-3"><i class="bi bi-megaphone text-primary me-2"></i>Recent Group Announcements</h6>
    <?php if (empty($messages)): ?>
        <p class="text-muted small mb-0">No announcements posted yet.</p>
    <?php else: ?>
        <?php foreach ($messages as $m): ?>
            <div class="border-bottom pb-2 mb-2">
                <div class="d-flex justify-content-between">
                    <strong><?= htmlspecialchars($m['title']) ?></strong>
                    <small class="text-muted"><?= htmlspecialchars($m['created_at']) ?> by <?= htmlspecialchars($m['full_name'] ?? 'Admin') ?></small>
                </div>
                <p class="mb-0 small text-secondary"><?= nl2br(htmlspecialchars($m['message'])) ?></p>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

</div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body></html>
