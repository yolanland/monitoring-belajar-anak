<?php
session_start();
include "../../koneksi.php";

// ==========================
// CEK LOGIN GURU
// ==========================
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'guru') {
    header("Location: ../../login.php");
    exit;
}

$id_guru = $_SESSION['id_guru'];

// ==========================
// AMBIL DATA POST
// ==========================
$id_anak       = intval($_POST['id_anak']);
$id_kelas      = intval($_POST['id_kelas']);
$tanggal_nilai = $_POST['tanggal_nilai'] ?? date('Y-m-d');

$motorik     = $_POST['motorik'];
$kognitif    = $_POST['kognitif'];
$sosial      = $_POST['sosial'];
$agama_moral = $_POST['agama_moral'];
$emosi       = $_POST['kepribadian_emosi'];
$bahasa      = $_POST['bahasa'];

$deskripsi = $_POST['deskripsi'] ?? null;
$catatan   = $_POST['catatan'] ?? null;

// ==========================
// HITUNG TAHUN AJARAN OTOMATIS
// ==========================
$tahun = date('Y');
$bulan = date('n');

if ($bulan >= 7) {
    $tahun_ajaran = $tahun . '/' . ($tahun + 1);
} else {
    $tahun_ajaran = ($tahun - 1) . '/' . $tahun;
}

// ==========================
// VALIDASI: ANAK MILIK GURU
// ==========================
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
    $_SESSION['error'] = "Akses tidak sah.";
    header("Location: ../penilaian-umum.php");
    exit;
}

// ==========================
// CEK DUPLIKAT TANGGAL
// ==========================
$cekHarian = $conn->prepare("
    SELECT 1 
    FROM penilaian_umum
    WHERE id_anak = ? AND tanggal_nilai = ?
");
$cekHarian->bind_param("is", $id_anak, $tanggal_nilai);
$cekHarian->execute();
$cekHarian->store_result();

if ($cekHarian->num_rows > 0) {
    $_SESSION['error'] = "Penilaian untuk tanggal tersebut sudah ada.";
    header("Location: ../penilaian-umum.php?id_anak=$id_anak&id_kelas=$id_kelas");
    exit;
}

// ==========================
// INSERT PENILAIAN
// ==========================
$stmt = $conn->prepare("
    INSERT INTO penilaian_umum (
        id_anak,
        id_guru,
        id_kelas,
        tahun_ajaran,
        tanggal_nilai,
        motorik,
        kognitif,
        sosial,
        agama_moral,
        kepribadian_emosi,
        bahasa,
        deskripsi,
        catatan_guru
    ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)
");

$stmt->bind_param(
    "iiissssssssss",
    $id_anak,
    $id_guru,
    $id_kelas,
    $tahun_ajaran,
    $tanggal_nilai,
    $motorik,
    $kognitif,
    $sosial,
    $agama_moral,
    $emosi,
    $bahasa,
    $deskripsi,
    $catatan
);

$stmt->execute();

// ==========================
// REDIRECT SUKSES
// ==========================
header("Location: ../penilaian-umum.php?id_anak=$id_anak&id_kelas=$id_kelas");
exit;
