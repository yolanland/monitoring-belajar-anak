<?php
session_start();
include "../koneksi.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'guru') {
    header("Location: ../login.php");
    exit;
}

$id_guru = $_SESSION['id_guru'];

// ==========================
// DATA GURU
// ==========================
$guru = $conn->query("SELECT * FROM guru WHERE id_guru='$id_guru'")->fetch_assoc();
$nama_guru = $guru['nama'] ?? 'Guru';
$profile_picture = $guru['foto'] ?? 'default-avatar.jpg';
$user_role = 'Guru';

// ==========================
// MODE 1: LIST ANAK (JIKA TIDAK ADA ID_ANAK)
// ==========================
if (!isset($_GET['id_anak'])) {
    $stmt = $conn->prepare("
    SELECT DISTINCT a.id_anak, a.nama_anak, k.id_kelas, k.nama_kelas
    FROM anak a
    JOIN kelas k ON a.id_kelas = k.id_kelas
    JOIN kelas_guru kg ON k.id_kelas = kg.id_kelas
    WHERE kg.id_guru = ?
    ORDER BY a.nama_anak ASC
    ");
    $stmt->bind_param("i", $id_guru);
    $stmt->execute();
    $data_anak = $stmt->get_result();
    
    // Tampilkan halaman dengan desain lengkap
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Penilaian ABACAGA - Dashboard Guru</title>
    
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.0/dist/css/bootstrap.min.css">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    
    <style>
        :root {
            --primary: #10b981;           /* Green dari guru */
            --primary-dark: #059669;      /* Dark Green */
            --primary-light: #a7f3d0;     /* Light Green */
            --secondary: #8b5cf6;         /* Purple untuk ABACAGA */
            --accent: #7c3aed;            /* Darker purple */
            --light: #f6f5f7;             /* Light background */
            --dark: #333;                 /* Dark text */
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
            border-left: 5px solid var(--secondary);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }
    
        .page-title {
            color: var(--secondary);
            margin-bottom: 0;
            font-weight: 700;
            font-size: 1.8rem;
        }
    
        .page-description {
            color: var(--gray);
            margin-bottom: 0;
            font-size: 1.1rem;
        }
    
        .breadcrumb {
            background: transparent;
            padding: 0;
            margin-bottom: 25px;
        }
    
        .breadcrumb-item a {
            color: var(--primary);
            text-decoration: none;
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
            background: var(--secondary);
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
    
        /* CHILD INFO */
        .child-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }
    
        .child-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: var(--primary-light);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary);
            font-weight: 600;
            font-size: 0.9rem;
        }
    
        .child-name {
            font-weight: 600;
            color: var(--dark);
            font-size: 0.95rem;
        }
    
        .kelas-badge {
            background: var(--secondary);
            color: white;
            border-radius: 20px;
            padding: 4px 12px;
            font-size: 0.8rem;
            font-weight: 600;
            display: inline-block;
        }
    
        /* ACTION BUTTONS */
        .btn-action {
            padding: 8px 16px;
            border-radius: 6px;
            font-size: 0.85rem;
            font-weight: 500;
            text-decoration: none;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 6px;
            border: none;
            cursor: pointer;
        }
    
        .btn-abacaga {
            background: var(--secondary);
            color: white;
        }
    
        .btn-abacaga:hover {
            background: var(--accent);
            color: white;
            transform: translateY(-2px);
            box-shadow: var(--shadow);
        }
    
        /* EMPTY STATE */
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
    
            .table-container {
                padding: 15px;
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
    
            .btn-action {
                padding: 6px 10px;
                font-size: 0.8rem;
            }
    
            .child-info {
                flex-direction: column;
                align-items: flex-start;
                gap: 5px;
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
        }
    
        /* ANIMATIONS */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(25px); }
            to { opacity: 1; transform: translateY(0); }
        }
    
        .table-container {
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
                    <a class="nav-link" href="tugas-anak.php">
                        <i class="fas fa-tasks"></i>
                        <span>Tugas Anak</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link active" href="penilaian.php">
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
                <img src="../assets/img/<?= $profile_picture ?>" alt="Profile" class="profile-picture" onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNDAiIGhlaWdodD0iNDAiIHZpZXdCb3g9IjAgMCA0MCA0MCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj4KPGNpcmNsZSBjeD0iMjAiIGN5PSIyMCIgcj0iMjAiIGZpbGw9IiMxMGI5ODEiLz4KPHBhdGggZD0iTTIwIDIyQzIzLjMxMzcgMjIgMjYgMTkuMzEzNyAyNiAxNkMyNiAxMi42ODYzIDIzLjMxMzcgaSAgMTAgMjAgMTBDMTYuNjg2MyAxMCAxNCAxMy42ODYzIDE0IDE2QzE0IDE5LjMxMzcgMTYuNjg2MyAyMiAyMCAyMloiIGZpbGw9IndoaXRlIi8+CjxwYXRoIGQ9Ik0yOCAzMEMyOCAyNy43OTAyIDI2LjIwOTggMjYgMjQgMjZIMTZDMTMuNzkwMiAyNiAxMiAyNy43OTAyIDEyIDMwVjMxQzEyIDMxLjU1MjMgMTIuNDQ3NyAzMiAxMyAzMkgyN0MyNy41NTIzIDMyIDI4IDM1LjU1MjMgMjggMzFWMzBaIiBmaWxsPSJ3aGl0ZSIvPgo8L3N2Zz4K'">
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
                <i class="fas fa-font"></i>
                <span>Penilaian ABACAGA</span>
            </div>
            <button class="menu-toggle" id="menuToggle">
                <i class="fas fa-bars"></i>
            </button>
        </div>
    
        <div class="content">
            <!-- Breadcrumb -->
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="penilaian.php">Penilaian</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Penilaian ABACAGA</li>
                </ol>
            </nav>
    
            <!-- Page Header -->
            <div class="page-header">
                <div>
                    <h1 class="page-title">Penilaian ABACAGA 🔤</h1>
                    <p class="page-description">Input dan lihat riwayat pembelajaran membaca ABACAGA</p>
                </div>
            </div>
    
            <!-- Table Container -->
            <div class="table-container">
                <?php if ($data_anak->num_rows == 0): ?>
                    <div class="empty-state">
                        <i class="fas fa-users"></i>
                        <h4>Belum ada siswa</h4>
                        <p>Anda belum memiliki siswa yang dapat dinilai. Silakan hubungi administrator untuk mendapatkan kelas.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Anak</th>
                                    <th>Kelas</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $no = 1;
                                $data_anak->data_seek(0);
                                while($a = $data_anak->fetch_assoc()): 
                                    $initial = strtoupper(substr($a['nama_anak'], 0, 1));
                                ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td>
                                        <div class="child-info">
                                            <div class="child-avatar"><?= $initial ?></div>
                                            <div class="child-name"><?= htmlspecialchars($a['nama_anak']) ?></div>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if ($a['nama_kelas']): ?>
                                            <span class="kelas-badge">
                                                <?= htmlspecialchars($a['nama_kelas']) ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="penilaian-abacaga.php?id_anak=<?= $a['id_anak'] ?>&id_kelas=<?= $a['id_kelas'] ?>" 
                                           class="btn-action btn-abacaga">
                                            <i class="fas fa-edit"></i> Input ABACAGA
                                        </a>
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
        <a href="dashboard.php" class="mobile-nav-item">
            <i class="fas fa-home"></i>
            <span>Home</span>
        </a>
        <a href="kelas-guru.php" class="mobile-nav-item">
            <i class="fas fa-school"></i>
            <span>Kelas</span>
        </a>
        <a href="tugas-anak.php" class="mobile-nav-item">
            <i class="fas fa-tasks"></i>
            <span>Tugas</span>
        </a>
        <a href="penilaian.php" class="mobile-nav-item active">
            <i class="fas fa-clipboard-check"></i>
            <span>Nilai</span>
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
    
        // Highlight active nav link
        const currentPage = window.location.pathname.split('/').pop();
        const navLinks = document.querySelectorAll('.sidebar-nav .nav-link');
        
        navLinks.forEach(link => {
            if (link.getAttribute('href') === currentPage) {
                link.classList.add('active');
            }
        });
    
        // Highlight active mobile nav link
        const mobileNavLinks = document.querySelectorAll('.mobile-nav-item');
        mobileNavLinks.forEach(link => {
            if (link.getAttribute('href') === currentPage) {
                link.classList.add('active');
            }
        });
    </script>
    
    </body>
    </html>
    <?php
    exit;
}

/* ==========================
   MODE 2: FORM PENILAIAN (JIKA ADA ID_ANAK)
========================== */
$id_anak  = intval($_GET['id_anak']);
$id_kelas = intval($_GET['id_kelas']);

/* VALIDASI AKSES */
$cek = $conn->prepare("
    SELECT a.nama_anak, k.nama_kelas
    FROM anak a
    JOIN kelas k ON a.id_kelas = k.id_kelas
    JOIN kelas_guru kg ON k.id_kelas = kg.id_kelas
    WHERE a.id_anak = ? AND kg.id_guru = ?
");
$cek->bind_param("ii", $id_anak, $id_guru);
$cek->execute();
$anak = $cek->get_result()->fetch_assoc();

if (!$anak) {
    die("Akses tidak diizinkan.");
}

$tanggal_hari_ini = date('Y-m-d');

/* CEK SUDAH INPUT HARI INI */
$cekHari = $conn->prepare("
    SELECT 1 FROM penilaian_abacaga
    WHERE id_anak = ? AND tanggal_nilai = ?
");
$cekHari->bind_param("is", $id_anak, $tanggal_hari_ini);
$cekHari->execute();
$cekHari->store_result();
$sudahHariIni = $cekHari->num_rows > 0;

/* RIWAYAT */
$riwayat = $conn->prepare("
    SELECT * FROM penilaian_abacaga
    WHERE id_anak = ?
    ORDER BY tanggal_nilai DESC
");
$riwayat->bind_param("i", $id_anak);
$riwayat->execute();
$data_riwayat = $riwayat->get_result();

// Opsi nilai
$opsiNilai = [
    'LANCAR' => 'Lancar',
    'ULANGI' => 'Ulangi'
];

// Warna untuk nilai
$warnaNilai = [
    'LANCAR' => '#10b981',  // Green
    'ULANGI' => '#ef4444'   // Red
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Penilaian ABACAGA - <?= htmlspecialchars($anak['nama_anak']) ?> - Dashboard Guru</title>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.0/dist/css/bootstrap.min.css">
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.0/dist/js/bootstrap.bundle.min.js"></script>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>
    :root {
        --primary: #10b981;           /* Green dari guru */
        --primary-dark: #059669;      /* Dark Green */
        --primary-light: #a7f3d0;     /* Light Green */
        --secondary: #8b5cf6;         /* Purple untuk ABACAGA */
        --accent: #7c3aed;            /* Darker purple */
        --light: #f6f5f7;             /* Light background */
        --dark: #333;                 /* Dark text */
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
        border-left: 5px solid var(--secondary);
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 15px;
    }

    .page-title {
        color: var(--secondary);
        margin-bottom: 0;
        font-weight: 700;
        font-size: 1.8rem;
    }

    .page-description {
        color: var(--gray);
        margin-bottom: 0;
        font-size: 1.1rem;
    }

    .breadcrumb {
        background: transparent;
        padding: 0;
        margin-bottom: 25px;
    }

    .breadcrumb-item a {
        color: var(--primary);
        text-decoration: none;
    }

    /* STUDENT INFO CARD */
    .student-card {
        background: white;
        border-radius: var(--radius);
        padding: 25px;
        box-shadow: var(--shadow);
        margin-bottom: 30px;
        display: flex;
        align-items: center;
        gap: 20px;
        flex-wrap: wrap;
        border-left: 5px solid var(--secondary);
    }

    .student-avatar {
        width: 80px;
        height: 80px;
        border-radius: 50%;
        background: var(--primary-light);
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--primary);
        font-weight: 700;
        font-size: 2rem;
    }

    .student-details h3 {
        color: var(--dark);
        margin-bottom: 5px;
        font-weight: 700;
    }

    .student-details p {
        color: var(--gray);
        margin-bottom: 5px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    /* FORM STYLES */
    .form-container {
        background: white;
        border-radius: var(--radius);
        padding: 30px;
        box-shadow: var(--shadow);
        margin-bottom: 30px;
    }

    .form-group {
        margin-bottom: 25px;
    }

    .form-label {
        display: block;
        margin-bottom: 8px;
        font-weight: 600;
        color: var(--dark);
        font-size: 0.95rem;
    }

    .form-control, .form-select {
        width: 100%;
        padding: 12px 16px;
        border: 2px solid #e2e8f0;
        border-radius: var(--radius);
        font-size: 0.95rem;
        transition: var(--transition);
        background-color: white;
    }

    .form-control:focus, .form-select:focus {
        outline: none;
        border-color: var(--secondary);
        box-shadow: 0 0 0 3px rgba(139, 92, 246, 0.1);
    }

    textarea.form-control {
        min-height: 100px;
        resize: vertical;
    }

    /* FORM ROW FOR JILID AND HALAMAN */
    .form-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
    }

    @media (max-width: 768px) {
        .form-row {
            grid-template-columns: 1fr;
        }
    }

    /* ALPHABET PREVIEW */
    .alphabet-preview {
        background: #f8fafc;
        border-radius: var(--radius);
        padding: 20px;
        margin-bottom: 25px;
        border: 2px dashed #e2e8f0;
    }

    .alphabet-preview h5 {
        color: var(--secondary);
        margin-bottom: 15px;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .alphabet-grid {
        display: grid;
        grid-template-columns: repeat(8, 1fr);
        gap: 10px;
    }

    .alphabet-letter {
        background: white;
        border: 2px solid var(--primary-light);
        border-radius: 8px;
        padding: 10px;
        text-align: center;
        font-weight: 700;
        font-size: 1.2rem;
        color: var(--dark);
        transition: var(--transition);
    }

    .alphabet-letter:hover {
        background: var(--primary-light);
        transform: scale(1.05);
    }

    @media (max-width: 768px) {
        .alphabet-grid {
            grid-template-columns: repeat(6, 1fr);
        }
    }

    @media (max-width: 480px) {
        .alphabet-grid {
            grid-template-columns: repeat(4, 1fr);
        }
    }

    /* ALERT STYLES */
    .alert {
        padding: 15px 20px;
        border-radius: var(--radius);
        margin-bottom: 20px;
        border: 2px solid transparent;
        font-weight: 500;
    }

    .alert-warning {
        background: #fef3c7;
        border-color: #fbbf24;
        color: #92400e;
    }

    .alert-success {
        background: #d1fae5;
        border-color: #10b981;
        color: #065f46;
    }

    /* BUTTON STYLES */
    .btn {
        padding: 12px 24px;
        border-radius: var(--radius);
        font-weight: 600;
        transition: var(--transition);
        border: none;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        text-decoration: none;
    }

    .btn-primary {
        background: var(--secondary);
        color: white;
    }

    .btn-primary:hover {
        background: var(--accent);
        color: white;
        transform: translateY(-2px);
        box-shadow: var(--shadow);
    }

    .btn-secondary {
        background: #f1f5f9;
        color: var(--dark);
    }

    .btn-secondary:hover {
        background: #e2e8f0;
        color: var(--dark);
        transform: translateY(-2px);
    }

    .btn:disabled {
        opacity: 0.5;
        cursor: not-allowed;
        transform: none !important;
        box-shadow: none !important;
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
        background: var(--secondary);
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
    }

    /* BADGE STYLES */
    .badge {
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 600;
        display: inline-block;
    }

    /* .badge-lancar { 
        background: #10b981; 
        color: white; 
    }
    
    .badge-ulangi { 
        background: #ef4444; 
        color: white; 
    } */

    /* ABACAGA LEVEL BADGE */
    .abacaga-level {
        display: inline-block;
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 0.8rem;
        font-weight: 600;
        background: var(--secondary);
        color: white;
        margin-right: 5px;
    }

    /* ACTION BUTTONS */
    .btn-action {
        padding: 8px 16px;
        border-radius: 6px;
        font-size: 0.85rem;
        font-weight: 500;
        text-decoration: none;
        transition: var(--transition);
        display: inline-flex;
        align-items: center;
        gap: 6px;
        border: none;
        cursor: pointer;
    }

    .btn-export {
        background: var(--secondary);
        color: white;
    }

    .btn-export:hover {
        background: var(--accent);
        color: white;
        transform: translateY(-2px);
        box-shadow: var(--shadow);
    }

    /* EMPTY STATE */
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

        .student-card {
            padding: 20px;
            flex-direction: column;
            text-align: center;
        }

        .form-container {
            padding: 20px;
        }

        .table-container {
            padding: 15px;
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

        .btn-action {
            padding: 6px 10px;
            font-size: 0.8rem;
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

        .form-container {
            padding: 15px;
        }

        .table-container {
            padding: 15px;
        }

        .table {
            font-size: 0.85rem;
        }
    }

    /* ANIMATIONS */
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(25px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .form-container, .table-container {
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
                <a class="nav-link" href="tugas-anak.php">
                    <i class="fas fa-tasks"></i>
                    <span>Tugas Anak</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link active" href="penilaian.php">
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
            <img src="../assets/img/<?= $profile_picture ?>" alt="Profile" class="profile-picture" onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNDAiIGhlaWdodD0iNDAiIHZpZXdCb3g9IjAgMCA0MCA0MCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj4KPGNpcmNsZSBjeD0iMjAiIGN5PSIyMCIgcj0iMjAiIGZpbGw9IiMxMGI5ODEiLz4KPHBhdGggZD0iTTIwIDIyQzIzLjMxMzcgMjIgMjYgMTkuMzEzNyAyNiAxNkMyNiAxMi42ODYzIDIzLjMxMzcgMTAgMjAgMTBDMTYuNjg2MyAxMCAxNCAxMy42ODYzIDE0IDE2QzE0IDE5LjMxMzcgMTYuNjg2MyAyMiAyMCAyMloiIGZpbGw9IndoaXRlIi8+CjxwYXRoIGQ9Ik0yOCAzMEMyOCAyNy43OTAyIDI2LjIwOTggMjYgMjQgMjZIMTZDMTMuNzkwMiAyNiAxMiAyNy43OTAyIDEyIDMwVjMxQzEyIDMxLjU1MjMgMTIuNDQ3NyAzMiAxMyAzMkgyN0MyNy41NTIzIDMyIDI4IDM1LjU1MjMgMjggMzFWMzBaIiBmaWxsPSJ3aGl0ZSIvPgo8L3N2Zz4K'">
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
            <i class="fas fa-font"></i>
            <span>Penilaian ABACAGA</span>
        </div>
        <button class="menu-toggle" id="menuToggle">
            <i class="fas fa-bars"></i>
        </button>
    </div>

    <div class="content">

        <!-- Page Header -->
        <div class="page-header">
            <div>
                <h1 class="page-title">Penilaian ABACAGA 🔤</h1>
                <p class="page-description">Input dan lihat riwayat pembelajaran membaca ABACAGA</p>
            </div>
            <div style="display: flex; gap: 10px;">
                <a href="penilaian.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Kembali
                </a>
                <a href="export/penilaian-abacaga-excel.php?id_anak=<?= $id_anak ?>" class="btn btn-export" target="_blank">
                    <i class="fas fa-file-excel"></i> Export Excel
                </a>
                <a href="export/penilaian-abacaga-pdf.php?id_anak=<?= $id_anak ?>" class="btn btn-export" target="_blank">
                    <i class="fas fa-file-pdf"></i> Export PDF
                </a>
            </div>
        </div>

        <!-- Student Info Card -->
        <div class="student-card">
            <div class="student-avatar">
                <?= strtoupper(substr($anak['nama_anak'], 0, 1)) ?>
            </div>
            <div class="student-details">
                <h3><?= htmlspecialchars($anak['nama_anak']) ?></h3>
                <p><i class="fas fa-school"></i> Kelas: <?= htmlspecialchars($anak['nama_kelas']) ?></p>
                <p><i class="fas fa-calendar-alt"></i> Tanggal: <?= date('d F Y') ?></p>
            </div>
        </div>

        <!-- Form Container -->
        <div class="form-container">
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle"></i> <?= $_SESSION['error']; ?>
                </div>
                <?php unset($_SESSION['error']); ?>
            <?php endif; ?>

            <?php if ($sudahHariIni): ?>
                <div class="alert alert-warning">
                    <i class="fas fa-info-circle"></i> <strong>Perhatian!</strong> Penilaian ABACAGA untuk hari ini sudah diinput. Anda masih bisa menginput penilaian untuk tanggal lain.
                </div>
            <?php endif; ?>

            

            <form method="POST" action="req/penilaian-abacaga-add.php">
                <input type="hidden" name="id_anak" value="<?= $id_anak ?>">
                <input type="hidden" name="id_kelas" value="<?= $id_kelas ?>">

                <div class="form-group">
                    <label class="form-label">Tanggal Penilaian <span style="color: red;">*</span></label>
                    <input type="date" name="tanggal_nilai" value="<?= $tanggal_hari_ini ?>" class="form-control" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Jilid <span style="color: red;">*</span></label>
                        <input type="text" name="jilid" class="form-control" required 
                               placeholder="Contoh: 1, 2, 3..." id="jilidInput">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Halaman <span style="color: red;">*</span></label>
                        <input type="text" name="halaman" class="form-control" required 
                               placeholder="Contoh: 1-5, 6-10..." id="halamanInput">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Nilai <span style="color: red;">*</span></label>
                    <select name="nilai" class="form-select" required id="nilaiSelect">
                        <option value="">- Pilih Nilai -</option>
                        <?php foreach ($opsiNilai as $k => $v): ?>
                        <option value="<?= $k ?>" data-color="<?= $warnaNilai[$k] ?>"><?= $v ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Deskripsi Pembelajaran</label>
                    <textarea name="deskripsi" class="form-control" 
                              placeholder="Deskripsikan pencapaian pembelajaran ABACAGA, huruf-huruf yang sudah dikuasai..."></textarea>
                </div>

                <div class="form-group">
                    <label class="form-label">Catatan Guru</label>
                    <textarea name="catatan" class="form-control" 
                              placeholder="Masukkan catatan untuk orang tua atau rencana pembelajaran selanjutnya..."></textarea>
                </div>

                <div style="display: flex; gap: 10px; margin-top: 30px;">
                    <?php if ($sudahHariIni): ?>
                        <button type="submit" class="btn btn-primary" disabled>
                            <i class="fas fa-save"></i> Simpan Penilaian (Sudah diinput)
                        </button>
                    <?php else: ?>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Simpan Penilaian
                        </button>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- History Table -->
        <div class="table-container">
            <h3 style="color: var(--secondary); margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
                <i class="fas fa-history"></i> Riwayat Pembelajaran ABACAGA
            </h3>
            
            <?php if ($data_riwayat->num_rows == 0): ?>
                <div class="empty-state">
                    <i class="fas fa-book-open"></i>
                    <h4>Belum ada riwayat ABACAGA</h4>
                    <p>Belum ada data pembelajaran ABACAGA untuk anak ini.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Jilid</th>
                                <th>Halaman</th>
                                <th>Nilai</th>
                                <th>Deskripsi</th>
                                <th>Catatan Guru</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($r = $data_riwayat->fetch_assoc()): ?>
                            <tr>
                                <td><?= date('d/m/Y', strtotime($r['tanggal_nilai'])) ?></td>
                                <td><?= $r['jilid'] ?></td>
                                <td><?= $r['halaman'] ?></td>
                                <td><?= $r['nilai'] ?></td>
                                <td><?= $r['deskripsi'] ? nl2br(htmlspecialchars($r['deskripsi'])) : '-' ?></td>
                                <td><?= $r['catatan_guru'] ? nl2br(htmlspecialchars($r['catatan_guru'])) : '-' ?></td>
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
    <a href="tugas-anak.php" class="mobile-nav-item">
        <i class="fas fa-tasks"></i>
        <span>Tugas</span>
    </a>
    <a href="penilaian.php" class="mobile-nav-item active">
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

    // Highlight active nav link
    const currentPage = window.location.pathname.split('/').pop();
    const navLinks = document.querySelectorAll('.sidebar-nav .nav-link');
    
    navLinks.forEach(link => {
        if (link.getAttribute('href') === currentPage) {
            link.classList.add('active');
        }
    });

    // Highlight active mobile nav link
    const mobileNavLinks = document.querySelectorAll('.mobile-nav-item');
    mobileNavLinks.forEach(link => {
        if (link.getAttribute('href') === currentPage) {
            link.classList.add('active');
        }
    });

    // Style select options with colors
    const nilaiSelect = document.getElementById('nilaiSelect');
    if (nilaiSelect) {
        nilaiSelect.addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            const color = selectedOption.getAttribute('data-color');
            if (color) {
                this.style.borderLeft = `5px solid ${color}`;
            } else {
                this.style.borderLeft = '2px solid #e2e8f0';
            }
        });
    }

    // Auto format for jilid input
    const jilidInput = document.getElementById('jilidInput');
    if (jilidInput) {
        jilidInput.addEventListener('input', function(e) {
            this.value = this.value.replace(/[^0-9]/g, '');
            updateAlphabetPreview();
        });
    }

    // Auto format for halaman input
    const halamanInput = document.getElementById('halamanInput');
    if (halamanInput) {
        halamanInput.addEventListener('input', function(e) {
            this.value = this.value.replace(/[^0-9\-]/g, '');
            updateAlphabetPreview();
        });
    }

    // Generate alphabet preview
    function generateAlphabetPreview() {
        const alphabetGrid = document.getElementById('alphabetGrid');
        if (!alphabetGrid) return;
        
        // Huruf ABACAGA standar
        const abacagaAlphabet = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L', 'M', 'N', 'O', 'P', 'Q', 'R', 'S', 'T', 'U', 'V', 'W', 'X', 'Y', 'Z'];
        
        alphabetGrid.innerHTML = '';
        
        abacagaAlphabet.forEach(letter => {
            const letterDiv = document.createElement('div');
            letterDiv.className = 'alphabet-letter';
            letterDiv.textContent = letter;
            letterDiv.title = `Huruf ${letter}`;
            alphabetGrid.appendChild(letterDiv);
        });
    }

    // Update alphabet preview based on jilid
    function updateAlphabetPreview() {
        const jilid = parseInt(jilidInput?.value) || 1;
        const alphabetLetters = document.querySelectorAll('.alphabet-letter');
        
        // Reset all letters
        alphabetLetters.forEach(letter => {
            letter.style.background = 'white';
            letter.style.color = 'var(--dark)';
            letter.style.borderColor = 'var(--primary-light)';
        });
        
        // Highlight letters based on jilid
        if (jilid >= 1 && jilid <= 3) {
            // Jilid 1-3: A-M
            const earlyLetters = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L', 'M'];
            alphabetLetters.forEach(letter => {
                if (earlyLetters.includes(letter.textContent)) {
                    letter.style.background = 'var(--secondary)';
                    letter.style.color = 'white';
                    letter.style.borderColor = 'var(--accent)';
                }
            });
        } else if (jilid >= 4 && jilid <= 6) {
            // Jilid 4-6: N-Z
            const lateLetters = ['N', 'O', 'P', 'Q', 'R', 'S', 'T', 'U', 'V', 'W', 'X', 'Y', 'Z'];
            alphabetLetters.forEach(letter => {
                if (lateLetters.includes(letter.textContent)) {
                    letter.style.background = 'var(--secondary)';
                    letter.style.color = 'white';
                    letter.style.borderColor = 'var(--accent)';
                }
            });
        } else if (jilid > 6) {
            // Jilid 7+: semua huruf
            alphabetLetters.forEach(letter => {
                letter.style.background = 'var(--secondary)';
                letter.style.color = 'white';
                letter.style.borderColor = 'var(--accent)';
            });
        }
    }

    // Initialize alphabet preview
    generateAlphabetPreview();
    updateAlphabetPreview();

    // Add tooltips to table rows on hover
    document.addEventListener('DOMContentLoaded', function() {
        const tableRows = document.querySelectorAll('.table tbody tr');
        tableRows.forEach(row => {
            row.addEventListener('mouseenter', function() {
                this.style.cursor = 'pointer';
            });
        });
    });
</script>

</body>
</html>