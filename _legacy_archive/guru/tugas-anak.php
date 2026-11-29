<?php
session_start();
include "../koneksi.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'guru') {
    header("Location: ../login.php");
    exit();
}

$id_guru = $_SESSION['id_guru'];
$username = $_SESSION['username'];

// ==========================
// DATA GURU
// ==========================
$guru = $conn->query("SELECT * FROM guru WHERE id_guru='$id_guru'")->fetch_assoc();
$nama_guru = $guru['nama'] ?? 'Guru';
$profile_picture = $guru['foto'] ?? 'default-avatar.jpg';
$user_role = 'Guru';

// Update status otomatis
$conn->query("UPDATE tugas SET status='selesai' WHERE deadline < NOW()");

// Query untuk mengambil tugas
$query = $conn->query("
    SELECT DISTINCT
        t.*,
        k.nama_kelas,
        g.nama AS nama_guru
    FROM tugas t
    JOIN kelas k ON t.id_kelas = k.id_kelas
    JOIN guru g ON t.id_guru = g.id_guru
    JOIN kelas_guru kg ON k.id_kelas = kg.id_kelas
    WHERE kg.id_guru = '$id_guru'
    ORDER BY t.deadline DESC
");

$totalTugas = $query->num_rows;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tugas Anak</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.0/dist/css/bootstrap.min.css">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.0/dist/js/bootstrap.bundle.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <style>
    :root {
        --primary: #10b981;           /* Green from login.php */
        --primary-dark: #059669;      /* Dark Green from login.php */
        --primary-light: #a7f3d0;     /* Light Green */
        --secondary: #fbbf24;         /* Yellow from login.php */
        --accent: #f59e0b;            /* Darker yellow for button hover */
        --light: #f6f5f7;             /* Light background from login.php */
        --dark: #333;                 /* Dark text from login.php */
        --gray: #64748b;
        --shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        --shadow-lg: 0 10px 15px rgba(0, 0, 0, 0.1);
        --radius: 12px;
        --transition: all 0.3s ease;
    }

    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    body {
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        background: #f8fafc;
        min-height: 100vh;
        color: var(--dark);
        overflow-x: hidden;
        display: flex;
    }

    /* SIDEBAR STYLES - GREEN THEME */
    .sidebar {
        width: 260px;
        background: var(--primary);
        box-shadow: var(--shadow);
        border-right: 3px solid var(--primary-dark);
        min-height: 100vh;
        display: flex;
        flex-direction: column;
        transition: var(--transition);
        z-index: 1000;
    }

    .sidebar-header {
        padding: 20px;
        border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .sidebar-brand {
        font-weight: 700;
        font-size: 1.3rem;
        color: white;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .sidebar-brand i {
        font-size: 1.5rem;
    }

    .sidebar-nav {
        flex: 1;
        padding: 15px 0;
        overflow-y: auto;
    }

    .sidebar-nav ul {
        list-style: none;
        padding: 0;
        margin: 0;
    }

    .sidebar-nav .nav-item {
        margin-bottom: 5px;
    }

    .sidebar-nav .nav-link {
        color: rgba(255, 255, 255, 0.9);
        font-weight: 500;
        transition: var(--transition);
        border-radius: 6px;
        padding: 12px 20px;
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 0.9rem;
        text-decoration: none;
    }

    .sidebar-nav .nav-link:hover, .sidebar-nav .nav-link.active {
        color: white;
        background: var(--primary-dark);
        transform: translateX(5px);
    }

    .sidebar-nav .nav-link.logout {
        background: #ef4444;
        border: none;
        font-size: 0.9rem;
    }

    .sidebar-nav .nav-link.logout:hover {
        background: #dc2626;
    }

    .sidebar-user {
        padding: 15px 20px;
        border-top: 1px solid rgba(255, 255, 255, 0.1);
        background: rgba(255, 255, 255, 0.1);
    }

    .user-info {
        display: flex;
        align-items: center;
        gap: 10px;
        color: white;
    }

    .profile-picture {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        object-fit: cover;
        border: 2px solid white;
    }

    .user-details {
        display: flex;
        flex-direction: column;
    }

    .user-name {
        font-weight: 600;
        font-size: 0.9rem;
    }

    .user-role {
        font-size: 0.75rem;
        opacity: 0.9;
    }

    /* MAIN CONTENT */
    .main-content {
        flex: 1;
        display: flex;
        flex-direction: column;
        overflow-x: hidden;
    }

    /* TOP BAR FOR MOBILE */
    .top-bar {
        background: var(--primary);
        box-shadow: var(--shadow);
        padding: 12px 20px;
        display: none;
        align-items: center;
        justify-content: space-between;
        border-bottom: 3px solid var(--primary-dark);
    }

    .top-bar-brand {
        font-weight: 700;
        font-size: 1.3rem;
        color: white;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .top-bar-brand i {
        font-size: 1.5rem;
    }

    .menu-toggle {
        background: none;
        border: none;
        color: white;
        font-size: 1.3rem;
        cursor: pointer;
    }

    /* CONTENT STYLES */
    .content {
        padding: 25px;
        max-width: 1400px;
        margin: 0 auto;
        width: 100%;
    }

    .page-header {
        background: white;
        border-radius: var(--radius);
        padding: 25px;
        margin-bottom: 30px;
        box-shadow: var(--shadow);
        border-left: 5px solid var(--primary);
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 15px;
    }

    .page-title {
        color: var(--primary);
        margin-bottom: 0;
        font-weight: 700;
        font-size: 1.8rem;
    }

    .page-description {
        color: var(--gray);
        margin-bottom: 0;
        font-size: 1.1rem;
    }

    /* FILTER CONTAINER */
    .filter-container {
        background: white;
        border-radius: var(--radius);
        padding: 20px;
        box-shadow: var(--shadow);
        margin-bottom: 30px;
    }

    .filter-form {
        display: flex;
        gap: 15px;
        align-items: end;
        flex-wrap: wrap;
    }

    .filter-group {
        flex: 1;
        min-width: 200px;
    }

    .filter-label {
        font-weight: 600;
        color: var(--dark);
        margin-bottom: 8px;
        display: block;
        font-size: 0.9rem;
    }

    .filter-select {
        padding: 12px 16px;
        border: 2px solid #e2e8f0;
        border-radius: var(--radius);
        font-size: 0.95rem;
        transition: var(--transition);
        width: 100%;
        background-color: white;
        cursor: pointer;
    }

    .filter-select:focus {
        outline: none;
        border-color: var(--primary);
        box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1);
    }

    .btn-filter {
        background: var(--secondary);
        border: none;
        color: #333;
        padding: 12px 20px;
        border-radius: var(--radius);
        font-weight: 600;
        transition: var(--transition);
        display: flex;
        align-items: center;
        gap: 8px;
        white-space: nowrap;
        cursor: pointer;
        height: fit-content;
    }

    .btn-filter:hover {
        background: var(--accent);
        color: #333;
        transform: translateY(-1px);
    }

    /* TABLE STYLES */
    .table-container {
        background: white;
        border-radius: var(--radius);
        padding: 25px;
        box-shadow: var(--shadow);
        margin-bottom: 30px;
    }

    .table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 0;
    }

    .table th {
        background: var(--primary);
        color: white;
        font-weight: 600;
        padding: 15px;
        text-align: left;
        border: none;
    }

    .table td {
        padding: 15px;
        border-bottom: 1px solid #e2e8f0;
        vertical-align: middle;
    }

    .table tbody tr {
        transition: var(--transition);
    }

    .table tbody tr:hover {
        background: #f8fafc;
        transform: translateY(-1px);
        box-shadow: var(--shadow);
    }

    /* TUGAS STYLES */
    .tugas-title {
        color: var(--dark);
        font-weight: 600;
        font-size: 0.95rem;
        margin-bottom: 5px;
    }

    .tugas-desc {
        color: var(--gray);
        font-size: 0.85rem;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    .date-info {
        color: var(--dark);
        font-size: 0.9rem;
        font-weight: 500;
    }

    .time-info {
        color: var(--gray);
        font-size: 0.85rem;
        margin-top: 3px;
    }

    /* STATUS BADGES */
    .status-badge {
        padding: 6px 12px;
        border-radius: 20px;
        font-size: 0.8rem;
        font-weight: 600;
        display: inline-block;
        min-width: 100px;
        text-align: center;
    }

    .status-selesai {
        background: #fee2e2;
        color: #dc2626;
        border: 1px solid #fecaca;
    }

    .status-berlangsung {
        background: #dcfce7;
        color: #16a34a;
        border: 1px solid #bbf7d0;
    }

    .btn-action {
        padding: 8px 16px;
        border-radius: 6px;
        font-size: 0.85rem;
        font-weight: 500;
        text-decoration: none;
        transition: var(--transition);
        display: inline-flex;
        align-items: center;
        gap: 5px;
        border: none;
        cursor: pointer;
    }

    .btn-edit {
        background: var(--primary);
        color: white;
    }

    .btn-edit:hover {
        background: var(--primary-dark);
        color: white;
        transform: translateY(-1px);
    }

    .btn-delete {
        background: #ef4444;
        color: white;
    }

    .btn-delete:hover {
        background: #dc2626;
        color: white;
        transform: translateY(-1px);
    }

    .btn-add {
        background: var(--secondary);
        border: none;
        color: #333;
        padding: 12px 24px;
        border-radius: var(--radius);
        font-weight: 600;
        transition: var(--transition);
        display: flex;
        align-items: center;
        gap: 8px;
        text-decoration: none;
    }

    .btn-add:hover {
        background: var(--accent);
        color: #333;
        transform: translateY(-1px);
        box-shadow: var(--shadow-lg);
    }

    .empty-state {
        text-align: center;
        padding: 40px 20px;
        color: var(--gray);
    }

    .empty-state i {
        font-size: 3rem;
        margin-bottom: 15px;
        color: var(--primary-light);
    }

    .empty-state h4 {
        color: var(--dark);
        margin-bottom: 10px;
    }

    .empty-state p {
        font-size: 0.95rem;
        margin-bottom: 20px;
    }

    /* ACTION BUTTONS CONTAINER */
    .action-buttons {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
        justify-content: flex-start;
    }

    /* MOBILE NAVIGATION */
    .mobile-nav {
        position: fixed;
        bottom: 0;
        left: 0;
        right: 0;
        background: white;
        box-shadow: 0 -4px 12px rgba(0, 0, 0, 0.1);
        display: flex;
        justify-content: space-around;
        padding: 12px 0;
        z-index: 1000;
        display: none;
        border-top: 1px solid #e2e8f0;
    }

    .mobile-nav-item {
        display: flex;
        flex-direction: column;
        align-items: center;
        padding: 8px 12px;
        color: var(--gray);
        text-decoration: none;
        font-size: 0.8rem;
        transition: var(--transition);
        border-radius: 10px;
    }

    .mobile-nav-item.active, .mobile-nav-item:hover {
        color: var(--primary);
        background: rgba(16, 185, 129, 0.1);
    }

    .mobile-nav-item i {
        font-size: 1.3rem;
        margin-bottom: 4px;
    }

    /* URGENT DEADLINE */
    .urgent {
        color: #dc2626;
        font-weight: 600;
        animation: pulse 2s infinite;
    }

    @keyframes pulse {
        0% { opacity: 1; }
        50% { opacity: 0.7; }
        100% { opacity: 1; }
    }

    /* RESPONSIVE STYLES */
    @media (max-width: 992px) {
        .sidebar {
            position: fixed;
            left: -260px;
            top: 0;
            height: 100vh;
            z-index: 1001;
        }

        .sidebar.active {
            left: 0;
        }

        .top-bar {
            display: flex;
        }

        .content {
            padding: 20px;
            padding-bottom: 90px;
        }
    }

    @media (max-width: 768px) {
        .content {
            padding: 15px;
            padding-bottom: 80px;
        }

        .page-header {
            padding: 20px;
            margin-bottom: 25px;
            flex-direction: column;
            gap: 15px;
            align-items: flex-start;
        }

        .page-title {
            font-size: 1.5rem;
        }

        .filter-container {
            padding: 15px;
        }

        .filter-form {
            flex-direction: column;
        }

        .filter-group {
            min-width: 100%;
        }

        .btn-filter {
            width: 100%;
            justify-content: center;
        }

        .table-container {
            padding: 20px;
        }

        .table {
            font-size: 0.9rem;
        }

        .table th, .table td {
            padding: 10px 8px;
        }

        .mobile-nav {
            display: flex;
        }

        /* Hide description on mobile */
        .tugas-desc {
            display: none;
        }

        .date-column {
            display: none;
        }

        .action-buttons {
            justify-content: center;
            flex-direction: column;
            gap: 5px;
        }

        .btn-action {
            width: 100%;
            justify-content: center;
        }
    }

    @media (max-width: 480px) {
        .content {
            padding: 15px;
            padding-bottom: 70px;
        }

        .page-header {
            padding: 18px;
        }

        .table-container {
            padding: 15px;
        }

        .table {
            font-size: 0.85rem;
        }

        .btn-action {
            padding: 6px 10px;
            font-size: 0.8rem;
        }

        .status-badge {
            min-width: 80px;
            padding: 4px 8px;
            font-size: 0.75rem;
        }
    }

    /* ANIMATIONS */
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(25px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .table-container, .filter-container {
        animation: fadeIn 0.6s ease forwards;
    }

    /* OVERLAY FOR SIDEBAR */
    .sidebar-overlay {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.5);
        z-index: 1000;
        display: none;
    }

    .sidebar-overlay.active {
        display: block;
    }
    </style>
</head>
<body>

<!-- Sidebar Overlay -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<!-- Sidebar -->
<div class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <div class="sidebar-brand">
            <i class="fas fa-chalkboard-teacher"></i>
            <span>Dashboard Guru</span>
        </div>
    </div>
    
    <nav class="sidebar-nav">
        <ul>
            <li class="nav-item">
                <a class="nav-link" href="dashboard.php">
                    <i class="fas fa-home"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="kelas-guru.php">
                    <i class="fas fa-school"></i>
                    <span>Kelas Saya</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link active" href="tugas-anak.php">
                    <i class="fas fa-tasks"></i>
                    <span>Tugas Anak</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="penilaian.php">
                    <i class="fas fa-clipboard-check"></i>
                    <span>Penilaian</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="laporan-guru.php">
                    <i class="fas fa-file-alt"></i>
                    <span>Laporan</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="pengaturan.php">
                    <i class="fas fa-cog"></i>
                    <span>Pengaturan</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link logout" href="../logout.php">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </li>
        </ul>
    </nav>
    
    <div class="sidebar-user">
        <div class="user-info">
            <img src="../assets/img/<?= $profile_picture ?>" alt="Profile" class="profile-picture" onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNDAiIGhlaWdodD0iNDAiIHZpZXdCb3g9IjAgMCA0MCA0MCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj4KPGNpcmNsZSBjeD0iMjAiIGN5PSIyMCIgcj0iMjAiIGZpbGw9IiMxMGI5ODEiLz4KPHBhdGggZD0iTTIwIDIyQzIzLjMxMzcgMjIgMjYgMTkuMzEzNyAyNiAxNkMyNiAxMi42ODYzIDIzLjMxMzcgMTAgMjAgMTBDMTYuNjg2MyAxMCAxNCAxMi42ODYzIDE0IDE2QzE0IDE5LjMxMzcgMTYuNjg2MyAyMiAyMCAyMloiIGZpbGw9IndoaXRlIi8+CjxwYXRoIGQ9Ik0yOCAzMEMyOCAyNy43OTAyIDI2LjIwOTggMjYgMjQgMjZIMTZDMTMuNzkwMiAyNiAxMiAyNy43OTAyIDEyIDMwVjMxQzEyIDMxLjU1MjMgMTIuNDQ3NyAzMiAxMyAzMkgyN0MyNy41NTIzIDMyIDI4IDM1LjU1MjMgMjggMzFWMzBaIiBmaWxsPSJ3aGl0ZSIvPgo8L3N2Zz4K'">
            <div class="user-details">
                <div class="user-name"><?= htmlspecialchars($nama_guru) ?></div>
                <div class="user-role"><?= htmlspecialchars($user_role) ?></div>
            </div>
        </div>
    </div>
</div>

<!-- Main Content -->
<div class="main-content">
    <!-- Top Bar for Mobile -->
    <div class="top-bar">
        <div class="top-bar-brand">
            <i class="fas fa-tasks"></i>
            <span>Tugas Anak</span>
        </div>
        <button class="menu-toggle" id="menuToggle">
            <i class="fas fa-bars"></i>
        </button>
    </div>

    <div class="content">
        <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-triangle me-2"></i>
                <?= htmlspecialchars($_GET['error']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i>
                <?= htmlspecialchars($_GET['success']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        <!-- Page Header -->
        <div class="page-header">
            <div>
                <h1 class="page-title">Tugas Anak</h1>
                <p class="page-description">Kelola dan pantau tugas yang diberikan kepada anak</p>
            </div>
            <a href="tugas-add.php" class="btn-add">
                <i class="fas fa-plus-circle"></i>
                Tambah Tugas
            </a>
        </div>

        <!-- Optional: Filter Container -->
        <div class="filter-container">
            <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 15px;">
                <div>
                    <h4 style="color: var(--primary); margin-bottom: 5px;">Ringkasan</h4>
                    <p style="color: var(--gray); font-size: 0.95rem; margin-bottom: 0;">
                        Total <strong><?= $totalTugas ?></strong> tugas ditemukan
                        <?php 
                        // Hitung tugas yang masih berlangsung
                        $berlangsung = $conn->query("SELECT COUNT(*) as total FROM tugas WHERE id_guru='$id_guru' AND status != 'selesai'")->fetch_assoc()['total'];
                        ?>
                        • <span style="color: #16a34a;"><?= $berlangsung ?> sedang berlangsung</span>
                        • <span style="color: #dc2626;"><?= $totalTugas - $berlangsung ?> selesai</span>
                    </p>
                </div>
            </div>
        </div>

        <!-- Table Container -->
        <div class="table-container">
            <?php if ($totalTugas == 0): ?>
                <div class="empty-state">
                    <i class="fas fa-tasks"></i>
                    <h4>Belum ada tugas</h4>
                    <p>Anda belum membuat tugas apa pun. Mulailah dengan menambahkan tugas pertama Anda.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Judul Tugas</th>
                                <th>Kelas</th>
                                <th class="date-column">Deadline</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $no = 1;
                            while($t = $query->fetch_assoc()): 
                                // Cek jika deadline kurang dari 2 hari
                                $deadline = strtotime($t['deadline']);
                                $now = time();
                                $diff = $deadline - $now;
                                $daysLeft = floor($diff / (60 * 60 * 24));
                                $isUrgent = $daysLeft >= 0 && $daysLeft <= 2 && $t['status'] != 'selesai';
                            ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td>
                                    <div class="tugas-title">
                                        <?= htmlspecialchars($t['judul']) ?>
                                    </div>
                                    <div class="tugas-desc">
                                        <?= htmlspecialchars(substr($t['deskripsi'] ?? 'Tidak ada deskripsi', 0, 80)) ?>...
                                    </div>
                                </td>
                                <td>
                                    <?php if ($t['nama_kelas']): ?>
                                        <span class="kelas-badge">
                                            <?= htmlspecialchars($t['nama_kelas']) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="date-column">
                                    <div class="date-info <?= $isUrgent ? 'urgent' : '' ?>">
                                        <?= date('d/m/Y', strtotime($t['deadline'])) ?>
                                    </div>
                                    <div class="time-info">
                                        <?= date('H:i', strtotime($t['deadline'])) ?>
                                        <?php if ($isUrgent && $t['status'] != 'selesai'): ?>
                                            <br><small style="color: #dc2626; font-weight: 500;">
                                                <?= $daysLeft == 0 ? 'Hari ini' : ($daysLeft . ' hari lagi') ?>
                                            </small>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($t['status'] == 'selesai'): ?>
                                        <span class="status-badge status-selesai">
                                            Selesai
                                        </span>
                                    <?php else: ?>
                                        <span class="status-badge status-berlangsung">
                                            Berlangsung
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="tugas-edit.php?id=<?= $t['id_tugas'] ?>" 
                                           class="btn-action btn-edit">
                                            <i class="fas fa-edit"></i> Edit
                                        </a>
                                        <button 
                                                class="btn btn-danger btn-sm"
                                                data-bs-toggle="modal"
                                                data-bs-target="#modalHapus"
                                                data-id="<?= $t['id_tugas'] ?>"
                                        >
                                                <i class="fas fa-trash"></i> Hapus
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Mobile Navigation -->
<div class="mobile-nav">
    <a href="tugas-anak.php" class="mobile-nav-item active">
        <i class="fas fa-tasks"></i>
        <span>Tugas</span>
    </a>
    <a href="penilaian.php" class="mobile-nav-item">
        <i class="fas fa-clipboard-check"></i>
        <span>Nilai</span>
    </a>
    <a href="laporan-guru.php" class="mobile-nav-item">
        <i class="fas fa-file-alt"></i>
        <span>Laporan</span>
    </a>
    <a href="pengaturan.php" class="mobile-nav-item">
        <i class="fas fa-cog"></i>
        <span>Pengaturan</span>
    </a>
</div>

<!-- Modal Konfirmasi Hapus -->
<div class="modal fade" id="modalHapus" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">

      <div class="modal-header bg-danger text-white">
        <h5 class="modal-title">
          <i class="fas fa-exclamation-triangle"></i> Konfirmasi Hapus
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>

      <div class="modal-body text-center">
        <p class="fs-5">Yakin ingin menghapus data ini?</p>
        <p class="text-muted">Data yang sudah dihapus tidak bisa dikembalikan.</p>
      </div>

      <div class="modal-footer justify-content-center">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
          Batal
        </button>
        <a href="#" id="btnHapus" class="btn btn-danger">
          Ya, Hapus
        </a>
      </div>

    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Sidebar toggle functionality
    const menuToggle = document.getElementById('menuToggle');
    const sidebar = document.getElementById('sidebar');
    const sidebarOverlay = document.getElementById('sidebarOverlay');
    
    menuToggle.addEventListener('click', () => {
        sidebar.classList.toggle('active');
        sidebarOverlay.classList.toggle('active');
    });
    
    sidebarOverlay.addEventListener('click', () => {
        sidebar.classList.remove('active');
        sidebarOverlay.classList.remove('active');
    });

    // Table row hover effects
    const tableRows = document.querySelectorAll('.table tbody tr');
    tableRows.forEach(row => {
        row.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-1px)';
            this.style.boxShadow = '0 4px 6px rgba(0, 0, 0, 0.1)';
        });
        
        row.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
            this.style.boxShadow = 'none';
        });
    });

    // Active nav link highlighting
    const currentPage = window.location.pathname.split('/').pop();
    const navLinks = document.querySelectorAll('.sidebar-nav .nav-link');
    
    navLinks.forEach(link => {
        if (link.getAttribute('href') === currentPage) {
            link.classList.add('active');
        }
    });

    // Confirmation for delete
    const deleteButtons = document.querySelectorAll('.btn-delete');
    deleteButtons.forEach(button => {
        button.addEventListener('click', (e) => {
            if (!confirm('Apakah Anda yakin ingin menghapus tugas ini?')) {
                e.preventDefault();
            }
        });
    });

    // Highlight urgent deadlines
    function checkUrgentDeadlines() {
        const urgentCells = document.querySelectorAll('.urgent');
        urgentCells.forEach(cell => {
            if (!cell.classList.contains('blink')) {
                cell.classList.add('blink');
            }
        });
    }

    // Check every minute
    setInterval(checkUrgentDeadlines, 60000);
    checkUrgentDeadlines(); // Initial check
    const modalHapus = document.getElementById('modalHapus');
    modalHapus.addEventListener('show.bs.modal', function (event) {
        const button = event.relatedTarget;
        const id = button.getAttribute('data-id');

        const btnHapus = document.getElementById('btnHapus');
        btnHapus.href = 'tugas-delete.php?id=' + id;
    });
</script>

</body>
</html>