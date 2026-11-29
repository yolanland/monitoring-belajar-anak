<?php

namespace App\Controllers\Guru;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RedirectResponse;
use Dompdf\Dompdf;

class PenilaianController extends BaseController
{
    private function getGuruData($db, int $id_guru): array
    {
        $guru = $db->query("SELECT * FROM guru WHERE id_guru = ?", [$id_guru])->getRowArray() ?? [];
        return [
            'guru'            => $guru,
            'nama_guru'       => $guru['nama'] ?? session('user_nama') ?? 'Guru',
            'profile_picture' => !empty($guru['foto']) ? $guru['foto'] : 'default-avatar.jpg',
            'user_role'       => 'Guru',
        ];
    }

    private function checkStudentAccess($db, int $id_anak, int $id_guru): ?array
    {
        $anak = $db->query("
            SELECT a.nama_anak, k.nama_kelas, k.id_kelas
            FROM anak a
            JOIN kelas k ON a.id_kelas = k.id_kelas
            JOIN kelas_guru kg ON k.id_kelas = kg.id_kelas
            WHERE a.id_anak = ? AND kg.id_guru = ?
        ", [$id_anak, $id_guru])->getRowArray();

        return $anak ?: null;
    }

    public function index(): string
    {
        $db = \Config\Database::connect();
        $id_guru = (int) (session('id_guru') ?? session('user_id'));
        $guruData = $this->getGuruData($db, $id_guru);

        $filter_kelas = (string) ($this->request->getGet('kelas') ?? '');

        $kelasList = $db->query("
            SELECT DISTINCT k.id_kelas, k.nama_kelas 
            FROM kelas k
            JOIN kelas_guru kg ON k.id_kelas = kg.id_kelas
            WHERE kg.id_guru = ?
            ORDER BY k.nama_kelas ASC
        ", [$id_guru])->getResultArray();

        if ($filter_kelas !== '' && $filter_kelas !== 'semua') {
            $anakList = $db->query("
                SELECT DISTINCT a.id_anak, a.nama_anak, k.id_kelas, k.nama_kelas
                FROM anak a
                JOIN kelas k ON a.id_kelas = k.id_kelas
                JOIN kelas_guru kg ON k.id_kelas = kg.id_kelas
                WHERE kg.id_guru = ? AND k.id_kelas = ?
                ORDER BY a.nama_anak ASC
            ", [$id_guru, (int) $filter_kelas])->getResultArray();
        } else {
            $anakList = $db->query("
                SELECT DISTINCT a.id_anak, a.nama_anak, k.id_kelas, k.nama_kelas
                FROM anak a
                JOIN kelas k ON a.id_kelas = k.id_kelas
                JOIN kelas_guru kg ON k.id_kelas = kg.id_kelas
                WHERE kg.id_guru = ?
                ORDER BY a.nama_anak ASC
            ", [$id_guru])->getResultArray();
        }

        $totalAnak = count($anakList);

        $q1 = (int) ($db->query("SELECT COUNT(*) AS total FROM penilaian_umum WHERE id_guru = ?", [$id_guru])->getRowArray()['total'] ?? 0);
        $q2 = (int) ($db->query("SELECT COUNT(*) AS total FROM penilaian_iqro WHERE id_guru = ?", [$id_guru])->getRowArray()['total'] ?? 0);
        $q3 = (int) ($db->query("SELECT COUNT(*) AS total FROM penilaian_abacaga WHERE id_guru = ?", [$id_guru])->getRowArray()['total'] ?? 0);
        $totalPenilaian = $q1 + $q2 + $q3;

        $kelas_nama = '';
        $penilaianPerKelas = 0;
        if ($filter_kelas !== '' && $filter_kelas !== 'semua') {
            $fk = (int) $filter_kelas;
            $kelasRow = $db->query("SELECT nama_kelas FROM kelas WHERE id_kelas = ?", [$fk])->getRowArray();
            $kelas_nama = $kelasRow['nama_kelas'] ?? '';

            $pk1 = (int) ($db->query("SELECT COUNT(*) AS total FROM penilaian_umum WHERE id_guru = ? AND id_kelas = ?", [$id_guru, $fk])->getRowArray()['total'] ?? 0);
            $pk2 = (int) ($db->query("SELECT COUNT(*) AS total FROM penilaian_iqro WHERE id_guru = ? AND id_kelas = ?", [$id_guru, $fk])->getRowArray()['total'] ?? 0);
            $pk3 = (int) ($db->query("SELECT COUNT(*) AS total FROM penilaian_abacaga WHERE id_guru = ? AND id_kelas = ?", [$id_guru, $fk])->getRowArray()['total'] ?? 0);
            $penilaianPerKelas = $pk1 + $pk2 + $pk3;
        }

        return view('guru/penilaian', array_merge($guruData, [
            'filter_kelas'      => $filter_kelas,
            'kelasList'         => $kelasList,
            'anakList'          => $anakList,
            'totalAnak'         => $totalAnak,
            'totalPenilaian'    => $totalPenilaian,
            'kelas_nama'        => $kelas_nama,
            'penilaianPerKelas' => $penilaianPerKelas,
        ]));
    }

    // =========================================================================
    // PENILAIAN UMUM
    // =========================================================================
    public function umum(): string
    {
        $db = \Config\Database::connect();
        $id_guru = (int) (session('id_guru') ?? session('user_id'));
        $guruData = $this->getGuruData($db, $id_guru);

        $id_anak_param = $this->request->getGet('id_anak');

        if ($id_anak_param === null || $id_anak_param === '') {
            $data_anak = $db->query("
                SELECT DISTINCT a.id_anak, a.nama_anak, k.id_kelas, k.nama_kelas
                FROM anak a
                JOIN kelas k ON a.id_kelas = k.id_kelas
                JOIN kelas_guru kg ON k.id_kelas = kg.id_kelas
                WHERE kg.id_guru = ?
                ORDER BY a.nama_anak ASC
            ", [$id_guru])->getResultArray();

            return view('guru/penilaian-umum', array_merge($guruData, [
                'mode'      => 1,
                'data_anak' => $data_anak,
            ]));
        }

        $id_anak  = (int) $id_anak_param;
        $id_kelas = (int) ($this->request->getGet('id_kelas') ?? 0);

        $anak = $this->checkStudentAccess($db, $id_anak, $id_guru);
        if (!$anak) {
            return "Akses tidak diizinkan.";
        }
        if ($id_kelas <= 0) {
            $id_kelas = (int) $anak['id_kelas'];
        }

        $today = date('Y-m-d');
        $cekHariIni = $db->query("
            SELECT 1 FROM penilaian_umum
            WHERE id_anak = ? AND tanggal_nilai = ?
        ", [$id_anak, $today])->getRowArray();
        $sudahAdaHariIni = !empty($cekHariIni);

        $data_riwayat = $db->query("
            SELECT pu.*, g.nama AS nama_guru
            FROM penilaian_umum pu
            JOIN guru g ON pu.id_guru = g.id_guru
            WHERE pu.id_anak = ?
            ORDER BY pu.tahun_ajaran DESC, pu.tanggal_nilai DESC
        ", [$id_anak])->getResultArray();

        return view('guru/penilaian-umum', array_merge($guruData, [
            'mode'            => 2,
            'id_anak'         => $id_anak,
            'id_kelas'        => $id_kelas,
            'anak'            => $anak,
            'today'           => $today,
            'sudahAdaHariIni' => $sudahAdaHariIni,
            'data_riwayat'    => $data_riwayat,
        ]));
    }

    public function storeUmum(): RedirectResponse
    {
        $db = \Config\Database::connect();
        $id_guru = (int) (session('id_guru') ?? session('user_id'));

        $id_anak       = (int) $this->request->getPost('id_anak');
        $id_kelas      = (int) $this->request->getPost('id_kelas');
        $tanggal_nilai = (string) ($this->request->getPost('tanggal_nilai') ?: date('Y-m-d'));

        $motorik     = (string) $this->request->getPost('motorik');
        $kognitif    = (string) $this->request->getPost('kognitif');
        $sosial      = (string) $this->request->getPost('sosial');
        $agama_moral = (string) $this->request->getPost('agama_moral');
        $emosi       = (string) $this->request->getPost('kepribadian_emosi');
        $bahasa      = (string) $this->request->getPost('bahasa');

        $deskripsi = $this->request->getPost('deskripsi');
        $catatan   = $this->request->getPost('catatan');

        $tahun = (int) date('Y');
        $bulan = (int) date('n');
        $tahun_ajaran = ($bulan >= 7) ? ($tahun . '/' . ($tahun + 1)) : (($tahun - 1) . '/' . $tahun);

        $anak = $this->checkStudentAccess($db, $id_anak, $id_guru);
        if (!$anak) {
            return redirect()->to(base_url('guru/penilaian-umum'))
                ->with('error', 'Akses tidak sah.');
        }

        $cekHarian = $db->query("
            SELECT 1 
            FROM penilaian_umum
            WHERE id_anak = ? AND tanggal_nilai = ?
        ", [$id_anak, $tanggal_nilai])->getRowArray();

        if ($cekHarian) {
            return redirect()->to(base_url("guru/penilaian-umum?id_anak=$id_anak&id_kelas=$id_kelas"))
                ->with('error', 'Penilaian untuk tanggal tersebut sudah ada.');
        }

        $db->query("
            INSERT INTO penilaian_umum (
                id_anak,
                id_guru,
                id_kelas,
                tahun_ajaran,
                tanggal_nilai,
                motorik,
                kognitif,
                sosial,
                agama_moral,
                kepribadian_emosi,
                bahasa,
                deskripsi,
                catatan_guru
            ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)
        ", [
            $id_anak,
            $id_guru,
            $id_kelas,
            $tahun_ajaran,
            $tanggal_nilai,
            $motorik,
            $kognitif,
            $sosial,
            $agama_moral,
            $emosi,
            $bahasa,
            $deskripsi,
            $catatan,
        ]);

        return redirect()->to(base_url("guru/penilaian-umum?id_anak=$id_anak&id_kelas=$id_kelas"));
    }

    public function exportUmumExcel()
    {
        $db = \Config\Database::connect();
        $id_guru = (int) (session('id_guru') ?? session('user_id'));
        $id_anak = (int) ($this->request->getGet('id_anak') ?? 0);
        $bulan   = (int) ($this->request->getGet('bulan') ?? date('m'));
        $tahun   = (int) ($this->request->getGet('tahun') ?? date('Y'));

        if ($id_anak <= 0) {
            return $this->response->setBody('ID anak tidak valid');
        }

        $anak = $this->checkStudentAccess($db, $id_anak, $id_guru);
        if (!$anak) {
            return $this->response->setBody('Data tidak valid');
        }

        $nilai = $db->query("
            SELECT *
            FROM penilaian_umum
            WHERE id_anak = ?
              AND MONTH(tanggal_nilai) = ?
              AND YEAR(tanggal_nilai) = ?
            ORDER BY tanggal_nilai ASC
        ", [$id_anak, $bulan, $tahun])->getResultArray();

        $filename = "Rekap_Penilaian_Umum_{$bulan}_{$tahun}_{$anak['nama_anak']}.xls";
        header("Content-Type: application/vnd.ms-excel");
        header("Content-Disposition: attachment; filename=\"$filename\"");

        ob_start();
        ?>
<table border="1" cellpadding="6">
<tr>
    <th colspan="9" style="font-size:16px;text-align:center;">
        REKAP PENILAIAN UMUM BULAN <?= $bulan ?>/<?= $tahun ?>
    </th>
</tr>
<tr>
    <td><b>Nama Anak</b></td>
    <td colspan="8"><?= htmlspecialchars($anak['nama_anak']) ?></td>
</tr>
<tr>
    <td><b>Kelas</b></td>
    <td colspan="8"><?= htmlspecialchars($anak['nama_kelas']) ?></td>
</tr>

<tr>
    <th>Tanggal</th>
    <th>Motorik</th>
    <th>Kognitif</th>
    <th>Sosial</th>
    <th>Agama & Moral</th>
    <th>Emosi</th>
    <th>Bahasa</th>
    <th>Deskripsi</th>
    <th>Catatan Guru</th>
</tr>

<?php if (empty($nilai)): ?>
<tr><td colspan="9" align="center">Tidak ada penilaian umum</td></tr>
<?php endif; ?>

<?php foreach ($nilai as $r): ?>
<tr>
    <td><?= date('d-m-Y', strtotime($r['tanggal_nilai'])) ?></td>
    <td align="center"><?= htmlspecialchars((string) $r['motorik']) ?></td>
    <td align="center"><?= htmlspecialchars((string) $r['kognitif']) ?></td>
    <td align="center"><?= htmlspecialchars((string) $r['sosial']) ?></td>
    <td align="center"><?= htmlspecialchars((string) $r['agama_moral']) ?></td>
    <td align="center"><?= htmlspecialchars((string) $r['kepribadian_emosi']) ?></td>
    <td align="center"><?= htmlspecialchars((string) $r['bahasa']) ?></td>
    <td><?= htmlspecialchars((string) $r['deskripsi']) ?></td>
    <td><?= htmlspecialchars((string) $r['catatan_guru']) ?></td>
</tr>
<?php endforeach; ?>
</table>
        <?php
        echo ob_get_clean();
        exit;
    }

    public function exportUmumPdf()
    {
        $db = \Config\Database::connect();
        $id_guru = (int) (session('id_guru') ?? session('user_id'));
        $id_anak = (int) ($this->request->getGet('id_anak') ?? 0);
        $bulan   = (int) ($this->request->getGet('bulan') ?? date('m'));
        $tahun   = (int) ($this->request->getGet('tahun') ?? date('Y'));

        if ($id_anak <= 0) {
            return $this->response->setBody('ID anak tidak valid');
        }

        $anak = $this->checkStudentAccess($db, $id_anak, $id_guru);
        if (!$anak) {
            return $this->response->setBody('Data tidak valid');
        }

        $data = $db->query("
            SELECT * FROM penilaian_umum
            WHERE id_anak = ?
              AND MONTH(tanggal_nilai) = ?
              AND YEAR(tanggal_nilai) = ?
            ORDER BY tanggal_nilai ASC
        ", [$id_anak, $bulan, $tahun])->getResultArray();

        $html = "
<style>
    body { font-family: DejaVu Sans; font-size:11px; }
    table { width:100%; border-collapse:collapse; }
    th,td { border:1px solid #000; padding:5px; }
    th { background:#eee; }
</style>

<h3 align='center'>REKAP PENILAIAN UMUM BULAN $bulan/$tahun</h3>
<p>
    <b>Nama:</b> {$anak['nama_anak']}<br>
    <b>Kelas:</b> {$anak['nama_kelas']}
</p>

<table>
<tr>
    <th>Tanggal</th>
    <th>Motorik</th>
    <th>Kognitif</th>
    <th>Sosial</th>
    <th>Agama</th>
    <th>Emosi</th>
    <th>Bahasa</th>
    <th>Deskripsi</th>
    <th>Catatan Guru</th>
</tr>
";
        if (empty($data)) {
            $html .= "
    <tr>
        <td colspan='9' align='center'>Tidak ada data penilaian umum</td>
    </tr>";
        } else {
            foreach ($data as $r) {
                $tgl = date('d-m-Y', strtotime($r['tanggal_nilai']));
                $html .= "
        <tr>
            <td align='center'>{$tgl}</td>
            <td align='center'>{$r['motorik']}</td>
            <td align='center'>{$r['kognitif']}</td>
            <td align='center'>{$r['sosial']}</td>
            <td align='center'>{$r['agama_moral']}</td>
            <td align='center'>{$r['kepribadian_emosi']}</td>
            <td align='center'>{$r['bahasa']}</td>
            <td>{$r['deskripsi']}</td>
            <td>{$r['catatan_guru']}</td>
        </tr>";
            }
        }
        $html .= "</table>";

        $dompdf = new Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        $filename = "Rekap_Penilaian_Umum_{$bulan}_{$tahun}_" . preg_replace('/\s+/', '_', $anak['nama_anak']) . ".pdf";
        $dompdf->stream($filename, ["Attachment" => true]);
        exit;
    }

    // =========================================================================
    // PENILAIAN IQRO
    // =========================================================================
    public function iqro(): string
    {
        $db = \Config\Database::connect();
        $id_guru = (int) (session('id_guru') ?? session('user_id'));
        $guruData = $this->getGuruData($db, $id_guru);

        $id_anak_param = $this->request->getGet('id_anak');

        if ($id_anak_param === null || $id_anak_param === '') {
            $data_anak = $db->query("
                SELECT DISTINCT a.id_anak, a.nama_anak, k.id_kelas, k.nama_kelas
                FROM anak a
                JOIN kelas k ON a.id_kelas = k.id_kelas
                JOIN kelas_guru kg ON k.id_kelas = kg.id_kelas
                WHERE kg.id_guru = ?
                ORDER BY a.nama_anak ASC
            ", [$id_guru])->getResultArray();

            return view('guru/penilaian-iqro', array_merge($guruData, [
                'mode'      => 1,
                'data_anak' => $data_anak,
            ]));
        }

        $id_anak  = (int) $id_anak_param;
        $id_kelas = (int) ($this->request->getGet('id_kelas') ?? 0);

        $anak = $this->checkStudentAccess($db, $id_anak, $id_guru);
        if (!$anak) {
            return "Akses tidak diizinkan.";
        }
        if ($id_kelas <= 0) {
            $id_kelas = (int) $anak['id_kelas'];
        }

        $tanggal_hari_ini = date('Y-m-d');
        $cekHari = $db->query("
            SELECT 1 FROM penilaian_iqro
            WHERE id_anak = ? AND tanggal_nilai = ?
        ", [$id_anak, $tanggal_hari_ini])->getRowArray();
        $sudahHariIni = !empty($cekHari);

        $data_riwayat = $db->query("
            SELECT * FROM penilaian_iqro
            WHERE id_anak = ?
            ORDER BY tanggal_nilai DESC
        ", [$id_anak])->getResultArray();

        return view('guru/penilaian-iqro', array_merge($guruData, [
            'mode'             => 2,
            'id_anak'          => $id_anak,
            'id_kelas'         => $id_kelas,
            'anak'             => $anak,
            'tanggal_hari_ini' => $tanggal_hari_ini,
            'sudahHariIni'     => $sudahHariIni,
            'data_riwayat'     => $data_riwayat,
        ]));
    }

    public function storeIqro(): RedirectResponse
    {
        $db = \Config\Database::connect();
        $id_guru = (int) (session('id_guru') ?? session('user_id'));

        $id_anak  = (int) $this->request->getPost('id_anak');
        $id_kelas = (int) $this->request->getPost('id_kelas');
        $tanggal  = (string) ($this->request->getPost('tanggal_nilai') ?: date('Y-m-d'));
        $jilid    = (string) $this->request->getPost('jilid');
        $halaman  = (string) $this->request->getPost('halaman');
        $nilai    = (string) $this->request->getPost('nilai');
        $desk     = $this->request->getPost('deskripsi');
        $catatan  = $this->request->getPost('catatan');

        $minggu = date('W', strtotime($tanggal));
        $tahun  = date('Y');

        $anak = $this->checkStudentAccess($db, $id_anak, $id_guru);
        if (!$anak) {
            return redirect()->to(base_url('guru/penilaian-iqro'))
                ->with('error', 'Akses tidak sah.');
        }

        $cek = $db->query("
            SELECT 1 FROM penilaian_iqro
            WHERE id_anak = ? AND tanggal_nilai = ?
        ", [$id_anak, $tanggal])->getRowArray();

        if ($cek) {
            return redirect()->to(base_url("guru/penilaian-iqro?id_anak=$id_anak&id_kelas=$id_kelas"))
                ->with('error', 'Nilai IQRO hari ini sudah ada');
        }

        $db->query("
            INSERT INTO penilaian_iqro
            (id_anak, id_guru, id_kelas, minggu, tahun_ajaran, tanggal_nilai,
             jilid, halaman, nilai, deskripsi, catatan_guru)
            VALUES (?,?,?,?,?,?,?,?,?,?,?)
        ", [
            $id_anak,
            $id_guru,
            $id_kelas,
            $minggu,
            $tahun,
            $tanggal,
            $jilid,
            $halaman,
            $nilai,
            $desk,
            $catatan,
        ]);

        return redirect()->to(base_url("guru/penilaian-iqro?id_anak=$id_anak&id_kelas=$id_kelas"));
    }

    public function exportIqroExcel()
    {
        $db = \Config\Database::connect();
        $id_guru = (int) (session('id_guru') ?? session('user_id'));
        $id_anak = (int) ($this->request->getGet('id_anak') ?? 0);
        $bulan   = (int) ($this->request->getGet('bulan') ?? date('m'));
        $tahun   = (int) ($this->request->getGet('tahun') ?? date('Y'));

        if ($id_anak <= 0) {
            return $this->response->setBody('ID anak tidak valid');
        }

        $anak = $this->checkStudentAccess($db, $id_anak, $id_guru);
        if (!$anak) {
            return $this->response->setBody('Data tidak valid');
        }

        $res = $db->query("
            SELECT *
            FROM penilaian_iqro
            WHERE id_anak = ?
              AND MONTH(tanggal_nilai) = ?
              AND YEAR(tanggal_nilai) = ?
            ORDER BY tanggal_nilai ASC
        ", [$id_anak, $bulan, $tahun])->getResultArray();

        $filename = "Rekap_Penilaian_IQRO_{$bulan}_{$tahun}_" . preg_replace('/\s+/', '_', $anak['nama_anak']) . ".xls";
        header("Content-Type: application/vnd.ms-excel");
        header("Content-Disposition: attachment; filename=\"$filename\"");
        header("Pragma: no-cache");
        header("Expires: 0");

        ob_start();
        ?>
<table border="1" cellpadding="6">
    <tr>
        <th colspan="6" style="font-size:16px;text-align:center;">
            REKAP PENILAIAN IQRO BULAN <?= $bulan ?>/<?= $tahun ?>
        </th>
    </tr>
    <tr>
        <td width="15%"><b>Nama Anak</b></td>
        <td colspan="5"><?= htmlspecialchars($anak['nama_anak']) ?></td>
    </tr>
    <tr>
        <td><b>Kelas</b></td>
        <td colspan="5"><?= htmlspecialchars($anak['nama_kelas']) ?></td>
    </tr>
    <tr>
        <th width="12%">Tanggal</th>
        <th width="10%">Jilid</th>
        <th width="10%">Halaman</th>
        <th width="10%">Nilai</th>
        <th width="29%">Deskripsi</th>
        <th width="29%">Catatan Guru</th>
    </tr>
    <?php if (empty($res)): ?>
        <tr>
            <td colspan="6" align="center">Tidak ada data penilaian Iqro</td>
        </tr>
    <?php else: ?>
        <?php foreach ($res as $r): ?>
        <tr>
            <td><?= date('d-m-Y', strtotime($r['tanggal_nilai'])) ?></td>
            <td align="center"><?= htmlspecialchars((string) $r['jilid']) ?></td>
            <td align="center"><?= htmlspecialchars((string) $r['halaman']) ?></td>
            <td align="center"><?= htmlspecialchars((string) $r['nilai']) ?></td>
            <td><?= htmlspecialchars((string) $r['deskripsi']) ?></td>
            <td><?= htmlspecialchars((string) $r['catatan_guru']) ?></td>
        </tr>
        <?php endforeach; ?>
    <?php endif; ?>
</table>
        <?php
        echo ob_get_clean();
        exit;
    }

    public function exportIqroPdf()
    {
        $db = \Config\Database::connect();
        $id_guru = (int) (session('id_guru') ?? session('user_id'));
        $id_anak = (int) ($this->request->getGet('id_anak') ?? 0);
        $bulan   = (int) ($this->request->getGet('bulan') ?? date('m'));
        $tahun   = (int) ($this->request->getGet('tahun') ?? date('Y'));

        if ($id_anak <= 0) {
            return $this->response->setBody('ID anak tidak valid');
        }

        $anak = $this->checkStudentAccess($db, $id_anak, $id_guru);
        if (!$anak) {
            return $this->response->setBody('Data tidak valid');
        }

        $data = $db->query("
            SELECT *
            FROM penilaian_iqro
            WHERE id_anak = ?
              AND MONTH(tanggal_nilai) = ?
              AND YEAR(tanggal_nilai) = ?
            ORDER BY tanggal_nilai ASC
        ", [$id_anak, $bulan, $tahun])->getResultArray();

        $html = "
<style>
body {
    font-family: DejaVu Sans, sans-serif;
    font-size: 11px;
}
h3 {
    text-align: center;
    margin-bottom: 8px;
}
table {
    width: 100%;
    border-collapse: collapse;
}
th, td {
    border: 1px solid #000;
    padding: 5px;
}
th {
    background: #eee;
    text-align: center;
}
</style>

<h3>REKAP PENILAIAN IQRO BULAN {$bulan}/{$tahun}</h3>
<p>
    <b>Nama:</b> {$anak['nama_anak']}<br>
    <b>Kelas:</b> {$anak['nama_kelas']}
</p>

<table>
<tr>
    <th width='10%'>Tanggal</th>
    <th width='8%'>Jilid</th>
    <th width='8%'>Halaman</th>
    <th width='10%'>Nilai</th>
    <th width='32%'>Deskripsi</th>
    <th width='32%'>Catatan Guru</th>
</tr>
";

        if (empty($data)) {
            $html .= "
    <tr>
        <td colspan='6' align='center'>Tidak ada data penilaian Iqro</td>
    </tr>";
        } else {
            foreach ($data as $r) {
                $html .= "
        <tr>
            <td align='center'>" . date('d-m-Y', strtotime($r['tanggal_nilai'])) . "</td>
            <td align='center'>" . htmlspecialchars((string) $r['jilid']) . "</td>
            <td align='center'>" . htmlspecialchars((string) $r['halaman']) . "</td>
            <td align='center'>" . htmlspecialchars((string) $r['nilai']) . "</td>
            <td>" . nl2br(htmlspecialchars((string) $r['deskripsi'])) . "</td>
            <td>" . nl2br(htmlspecialchars((string) $r['catatan_guru'])) . "</td>
        </tr>";
            }
        }

        $html .= "</table>";

        $dompdf = new Dompdf([
            'isRemoteEnabled' => true,
        ]);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        $filename = "Rekap_Penilaian_IQRO_{$bulan}_{$tahun}_" . preg_replace('/\s+/', '_', $anak['nama_anak']) . ".pdf";
        $dompdf->stream($filename, ["Attachment" => true]);
        exit;
    }

    // =========================================================================
    // PENILAIAN ABACAGA
    // =========================================================================
    public function abacaga(): string
    {
        $db = \Config\Database::connect();
        $id_guru = (int) (session('id_guru') ?? session('user_id'));
        $guruData = $this->getGuruData($db, $id_guru);

        $id_anak_param = $this->request->getGet('id_anak');

        if ($id_anak_param === null || $id_anak_param === '') {
            $data_anak = $db->query("
                SELECT DISTINCT a.id_anak, a.nama_anak, k.id_kelas, k.nama_kelas
                FROM anak a
                JOIN kelas k ON a.id_kelas = k.id_kelas
                JOIN kelas_guru kg ON k.id_kelas = kg.id_kelas
                WHERE kg.id_guru = ?
                ORDER BY a.nama_anak ASC
            ", [$id_guru])->getResultArray();

            return view('guru/penilaian-abacaga', array_merge($guruData, [
                'mode'      => 1,
                'data_anak' => $data_anak,
            ]));
        }

        $id_anak  = (int) $id_anak_param;
        $id_kelas = (int) ($this->request->getGet('id_kelas') ?? 0);

        $anak = $this->checkStudentAccess($db, $id_anak, $id_guru);
        if (!$anak) {
            return "Akses tidak diizinkan.";
        }
        if ($id_kelas <= 0) {
            $id_kelas = (int) $anak['id_kelas'];
        }

        $tanggal_hari_ini = date('Y-m-d');
        $cekHari = $db->query("
            SELECT 1 FROM penilaian_abacaga
            WHERE id_anak = ? AND tanggal_nilai = ?
        ", [$id_anak, $tanggal_hari_ini])->getRowArray();
        $sudahHariIni = !empty($cekHari);

        $data_riwayat = $db->query("
            SELECT * FROM penilaian_abacaga
            WHERE id_anak = ?
            ORDER BY tanggal_nilai DESC
        ", [$id_anak])->getResultArray();

        return view('guru/penilaian-abacaga', array_merge($guruData, [
            'mode'             => 2,
            'id_anak'          => $id_anak,
            'id_kelas'         => $id_kelas,
            'anak'             => $anak,
            'tanggal_hari_ini' => $tanggal_hari_ini,
            'sudahHariIni'     => $sudahHariIni,
            'data_riwayat'     => $data_riwayat,
        ]));
    }

    public function storeAbacaga(): RedirectResponse
    {
        $db = \Config\Database::connect();
        $id_guru = (int) (session('id_guru') ?? session('user_id'));

        $id_anak  = (int) $this->request->getPost('id_anak');
        $id_kelas = (int) $this->request->getPost('id_kelas');
        $tanggal  = (string) ($this->request->getPost('tanggal_nilai') ?: date('Y-m-d'));
        $jilid    = (string) $this->request->getPost('jilid');
        $halaman  = (string) $this->request->getPost('halaman');
        $nilai    = (string) $this->request->getPost('nilai');
        $desk     = $this->request->getPost('deskripsi');
        $catatan  = $this->request->getPost('catatan');

        $minggu = (int) date('W', strtotime($tanggal));

        $anak = $this->checkStudentAccess($db, $id_anak, $id_guru);
        if (!$anak) {
            return redirect()->to(base_url('guru/penilaian-abacaga'))
                ->with('error', 'Akses tidak sah.');
        }

        $cek = $db->query("
            SELECT 1 
            FROM penilaian_abacaga
            WHERE id_anak = ? AND tanggal_nilai = ?
        ", [$id_anak, $tanggal])->getRowArray();

        if ($cek) {
            return redirect()->to(base_url("guru/penilaian-abacaga?id_anak=$id_anak&id_kelas=$id_kelas"))
                ->with('error', 'Nilai ABACAGA hari ini sudah diinput');
        }

        $db->query("
            INSERT INTO penilaian_abacaga
            (id_anak, id_guru, id_kelas, minggu, tanggal_nilai,
             jilid, halaman, nilai, deskripsi, catatan_guru)
            VALUES (?,?,?,?,?,?,?,?,?,?)
        ", [
            $id_anak,
            $id_guru,
            $id_kelas,
            $minggu,
            $tanggal,
            $jilid,
            $halaman,
            $nilai,
            $desk,
            $catatan,
        ]);

        return redirect()->to(base_url("guru/penilaian-abacaga?id_anak=$id_anak&id_kelas=$id_kelas"));
    }

    public function exportAbacagaExcel()
    {
        $db = \Config\Database::connect();
        $id_guru = (int) (session('id_guru') ?? session('user_id'));
        $id_anak = (int) ($this->request->getGet('id_anak') ?? 0);
        $bulan   = (int) ($this->request->getGet('bulan') ?? date('m'));
        $tahun   = (int) ($this->request->getGet('tahun') ?? date('Y'));

        if ($id_anak <= 0) {
            return $this->response->setBody('ID anak tidak valid');
        }

        $anak = $this->checkStudentAccess($db, $id_anak, $id_guru);
        if (!$anak) {
            return $this->response->setBody('Data tidak valid / bukan kelas Anda');
        }

        $data = $db->query("
            SELECT *
            FROM penilaian_abacaga
            WHERE id_anak = ?
              AND MONTH(tanggal_nilai) = ?
              AND YEAR(tanggal_nilai) = ?
            ORDER BY tanggal_nilai ASC
        ", [$id_anak, $bulan, $tahun])->getResultArray();

        $filename = "Rekap_ABACAGA_{$bulan}_{$tahun}_" . preg_replace('/\s+/', '_', $anak['nama_anak']) . ".xls";
        header("Content-Type: application/vnd.ms-excel");
        header("Content-Disposition: attachment; filename=\"$filename\"");
        header("Pragma: no-cache");
        header("Expires: 0");

        ob_start();
        ?>
<table border="1" cellpadding="6">
    <tr>
        <th colspan="6" style="font-size:16px; text-align:center;">
            REKAP PENILAIAN ABACAGA BULAN <?= $bulan ?>/<?= $tahun ?>
        </th>
    </tr>
    <tr>
        <td><strong>Nama</strong></td>
        <td colspan="5"><?= htmlspecialchars($anak['nama_anak']) ?></td>
    </tr>
    <tr>
        <td><strong>Kelas</strong></td>
        <td colspan="5"><?= htmlspecialchars($anak['nama_kelas']) ?></td>
    </tr>
    <tr>
        <th width="12%">Tanggal</th>
        <th width="12%">Jilid</th>
        <th width="12%">Halaman</th>
        <th width="12%">Nilai</th>
        <th width="26%">Deskripsi</th>
        <th width="26%">Catatan Guru</th>
    </tr>
    <?php if (empty($data)): ?>
        <tr>
            <td colspan="6" align="center">Tidak ada data penilaian ABACAGA</td>
        </tr>
    <?php else: ?>
        <?php foreach ($data as $r): ?>
        <tr>
            <td><?= date('d-m-Y', strtotime($r['tanggal_nilai'])) ?></td>
            <td align="center"><?= htmlspecialchars((string) $r['jilid']) ?></td>
            <td align="center"><?= htmlspecialchars((string) $r['halaman']) ?></td>
            <td align="center"><?= htmlspecialchars((string) $r['nilai']) ?></td>
            <td><?= htmlspecialchars((string) $r['deskripsi']) ?></td>
            <td><?= htmlspecialchars((string) $r['catatan_guru']) ?></td>
        </tr>
        <?php endforeach; ?>
    <?php endif; ?>
</table>
        <?php
        echo ob_get_clean();
        exit;
    }

    public function exportAbacagaPdf()
    {
        $db = \Config\Database::connect();
        $id_guru = (int) (session('id_guru') ?? session('user_id'));
        $id_anak = (int) ($this->request->getGet('id_anak') ?? 0);
        $bulan   = (int) ($this->request->getGet('bulan') ?? date('m'));
        $tahun   = (int) ($this->request->getGet('tahun') ?? date('Y'));

        if ($id_anak <= 0) {
            return $this->response->setBody('ID anak tidak valid');
        }

        $anak = $this->checkStudentAccess($db, $id_anak, $id_guru);
        if (!$anak) {
            return $this->response->setBody('Data tidak valid');
        }

        $data = $db->query("
            SELECT *
            FROM penilaian_abacaga
            WHERE id_anak = ?
              AND MONTH(tanggal_nilai) = ?
              AND YEAR(tanggal_nilai) = ?
            ORDER BY tanggal_nilai ASC
        ", [$id_anak, $bulan, $tahun])->getResultArray();

        $html = "
<style>
    body { font-family: DejaVu Sans; font-size: 11px; }
    table { width: 100%; border-collapse: collapse; }
    th, td { border: 1px solid #000; padding: 5px; }
    th { background: #eee; text-align:center; }
</style>

<h3 align='center'>REKAP PENILAIAN ABACAGA BULAN $bulan/$tahun</h3>

<p>
    <b>Nama:</b> {$anak['nama_anak']}<br>
    <b>Kelas:</b> {$anak['nama_kelas']}
</p>

<table>
<tr>
    <th>Tanggal</th>
    <th>Jilid</th>
    <th>Halaman</th>
    <th>Deskripsi</th>
    <th>Catatan Guru</th>
</tr>
";

        if (empty($data)) {
            $html .= "<tr><td colspan='5' align='center'>Tidak ada penilaian ABACAGA</td></tr>";
        } else {
            foreach ($data as $r) {
                $html .= "
        <tr>
            <td align='center'>" . date('d-m-Y', strtotime($r['tanggal_nilai'])) . "</td>
            <td align='center'>{$r['jilid']}</td>
            <td align='center'>{$r['halaman']}</td>
            <td>" . nl2br(htmlspecialchars((string) $r['deskripsi'])) . "</td>
            <td>" . nl2br(htmlspecialchars((string) $r['catatan_guru'])) . "</td>
        </tr>";
            }
        }

        $html .= "</table>";

        $pdf = new Dompdf();
        $pdf->loadHtml($html);
        $pdf->setPaper('A4', 'landscape');
        $pdf->render();

        $filename = "Rekap_ABACAGA_{$bulan}_{$tahun}_{$anak['nama_anak']}.pdf";
        $pdf->stream($filename, ["Attachment" => true]);
        exit;
    }
}
