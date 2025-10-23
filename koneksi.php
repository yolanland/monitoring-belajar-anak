<?php
$servername = "localhost";
$username = "root"; // ganti sesuai servermu
$password = ""; // ganti sesuai password MySQL kamu
$dbname = "monitoring"; // nama database kamu

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}
?>
