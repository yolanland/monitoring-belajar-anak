<?php

namespace App\Controllers\Guru;

use App\Controllers\BaseController;

class KelasController extends BaseController
{
    public function index(): string
    {
        $db = \Config\Database::connect();
        $id_guru = (int) (session('id_guru') ?? session('user_id'));

        $guru = $db->query("SELECT * FROM guru WHERE id_guru = ?", [$id_guru])->getRowArray() ?? [];
        $nama_guru = $guru['nama'] ?? session('user_nama') ?? 'Guru';
        $profile_picture = !empty($guru['foto']) ? $guru['foto'] : 'default-avatar.jpg';
        $user_role = 'Guru';

        $anakList = $db->query("
            SELECT 
                a.id_anak,
                a.nama_anak,
                a.nomor_induk,
                a.foto,
                k.nama_kelas,
                k.id_kelas
            FROM anak a
            JOIN kelas k ON a.id_kelas = k.id_kelas
            JOIN kelas_guru kg ON k.id_kelas = kg.id_kelas
            WHERE kg.id_guru = ?
            ORDER BY k.nama_kelas, a.nama_anak ASC
        ", [$id_guru])->getResultArray();

        $totalAnak = count($anakList);

        $jumlahKelas = (int) ($db->query("
            SELECT COUNT(DISTINCT k.id_kelas) as total 
            FROM kelas k 
            JOIN kelas_guru kg ON k.id_kelas = kg.id_kelas 
            WHERE kg.id_guru = ?
        ", [$id_guru])->getRowArray()['total'] ?? 0);

        $kelasFilter = $db->query("
            SELECT DISTINCT k.id_kelas, k.nama_kelas 
            FROM kelas k 
            JOIN kelas_guru kg ON k.id_kelas = kg.id_kelas 
            WHERE kg.id_guru = ? 
            ORDER BY k.nama_kelas
        ", [$id_guru])->getResultArray();

        return view('guru/kelas-guru', [
            'guru'            => $guru,
            'nama_guru'       => $nama_guru,
            'profile_picture' => $profile_picture,
            'user_role'       => $user_role,
            'anakList'        => $anakList,
            'totalAnak'       => $totalAnak,
            'jumlahKelas'     => $jumlahKelas,
            'kelasFilter'     => $kelasFilter,
        ]);
    }
}
