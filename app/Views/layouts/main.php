<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($pageTitle ?? 'Dashboard') ?> — SPK PAUDQU Nurul Yaqin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>">
</head>
<body class="main-body">

<!-- Sidebar Overlay (mobile) -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<!-- ── SIDEBAR ─────────────────────────────────────────────── -->
<aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <img src="<?= base_url('assets/img/logo.png') ?>" alt="Logo" class="sidebar-logo"
             onerror="this.style.display='none'">
        <div class="sidebar-brand">
            <span class="sidebar-brand-name">SPK PAUDQU</span>
            <span class="sidebar-brand-sub">Nurul Yaqin</span>
        </div>
    </div>

    <nav class="sidebar-nav">
        <ul>
            <?php $role = session('user_role'); ?>

            <?php if ($role === 'admin'): ?>
            <li><a href="<?= base_url('admin/dashboard') ?>" class="nav-link <?= (current_url() === base_url('admin/dashboard')) ? 'active' : '' ?>">
                <i class="fas fa-tachometer-alt"></i><span>Dashboard</span></a></li>
            <?php elseif ($role === 'guru'): ?>
            <li><a href="<?= base_url('guru/dashboard') ?>" class="nav-link <?= (current_url() === base_url('guru/dashboard')) ? 'active' : '' ?>">
                <i class="fas fa-tachometer-alt"></i><span>Dashboard</span></a></li>
            <?php elseif ($role === 'orangtua'): ?>
            <li><a href="<?= base_url('orangtua/dashboard') ?>" class="nav-link <?= (current_url() === base_url('orangtua/dashboard')) ? 'active' : '' ?>">
                <i class="fas fa-tachometer-alt"></i><span>Dashboard</span></a></li>
            <?php endif; ?>
        </ul>
    </nav>

    <div class="sidebar-footer">
        <div class="sidebar-user">
            <div class="sidebar-user-avatar">
                <?php $foto = session('user_foto'); ?>
                <?php if ($foto): ?>
                <img src="<?= base_url('assets/img/' . esc($foto)) ?>" alt="Foto">
                <?php else: ?>
                <i class="fas fa-user-circle"></i>
                <?php endif; ?>
            </div>
            <div class="sidebar-user-info">
                <span class="sidebar-user-name"><?= esc(session('user_nama')) ?></span>
                <span class="sidebar-user-role"><?= esc(ucfirst(session('user_role'))) ?></span>
            </div>
        </div>

        <!-- Logout via POST Form + CSRF -->
        <form action="<?= base_url('logout') ?>" method="POST" id="logoutForm">
            <?= csrf_field() ?>
            <button type="submit" class="btn-logout">
                <i class="fas fa-sign-out-alt"></i><span>Logout</span>
            </button>
        </form>
    </div>
</aside>

<!-- ── MAIN CONTENT ─────────────────────────────────────────── -->
<main class="main-content">
    <!-- Topbar -->
    <header class="topbar">
        <button class="topbar-toggle" id="sidebarToggle" aria-label="Toggle sidebar">
            <i class="fas fa-bars"></i>
        </button>
        <div class="topbar-title"><?= esc($pageTitle ?? 'Dashboard') ?></div>
        <div class="topbar-right">
            <span class="topbar-greeting">Halo, <strong><?= esc(session('user_nama')) ?></strong></span>
        </div>
    </header>

    <!-- Flash Messages -->
    <div class="content-area">
        <?php if (session()->has('success')): ?>
        <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= esc(session('success')) ?></div>
        <?php endif; ?>
        <?php if (session()->has('error')): ?>
        <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= esc(session('error')) ?></div>
        <?php endif; ?>
        <?php if (session()->has('warning')): ?>
        <div class="alert alert-warning"><i class="fas fa-exclamation-triangle"></i> <?= esc(session('warning')) ?></div>
        <?php endif; ?>

        <?= $this->renderSection('content') ?>
    </div>
</main>

<script src="<?= base_url('assets/js/app.js') ?>"></script>
</body>
</html>
