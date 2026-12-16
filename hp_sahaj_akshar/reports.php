<?php
require_once 'config/db.php';
require_once 'config/auth.php';
requirePermission($pdo, 'view_reports');

$report = $pdo->query("
    SELECT y.id, y.full_name, y.phone,
           COUNT(a.id) AS total_events,
           SUM(CASE WHEN a.status = 'PRESENT' THEN 1 ELSE 0 END) AS present_count,
           SUM(CASE WHEN a.status = 'LATE' THEN 1 ELSE 0 END) AS late_count,
           SUM(CASE WHEN a.status = 'ABSENT' THEN 1 ELSE 0 END) AS absent_count
    FROM yuvaks y
    LEFT JOIN attendance a ON y.id = a.yuvak_id
    GROUP BY y.id
    ORDER BY y.full_name ASC
")->fetchAll();

$pageTitle = "Attendance Summary Reports";
include 'includes/header.php';
?>
<div class="card card-stat p-4 bg-white">
    <div class="d-flex justify-content-between mb-3">
        <h6 class="fw-bold">Yuvak Attendance Percentage Report</h6>
        <button onclick="window.print()" class="btn btn-sm btn-outline-secondary"><i class="bi bi-printer"></i> Print Report</button>
    </div>
    <table class="table align-middle">
        <thead>
            <tr><th>#</th><th>Name</th><th>Number</th><th>Present</th><th>Late</th><th>Absent</th><th>Attendance %</th></tr>
        </thead>
        <tbody>
        <?php foreach ($report as $idx => $r):
            $pct = $r['total_events'] > 0 ? round((($r['present_count'] + $r['late_count']) / $r['total_events']) * 100, 1) : 0;
        ?>
            <tr>
                <td><?= $idx + 1 ?></td>
                <td class="fw-semibold"><?= htmlspecialchars($r['full_name']) ?></td>
                <td><?= htmlspecialchars($r['phone']) ?></td>
                <td class="text-success fw-bold"><?= (int)$r['present_count'] ?></td>
                <td class="text-warning fw-bold"><?= (int)$r['late_count'] ?></td>
                <td class="text-danger fw-bold"><?= (int)$r['absent_count'] ?></td>
                <td><span class="badge bg-<?= $pct >= 75 ? 'success' : ($pct >= 50 ? 'warning text-dark' : 'danger') ?>"><?= $pct ?>%</span></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
</div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body></html>
