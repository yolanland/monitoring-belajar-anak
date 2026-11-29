<?php
session_start();
include 'koneksi.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $username = $_POST['nama']; // username
    $password = $_POST['password'];
    $role     = $_POST['role'];

    // Tentukan tabel login
    if ($role == 'admin') {
        $table   = 'admin';
        $id_col  = 'id_admin';
        $usercol = 'username';
    }
    elseif ($role == 'guru') {
        $table   = 'guru';
        $id_col  = 'id_guru';
        $usercol = 'username';
    }
    elseif ($role == 'orangtua') {
        // ❗ LOGIN ORANG TUA VIA TABEL ANAK
        $table   = 'anak';
        $id_col  = 'id_anak';
        $usercol = 'username';
    }
    else {
        echo "<script>alert('Role tidak valid');window.location='login.php';</script>";
        exit();
    }

    // Ambil user berdasarkan username
    $stmt = $conn->prepare("SELECT * FROM $table WHERE $usercol = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $data = $result->fetch_assoc();

        // CEK PASSWORD HASH
        if (password_verify($password, $data['password'])) {

            $_SESSION['role']     = $role;
            $_SESSION['username'] = $data[$usercol];

            // SESSION KHUSUS
            if ($role == 'admin') {
                $_SESSION['id_admin'] = $data['id_admin'];
                header("Location: admin/dashboard.php");
            }
            elseif ($role == 'guru') {
                $_SESSION['id_guru'] = $data['id_guru'];
                header("Location: guru/dashboard.php");
            }
            else {
                // ORANG TUA
                $_SESSION['id_anak']      = $data['id_anak'];
                $_SESSION['id_ortu']  = $data['id_ortu'];
                header("Location: orangtua/dashboard.php");
            }
            exit();

        } else {
            echo "<script>alert('Password salah');window.location='login.php';</script>";
        }
    } else {
        echo "<script>alert('Username tidak ditemukan');window.location='login.php';</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Monitoring Anak - Login</title>
    <link rel="icon" type="image/x-icon" href="assets/img/boneka.jpg">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.14.0/css/all.min.css">
    <style>
        /* VARIABLES - Updated colors only */
        :root {
            --primary: #10b981;           /* Green */
            --primary-dark: #059669;      /* Dark Green */
            --secondary: #fbbf24;         /* Yellow for accents */
            --button-color: #fbbf24;      /* Yellow for buttons */
            --button-hover: #f59e0b;      /* Darker yellow for button hover */
            --light: #f6f5f7;
            --dark: #333;
            --success: #4caf50;
            --error: #f44336;
            --shadow: 0 14px 28px rgba(0,0,0,0.25), 0 10px 10px rgba(0,0,0,0.22);
            --shadow-light: 0 5px 15px rgba(0,0,0,0.1);
            --radius: 10px;
            --transition: all 0.3s ease;
        }

        /* BASE STYLES */
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            -webkit-tap-highlight-color: transparent;
        }

        body {
            background: var(--light);
            display: flex;
            justify-content: center;
            align-items: center;
            flex-direction: column;
            font-family: 'Montserrat', sans-serif;
            min-height: 100vh;
            padding: 20px;
            touch-action: pan-y;
        }

        h1 {
            font-weight: bold;
            margin: 0 0 10px;
            color: #0d4725ff;
        }

        h2 {
            text-align: center;
            margin-bottom: 30px;
            color: var(--dark);
            font-size: 1.8rem;
        }

        p {
            font-size: 14px;
            font-weight: 100;
            line-height: 20px;
            letter-spacing: 0.5px;
            margin: 20px 0 30px;
        }

        a {
            color: var(--primary);
            font-size: 14px;
            text-decoration: none;
            margin: 15px 0;
            transition: var(--transition);
        }

        a:hover {
            color: var(--primary-dark);
        }

        button {
            border-radius: 20px;
            border: 1px solid var(--button-color);
            background-color: var(--button-color);
            color: #333;
            font-size: 12px;
            font-weight: bold;
            padding: 12px 45px;
            letter-spacing: 1px;
            text-transform: uppercase;
            transition: var(--transition);
            cursor: pointer;
        }

        button:hover {
            background-color: var(--button-hover);
            border-color: var(--button-hover);
            transform: scale(1.05);
        }

        button:active {
            transform: scale(0.95);
        }

        button.ghost {
            background-color: transparent;
            border-color: #FFFFFF;
            color: #FFFFFF;
        }

        button.ghost:hover {
            background-color: rgba(255, 255, 255, 0.2);
        }

        form {
            background-color: #FFFFFF;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            padding: 0 50px;
            height: 100%;
            text-align: center;
        }

        input {
            background-color: #eee;
            border: none;
            padding: 12px 15px;
            margin: 8px 0;
            width: 100%;
            border-radius: 20px;
            font-size: 14px;
            transition: var(--transition);
        }

        input:focus {
            outline: none;
            border: 2px solid var(--primary);
            background: #fff;
            box-shadow: 0 0 5px rgba(16, 185, 129, 0.3);
        }

        /* CONTAINER STYLES */
        .container {
            background-color: #fff;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            position: relative;
            overflow: hidden;
            width: 100%;
            max-width: 1000px;
            min-height: 600px;
            margin: 0 auto;
        }

        .form-container {
            position: absolute;
            top: 0;
            height: 100%;
            transition: all 0.6s ease-in-out;
        }

        .sign-in-container {
            left: 0;
            width: 50%;
            z-index: 2;
        }

        .container.right-panel-active .sign-in-container {
            transform: translateX(100%);
        }

        .sign-up-container {
            left: 0;
            width: 50%;
            opacity: 0;
            z-index: 1;
        }

        .container.right-panel-active .sign-up-container {
            transform: translateX(100%);
            opacity: 1;
            z-index: 5;
            animation: show 0.6s;
        }

        @keyframes show {
            0%, 49.99% {
                opacity: 0;
                z-index: 1;
            }
            
            50%, 100% {
                opacity: 1;
                z-index: 5;
            }
        }

        .overlay-container {
            position: absolute;
            top: 0;
            left: 50%;
            width: 50%;
            height: 100%;
            overflow: hidden;
            transition: transform 0.6s ease-in-out;
            z-index: 100;
        }

        .container.right-panel-active .overlay-container{
            transform: translateX(-100%);
        }

        .overlay {
            background: var(--primary);
            background: linear-gradient(to right, var(--primary), var(--primary-dark));
            background-repeat: no-repeat;
            background-size: cover;
            background-position: 0 0;
            color: #FFFFFF;
            position: relative;
            left: -100%;
            height: 100%;
            width: 200%;
            transform: translateX(0);
            transition: transform 0.6s ease-in-out;
        }

        .container.right-panel-active .overlay {
            transform: translateX(50%);
        }

        .overlay-panel {
            position: absolute;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            padding: 0 40px;
            text-align: center;
            top: 0;
            height: 100%;
            width: 50%;
            transform: translateX(0);
            transition: transform 0.6s ease-in-out;
        }

        .overlay-left {
            transform: translateX(-20%);
        }

        .container.right-panel-active .overlay-left {
            transform: translateX(0);
        }

        .overlay-right {
            right: 0;
            transform: translateX(0);
        }

        .container.right-panel-active .overlay-right {
            transform: translateX(20%);
        }

        .social-container {
            margin: 20px 0;
            width: 100%;
        }

        .social-container span {
            display: block;
            margin-bottom: 15px;
            font-size: 14px;
            color: #666;
        }

        /* SELECT STYLES */
        .select-wrapper {
            position: relative;
            width: 100%;
            margin: 8px 0;
        }

        .select-wrapper select {
            width: 100%;
            padding: 12px 15px;
            border: none;
            border-radius: 20px;
            background: #eee;
            font-size: 14px;
            color: #333;
            appearance: none;
            -webkit-appearance: none;
            -moz-appearance: none;
            transition: var(--transition);
            cursor: pointer;
        }

        .select-wrapper select:hover {
            background: #f0f0f0;
            box-shadow: 0 0 5px rgba(50, 61, 99, 0.2);
        }

        .select-wrapper select:focus {
            outline: none;
            border: 2px solid var(--primary);
            background: #fff;
        }

        .select-wrapper::after {
            content: "\f107";
            font-family: "Font Awesome 5 Free";
            font-weight: 900;
            position: absolute;
            top: 50%;
            right: 15px;
            transform: translateY(-50%);
            color: var(--primary);
            pointer-events: none;
            font-size: 16px;
        }

        /* MOBILE SWIPE INDICATOR */
        .swipe-indicator {
            display: none;
            position: absolute;
            bottom: 20px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 200;
            text-align: center;
            color: var(--primary);
            font-size: 14px;
            background: rgba(255, 255, 255, 0.8);
            padding: 8px 15px;
            border-radius: 20px;
            box-shadow: var(--shadow-light);
        }

        .swipe-indicator i {
            margin-right: 5px;
            animation: bounce 2s infinite;
        }

        @keyframes bounce {
            0%, 20%, 50%, 80%, 100% {
                transform: translateX(0);
            }
            40% {
                transform: translateX(-5px);
            }
            60% {
                transform: translateX(-3px);
            }
        }

        /* MOBILE FORM NAVIGATION */
        .mobile-nav {
            display: none;
            position: absolute;
            bottom: 20px;
            left: 0;
            width: 100%;
            text-align: center;
            z-index: 150;
        }

        .mobile-nav-dots {
            display: flex;
            justify-content: center;
            gap: 10px;
        }

        .dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background-color: rgba(255, 255, 255, 0.5);
            transition: var(--transition);
            cursor: pointer;
        }

        .dot.active {
            background-color: #fff;
            transform: scale(1.2);
        }

        /* RESPONSIVE STYLES */
        @media (max-width: 768px) {
            h2 {
                font-size: 1.5rem;
                margin-bottom: 20px;
            }
            
            .container {
                min-height: 500px;
                overflow: hidden;
                position: relative;
            }
            
            .form-container {
                width: 100%;
                transition: transform 0.5s ease-in-out;
            }
            
            .sign-in-container, 
            .sign-up-container {
                width: 100%;
            }
            
            .overlay-container {
                display: none;
            }
            
            .container.right-panel-active .sign-in-container {
                transform: translateX(-100%);
                opacity: 0;
            }
            
            .container.right-panel-active .sign-up-container {
                transform: translateX(0);
                opacity: 1;
            }
            
            form {
                padding: 0 30px;
            }

            /* Show swipe indicator on mobile */
            .swipe-indicator {
                display: block;
            }

            /* Show mobile navigation dots */
            .mobile-nav {
                display: block;
            }
        }

        @media (max-width: 480px) {
            h2 {
                font-size: 1.3rem;
            }
            
            form {
                padding: 0 20px;
            }
            
            button {
                padding: 10px 35px;
            }
        }

        /* LOADING ANIMATION */
        .loading {
            display: none;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255,255,255,.3);
            border-radius: 50%;
            border-top-color: #fff;
            animation: spin 1s ease-in-out infinite;
            margin-left: 10px;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        /* NOTIFICATION STYLES */
        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 15px 20px;
            border-radius: 5px;
            color: white;
            font-weight: bold;
            z-index: 1000;
            opacity: 0;
            transform: translateY(-20px);
            transition: all 0.3s ease;
        }

        .notification.show {
            opacity: 1;
            transform: translateY(0);
        }

        .notification.success {
            background-color: var(--success);
        }

        .notification.error {
            background-color: var(--error);
        }
    </style>
</head>
<body>

<h2>Sebelum Masuk Halaman, Ayo login terlebih dahulu!</h2>

<div class="container" id="container">
    <!-- BAGIAN LOGIN ORANG TUA -->
    <div class="form-container sign-in-container">
        <form action="login.php" method="POST" id="orangtuaForm">
            <h1>Login Orang Tua</h1>
            <div class="social-container">
                <span>Masuk sebagai Orang Tua/Wali Anak</span>
                <input type="text" name="nama" placeholder="Username" required />
                <input type="password" name="password" placeholder="Password" required />
                <input type="hidden" name="role" value="orangtua">
            </div>
            <button type="submit" id="submitOrangtua">
                <span>Masuk</span>
                <div class="loading" id="loadingOrangtua"></div>
            </button>
        </form>
    </div>

    <!-- BAGIAN LOGIN ADMIN / GURU -->
    <div class="form-container sign-up-container">
        <form action="login.php" method="POST" id="adminGuruForm">
            <h1>Login Admin / Guru</h1>
            <div class="social-container">
                <span>Pilih peran kamu</span>
                <input type="text" name="nama" placeholder="Username" required />
                <input type="password" name="password" placeholder="Password" required />

                <!-- Dropdown dengan style modern -->
                <div class="select-wrapper">
                    <select name="role" required>
                        <option value="" disabled selected>Pilih Role</option>
                        <option value="admin">Admin</option>
                        <option value="guru">Guru</option>
                    </select>
                </div>
            </div>
            <button type="submit" id="submitAdminGuru">
                <span>Masuk</span>
                <div class="loading" id="loadingAdminGuru"></div>
            </button>
        </form>
    </div>

    <!-- ANIMASI OVERLAY -->
    <div class="overlay-container">
        <div class="overlay">
            <div class="overlay-panel overlay-left">
                <h1>Login Admin / Guru</h1>
                <p>Silakan login untuk masuk ke sistem sebagai Admin atau Guru</p>
                <button class="ghost" id="signIn">Login Admin/Guru</button>
            </div>
            <div class="overlay-panel overlay-right">
                <h1>Login Orang Tua</h1>
                <p>Masuk untuk memantau perkembangan anak</p>
                <button class="ghost" id="signUp">Login Orang Tua</button>
            </div>
        </div>
    </div>

    <!-- SWIPE INDICATOR FOR MOBILE -->
    <div class="swipe-indicator" id="swipeIndicator">
        <i class="fas fa-arrow-left"></i> Geser untuk login Admin/Guru
    </div>

    <!-- MOBILE NAVIGATION DOTS -->
    <div class="mobile-nav">
        <div class="mobile-nav-dots">
            <div class="dot active" data-target="orangtua"></div>
            <div class="dot" data-target="admin"></div>
        </div>
    </div>
</div>

<!-- NOTIFICATION -->
<div id="notification" class="notification"></div>

<script>
    // DOM Elements
    const signUpButton = document.getElementById('signUp');
    const signInButton = document.getElementById('signIn');
    const container = document.getElementById('container');
    const orangtuaForm = document.getElementById('orangtuaForm');
    const adminGuruForm = document.getElementById('adminGuruForm');
    const submitOrangtua = document.getElementById('submitOrangtua');
    const submitAdminGuru = document.getElementById('submitAdminGuru');
    const loadingOrangtua = document.getElementById('loadingOrangtua');
    const loadingAdminGuru = document.getElementById('loadingAdminGuru');
    const notification = document.getElementById('notification');
    const forgotPassword = document.getElementById('forgotPassword');
    const swipeIndicator = document.getElementById('swipeIndicator');
    const dots = document.querySelectorAll('.dot');

    // Touch events for mobile swipe
    let touchStartX = 0;
    let touchEndX = 0;
    const swipeThreshold = 50; // Minimum distance for a swipe

    // Event Listeners
    signUpButton.addEventListener('click', () => {
        container.classList.add('right-panel-active');
        updateSwipeIndicator();
        updateDots('admin');
    });

    signInButton.addEventListener('click', () => {
        container.classList.remove('right-panel-active');
        updateSwipeIndicator();
        updateDots('orangtua');
    });

    // Touch events for mobile swipe
    container.addEventListener('touchstart', e => {
        touchStartX = e.changedTouches[0].screenX;
    });

    container.addEventListener('touchend', e => {
        touchEndX = e.changedTouches[0].screenX;
        handleSwipe();
    });

    // Mouse events for desktop drag (optional)
    let mouseDownX = 0;
    let mouseUpX = 0;

    container.addEventListener('mousedown', e => {
        mouseDownX = e.clientX;
    });

    container.addEventListener('mouseup', e => {
        mouseUpX = e.clientX;
        if (Math.abs(mouseUpX - mouseDownX) > swipeThreshold) {
            if (mouseUpX < mouseDownX) {
                // Swipe left - show admin/guru form
                container.classList.add('right-panel-active');
                updateSwipeIndicator();
                updateDots('admin');
            } else {
                // Swipe right - show orangtua form
                container.classList.remove('right-panel-active');
                updateSwipeIndicator();
                updateDots('orangtua');
            }
        }
    });

    // Handle swipe gesture
    function handleSwipe() {
        const swipeDistance = touchEndX - touchStartX;
        
        if (Math.abs(swipeDistance) > swipeThreshold) {
            if (swipeDistance < 0) {
                // Swipe left - show admin/guru form
                container.classList.add('right-panel-active');
                updateSwipeIndicator();
                updateDots('admin');
            } else {
                // Swipe right - show orangtua form
                container.classList.remove('right-panel-active');
                updateSwipeIndicator();
                updateDots('orangtua');
            }
        }
    }

    // Update swipe indicator text based on current form
    function updateSwipeIndicator() {
        if (container.classList.contains('right-panel-active')) {
            swipeIndicator.innerHTML = '<i class="fas fa-arrow-right"></i> Geser untuk login Orang Tua';
        } else {
            swipeIndicator.innerHTML = '<i class="fas fa-arrow-left"></i> Geser untuk login Admin/Guru';
        }
    }

    // Update navigation dots
    function updateDots(target) {
        dots.forEach(dot => {
            dot.classList.remove('active');
            if (dot.getAttribute('data-target') === target) {
                dot.classList.add('active');
            }
        });
    }

    // Dot navigation
    dots.forEach(dot => {
        dot.addEventListener('click', () => {
            const target = dot.getAttribute('data-target');
            if (target === 'admin') {
                container.classList.add('right-panel-active');
            } else {
                container.classList.remove('right-panel-active');
            }
            updateSwipeIndicator();
            updateDots(target);
        });
    });

    // Form submission with loading animation
    orangtuaForm.addEventListener('submit', function(e) {
        // Show loading animation
        submitOrangtua.disabled = true;
        loadingOrangtua.style.display = 'inline-block';
        submitOrangtua.querySelector('span').textContent = 'Memproses...';
        
        // In a real app, you would send the form data via AJAX here
        // For now, we'll just simulate a delay
        setTimeout(() => {
            // Reset button state
            submitOrangtua.disabled = false;
            loadingOrangtua.style.display = 'none';
            submitOrangtua.querySelector('span').textContent = 'Masuk';
        }, 2000);
    });

    adminGuruForm.addEventListener('submit', function(e) {
        // Show loading animation
        submitAdminGuru.disabled = true;
        loadingAdminGuru.style.display = 'inline-block';
        submitAdminGuru.querySelector('span').textContent = 'Memproses...';
        
        // In a real app, you would send the form data via AJAX here
        // For now, we'll just simulate a delay
        setTimeout(() => {
            // Reset button state
            submitAdminGuru.disabled = false;
            loadingAdminGuru.style.display = 'none';
            submitAdminGuru.querySelector('span').textContent = 'Masuk';
        }, 2000);
    });

    // Forgot password functionality
    forgotPassword.addEventListener('click', function(e) {
        e.preventDefault();
        showNotification('Fitur lupa password sedang dalam pengembangan', 'error');
    });

    // Notification function
    function showNotification(message, type) {
        notification.textContent = message;
        notification.className = `notification ${type} show`;
        
        setTimeout(() => {
            notification.classList.remove('show');
        }, 3000);
    }

    // Auto-detect mobile devices and adjust UI
    function detectMobile() {
        if (window.innerWidth <= 768) {
            // On mobile, we'll default to showing the orang tua form first
            container.classList.remove('right-panel-active');
            updateSwipeIndicator();
            updateDots('orangtua');
        }
    }

    // Initialize on page load
    window.addEventListener('load', detectMobile);
    window.addEventListener('resize', detectMobile);

    // Add input validation
    const inputs = document.querySelectorAll('input');
    inputs.forEach(input => {
        input.addEventListener('blur', function() {
            if (this.value.trim() === '') {
                this.style.border = '2px solid var(--error)';
            } else {
                this.style.border = 'none';
            }
        });
        
        input.addEventListener('focus', function() {
            this.style.border = '2px solid var(--primary)';
        });
    });
</script>
    
</body>
</html>