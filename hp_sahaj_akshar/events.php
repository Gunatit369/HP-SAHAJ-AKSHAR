<?php
require_once 'config/db.php';
require_once 'config/auth.php';
requirePermission($pdo, 'manage_events');
verifyCsrf();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $pdo->prepare("INSERT INTO events (title, event_date, location, description, created_by) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([trim($_POST['title']), $_POST['event_date'], trim($_POST['location']), trim($_POST['description']), $_SESSION['user_id']]);
    header("Location: events.php");
    exit;
}

$events = $pdo->query("SELECT * FROM events ORDER BY event_date DESC")->fetchAll();
$pageTitle = "Event / Sabha Management";
include 'includes/header.php';
?>
<div class="card card-stat p-4 bg-white mb-4">
    <h6 class="fw-bold mb-3">Create New Event / Sabha</h6>
    <form method="POST" class="row g-2">
        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
        <div class="col-md-3"><input type="text" name="title" class="form-control" placeholder="Event Title (e.g. Ravi Sabha)" required></div>
        <div class="col-md-2"><input type="date" name="event_date" class="form-control" required></div>
        <div class="col-md-3"><input type="text" name="location" class="form-control" placeholder="Location / Mandir" required></div>
        <div class="col-md-3"><input type="text" name="description" class="form-control" placeholder="Notes"></div>
        <div class="col-md-1"><button class="btn btn-primary w-100">Add</button></div>
    </form>
</div>

<div class="card card-stat p-4 bg-white">
    <table class="table align-middle">
        <thead><tr><th>Date</th><th>Event Title</th><th>Location</th><th>Description</th></tr></thead>
        <tbody>
        <?php foreach ($events as $e): ?>
            <tr>
                <td><span class="badge bg-primary"><?= htmlspecialchars($e['event_date']) ?></span></td>
                <td class="fw-bold"><?= htmlspecialchars($e['title']) ?></td>
                <td><?= htmlspecialchars($e['location'] ?? '-') ?></td>
                <td><?= htmlspecialchars($e['description'] ?? '-') ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
</div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body></html>
