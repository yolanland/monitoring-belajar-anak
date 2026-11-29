<?php
session_start();
include "../../koneksi.php";

/* ===============================
   CEK LOGIN & ROLE
================================ */
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'guru') {
    header("Location: ../../login.php");
    exit();
}

$username_session = $_SESSION['username'];
$aksi = $_POST['aksi'] ?? '';

/* ===============================
   AMBIL DATA GURU
================================ */
$guru = $conn->query("
    SELECT * FROM guru 
    WHERE username = '$username_session'
")->fetch_assoc();

if (!$guru) {
    header("Location: ../pengaturan.php?error=Data guru tidak ditemukan");
    exit();
}

$id_guru = $guru['id_guru'];

/* ===============================
   AKSI: UBAH FOTO
================================ */
if ($aksi == 'foto') {

    if (!isset($_FILES['foto']) || $_FILES['foto']['error'] != 0) {
        header("Location: ../pengaturan.php?error=File foto tidak valid");
        exit();
    }

    $allowed = ['jpg', 'jpeg', 'png'];
    $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));

    if (!in_array($ext, $allowed)) {
        header("Location: ../pengaturan.php?error=Format foto harus JPG, JPEG, atau PNG");
        exit();
    }

    if ($_FILES['foto']['size'] > 2 * 1024 * 1024) {
        header("Location: ../pengaturan.php?error=Ukuran foto maksimal 2MB");
        exit();
    }

    $newName = 'guru_' . time() . '.' . $ext;
    $uploadPath = "../../assets/img/" . $newName;

    if (!move_uploaded_file($_FILES['foto']['tmp_name'], $uploadPath)) {
        header("Location: ../pengaturan.php?error=Gagal upload foto");
        exit();
    }

    // hapus foto lama (jika ada & bukan default)
    if (!empty($guru['foto']) && file_exists("../../assets/img/" . $guru['foto'])) {
        unlink("../../assets/img/" . $guru['foto']);
    }

    $conn->query("
        UPDATE guru 
        SET foto = '$newName' 
        WHERE id_guru = '$id_guru'
    ");

    header("Location: ../pengaturan.php?success=Foto profil berhasil diperbarui");
    exit();
}

/* ===============================
   AKSI: UPDATE AKUN
================================ */
if ($aksi == 'akun') {

    $nama     = trim($_POST['nama']);
    $username = trim($_POST['username']);
    $email    = trim($_POST['email']);

    if ($nama == '' || $username == '') {
        header("Location: ../pengaturan.php?error=Nama dan Username wajib diisi");
        exit();
    }

    // cek username dipakai orang lain
    $cek = $conn->query("
        SELECT id_guru FROM guru 
        WHERE username='$username' 
        AND id_guru != '$id_guru'
    ");

    if ($cek->num_rows > 0) {
        header("Location: ../pengaturan.php?error=Username sudah digunakan");
        exit();
    }

    $conn->query("
        UPDATE guru SET
            nama = '$nama',
            username = '$username',
            email = '$email'
        WHERE id_guru = '$id_guru'
    ");

    // update session username
    $_SESSION['username'] = $username;

    header("Location: ../pengaturan.php?success=Informasi akun berhasil diperbarui");
    exit();
}

/* ===============================
   AKSI: GANTI PASSWORD
================================ */
if ($aksi == 'password') {

    $old = $_POST['old'] ?? '';
    $new = $_POST['new'] ?? '';

    // validasi kosong
    if ($old == '' || $new == '') {
        header("Location: ../pengaturan.php?error=Password lama dan baru wajib diisi");
        exit();
    }

    // validasi minimal 6 karakter
    if (strlen($new) < 6) {
        header("Location: ../pengaturan.php?error=Password baru minimal 6 karakter");
        exit();
    }

    // ambil password lama dari DB
    $q = $conn->prepare("SELECT password FROM guru WHERE id_guru = ?");
    $q->bind_param("i", $id_guru);
    $q->execute();
    $result = $q->get_result();
    $data = $result->fetch_assoc();

    // cek password lama
    if (!password_verify($old, $data['password'])) {
        header("Location: ../pengaturan.php?error=Password lama salah");
        exit();
    }

    // hash password baru
    $new_password = password_hash($new, PASSWORD_DEFAULT);

    // update password
    $update = $conn->prepare("UPDATE guru SET password=? WHERE id_guru=?");
    $update->bind_param("si", $new_password, $id_guru);
    $update->execute();

    header("Location: ../pengaturan.php?success=Password berhasil diubah");
    exit();
}
