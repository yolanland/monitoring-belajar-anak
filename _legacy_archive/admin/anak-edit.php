<?php
session_start();
include "../koneksi.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

// Ambil data anak berdasarkan ID
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: anak.php?error=ID anak tidak valid");
    exit();
}

$id_anak = $_GET['id'];
$anak = $conn->query("SELECT * FROM anak WHERE id_anak = '$id_anak'")->fetch_assoc();

if (!$anak) {
    header("Location: anak.php?error=Data anak tidak ditemukan");
    exit();
}

// Ambil data kelas dan orang tua untuk dropdown
$kelas_result = $conn->query("SELECT * FROM kelas");
$ortu_result = $conn->query("SELECT * FROM orang_tua");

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
    $nama = $user['nama'] ?? 'Orang tua';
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
    <title>Edit Anak</title>
    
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
            max-width: 800px;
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

        /* BACK BUTTON */
        .btn-back {
            background: #6b7280;
            border: none;
            color: white;
            padding: 10px 20px;
            border-radius: var(--radius);
            font-weight: 600;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            margin-bottom: 20px;
            box-shadow: var(--shadow);
        }

        .btn-back:hover {
            background: #4b5563;
            color: white;
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        /* FORM STYLES */
        .form-container {
            background: white;
            border-radius: var(--radius);
            padding: 30px;
            box-shadow: var(--shadow);
        }

        .form-group {
            margin-bottom: 25px;
        }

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
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        .form-control:required + .form-label::after {
            content: " *";
            color: #ef4444;
        }

        /* RADIO BUTTON STYLES */
        .radio-group {
            display: flex;
            gap: 30px;
            margin-top: 8px;
        }

        .radio-option {
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
        }

        .radio-option input[type="radio"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
        }

        .radio-option label {
            margin-bottom: 0;
            cursor: pointer;
            font-weight: 500;
        }

        .btn-submit {
            background: var(--primary);
            border: none;
            color: white;
            padding: 14px 30px;
            border-radius: var(--radius);
            font-weight: 600;
            font-size: 1rem;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 8px;
            box-shadow: var(--shadow);
            width: 100%;
            justify-content: center;
        }

        .btn-submit:hover {
            background: var(--primary-dark);
            color: white;
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        /* PASSWORD SECTION */
        .password-section {
            margin-top: 30px;
            padding-top: 25px;
            border-top: 2px solid #e2e8f0;
        }

        .section-title {
            color: var(--primary);
            margin-bottom: 15px;
            font-weight: 600;
            font-size: 1.2rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .section-title i {
            font-size: 1rem;
        }

        .alert-info {
            background: #e0f2fe;
            color: #0369a1;
            border-left: 4px solid #0ea5e9;
            border-radius: var(--radius);
            padding: 15px;
            margin-bottom: 20px;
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

        /* FILE INPUT STYLING */
        .file-input-container {
            position: relative;
        }

        .file-input-preview {
            width: 120px;
            height: 120px;
            border: 2px dashed #e2e8f0;
            border-radius: var(--radius);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-top: 10px;
            overflow: hidden;
            background: #f8fafc;
            transition: var(--transition);
            cursor: pointer;
        }

        .file-input-preview:hover {
            border-color: var(--primary);
        }

        .file-input-preview img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .file-input-preview i {
            font-size: 2.5rem;
            color: #9ca3af;
        }

        .current-foto {
            font-size: 0.85rem;
            color: var(--gray);
            margin-top: 5px;
        }

        /* PASSWORD INPUT GROUP */
        .password-input-group {
            position: relative;
        }

        .password-toggle {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--gray);
            cursor: pointer;
            font-size: 1.1rem;
            z-index: 2;
        }

        .password-toggle:hover {
            color: var(--primary);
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

            .form-container {
                padding: 20px;
            }

            .radio-group {
                flex-direction: column;
                gap: 15px;
            }

            .mobile-nav {
                display: flex;
            }

            .file-input-preview {
                width: 100px;
                height: 100px;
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

            .file-input-preview {
                width: 80px;
                height: 80px;
            }
        }

        /* ANIMATIONS */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(25px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .form-container, .alert {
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
            <img src="../assets/img/<?= $profile_picture ?>" alt="Profile" class="profile-picture" onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNDAiIGhlaWdodD0iNDAiIHZpZXdCb3g9IjAgMCA0MCA0MCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj4KPGNpcmNsZSBjeD0iMjAiIGN5PSIyMCIgcj0iMjAiIGZpbGw9IiMzYjgyZjYiLz4KPHBhdGggZD0iTTIwIDIyQzIzLjMxMzcgMjIgMjYgMTkuMzEzNyAyNiAxNkMyNiAxMi42ODYzIDIzLjMxMzc3IDEwIDIwIDEwQzE2LjY4NjMgMTAgMTQgMTMuNjg2MyAxNCAxNkMxNCAxOS4zMTM3IDE2LjY4NjMgMjIgMjAgMjJaIiBmaWxsPSJ3aGl0ZSIvPgo8cGF0aCBkPSJNMjggMzBDMjggMjcuNzkwMiAyNi4yMDk4IDI2IDI0IDI2SDE2QzEzLjc5MDIgMjYgMTIgMjcuNzkwMiAxMiAzMFYzMUMxMiAzMS41NTIzIDEyLjQ0NzcgMzIgMTMgMzJIMjdDMjcuNTUyMyAzMiAyOCAzMS41NTIzIDI4IDMxVjMwWiIgZmlsbD0id2hpdGUiLz4KPC9zdmc+'">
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
        <!-- Back Button -->
        <a href="anak.php" class="btn-back">
            <i class="fas fa-arrow-left"></i> Kembali ke Daftar Anak
        </a>

        <!-- Page Header -->
        <div class="page-header">
            <h1 class="page-title">Edit Data Anak</h1>
            <p class="page-description">Perbarui data anak <?= htmlspecialchars($anak['nama_anak']) ?></p>
        </div>

        <!-- Alert -->
        <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <div class="d-flex align-items-center">
                    <i class="fas fa-exclamation-circle me-2"></i>
                    <div><?= htmlspecialchars($_GET['error']) ?></div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <div class="d-flex align-items-center">
                    <i class="fas fa-check-circle me-2"></i>
                    <div><?= htmlspecialchars($_GET['success']) ?></div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Form Container -->
        <div class="form-container">
            <form method="post" action="req/anak-edit.php" enctype="multipart/form-data" id="anakForm">
                <input type="hidden" name="id_anak" value="<?= $anak['id_anak'] ?>">
                <input type="hidden" name="foto_lama" value="<?= $anak['foto'] ?>">

                <div class="form-group">
                    <label class="form-label">Nama Lengkap Anak</label>
                    <input type="text" name="nama_anak" class="form-control" 
                           value="<?= htmlspecialchars($anak['nama_anak']) ?>" 
                           placeholder="Masukkan nama lengkap anak" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Nama Panggilan</label>
                    <input type="text" name="nama_panggilan" class="form-control" 
                           value="<?= htmlspecialchars($anak['nama_panggilan']) ?>" 
                           placeholder="Masukkan nama panggilan">
                </div>

                <div class="form-group">
                    <label class="form-label">Jenis Kelamin</label>
                    <div class="radio-group">
                        <div class="radio-option">
                            <input type="radio" id="jenis_kelamin_l" name="jenis_kelamin" value="Laki-laki" 
                                   <?= ($anak['jenis_kelamin'] == 'Laki-laki') ? 'checked' : '' ?> required>
                            <label for="jenis_kelamin_l">Laki-laki</label>
                        </div>
                        <div class="radio-option">
                            <input type="radio" id="jenis_kelamin_p" name="jenis_kelamin" value="Perempuan" 
                                   <?= ($anak['jenis_kelamin'] == 'Perempuan') ? 'checked' : '' ?> required>
                            <label for="jenis_kelamin_p">Perempuan</label>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Nomor Induk</label>
                    <input type="number" name="nomor_induk" class="form-control" 
                           value="<?= $anak['nomor_induk'] ?>" 
                           placeholder="Masukkan nomor induk anak" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Username</label>
                    <input type="text" name="username" class="form-control" 
                           value="<?= htmlspecialchars($anak['username']) ?>" 
                           placeholder="Masukkan username untuk login" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Kelas</label>
                    <select name="id_kelas" class="form-control" required>
                        <option value="">Pilih Kelas</option>
                        <?php while($kelas = $kelas_result->fetch_assoc()): ?>
                            <option value="<?= $kelas['id_kelas'] ?>" 
                                <?= $anak['id_kelas'] == $kelas['id_kelas'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($kelas['nama_kelas']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Orang Tua</label>
                    <select name="id_ortu" class="form-control" required>
                        <option value="">Pilih Orang Tua</option>
                        <?php while($ortu = $ortu_result->fetch_assoc()): ?>
                            <option value="<?= $ortu['id_ortu'] ?>" 
                                <?= $anak['id_ortu'] == $ortu['id_ortu'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($ortu['nama_ortu']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <!-- Input Foto -->
                <div class="form-group">
                    <label class="form-label">Foto Profil</label>
                    <input type="file" name="foto" accept="image/*" class="form-control" id="fotoInput">
                    <div class="file-input-preview mt-2" id="fotoPreview">
                        <?php if ($anak['foto'] && $anak['foto'] != 'default-avatar.jpg'): ?>
                            <img src="../assets/img/anak/<?= $anak['foto'] ?>" 
                                 alt="Foto <?= htmlspecialchars($anak['nama_anak']) ?>"
                                 onerror="this.style.display='none'; document.getElementById('defaultIcon').style.display='flex';">
                            <i class="fas fa-child" id="defaultIcon" style="display: none;"></i>
                        <?php else: ?>
                            <i class="fas fa-child"></i>
                        <?php endif; ?>
                    </div>
                    <?php if ($anak['foto'] && $anak['foto'] != 'default-avatar.jpg'): ?>
                        <div class="current-foto">
                            <i class="fas fa-info-circle"></i> Foto saat ini: <?= $anak['foto'] ?>
                        </div>
                    <?php endif; ?>
                    <small class="text-muted">Format: JPG, PNG, JPEG. Maksimal 2MB. Kosongkan jika tidak ingin mengubah foto.</small>
                </div>

                <!-- Password Section -->
                <div class="password-section">
                    <div class="section-title">
                        <i class="fas fa-key"></i> Ubah Password
                    </div>
                    
                    <div class="alert-info">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-info-circle me-2"></i>
                            <div>
                                <strong>Informasi:</strong> Isi password baru jika ingin mengubah password anak ini. Biarkan kosong jika tidak ingin mengubah password.
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">Password Baru</label>
                                <div class="password-input-group">
                                    <input type="password" name="new_password" id="newPassword" class="form-control" 
                                           placeholder="Masukkan password baru">
                                    <button type="button" class="password-toggle" id="toggleNewPassword">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">Konfirmasi Password Baru</label>
                                <div class="password-input-group">
                                    <input type="password" name="confirm_password" id="confirmPassword" class="form-control" 
                                           placeholder="Konfirmasi password baru">
                                    <button type="button" class="password-toggle" id="toggleConfirmPassword">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                                <small class="text-muted mt-1 d-block">
                                    <i class="fas fa-info-circle"></i> Harus sama dengan password baru
                                </small>
                            </div>
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn-submit" name="update_anak">
                    <i class="fas fa-save"></i> Update Data Anak
                </button>
            </form>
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

    // Password toggle functionality
    const toggleNewPassword = document.getElementById('toggleNewPassword');
    const newPasswordInput = document.getElementById('newPassword');
    const toggleConfirmPassword = document.getElementById('toggleConfirmPassword');
    const confirmPasswordInput = document.getElementById('confirmPassword');

    if (toggleNewPassword && newPasswordInput) {
        toggleNewPassword.addEventListener('click', function() {
            const type = newPasswordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            newPasswordInput.setAttribute('type', type);
            this.innerHTML = type === 'password' ? '<i class="fas fa-eye"></i>' : '<i class="fas fa-eye-slash"></i>';
        });
    }

    if (toggleConfirmPassword && confirmPasswordInput) {
        toggleConfirmPassword.addEventListener('click', function() {
            const type = confirmPasswordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            confirmPasswordInput.setAttribute('type', type);
            this.innerHTML = type === 'password' ? '<i class="fas fa-eye"></i>' : '<i class="fas fa-eye-slash"></i>';
        });
    }

    // File input preview untuk foto anak
    const fotoInput = document.getElementById('fotoInput');
    const fotoPreview = document.getElementById('fotoPreview');

    if (fotoInput && fotoPreview) {
        fotoInput.addEventListener('change', function(e) {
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
                
                const reader = new FileReader();
                reader.onload = function(e) {
                    fotoPreview.innerHTML = `<img src="${e.target.result}" alt="Preview Foto" style="width: 100%; height: 100%; object-fit: cover;">`;
                }
                reader.readAsDataURL(file);
            }
        });

        // Click pada preview untuk trigger file input
        fotoPreview.addEventListener('click', function() {
            fotoInput.click();
        });
    }

    // Form validation
    const form = document.getElementById('anakForm');
    if (form) {
        form.addEventListener('submit', function(e) {
            const newPassword = document.getElementById('newPassword')?.value || '';
            const confirmPassword = document.getElementById('confirmPassword')?.value || '';
            
            // Check if passwords match (jika diisi)
            if (newPassword && confirmPassword && newPassword !== confirmPassword) {
                e.preventDefault();
                alert('Password baru dan konfirmasi password tidak sama!');
                confirmPasswordInput.focus();
                return false;
            }
            
            // Validasi Nomor Induk tidak boleh negatif
            const nomor_induk = document.querySelector('input[name="nomor_induk"]')?.value || '';
            if (parseInt(nomor_induk) < 0) {
                e.preventDefault();
                alert('Nomor Induk tidak boleh negatif!');
                document.querySelector('input[name="nomor_induk"]').focus();
                return false;
            }
            
            return true;
        });
    }

    // Active nav link highlighting
    const currentPage = window.location.pathname.split('/').pop();
    const navLinks = document.querySelectorAll('.sidebar-nav .nav-link');
    
    navLinks.forEach(link => {
        if (link.getAttribute('href') === 'anak.php') {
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
</script>

</body>
</html>