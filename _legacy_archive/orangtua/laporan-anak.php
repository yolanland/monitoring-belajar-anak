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

// filter tahun (optional)
$tahun = $_GET['tahun'] ?? "";

// ambil daftar tahun laporan anak ini
$tahunList = $conn->query("
    SELECT DISTINCT YEAR(tanggal_laporan) AS tahun
    FROM laporan
    WHERE id_anak = '$id_anak'
    ORDER BY tahun DESC
");

// query laporan anak
if ($tahun == "") {
    $sql = "
        SELECT l.*, g.nama AS nama_guru 
        FROM laporan l
        LEFT JOIN guru g ON l.id_guru = g.id_guru
        WHERE l.id_anak = '$id_anak'
        ORDER BY l.tanggal_laporan DESC
    ";
} else {
    $sql = "
        SELECT l.*, g.nama AS nama_guru 
        FROM laporan l
        LEFT JOIN guru g ON l.id_guru = g.id_guru
        WHERE l.id_anak = '$id_anak'
        AND YEAR(l.tanggal_laporan) = '$tahun'
        ORDER BY l.tanggal_laporan DESC
    ";
}

$laporan = $conn->query($sql);
$totalLaporan = $laporan->num_rows;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Laporan Anak - Dashboard Orang Tua</title>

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

    /* FILTER CARD */
    .filter-card {
        background: white;
        border-radius: var(--radius);
        padding: 25px;
        margin-bottom: 30px;
        box-shadow: var(--shadow);
        border-top: 4px solid var(--primary);
    }

    .filter-header {
        color: var(--primary);
        margin-bottom: 20px;
        font-weight: 700;
        font-size: 1.3rem;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .filter-group {
        display: flex;
        align-items: end;
        gap: 15px;
        flex-wrap: wrap;
    }

    .filter-label {
        font-weight: 600;
        color: var(--dark);
        margin-bottom: 8px;
        display: block;
        font-size: 0.95rem;
    }

    .filter-select {
        padding: 12px 16px;
        border: 2px solid #e2e8f0;
        border-radius: var(--radius);
        font-size: 0.95rem;
        transition: var(--transition);
        width: 200px;
        background-color: white;
        cursor: pointer;
    }

    .filter-select:focus {
        outline: none;
        border-color: var(--primary);
        box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1);
    }

    /* YEAR BADGE */
    .year-badge {
        background: var(--primary);
        color: white;
        border-radius: 20px;
        padding: 8px 16px;
        font-size: 0.9rem;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    /* TABLE CONTAINER */
    .table-container {
        background: white;
        border-radius: var(--radius);
        padding: 25px;
        box-shadow: var(--shadow);
        margin-bottom: 30px;
        border-top: 4px solid var(--primary);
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

    .btn-view {
        background: var(--primary);
        color: white;
    }

    .btn-view:hover {
        background: var(--primary-dark);
        color: white;
        transform: translateY(-2px);
        box-shadow: var(--shadow);
    }

    .btn-download {
        background: var(--secondary);
        color: #333;
    }

    .btn-download:hover {
        background: var(--accent);
        color: #333;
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

    /* ACTION BUTTONS CONTAINER */
    .action-buttons {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
        justify-content: flex-start;
    }

    /* FILE INFO */
    .file-info {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .file-icon {
        color: var(--primary);
        font-size: 1.2rem;
    }

    .file-name {
        font-weight: 500;
        color: var(--dark);
        font-size: 0.9rem;
    }

    /* DATE INFO */
    .date-info {
        color: var(--dark);
        font-size: 0.9rem;
        font-weight: 500;
    }

    .guru-info {
        color: var(--primary);
        font-weight: 600;
        font-size: 0.9rem;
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

        .info-card, .filter-card, .table-container {
            padding: 20px;
        }

        .info-grid {
            grid-template-columns: repeat(2, 1fr);
        }

        .filter-group {
            flex-direction: column;
            align-items: stretch;
        }

        .filter-select {
            width: 100%;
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
    }

    @media (max-width: 480px) {
        .content {
            padding: 15px;
            padding-bottom: 70px;
        }

        .page-header {
            padding: 18px;
        }

        .info-card, .filter-card, .table-container {
            padding: 15px;
        }

        .info-grid {
            grid-template-columns: 1fr;
        }

        .action-buttons {
            flex-direction: column;
            gap: 5px;
        }

        .btn-action {
            width: 100%;
            justify-content: center;
        }
    }

    /* ANIMATIONS */
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(25px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .info-card, .filter-card, .table-container {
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
                <a class="nav-link" href="nilai-anak.php">
                    <i class="fas fa-clipboard-check"></i>
                    <span>Nilai Anak</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link active" href="laporan-anak.php">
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
            <i class="fas fa-file-alt"></i>
            <span>Laporan Anak</span>
        </div>
        <button class="menu-toggle" id="menuToggle">
            <i class="fas fa-bars"></i>
        </button>
    </div>

    <div class="content">
        <!-- Page Header -->
        <div class="page-header">
            <h1 class="page-title">Laporan Anak</h1>
            <p class="page-description">Pantau laporan perkembangan belajar <?= htmlspecialchars($anak['nama_anak']) ?></p>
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
                    <span class="info-value"><?= htmlspecialchars($anak['nomor_induk']) ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Total Laporan</span>
                    <span class="info-value" style="color: var(--primary); font-weight: 800;"><?= $totalLaporan ?></span>
                </div>
            </div>
        </div>

        <!-- Filter Card -->
        <div class="filter-card">
            <div class="filter-header">
                <i class="fas fa-filter"></i> Filter Laporan
            </div>
            <div class="filter-group">
                <div>
                    <label class="filter-label">Filter Berdasarkan Tahun</label>
                    <select name="tahun" class="filter-select" onchange="window.location.href='?tahun='+this.value">
                        <option value="">Semua Tahun</option>
                        <?php 
                        $tahunList->data_seek(0);
                        while($t = $tahunList->fetch_assoc()): 
                        ?>
                            <option value="<?= $t['tahun'] ?>" <?= $tahun==$t['tahun']?'selected':'' ?>>
                                Tahun <?= $t['tahun'] ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
            </div>
            <?php if ($tahun): ?>
                <div class="mt-3">
                    <span class="year-badge">
                        <i class="fas fa-calendar"></i>
                        Menampilkan laporan tahun <?= $tahun ?>
                    </span>
                </div>
            <?php endif; ?>
        </div>

        <!-- Table Container -->
        <div class="table-container">
            <?php if ($totalLaporan == 0): ?>
                <div class="empty-state">
                    <i class="fas fa-file-alt"></i>
                    <h4>Belum ada laporan</h4>
                    <p>Belum ada laporan untuk <?= htmlspecialchars($anak['nama_panggilan'] ?? 'anak Anda') ?>.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Tanggal Laporan</th>
                                <th>Guru Pembuat</th>
                                <th>File Laporan</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $no = 1;
                            $laporan->data_seek(0);
                            while($l = $laporan->fetch_assoc()): 
                            ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td>
                                    <div class="date-info">
                                        <?= date('d/m/Y', strtotime($l['tanggal_laporan'])) ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="guru-info">
                                        <i class="fas fa-user-graduate me-1"></i>
                                        <?= htmlspecialchars($l['nama_guru'] ?? '-') ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="file-info">
                                        <i class="fas fa-file-pdf file-icon"></i>
                                        <span class="file-name">
                                            <?= htmlspecialchars($l['file_laporan']) ?>
                                        </span>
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
                <div style="margin-top: 20px; padding-top: 15px; border-top: 1px solid #e2e8f0; font-size: 0.9rem; color: var(--gray); display: flex; align-items: center; gap: 8px;">
                    <i class="fas fa-info-circle" style="color: var(--primary);"></i>
                    Total <strong><?= $totalLaporan ?></strong> laporan ditemukan 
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
    <a href="dashboard.php" class="mobile-nav-item">
        <i class="fas fa-home"></i>
        <span>Home</span>
    </a>
    <a href="nilai-anak.php" class="mobile-nav-item">
        <i class="fas fa-clipboard-check"></i>
        <span>Nilai Anak</span>
    </a>
    <a href="laporan-anak.php" class="mobile-nav-item active">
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

    // File type detection and icon change
    document.addEventListener('DOMContentLoaded', function() {
        const fileIcons = document.querySelectorAll('.file-icon');
        fileIcons.forEach(icon => {
            const fileName = icon.nextElementSibling.textContent.toLowerCase();
            
            if (fileName.includes('.pdf')) {
                icon.className = 'fas fa-file-pdf file-icon';
                icon.style.color = '#ef4444';
            } else if (fileName.includes('.doc') || fileName.includes('.docx')) {
                icon.className = 'fas fa-file-word file-icon';
                icon.style.color = '#2563eb';
            } else if (fileName.includes('.xls') || fileName.includes('.xlsx')) {
                icon.className = 'fas fa-file-excel file-icon';
                icon.style.color = '#16a34a';
            } else if (fileName.includes('.jpg') || fileName.includes('.jpeg') || fileName.includes('.png')) {
                icon.className = 'fas fa-file-image file-icon';
                icon.style.color = '#8b5cf6';
            } else {
                icon.className = 'fas fa-file-alt file-icon';
                icon.style.color = 'var(--primary)';
            }
        });
    });

    // Add animation delay to table rows
    document.addEventListener('DOMContentLoaded', function() {
        const rows = document.querySelectorAll('.table tbody tr');
        rows.forEach((row, index) => {
            row.style.animationDelay = `${index * 0.05}s`;
        });
    });
</script>

</body>
</html>