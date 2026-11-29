<?php
session_start();
include "../koneksi.php"; // ⬅️ FIX

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'guru') {
    header("Location: ../login.php");
    exit();
}

$id_guru  = $_SESSION['id_guru'];
$id_tugas = (int)($_GET['id'] ?? 0);

$stmt = $conn->prepare("
    DELETE FROM tugas 
    WHERE id_tugas = ? AND id_guru = ?
");
$stmt->bind_param("ii", $id_tugas, $id_guru);
$stmt->execute();

header("Location: tugas-anak.php?success=Tugas berhasil dihapus");
exit();
