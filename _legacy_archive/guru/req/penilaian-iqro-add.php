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
$nilai    = $_POST['nilai'];
$desk     = $_POST['deskripsi'];
$catatan  = $_POST['catatan'];

$minggu = date('W', strtotime($tanggal));
$tahun  = date('Y');

/* VALIDASI GURU - KELAS */
$cek = $conn->prepare("
    SELECT 1
    FROM anak a
    JOIN kelas_guru kg ON a.id_kelas = kg.id_kelas
    WHERE a.id_anak = ? AND kg.id_guru = ?
");
$cek->bind_param("ii", $id_anak, $id_guru);
$cek->execute();
$cek->store_result();

if ($cek->num_rows == 0) {
    die("Akses tidak sah.");
}

/* CEK DUPLIKAT HARI */
$cek = $conn->prepare("
    SELECT 1 FROM penilaian_iqro
    WHERE id_anak = ? AND tanggal_nilai = ?
");
$cek->bind_param("is", $id_anak, $tanggal);
$cek->execute();
$cek->store_result();

if ($cek->num_rows > 0) {
    $_SESSION['error'] = "Nilai IQRO hari ini sudah ada";
    header("Location: ../penilaian-iqro.php?id_anak=$id_anak&id_kelas=$id_kelas");
    exit;
}

/* INSERT */
$stmt = $conn->prepare("
    INSERT INTO penilaian_iqro
    (id_anak,id_guru,id_kelas,minggu,tahun_ajaran,tanggal_nilai,
     jilid,halaman,nilai,deskripsi,catatan_guru)
    VALUES (?,?,?,?,?,?,?,?,?,?,?)
");

$stmt->bind_param(
    "iiissssssss",
    $id_anak,
    $id_guru,
    $id_kelas,
    $minggu,
    $tahun,
    $tanggal,
    $jilid,
    $halaman,
    $nilai,
    $desk,
    $catatan
);

$stmt->execute();

header("Location: ../penilaian-iqro.php?id_anak=$id_anak&id_kelas=$id_kelas");
exit;
