<?php
include "../koneksi.php";

if (!isset($_GET['id'])) {
    header("Location: orangtua.php?error=ID tidak ditemukan");
    exit();
}

$id_ortu = intval($_GET['id']);

/* =========================
   CEK ANAK & LAPORAN
========================= */
$cek = $conn->query("
    SELECT l.id_laporan
    FROM anak a
    JOIN laporan l ON a.id_anak = l.id_anak
    WHERE a.id_ortu = $id_ortu
    LIMIT 1
");

if ($cek->num_rows > 0) {
    header("Location: orangtua.php?error=Data tidak bisa dihapus karena anak masih memiliki laporan");
    exit();
}

/* =========================
   HAPUS ANAK
========================= */
$conn->query("DELETE FROM anak WHERE id_ortu = $id_ortu");

/* =========================
   HAPUS ORANG TUA
========================= */
$conn->query("DELETE FROM orang_tua WHERE id_ortu = $id_ortu");

header("Location: orangtua.php?success=Data orang tua berhasil dihapus");
exit();
