<?php
session_start();
include "../koneksi.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

if (!isset($_GET['id'])) {
    header("Location: anak.php?error=ID anak tidak ditemukan");
    exit();
}

$id_anak = intval($_GET['id']);

/* ==========================
   CEK DATA ANAK
========================== */
$cek = $conn->prepare("SELECT id_anak FROM anak WHERE id_anak=?");
$cek->bind_param("i", $id_anak);
$cek->execute();
$cek->store_result();

if ($cek->num_rows == 0) {
    header("Location: anak.php?error=Data anak tidak ditemukan");
    exit();
}

/* ==========================
   HAPUS DATA TERKAIT
========================== */

// hapus laporan
$conn->query("DELETE FROM laporan WHERE id_anak = $id_anak");

// hapus penilaian umum
$conn->query("DELETE FROM penilaian_umum WHERE id_anak = $id_anak");

// hapus penilaian iqro
$conn->query("DELETE FROM penilaian_iqro WHERE id_anak = $id_anak");

// hapus penilaian abacaga
$conn->query("DELETE FROM penilaian_abacaga WHERE id_anak = $id_anak");

/* ==========================
   HAPUS DATA ANAK
========================== */
$hapus = $conn->prepare("DELETE FROM anak WHERE id_anak=?");
$hapus->bind_param("i", $id_anak);

if ($hapus->execute()) {
    header("Location: anak.php?success=Data anak dan seluruh riwayat berhasil dihapus");
} else {
    header("Location: anak.php?error=Gagal menghapus data anak");
}
exit;
