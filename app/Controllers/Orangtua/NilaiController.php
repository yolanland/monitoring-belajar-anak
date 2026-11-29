<?php

namespace App\Controllers\Orangtua;

use App\Controllers\BaseController;

class NilaiController extends BaseController
{
    private function getAnakAndOrtu(\CodeIgniter\Database\BaseConnection $db): array
    {
        $id_anak = (int) (session('id_anak') ?? session('user_id'));
        $id_ortu = (int) session('id_ortu');

        $orangtua = $db->table('orang_tua')
            ->where('id_ortu', $id_ortu)
            ->get()
            ->getRowArray() ?? [];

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

        return [
            'id_anak'   => (int) ($anak['id_anak'] ?? $id_anak),
            'id_ortu'   => $id_ortu,
            'orangtua'  => $orangtua,
            'nama_ortu' => $orangtua['nama_ortu'] ?? 'Orang Tua',
            'user_role' => 'Orang Tua',
            'anak'      => $anak,
        ];
    }

    public function index(): string
    {
        $db   = \Config\Database::connect();
        $base = $this->getAnakAndOrtu($db);

        $id_anak = $base['id_anak'];

        $total_umum    = (int) ($db->query("SELECT COUNT(*) as total FROM penilaian_umum WHERE id_anak = ?", [$id_anak])->getRowArray()['total'] ?? 0);
        $total_iqro    = (int) ($db->query("SELECT COUNT(*) as total FROM penilaian_iqro WHERE id_anak = ?", [$id_anak])->getRowArray()['total'] ?? 0);
        $total_abacaga = (int) ($db->query("SELECT COUNT(*) as total FROM penilaian_abacaga WHERE id_anak = ?", [$id_anak])->getRowArray()['total'] ?? 0);

        $terakhir_umum    = $db->query("SELECT MAX(tanggal_nilai) as last_date FROM penilaian_umum WHERE id_anak = ?", [$id_anak])->getRowArray()['last_date'] ?? '-';
        $terakhir_iqro    = $db->query("SELECT MAX(tanggal_nilai) as last_date FROM penilaian_iqro WHERE id_anak = ?", [$id_anak])->getRowArray()['last_date'] ?? '-';
        $terakhir_abacaga = $db->query("SELECT MAX(tanggal_nilai) as last_date FROM penilaian_abacaga WHERE id_anak = ?", [$id_anak])->getRowArray()['last_date'] ?? '-';

        $total_semua = $total_umum + $total_iqro + $total_abacaga;

        $data = array_merge($base, [
            'total_umum'       => $total_umum,
            'total_iqro'       => $total_iqro,
            'total_abacaga'    => $total_abacaga,
            'terakhir_umum'    => $terakhir_umum,
            'terakhir_iqro'    => $terakhir_iqro,
            'terakhir_abacaga' => $terakhir_abacaga,
            'last_umum'        => $terakhir_umum,
            'last_iqro'        => $terakhir_iqro,
            'last_abacaga'     => $terakhir_abacaga,
            'total_semua'      => $total_semua,
        ]);

        return view('orangtua/nilai-anak', $data);
    }

    public function umum(): string
    {
        $db   = \Config\Database::connect();
        $base = $this->getAnakAndOrtu($db);

        $id_anak = $base['id_anak'];

        $penilaian = $db->query("
            SELECT pu.*, g.nama AS nama_guru
            FROM penilaian_umum pu
            LEFT JOIN guru g ON pu.id_guru = g.id_guru
            WHERE pu.id_anak = ?
            ORDER BY pu.tanggal_nilai DESC
        ", [$id_anak])->getResultArray();

        $total_nilai = count($penilaian);

        $opsi_nilai = [
            'BSB' => 'Berkembang Sangat Baik',
            'BSH' => 'Berkembang Sesuai Harapan',
            'MM'  => 'Mulai Muncul',
            'BM'  => 'Belum Muncul',
        ];

        $data = array_merge($base, [
            'penilaian'   => $penilaian,
            'total_nilai' => $total_nilai,
            'opsi_nilai'  => $opsi_nilai,
        ]);

        return view('orangtua/nilai-umum-anak', $data);
    }

    public function iqro(): string
    {
        $db   = \Config\Database::connect();
        $base = $this->getAnakAndOrtu($db);

        $id_anak = $base['id_anak'];

        $penilaian = $db->query("
            SELECT pi.*, g.nama AS nama_guru
            FROM penilaian_iqro pi
            LEFT JOIN guru g ON pi.id_guru = g.id_guru
            WHERE pi.id_anak = ?
            ORDER BY pi.tanggal_nilai DESC
        ", [$id_anak])->getResultArray();

        $total_nilai = count($penilaian);

        $progressRow = $db->query("
            SELECT jilid, COUNT(*) as total
            FROM penilaian_iqro
            WHERE id_anak = ? AND nilai = 'LANCAR'
            GROUP BY jilid
            ORDER BY jilid DESC
            LIMIT 1
        ", [$id_anak])->getRowArray();

        $last_jilid = $progressRow ? $progressRow['jilid'] : 'Belum ada';

        $warna_nilai = [
            'LANCAR' => '#10b981',
            'ULANGI' => '#ef4444',
        ];

        $opsi_nilai = [
            'LANCAR' => 'Lancar',
            'ULANGI' => 'Ulangi',
        ];

        $data = array_merge($base, [
            'penilaian'   => $penilaian,
            'total_nilai' => $total_nilai,
            'last_jilid'  => $last_jilid,
            'warna_nilai' => $warna_nilai,
            'opsi_nilai'  => $opsi_nilai,
        ]);

        return view('orangtua/nilai-iqro-anak', $data);
    }

    public function abacaga(): string
    {
        $db   = \Config\Database::connect();
        $base = $this->getAnakAndOrtu($db);

        $id_anak = $base['id_anak'];

        $penilaian = $db->query("
            SELECT pa.*, g.nama AS nama_guru
            FROM penilaian_abacaga pa
            LEFT JOIN guru g ON pa.id_guru = g.id_guru
            WHERE pa.id_anak = ?
            ORDER BY pa.tanggal_nilai DESC
        ", [$id_anak])->getResultArray();

        $total_nilai = count($penilaian);

        $progressRow = $db->query("
            SELECT jilid, COUNT(*) as total
            FROM penilaian_abacaga
            WHERE id_anak = ? AND nilai = 'LANCAR'
            GROUP BY jilid
            ORDER BY jilid DESC
            LIMIT 1
        ", [$id_anak])->getRowArray();

        $last_jilid = $progressRow ? $progressRow['jilid'] : 'Belum ada';

        $warna_nilai = [
            'LANCAR' => '#10b981',
            'ULANGI' => '#ef4444',
        ];

        $opsi_nilai = [
            'LANCAR' => 'Lancar',
            'ULANGI' => 'Ulangi',
        ];

        $huruf_per_jilid = [
            1 => ['A', 'B', 'C', 'D', 'E'],
            2 => ['F', 'G', 'H', 'I', 'J'],
            3 => ['K', 'L', 'M', 'N', 'O'],
            4 => ['P', 'Q', 'R', 'S', 'T'],
            5 => ['U', 'V', 'W', 'X', 'Y', 'Z'],
        ];

        $data = array_merge($base, [
            'penilaian'       => $penilaian,
            'total_nilai'     => $total_nilai,
            'last_jilid'      => $last_jilid,
            'warna_nilai'     => $warna_nilai,
            'opsi_nilai'      => $opsi_nilai,
            'huruf_per_jilid' => $huruf_per_jilid,
        ]);

        return view('orangtua/nilai-abacaga-anak', $data);
    }
}
