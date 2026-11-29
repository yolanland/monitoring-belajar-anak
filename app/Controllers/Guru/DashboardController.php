<?php

namespace App\Controllers\Guru;

use App\Controllers\BaseController;

class DashboardController extends BaseController
{
    public function index(): string
    {
        $db = \Config\Database::connect();
        $id_guru = (int) (session('id_guru') ?? session('user_id'));

        $guru = $db->query("SELECT * FROM guru WHERE id_guru = ?", [$id_guru])->getRowArray() ?? [];
        $nama_guru = $guru['nama'] ?? session('user_nama') ?? 'Guru';
        $profile_picture = !empty($guru['foto']) ? $guru['foto'] : 'default-avatar.jpg';
        $user_role = 'Guru';

        $kelasList = $db->query("
            SELECT k.id_kelas, k.nama_kelas
            FROM kelas k
            JOIN kelas_guru kg ON k.id_kelas = kg.id_kelas
            WHERE kg.id_guru = ?
        ", [$id_guru])->getResultArray();
        $totalKelas = count($kelasList);

        $totalAnak = 0;
        if ($totalKelas > 0) {
            $ids = implode(',', array_map('intval', array_column($kelasList, 'id_kelas')));
            $totalAnak = (int) ($db->query("
                SELECT COUNT(*) AS total 
                FROM anak 
                WHERE id_kelas IN ($ids)
            ")->getRowArray()['total'] ?? 0);
        }

        $totalTugas = (int) ($db->query("
            SELECT COUNT(*) AS total 
            FROM tugas 
            WHERE id_guru = ?
        ", [$id_guru])->getRowArray()['total'] ?? 0);

        $q1 = (int) ($db->query("
            SELECT COUNT(*) AS total 
            FROM penilaian_umum 
            WHERE id_guru = ?
        ", [$id_guru])->getRowArray()['total'] ?? 0);

        $q2 = (int) ($db->query("
            SELECT COUNT(*) AS total 
            FROM penilaian_iqro 
            WHERE id_guru = ?
        ", [$id_guru])->getRowArray()['total'] ?? 0);

        $q3 = (int) ($db->query("
            SELECT COUNT(*) AS total 
            FROM penilaian_abacaga 
            WHERE id_guru = ?
        ", [$id_guru])->getRowArray()['total'] ?? 0);

        $totalPenilaian = $q1 + $q2 + $q3;

        $totalLaporan = (int) ($db->query("
            SELECT COUNT(*) AS total 
            FROM laporan 
            WHERE id_guru = ?
        ", [$id_guru])->getRowArray()['total'] ?? 0);

        return view('guru/dashboard', [
            'guru'            => $guru,
            'nama_guru'       => $nama_guru,
            'profile_picture' => $profile_picture,
            'user_role'       => $user_role,
            'kelasList'       => $kelasList,
            'totalKelas'      => $totalKelas,
            'totalAnak'       => $totalAnak,
            'totalTugas'      => $totalTugas,
            'totalPenilaian'  => $totalPenilaian,
            'totalLaporan'    => $totalLaporan,
        ]);
    }
}
