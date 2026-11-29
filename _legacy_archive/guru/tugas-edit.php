<?php
session_start();
include "../koneksi.php";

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

// Ambil data tugas yang akan diedit
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: tugas-anak.php?error=ID tugas tidak valid");
    exit();
}

$id_tugas = (int)$_GET['id'];

// Cek apakah tugas milik guru ini
$tugas = $conn->query("
    SELECT * FROM tugas 
    WHERE id_tugas = $id_tugas 
    AND id_guru = '$id_guru'
")->fetch_assoc();

if (!$tugas) {
    header("Location: tugas-anak.php?error=Tugas tidak ditemukan atau bukan milik Anda");
    exit();
}

// Ambil hanya kelas yang diajar oleh guru ini
$kelas = $conn->query("
    SELECT k.* 
    FROM kelas k 
    JOIN kelas_guru kg ON k.id_kelas = kg.id_kelas 
    WHERE kg.id_guru = '$id_guru' 
    ORDER BY k.nama_kelas ASC
");

// Format deadline untuk input datetime-local
$deadline_formatted = date('Y-m-d\TH:i', strtotime($tugas['deadline']));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Tugas - Dashboard Guru</title>
    
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.0/dist/css/bootstrap.min.css">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <style>
        :root {
            --primary: #10b981;
            --primary-dark: #059669;
            --primary-light: #a7f3d0;
            --secondary: #fbbf24;
            --accent: #f59e0b;
            --light: #f6f5f7;
            --dark: #333;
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

        .form-label.required::after {
            content: " *";
            color: #ef4444;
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
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1);
        }

        .form-textarea {
            min-height: 120px;
            resize: vertical;
        }

        .btn-submit {
            background: var(--secondary);
            border: none;
            color: #333;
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
            background: var(--accent);
            color: #333;
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        .btn-cancel {
            background: #6b7280;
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
            text-decoration: none;
            text-align: center;
            margin-top: 15px;
        }

        .btn-cancel:hover {
            background: #4b5563;
            color: white;
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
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

        /* INFO CARD */
        .info-card {
            background: #f0f9ff;
            border-radius: var(--radius);
            padding: 15px 20px;
            margin-bottom: 25px;
            border-left: 4px solid var(--primary);
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .info-card i {
            color: var(--primary);
            font-size: 1.3rem;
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

        /* DEADLINE STATUS */
        .deadline-status {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            margin-top: 5px;
        }

        .status-berlangsung {
            background: #dcfce7;
            color: #16a34a;
            border: 1px solid #bbf7d0;
        }

        .status-selesai {
            background: #fee2e2;
            color: #dc2626;
            border: 1px solid #fecaca;
        }

        /* CHARACTER COUNTER */
        .char-counter {
            font-size: 0.85rem;
            color: var(--gray);
            text-align: right;
            margin-top: 5px;
        }

        .char-counter.warning {
            color: #dc2626;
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

            .form-container {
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

            .form-container {
                padding: 15px;
            }
        }

        /* ANIMATIONS */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(25px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .form-container, .alert, .info-card {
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
                <a class="nav-link active" href="tugas-anak.php">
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
            <i class="fas fa-tasks"></i>
            <span>Edit Tugas</span>
        </div>
        <button class="menu-toggle" id="menuToggle">
            <i class="fas fa-bars"></i>
        </button>
    </div>

    <div class="content">
        <!-- Back Button -->
        <a href="tugas-anak.php" class="btn-back">
            <i class="fas fa-arrow-left"></i> Kembali ke Daftar Tugas
        </a>

        <!-- Page Header -->
        <div class="page-header">
            <h1 class="page-title">Edit Tugas</h1>
            <p class="page-description">Perbarui informasi tugas untuk siswa</p>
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

        <!-- Info Card -->
        <div class="info-card">
            <i class="fas fa-info-circle"></i>
            <div class="info-card-content">
                <h5>Informasi Tugas</h5>
                <p>
                    Status: 
                    <span class="deadline-status <?= $tugas['status'] == 'selesai' ? 'status-selesai' : 'status-berlangsung' ?>">
                        <i class="fas fa-<?= $tugas['status'] == 'selesai' ? 'check-circle' : 'clock' ?>"></i>
                        <?= $tugas['status'] == 'selesai' ? 'Selesai' : 'Sedang Berlangsung' ?>
                    </span>
                    • Dibuat: <?= date('d/m/Y H:i', strtotime($tugas['created_at'])) ?>
                </p>
            </div>
        </div>

        <!-- Form Container -->
        <div class="form-container">
            <form method="POST" action="req/tugas-edit.php" id="tugasForm">
                <input type="hidden" name="id_tugas" value="<?= $tugas['id_tugas'] ?>">
                <input type="hidden" name="id_guru" value="<?= $id_guru ?>">
                
                <div class="form-group">
                    <label class="form-label required">Judul Tugas</label>
                    <input type="text" name="judul" class="form-control" 
                           value="<?= htmlspecialchars($tugas['judul']) ?>" 
                           placeholder="Tambahkan judul tugas" 
                           maxlength="150" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Deskripsi Tugas</label>
                    <textarea name="deskripsi" class="form-control form-textarea" 
                              id="deskripsi"
                              placeholder="Deskripsi tugas, instruksi pengerjaan, atau catatan penting..."><?= htmlspecialchars($tugas['deskripsi'] ?? '') ?></textarea>
                    <div class="char-counter" id="charCounter"><?= strlen($tugas['deskripsi'] ?? '') ?>/1000 karakter</div>
                </div>

                <div class="form-group">
                    <label class="form-label required">Kelas</label>
                    <select name="id_kelas" class="form-control" required>
                        <?php if ($kelas->num_rows > 0): ?>
                            <?php while($k = $kelas->fetch_assoc()): ?>
                                <option value="<?= $k['id_kelas'] ?>"
                                    <?= $k['id_kelas'] == $tugas['id_kelas'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($k['nama_kelas']) ?>
                                </option>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <option value="" disabled>Anda tidak mengajar kelas apapun</option>
                        <?php endif; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label required">Deadline</label>
                    <input type="datetime-local" name="deadline" 
                           class="form-control" 
                           value="<?= $deadline_formatted ?>"
                           min="<?= date('Y-m-d\TH:i', strtotime('+1 hour')) ?>"
                           required>
                    
                    <div style="margin-top: 8px; font-size: 0.9rem; color: var(--gray);">
                        <i class="fas fa-calendar-alt"></i>
                        Deadline saat ini: <?= date('d/m/Y H:i', strtotime($tugas['deadline'])) ?>
                    </div>
                </div>

                <button type="submit" class="btn-submit" <?= $kelas->num_rows == 0 ? 'disabled' : '' ?>>
                    <i class="fas fa-save"></i> 
                    <?= $kelas->num_rows > 0 ? 'Simpan Perubahan' : 'Tidak dapat mengedit' ?>
                </button>
            </form>
        </div>
    </div>
</div>

<!-- Mobile Navigation -->
<div class="mobile-nav">
    <a href="tugas-anak.php" class="mobile-nav-item active">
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

    // Character counter for description
    const deskripsiInput = document.getElementById('deskripsi');
    const charCounter = document.getElementById('charCounter');
    
    if (deskripsiInput && charCounter) {
        deskripsiInput.addEventListener('input', function() {
            const charCount = this.value.length;
            charCounter.textContent = `${charCount}/1000 karakter`;
            
            if (charCount > 1000) {
                charCounter.classList.add('warning');
                // Potong teks jika melebihi 1000 karakter
                this.value = this.value.substring(0, 1000);
                charCounter.textContent = '1000/1000 karakter (maksimal)';
            } else if (charCount > 900) {
                charCounter.classList.add('warning');
            } else {
                charCounter.classList.remove('warning');
            }
        });
    }

    // Deadline validation
    const deadlineInput = document.querySelector('input[name="deadline"]');
    if (deadlineInput) {
        deadlineInput.addEventListener('change', function() {
            const selectedDate = new Date(this.value);
            const now = new Date();
            
            // Cek jika deadline kurang dari 1 jam dari sekarang
            const oneHourFromNow = new Date(now.getTime() + (60 * 60 * 1000));
            
            if (selectedDate < oneHourFromNow) {
                alert('Deadline harus minimal 1 jam dari sekarang. Siswa membutuhkan waktu untuk mengerjakan tugas.');
                // Kembalikan ke nilai sebelumnya
                this.value = '<?= $deadline_formatted ?>';
            }
        });
    }

    // Title character counter
    const judulInput = document.querySelector('input[name="judul"]');
    if (judulInput) {
        judulInput.addEventListener('input', function() {
            if (this.value.length > 150) {
                this.value = this.value.substring(0, 150);
            }
        });
    }

    // Form submission validation
    const tugasForm = document.getElementById('tugasForm');
    if (tugasForm) {
        tugasForm.addEventListener('submit', function(e) {
            const kelasSelect = document.querySelector('select[name="id_kelas"]');
            const judul = document.querySelector('input[name="judul"]').value.trim();
            
            // Validasi kelas dipilih
            if (!kelasSelect.value) {
                e.preventDefault();
                alert('Silakan pilih kelas untuk tugas ini.');
                kelasSelect.focus();
                return false;
            }
            
            // Validasi judul tidak kosong
            if (!judul) {
                e.preventDefault();
                alert('Judul tugas tidak boleh kosong.');
                document.querySelector('input[name="judul"]').focus();
                return false;
            }
            
            // Validasi judul minimal 3 karakter
            if (judul.length < 3) {
                e.preventDefault();
                alert('Judul tugas minimal 3 karakter.');
                document.querySelector('input[name="judul"]').focus();
                return false;
            }
            
            return true;
        });
    }
    
    // Active nav link highlighting
    const navLinks = document.querySelectorAll('.sidebar-nav .nav-link');
    
    navLinks.forEach(link => {
        if (link.getAttribute('href') === 'tugas-anak.php') {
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

    // Set minimum datetime to current time + 1 hour
    document.addEventListener('DOMContentLoaded', function() {
        const now = new Date();
        now.setHours(now.getHours() + 1);
        const minDateTime = now.toISOString().slice(0, 16);
        
        const datetimeInput = document.querySelector('input[type="datetime-local"]');
        if (datetimeInput) {
            datetimeInput.setAttribute('min', minDateTime);
        }
    });
</script>

</body>
</html>