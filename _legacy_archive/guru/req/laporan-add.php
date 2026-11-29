<?php
session_start();
include "../../koneksi.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'guru') {
    header("Location: ../../login.php");
    exit();
}

$id_guru = $_SESSION['id_guru'];
$id_kelas = $_POST['id_kelas'] ?? '';
$id_anak  = $_POST['id_anak'] ?? '';
$tanggal  = $_POST['tanggal_laporan'] ?? '';

// ================= VALIDASI WAJIB =================
if (empty($id_kelas) || empty($id_anak) || empty($tanggal)) {
    header("Location: ../laporan-add.php?error=Semua data wajib diisi");
    exit();
}

// Validasi tanggal (PHP)
$today = date('Y-m-d');
if ($tanggal > $today) {
    header("Location: ../laporan-add.php?error=Tanggal laporan tidak boleh lebih dari hari ini");
    exit();
}

// ================= FILE UPLOAD =================
if (!isset($_FILES['file_laporan']) || $_FILES['file_laporan']['error'] != 0) {
    header("Location: ../laporan-add.php?error=File laporan wajib diupload");
    exit();
}

$allowed = ['pdf','doc','docx','xls','xlsx','jpg','jpeg','png'];
$ext = strtolower(pathinfo($_FILES['file_laporan']['name'], PATHINFO_EXTENSION));

if (!in_array($ext, $allowed)) {
    header("Location: ../laporan-add.php?error=Format file tidak diizinkan");
    exit();
}

if ($_FILES['file_laporan']['size'] > 10 * 1024 * 1024) {
    header("Location: ../laporan-add.php?error=Ukuran file maksimal 10MB");
    exit();
}

// ================= SIMPAN FILE =================
$filename = time() . "_" . basename($_FILES['file_laporan']['name']);
$folder = "../../assets/uploads/laporan/";

if (!is_dir($folder)) {
    mkdir($folder, 0777, true);
}

move_uploaded_file($_FILES['file_laporan']['tmp_name'], $folder . $filename);

// ================= SIMPAN DATABASE =================
$stmt = $conn->prepare("
    INSERT INTO laporan (id_guru, id_kelas, id_anak, tanggal_laporan, file_laporan)
    VALUES (?, ?, ?, ?, ?)
");
$stmt->bind_param("iiiss", $id_guru, $id_kelas, $id_anak, $tanggal, $filename);
$stmt->execute();

header("Location: ../laporan-guru.php?success=Laporan berhasil diupload");
exit();
