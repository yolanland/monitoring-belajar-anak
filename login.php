<?php
session_start();
include 'koneksi.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nama = $_POST['nama'];
    $password = $_POST['password'];
    $role = $_POST['role'];

    $sql = "SELECT * FROM users WHERE nama='$nama' AND password='$password' AND role='$role'";
    $result = $conn->query($sql);

    if ($result->num_rows > 0) {
        $_SESSION['nama'] = $nama;
        $_SESSION['role'] = $role;

        if ($role == 'admin') {
            header("Location: admin_dashboard.php");
        } elseif ($role == 'guru') {
            header("Location: guru_dashboard.php");
        } elseif ($role == 'orangtua') {
            header("Location: orangtua_dashboard.php");
        }
        exit();
    } else {
        echo "<script>alert('Login gagal! Cek kembali nama, password, atau peran Anda.'); window.location='loginpage.html';</script>";
    }
}
?>
