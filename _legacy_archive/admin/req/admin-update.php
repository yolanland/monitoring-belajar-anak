<?php
session_start();
include "../../koneksi.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../../login.php");
    exit();
}

$username = $_SESSION['username'];
$admin = $conn->query("SELECT * FROM admin WHERE username='$username'")->fetch_assoc();

$aksi = $_POST['aksi'];



// 1. UPDATE FOTO

if ($aksi == "foto") {

    if (!empty($_FILES['foto']['name'])) {
        $nama_file = $_FILES['foto']['name'];
        $tmp = $_FILES['foto']['tmp_name'];

        $ext = strtolower(pathinfo($nama_file, PATHINFO_EXTENSION));
        $valid = ['jpg', 'jpeg', 'png', 'gif'];

        if (!in_array($ext, $valid)) {
            header("Location: ../pengaturan.php?error=Format foto tidak valid");
            exit();
        }

        $foto = time() . "_" . $nama_file;
        move_uploaded_file($tmp, "../../assets/img/" . $foto);

        $conn->query("UPDATE admin SET foto='$foto' WHERE id_admin='{$admin['id_admin']}'");

        header("Location: ../pengaturan.php?success=Foto berhasil diperbarui");
        exit();
    }

    header("Location: ../pengaturan.php?error=Tidak ada foto yang diupload");
    exit();
}




// 2. UPDATE NAMA / EMAIL / USERNAME

if ($aksi == "akun") {

    $nama = $_POST['nama'];
    $user = $_POST['username'];
    $email = $_POST['email'];

    $conn->query("
        UPDATE admin SET 
            nama='$nama',
            username='$user',
            email='$email'
        WHERE id_admin='{$admin['id_admin']}'
    ");

    // update session username supaya navbar update
    $_SESSION['username'] = $user;

    header("Location: ../pengaturan.php?success=Informasi akun berhasil diperbarui");
    exit();
}




// 3. UPDATE PASSWORD
if ($aksi == "password") {

    $old = $_POST['old'];
    $new = $_POST['new'];

    // cek password lama
    if (!password_verify($old, $admin['password'])) {
        header("Location: ../pengaturan.php?error=Password lama salah");
        exit();
    }

    // cek minimal 6 karakter
    if (strlen($new) < 6) {
        header("Location: ../pengaturan.php?error=Password baru minimal 6 karakter");
        exit();
    }

    $hash = password_hash($new, PASSWORD_DEFAULT);

    $conn->query("
        UPDATE admin SET 
            password='$hash'
        WHERE id_admin='{$admin['id_admin']}'
    ");

    header("Location: ../pengaturan.php?success=Password berhasil diubah");
    exit();
}
