<?php
session_start();
include "../../koneksi.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'guru') {
    http_response_code(403);
    exit();
}

$id_kelas = $_GET['id_kelas'];

$data = [];
$q = $conn->query("SELECT nama_anak FROM anak WHERE id_kelas='$id_kelas' ORDER BY nama_anak");

while ($a = $q->fetch_assoc()) {
    $data[] = $a;
}

echo json_encode($data);
