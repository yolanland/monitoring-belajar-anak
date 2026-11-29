<?php
session_start();
include "../../koneksi.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../../login.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $nama_anak       = $_POST['nama_anak'];
    $nama_panggilan  = $_POST['nama_panggilan'] ?? '';
    $jenis_kelamin   = $_POST['jenis_kelamin'] ?? '';
    $nomor_induk     = $_POST['nomor_induk'];
    $username        = $_POST['username'];
    $password        = $_POST['password'];
    $id_kelas        = $_POST['id_kelas'];
    $id_ortu         = $_POST['id_ortu'];

    // --- VALIDASI WAJIB ---
    if (
        empty($nama_anak) || empty($nomor_induk) || empty($username) ||
        empty($password) || empty($id_kelas) || empty($id_ortu)
    ) {
        header("Location: ../anak-add.php?error=Semua field wajib diisi");
        exit();
    }

    // --- CEK USERNAME ---
    $stmt = $conn->prepare("SELECT id_anak FROM anak WHERE username=?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $cek_user = $stmt->get_result();

    if ($cek_user->num_rows > 0) {
        header("Location: ../anak-add.php?error=Username sudah digunakan");
        exit();
    }
    $stmt->close();

    // --- CEK Nomor Induk ---
    $stmt = $conn->prepare("SELECT id_anak FROM anak WHERE nomor_induk=?");
    $stmt->bind_param("s", $nomor_induk);
    $stmt->execute();
    $cek_nomor_induk = $stmt->get_result();

    if ($cek_nomor_induk->num_rows > 0) {
        header("Location: ../anak-add.php?error=Nomor Induk sudah digunakan");
        exit();
    }
    $stmt->close();

    // --- HASH PASSWORD ---
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // --- UPLOAD FOTO ---
    $foto_name = "";

    if (isset($_FILES['foto']) && $_FILES['foto']['error'] == 0) {

        $allowed = ['jpg','jpeg','png'];
        $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));

        if (!in_array($ext, $allowed)) {
            header("Location: ../anak-add.php?error=Format foto tidak valid");
            exit();
        }

        if ($_FILES['foto']['size'] > 2*1024*1024) {
            header("Location: ../anak-add.php?error=Ukuran foto max 2MB");
            exit();
        }

        $foto_name = "anak_".time()."_".uniqid().".".$ext;
        $tujuan = "../../assets/img/anak/".$foto_name;

        move_uploaded_file($_FILES['foto']['tmp_name'], $tujuan);
    }

    // --- INSERT DATA ---
    $stmt = $conn->prepare("
        INSERT INTO anak 
        (nama_anak, nama_panggilan, jenis_kelamin, nomor_induk, username, password, id_kelas, id_ortu, foto)
        VALUES (?,?,?,?,?,?,?,?,?)
    ");

    $stmt->bind_param(
        "ssssssiss",
        $nama_anak,
        $nama_panggilan,
        $jenis_kelamin,
        $nomor_induk,
        $username,
        $hashed_password,
        $id_kelas,
        $id_ortu,
        $foto_name
    );

    if ($stmt->execute()) {
        header("Location: ../anak.php?success=Data anak berhasil ditambahkan");
        exit();
    } else {
        if (!empty($foto_name) && file_exists("../../assets/img/anak/".$foto_name)) {
            unlink("../../assets/img/anak/".$foto_name);
        }
        header("Location: ../anak-add.php?error=Gagal menyimpan data");
        exit();
    }

} else {
    header("Location: ../anak-add.php");
    exit();
}
