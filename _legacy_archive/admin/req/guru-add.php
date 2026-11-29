<?php
session_start();
include "../../koneksi.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../../login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nama      = trim($_POST['nama']);
    $nip       = trim($_POST['nip']);
    $username  = trim($_POST['username']);
    $password  = trim($_POST['password']);
    $email     = trim($_POST['email']);

    // CEK FIELD WAJIB
    if ($nama == "" || $nip == "" || $username == "" || $password == "") {
        header("Location: ../guru-add.php?error=Semua field wajib diisi");
        exit();
    }

    // CEK USERNAME SUDAH ADA BELUM
    $stmt = $conn->prepare("SELECT id_guru FROM guru WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $cek = $stmt->get_result();

    if ($cek->num_rows > 0) {
        header("Location: ../guru-add.php?error=Username sudah digunakan");
        exit();
    }

    // HANDLE FOTO (OPSIONAL)
    $foto = "";

    if (!empty($_FILES['foto']['name'])) {
        $nama_file = $_FILES['foto']['name'];
        $tmp = $_FILES['foto']['tmp_name'];

        $ext = strtolower(pathinfo($nama_file, PATHINFO_EXTENSION));
        $valid = ['jpg','jpeg','png','gif'];

        if (!in_array($ext, $valid)) {
            header("Location: ../guru-add.php?error=Format foto tidak valid");
            exit();
        }

        $foto = time() . "_" . $nama_file;
        move_uploaded_file($tmp, "../../assets/img/" . $foto);
    }

    // 🔐 HASH PASSWORD DI SINI
    $hash = password_hash($password, PASSWORD_DEFAULT);

    // SIMPAN DATA MENGGUNAKAN PREPARED STATEMENT
    $stmt = $conn->prepare("
        INSERT INTO guru (nama, nip, username, password, email, foto)
        VALUES (?, ?, ?, ?, ?, ?)
    ");

    $stmt->bind_param("ssssss",
        $nama,
        $nip,
        $username,
        $hash,
        $email,
        $foto
    );

    if ($stmt->execute()) {
        header("Location: ../guru.php?success=Guru berhasil ditambahkan");
    } else {
        header("Location: ../guru-add.php?error=Gagal menambah guru");
    }

} else {
    header("Location: ../guru-add.php?error=Metode tidak valid");
}
