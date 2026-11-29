<?php
session_start();
include "../../koneksi.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'guru') exit;

$id_guru = $_SESSION['id_guru'];

$id_anak  = intval($_POST['id_anak']);
$id_kelas = intval($_POST['id_kelas']);
$tanggal  = $_POST['tanggal_nilai'];

$jilid    = $_POST['jilid'];
$halaman  = $_POST['halaman'];
$nilai    = $_POST['nilai']; // LANCAR / ULANGI
$desk     = $_POST['deskripsi'];
$catatan  = $_POST['catatan'];

/* HITUNG MINGGU */
$minggu = date('W', strtotime($tanggal));

/* VALIDASI GURU MENGAMPU KELAS */
$cekAkses = $conn->prepare("
    SELECT 1
    FROM anak a
    JOIN kelas_guru kg ON a.id_kelas = kg.id_kelas
    WHERE a.id_anak = ? AND kg.id_guru = ?
");
$cekAkses->bind_param("ii", $id_anak, $id_guru);
$cekAkses->execute();
$cekAkses->store_result();

if ($cekAkses->num_rows == 0) {
    die("Akses tidak sah.");
}

/* ==========================
   CEK DUPLIKAT HARIAN
========================== */
$cek = $conn->prepare("
    SELECT 1 
    FROM penilaian_abacaga
    WHERE id_anak = ? AND tanggal_nilai = ?
");
$cek->bind_param("is", $id_anak, $tanggal);
$cek->execute();
$cek->store_result();

if ($cek->num_rows > 0) {
    $_SESSION['error'] = "Nilai ABACAGA hari ini sudah diinput";
    header("Location: ../penilaian-abacaga.php?id_anak=$id_anak&id_kelas=$id_kelas");
    exit;
}

/* ==========================
   INSERT DATA
========================== */
$stmt = $conn->prepare("
    INSERT INTO penilaian_abacaga
    (id_anak, id_guru, id_kelas, minggu, tanggal_nilai,
     jilid, halaman, nilai, deskripsi, catatan_guru)
    VALUES (?,?,?,?,?,?,?,?,?,?)
");

$stmt->bind_param(
    "iiiissssss",
    $id_anak,
    $id_guru,
    $id_kelas,
    $minggu,
    $tanggal,
    $jilid,
    $halaman,
    $nilai,
    $desk,
    $catatan
);

$stmt->execute();

/* ==========================
   REDIRECT BALIK
========================== */
header("Location: ../penilaian-abacaga.php?id_anak=$id_anak&id_kelas=$id_kelas");
exit;
