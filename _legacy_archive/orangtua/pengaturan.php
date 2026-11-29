<?php
session_start();
include "../koneksi.php";

// pastikan login orangtua
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'orangtua') {
    header("Location: ../login.php");
    exit();
}

// ambil session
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

// ambil data anak + kelas + orang tua
$stmt = $conn->prepare("
    SELECT a.*, k.nama_kelas, o.nama_ortu, o.email, o.no_hp
    FROM anak a
    LEFT JOIN kelas k ON a.id_kelas = k.id_kelas
    LEFT JOIN orang_tua o ON a.id_ortu = o.id_ortu
    WHERE a.id_anak=? AND a.id_ortu=?");
$stmt->bind_param("ii", $id_anak, $id_ortu);
$stmt->execute();
$anak = $stmt->get_result()->fetch_assoc();

if (!$anak) {
    echo "Data anak tidak ditemukan";
    exit();
}

$foto = $anak['foto'] ?: "default-avatar.jpg";
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Pengaturan Akun Anak - Dashboard Orang Tua</title>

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

    /* FORM STYLES */
    .form-label {
        font-weight: 600;
        color: var(--dark);
        margin-bottom: 8px;
        display: block;
    }

    .form-control {
        padding: 12px 16px;
        border: 2px solid #e2e8f0;
        border-radius: var(--radius);
        font-size: 0.95rem;
        transition: var(--transition);
        width: 100%;
        margin-bottom: 15px;
    }

    .form-control:focus {
        outline: none;
        border-color: var(--primary);
        box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1);
    }

    .btn {
        padding: 12px 24px;
        border-radius: var(--radius);
        font-weight: 600;
        transition: var(--transition);
        border: none;
        width: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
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

    .btn-success {
        background: var(--secondary);
        color: #333;
    }

    .btn-success:hover {
        background: var(--accent);
        color: #333;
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

    /* ALERT STYLES */
    .alert {
        border-radius: var(--radius);
        border: none;
        padding: 15px 20px;
        margin-bottom: 25px;
        box-shadow: var(--shadow);
    }

    .alert-success {
        background: #d1fae5;
        color: #065f46;
        border-left: 4px solid #10b981;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .alert-danger {
        background: #fee2e2;
        color: #991b1b;
        border-left: 4px solid #ef4444;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    /* PROFILE IMAGE STYLES */
    .profile-image {
        width: 120px;
        height: 120px;
        border-radius: var(--radius);
        object-fit: cover;
        border: 3px solid #e2e8f0;
        margin-bottom: 15px;
    }

    /* INFO CARD */
    .info-card {
        background: #f0f9ff;
        border-radius: var(--radius);
        padding: 20px;
        margin-bottom: 30px;
        border-left: 4px solid var(--primary);
        display: flex;
        align-items: center;
        gap: 15px;
    }

    .info-card i {
        color: var(--primary);
        font-size: 1.5rem;
    }

    .info-card-content h5 {
        color: var(--primary);
        margin-bottom: 5px;
        font-size: 1rem;
    }

    .info-card-content p {
        color: var(--gray);
        font-size: 0.9rem;
        margin-bottom: 0;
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

        .card-body {
            padding: 20px;
        }

        .info-card {
            padding: 15px;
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

        .profile-image {
            width: 100px;
            height: 100px;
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

    .card:nth-child(1) { animation-delay: 0.1s; }
    .card:nth-child(2) { animation-delay: 0.2s; }
    .card:nth-child(3) { animation-delay: 0.3s; }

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
                <a class="nav-link" href="laporan-anak.php">
                    <i class="fas fa-file-alt"></i>
                    <span>Laporan</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link active" href="pengaturan.php">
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
            <i class="fas fa-cog"></i>
            <span>Pengaturan Anak</span>
        </div>
        <button class="menu-toggle" id="menuToggle">
            <i class="fas fa-bars"></i>
        </button>
    </div>

    <div class="content">
        <!-- Page Header -->
        <div class="page-header">
            <h1 class="page-title">Pengaturan Akun Anak</h1>
            <p class="page-description">Kelola informasi akun login <?= htmlspecialchars($anak['nama_anak']) ?></p>
        </div>

        <!-- Alert Messages -->
        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <div class="d-flex align-items-center">
                    <i class="fas fa-check-circle me-2"></i>
                    <div><?= htmlspecialchars($_GET['success']) ?></div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <div class="d-flex align-items-center">
                    <i class="fas fa-exclamation-circle me-2"></i>
                    <div><?= htmlspecialchars($_GET['error']) ?></div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row">
            <!-- CARD FOTO ANAK -->
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title">Foto Anak</h5>
                    </div>
                    <div class="card-body">
                        <div class="text-center mb-4">
                            <img src="../assets/img/anak/<?= $foto ?>" 
                                 class="profile-image" 
                                 alt="Foto Anak"
                                 onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTIwIiBoZWlnaHQ9IjEyMCIgdmlld0JveD0iMCAwIDEyMCAxMjAiIGZpbGw9Im5vbmUiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+CjxyZWN0IHdpZHRoPSIxMjAiIGhlaWdodD0iMTIwIiByeD0iMTIiIGZpbGw9IiMxMGI5ODEiLz4KPHBhdGggZD0iTTYwIDY2QzY5Ljk0MTEgNjYgNzggNTcuOTQxMSA3OCA0OEM3OCAzOC4wNTg5IDY5Ljk0MTEgMzAgNjAgMzBDNTAuMDU4OSAzMCA0MiAzOC4wNTg5IDQyIDQ4QzQyIDU3Ljk0MTEgNTAuMDU4OSA2NiA2MCA2NloiIGZpbGw9IndoaXRlIi8+CjxwYXRoIGQ9Ik04NCA5MEM4NCA4My4zNzA0IDc2LjYyOTYgNzggNjAgNzhDNDMuMzcwNCA3OCAzNiA4My4zNzA0IDM2IDkwVjkyQzM2IDkyLjY1MjMgMzYuMzQ3NyA5MyAzNyA5M0g4M0M4My42NTIzIDkzIDg0IDkyLjY1MjMgODQgOTJWOTBaIiBmaWxsPSJ3aGl0ZSIvPgo8L3N2Zz4K'">
                            <div class="text-muted mb-3">
                                <small>Format: JPG, PNG, JPEG. Maksimal 2MB</small>
                            </div>
                        </div>
                        
                        <form action="req/anak-update.php" method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="aksi" value="foto">
                            <input type="hidden" name="id_anak" value="<?= $anak['id_anak'] ?>">
                            
                            <div class="mb-3">
                                <input type="file" name="foto" class="form-control" accept="image/*">
                            </div>
                            
                            <button class="btn btn-primary">
                                <i class="fas fa-camera me-2"></i>Ubah Foto
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- CARD AKUN LOGIN ANAK -->
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title">Akun Login Anak</h5>
                    </div>
                    <div class="card-body">
                        <form action="req/anak-update.php" method="POST">
                            <input type="hidden" name="aksi" value="akun">
                            <input type="hidden" name="id_anak" value="<?= $anak['id_anak'] ?>">
                            
                            <div class="mb-3">
                                <label class="form-label">Username</label>
                                <input type="text" name="username" class="form-control" 
                                       value="<?= htmlspecialchars($anak['username']) ?>" 
                                       placeholder="Username untuk login" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Nama Lengkap Anak</label>
                                <input type="text" name="nama" class="form-control" 
                                       value="<?= htmlspecialchars($anak['nama_anak']) ?>" 
                                       placeholder="Nama lengkap anak" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Nama Panggilan</label>
                                <input type="text" name="nama_panggilan" class="form-control" 
                                       value="<?= htmlspecialchars($anak['nama_panggilan']) ?>" 
                                       placeholder="Nama panggilan">
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Kelas</label>
                                <input type="text" class="form-control" 
                                       value="<?= htmlspecialchars($anak['nama_kelas'] ?? '-') ?>" 
                                       disabled>
                                <small class="text-muted">Kelas tidak dapat diubah</small>
                            </div>
                            
                            <button class="btn btn-success">
                                <i class="fas fa-save me-2"></i>Simpan Perubahan
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- CARD GANTI PASSWORD -->
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title">Ganti Password</h5>
                    </div>
                    <div class="card-body">
                        <form action="req/anak-update.php" method="POST" id="passwordForm">
                            <input type="hidden" name="aksi" value="password">
                            <input type="hidden" name="id_anak" value="<?= $anak['id_anak'] ?>">
                            
                            <div class="mb-3">
                                <label class="form-label">Password Lama</label>
                                <input type="password" name="old" class="form-control" 
                                    placeholder="Masukkan password lama" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Password Baru</label>
                                <input type="password" name="new" class="form-control" 
                                    placeholder="Minimal 6 karakter" required>
                                <small class="text-muted">Password minimal 6 karakter</small>
                            </div>

                            <button class="btn btn-danger">
                                <i class="fas fa-key me-2"></i>Ganti Password
                            </button>
                        </form>
                    </div>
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
    <a href="nilai-anak.php" class="mobile-nav-item">
        <i class="fas fa-clipboard-check"></i>
        <span>Nilai Anak</span>
    </a>
    <a href="laporan-anak.php" class="mobile-nav-item">
        <i class="fas fa-file-alt"></i>
        <span>Laporan</span>
    </a>
    <a href="pengaturan.php" class="mobile-nav-item active">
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

    // File upload validation
    document.addEventListener('DOMContentLoaded', function() {
        const fileInput = document.querySelector('input[name="foto"]');
        
        if (fileInput) {
            fileInput.addEventListener('change', function(e) {
                const file = e.target.files[0];
                if (file) {
                    // Validasi ukuran file (max 2MB)
                    if (file.size > 2 * 1024 * 1024) {
                        alert('Ukuran file maksimal 2MB');
                        this.value = '';
                        return;
                    }
                    
                    // Validasi tipe file
                    const validTypes = ['image/jpeg', 'image/jpg', 'image/png'];
                    if (!validTypes.includes(file.type)) {
                        alert('Format file harus JPG, JPEG, atau PNG');
                        this.value = '';
                        return;
                    }
                    
                    // Preview image
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        const img = document.querySelector('.profile-image');
                        if (img) {
                            img.src = e.target.result;
                        }
                    }
                    reader.readAsDataURL(file);
                }
            });
        }

        // Password validation
        const passwordForm = document.getElementById('passwordForm');
        if (passwordForm) {
            passwordForm.addEventListener('submit', function(e) {
                const newPass = this.querySelector('input[name="new"]').value;
                
                if (newPass.length < 6) {
                    e.preventDefault();
                    alert('Password baru minimal 6 karakter');
                    return false;
                }

                return true;
            });
        }


        // Auto-hide alerts after 5 seconds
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