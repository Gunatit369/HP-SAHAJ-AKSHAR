<?php $current = basename($_SERVER['PHP_SELF']); ?>
<div class="sidebar p-3 d-flex flex-column">
    <div class="brand-box">
        <div class="brand-icon"><i class="bi bi-flame"></i></div>
        <div>
            <div class="fw-bold text-white" style="font-size:0.95rem; letter-spacing:0.02em;"><?= htmlspecialchars($siteTitle) ?></div>
            <div class="text-secondary" style="font-size:0.72rem;">Sahaj Akshar Portal</div>
        </div>
    </div>

    <ul class="nav flex-column mb-auto">
        <li class="nav-item">
            <a href="index.php" class="nav-link <?= $current === 'index.php' ? 'active' : '' ?>">
                <i class="bi bi-speedometer2"></i>
                <?= $_SESSION['role'] === 'OWNER' ? 'Owner Dashboard' : ($_SESSION['role'] === 'ADMIN' ? 'Admin Dashboard' : 'User Dashboard') ?>
            </a>
        </li>

        <?php if ($_SESSION['role'] === 'OWNER'): ?>
            <li class="nav-item mt-2"><small class="text-uppercase text-secondary px-3 fw-bold" style="font-size:11px;">Owner Controls</small></li>
            <li class="nav-item">
                <a href="roles.php" class="nav-link <?= $current === 'roles.php' ? 'active' : '' ?>">
                    <i class="bi bi-shield-lock text-danger"></i> Role Permissions
                </a>
            </li>
            <li class="nav-item">
                <a href="accounts.php" class="nav-link <?= $current === 'accounts.php' ? 'active' : '' ?>">
                    <i class="bi bi-person-badge"></i> Admins &amp; Users
                </a>
            </li>
        <?php endif; ?>

        <?php if (in_array($_SESSION['role'], ['OWNER', 'ADMIN'])): ?>
            <li class="nav-item mt-2"><small class="text-uppercase text-secondary px-3 fw-bold" style="font-size:11px;">Management</small></li>

            <?php if (hasPermission($pdo, 'manage_yuvak')): ?>
            <li class="nav-item">
                <a href="yuvak_profile.php" class="nav-link <?= $current === 'yuvak_profile.php' ? 'active' : '' ?>">
                    <i class="bi bi-person-vcard"></i> Yuvak Profile
                </a>
            </li>
            <li class="nav-item">
                <a href="yuvak.php" class="nav-link <?= $current === 'yuvak.php' ? 'active' : '' ?>">
                    <i class="bi bi-people"></i> Yuvak Management
                </a>
            </li>
            <?php endif; ?>

            <?php if (hasPermission($pdo, 'mark_attendance')): ?>
            <li class="nav-item">
                <a href="attendance.php" class="nav-link <?= $current === 'attendance.php' ? 'active' : '' ?>">
                    <i class="bi bi-calendar-check"></i> Attendance
                </a>
            </li>
            <?php endif; ?>

            <?php if (hasPermission($pdo, 'manage_events')): ?>
            <li class="nav-item">
                <a href="events.php" class="nav-link <?= $current === 'events.php' ? 'active' : '' ?>">
                    <i class="bi bi-calendar-event"></i> Events
                </a>
            </li>
            <?php endif; ?>

            <?php if (hasPermission($pdo, 'group_message')): ?>
            <li class="nav-item">
                <a href="messages.php" class="nav-link <?= $current === 'messages.php' ? 'active' : '' ?>">
                    <i class="bi bi-chat-dots"></i> Group Message
                </a>
            </li>
            <?php endif; ?>

            <?php if (hasPermission($pdo, 'view_reports')): ?>
            <li class="nav-item">
                <a href="reports.php" class="nav-link <?= $current === 'reports.php' ? 'active' : '' ?>">
                    <i class="bi bi-bar-chart-line"></i> Reports
                </a>
            </li>
            <?php endif; ?>
        <?php endif; ?>

        <?php if ($_SESSION['role'] === 'OWNER'): ?>
            <li class="nav-item mt-2">
                <a href="settings.php" class="nav-link <?= $current === 'settings.php' ? 'active' : '' ?>">
                    <i class="bi bi-gear"></i> Settings
                </a>
            </li>
        <?php endif; ?>

        <?php if ($_SESSION['role'] === 'USER'): ?>
            <li class="nav-item mt-2"><small class="text-uppercase text-secondary px-3 fw-bold" style="font-size:11px;">My Portal</small></li>
            <?php if (hasPermission($pdo, 'my_profile')): ?>
                <li class="nav-item"><a href="user_portal.php?tab=profile" class="nav-link"><i class="bi bi-person-circle"></i> My Profile</a></li>
            <?php endif; ?>
            <?php if (hasPermission($pdo, 'my_attendance')): ?>
                <li class="nav-item"><a href="user_portal.php?tab=attendance" class="nav-link"><i class="bi bi-check2-square"></i> My Attendance</a></li>
            <?php endif; ?>
            <?php if (hasPermission($pdo, 'my_events')): ?>
                <li class="nav-item"><a href="user_portal.php?tab=events" class="nav-link"><i class="bi bi-calendar2-week"></i> My Events</a></li>
            <?php endif; ?>
            <?php if (hasPermission($pdo, 'my_report')): ?>
                <li class="nav-item"><a href="user_portal.php?tab=report" class="nav-link"><i class="bi bi-file-earmark-bar-graph"></i> My Report</a></li>
            <?php endif; ?>
        <?php endif; ?>
    </ul>
</div>