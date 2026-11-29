<?php
session_start();
include "../../koneksi.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../../login.php");
    exit();
}

if (!isset($_GET['id'])) {
    header("Location: ../kegiatan.php?error=ID tidak ditemukan");
    exit();
}

$id = $_GET['id'];

// cek apakah sedang dipakai di jadwal
$cek = $conn->query("SELECT * FROM jadwal WHERE id_kegiatan='$id'");
if ($cek->num_rows > 0) {
    header("Location: ../kegiatan.php?error=Kegiatan tidak bisa dihapus karena sudah digunakan di jadwal");
    exit();
}

$conn->query("DELETE FROM kegiatan WHERE id_kegiatan='$id'");
header("Location: ../kegiatan.php?success=Kegiatan berhasil dihapus");
exit();
?>
