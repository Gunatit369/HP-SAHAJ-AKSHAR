<?php
require_once 'config/db.php';
require_once 'config/auth.php';
requireLogin();
requirePermission($pdo, 'user_dashboard');

$tab = $_GET['tab'] ?? 'dashboard';
$userId = $_SESSION['user_id'];

$userStmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$userStmt->execute([$userId]);
$user = $userStmt->fetch();

$yuvakStmt = $pdo->prepare("SELECT * FROM yuvaks WHERE user_id = ?");
$yuvakStmt->execute([$userId]);
$yuvak = $yuvakStmt->fetch();

$myAttendance = [];
if ($yuvak) {
    $attStmt = $pdo->prepare("
        SELECT e.title, e.event_date, e.location, a.status
        FROM attendance a
        JOIN events e ON a.event_id = e.id
        WHERE a.yuvak_id = ?
        ORDER BY e.event_date DESC
    ");
    $attStmt->execute([$yuvak['id']]);
    $myAttendance = $attStmt->fetchAll();
}

$events = $pdo->query("SELECT * FROM events ORDER BY event_date DESC LIMIT 10")->fetchAll();
$messages = $pdo->query("SELECT * FROM group_messages WHERE target_role IN ('ALL', 'USER') ORDER BY created_at DESC LIMIT 5")->fetchAll();

$totalAtt = count($myAttendance);
$presentAtt = count(array_filter($myAttendance, fn($r) => in_array($r['status'], ['PRESENT', 'LATE'])));
$pct = $totalAtt > 0 ? round(($presentAtt / $totalAtt) * 100, 1) : 0;

$pageTitle = "User Dashboard (View Only)";
include 'includes/header.php';
?>

<ul class="nav nav-pills mb-4 bg-white p-2 rounded-4 shadow-sm">
    <li class="nav-item"><a class="nav-link <?= $tab==='dashboard'?'active':'' ?>" href="?tab=dashboard">User Dashboard</a></li>
    <?php if (hasPermission($pdo, 'my_profile')): ?>
        <li class="nav-item"><a class="nav-link <?= $tab==='profile'?'active':'' ?>" href="?tab=profile">My Profile</a></li>
    <?php endif; ?>
    <?php if (hasPermission($pdo, 'my_attendance')): ?>
        <li class="nav-item"><a class="nav-link <?= $tab==='attendance'?'active':'' ?>" href="?tab=attendance">My Attendance</a></li>
    <?php endif; ?>
    <?php if (hasPermission($pdo, 'my_events')): ?>
        <li class="nav-item"><a class="nav-link <?= $tab==='events'?'active':'' ?>" href="?tab=events">My Events</a></li>
    <?php endif; ?>
    <?php if (hasPermission($pdo, 'my_report')): ?>
        <li class="nav-item"><a class="nav-link <?= $tab==='report'?'active':'' ?>" href="?tab=report">My Report</a></li>
    <?php endif; ?>
</ul>

<?php if ($tab === 'profile' && hasPermission($pdo, 'my_profile')): ?>
    <div class="card card-stat p-4 bg-white" style="max-width:550px;">
        <h6 class="fw-bold mb-3">My Profile</h6>
        <p><strong>Name:</strong> <?= htmlspecialchars($yuvak['full_name'] ?? $user['full_name']) ?></p>
        <p><strong>Number:</strong> <?= htmlspecialchars($yuvak['phone'] ?? $user['phone']) ?></p>
        <p><strong>Email:</strong> <?= htmlspecialchars($user['email']) ?></p>
    </div>

<?php elseif ($tab === 'attendance' && hasPermission($pdo, 'my_attendance')): ?>
    <div class="card card-stat p-4 bg-white">
        <h6 class="fw-bold mb-3">My Attendance History</h6>
        <table class="table">
            <thead><tr><th>Date</th><th>Event</th><th>Location</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($myAttendance as $ma): ?>
                <tr>
                    <td><?= htmlspecialchars($ma['event_date']) ?></td>
                    <td><?= htmlspecialchars($ma['title']) ?></td>
                    <td><?= htmlspecialchars($ma['location'] ?? '-') ?></td>
                    <td><span class="badge bg-<?= $ma['status']==='PRESENT'?'success':($ma['status']==='LATE'?'warning text-dark':'danger') ?>"><?= $ma['status'] ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

<?php elseif ($tab === 'events' && hasPermission($pdo, 'my_events')): ?>
    <div class="card card-stat p-4 bg-white">
        <h6 class="fw-bold mb-3">Upcoming & Recent Events</h6>
        <table class="table">
            <thead><tr><th>Date</th><th>Title</th><th>Location</th><th>Details</th></tr></thead>
            <tbody>
            <?php foreach ($events as $ev): ?>
                <tr>
                    <td><?= htmlspecialchars($ev['event_date']) ?></td>
                    <td class="fw-semibold"><?= htmlspecialchars($ev['title']) ?></td>
                    <td><?= htmlspecialchars($ev['location'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($ev['description'] ?? '-') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

<?php elseif ($tab === 'report' && hasPermission($pdo, 'my_report')): ?>
    <div class="card card-stat p-4 bg-white">
        <h6 class="fw-bold mb-3">My Attendance Report</h6>
        <div class="row text-center g-3">
            <div class="col-md-4"><div class="p-3 bg-light rounded-3"><h4><?= $totalAtt ?></h4><small>Total Sabhas</small></div></div>
            <div class="col-md-4"><div class="p-3 bg-light rounded-3"><h4 class="text-success"><?= $presentAtt ?></h4><small>Attended</small></div></div>
            <div class="col-md-4"><div class="p-3 bg-light rounded-3"><h4 class="text-primary"><?= $pct ?>%</h4><small>Overall Score</small></div></div>
        </div>
    </div>

<?php else: ?>
    <div class="row g-3 mb-4">
        <div class="col-md-6"><div class="card card-stat p-4 bg-white"><h6>My Attendance Rate</h6><h2 class="fw-bold text-primary"><?= $pct ?>%</h2></div></div>
        <div class="col-md-6"><div class="card card-stat p-4 bg-white"><h6>Events Attended</h6><h2 class="fw-bold text-success"><?= $presentAtt ?> / <?= $totalAtt ?></h2></div></div>
    </div>
    <div class="card card-stat p-4 bg-white">
        <h6 class="fw-bold mb-3">Mandal Announcements</h6>
        <?php foreach ($messages as $msg): ?>
            <div class="border-bottom pb-2 mb-2">
                <strong><?= htmlspecialchars($msg['title']) ?></strong>
                <p class="small text-muted mb-0"><?= nl2br(htmlspecialchars($msg['message'])) ?></p>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

</div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body></html>
