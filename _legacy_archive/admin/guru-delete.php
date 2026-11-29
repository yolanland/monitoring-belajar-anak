<?php
session_start();
include "../koneksi.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

if (!isset($_GET['id'])) {
    header("Location: guru.php?error=ID tidak ditemukan");
    exit();
}

$id = (int) $_GET['id'];

// ambil data guru
$q = $conn->prepare("SELECT foto FROM guru WHERE id_guru = ?");
$q->bind_param("i", $id);
$q->execute();
$res = $q->get_result();

if ($res->num_rows == 0) {
    header("Location: guru.php?error=Guru tidak ditemukan");
    exit();
}

$data = $res->fetch_assoc();

// ❗ cek wali kelas (YANG BENAR)
$cekWali = $conn->prepare("SELECT 1 FROM kelas WHERE id_wali_kelas = ?");
$cekWali->bind_param("i", $id);
$cekWali->execute();

if ($cekWali->get_result()->num_rows > 0) {
    header("Location: guru.php?error=Guru masih menjadi wali kelas");
    exit();
}

// ❗ cek guru pengajar
$cekGuru = $conn->prepare("SELECT 1 FROM kelas_guru WHERE id_guru = ?");
$cekGuru->bind_param("i", $id);
$cekGuru->execute();

if ($cekGuru->get_result()->num_rows > 0) {
    header("Location: guru.php?error=Guru masih terdaftar sebagai pengajar di kelas");
    exit();
}

// hapus foto
if (!empty($data['foto']) && file_exists("../assets/img/" . $data['foto'])) {
    unlink("../assets/img/" . $data['foto']);
}

// HAPUS GURU
$del = $conn->prepare("DELETE FROM guru WHERE id_guru = ?");
$del->bind_param("i", $id);
$del->execute();

// cek apakah guru punya laporan
$cekLaporan = $conn->query("SELECT 1 FROM laporan WHERE id_guru='$id'");

if ($cekLaporan->num_rows > 0) {
    header("Location: guru.php?error=Guru tidak bisa dihapus karena sudah memiliki laporan");
    exit();
}

header("Location: guru.php?success=Guru berhasil dihapus");
exit();
