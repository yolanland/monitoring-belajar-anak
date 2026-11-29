<?php
session_start();
include '../koneksi.php';

// Cek login admin
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

// Pastikan ada ID anak
if (!isset($_GET['id'])) {
    header("Location: anak.php");
    exit();
}

$id = $_GET['id'];

// Ambil data anak berdasarkan ID
$query = $conn->query("SELECT * FROM anak WHERE id_anak='$id'");
if ($query->num_rows == 0) {
    header("Location: anak.php");
    exit();
}

$anak = $query->fetch_assoc();

// Ambil data orang tua
$ortu_id = $anak['id_ortu'];
$ortu = $conn->query("SELECT * FROM orang_tua WHERE id_ortu='$ortu_id'")->fetch_assoc();
$nama_ortu = $ortu ? $ortu['nama_ortu'] : 'Tidak tersedia';

// Ambil data kelas
$kelas_id = $anak['id_kelas'];
$kelas = $conn->query("SELECT * FROM kelas WHERE id_kelas='$kelas_id'")->fetch_assoc();
$nama_kelas = $kelas ? $kelas['nama_kelas'] : 'Belum ditetapkan';

// Ambil data guru wali kelas
$id_guru_wali = $kelas ? $kelas['id_wali_kelas'] : null;
$guru_wali = null;
if ($id_guru_wali) {
    $guru_wali = $conn->query("SELECT * FROM guru WHERE id_guru='$id_guru_wali'")->fetch_assoc();
}

// Format informasi orang tua untuk ditampilkan
$ortu_info = [];
if ($ortu) {
    if ($ortu['email']) $ortu_info[] = $ortu['email'];
    if ($ortu['no_hp']) $ortu_info[] = $ortu['no_hp'];
}
$ortu_info_text = !empty($ortu_info) ? implode(' · ', $ortu_info) : 'Tidak ada kontak';

// Ambil data user untuk navbar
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
<title>Profil Anak - <?= htmlspecialchars($anak['nama_anak']) ?></title>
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
        max-width: 1200px;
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
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .back-button {
        background: var(--primary);
        border: none;
        color: white;
        padding: 10px 20px;
        border-radius: var(--radius);
        font-weight: 600;
        transition: var(--transition);
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    .back-button:hover {
        background: var(--primary-dark);
        color: white;
        transform: translateY(-2px);
        box-shadow: var(--shadow);
    }

    /* CARD STYLES */
    .card {
        border: none;
        border-radius: var(--radius);
        box-shadow: var(--shadow);
        transition: var(--transition);
        height: 100%;
        margin-bottom: 25px;
    }

    .card:hover {
        transform: translateY(-5px);
        box-shadow: var(--shadow-lg);
    }

    .card-header {
        background: white;
        border-bottom: 2px solid #e2e8f0;
        padding: 20px;
        border-radius: var(--radius) var(--radius) 0 0 !important;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .card-title {
        color: var(--primary);
        font-weight: 600;
        margin-bottom: 0;
        font-size: 1.2rem;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .card-body {
        padding: 25px;
    }

    /* PROFILE IMAGE STYLES */
    .profile-image-large {
        width: 180px;
        height: 180px;
        border-radius: 50%;
        object-fit: cover;
        border: 5px solid white;
        box-shadow: var(--shadow-lg);
        margin: 0 auto 20px;
        display: block;
        background: var(--light);
    }

    .profile-icon {
        width: 180px;
        height: 180px;
        border-radius: 50%;
        background: linear-gradient(135deg, var(--primary-light), var(--primary));
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 20px;
        border: 5px solid white;
        box-shadow: var(--shadow-lg);
    }

    .profile-icon i {
        font-size: 4rem;
        color: white;
    }

    /* INFO ITEMS */
    .info-item {
        background: var(--light);
        padding: 20px;
        border-radius: var(--radius);
        border-left: 4px solid var(--primary);
        margin-bottom: 15px;
        transition: var(--transition);
    }

    .info-item:hover {
        background: #e0f2fe;
        transform: translateX(5px);
    }

    .info-label {
        color: var(--gray);
        font-size: 0.85rem;
        font-weight: 500;
        margin-bottom: 8px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .info-label i {
        color: var(--primary);
        width: 20px;
    }

    .info-value {
        color: var(--dark);
        font-weight: 600;
        font-size: 1.1rem;
    }

    .email-link {
        color: var(--primary);
        text-decoration: none;
        transition: var(--transition);
    }

    .email-link:hover {
        color: var(--primary-dark);
        text-decoration: underline;
    }

    /* GENDER BADGE STYLES */
    .gender-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 12px;
        border-radius: 20px;
        font-weight: 600;
        font-size: 0.85rem;
    }

    .gender-badge-laki {
        background: #dbeafe;
        color: #1e40af;
        border: 1px solid #93c5fd;
    }

    .gender-badge-perempuan {
        background: #fce7f3;
        color: #9d174d;
        border: 1px solid #f9a8d4;
    }

    /* BADGE STYLES */
    .badge-custom {
        padding: 8px 16px;
        border-radius: 20px;
        font-weight: 600;
        font-size: 0.85rem;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }

    .badge-primary {
        background: var(--primary-light);
        color: var(--primary-dark);
    }

    .badge-success {
        background: #d1fae5;
        color: #065f46;
    }

    .badge-warning {
        background: #fef3c7;
        color: #92400e;
    }

    .badge-info {
        background: #e0f2fe;
        color: #0369a1;
    }

    /* ACTION BUTTONS */
    .action-buttons {
        display: flex;
        gap: 15px;
        justify-content: center;
        margin-top: 30px;
        flex-wrap: wrap;
    }

    .btn-action {
        padding: 12px 25px;
        border-radius: var(--radius);
        font-weight: 600;
        text-decoration: none;
        transition: var(--transition);
        display: inline-flex;
        align-items: center;
        gap: 10px;
        border: none;
        cursor: pointer;
        min-width: 150px;
        justify-content: center;
    }

    .btn-back {
        background: var(--gray);
        color: white;
    }

    .btn-back:hover {
        background: #475569;
        color: white;
        transform: translateY(-2px);
        box-shadow: var(--shadow);
    }

    .btn-edit {
        background: var(--primary);
        color: white;
    }

    .btn-edit:hover {
        background: var(--primary-dark);
        color: white;
        transform: translateY(-2px);
        box-shadow: var(--shadow);
    }

    .btn-danger {
        background: #ef4444;
        color: white;
    }

    .btn-danger:hover {
        background: #dc2626;
        color: white;
        transform: translateY(-2px);
        box-shadow: var(--shadow);
    }

    /* EMPTY STATE */
    .empty-state {
        text-align: center;
        padding: 40px 20px;
        color: var(--gray);
        background: var(--light);
        border-radius: var(--radius);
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

        .page-header {
            flex-direction: column;
            align-items: flex-start;
            gap: 15px;
        }

        .back-button {
            align-self: flex-start;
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

        .card-body {
            padding: 20px;
        }

        .profile-image-large, .profile-icon {
            width: 150px;
            height: 150px;
        }

        .action-buttons {
            flex-direction: column;
        }

        .btn-action {
            width: 100%;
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

        .card-body {
            padding: 15px;
        }

        .profile-image-large, .profile-icon {
            width: 120px;
            height: 120px;
        }

        .profile-icon i {
            font-size: 3rem;
        }
    }

    /* ANIMATIONS */
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(25px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .card {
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
                <a class="nav-link active" href="anak.php">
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
            <img src="../assets/img/<?= $profile_picture ?>" alt="Profile" class="profile-picture" onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNDAiIGhlaWdodD0iNDAiIHZpZXdCb3g9IjAgMCA0MCA0MCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj4KPGNpcmNsZSBjeD0iMjAiIGN5PSIyMCIgcj0iMjAiIGZpbGw9IiMzYjgyZjYiLz4KPHBhdGggZD0iTTIwIDIyQzIzLjMxMzcgMjIgMjYgMTkuMzEzNyAyNiAxNkMyNiAxMi42ODYzIDIzLjMxMzcgMTAgMjAgMTBDMTYuNjg2MyAxMCAxNCAxMy42ODYzIDE0IDE2QzE0IDE5LjMxMzcgMTYuNjg2MyAyMiAyMCAyMloiIGZpbGw9IndoaXRlIi8+CjxwYXRoIGQ9Ik0yOCAzMEMyOCAyNy43OTAyIDI2LjIwOTggMjYgMjQgMjZIMTZDMTMuNzkwMiAyNiAxMiAyNy43OTAyIDEyIDMwVjMxQzEyIDMxLjU1MjMgMTIuNDQ3NyAzMiAxMyAzMkgyN0MyNy41NTIzIDMyIDI4IDMxLjU1MjMgMjggMzFWMzBaIiBmaWxsPSJ3aGl0ZSIvPgo8L3N2Zz4K'">
            <div class="user-details">
                <div class="user-name"><?= $nama ?></div>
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
        <!-- Page Header -->
        <div class="page-header">
            <div>
                <h1 class="page-title">
                    <i class="fas fa-child"></i>
                    Profil Anak
                </h1>
                <p class="text-muted">Detail informasi lengkap anak <?= htmlspecialchars($anak['nama_anak']) ?></p>
            </div>
            <a href="anak.php" class="back-button">
                <i class="fas fa-arrow-left"></i>
                Kembali ke Daftar
            </a>
        </div>

        <div class="row">
            <!-- CARD PROFIL ANAK -->
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title">
                            <i class="fas fa-id-card"></i>
                            Foto Profil
                        </h5>
                    </div>
                    <div class="card-body text-center">
                        <?php if (!empty($anak['foto'])): ?>
                            <img src="../assets/img/anak/<?= $anak['foto'] ?>" 
                                 alt="Foto <?= htmlspecialchars($anak['nama_anak']) ?>" 
                                 class="profile-image-large"
                                 onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTgwIiBoZWlnaHQ9IjE4MCIgdmlld0JveD0iMCAwIDE4MCAxODAiIGZpbGw9Im5vbmUiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+CjxjaXJjbGUgY3g9IjkwIiBjeT0iOTAiIHI9IjkwIiBmaWxsPSIjM2I4MmY2Ii8+CjxwYXRoIGQ9Ik05MCAxMDhDMTExLjkyOCAxMDggMTI5IDg4Ljg0NjYgMTI5IDY2QzEyOSA0My4xNTM0IDExMS45MjggMjQgOTAgMjRDNjguMDcyIDI0IDUxIDQzLjE1MzQgNTEgNjZDNTEgODguODQ2NiA2OC4wNzIgMTA4IDkwIDEwOFoiIGZpbGw9IndoaXRlIi8+CjxwYXRoIGQ9Ik0xMzYgMTM1QzEzNiAxMTYuNzU1IDExOS40NDQgMTAyIDk4IDEwMkM3Ni41NTYgMTAyIDYwIDExNi43NTUgNjAgMTM1VjEzN0M2MCAxMzcuNjUyIDYwLjQ0NzcgMTM4IDYxIDEzOEgxMzVDMTM1LjU1MiAxMzggMTM2IDEzNy42NTIgMTM2IDEzN1YxMzVaIiBmaWxsPSJ3aGl0ZSIvPgo8L3N2Zz4K'">
                        <?php else: ?>
                            <div class="profile-icon">
                                <i class="fas fa-child"></i>
                            </div>
                        <?php endif; ?>
                        
                        <h4 class="mb-2"><?= htmlspecialchars($anak['nama_anak']) ?></h4>
                        <p class="text-muted mb-3">Anak</p>
                        
                        <div class="d-flex justify-content-center gap-2 mb-3">
                            <span class="badge-custom badge-primary">
                                <i class="fas fa-hashtag"></i>
                                Nomor Induk: <?= $anak['nomor_induk'] ? htmlspecialchars($anak['nomor_induk']) : 'Belum ada' ?>
                            </span>
                            <span class="badge-custom badge-success">
                                <i class="fas fa-school"></i>
                                <?= $nama_kelas ?>
                            </span>
                        </div>
                        
                        <div class="action-buttons">
                            <a href="anak-edit.php?id=<?= $id ?>" class="btn-action btn-edit">
                                <i class="fas fa-edit"></i>
                                Edit Profil
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- CARD INFORMASI DETAIL -->
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title">
                            <i class="fas fa-info-circle"></i>
                            Informasi Detail
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <div class="info-item">
                                    <div class="info-label">
                                        <i class="fas fa-user"></i>
                                        Nama Lengkap
                                    </div>
                                    <div class="info-value"><?= htmlspecialchars($anak['nama_anak']) ?></div>
                                </div>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <div class="info-item">
                                    <div class="info-label">
                                        <i class="fas fa-user-circle"></i>
                                        Nama Panggilan
                                    </div>
                                    <div class="info-value">
                                        <?= !empty($anak['nama_panggilan']) ? htmlspecialchars($anak['nama_panggilan']) : '<span class="text-muted">Belum diisi</span>' ?>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <div class="info-item">
                                    <div class="info-label">
                                        <i class="fas fa-venus-mars"></i>
                                        Jenis Kelamin
                                    </div>
                                    <div class="info-value">
                                        <?php 
                                        $jenis_kelamin = $anak['jenis_kelamin'];
                                        if ($jenis_kelamin): 
                                            if ($jenis_kelamin == 'Laki-laki'): ?>
                                                <span class="gender-badge gender-badge-laki">
                                                    <i class="fas fa-mars"></i>
                                                    Laki-laki
                                                </span>
                                            <?php elseif ($jenis_kelamin == 'Perempuan'): ?>
                                                <span class="gender-badge gender-badge-perempuan">
                                                    <i class="fas fa-venus"></i>
                                                    Perempuan
                                                </span>
                                            <?php else: ?>
                                                <span class="text-muted"><?= htmlspecialchars($jenis_kelamin) ?></span>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span class="text-muted">Belum diisi</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <div class="info-item">
                                    <div class="info-label">
                                        <i class="fas fa-at"></i>
                                        Username
                                    </div>
                                    <div class="info-value">
                                        <?= $anak['username'] ? '@' . htmlspecialchars($anak['username']) : '<span class="text-muted">Belum ada</span>' ?>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <div class="info-item">
                                    <div class="info-label">
                                        <i class="fas fa-hashtag"></i>
                                        Nomor Induk
                                    </div>
                                    <div class="info-value">
                                        <?= $anak['nomor_induk'] ? htmlspecialchars($anak['nomor_induk']) : '<span class="text-muted">Belum ada</span>' ?>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <div class="info-item">
                                    <div class="info-label">
                                        <i class="fas fa-school"></i>
                                        Kelas
                                    </div>
                                    <div class="info-value">
                                        <?= htmlspecialchars($nama_kelas) ?>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <div class="info-item">
                                    <div class="info-label">
                                        <i class="fas fa-user-group"></i>
                                        Orang Tua
                                    </div>
                                    <div class="info-value">
                                        <?= htmlspecialchars($nama_ortu) ?>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <div class="info-item">
                                    <div class="info-label">
                                        <i class="fas fa-chalkboard-teacher"></i>
                                        Wali Kelas
                                    </div>
                                    <div class="info-value">
                                        <?php if ($guru_wali): ?>
                                            <a href="guru-profil.php?id=<?= $id_guru_wali ?>" class="email-link">
                                                <i class="fas fa-user-tie"></i>
                                                <?= htmlspecialchars($guru_wali['nama']) ?>
                                            </a>
                                        <?php else: ?>
                                            <span class="text-muted">Belum ditetapkan</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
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
    <a href="orangtua.php" class="mobile-nav-item">
        <i class="fas fa-user-group"></i>
        <span>Orang Tua</span>
    </a>
    <a href="anak.php" class="mobile-nav-item active">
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

    // Active nav link highlighting
    const currentPage = window.location.pathname.split('/').pop();
    const navLinks = document.querySelectorAll('.sidebar-nav .nav-link');
    
    navLinks.forEach(link => {
        if (link.getAttribute('href') === 'anak.php') {
            link.classList.add('active');
        }
    });

    // Hover effects for info items
    const infoItems = document.querySelectorAll('.info-item');
    infoItems.forEach(item => {
        item.addEventListener('mouseenter', function() {
            this.style.transform = 'translateX(5px)';
        });
        
        item.addEventListener('mouseleave', function() {
            this.style.transform = 'translateX(0)';
        });
    });

    // Confirmation for delete button
    document.querySelectorAll('a[onclick*="confirm"]').forEach(link => {
        link.addEventListener('click', function(e) {
            if (!confirm(this.getAttribute('onclick').match(/confirm\('([^']+)'/)[1])) {
                e.preventDefault();
            }
        });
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
</script>

</body>
</html>