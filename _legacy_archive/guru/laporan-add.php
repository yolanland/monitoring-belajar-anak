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

// ambil kelas guru (kelas_guru)
$kelas = $conn->query("SELECT k.* FROM kelas k JOIN kelas_guru kg ON k.id_kelas = kg.id_kelas WHERE kg.id_guru = '$id_guru'");

// Ambil anak berdasarkan kelas yang diajar guru
$anak = $conn->query("SELECT a.* FROM anak a JOIN kelas k ON a.id_kelas = k.id_kelas JOIN kelas_guru kg ON k.id_kelas = kg.id_kelas WHERE kg.id_guru = '$id_guru' ORDER BY a.nama_anak");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Laporan</title>
    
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
            width: 150px;
            height: 150px;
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

        .file-input-preview i {
            font-size: 3rem;
            color: #9ca3af;
        }

        /* KETERANGAN TEXTAREA */
        .form-textarea {
            min-height: 100px;
            resize: vertical;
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

            .file-input-preview {
                width: 120px;
                height: 120px;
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
                width: 100px;
                height: 100px;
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

        /* HIDDEN INPUT FOR ID GURU */
        .hidden-input {
            display: none;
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
                <a class="nav-link active" href="laporan-guru.php">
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
            <img src="../assets/img/<?= $profile_picture ?>" alt="Profile" class="profile-picture" onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNDAiIGhlaWdodD0iNDAiIHZpZXdCb3g9IjAgMCA0MCA0MCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj4KPGNpcmNsZSBjeD0iMjAiIGN5PSIyMCIgcj0iMjAiIGZpbGw9IiMxMGI5ODEiLz4KPHBhdGggZD0iTTIwIDIyQzIzLjMxMzcgMjIgMjYgMTkuMzEzNyAyNiAxNkMyNiAxMy42ODYzIDIzLjMxMzcgMTAgMjAgMTBDMTYuNjg2MyAxMCAxNCAxMy42ODYzIDE0IDE2QzE0IDE5LjMxMzcgMTYuNjg2MyAyMiAyMCAyMloiIGZpbGw9IndoaXRlIi8+CjxwYXRoIGQ9Ik0yOCAzMEMyOCAyNy43OTAyIDI2LjIwOTggMjYgMjQgMjZIMTZDMTMuNzkwMiAyNiAxMiAyNy43OTAyIDEyIDMwVjMxQzEyIDMxLjU1MjMgMTIuNDQ3NyAzMiAxMyAzMkgyN0MyNy41NTIzIDMyIDI4IDMxLjU1MjMgMjggMzFWMzBaIiBmaWxsPSJ3aGl0ZSIvPgo8L3N2Zz4K'">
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
            <i class="fas fa-file-alt"></i>
            <span>Tambah Laporan</span>
        </div>
        <button class="menu-toggle" id="menuToggle">
            <i class="fas fa-bars"></i>
        </button>
    </div>

    <div class="content">
        <!-- Back Button -->
        <a href="laporan-guru.php" class="btn-back">
            <i class="fas fa-arrow-left"></i> Kembali ke Daftar Laporan
        </a>

        <!-- Page Header -->
        <div class="page-header">
            <h1 class="page-title">Tambah Laporan Baru</h1>
            <p class="page-description">Isi form berikut untuk mengupload laporan perkembangan anak</p>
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
            <form method="POST" action="req/laporan-add.php" enctype="multipart/form-data" id="laporanForm">
                <!-- Hidden input untuk id_guru -->
                <input type="hidden" name="id_guru" value="<?= $id_guru ?>">
                
                <div class="form-group">
                    <label class="form-label required">Kelas</label>
                    <select name="id_kelas" class="form-control" id="id_kelas" required>
                        <option value="">-- Pilih Kelas --</option>
                        <?php 
                        $kelas_result = $conn->query("SELECT k.* FROM kelas k JOIN kelas_guru kg ON k.id_kelas = kg.id_kelas WHERE kg.id_guru = '$id_guru'");
                        while($k = $kelas_result->fetch_assoc()): 
                        ?>
                            <option value="<?= $k['id_kelas'] ?>"><?= htmlspecialchars($k['nama_kelas']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label required">Anak</label>
                    <select name="id_anak" class="form-control" id="id_anak" required>
                        <option value="">-- Pilih Anak --</option>
                        <?php 
                        $anak_result = $conn->query("SELECT a.* FROM anak a JOIN kelas k ON a.id_kelas = k.id_kelas JOIN kelas_guru kg ON k.id_kelas = kg.id_kelas WHERE kg.id_guru = '$id_guru' ORDER BY a.nama_anak");
                        while($a = $anak_result->fetch_assoc()): 
                        ?>
                            <option value="<?= $a['id_anak'] ?>" data-kelas="<?= $a['id_kelas'] ?>">
                                <?= htmlspecialchars($a['nama_anak']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label required">Tanggal Laporan</label>
                    <input type="date" name="tanggal_laporan" class="form-control" value="<?= date('Y-m-d') ?>" required>
                </div>

                <div class="form-group">
                    <label class="form-label required">Upload File Laporan</label>
                    <input type="file" name="file_laporan" class="form-control" accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png" id="fileInput" required>
                    
                    <div class="file-input-preview mt-2" id="filePreview">
                        <i class="fas fa-file-upload"></i>
                    </div>
                    <small class="text-muted">Format: PDF, DOC, DOCX, XLS, XLSX, JPG, JPEG, PNG. Maksimal 10MB</small>
                </div>

                <button type="submit" class="btn-submit">
                    <i class="fas fa-upload"></i> Upload Laporan
                </button>
            </form>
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
    <a href="laporan-guru.php" class="mobile-nav-item active">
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

    // File input preview untuk laporan
    const fileInput = document.getElementById('fileInput');
    const filePreview = document.getElementById('filePreview');

    if (fileInput && filePreview) {
        fileInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                // Validasi ukuran file (max 10MB)
                if (file.size > 10 * 1024 * 1024) {
                    alert('Ukuran file maksimal 10MB');
                    this.value = '';
                    filePreview.innerHTML = '<i class="fas fa-file-upload"></i>';
                    return;
                }
                
                // Validasi tipe file
                const validTypes = [
                    'application/pdf',
                    'application/msword',
                    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                    'application/vnd.ms-excel',
                    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                    'image/jpeg',
                    'image/jpg',
                    'image/png'
                ];
                
                if (!validTypes.includes(file.type)) {
                    alert('Format file harus PDF, DOC, DOCX, XLS, XLSX, JPG, JPEG, atau PNG');
                    this.value = '';
                    filePreview.innerHTML = '<i class="fas fa-file-upload"></i>';
                    return;
                }
                
                // Tampilkan nama file di preview
                filePreview.innerHTML = `
                    <div style="text-align: center; padding: 20px;">
                        <i class="fas fa-file-alt" style="font-size: 2.5rem; color: #10b981; margin-bottom: 10px;"></i>
                        <div style="font-size: 0.9rem; color: #333; word-break: break-word;">${file.name}</div>
                        <div style="font-size: 0.8rem; color: #64748b; margin-top: 5px;">${(file.size / 1024 / 1024).toFixed(2)} MB</div>
                    </div>
                `;
            } else {
                filePreview.innerHTML = '<i class="fas fa-file-upload"></i>';
            }
        });

        // Click pada preview untuk trigger file input
        filePreview.addEventListener('click', function() {
            fileInput.click();
        });
    }

    // Filter anak berdasarkan kelas yang dipilih
    const kelasSelect = document.getElementById('id_kelas');
    const anakSelect = document.getElementById('id_anak');

    if (kelasSelect && anakSelect) {
        kelasSelect.addEventListener('change', function() {
            const selectedKelas = this.value;
            const options = anakSelect.querySelectorAll('option');
            
            // Reset pilihan anak
            anakSelect.value = '';
            
            // Tampilkan semua option
            options.forEach(option => {
                if (option.value === '') {
                    // Option default tetap tampil
                    option.style.display = 'block';
                } else {
                    const kelasAnak = option.getAttribute('data-kelas');
                    if (selectedKelas === '' || kelasAnak === selectedKelas) {
                        option.style.display = 'block';
                    } else {
                        option.style.display = 'none';
                    }
                }
            });
        });
    }
    
    // Active nav link highlighting
    const currentPage = window.location.pathname.split('/').pop();
    const navLinks = document.querySelectorAll('.sidebar-nav .nav-link');
    
    navLinks.forEach(link => {
        if (link.getAttribute('href') === 'laporan-guru.php') {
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

    // Set maximum date to today
    document.addEventListener('DOMContentLoaded', function() {
        const dateInput = document.querySelector('input[type="date"]');
        if (dateInput) {
            const today = new Date().toISOString().split('T')[0];
            dateInput.setAttribute('max', today);
        }
    });
</script>

</body>
</html>