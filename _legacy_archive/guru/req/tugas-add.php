<?php
session_start();
include "../../koneksi.php"; // ⬅️ FIX

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'guru') {
    header("Location: ../../login.php");
    exit();
}

$id_guru = $_SESSION['id_guru'];

$judul     = trim($_POST['judul'] ?? '');
$deskripsi = trim($_POST['deskripsi'] ?? '');
$id_kelas  = (int)($_POST['id_kelas'] ?? 0);
$deadline  = $_POST['deadline'] ?? '';

$errors = [];

if ($judul === '') {
    $errors[] = "Judul tugas wajib diisi";
}

if ($id_kelas === 0) {
    $errors[] = "Kelas wajib dipilih";
}

if ($deadline === '') {
    $errors[] = "Deadline wajib diisi";
} else {
    $deadline_dt = new DateTime($deadline);
    $min_dt = new DateTime('+1 hour');

    if ($deadline_dt < $min_dt) {
        $errors[] = "Deadline minimal 1 jam dari sekarang";
    }
}

// validasi guru mengajar kelas tsb
$stmt = $conn->prepare("
    SELECT 1 FROM kelas_guru 
    WHERE id_guru = ? AND id_kelas = ?
");
$stmt->bind_param("ii", $id_guru, $id_kelas);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows === 0) {
    $errors[] = "Anda tidak mengajar kelas ini";
}

if ($errors) {
    header("Location: ../tugas-add.php?error=" . urlencode(implode(', ', $errors)));
    exit();
}

// insert tugas
$status = 'sedang berlangsung';

$stmt = $conn->prepare("
    INSERT INTO tugas 
    (id_guru, id_kelas, judul, deskripsi, deadline, status)
    VALUES (?, ?, ?, ?, ?, ?)
");
$stmt->bind_param(
    "iissss",
    $id_guru,
    $id_kelas,
    $judul,
    $deskripsi,
    $deadline,
    $status
);

$stmt->execute();

header("Location: ../tugas-anak.php?success=Tugas berhasil ditambahkan");
exit();
