<?php

namespace App\Controllers\Orangtua;

use App\Controllers\BaseController;

class DashboardController extends BaseController
{
    public function index(): string
    {
        $db = \Config\Database::connect();

        $id_anak = (int) (session('id_anak') ?? session('user_id'));
        $id_ortu = (int) session('id_ortu');

        $orangtua = $db->table('orang_tua')
            ->where('id_ortu', $id_ortu)
            ->get()
            ->getRowArray() ?? [];

        $nama_ortu = $orangtua['nama_ortu'] ?? 'Orang Tua';
        $user_role = 'Orang Tua';

        $builderAnak = $db->table('anak')
            ->select('anak.*, kelas.nama_kelas')
            ->join('kelas', 'anak.id_kelas = kelas.id_kelas', 'left')
            ->where('anak.id_anak', $id_anak);

        if ($id_ortu > 0) {
            $builderAnak->where('anak.id_ortu', $id_ortu);
        }

        $anak = $builderAnak->get()->getRowArray();

        if (! $anak) {
            $anak = $db->table('anak')
                ->select('anak.*, kelas.nama_kelas')
                ->join('kelas', 'anak.id_kelas = kelas.id_kelas', 'left')
                ->where('anak.id_anak', $id_anak)
                ->get()
                ->getRowArray() ?? [];
        }

        $id_kelas = (int) ($anak['id_kelas'] ?? 0);

        $tugas = $db->query("
            SELECT tugas.*, guru.nama AS nama_guru 
            FROM tugas
            INNER JOIN guru ON tugas.id_guru = guru.id_guru
            WHERE tugas.id_kelas = ?
              AND tugas.deadline >= NOW()
            ORDER BY tugas.deadline ASC
        ", [$id_kelas])->getResultArray();

        $totalTugas = (int) ($db->query("
            SELECT COUNT(*) AS jml
            FROM tugas
            WHERE id_kelas = ?
              AND deadline >= NOW()
        ", [$id_kelas])->getRowArray()['jml'] ?? 0);

        $tugas_berlangsung = (int) ($db->query("
            SELECT COUNT(*) AS jml
            FROM tugas
            WHERE id_kelas = ?
              AND status = 'sedang berlangsung'
              AND deadline >= NOW()
        ", [$id_kelas])->getRowArray()['jml'] ?? 0);

        $tugas_mendekati = (int) ($db->query("
            SELECT COUNT(*) AS jml
            FROM tugas
            WHERE id_kelas = ?
              AND status = 'sedang berlangsung'
              AND deadline BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 2 DAY)
        ", [$id_kelas])->getRowArray()['jml'] ?? 0);

        $data = [
            'orangtua'          => $orangtua,
            'nama_ortu'         => $nama_ortu,
            'user_role'         => $user_role,
            'anak'              => $anak,
            'id_kelas'          => $id_kelas,
            'tugas'             => $tugas,
            'totalTugas'        => $totalTugas,
            'tugas_berlangsung' => $tugas_berlangsung,
            'tugas_mendekati'   => $tugas_mendekati,
        ];

        return view('orangtua/dashboard', $data);
    }
}
