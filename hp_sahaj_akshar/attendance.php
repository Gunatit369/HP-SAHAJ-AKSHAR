<?php
require_once 'config/db.php';
require_once 'config/auth.php';
requirePermission($pdo, 'mark_attendance');
verifyCsrf();

$events = $pdo->query("SELECT * FROM events ORDER BY event_date DESC, id DESC")->fetchAll();
$selectedEvent = isset($_GET['event_id']) ? (int)$_GET['event_id'] : ($events[0]['id'] ?? 0);

$existing = [];
if ($selectedEvent) {
    $stStmt = $pdo->prepare("SELECT yuvak_id, status FROM attendance WHERE event_id = ?");
    $stStmt->execute([$selectedEvent]);
    foreach ($stStmt->fetchAll() as $row) {
        $existing[$row['yuvak_id']] = $row['status'];
    }
}

$savedCount = 0;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $selectedEvent) {
    $statuses = $_POST['status'] ?? [];
    $stmt = $pdo->prepare("INSERT IGNORE INTO attendance (event_id, yuvak_id, status, marked_by) VALUES (?, ?, ?, ?)");
    foreach ($statuses as $yuvakId => $st) {
        $yid = (int)$yuvakId;
        if (!isset($existing[$yid])) {
            $stmt->execute([$selectedEvent, $yid, $st, $_SESSION['user_id']]);
            if ($stmt->rowCount() > 0) {
                $savedCount++;
                $existing[$yid] = $st;
            }
        }
    }
}

$yuvaks = $pdo->query("SELECT * FROM yuvaks ORDER BY full_name ASC")->fetchAll();
$pageTitle = "Single Attendance Entry";
include 'includes/header.php';
?>

<div class="card card-stat p-4 bg-white">
    <form method="GET" class="row g-2 align-items-center mb-4">
        <div class="col-auto"><label class="fw-bold">Select Event:</label></div>
        <div class="col-md-5">
            <select name="event_id" class="form-select" onchange="this.form.submit()">
                <?php foreach ($events as $e): ?>
                    <option value="<?= (int)$e['id'] ?>" <?= (int)$e['id'] === $selectedEvent ? 'selected' : '' ?>>
                        <?= htmlspecialchars($e['event_date'] . ' — ' . $e['title']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </form>

    <?php if ($_SERVER['REQUEST_METHOD'] === 'POST'): ?>
        <div class="alert alert-success py-2">
            Single attendance saved for <?= $savedCount ?> new entry(ies). Already marked entries are locked (no re-entry).
        </div>
    <?php endif; ?>

    <?php if ($selectedEvent && !empty($yuvaks)): ?>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
            <table class="table align-middle">
                <thead>
                    <tr><th>Name</th><th>Number</th><th>Attendance (Single Entry)</th></tr>
                </thead>
                <tbody>
                <?php foreach ($yuvaks as $y):
                    $yid = (int)$y['id'];
                    $alreadyMarked = isset($existing[$yid]);
                ?>
                    <tr>
                        <td class="fw-semibold"><?= htmlspecialchars($y['full_name']) ?></td>
                        <td><?= htmlspecialchars($y['phone']) ?></td>
                        <td>
                            <?php if ($alreadyMarked): ?>
                                <span class="badge bg-secondary">Locked: <?= htmlspecialchars($existing[$yid]) ?></span>
                            <?php else: ?>
                                <div class="btn-group" role="group">
                                    <?php foreach (['PRESENT' => 'success', 'LATE' => 'warning', 'ABSENT' => 'danger'] as $opt => $color): ?>
                                        <input type="radio" class="btn-check" name="status[<?= $yid ?>]" id="st_<?= $yid ?>_<?= $opt ?>" value="<?= $opt ?>" <?= $opt === 'PRESENT' ? 'checked' : '' ?>>
                                        <label class="btn btn-outline-<?= $color ?> btn-sm" for="st_<?= $yid ?>_<?= $opt ?>"><?= $opt ?></label>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <button type="submit" class="btn btn-primary px-4">Save Attendance Once</button>
        </form>
    <?php else: ?>
        <p class="text-muted">Add Name & Number in Yuvak tab and create an Event first.</p>
    <?php endif; ?>
</div>

</div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body></html>
