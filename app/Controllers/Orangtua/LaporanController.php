<?php

namespace App\Controllers\Orangtua;

use App\Controllers\BaseController;

class LaporanController extends BaseController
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

        $tahun = trim((string) ($this->request->getGet('tahun') ?? ''));

        $tahunList = $db->query("
            SELECT DISTINCT YEAR(tanggal_laporan) AS tahun
            FROM laporan
            WHERE id_anak = ?
            ORDER BY tahun DESC
        ", [$id_anak])->getResultArray();

        if ($tahun === '') {
            $laporan = $db->query("
                SELECT l.*, g.nama AS nama_guru, k.nama_kelas
                FROM laporan l
                LEFT JOIN guru g ON l.id_guru = g.id_guru
                LEFT JOIN anak a ON l.id_anak = a.id_anak
                LEFT JOIN kelas k ON a.id_kelas = k.id_kelas
                WHERE l.id_anak = ?
                ORDER BY l.tanggal_laporan DESC
            ", [$id_anak])->getResultArray();
        } else {
            $laporan = $db->query("
                SELECT l.*, g.nama AS nama_guru, k.nama_kelas
                FROM laporan l
                LEFT JOIN guru g ON l.id_guru = g.id_guru
                LEFT JOIN anak a ON l.id_anak = a.id_anak
                LEFT JOIN kelas k ON a.id_kelas = k.id_kelas
                WHERE l.id_anak = ?
                  AND YEAR(l.tanggal_laporan) = ?
                ORDER BY l.tanggal_laporan DESC
            ", [$id_anak, $tahun])->getResultArray();
        }

        $totalLaporan = count($laporan);

        $data = [
            'orangtua'     => $orangtua,
            'nama_ortu'    => $nama_ortu,
            'user_role'    => $user_role,
            'anak'         => $anak,
            'tahun'        => $tahun,
            'tahunList'    => $tahunList,
            'laporan'      => $laporan,
            'totalLaporan' => $totalLaporan,
        ];

        return view('orangtua/laporan-anak', $data);
    }
}
