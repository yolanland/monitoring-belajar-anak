<?php
session_start();
include "../koneksi.php";

// pastikan orangtua login
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'orangtua') {
    header("Location: ../login.php");
    exit();
}

// ambil session anak & ortu (support id_orangtua / id_ortu)
$id_anak = $_SESSION['id_anak'] ?? null;
$id_ortu = $_SESSION['id_orangtua'] ?? $_SESSION['id_ortu'] ?? null;

if (!$id_anak || !$id_ortu) {
    die("Session anak/orangtua tidak ditemukan.");
}

// ==========================
// DATA ORANGTUA - DISESUAIKAN DENGAN DATABASE
// ==========================
$orangtua = $conn->query("SELECT * FROM orang_tua WHERE id_ortu='$id_ortu'")->fetch_assoc();
$nama_ortu = $orangtua['nama_ortu'] ?? 'Orang Tua';
$user_role = 'Orang Tua';

// ambil data anak untuk ditampilkan
$qAnak = $conn->prepare("
    SELECT anak.*, kelas.nama_kelas 
    FROM anak 
    LEFT JOIN kelas ON anak.id_kelas = kelas.id_kelas
    WHERE anak.id_anak = ? AND anak.id_ortu = ?
");
$qAnak->bind_param("ii", $id_anak, $id_ortu);
$qAnak->execute();
$anak = $qAnak->get_result()->fetch_assoc();

if (!$anak) {
    die("Data anak tidak ditemukan.");
}

// Hitung total penilaian per jenis
$id_anak = $anak['id_anak'];
$total_umum = $conn->query("SELECT COUNT(*) as total FROM penilaian_umum WHERE id_anak = '$id_anak'")->fetch_assoc()['total'] ?? 0;
$total_iqro = $conn->query("SELECT COUNT(*) as total FROM penilaian_iqro WHERE id_anak = '$id_anak'")->fetch_assoc()['total'] ?? 0;
$total_abacaga = $conn->query("SELECT COUNT(*) as total FROM penilaian_abacaga WHERE id_anak = '$id_anak'")->fetch_assoc()['total'] ?? 0;

// Tanggal terbaru per jenis
$last_umum = $conn->query("SELECT MAX(tanggal_nilai) as last_date FROM penilaian_umum WHERE id_anak = '$id_anak'")->fetch_assoc()['last_date'] ?? '-';
$last_iqro = $conn->query("SELECT MAX(tanggal_nilai) as last_date FROM penilaian_iqro WHERE id_anak = '$id_anak'")->fetch_assoc()['last_date'] ?? '-';
$last_abacaga = $conn->query("SELECT MAX(tanggal_nilai) as last_date FROM penilaian_abacaga WHERE id_anak = '$id_anak'")->fetch_assoc()['last_date'] ?? '-';

// Total semua penilaian
$total_semua = $total_umum + $total_iqro + $total_abacaga;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Nilai Anak - Dashboard Orang Tua</title>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.0/dist/css/bootstrap.min.css">
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.0/dist/js/bootstrap.bundle.min.js"></script>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>
    :root {
        --primary: #10b981;           /* Green dari guru */
        --primary-dark: #059669;      /* Dark Green */
        --primary-light: #a7f3d0;     /* Light Green */
        --secondary: #fbbf24;         /* Yellow */
        --accent: #f59e0b;            /* Darker yellow */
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
        background: #f0f9ff;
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

    /* Avatar placeholder untuk orangtua (karena tidak ada foto di database) */
    .profile-picture-placeholder {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.2);
        display: flex;
        align-items: center;
        justify-content: center;
        border: 2px solid white;
        color: white;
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

    .profile-picture {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid white;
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
    }

    .page-title {
        color: var(--primary);
        margin-bottom: 8px;
        font-weight: 700;
        font-size: 1.8rem;
    }

    .page-description {
        color: var(--gray);
        margin-bottom: 0;
        font-size: 1.1rem;
    }

    /* INFO CARD */
    .info-card {
        background: white;
        border-radius: var(--radius);
        padding: 25px;
        margin-bottom: 30px;
        box-shadow: var(--shadow);
        border-left: 5px solid var(--secondary);
    }

    .info-card h4 {
        color: var(--primary);
        margin-bottom: 20px;
        font-weight: 700;
        font-size: 1.3rem;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .info-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 20px;
        margin-top: 20px;
    }

    .info-item {
        display: flex;
        flex-direction: column;
        padding: 15px;
        background: #f8fafc;
        border-radius: 8px;
        transition: var(--transition);
    }

    .info-item:hover {
        transform: translateY(-3px);
        box-shadow: var(--shadow);
    }

    .info-label {
        font-size: 0.85rem;
        color: var(--gray);
        margin-bottom: 8px;
        font-weight: 500;
    }

    .info-value {
        font-size: 1.1rem;
        font-weight: 600;
        color: var(--dark);
    }

    /* STATISTICS CARDS */
    .stats-cards {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }

    .stat-card {
        background: white;
        border-radius: var(--radius);
        padding: 20px;
        box-shadow: var(--shadow);
        display: flex;
        align-items: center;
        gap: 15px;
        border-top: 4px solid transparent;
        transition: var(--transition);
    }

    .stat-card:hover {
        transform: translateY(-3px);
        box-shadow: var(--shadow-lg);
    }

    .stat-card.umum {
        border-top-color: #10b981;
    }

    .stat-card.iqro {
        border-top-color: #3b82f6;
    }

    .stat-card.abacaga {
        border-top-color: #8b5cf6;
    }

    .stat-card.all {
        border-top-color: var(--primary);
    }

    .stat-icon {
        width: 50px;
        height: 50px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.3rem;
        color: white;
    }

    .stat-icon.umum {
        background: #10b981;
    }

    .stat-icon.iqro {
        background: #3b82f6;
    }

    .stat-icon.abacaga {
        background: #8b5cf6;
    }

    .stat-icon.all {
        background: var(--primary);
    }

    .stat-content {
        flex: 1;
    }

    .stat-title {
        font-size: 0.9rem;
        color: var(--gray);
        margin-bottom: 4px;
    }

    .stat-value {
        font-size: 1.4rem;
        font-weight: 700;
        color: var(--dark);
        margin-bottom: 5px;
    }

    .stat-date {
        font-size: 0.8rem;
        color: var(--gray);
        display: flex;
        align-items: center;
        gap: 4px;
    }

    .stat-date i {
        font-size: 0.7rem;
    }

    /* NAVIGATION CARDS */
    .nav-cards {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 25px;
        margin-bottom: 30px;
    }

    .nav-card {
        background: white;
        border-radius: var(--radius);
        padding: 25px;
        box-shadow: var(--shadow);
        transition: var(--transition);
        text-decoration: none;
        display: flex;
        align-items: center;
        gap: 20px;
        border-top: 4px solid transparent;
    }

    .nav-card:hover {
        transform: translateY(-5px);
        box-shadow: var(--shadow-lg);
    }

    .nav-card.umum {
        border-top-color: #10b981;
    }

    .nav-card.iqro {
        border-top-color: #3b82f6;
    }

    .nav-card.abacaga {
        border-top-color: #8b5cf6;
    }

    .nav-card-icon {
        width: 60px;
        height: 60px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
        color: white;
    }

    .nav-card-icon.umum {
        background: #10b981;
    }

    .nav-card-icon.iqro {
        background: #3b82f6;
    }

    .nav-card-icon.abacaga {
        background: #8b5cf6;
    }

    .nav-card-content h4 {
        color: var(--dark);
        margin-bottom: 8px;
        font-weight: 700;
        font-size: 1.2rem;
    }

    .nav-card-content p {
        color: var(--gray);
        font-size: 0.9rem;
        margin-bottom: 0;
    }

    /* TIPS CARD */
    .tips-card {
        background: white;
        border-radius: var(--radius);
        padding: 25px;
        box-shadow: var(--shadow);
        border-top: 4px solid #fbbf24;
    }

    .tips-card h4 {
        color: #f59e0b;
        margin-bottom: 20px;
        font-weight: 700;
        font-size: 1.3rem;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .tips-list {
        list-style: none;
        padding: 0;
        margin: 0;
    }

    .tips-list li {
        padding: 12px 0;
        border-bottom: 1px solid #f1f5f9;
        display: flex;
        align-items: flex-start;
        gap: 15px;
    }

    .tips-list li:last-child {
        border-bottom: none;
    }

    .tips-list i {
        color: #10b981;
        margin-top: 2px;
        font-size: 0.9rem;
    }

    .tips-list span {
        color: var(--dark);
        font-size: 0.95rem;
        flex: 1;
    }

    /* EMPTY STATE */
    .empty-state {
        text-align: center;
        padding: 40px 20px;
        color: var(--gray);
        background: white;
        border-radius: var(--radius);
        box-shadow: var(--shadow);
        margin-bottom: 30px;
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
            padding-bottom: 80px;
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
        }

        .page-title {
            font-size: 1.5rem;
        }

        .info-card, .stats-cards, .nav-cards, .tips-card {
            padding: 20px;
        }

        .info-grid {
            grid-template-columns: repeat(2, 1fr);
        }

        .stats-cards {
            grid-template-columns: repeat(2, 1fr);
        }

        .nav-cards {
            grid-template-columns: 1fr;
        }

        .mobile-nav {
            display: flex;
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

        .info-card, .stats-cards, .nav-cards, .tips-card {
            padding: 15px;
        }

        .info-grid, .stats-cards {
            grid-template-columns: 1fr;
        }

        .nav-card {
            flex-direction: column;
            text-align: center;
            gap: 15px;
        }

        .mobile-nav {
            padding: 10px 0;
        }

        .mobile-nav-item {
            font-size: 0.75rem;
            padding: 6px 8px;
        }

        .mobile-nav-item i {
            font-size: 1.2rem;
        }
    }

    /* ANIMATIONS */
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(25px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .info-card, .stats-cards, .nav-cards, .tips-card {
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
            <i class="fas fa-users"></i>
            <span>Dashboard Orang Tua</span>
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
                <a class="nav-link active" href="nilai-anak.php">
                    <i class="fas fa-clipboard-check"></i>
                    <span>Nilai Anak</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="laporan-anak.php">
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
    
    <!-- PREVIEW PROFIL -->
    <div class="sidebar-user">
        <div class="user-info">

            <?php if (!empty($anak['foto'])): ?>
                <img src="../assets/img/anak/<?= $anak['foto'] ?>" 
                    class="profile-picture">
            <?php else: ?>
                <div class="profile-picture-placeholder">
                    <i class="fas fa-child"></i>
                </div>
            <?php endif; ?>

            <div class="user-details">
                <div class="user-name">
                    <?= htmlspecialchars($anak['nama_anak']) ?>
                </div>
                <div class="user-role">
                    Anak Didik — <?= htmlspecialchars($anak['nama_kelas'] ?? '-') ?>
                </div>
            </div>
        </div>
    </div>

</div>

<!-- Main Content -->
<div class="main-content">
    <!-- Top Bar for Mobile -->
    <div class="top-bar">
        <div class="top-bar-brand">
            <i class="fas fa-clipboard-check"></i>
            <span>Nilai Anak</span>
        </div>
        <button class="menu-toggle" id="menuToggle">
            <i class="fas fa-bars"></i>
        </button>
    </div>

    <div class="content">
        <!-- Page Header -->
        <div class="page-header">
            <h1 class="page-title">Nilai Anak 📊</h1>
            <p class="page-description">Pantau perkembangan dan penilaian <?= htmlspecialchars($anak['nama_anak']) ?></p>
        </div>

        <!-- Info Card - Data Anak -->
        <div class="info-card">
            <h4><i class="fas fa-child"></i> Informasi Anak</h4>
            <div class="info-grid">
                <div class="info-item">
                    <span class="info-label">Nama Anak</span>
                    <span class="info-value"><?= htmlspecialchars($anak['nama_anak']) ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Kelas</span>
                    <span class="info-value"><?= htmlspecialchars($anak['nama_kelas'] ?? '-') ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Nomor Induk</span>
                    <span class="info-value"><?= htmlspecialchars($anak['nomor_induk'] ?? '-') ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Total Penilaian</span>
                    <span class="info-value" style="color: var(--primary); font-weight: 800;"><?= $total_semua ?></span>
                </div>
            </div>
        </div>

        <!-- Navigation Cards -->
        <div class="nav-cards">
            <a href="nilai-umum-anak.php?id_anak=<?= $anak['id_anak'] ?>" class="nav-card umum">
                <div class="nav-card-icon umum">
                    <i class="fas fa-clipboard-list"></i>
                </div>
                <div class="nav-card-content">
                    <h4>Penilaian Umum</h4>
                    <p>Lihat penilaian perkembangan motorik, kognitif, sosial, dan aspek lainnya</p>
                </div>
            </a>
            
            <a href="nilai-iqro-anak.php?id_anak=<?= $anak['id_anak'] ?>" class="nav-card iqro">
                <div class="nav-card-icon iqro">
                    <i class="fas fa-book-quran"></i>
                </div>
                <div class="nav-card-content">
                    <h4>Penilaian IQRO</h4>
                    <p>Pantau perkembangan pembelajaran IQRO anak Anda</p>
                </div>
            </a>
            
            <a href="nilai-abacaga-anak.php?id_anak=<?= $anak['id_anak'] ?>" class="nav-card abacaga">
                <div class="nav-card-icon abacaga">
                    <i class="fas fa-font"></i>
                </div>
                <div class="nav-card-content">
                    <h4>Penilaian ABACAGA</h4>
                    <p>Lihat perkembangan kemampuan membaca ABACAGA anak</p>
                </div>
            </a>
        </div>

        <!-- Tips Card -->
        <div class="tips-card">
            <h4><i class="fas fa-lightbulb"></i> Tips untuk Orang Tua</h4>
            <ul class="tips-list">
                <li>
                    <i class="fas fa-check-circle"></i>
                    <span>Periksa penilaian anak secara berkala untuk memantau perkembangan</span>
                </li>
                <li>
                    <i class="fas fa-check-circle"></i>
                    <span>Diskusikan dengan guru jika ada aspek yang perlu ditingkatkan</span>
                </li>
                <li>
                    <i class="fas fa-check-circle"></i>
                    <span>Berikan apresiasi untuk pencapaian yang telah diraih anak</span>
                </li>
            </ul>
        </div>
    </div>
</div>

<!-- Mobile Navigation -->
<div class="mobile-nav">
    <a href="dashboard.php" class="mobile-nav-item">
        <i class="fas fa-home"></i>
        <span>Home</span>
    </a>
    <a href="nilai-anak.php" class="mobile-nav-item active">
        <i class="fas fa-clipboard-check"></i>
        <span>Nilai</span>
    </a>
    <a href="laporan-anak.php" class="mobile-nav-item">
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

    // Add hover effect to navigation cards
    const navCards = document.querySelectorAll('.nav-card');
    navCards.forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-5px)';
            this.style.boxShadow = '0 10px 15px rgba(0, 0, 0, 0.1)';
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
            this.style.boxShadow = '0 4px 6px rgba(0, 0, 0, 0.1)';
        });
    });

    // Add hover effect to stat cards
    const statCards = document.querySelectorAll('.stat-card');
    statCards.forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-3px)';
            this.style.boxShadow = '0 10px 15px rgba(0, 0, 0, 0.1)';
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
            this.style.boxShadow = '0 4px 6px rgba(0, 0, 0, 0.1)';
        });
    });

    // Add animation delay to cards
    document.addEventListener('DOMContentLoaded', function() {
        const cards = document.querySelectorAll('.info-item, .stat-card, .nav-card');
        cards.forEach((card, index) => {
            card.style.animationDelay = `${index * 0.05}s`;
        });
    });

    // Format date in stat cards
    document.addEventListener('DOMContentLoaded', function() {
        const dateElements = document.querySelectorAll('.stat-date');
        dateElements.forEach(el => {
            const text = el.textContent;
            if (text.includes('Terakhir:')) {
                const dateText = text.split(':')[1].trim();
                if (dateText !== 'Belum ada') {
                    const [day, month, year] = dateText.split('/');
                    const monthNames = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 
                                       'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
                    const formattedDate = `${day} ${monthNames[parseInt(month)-1]} ${year}`;
                    el.innerHTML = `<i class="fas fa-clock"></i> Terakhir: ${formattedDate}`;
                }
            }
        });
    });
</script>

</body>
</html>