<?php
session_start();
include "../koneksi.php";

// pastikan login orangtua
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'orangtua') {
    header("Location: ../login.php");
    exit();
}

// ambil session anak + ortu
$id_anak = $_SESSION['id_anak'] ?? null;
$id_ortu = $_SESSION['id_ortu'] ?? null;

if (!$id_anak || !$id_ortu) {
    echo "Session anak / orangtua tidak ditemukan";
    exit();
}

// ==========================
// DATA ORANGTUA - DISESUAIKAN DENGAN DATABASE
// ==========================
$orangtua = $conn->query("SELECT * FROM orang_tua WHERE id_ortu='$id_ortu'")->fetch_assoc();
$nama_ortu = $orangtua['nama_ortu'] ?? 'Orang Tua';
$user_role = 'Orang Tua';

// ambil data anak + pastikan memang anak dari orangtua ini
$qAnak = $conn->query("
    SELECT anak.*, kelas.nama_kelas 
    FROM anak 
    LEFT JOIN kelas ON anak.id_kelas = kelas.id_kelas
    WHERE anak.id_anak = '$id_anak'
      AND anak.id_ortu = '$id_ortu'
");

$anak = $qAnak->fetch_assoc();

if (!$anak) {
    echo "Data anak tidak ditemukan";
    exit();
}

$id_kelas = $anak['id_kelas'];

// ==============================
// hanya ambil tugas yang BELUM LEWAT DEADLINE
// ==============================
$tugas = $conn->query("
    SELECT tugas.*, guru.nama AS nama_guru 
    FROM tugas
    INNER JOIN guru ON tugas.id_guru = guru.id_guru
    WHERE tugas.id_kelas = '$id_kelas'
      AND tugas.deadline >= NOW()
    ORDER BY tugas.deadline ASC
");

// ==============================
// STATISTIK TUGAS
// ==============================

// total tugas aktif (belum lewat deadline)
$totalTugas = $conn->query("
    SELECT COUNT(*) AS jml
    FROM tugas
    WHERE id_kelas='$id_kelas'
      AND deadline >= NOW()
")->fetch_assoc()['jml'] ?? 0;

// tugas sedang berlangsung (belum lewat deadline)
$tugas_berlangsung = $conn->query("
    SELECT COUNT(*) AS jml
    FROM tugas
    WHERE id_kelas='$id_kelas'
      AND status='sedang berlangsung'
      AND deadline >= NOW()
")->fetch_assoc()['jml'] ?? 0;

// tugas mendekati deadline ≤ 2 hari
$tugas_mendekati = $conn->query("
    SELECT COUNT(*) AS jml
    FROM tugas
    WHERE id_kelas='$id_kelas'
      AND status='sedang berlangsung'
      AND deadline BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 2 DAY)
")->fetch_assoc()['jml'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard Orang Tua</title>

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

    .profile-picture {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        object-fit: cover;
        border: 2px solid white;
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
    }

    .info-label {
        font-size: 0.9rem;
        color: var(--gray);
        margin-bottom: 5px;
    }

    .info-value {
        font-size: 1.1rem;
        font-weight: 600;
        color: var(--dark);
    }

    /* STATS CARD */
    .stats-card {
        background: white;
        border-radius: var(--radius);
        padding: 25px;
        margin-bottom: 30px;
        box-shadow: var(--shadow);
        border-top: 4px solid var(--primary);
    }

    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
        gap: 20px;
    }

    .stat-item {
        text-align: center;
        padding: 20px;
        border-radius: var(--radius);
        background: #f0f9ff;
        transition: var(--transition);
    }

    .stat-item:hover {
        transform: translateY(-3px);
        box-shadow: var(--shadow);
    }

    .stat-item .stat-value {
        font-size: 2rem;
        font-weight: 800;
        color: var(--primary);
        margin-bottom: 5px;
    }

    .stat-item .stat-label {
        font-size: 0.9rem;
        color: var(--gray);
        font-weight: 500;
    }

    /* TUGAS CARD */
    .tugas-card {
        background: white;
        border-radius: var(--radius);
        padding: 20px;
        margin-bottom: 20px;
        box-shadow: var(--shadow);
        transition: var(--transition);
        border-left: 4px solid var(--primary);
    }

    .tugas-card:hover {
        transform: translateY(-5px);
        box-shadow: var(--shadow-lg);
    }

    .tugas-card.urgent {
        border-left-color: #ef4444;
        background: #fef2f2;
    }

    .tugas-card.urgent .badge {
        background: #ef4444;
        color: white;
    }

    .tugas-title {
        font-weight: 600;
        font-size: 1.2rem;
        color: var(--dark);
        margin-bottom: 10px;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .tugas-meta {
        font-size: 0.9rem;
        color: var(--gray);
        margin-bottom: 10px;
        display: flex;
        flex-wrap: wrap;
        gap: 15px;
    }

    .tugas-meta-item {
        display: flex;
        align-items: center;
        gap: 5px;
    }

    .tugas-meta-item i {
        color: var(--primary);
    }

    .tugas-desc {
        font-size: 0.95rem;
        color: var(--dark);
        line-height: 1.5;
        margin-bottom: 15px;
    }

    .tugas-deadline {
        font-size: 0.9rem;
        color: #dc2626;
        font-weight: 500;
        padding: 8px 12px;
        background: #fef2f2;
        border-radius: var(--radius);
        display: inline-flex;
        align-items: center;
        gap: 8px;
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

        .info-card, .stats-card {
            padding: 20px;
        }

        .stats-grid {
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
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

        .info-card, .stats-card {
            padding: 15px;
        }

        .stats-grid {
            grid-template-columns: 1fr;
        }

        .tugas-card {
            padding: 15px;
        }

        .tugas-title {
            flex-direction: column;
            align-items: flex-start;
            gap: 10px;
        }
    }

    /* ANIMATIONS */
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(25px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .info-card, .stats-card, .tugas-card {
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
                <a class="nav-link active" href="dashboard.php">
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
            <i class="fas fa-users"></i>
            <span>Dashboard Orang Tua</span>
        </div>
        <button class="menu-toggle" id="menuToggle">
            <i class="fas fa-bars"></i>
        </button>
    </div>

    <div class="content">
        <!-- Page Header -->
        <div class="page-header">
            <h1 class="page-title">Dashboard Orang Tua</h1>
            <p class="page-description">Pantau perkembangan anak dan tugas <?= htmlspecialchars($anak['nama_anak'] ?? 'anak Anda') ?></p>
        </div>

        <!-- Stats Card -->
        <div class="stats-card">
            <div class="stats-grid">
                <div class="stat-item">
                    <div class="stat-value"><?= $totalTugas ?></div>
                    <div class="stat-label">Total Tugas Aktif</div>
                </div>
                <div class="stat-item">
                    <div class="stat-value"><?= $tugas_berlangsung ?></div>
                    <div class="stat-label">Sedang Berlangsung</div>
                </div>
                <div class="stat-item">
                    <div class="stat-value"><?= $tugas_mendekati ?></div>
                    <div class="stat-label">Mendekati Deadline</div>
                </div>
            </div>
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
                    <span class="info-label">Jenis Kelamin</span>
                    <span class="info-value"><?= htmlspecialchars($anak['jenis_kelamin']) ?></span>
                </div>
            </div>
        </div>

        <!-- Tugas Section -->
        <div class="info-card">
            <h4><i class="fas fa-tasks"></i> Tugas Aktif (Belum Melewati Deadline)</h4>
            
            <?php if ($totalTugas > 0): ?>
                <?php 
                $tugas->data_seek(0);
                while($t = $tugas->fetch_assoc()): 
                    // Check if deadline is near
                    $deadline = strtotime($t['deadline']);
                    $now = time();
                    $diff = $deadline - $now;
                    $daysLeft = floor($diff / (60 * 60 * 24));
                    $isUrgent = $daysLeft >= 0 && $daysLeft <= 2 && $t['status'] == 'sedang berlangsung';
                ?>
                <div class="tugas-card <?= $isUrgent ? 'urgent' : '' ?>">
                    <div class="tugas-title">
                        <?= htmlspecialchars($t['judul']) ?>
                        <?php if ($isUrgent): ?>
                            <span class="badge">Urgent!</span>
                        <?php else: ?>
                            <span class="badge bg-primary"><?= $t['status'] == 'selesai' ? 'Selesai' : 'Aktif' ?></span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="tugas-meta">
                        <div class="tugas-meta-item">
                            <i class="fas fa-user-graduate"></i>
                            <span>Guru: <?= htmlspecialchars($t['nama_guru']) ?></span>
                        </div>
                        <div class="tugas-meta-item">
                            <i class="fas fa-calendar"></i>
                            <span>Deadline: <?= date('d/m/Y H:i', strtotime($t['deadline'])) ?></span>
                        </div>
                        <div class="tugas-meta-item">
                            <i class="fas fa-clock"></i>
                            <span>
                                <?php if ($daysLeft > 0): ?>
                                    Tersisa: <?= $daysLeft ?> hari
                                <?php elseif ($daysLeft == 0): ?>
                                    Deadline hari ini!
                                <?php else: ?>
                                    Sudah lewat
                                <?php endif; ?>
                            </span>
                        </div>
                    </div>
                    
                    <?php if ($t['deskripsi']): ?>
                        <div class="tugas-desc">
                            <?= htmlspecialchars($t['deskripsi']) ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($isUrgent): ?>
                        <div class="tugas-deadline">
                            <i class="fas fa-exclamation-triangle"></i>
                            <?= $daysLeft == 0 ? 'Deadline hari ini!' : "Tersisa $daysLeft hari lagi" ?>
                        </div>
                    <?php endif; ?>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-tasks"></i>
                    <h4>Tidak ada tugas aktif</h4>
                    <p>Saat ini tidak ada tugas yang belum melewati deadline untuk <?= htmlspecialchars($anak['nama_panggilan'] ?? 'anak Anda') ?></p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Mobile Navigation -->
<div class="mobile-nav">
    <a href="dashboard.php" class="mobile-nav-item active">
        <i class="fas fa-home"></i>
        <span>Home</span>
    </a>
    <a href="nilai-anak.php" class="mobile-nav-item">
        <i class="fas fa-clipboard-check"></i>
        <span>Nilai Anak</span>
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

    // Pulse animation for urgent tasks
    function pulseUrgentTasks() {
        const urgentCards = document.querySelectorAll('.tugas-card.urgent');
        urgentCards.forEach(card => {
            if (!card.classList.contains('pulse')) {
                card.classList.add('pulse');
                setTimeout(() => {
                    card.classList.remove('pulse');
                }, 1000);
            }
        });
    }

    // Check every 30 seconds
    setInterval(pulseUrgentTasks, 30000);
    pulseUrgentTasks(); // Initial check

    // Add pulse animation style
    const style = document.createElement('style');
    style.textContent = `
        .pulse {
            animation: pulse 1s;
        }
        
        @keyframes pulse {
            0% { box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1); }
            50% { box-shadow: 0 0 20px rgba(239, 68, 68, 0.3); }
            100% { box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1); }
        }
        
        .badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        
        .badge.bg-primary {
            background-color: #10b981 !important;
        }
    `;
    document.head.appendChild(style);
</script>

</body>
</html>