<?php
session_start();
include "../koneksi.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

// ambil semua orang tua dengan fitur pencarian
$orangtua = [];

if (isset($_GET['cari']) && $_GET['cari'] != "") {
    $key = $conn->real_escape_string($_GET['cari']);
    $sql = "SELECT orang_tua.*, 
                   COUNT(anak.id_anak) as jumlah_anak 
            FROM orang_tua 
            LEFT JOIN anak ON orang_tua.id_ortu = anak.id_ortu
            WHERE orang_tua.nama_ortu LIKE '%$key%' 
            OR orang_tua.email LIKE '%$key%' 
            OR orang_tua.no_hp LIKE '%$key%'
            OR orang_tua.alamat LIKE '%$key%'
            GROUP BY orang_tua.id_ortu
            ORDER BY orang_tua.nama_ortu ASC";
} else {
    $sql = "SELECT orang_tua.*, 
                   COUNT(anak.id_anak) as jumlah_anak 
            FROM orang_tua 
            LEFT JOIN anak ON orang_tua.id_ortu = anak.id_ortu
            GROUP BY orang_tua.id_ortu
            ORDER BY orang_tua.nama_ortu ASC";
}

$result = $conn->query($sql);
$orangtua = $result->fetch_all(MYSQLI_ASSOC);

$username = $_SESSION['username'];
$role = $_SESSION['role'];

// Ambil data user berdasarkan role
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
    $nama = $user['nama_ortu'] ?? 'Orang tua';
    $user_role = 'Orang tua';
}

// Default jika tidak ada foto
$profile_picture = $profile_picture ?: 'default-avatar.jpg';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Data Orang Tua</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.0/dist/css/bootstrap.min.css">
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.0/dist/js/bootstrap.bundle.min.js"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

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

    /* TOMBOL TAMBAH */
    .btn-add {
        background: var(--primary);
        border: none;
        color: white;
        padding: 12px 24px;
        border-radius: var(--radius);
        font-weight: 600;
        transition: var(--transition);
        display: flex;
        align-items: center;
        gap: 8px;
        text-decoration: none;
        white-space: nowrap;
        box-shadow: var(--shadow);
    }

    .btn-add:hover {
        background: var(--primary-dark);
        color: white;
        transform: translateY(-2px);
        box-shadow: var(--shadow-lg);
    }

    /* SEARCH FORM */
    .search-container {
        background: white;
        border-radius: var(--radius);
        padding: 20px;
        box-shadow: var(--shadow);
        margin-bottom: 25px;
    }

    .search-form {
        display: flex;
        gap: 10px;
        align-items: center;
        flex-wrap: wrap;
    }

    .search-input {
        flex: 1;
        min-width: 250px;
        padding: 12px 16px;
        border: 2px solid #e2e8f0;
        border-radius: var(--radius);
        font-size: 0.95rem;
        transition: var(--transition);
    }

    .search-input:focus {
        outline: none;
        border-color: var(--primary);
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
    }

    .btn-search {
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
    }

    .btn-search:hover {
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

    .parent-name {
        color: var(--primary);
        text-decoration: none;
        font-weight: 600;
        transition: var(--transition);
    }

    .parent-name:hover {
        color: var(--primary-dark);
        text-decoration: underline;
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
        background: #f59e0b;
        color: white;
    }

    .btn-edit:hover {
        background: #d97706;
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

    /* CONTACT INFO STYLES (DIMODIFIKASI) */
    .contact-info {
        color: var(--dark); /* Warna hitam, bukan abu-abu */
        font-size: 0.9rem;
        line-height: 1.4;
    }

    /* JUMLAH ANAK STYLES (DIMODIFIKASI) */
    .jumlah-anak {
        font-weight: 600;
    }

    /* ALAMAT STYLES */
    .alamat-cell {
        max-width: 250px;
        word-wrap: break-word;
    }

    .alamat-truncate {
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        text-overflow: ellipsis;
        color: var(--dark); /* Warna hitam */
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

        .btn-add {
            width: 100%;
            justify-content: center;
        }

        .search-container {
            padding: 15px;
        }

        .search-form {
            flex-direction: column;
        }

        .search-input {
            min-width: 100%;
        }

        .btn-search {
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

        /* Hide alamat on mobile for space optimization */
        .alamat-column {
            display: none;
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
            padding: 6px 12px;
            font-size: 0.8rem;
        }
    }

    /* ANIMATIONS */
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(25px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .table-container, .search-container {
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
                <a class="nav-link active" href="orangtua.php">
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
                <a class="nav-link" href="laporan.php">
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
                <div class="user-role"><?= $user_role ?></div>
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
                <h1 class="page-title">Daftar Orang Tua</h1>
                <p class="page-description">Kelola data orang tua/wali anak dan informasi kontak</p>
            </div>
            <a href="orangtua-add.php" class="btn-add">
                <i class="fas fa-plus"></i> Tambah Orang Tua
            </a>
        </div>

        <!-- Search Form -->
        <div class="search-container">
            <form method="GET" action="orangtua.php" class="search-form">
                <input 
                    type="text" 
                    name="cari" 
                    class="search-input" 
                    placeholder="Cari nama, email, nomor telepon, atau alamat..."
                    value="<?= isset($_GET['cari']) ? htmlspecialchars($_GET['cari']) : '' ?>">
                <button type="submit" class="btn-search">
                    <i class="fas fa-search"></i> Cari
                </button>
            </form>
        </div>

        <!-- Table Container -->
        <div class="table-container">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama</th>
                            <th>Email</th>
                            <th>No HP</th>
                            <th class="alamat-column">Alamat</th>
                            <th>Jumlah Anak</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($orangtua) == 0): ?>
                            <tr>
                                <td colspan="7" class="empty-state">
                                    <i class="fas fa-user-group"></i>
                                    <h4><?= isset($_GET['cari']) ? 'Tidak ada orang tua ditemukan' : 'Belum ada data orang tua' ?></h4>
                                    <p><?= isset($_GET['cari']) ? 'Coba dengan kata kunci lain' : 'Mulai dengan menambahkan orang tua baru' ?></p>
                                    <?php if (!isset($_GET['cari'])): ?>
                                        <a href="orangtua-add.php" class="btn-add mt-2">
                                            <i class="fas fa-plus"></i> Tambah Orang Tua Pertama
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php $i = 1; foreach ($orangtua as $ot): ?>
                                <tr>
                                    <td><?= $i++ ?></td>
                                    <td>
                                        <div class="fw-semibold"><?= htmlspecialchars($ot['nama_ortu']) ?></div>
                                    </td>
                                    <td>
                                        <?php if ($ot['email']): ?>
                                            <div class="contact-info">
                                                <?= htmlspecialchars($ot['email']) ?>
                                            </div>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($ot['no_hp']): ?>
                                            <div class="contact-info">
                                                <?= htmlspecialchars($ot['no_hp']) ?>
                                            </div>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="alamat-column alamat-cell">
                                        <?php if ($ot['alamat']): ?>
                                            <div class="contact-info alamat-truncate" title="<?= htmlspecialchars($ot['alamat']) ?>">
                                                <?= htmlspecialchars($ot['alamat']) ?>
                                            </div>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="contact-info jumlah-anak">
                                            <?= $ot['jumlah_anak'] ?> Anak
                                        </div>
                                    </td>
                                    <td>
                                        <div class="d-flex gap-2">
                                            <a href="orangtua-edit.php?id=<?= $ot['id_ortu'] ?>" class="btn-action btn-edit">
                                                <i class="fas fa-edit"></i> Edit
                                            </a>
                                            <button 
                                                class="btn btn-danger btn-sm"
                                                data-bs-toggle="modal"
                                                data-bs-target="#modalHapus"
                                                data-id="<?= $ot['id_ortu'] ?>"
                                            >
                                                <i class="fas fa-trash"></i> Hapus
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Mobile Navigation -->
<div class="mobile-nav">
    <a href="guru.php" class="mobile-nav-item">
        <i class="fas fa-users"></i>
        <span>Guru</span>
    </a>
    <a href="orangtua.php" class="mobile-nav-item active">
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

    // Auto-hide alerts after 5 seconds
    document.addEventListener('DOMContentLoaded', function() {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(alert => {
            setTimeout(() => {
                if (alert && alert.parentNode) {
                    const bsAlert = new bootstrap.Alert(alert);
                    bsAlert.close();
                }
            }, 5000);
        });
    });

    // Show full alamat on hover (tooltip functionality)
    const alamatCells = document.querySelectorAll('.alamat-truncate');
    alamatCells.forEach(cell => {
        cell.addEventListener('mouseenter', function() {
            const fullAlamat = this.getAttribute('title');
            if (fullAlamat && fullAlamat !== '') {
                // Create and show tooltip
                const tooltip = document.createElement('div');
                tooltip.className = 'alamat-tooltip';
                tooltip.textContent = fullAlamat;
                tooltip.style.cssText = `
                    position: fixed;
                    background: #333;
                    color: white;
                    padding: 8px 12px;
                    border-radius: 6px;
                    font-size: 0.8rem;
                    max-width: 300px;
                    z-index: 10000;
                    word-wrap: break-word;
                    box-shadow: 0 4px 8px rgba(0,0,0,0.2);
                `;
                
                const rect = this.getBoundingClientRect();
                tooltip.style.left = rect.left + 'px';
                tooltip.style.top = (rect.top - tooltip.offsetHeight - 10) + 'px';
                
                document.body.appendChild(tooltip);
                
                this.tooltipElement = tooltip;
            }
        });
        
        cell.addEventListener('mouseleave', function() {
            if (this.tooltipElement && this.tooltipElement.parentNode) {
                this.tooltipElement.parentNode.removeChild(this.tooltipElement);
                this.tooltipElement = null;
            }
        });
    });
    const modalHapus = document.getElementById('modalHapus');
    modalHapus.addEventListener('show.bs.modal', function (event) {
        const button = event.relatedTarget;
        const id = button.getAttribute('data-id');

        const btnHapus = document.getElementById('btnHapus');
        btnHapus.href = 'orangtua-delete.php?id=' + id;
    });
</script>

</body>
</html>