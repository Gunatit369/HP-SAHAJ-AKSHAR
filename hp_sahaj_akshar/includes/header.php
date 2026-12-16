<?php
$siteTitle = getSetting($pdo, 'site_title', 'HP SAHAJ AKSHAR');
$role = $_SESSION['role'] ?? 'USER';
$badgeStyle = $role === 'OWNER'
    ? 'background: linear-gradient(135deg, #dc2626, #991b1b); color: #fff;'
    : ($role === 'ADMIN'
        ? 'background: linear-gradient(135deg, #d97706, #b45309); color: #fff;'
        : 'background: linear-gradient(135deg, #0d9488, #0f766e); color: #fff;');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($siteTitle) ?></title>
    <script>
        (function() {
            const savedTheme = localStorage.getItem('sahaj_cream_theme') || 'light';
            if (savedTheme === 'dark') {
                document.documentElement.setAttribute('data-theme', 'dark');
            }
        })();
    </script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
<script>
    if (localStorage.getItem('sahaj_cream_theme') === 'dark') {
        document.body.classList.add('dark-mode');
    }
</script>
<div class="d-flex flex-column flex-md-row">
    <?php include __DIR__ . '/sidebar.php'; ?>
    <div class="main-content">
        <div class="top-navbar d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h4 class="mb-0 fw-bold text-dark" style="letter-spacing:-0.02em;"><?= htmlspecialchars($pageTitle ?? 'Dashboard') ?></h4>
                <small class="text-muted fw-medium"><i class="bi bi-stars" style="color:var(--accent-gold);"></i> <?= htmlspecialchars($siteTitle) ?> • Cream Light &amp; Dark UI</small>
            </div>
            <div class="d-flex align-items-center gap-2 gap-sm-3 flex-wrap">
                <button type="button" id="creamThemeToggle" class="theme-toggle-btn" title="Switch Cream Light / Dark Theme">
                    <i class="bi bi-moon-stars-fill" id="themeIcon"></i>
                    <span id="themeLabel">Dark</span>
                </button>
                <span class="badge rounded-pill px-3 py-2" style="<?= $badgeStyle ?>">
                    <i class="bi bi-shield-fill-check me-1"></i><?= htmlspecialchars($role) ?>
                </span>
                <div class="d-none d-sm-flex align-items-center gap-2 px-3 py-1 rounded-pill border" style="background:var(--surface-input);border-color:var(--border-cream)!important;">
                    <div class="rounded-circle text-white d-flex align-items-center justify-content-center fw-bold" style="width:28px;height:28px;font-size:12px;background:linear-gradient(135deg,var(--accent-primary),var(--accent-gold));">
                        <?= strtoupper(substr($_SESSION['full_name'], 0, 1)) ?>
                    </div>
                    <span class="fw-semibold small"><?= htmlspecialchars($_SESSION['full_name']) ?></span>
                </div>
                <a href="logout.php" class="btn btn-outline-danger btn-sm px-3"><i class="bi bi-power me-1"></i>Logout</a>
            </div>
        </div>
        <script>
            (function() {
                const btn = document.getElementById('creamThemeToggle');
                const icon = document.getElementById('themeIcon');
                const label = document.getElementById('themeLabel');

                function syncThemeUI() {
                    const isDark = document.body.classList.contains('dark-mode') || document.documentElement.getAttribute('data-theme') === 'dark';
                    if (isDark) {
                        icon.className = 'bi bi-sun-fill text-warning';
                        label.textContent = 'Cream Light';
                    } else {
                        icon.className = 'bi bi-moon-stars-fill';
                        label.textContent = 'Cream Dark';
                    }
                }

                syncThemeUI();

                btn.addEventListener('click', function() {
                    const isDark = document.body.classList.toggle('dark-mode');
                    document.documentElement.setAttribute('data-theme', isDark ? 'dark' : 'light');
                    localStorage.setItem('sahaj_cream_theme', isDark ? 'dark' : 'light');
                    syncThemeUI();
                });
            })();
        </script>