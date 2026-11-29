<?php
include "../../koneksi.php";

$nama = $_POST['nama_ortu'];
$email = $_POST['email'];
$no_hp = $_POST['no_hp'];
$alamat = $_POST['alamat'];

$q = "INSERT INTO orang_tua (nama_ortu, email, no_hp, alamat)
      VALUES ('$nama', '$email', '$no_hp', '$alamat')";

if ($conn->query($q)) {
    header("Location: ../orangtua.php?success=Data berhasil ditambahkan");
} else {
    header("Location: ../orangtua.php?error=Gagal menambah data");
}
