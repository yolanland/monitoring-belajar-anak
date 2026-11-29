<?php
session_start();
include "../koneksi.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'guru') {
    header("Location: ../login.php");
    exit();
}

$id_guru = $_SESSION['id_guru'];
$id = intval($_GET['id']);

// pastikan laporan milik guru ini
$stmt = $conn->prepare("SELECT file_laporan FROM laporan WHERE id_laporan=? AND id_guru=?");
$stmt->bind_param("ii", $id, $id_guru);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    die("Akses ditolak!");
}

$data = $result->fetch_assoc();

/* hapus file */
$file_path = "../assets/uploads/laporan/" . $data['file_laporan'];
if (file_exists($file_path)) {
    unlink($file_path);
}

/* hapus data */
$del = $conn->prepare("DELETE FROM laporan WHERE id_laporan=?");
$del->bind_param("i", $id);
$del->execute();

header("Location: laporan-guru.php?success=Laporan berhasil dihapus");
exit();
