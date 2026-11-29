<?php
session_start();
include "../koneksi.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

// Ambil data user berdasarkan role
$username = $_SESSION['username'];
$role = $_SESSION['role'];

if ($role == 'admin') {
    $user = $conn->query("SELECT * FROM admin WHERE username='$username'")->fetch_assoc();
    $profile_picture = $user['foto'] ?? 'foto';
    $nama = $user['nama'] ?? 'Admin';
    $user_role = 'Admin';
} elseif ($role == 'guru') {
    $user = $conn->query("SELECT * FROM guru WHERE username='$username'")->fetch_assoc();
    $profile_picture = $user['foto'] ?? 'foto';
    $nama = $user['nama'] ?? 'Guru';
    $user_role = 'Guru';
} elseif ($role == 'orang_tua') {
    $user = $conn->query("SELECT * FROM orang_tua WHERE username='$username'")->fetch_assoc();
    $profile_picture = $user['foto'] ?? 'foto';
    $nama = $user['nama'] ?? 'Orang tua';
    $user_role = 'Orang tua';
}

// Default jika tidak ada foto
$profile_picture = $profile_picture ?: 'default-avatar.jpg';

// FILTER TAHUN
$tahun = isset($_GET['tahun']) ? $_GET['tahun'] : date("Y");

// Ambil tahun yang tersedia
$tahunList = $conn->query("SELECT DISTINCT YEAR(tanggal_laporan) AS tahun FROM laporan ORDER BY tahun DESC");

// Query untuk laporan dengan filter tahun
if (empty($tahun)) {
    // Jika memilih "Semua Tahun", tampilkan semua laporan
    $query = "SELECT l.*, g.nama AS nama_guru, k.nama_kelas, a.nama_anak 
              FROM laporan l 
              LEFT JOIN guru g ON l.id_guru = g.id_guru 
              LEFT JOIN kelas k ON l.id_kelas = k.id_kelas 
              LEFT JOIN anak a ON l.id_anak = a.id_anak 
              ORDER BY l.tanggal_laporan DESC";
    $display_year = "Semua Tahun";
} else {
    // Jika memilih tahun tertentu
    $query = "SELECT l.*, g.nama AS nama_guru, k.nama_kelas, a.nama_anak 
              FROM laporan l 
              LEFT JOIN guru g ON l.id_guru = g.id_guru 
              LEFT JOIN kelas k ON l.id_kelas = k.id_kelas 
              LEFT JOIN anak a ON l.id_anak = a.id_anak 
              WHERE YEAR(l.tanggal_laporan) = '$tahun' 
              ORDER BY l.tanggal_laporan DESC";
    $display_year = "Tahun " . $tahun;
}

$laporan = $conn->query($query);
$totalLaporan = $laporan->num_rows;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.0/dist/css/bootstrap.min.css">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.0/dist/js/bootstrap.bundle.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    
    <style>
    :root {
        --primary: #3b82f6;
        --primary-dark: #2563eb;
        --primary-light: #93c5fd;
        --secondary: #1d4ed8;
        --accent: #60a5fa;
        --light: #f8fafc;
        --dark: #1e293b;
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
        background: #f0f9ff;
        min-height: 100vh;
        color: var(--dark);
        overflow-x: hidden;
        display: flex;
    }

    /* SIDEBAR STYLES */
    .sidebar {
        width: 260px;
        background: var(--primary);
        box-shadow: var(--shadow);
        border-right: 3px solid var(--secondary);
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
        border-bottom: 3px solid var(--secondary);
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
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
    }

    .btn-filter {
        background: var(--primary);
        border: none;
        color: white;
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
        background: var(--primary-dark);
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

    /* LAPORAN STYLES - Simplified */
    .siswa-name {
        color: var(--dark);
        font-weight: 600;
        font-size: 0.95rem;
    }

    .guru-name {
        color: var(--dark);
        font-size: 0.9rem;
    }

    .date-info {
        color: var(--dark);
        font-size: 0.9rem;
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

    .btn-view {
        background: #10b981;
        color: white;
    }

    .btn-view:hover {
        background: #0da271;
        color: white;
        transform: translateY(-1px);
    }

    .btn-download {
        background: var(--primary);
        color: white;
    }

    .btn-download:hover {
        background: var(--primary-dark);
        color: white;
        transform: translateY(-1px);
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

    /* BADGE STYLES */
    .year-badge {
        background: var(--primary);
        color: white;
        border-radius: 20px;
        padding: 6px 14px;
        font-size: 0.85rem;
        font-weight: 600;
        display: inline-block;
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
        background: rgba(59, 130, 246, 0.1);
    }

    .mobile-nav-item i {
        font-size: 1.3rem;
        margin-bottom: 4px;
    }

    /* SWIPE INDICATOR */
    .swipe-indicator {
        position: fixed;
        bottom: 80px;
        left: 50%;
        transform: translateX(-50%);
        background: var(--primary);
        color: white;
        padding: 10px 20px;
        border-radius: 25px;
        font-size: 0.85rem;
        z-index: 999;
        display: none;
        animation: bounce 2s infinite;
        box-shadow: var(--shadow);
        font-weight: 500;
    }

    @keyframes bounce {
        0%, 20%, 50%, 80%, 100% {
            transform: translateX(-50%) translateY(0);
        }
        40% {
            transform: translateX(-50%) translateY(-8px);
        }
        60% {
            transform: translateX(-50%) translateY(-4px);
        }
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

        .swipe-indicator {
            display: block;
        }

        /* Hide some columns on mobile */
        .guru-column, .date-column {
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
            <i class="fas fa-school"></i>
            <span>Admin Dashboard</span>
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
                <a class="nav-link" href="guru.php">
                    <i class="fas fa-users"></i>
                    <span>Guru</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="orangtua.php">
                    <i class="fas fa-user-group"></i>
                    <span>Orang Tua</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="anak.php">
                    <i class="fas fa-child"></i>
                    <span>Anak</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="kelas.php">
                    <i class="fas fa-school"></i>
                    <span>Kelas</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link active" href="laporan.php">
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
            <img src="../assets/img/<?= $profile_picture ?>" alt="Profile" class="profile-picture" onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNDAiIGhlaWdodD0iNDAiIHZpZXdCb3g9IjAgMCA0MCA0MCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj4KPGNpcmNsZSBjeD0iMjAiIGN5PSIyMCIgcj0iMjAiIGZpbGw9IiMzYjgyZjYiLz4KPHBhdGggZD0iTTIwIDIyQzIzLjMxMzcgMjIgMjYgMTkuMzEzNyAyNiAxNkMyNiAxMy42ODYzIDIzLjMxMzcgMTAgMjAgMTBDMTYuNjg2MyAxMCAxNCAxMy42ODYzIDE0IDE2QzE0IDE5LjMxMzcgMTYuNjg2MyAyMiAyMCAyMloiIGZpbGw9IndoaXRlIi8+CjxwYXRoIGQ9Ik0yOCAzMEMyOCAyNy43OTAyIDI2LjIwOTggMjYgMjQgMjZIMTZDMTMuNzkwMiAyNiAxMiAyNy43OTAyIDEyIDMwVjMxQzEyIDMxLjU1MjMgMTIuNDQ3NyAzMiAxMyAzMkgyN0MyNy41NTIzIDMyIDI4IDMxLjU1MjMgMjggMzFWMzBaIiBmaWxsPSJ3aGl0ZSIvPgo8L3N2Zz4K'">
            <div class="user-details">
                <div class="user-name"><?= htmlspecialchars($nama) ?></div>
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
            <i class="fas fa-school"></i>
            <span>Admin Dashboard</span>
        </div>
        <button class="menu-toggle" id="menuToggle">
            <i class="fas fa-bars"></i>
        </button>
    </div>

    <div class="content">
        <!-- Page Header -->
        <div class="page-header">
            <div>
                <h1 class="page-title">Laporan</h1>
                <p class="page-description">Kelola dan lihat laporan kegiatan belajar anak</p>
            </div>
            <span class="year-badge"><?= $display_year ?></span>
        </div>

        <!-- Filter Container -->
        <div class="filter-container">
            <form method="GET" class="filter-form">
                <div class="filter-group">
                    <label class="filter-label">Filter Berdasarkan Tahun</label>
                    <select name="tahun" class="filter-select" onchange="this.form.submit()">
                        <option value="">Semua Tahun</option>
                        <?php 
                        $tahunList = $conn->query("SELECT DISTINCT YEAR(tanggal_laporan) AS tahun FROM laporan ORDER BY tahun DESC");
                        if ($tahunList->num_rows > 0):
                            while($t = $tahunList->fetch_assoc()): 
                        ?>
                            <option value="<?= $t['tahun'] ?>" <?= $t['tahun']==$tahun?'selected':'' ?>>
                                Tahun <?= $t['tahun'] ?>
                            </option>
                        <?php 
                            endwhile;
                        else:
                        ?>
                            <option value="<?= date('Y') ?>">Tahun <?= date('Y') ?></option>
                        <?php endif; ?>
                    </select>
                </div>
                
                <button type="submit" class="btn-filter">
                    <i class="fas fa-filter"></i> Terapkan Filter
                </button>
            </form>
        </div>

        <!-- Table Container -->
        <div class="table-container">
            <?php 
            if ($totalLaporan == 0): 
            ?>
                <div class="empty-state">
                    <i class="fas fa-file-alt"></i>
                    <h4>Belum ada laporan</h4>
                    <p>
                        <?php if (empty($tahun)): ?>
                            Tidak ada laporan yang ditemukan di sistem.
                        <?php else: ?>
                            Tidak ada laporan yang ditemukan untuk tahun <?= $tahun ?>.
                        <?php endif; ?>
                    </p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Anak</th>
                                <th>Kelas</th>
                                <th class="guru-column">Guru</th>
                                <th class="date-column">Tanggal</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $no = 1;
                            $laporan = $conn->query($query); // Re-query untuk reset pointer
                            while($l = $laporan->fetch_assoc()): 
                            ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td>
                                    <div class="siswa-name">
                                        <?= htmlspecialchars($l['nama_anak'] ?? '-') ?>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($l['nama_kelas']): ?>
                                        <span class="kelas-badge">
                                            <?= htmlspecialchars($l['nama_kelas']) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="guru-column">
                                    <?php if ($l['nama_guru']): ?>
                                        <div class="guru-name">
                                            <?= htmlspecialchars($l['nama_guru']) ?>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="date-column">
                                    <div class="date-info">
                                        <?= date('d/m/Y', strtotime($l['tanggal_laporan'])) ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="../assets/uploads/laporan/<?= htmlspecialchars($l['file_laporan']) ?>" 
                                           class="btn-action btn-view" 
                                           target="_blank">
                                            <i class="fas fa-eye"></i> Lihat
                                        </a>
                                        <a href="../assets/uploads/laporan/<?= htmlspecialchars($l['file_laporan']) ?>" 
                                           class="btn-action btn-download" 
                                           download>
                                            <i class="fas fa-download"></i> Unduh
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Summary -->
                <div style="margin-top: 20px; padding-top: 15px; border-top: 1px solid #e2e8f0; font-size: 0.9rem; color: var(--gray);">
                    Total: <strong><?= $totalLaporan ?></strong> laporan ditemukan 
                    <?php if (empty($tahun)): ?>
                        (Semua Tahun)
                    <?php else: ?>
                        untuk tahun <?= $tahun ?>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Mobile Navigation -->
<div class="mobile-nav">
    <a href="guru.php" class="mobile-nav-item ">
        <i class="fas fa-users"></i>
        <span>Guru</span>
    </a>
    <a href="orangtua.php" class="mobile-nav-item">
        <i class="fas fa-user-group"></i>
        <span>Orang Tua</span>
    </a>
    <a href="anak.php" class="mobile-nav-item">
        <i class="fas fa-child"></i>
        <span>Anak</span>
    </a>
    <a href="pengaturan.php" class="mobile-nav-item">
        <i class="fas fa-cog"></i>
        <span>Pengaturan</span>
    </a>
</div>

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

    // Mobile swipe functionality
    let touchStartY = 0;
    let touchEndY = 0;
    const swipeThreshold = 50;

    document.addEventListener('touchstart', e => {
        touchStartY = e.changedTouches[0].screenY;
    });

    document.addEventListener('touchend', e => {
        touchEndY = e.changedTouches[0].screenY;
        handleSwipe();
    });

    function handleSwipe() {
        const swipeDistance = touchEndY - touchStartY;
        
        if (Math.abs(swipeDistance) > swipeThreshold) {
            if (swipeDistance < 0) {
                // Swipe up - scroll down
                window.scrollBy({ top: 300, behavior: 'smooth' });
            } else {
                // Swipe down - scroll up
                window.scrollBy({ top: -300, behavior: 'smooth' });
            }
        }
    }

    // Hide swipe indicator after first interaction
    let interacted = false;
    
    document.addEventListener('touchstart', () => {
        if (!interacted) {
            interacted = true;
            setTimeout(() => {
                const swipeIndicator = document.querySelector('.swipe-indicator');
                if (swipeIndicator) {
                    swipeIndicator.style.display = 'none';
                }
            }, 2000);
        }
    });

    document.addEventListener('scroll', () => {
        if (!interacted) {
            interacted = true;
            setTimeout(() => {
                const swipeIndicator = document.querySelector('.swipe-indicator');
                if (swipeIndicator) {
                    swipeIndicator.style.display = 'none';
                }
            }, 2000);
        }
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
</script>

</body>
</html>