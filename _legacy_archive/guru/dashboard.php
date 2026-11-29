<?php
session_start();
include "../koneksi.php";

// CEK LOGIN GURU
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

// ==========================
// KELAS YANG DIAMPU
// ==========================
$qKelas = $conn->query("
    SELECT k.id_kelas, k.nama_kelas
    FROM kelas k
    JOIN kelas_guru kg ON k.id_kelas = kg.id_kelas
    WHERE kg.id_guru = '$id_guru'
");
$kelasList = $qKelas->fetch_all(MYSQLI_ASSOC);
$totalKelas = count($kelasList);

// ==========================
// TOTAL ANAK
// ==========================
$totalAnak = 0;
if ($totalKelas > 0) {
    $ids = implode(",", array_column($kelasList, 'id_kelas'));
    $totalAnak = $conn->query("
        SELECT COUNT(*) AS total 
        FROM anak 
        WHERE id_kelas IN ($ids)
    ")->fetch_assoc()['total'];
}

// ==========================
// TOTAL TUGAS
// ==========================
$totalTugas = $conn->query("
    SELECT COUNT(*) AS total 
    FROM tugas 
    WHERE id_guru='$id_guru'
")->fetch_assoc()['total'] ?? 0;

// ==========================
// TOTAL PENILAIAN (SEMUA JENIS)
// ==========================
$totalPenilaian = 0;

// UMUM
$q1 = $conn->query("
    SELECT COUNT(*) AS total 
    FROM penilaian_umum 
    WHERE id_guru = '$id_guru'
")->fetch_assoc()['total'] ?? 0;

// IQRO
$q2 = $conn->query("
    SELECT COUNT(*) AS total 
    FROM penilaian_iqro 
    WHERE id_guru = '$id_guru'
")->fetch_assoc()['total'] ?? 0;

// ABACAGA
$q3 = $conn->query("
    SELECT COUNT(*) AS total 
    FROM penilaian_abacaga 
    WHERE id_guru = '$id_guru'
")->fetch_assoc()['total'] ?? 0;

$totalPenilaian = $q1 + $q2 + $q3;


// ==========================
// TOTAL LAPORAN
// ==========================
$totalLaporan = $conn->query("
    SELECT COUNT(*) AS total 
    FROM laporan 
    WHERE id_guru='$id_guru'
")->fetch_assoc()['total'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard Guru</title>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.0/dist/css/bootstrap.min.css">
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.0/dist/js/bootstrap.bundle.min.js"></script>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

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

    /* DASHBOARD CONTENT */
    .content {
        padding: 25px;
        max-width: 1400px;
        margin: 0 auto;
        width: 100%;
    }

    .welcome-card {
        background: white;
        border-radius: var(--radius);
        padding: 25px;
        margin-bottom: 30px;
        box-shadow: var(--shadow);
        border-left: 5px solid var(--primary);
    }

    .welcome-card h3 {
        color: var(--primary);
        margin-bottom: 8px;
        font-weight: 700;
        font-size: 1.8rem;
    }

    .welcome-card p {
        color: var(--gray);
        margin-bottom: 0;
        font-size: 1.1rem;
    }

    /* CARD GRID LAYOUT */
    .card-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
        gap: 25px;
        margin-bottom: 30px;
    }

    .stat-card {
        background: white;
        border-radius: var(--radius);
        padding: 25px;
        box-shadow: var(--shadow);
        transition: var(--transition);
        cursor: pointer;
        position: relative;
        overflow: hidden;
        border: none;
        display: flex;
        flex-direction: column;
        height: 100%;
        border-top: 4px solid var(--primary);
    }

    .stat-card:hover {
        transform: translateY(-8px);
        box-shadow: var(--shadow-lg);
    }

    .stat-card .card-icon {
        font-size: 2.8rem;
        margin-bottom: 20px;
        display: inline-block;
        color: var(--primary);
    }

    .stat-card .card-title {
        font-size: 1.2rem;
        font-weight: 600;
        margin-bottom: 12px;
        color: var(--dark);
    }

    .stat-card .card-value {
        font-size: 2.5rem;
        font-weight: 800;
        margin-bottom: 8px;
        color: var(--primary);
    }

    .stat-card .card-desc {
        font-size: 0.95rem;
        color: var(--gray);
        margin-bottom: 20px;
        line-height: 1.5;
    }

    .stat-card .card-link {
        margin-top: auto;
        font-weight: 600;
        color: var(--primary);
        display: flex;
        align-items: center;
        transition: var(--transition);
        font-size: 0.95rem;
    }

    .stat-card .card-link i {
        margin-left: 8px;
        transition: var(--transition);
    }

    .stat-card:hover .card-link {
        color: var(--dark);
    }

    .stat-card:hover .card-link i {
        transform: translateX(8px);
    }

    /* BUTTON STYLES - YELLOW FROM LOGIN.PHP */
    .btn-primary {
        background-color: var(--secondary) !important;
        border-color: var(--secondary) !important;
        color: #333 !important;
    }

    .btn-primary:hover {
        background-color: var(--accent) !important;
        border-color: var(--accent) !important;
    }

    /* STATS SUMMARY */
    .stats-summary {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }

    .stat-item {
        background: white;
        border-radius: var(--radius);
        padding: 20px;
        text-align: center;
        box-shadow: var(--shadow);
        transition: var(--transition);
        border: 1px solid #e2e8f0;
    }

    .stat-item:hover {
        transform: translateY(-3px);
        box-shadow: var(--shadow-lg);
    }

    .stat-item .stat-value {
        font-size: 1.8rem;
        font-weight: 800;
        color: var(--primary);
    }

    .stat-item .stat-label {
        font-size: 0.85rem;
        color: var(--gray);
        margin-top: 8px;
        font-weight: 500;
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

        .card-grid {
            grid-template-columns: 1fr;
            gap: 20px;
        }

        .welcome-card {
            padding: 20px;
            margin-bottom: 25px;
        }

        .welcome-card h3 {
            font-size: 1.4rem;
        }

        .mobile-nav {
            display: flex;
        }

        .swipe-indicator {
            display: block;
        }

        .stats-summary {
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
        }
    }

    @media (max-width: 480px) {
        .stat-card {
            padding: 20px;
        }

        .stat-card .card-value {
            font-size: 2.2rem;
        }

        .stats-summary {
            grid-template-columns: 1fr 1fr;
        }

        .welcome-card {
            padding: 18px;
        }

        .content {
            padding: 15px;
            padding-bottom: 70px;
        }
    }

    /* ANIMATIONS */
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(25px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .stat-card, .stat-item {
        animation: fadeIn 0.6s ease forwards;
    }

    .stat-card:nth-child(1) { animation-delay: 0.1s; }
    .stat-card:nth-child(2) { animation-delay: 0.2s; }
    .stat-card:nth-child(3) { animation-delay: 0.3s; }
    .stat-card:nth-child(4) { animation-delay: 0.4s; }
    .stat-card:nth-child(5) { animation-delay: 0.5s; }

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
            <img src="../assets/img/<?= $profile_picture ?>" alt="Profile" class="profile-picture" onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNDAiIGhlaWdodD0iNDAiIHZpZXdCb3g9IjAgMCA0MCA0MCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj4KPGNpcmNsZSBjeD0iMjAiIGN5PSIyMCIgcj0iMjAiIGZpbGw9IiMxMGI5ODEiLz4KPHBhdGggZD0iTTIwIDIyQzIzLjMxMzcgMjIgMjYgMTkuMzEzNyAyNiAxNkMyNiAxMi42ODYzIDIzLjMxMzcgMTAgMjAgMTBDMTYuNjg2MyAxMCAxNCAxMi42ODYzIDE0IDE2QzE0IDE5LjMxMzcgMTYuNjg2MyAyMiAyMCAyMloiIGZpbGw9IndoaXRlIi8+CjxwYXRoIGQ9Ik0yOCAzMEMyOCAyNy43OTAyIDI2LjIwOTggMjYgMjQgMjZIMTZDMTMuNzkwMiAyNiAxMiAyNy43OTAyIDEyIDMwVjMxQzEyIDMxLjU1MjMgMTIuNDQ3NyAzMiAxMyAzMkgyN0MyNy41NTIzIDMyIDI4IDMxLjU1MjMgMjggMzFWMzBaIiBmaWxsPSJ3aGl0ZSIvPgo8L3N2Zz4K'">
            <div class="user-details">
                <div class="user-name"><?= $nama_guru ?></div>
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
            <i class="fas fa-chalkboard-teacher"></i>
            <span>Dashboard Guru</span>
        </div>
        <button class="menu-toggle" id="menuToggle">
            <i class="fas fa-bars"></i>
        </button>
    </div>

    <div class="content">
        <!-- Welcome Card -->
        <div class="welcome-card">
            <h3>Selamat Datang, <?= $nama_guru ?>! 👋</h3>
            <p>Kelola kelas dan tugas anak dengan mudah melalui dashboard ini.</p>
        </div>

        <!-- Stats Summary for Mobile -->
        <div class="stats-summary d-md-none">
            <div class="stat-item">
                <div class="stat-value"><?= $totalKelas ?></div>
                <div class="stat-label">Kelas</div>
            </div>
            <div class="stat-item">
                <div class="stat-value"><?= $totalAnak ?></div>
                <div class="stat-label">Anak</div>
            </div>
            <div class="stat-item">
                <div class="stat-value"><?= $totalTugas ?></div>
                <div class="stat-label">Tugas</div>
            </div>
            <div class="stat-item">
                <div class="stat-value"><?= $totalPenilaian ?></div>
                <div class="stat-label">Penilaian</div>
            </div>
        </div>

        <!-- Card Grid -->
        <div class="card-grid">
            <!-- KELAS -->
            <a href="kelas-guru.php" class="stat-card">
                <i class="fas fa-school card-icon"></i>
                <div class="card-title">Kelas Saya</div>
                <div class="card-value"><?= $totalKelas ?></div>
                <div class="card-link">
                    Lihat Kelas <i class="fas fa-arrow-right"></i>
                </div>
            </a>

            <!-- TUGAS -->
            <a href="tugas-anak.php" class="stat-card">
                <i class="fas fa-tasks card-icon"></i>
                <div class="card-title">Tugas Anak</div>
                <div class="card-value"><?= $totalTugas ?></div>
                <div class="card-link">
                    Kelola Tugas <i class="fas fa-arrow-right"></i>
                </div>
            </a>

            <!-- PENILAIAN -->
            <a href="penilaian.php" class="stat-card">
                <i class="fas fa-clipboard-check card-icon"></i>
                <div class="card-title">Penilaian</div>
                <div class="card-value"><?= $totalPenilaian ?></div>
                <div class="card-link">
                    Input Nilai <i class="fas fa-arrow-right"></i>
                </div>
            </a>

            <!-- LAPORAN -->
            <a href="laporan-guru.php" class="stat-card">
                <i class="fas fa-file-alt card-icon"></i>
                <div class="card-title">Laporan</div>
                <div class="card-value"><?= $totalLaporan ?></div>
                <div class="card-link">
                    Kelola Laporan <i class="fas fa-arrow-right"></i>
                </div>
            </a>
        </div>
    </div>
</div>

<!-- Mobile Navigation -->
<div class="mobile-nav">
    <a href="tugas-anak.php" class="mobile-nav-item">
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

    // Card click animations
    const cards = document.querySelectorAll('.stat-card');
    cards.forEach(card => {
        card.addEventListener('click', function(e) {
            // Add ripple effect
            const ripple = document.createElement('span');
            const rect = this.getBoundingClientRect();
            const size = Math.max(rect.width, rect.height);
            const x = e.clientX - rect.left - size / 2;
            const y = e.clientY - rect.top - size / 2;
            
            ripple.style.width = ripple.style.height = size + 'px';
            ripple.style.left = x + 'px';
            ripple.style.top = y + 'px';
            ripple.classList.add('ripple');
            
            this.appendChild(ripple);
            
            setTimeout(() => {
                ripple.remove();
            }, 600);
        });
    });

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

    // Add ripple effect styles
    const style = document.createElement('style');
    style.textContent = `
        .ripple {
            position: absolute;
            border-radius: 50%;
            background: rgba(16, 185, 129, 0.3);
            transform: scale(0);
            animation: ripple-animation 0.6s linear;
            pointer-events: none;
        }
        
        @keyframes ripple-animation {
            to {
                transform: scale(4);
                opacity: 0;
            }
        }
    `;
    document.head.appendChild(style);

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