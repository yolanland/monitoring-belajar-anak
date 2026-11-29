<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Pengaturan Guru</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.0/dist/css/bootstrap.min.css">
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.0/dist/js/bootstrap.bundle.min.js"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>
    :root {
        --primary: #065f46;           /* Hijau Tua / Dark Green */
        --primary-dark: #064e3b;      /* Deep Dark Green */
        --primary-light: #10b981;     /* Hijau Muda / Light Green */
        --secondary: #f97316;         /* Orange */
        --accent: #f97316;            /* Orange Accent */
        --button-color: #f97316;      /* Orange Button */
        --button-hover: #ea580c;      /* Dark Orange Hover */
        --light: #ecfdf5;             /* Soft Light Green tint */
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
        background: #ecfdf5;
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
    }

    .card-body {
        padding: 25px;
    }

    /* FORM STYLES */
    .form-label {
        font-weight: 600;
        color: var(--dark);
        margin-bottom: 8px;
    }

    .form-control {
        padding: 12px 16px;
        border: 2px solid #e2e8f0;
        border-radius: var(--radius);
        font-size: 0.95rem;
        transition: var(--transition);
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
    }

    .btn-primary {
        background: var(--primary);
        color: white;
    }

    .btn-primary:hover {
        background: var(--primary-dark);
        color: white;
        transform: translateY(-2px);
    }

    .btn-success {
        background: var(--secondary);
        color: #333;
    }

    .btn-success:hover {
        background: var(--accent);
        color: #333;
        transform: translateY(-2px);
    }

    .btn-danger {
        background: #ef4444;
        color: white;
    }

    .btn-danger:hover {
        background: #dc2626;
        color: white;
        transform: translateY(-2px);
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
    }

    .alert-danger {
        background: #fee2e2;
        color: #991b1b;
        border-left: 4px solid #ef4444;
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
        }

        .page-title {
            font-size: 1.5rem;
        }

        .card-body {
            padding: 20px;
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
            <i class="fas fa-chalkboard-teacher"></i>
            <span>Dashboard Guru</span>
        </div>
    </div>
    
    <nav class="sidebar-nav">
        <ul>
            <li class="nav-item">
                <a class="nav-link" href="<?= base_url('guru/dashboard') ?>">
                    <i class="fas fa-home"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="<?= base_url('guru/kelas-guru') ?>">
                    <i class="fas fa-school"></i>
                    <span>Kelas Saya</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="<?= base_url('guru/tugas-anak') ?>">
                    <i class="fas fa-tasks"></i>
                    <span>Tugas Anak</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="<?= base_url('guru/penilaian') ?>">
                    <i class="fas fa-clipboard-check"></i>
                    <span>Penilaian</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="<?= base_url('guru/laporan-guru') ?>">
                    <i class="fas fa-file-alt"></i>
                    <span>Laporan</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link active" href="<?= base_url('guru/pengaturan') ?>">
                    <i class="fas fa-cog"></i>
                    <span>Pengaturan</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link logout" href="<?= base_url('logout') ?>">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </li>
        </ul>
    </nav>
    
    <div class="sidebar-user">
        <div class="user-info">
            <img src="<?= base_url('assets/img/' . $profile_picture) ?>" alt="Profile" class="profile-picture" onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNDAiIGhlaWdodD0iNDAiIHZpZXdCb3g9IjAgMCA0MCA0MCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj4KPGNpcmNsZSBjeD0iMjAiIGN5PSIyMCIgcj0iMjAiIGZpbGw9IiMxMGI5ODEiLz4KPHBhdGggZD0iTTIwIDIyQzIzLjMxMzcgMjIgMjYgMTkuMzEzNyAyNiAxNkMyNiAxMi42ODYzIDIzLjMxMzcgMTAgMjAgMTBDMTYuNjg2MyAxMCAxNCAxMy42ODYzIDE0IDE2QzE0IDE5LjMxMzcgMTYuNjg2MyAyMiAyMCAyMloiIGZpbGw9IndoaXRlIi8+CjxwYXRoIGQ9Ik0yOCAzMEMyOCAyNy43OTAyIDI2LjIwOTggMjYgMjQgMjZIMTZDMTMuNzkwMiAyNiAxMiAyNy43OTAyIDEyIDMwVjMxQzEyIDMxLjU1MjMgMTIuNDQ3NyAzMiAxMyAzMkgyN0MyNy41NTIzIDMyIDI4IDM1LjU1MjMgMjggMzFWMzBaIiBmaWxsPSJ3aGl0ZSIvPgo8L3N2Zz4K'">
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
            <i class="fas fa-chalkboard-teacher"></i>
            <span>Dashboard Guru</span>
        </div>
        <button class="menu-toggle" id="menuToggle">
            <i class="fas fa-bars"></i>
        </button>
    </div>

    <div class="content">
        <!-- Page Header -->
        <div class="page-header">
            <h1 class="page-title">Pengaturan Akun Guru</h1>
            <p class="page-description">Kelola informasi akun dan profil Anda</p>
        </div>

        <!-- Alert Messages -->
        <?php $successMsg = session()->getFlashdata('success') ?? ($_GET['success'] ?? null); ?>
        <?php $errorMsg = session()->getFlashdata('error') ?? ($_GET['error'] ?? null); ?>

        <?php if ($successMsg): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <div class="d-flex align-items-center">
                    <i class="fas fa-check-circle me-2"></i>
                    <div><?= htmlspecialchars($successMsg) ?></div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($errorMsg): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <div class="d-flex align-items-center">
                    <i class="fas fa-exclamation-circle me-2"></i>
                    <div><?= htmlspecialchars($errorMsg) ?></div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row">
            <!-- CARD UBAH FOTO -->
            <div class="col-md-4 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title">Foto Profil</h5>
                    </div>
                    <div class="card-body">
                        <div class="text-center">
                            <img src="<?= base_url('assets/img/' . $profile_picture) ?>" 
                                 class="profile-image" 
                                 alt="Foto Profil"
                                 onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTIwIiBoZWlnaHQ9IjEyMCIgdmlld0JveD0iMCAwIDEyMCAxMjAiIGZpbGw9Im5vbmUiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+CjxyZWN0IHdpZHRoPSIxMjAiIGhlaWdodD0iMTIwIiByeD0iMTIiIGZpbGw9IiMxMGI5ODEiLz4KPHBhdGggZD0iTTYwIDY2QzY5Ljk0MTEgNjYgNzggNTcuOTQxMSA3OCA0OEM3OCAzOC4wNTg5IDY5Ljk0MTEgMzAgNjAgMzBDNTAuMDU4OSAzMCA0MiAzOC4wNTg5IDQyIDQ4QzQyIDU3Ljk0MTEgNTAuMDU4OSA2NiA2MCA2NloiIGZpbGw9IndoaXRlIi8+CjxwYXRoIGQ9Ik04NCA5MEM4NCA4My4zNzA0IDc2LjYyOTYgNzggNjAgNzhDNDMuMzcwNCA3OCAzNiA4My4zNzA0IDM2IDkwVjkyQzM2IDkyLjY1MjMgMzYuMzQ3NyA5MyAzNyA5M0g4M0M4My42NTIzIDkzIDg0IDkyLjY1MjMgODQgOTJWOTBaIiBmaWxsPSJ3aGl0ZSIvPgo8L3N2Zz4K'">
                        </div>
                        
                        <form action="<?= base_url('guru/pengaturan') ?>" method="POST" enctype="multipart/form-data">
                            <?= csrf_field() ?>
                            <input type="hidden" name="aksi" value="foto">
                            <div class="mb-3">
                                <input type="file" name="foto" class="form-control" accept="image/*">
                                <small class="text-muted">Format: JPG, PNG, JPEG. Maksimal 2MB</small>
                            </div>
                            <button class="btn btn-primary w-100">
                                <i class="fas fa-camera me-2"></i>Ubah Foto
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- CARD INFORMASI AKUN -->
            <div class="col-md-4 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title">Informasi Akun</h5>
                    </div>
                    <div class="card-body">
                        <form action="<?= base_url('guru/pengaturan') ?>" method="POST">
                            <?= csrf_field() ?>
                            <input type="hidden" name="aksi" value="akun">
                            <input type="hidden" name="id_guru" value="<?= $user['id_guru'] ?? '' ?>">

                            <div class="mb-3">
                                <label class="form-label">Nama Lengkap</label>
                                <input type="text" name="nama" class="form-control" value="<?= htmlspecialchars($user['nama'] ?? '') ?>" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Username</label>
                                <input type="text" name="username" class="form-control" value="<?= htmlspecialchars($user['username'] ?? '') ?>" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($user['email'] ?? '') ?>">
                            </div>

                            <button class="btn btn-success w-100">
                                <i class="fas fa-save me-2"></i>Simpan Perubahan
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- CARD UBAH PASSWORD -->
            <div class="col-md-4 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title">Ganti Password</h5>
                    </div>
                    <div class="card-body">
                        <form action="<?= base_url('guru/pengaturan') ?>" method="POST">
                            <?= csrf_field() ?>
                            <input type="hidden" name="aksi" value="password">
                            <input type="hidden" name="id_guru" value="<?= $user['id_guru'] ?? '' ?>">

                            <div class="mb-3">
                                <label class="form-label">Password Lama</label>
                                <input type="password" name="old" class="form-control" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Password Baru</label>
                                <input type="password" name="new" class="form-control" required>
                                <small class="text-muted">Password minimal 6 karakter</small>
                            </div>

                            <button class="btn btn-danger w-100">
                                <i class="fas fa-key me-2"></i>Ubah Password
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
    <a href="<?= base_url('guru/tugas-anak') ?>" class="mobile-nav-item">
        <i class="fas fa-tasks"></i>
        <span>Tugas</span>
    </a>
    <a href="<?= base_url('guru/penilaian') ?>" class="mobile-nav-item">
        <i class="fas fa-clipboard-check"></i>
        <span>Nilai</span>
    </a>
    <a href="<?= base_url('guru/laporan-guru') ?>" class="mobile-nav-item">
        <i class="fas fa-file-alt"></i>
        <span>Laporan</span>
    </a>
    <a href="<?= base_url('guru/pengaturan') ?>" class="mobile-nav-item active">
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
                }
            });
        }

        // Password validation
        const passwordInput = document.querySelector('input[name="aksi"][value="password"]');
        const passwordForm = passwordInput ? passwordInput.closest('form') : null;
        if (passwordForm) {
            passwordForm.addEventListener('submit', function(e) {
                const newPass = this.querySelector('input[name="new"]').value;
                const confirmInput = this.querySelector('input[name="confirm"]');
                
                if (newPass.length < 6) {
                    e.preventDefault();
                    alert('Password baru minimal 6 karakter');
                    return false;
                }
                
                if (confirmInput && newPass !== confirmInput.value) {
                    e.preventDefault();
                    alert('Password baru dan konfirmasi password tidak cocok');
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
