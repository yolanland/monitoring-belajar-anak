<?php
session_start();
include "../../koneksi.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../../login.php");
    exit();
}

$nama = mysqli_real_escape_string($conn, $_POST['nama_kegiatan']);
$desk = mysqli_real_escape_string($conn, $_POST['deskripsi']);

if (empty($nama)) {
    header("Location: ../kegiatan-add.php?error=Nama kegiatan tidak boleh kosong");
    exit();
}

$sql = "INSERT INTO kegiatan (nama_kegiatan, deskripsi) VALUES ('$nama', '$desk')";
$conn->query($sql);

header("Location: ../kegiatan.php?success=Kegiatan berhasil ditambahkan");
exit();
?>
