<?php
session_start();
include "../koneksi.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

// Pastikan ada ID
if (!isset($_GET['id'])) {
    header("Location: kelas.php?error=ID kelas tidak ditemukan");
    exit();
}

$id_kelas = $_GET['id'];

// Cek keberadaan kelas
$cek = $conn->query("SELECT * FROM kelas WHERE id_kelas='$id_kelas'");
if ($cek->num_rows == 0) {
    header("Location: kelas.php?error=Kelas tidak ditemukan");
    exit();
}

// Mulai transaksi
$conn->begin_transaction();

try {

    // 1. Hapus guru yang mengajar di kelas ini
    $conn->query("DELETE FROM kelas_guru WHERE id_kelas='$id_kelas'");

    // 2. Set anak yang sebelumnya di kelas ini menjadi NULL kelasnya
    $conn->query("UPDATE anak SET id_kelas = NULL WHERE id_kelas = '$id_kelas'");

    // 3. Hapus jadwal terkait kelas
    $conn->query("DELETE FROM jadwal WHERE id_kelas='$id_kelas'");

    // 4. Hapus laporan terkait kelas (jika ada relasi)
    $conn->query("DELETE FROM laporan WHERE id_kelas='$id_kelas'");

    // 5. Terakhir, hapus kelas
    $conn->query("DELETE FROM kelas WHERE id_kelas='$id_kelas'");

    // Commit
    $conn->commit();

    header("Location: kelas.php?success=Kelas berhasil dihapus");

} catch (Exception $e) {

    // Rollback jika gagal
    $conn->rollback();
    header("Location: kelas.php?error=Gagal menghapus kelas: " . urlencode($e->getMessage()));
}

exit();
?>
