<?php

require_once __DIR__ . '/../config/app.php';

// Page configuration
$pageTitle = $pageTitle ?? 'Operations overview';
$activePage = $activePage ?? '';

// Current user information
$user = current_user();
$isAdmin = ($user['role'] ?? '') === 'Administrator';

// Determine the correct path prefix
$rootPrefix = (
    strpos($_SERVER['SCRIPT_NAME'], '/trains/') !== false ||
    strpos($_SERVER['SCRIPT_NAME'], '/stations/') !== false ||
    strpos($_SERVER['SCRIPT_NAME'], '/routes/') !== false ||
    strpos($_SERVER['SCRIPT_NAME'], '/schedules/') !== false ||
    strpos($_SERVER['SCRIPT_NAME'], '/tracking/') !== false ||
    strpos($_SERVER['SCRIPT_NAME'], '/signals/') !== false ||
    strpos($_SERVER['SCRIPT_NAME'], '/crews/') !== false ||
    strpos($_SERVER['SCRIPT_NAME'], '/maintenance/') !== false ||
    strpos($_SERVER['SCRIPT_NAME'], '/assets_infra/') !== false ||
    strpos($_SERVER['SCRIPT_NAME'], '/assets/') !== false ||
    strpos($_SERVER['SCRIPT_NAME'], '/logs/') !== false ||
    strpos($_SERVER['SCRIPT_NAME'], '/reports/') !== false ||
    strpos($_SERVER['SCRIPT_NAME'], '/users/') !== false ||
    strpos($_SERVER['SCRIPT_NAME'], '/gis/') !== false ||
    strpos($_SERVER['SCRIPT_NAME'], '/analytics/') !== false
) ? '../' : '';

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title><?= e($pageTitle) ?> | RAILCONTROL</title>

    <link rel="stylesheet" href="<?= $rootPrefix ?>assets/css/style.css">
    <?php foreach (($extraStyles ?? []) as $href): ?>
    <link rel="stylesheet" href="<?= (str_starts_with($href, 'http') ? e($href) : $rootPrefix . e($href)) ?>">
    <?php endforeach; ?>
</head>

<body>

<div class="app-shell">

    <!-- Sidebar Navigation -->
    <aside class="sidebar" id="sidebar">

        <!-- Website Branding -->
        <a class="brand" href="<?= $rootPrefix ?>dashboard.php">
            <span class="brand-mark">R</span>

            <span>
                RAIL<span class="brand-light">CONTROL</span>
                <small>OPERATIONS PLATFORM</small>
            </span>
        </a>

        <!-- Workspace -->
        <div class="nav-label">WORKSPACE</div>

        <a class="nav-link <?= $activePage === 'dashboard' ? 'active' : '' ?>"
           href="<?= $rootPrefix ?>dashboard.php">
            ▦ <span>Dashboard</span>
        </a>

        <!-- Railway Operations -->
        <div class="nav-label">RAILWAY OPERATIONS</div>

        <a class="nav-link <?= $activePage === 'trains' ? 'active' : '' ?>"
           href="<?= $rootPrefix ?>trains/index.php">
            🚆 <span>Train management</span>
        </a>

        <a class="nav-link <?= $activePage === 'stations' ? 'active' : '' ?>"
           href="<?= $rootPrefix ?>stations/index.php">
            ▤ <span>Stations</span>
        </a>

        <a class="nav-link <?= $activePage === 'routes' ? 'active' : '' ?>"
           href="<?= $rootPrefix ?>routes/index.php">
            ⌁ <span>Routes</span>
        </a>

        <a class="nav-link <?= $activePage === 'schedules' ? 'active' : '' ?>"
           href="<?= $rootPrefix ?>schedules/index.php">
            ▦ <span>Schedules</span>
        </a>

        <a class="nav-link <?= $activePage === 'tracking' ? 'active' : '' ?>"
           href="<?= $rootPrefix ?>tracking/index.php">
            ⌖ <span>Train tracking</span>
        </a>

        <a class="nav-link <?= $activePage === 'signals' ? 'active' : '' ?>"
           href="<?= $rootPrefix ?>signals/index.php">
            ◉ <span>Signal control</span>
        </a>

        <!-- Resources and Control -->
        <div class="nav-label">RESOURCES & CONTROL</div>

        <a class="nav-link <?= $activePage === 'crews' ? 'active' : '' ?>"
           href="<?= $rootPrefix ?>crews/index.php">
            ♙ <span>Crew management</span>
        </a>

        <a class="nav-link <?= $activePage === 'assets' ? 'active' : '' ?>"
           href="<?= $rootPrefix ?>assets/index.php">
            🏗 <span>Infrastructure assets</span>
        </a>

        <a class="nav-link <?= $activePage === 'maintenance' ? 'active' : '' ?>"
           href="<?= $rootPrefix ?>maintenance/index.php">
            ⚒ <span>Maintenance</span>
        </a>

        <!-- Defect Management -->
        <a class="nav-link <?= $activePage === 'defects' ? 'active' : '' ?>"
           href="<?= $rootPrefix ?>maintenance/defects_management.php">
            ⚠ <span>Defect Management</span>
        </a>

        <!-- Repair Dispatch and Sign-off -->
        <a class="nav-link <?= $activePage === 'repair_signoff' ? 'active' : '' ?>"
           href="<?= $rootPrefix ?>maintenance/defect_repair_signoff.php">
            ✓ <span>Repair Dispatch & Sign-off</span>
        </a>

        <!-- Dispatch Logs: Administrator Only -->
        <?php if ($isAdmin): ?>

            <a class="nav-link <?= $activePage === 'logs' ? 'active' : '' ?>"
               href="<?= $rootPrefix ?>logs/index.php">
                ≡ <span>Dispatch logs</span>
            </a>

        <?php endif; ?>

        <!-- Member 7: GIS Mapping -->
        <a class="nav-link <?= $activePage === 'gis' ? 'active' : '' ?>"
           href="<?= $rootPrefix ?>gis/index.php">
            🗺 <span>GIS Mapping & Work Zones</span>
        </a>

        <!-- Member 7: Maintenance Analytics -->
        <a class="nav-link <?= $activePage === 'analytics' ? 'active' : '' ?>"
           href="<?= $rootPrefix ?>analytics/index.php">
            📊 <span>Reports & Analytics</span>
        </a>

        <!-- Existing Reports -->
        <a class="nav-link <?= $activePage === 'reports' ? 'active' : '' ?>"
           href="<?= $rootPrefix ?>reports/index.php">
            ▥ <span>Reports</span>
        </a>

        <!-- Account Navigation -->
        <div class="nav-label" style="
            border-top: 1px solid rgba(255,255,255,.12);
            padding-top: 14px;
            margin-top: 12px;
        ">
            ACCOUNT
        </div>

        <!-- My Profile: All Staff -->
        <a class="nav-link <?= $activePage === 'profile' ? 'active' : '' ?>"
           href="<?= $rootPrefix ?>users/profile.php">
            ♙ <span>My profile</span>
        </a>

        <!-- User Management: Administrator Only -->
        <?php if ($isAdmin): ?>

            <a class="nav-link <?= $activePage === 'users' ? 'active' : '' ?>"
               href="<?= $rootPrefix ?>users/index.php">
                ♙ <span>User management</span>
            </a>

        <?php endif; ?>

        <!-- Sidebar Bottom -->
        <div class="sidebar-bottom">

            <div class="user-chip">

                <div class="avatar">
                    <?= e(strtoupper(substr($user['full_name'] ?? 'U', 0, 1))) ?>
                </div>

                <div>
                    <b><?= e($user['full_name'] ?? 'User') ?></b>
                    <small><?= e($user['role'] ?? '') ?></small>
                </div>

            </div>

            <a class="logout-link"
               href="<?= $rootPrefix ?>logout.php">
                Sign out ↗
            </a>

        </div>

    </aside>

    <!-- Main Content -->
    <main class="main-area">

        <!-- Top Navigation Bar -->
        <header class="topbar">

            <button class="menu-toggle"
                    onclick="document.getElementById('sidebar').classList.toggle('open')">
                ☰
            </button>

            <div>
                <span class="eyebrow">
                    RAILWAY CONTROL CENTRE
                </span>

                <h1><?= e($pageTitle) ?></h1>
            </div>

            <div class="topbar-right">

                <span class="system-live">
                    <i></i> SYSTEM ONLINE
                </span>

                <span class="top-user">
                    <?= e($user['full_name'] ?? '') ?>
                </span>

            </div>

        </header>

        <!-- Page Content Container -->
        <div class="content">
