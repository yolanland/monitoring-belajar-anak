<?php
include "../../koneksi.php";

$id = $_POST['id_ortu'];
$nama = $_POST['nama_ortu'];
$email = $_POST['email'];
$no_hp = $_POST['no_hp'];
$alamat = $_POST['alamat'];

$q = "UPDATE orang_tua SET nama_ortu = '$nama', email = '$email', no_hp = '$no_hp', alamat = '$alamat' WHERE id_ortu = '$id'";

if ($conn->query($q)) {
    header("Location: ../orangtua.php?success=Data berhasil diupdate");
} else {
    header("Location: ../orangtua.php?error=Gagal update data");
}
