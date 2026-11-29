<?php
session_start();
include "../koneksi.php";

// pastikan orangtua login
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'orangtua') {
    header("Location: ../login.php");
    exit();
}

// ambil session anak & ortu (support id_orangtua / id_ortu)
$id_anak_get = $_GET['id_anak'] ?? null;
$id_anak = $id_anak_get ? intval($id_anak_get) : ($_SESSION['id_anak'] ?? null);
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

// Query data penilaian ABACAGA
$q = $conn->prepare("
    SELECT tanggal_nilai, jilid, halaman, nilai, deskripsi, catatan_guru
    FROM penilaian_abacaga
    WHERE id_anak = ?
    ORDER BY tanggal_nilai DESC
");
$q->bind_param("i", $id_anak);
$q->execute();
$data = $q->get_result();

// Hitung statistik
$total_nilai = $data->num_rows;
$data->data_seek(0); // Reset pointer untuk penggunaan nanti

// Hitung progress ABACAGA
$progress_query = $conn->prepare("
    SELECT jilid, COUNT(*) as total FROM penilaian_abacaga 
    WHERE id_anak = ? AND nilai = 'LANCAR' 
    GROUP BY jilid 
    ORDER BY jilid DESC 
    LIMIT 1
");
$progress_query->bind_param("i", $id_anak);
$progress_query->execute();
$progress_result = $progress_query->get_result();
$last_jilid = $progress_result->num_rows > 0 ? $progress_result->fetch_assoc()['jilid'] : 'Belum ada';

// Warna untuk nilai
$warna_nilai = [
    'LANCAR' => '#10b981',  // Green
    'ULANGI' => '#ef4444'   // Red
];

// Opsi nilai
$opsi_nilai = [
    'LANCAR' => 'Lancar',
    'ULANGI' => 'Ulangi'
];

// Huruf per jilid untuk visualisasi
$huruf_per_jilid = [
    1 => ['A', 'B', 'C', 'D', 'E'],
    2 => ['F', 'G', 'H', 'I', 'J'],
    3 => ['K', 'L', 'M', 'N', 'O'],
    4 => ['P', 'Q', 'R', 'S', 'T'],
    5 => ['U', 'V', 'W', 'X', 'Y', 'Z']
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Penilaian ABACAGA - Dashboard Orang Tua</title>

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
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 15px;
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
        border-left: 5px solid #8b5cf6;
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

    /* TABLE CONTAINER */
    .table-container {
        background: white;
        border-radius: var(--radius);
        padding: 25px;
        box-shadow: var(--shadow);
        margin-bottom: 30px;
        border-top: 4px solid #8b5cf6;
    }

    .table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 0;
    }

    .table th {
        background: #8b5cf6;
        color: white;
        font-weight: 600;
        padding: 15px;
        text-align: center;
        border: none;
        position: sticky;
        top: 0;
    }

    .table td {
        padding: 15px;
        border-bottom: 1px solid #e2e8f0;
        vertical-align: middle;
        text-align: center;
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
    .btn {
        padding: 10px 20px;
        border-radius: var(--radius);
        font-weight: 600;
        transition: var(--transition);
        border: none;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        text-decoration: none;
        font-size: 0.9rem;
    }

    .btn-primary {
        background: var(--primary);
        color: white;
    }

    .btn-primary:hover {
        background: var(--primary-dark);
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

    /* LEGEND */
    .legend-container {
        background: #f8fafc;
        border-radius: var(--radius);
        padding: 15px 20px;
        margin-bottom: 20px;
        display: flex;
        flex-wrap: wrap;
        gap: 15px;
        align-items: center;
        border: 1px solid #e2e8f0;
    }

    .legend-item {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .legend-color {
        width: 16px;
        height: 16px;
        border-radius: 4px;
    }

    .legend-label {
        font-size: 0.85rem;
        color: var(--dark);
    }

    /* PROGRESS BAR */
    .progress-container {
        margin: 15px 0;
    }

    .progress-label {
        display: flex;
        justify-content: space-between;
        margin-bottom: 8px;
        font-size: 0.9rem;
        color: var(--gray);
    }

    .progress-bar {
        height: 10px;
        background: #e2e8f0;
        border-radius: 5px;
        overflow: hidden;
    }

    .progress-fill {
        height: 100%;
        background: linear-gradient(90deg, #8b5cf6, #7c3aed);
        border-radius: 5px;
        transition: width 0.5s ease;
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

        .info-card, .stats-card, .table-container {
            padding: 20px;
        }

        .info-grid, .stats-grid {
            grid-template-columns: repeat(2, 1fr);
        }

        .alphabet-grid {
            grid-template-columns: repeat(8, 1fr);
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

        .legend-container {
            padding: 12px 15px;
            gap: 10px;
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

        .info-card, .stats-card, .table-container {
            padding: 15px;
        }

        .info-grid, .stats-grid {
            grid-template-columns: 1fr;
        }

        .alphabet-grid {
            grid-template-columns: repeat(6, 1fr);
        }

        .table {
            font-size: 0.85rem;
        }

        .table th, .table td {
            padding: 8px 6px;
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

        .legend-container {
            flex-direction: column;
            align-items: flex-start;
            gap: 8px;
        }
    }

    /* ANIMATIONS */
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(25px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .info-card, .stats-card, .table-container, .alphabet-visualization {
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
                <h1 class="page-title">Penilaian ABACAGA</h1>
                <p class="page-description">Pantau perkembangan membaca ABACAGA <?= htmlspecialchars($anak['nama_anak']) ?></p>
            </div>
            <a href="nilai-anak.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Kembali
            </a>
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
                    <span class="info-label">Total Penilaian</span>
                    <span class="info-value" style="color: #8b5cf6; font-weight: 800;"><?= $total_nilai ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Jilid Tertinggi</span>
                    <span class="info-value">
                        <?php if ($last_jilid != 'Belum ada'): ?>
                            Jilid <?= $last_jilid ?>
                        <?php else: ?>
                            <?= $last_jilid ?>
                        <?php endif; ?>
                    </span>
                </div>
            </div>
        </div>

        <!-- Table Container -->
        <div class="table-container">
            <!-- Legend -->
            <div class="legend-container">
                <div class="legend-item">
                    <span class="legend-label">LANCAR (Telah menguasai dengan baik)</span>
                </div>
                <div class="legend-item">
                    <span class="legend-label">ULANGI (Perlu pengulangan pembelajaran)</span>
                </div>
            </div>

            <?php if ($total_nilai == 0): ?>
                <div class="empty-state">
                    <i class="fas fa-book-open"></i>
                    <h4>Belum ada penilaian ABACAGA</h4>
                    <p>Belum ada data pembelajaran ABACAGA untuk <?= htmlspecialchars($anak['nama_anak']) ?>.</p>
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
                            <?php 
                            $no = 1;
                            while ($r = $data->fetch_assoc()): 
                            ?>
                            <tr>
                                <td>
                                    <div style="font-weight: 600; color: var(--dark);">
                                        <?= date('d/m/Y', strtotime($r['tanggal_nilai'])) ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="jilid-badge">
                                        Jilid <?= $r['jilid'] ?>
                                    </span>
                                </td>
                                <td>
                                    <div style="font-weight: 600; color: var(--dark);">
                                        <?= $r['halaman'] ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="nilai-badge nilai-<?= strtolower($r['nilai']) ?>">
                                        <?= $r['nilai'] ?>
                                    </span>
                                </td>
                                <td style="text-align: left;">
                                    <?php if ($r['deskripsi']): ?>
                                        <div style="max-width: 200px; word-wrap: break-word; font-size: 0.9rem;">
                                            <?= nl2br(htmlspecialchars($r['deskripsi'])) ?>
                                        </div>
                                    <?php else: ?>
                                        <span style="color: var(--gray); font-style: italic;">-</span>
                                    <?php endif; ?>
                                </td>
                                <td style="text-align: left;">
                                    <?php if ($r['catatan_guru']): ?>
                                        <div style="max-width: 200px; word-wrap: break-word; font-size: 0.9rem;">
                                            <?= nl2br(htmlspecialchars($r['catatan_guru'])) ?>
                                        </div>
                                    <?php else: ?>
                                        <span style="color: var(--gray); font-style: italic;">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Summary -->
                <div style="margin-top: 20px; padding-top: 15px; border-top: 1px solid #e2e8f0; font-size: 0.9rem; color: var(--gray); display: flex; align-items: center; gap: 8px;">
                    <i class="fas fa-info-circle" style="color: #8b5cf6;"></i>
                    Total <strong><?= $total_nilai ?></strong> sesi pembelajaran ABACAGA ditemukan
                </div>
            <?php endif; ?>
        </div>

        <!-- Tips Card -->
        <div class="info-card" style="border-left-color: #fbbf24;">
            <h4 style="color: #f59e0b;"><i class="fas fa-lightbulb"></i> Tips Pembelajaran ABACAGA di Rumah</h4>
            <div class="info-grid">
                <div class="info-item">
                    <span class="info-label">🔤 Pengenalan Huruf</span>
                    <span class="info-value">Mulai dengan pengenalan bentuk dan bunyi setiap huruf</span>
                </div>
                <div class="info-item">
                    <span class="info-label">🧩 Permainan Huruf</span>
                    <span class="info-value">Gunakan puzzle atau kartu huruf untuk membuat belajar menyenangkan</span>
                </div>
                <div class="info-item">
                    <span class="info-label">📚 Membaca Bersama</span>
                    <span class="info-value">Ajak anak membaca buku sederhana dengan gambar dan teks besar</span>
                </div>
                <div class="info-item">
                    <span class="info-label">🏆 Reward System</span>
                    <span class="info-value">Berikan pujian atau stiker ketika anak berhasil mengenal huruf baru</span>
                </div>
            </div>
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

    // Generate alphabet visualization
    function generateAlphabetVisualization() {
        const alphabetGrid = document.getElementById('alphabetGrid');
        if (!alphabetGrid) return;
        
        // Huruf ABACAGA standar A-Z
        const abacagaAlphabet = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 
                                'K', 'L', 'M', 'N', 'O', 'P', 'Q', 'R', 'S', 'T', 
                                'U', 'V', 'W', 'X', 'Y', 'Z'];
        
        alphabetGrid.innerHTML = '';
        
        const lastJilid = <?= $last_jilid != 'Belum ada' ? $last_jilid : 0 ?>;
        
        abacagaAlphabet.forEach(letter => {
            const letterDiv = document.createElement('div');
            letterDiv.className = 'alphabet-letter';
            letterDiv.textContent = letter;
            letterDiv.title = `Huruf ${letter}`;
            
            // Tentukan status huruf berdasarkan jilid tertinggi
            const letterIndex = abacagaAlphabet.indexOf(letter);
            
            if (lastJilid >= 5) {
                // Semua huruf sudah dikuasai
                letterDiv.classList.add('mastered');
                letterDiv.title = `Huruf ${letter} - Sudah dikuasai`;
            } else if (letterIndex < lastJilid * 5) {
                // Huruf sudah dikuasai
                letterDiv.classList.add('mastered');
                letterDiv.title = `Huruf ${letter} - Sudah dikuasai`;
            } else if (letterIndex < (lastJilid + 1) * 5) {
                // Huruf sedang dipelajari
                letterDiv.classList.add('current');
                letterDiv.title = `Huruf ${letter} - Sedang dipelajari`;
            }
            
            alphabetGrid.appendChild(letterDiv);
        });
    }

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

    // Add tooltips to nilai badges
    document.addEventListener('DOMContentLoaded', function() {
        const badges = document.querySelectorAll('.nilai-badge');
        badges.forEach(badge => {
            const nilai = badge.textContent.trim();
            let tooltip = '';
            
            switch(nilai) {
                case 'LANCAR':
                    tooltip = 'Anak telah menguasai huruf/halaman dengan baik dan lancar';
                    break;
                case 'ULANGI':
                    tooltip = 'Anak perlu mengulang huruf/halaman untuk penguasaan yang lebih baik';
                    break;
                default:
                    tooltip = nilai;
            }
            
            badge.title = tooltip;
        });
    });

    // Add animation delay to table rows
    document.addEventListener('DOMContentLoaded', function() {
        const rows = document.querySelectorAll('.table tbody tr');
        rows.forEach((row, index) => {
            row.style.animationDelay = `${index * 0.05}s`;
        });
        
        // Animate alphabet letters
        const letters = document.querySelectorAll('.alphabet-letter');
        letters.forEach((letter, index) => {
            letter.style.animationDelay = `${index * 0.05}s`;
        });
    });

    // Animate progress bar on load
    document.addEventListener('DOMContentLoaded', function() {
        const progressFill = document.querySelector('.progress-fill');
        if (progressFill) {
            const width = progressFill.style.width;
            progressFill.style.width = '0';
            setTimeout(() => {
                progressFill.style.width = width;
            }, 300);
        }
        
        // Initialize alphabet visualization
        generateAlphabetVisualization();
    });

    // Add hover effect to alphabet letters
    document.addEventListener('DOMContentLoaded', function() {
        const alphabetLetters = document.querySelectorAll('.alphabet-letter');
        alphabetLetters.forEach(letter => {
            letter.addEventListener('mouseenter', function() {
                this.style.transform = 'scale(1.1)';
                this.style.boxShadow = '0 4px 8px rgba(0, 0, 0, 0.2)';
            });
            
            letter.addEventListener('mouseleave', function() {
                this.style.transform = 'scale(1)';
                this.style.boxShadow = 'none';
            });
        });
    });
</script>

</body>
</html>