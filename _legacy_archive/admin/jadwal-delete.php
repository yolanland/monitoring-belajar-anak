<?php
session_start();
include "../koneksi.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

// Pastikan ID dikirim
if (!isset($_GET['id'])) {
    header("Location: jadwal.php?error=ID jadwal tidak ditemukan");
    exit();
}

$id = $_GET['id'];

// Cek apakah jadwal ada
$cek = $conn->query("SELECT * FROM jadwal WHERE id_jadwal = '$id'");

if ($cek->num_rows == 0) {
    header("Location: jadwal.php?error=Jadwal tidak ditemukan");
    exit();
}

// Hapus data
$delete = $conn->query("DELETE FROM jadwal WHERE id_jadwal = '$id'");

if ($delete) {
    header("Location: jadwal.php?success=Jadwal berhasil dihapus");
} else {
    header("Location: jadwal.php?error=Gagal menghapus jadwal");
}

exit();
?>
