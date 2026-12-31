<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Filters\ApiAuthFilter;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\ResponseInterface;
use Dompdf\Dompdf;

class GuruApiController extends BaseController
{
    protected BaseConnection $db;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    private function getInput(): array
    {
        try {
            $json = $this->request->getJSON(true);
            if (is_array($json) && ! empty($json)) {
                return $json;
            }
        } catch (\Throwable $e) {
            // Not JSON
        }

        $post = $this->request->getPost();
        if (is_array($post) && ! empty($post)) {
            return $post;
        }

        if (method_exists($this->request, 'getRawInput')) {
            $raw = $this->request->getRawInput();
            return is_array($raw) ? $raw : [];
        }

        return [];
    }

    private function getGuruId(): int
    {
        $curr = ApiAuthFilter::$currentUser ?? [];
        return (int) ($curr['id_guru'] ?? $curr['id'] ?? session('id_guru') ?? session('user_id') ?? 0);
    }

    private function getCurrentGuru(): array
    {
        $id_guru = $this->getGuruId();
        $guru    = $this->db->query('SELECT * FROM guru WHERE id_guru = ?', [$id_guru])->getRowArray() ?? [];

        if ($guru) {
            $foto             = ! empty($guru['foto']) ? $guru['foto'] : 'default-avatar.jpg';
            $guru['foto']     = $foto;
            $guru['foto_url'] = base_url('assets/img/' . $foto);
        }

        return $guru;
    }

    private function checkStudentAccess(int $id_anak, int $id_guru): ?array
    {
        $anak = $this->db->query("
            SELECT a.*, k.nama_kelas, k.id_kelas
            FROM anak a
            JOIN kelas k ON a.id_kelas = k.id_kelas
            JOIN kelas_guru kg ON k.id_kelas = kg.id_kelas
            WHERE a.id_anak = ? AND kg.id_guru = ?
        ", [$id_anak, $id_guru])->getRowArray();

        if ($anak) {
            unset($anak['password']);
            $foto             = ! empty($anak['foto']) ? $anak['foto'] : 'default-avatar.jpg';
            $anak['foto']     = $foto;
            $anak['foto_url'] = $foto === 'default-avatar.jpg'
                ? base_url('assets/img/default-avatar.jpg')
                : base_url('assets/img/anak/' . $foto);
        }

        return $anak ?: null;
    }

    private function getPeriodeListForGuru(): array
    {
        if (! $this->db->tableExists('periode_penilaian')) {
            return [];
        }

        return $this->db->table('periode_penilaian')
            ->select('id_periode, nama_periode, tahun_ajaran, semester, tanggal_mulai, tanggal_selesai, is_active')
            ->orderBy('is_active', 'DESC')
            ->orderBy('tanggal_mulai', 'DESC')
            ->orderBy('id_periode', 'DESC')
            ->get()
            ->getResultArray();
    }

    private function resolveExportPeriodeLabel(?int $idPeriode, int $bulan = 0, int $tahun = 0): string
    {
        if ($idPeriode !== null && $idPeriode > 0 && $this->db->tableExists('periode_penilaian')) {
            $pRow = $this->db->table('periode_penilaian')->where('id_periode', $idPeriode)->get()->getRowArray();
            if ($pRow) {
                $nama = trim((string) ($pRow['nama_periode'] ?? 'Periode Terpilih'));
                $ta   = trim((string) ($pRow['tahun_ajaran'] ?? ''));
                return ($ta !== '' && ! str_contains($nama, $ta)) ? ($nama . ' (' . $ta . ')') : $nama;
            }
        }
        if ($bulan > 0 && $tahun > 0) {
            $namaBulan = [
                1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
            ];
            return ($namaBulan[$bulan] ?? ('Bulan ' . $bulan)) . ' ' . $tahun;
        }
        return 'Semua Periode';
    }

    /**
     * Template Excel standar seragam mengikuti desain Penilaian SPK.
     *
     * @param list<string> $headers
     * @param list<string> $bodyRowsHtml
     */
    private function renderSpkStyleExcel(
        string $title,
        array $anak,
        string $periodeLabel,
        string $namaGuru,
        array $headers,
        array $bodyRowsHtml,
        string $emptyText,
        string $filename
    ): ResponseInterface {
        $totalCols = count($headers);
        $e         = static fn ($v): string => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');

        $html = '<!DOCTYPE html><html><head><meta charset="UTF-8"><style>'
            . 'table { border-collapse: collapse; font-family: Arial, sans-serif; font-size: 11pt; }'
            . 'th, td { border: 1px solid #333; padding: 6px 8px; vertical-align: middle; }'
            . 'th { background-color: #065f46; color: #ffffff; font-weight: bold; text-align: center; }'
            . '.meta td { border: none; padding: 3px 6px; }'
            . '</style></head><body>';

        $html .= '<table border="1" cellpadding="6">';
        $html .= '<tr><th colspan="' . $totalCols . '" style="font-size:14pt; background:#065f46; color:#ffffff; text-align:center;">'
            . $e($title) . ' — TKA PAUDQU NURUL YAQIN'
            . '</th></tr>';
        $html .= '<tr><td colspan="2"><b>Nama Anak</b></td><td colspan="' . ($totalCols - 2) . '">' . $e($anak['nama_anak'] ?? '-') . '</td></tr>';
        $html .= '<tr><td colspan="2"><b>Nomor Induk / NISN</b></td><td colspan="' . ($totalCols - 2) . '">' . $e(($anak['nomor_induk'] ?? '-') . (! empty($anak['nisn']) ? ' / ' . $anak['nisn'] : '')) . '</td></tr>';
        $html .= '<tr><td colspan="2"><b>Kelas</b></td><td colspan="' . ($totalCols - 2) . '">' . $e($anak['nama_kelas'] ?? '-') . '</td></tr>';
        $html .= '<tr><td colspan="2"><b>Periode</b></td><td colspan="' . ($totalCols - 2) . '">' . $e($periodeLabel) . '</td></tr>';
        $html .= '<tr><td colspan="2"><b>Guru Pengampu</b></td><td colspan="' . ($totalCols - 2) . '">' . $e($namaGuru) . '</td></tr>';
        $html .= '<tr><td colspan="' . $totalCols . '"></td></tr>';

        $html .= '<tr>';
        foreach ($headers as $h) {
            $html .= '<th>' . $e($h) . '</th>';
        }
        $html .= '</tr>';

        if (empty($bodyRowsHtml)) {
            $html .= '<tr><td colspan="' . $totalCols . '" align="center">' . $e($emptyText) . '</td></tr>';
        } else {
            $html .= implode('', $bodyRowsHtml);
        }

        $html .= '</table></body></html>';

        return $this->response
            ->setStatusCode(200)
            ->setHeader('Content-Type', 'application/vnd.ms-excel; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->setHeader('Cache-Control', 'max-age=0')
            ->setBody("\xEF\xBB\xBF" . $html);
    }

    /**
     * Template PDF standar seragam mengikuti desain Penilaian SPK.
     *
     * @param list<array{label: string, width?: string}> $headers
     * @param list<string> $bodyRowsHtml
     */
    private function renderSpkStylePdf(
        string $title,
        string $subtitle,
        array $anak,
        string $periodeLabel,
        string $namaGuru,
        array $headers,
        array $bodyRowsHtml,
        string $emptyText,
        string $filename
    ): ResponseInterface {
        $totalCols = count($headers);
        $e         = static fn ($v): string => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');

        $html = '<!DOCTYPE html><html><head><meta charset="UTF-8"><style>'
            . 'body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1f2937; }'
            . '.header { text-align: center; border-bottom: 2px solid #065f46; padding-bottom: 8px; margin-bottom: 12px; }'
            . '.header h2 { margin: 0 0 3px 0; font-size: 14px; color: #065f46; }'
            . '.header p { margin: 0; font-size: 10px; color: #4b5563; }'
            . '.info-table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }'
            . '.info-table td { border: none; padding: 3px 4px; font-size: 10px; }'
            . '.data-table { width: 100%; border-collapse: collapse; }'
            . '.data-table th, .data-table td { border: 1px solid #cbd5e1; padding: 5px 6px; vertical-align: middle; }'
            . '.data-table th { background: #065f46; color: #ffffff; font-weight: bold; text-align: center; font-size: 9.5px; }'
            . '.data-table tr:nth-child(even) td { background: #f8fafc; }'
            . '.text-center { text-align: center; }'
            . '.fw-bold { font-weight: bold; }'
            . '.footer-sign { margin-top: 24px; width: 100%; border-collapse: collapse; }'
            . '.footer-sign td { border: none; vertical-align: top; }'
            . '</style></head><body>';

        $html .= '<div class="header">'
            . '<h2>' . $e($title) . '</h2>'
            . '<p>' . $e($subtitle) . '</p>'
            . '</div>';

        $html .= '<table class="info-table">'
            . '<tr>'
            . '<td style="width:15%;"><b>Nama Anak</b></td><td style="width:35%;">: ' . $e($anak['nama_anak'] ?? '-') . '</td>'
            . '<td style="width:15%;"><b>Periode</b></td><td style="width:35%;">: ' . $e($periodeLabel) . '</td>'
            . '</tr>'
            . '<tr>'
            . '<td><b>Kelas</b></td><td>: ' . $e($anak['nama_kelas'] ?? '-') . '</td>'
            . '<td><b>Tanggal Cetak</b></td><td>: ' . $e(date('d-m-Y')) . '</td>'
            . '</tr>'
            . '<tr>'
            . '<td><b>NIS / NISN</b></td><td>: ' . $e(($anak['nomor_induk'] ?? '-') . (! empty($anak['nisn']) ? ' / ' . $anak['nisn'] : '')) . '</td>'
            . '<td><b>Guru Pengampu</b></td><td>: ' . $e($namaGuru) . '</td>'
            . '</tr>'
            . '</table>';

        $html .= '<table class="data-table"><thead><tr>';
        foreach ($headers as $h) {
            $w = ! empty($h['width']) ? ' style="width:' . $e($h['width']) . ';"' : '';
            $html .= '<th' . $w . '>' . $e($h['label']) . '</th>';
        }
        $html .= '</tr></thead><tbody>';

        if (empty($bodyRowsHtml)) {
            $html .= '<tr><td colspan="' . $totalCols . '" class="text-center">' . $e($emptyText) . '</td></tr>';
        } else {
            $html .= implode('', $bodyRowsHtml);
        }

        $html .= '</tbody></table>';

        $html .= '<table class="footer-sign"><tr>'
            . '<td style="width:65%;"></td>'
            . '<td style="width:35%; text-align:center;">'
            . 'Guru Kelas,<br><br><br><br>'
            . '<b>' . $e($namaGuru) . '</b>'
            . '</td>'
            . '</tr></table>';

        $html .= '</body></html>';

        $dompdf = new Dompdf(['isRemoteEnabled' => true]);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        return $this->response
            ->setStatusCode(200)
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->setBody($dompdf->output());
    }

    /**
     * GET /api/guru/dashboard
     */
    public function dashboard(): ResponseInterface
    {
        $id_guru = $this->getGuruId();
        $guru    = $this->getCurrentGuru();
        unset($guru['password']);

        $kelasList = $this->db->query("
            SELECT k.id_kelas, k.nama_kelas
            FROM kelas k
            JOIN kelas_guru kg ON k.id_kelas = kg.id_kelas
            WHERE kg.id_guru = ?
        ", [$id_guru])->getResultArray();
        $totalKelas = count($kelasList);

        $totalAnak = 0;
        if ($totalKelas > 0) {
            $ids       = implode(',', array_map('intval', array_column($kelasList, 'id_kelas')));
            $totalAnak = (int) ($this->db->query("
                SELECT COUNT(*) AS total
                FROM anak
                WHERE id_kelas IN ($ids)
            ")->getRowArray()['total'] ?? 0);
        }

        $totalTugas = (int) ($this->db->query('SELECT COUNT(*) AS total FROM tugas WHERE id_guru = ?', [$id_guru])->getRowArray()['total'] ?? 0);

        $q1 = (int) ($this->db->query('SELECT COUNT(*) AS total FROM penilaian_umum WHERE id_guru = ?', [$id_guru])->getRowArray()['total'] ?? 0);
        $q2 = (int) ($this->db->query('SELECT COUNT(*) AS total FROM penilaian_iqro WHERE id_guru = ?', [$id_guru])->getRowArray()['total'] ?? 0);
        $q3 = (int) ($this->db->query('SELECT COUNT(*) AS total FROM penilaian_abacaga WHERE id_guru = ?', [$id_guru])->getRowArray()['total'] ?? 0);

        $totalPenilaian = $q1 + $q2 + $q3;
        $totalLaporan   = (int) ($this->db->query('SELECT COUNT(*) AS total FROM laporan WHERE id_guru = ?', [$id_guru])->getRowArray()['total'] ?? 0);

        $data = [
            'totalKelas'     => $totalKelas,
            'totalAnak'      => $totalAnak,
            'totalTugas'     => $totalTugas,
            'totalPenilaian' => $totalPenilaian,
            'totalLaporan'   => $totalLaporan,
            'kelasList'      => $kelasList,
            'guru'           => $guru,
        ];

        return $this->response->setStatusCode(200)->setJSON(array_merge([
            'status' => 'success',
            'data'   => $data,
        ], $data));
    }

    /**
     * GET /api/guru/kelas-saya
     */
    public function kelasSaya(): ResponseInterface
    {
        $id_guru = $this->getGuruId();
        $status  = trim((string) ($this->request->getGet('status') ?? ''));
        $cari    = trim((string) ($this->request->getGet('cari') ?? ''));
        $idKelas = (int) ($this->request->getGet('id_kelas') ?? 0);

        $builder = $this->db->table('anak a');
        $builder->select('a.*, k.nama_kelas, ot.nama_ortu, ot.nama_ayah, ot.nama_ibu, ot.no_hp AS no_hp_ortu');
        $builder->join('kelas k', 'a.id_kelas = k.id_kelas', 'inner');
        $builder->join('kelas_guru kg', 'k.id_kelas = kg.id_kelas', 'inner');
        $builder->join('orang_tua ot', 'a.id_ortu = ot.id_ortu', 'left');
        $builder->where('kg.id_guru', $id_guru);

        if ($status !== '' && in_array(strtolower($status), ['aktif', 'lulus', 'keluar'], true)) {
            $builder->where('a.status', strtolower($status));
        }

        if ($idKelas > 0) {
            $builder->where('a.id_kelas', $idKelas);
        }

        if ($cari !== '') {
            $like = '%' . $this->db->escapeLikeString($cari) . '%';
            $builder->where("(a.nama_anak LIKE '$like' OR a.nama_panggilan LIKE '$like' OR a.nomor_induk LIKE '$like' OR a.nisn LIKE '$like' OR a.username LIKE '$like' OR k.nama_kelas LIKE '$like' OR ot.nama_ortu LIKE '$like' OR ot.nama_ayah LIKE '$like' OR ot.nama_ibu LIKE '$like')", null, false);
        }

        $builder->groupBy('a.id_anak');
        $builder->orderBy('k.nama_kelas', 'ASC');
        $builder->orderBy('a.nama_anak', 'ASC');
        $anakList = $builder->get()->getResultArray();

        foreach ($anakList as &$a) {
            unset($a['password']);
            $foto          = ! empty($a['foto']) ? $a['foto'] : 'default-avatar.jpg';
            $a['foto']     = $foto;
            $a['foto_url'] = $foto === 'default-avatar.jpg'
                ? base_url('assets/img/default-avatar.jpg')
                : base_url('assets/img/anak/' . $foto);
        }
        unset($a);

        $kelasList = $this->db->query("
            SELECT DISTINCT k.id_kelas, k.nama_kelas
            FROM kelas k
            JOIN kelas_guru kg ON k.id_kelas = kg.id_kelas
            WHERE kg.id_guru = ?
            ORDER BY k.nama_kelas
        ", [$id_guru])->getResultArray();

        // Ringkasan status siswa khusus kelas yang diampu guru ini
        $summary = [
            'total'  => (int) ($this->db->query("SELECT COUNT(DISTINCT a.id_anak) AS c FROM anak a JOIN kelas_guru kg ON a.id_kelas = kg.id_kelas WHERE kg.id_guru = ?", [$id_guru])->getRowArray()['c'] ?? 0),
            'aktif'  => (int) ($this->db->query("SELECT COUNT(DISTINCT a.id_anak) AS c FROM anak a JOIN kelas_guru kg ON a.id_kelas = kg.id_kelas WHERE kg.id_guru = ? AND a.status = 'aktif'", [$id_guru])->getRowArray()['c'] ?? 0),
            'lulus'  => (int) ($this->db->query("SELECT COUNT(DISTINCT a.id_anak) AS c FROM anak a JOIN kelas_guru kg ON a.id_kelas = kg.id_kelas WHERE kg.id_guru = ? AND a.status = 'lulus'", [$id_guru])->getRowArray()['c'] ?? 0),
            'keluar' => (int) ($this->db->query("SELECT COUNT(DISTINCT a.id_anak) AS c FROM anak a JOIN kelas_guru kg ON a.id_kelas = kg.id_kelas WHERE kg.id_guru = ? AND a.status = 'keluar'", [$id_guru])->getRowArray()['c'] ?? 0),
        ];

        $data = [
            'kelasList'   => $kelasList,
            'kelas_list'  => $kelasList,
            'kelasFilter' => $kelasList,
            'anakList'    => $anakList,
            'anak_list'   => $anakList,
            'totalAnak'   => count($anakList),
            'jumlahKelas' => count($kelasList),
            'summary'     => $summary,
        ];

        return $this->response->setStatusCode(200)->setJSON(array_merge([
            'status' => 'success',
            'data'   => $data,
        ], $data));
    }

    /**
     * GET /api/guru/anak/(:num)
     * Profil lengkap anak didik (read-only) untuk Guru.
     */
    public function anakShow($id = null): ResponseInterface
    {
        $id        = (int) ($id ?: $this->request->getGet('id'));
        $anakModel = new \App\Models\AnakModel();
        $detail    = $anakModel->getAnakDetail($id);

        if (! $detail) {
            return $this->response->setStatusCode(404)->setJSON([
                'status'  => 'error',
                'message' => 'Data anak tidak ditemukan',
            ]);
        }

        return $this->response->setStatusCode(200)->setJSON(array_merge([
            'status' => 'success',
            'data'   => $detail,
        ], $detail));
    }

    // ─── TUGAS CRUD ──────────────────────────────────────────────────────────

    /**
     * GET /api/guru/tugas
     */
    public function tugasIndex(): ResponseInterface
    {
        $id_guru = $this->getGuruId();

        // Update status otomatis
        $this->db->query("UPDATE tugas SET status = 'selesai' WHERE deadline < NOW()");

        $tugasList = $this->db->query("
            SELECT DISTINCT
                t.*,
                k.nama_kelas,
                g.nama AS nama_guru
            FROM tugas t
            JOIN kelas k ON t.id_kelas = k.id_kelas
            JOIN guru g ON t.id_guru = g.id_guru
            JOIN kelas_guru kg ON k.id_kelas = kg.id_kelas
            WHERE kg.id_guru = ?
            ORDER BY t.deadline DESC
        ", [$id_guru])->getResultArray();

        $kelasList = $this->db->query("
            SELECT k.*
            FROM kelas k
            JOIN kelas_guru kg ON k.id_kelas = kg.id_kelas
            WHERE kg.id_guru = ?
            ORDER BY k.nama_kelas ASC
        ", [$id_guru])->getResultArray();

        $berlangsung = (int) ($this->db->query("
            SELECT COUNT(*) AS total
            FROM tugas
            WHERE id_guru = ? AND status != 'selesai'
        ", [$id_guru])->getRowArray()['total'] ?? 0);

        $data = [
            'tugasList'   => $tugasList,
            'tugas_list'  => $tugasList,
            'kelasList'   => $kelasList,
            'kelas_list'  => $kelasList,
            'totalTugas'  => count($tugasList),
            'berlangsung' => $berlangsung,
        ];

        return $this->response->setStatusCode(200)->setJSON(array_merge([
            'status' => 'success',
            'data'   => $data,
        ], $data));
    }

    /**
     * GET /api/guru/tugas/(:num)
     */
    public function tugasShow($id = null): ResponseInterface
    {
        $id_guru  = $this->getGuruId();
        $id_tugas = (int) ($id ?: $this->request->getGet('id'));

        $tugas = $this->db->query('SELECT * FROM tugas WHERE id_tugas = ? AND id_guru = ?', [$id_tugas, $id_guru])->getRowArray();
        if (! $tugas) {
            return $this->response->setStatusCode(404)->setJSON([
                'status'  => 'error',
                'message' => 'Tugas tidak ditemukan atau bukan milik Anda',
            ]);
        }

        $kelasList = $this->db->query("
            SELECT k.*
            FROM kelas k
            JOIN kelas_guru kg ON k.id_kelas = kg.id_kelas
            WHERE kg.id_guru = ?
            ORDER BY k.nama_kelas ASC
        ", [$id_guru])->getResultArray();

        $data = [
            'tugas'              => $tugas,
            'kelasList'          => $kelasList,
            'kelas'              => $kelasList,
            'deadline_formatted' => date('Y-m-d\TH:i', strtotime($tugas['deadline'])),
        ];

        return $this->response->setStatusCode(200)->setJSON(array_merge([
            'status' => 'success',
            'data'   => $data,
        ], $data));
    }

    /**
     * POST /api/guru/tugas
     */
    public function tugasStore(): ResponseInterface
    {
        $id_guru   = $this->getGuruId();
        $input     = $this->getInput();
        $judul     = trim((string) ($input['judul'] ?? ''));
        $deskripsi = trim((string) ($input['deskripsi'] ?? ''));
        $id_kelas  = (int) ($input['id_kelas'] ?? 0);
        $deadline  = trim((string) ($input['deadline'] ?? ''));

        $errors = [];
        if ($judul === '') {
            $errors[] = 'Judul tugas wajib diisi';
        }
        if ($id_kelas === 0) {
            $errors[] = 'Kelas wajib dipilih';
        }
        if ($deadline === '') {
            $errors[] = 'Deadline wajib diisi';
        }

        $cekKelas = $this->db->query('SELECT 1 FROM kelas_guru WHERE id_guru = ? AND id_kelas = ?', [$id_guru, $id_kelas])->getRowArray();
        if (! $cekKelas) {
            $errors[] = 'Anda tidak mengajar kelas ini';
        }

        if (! empty($errors)) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => implode(', ', $errors),
            ]);
        }

        $status = 'sedang berlangsung';
        $this->db->query("
            INSERT INTO tugas (id_guru, id_kelas, judul, deskripsi, deadline, status)
            VALUES (?, ?, ?, ?, ?, ?)
        ", [$id_guru, $id_kelas, $judul, $deskripsi, $deadline, $status]);

        return $this->response->setStatusCode(201)->setJSON([
            'status'   => 'success',
            'message'  => 'Tugas berhasil ditambahkan',
            'id_tugas' => (int) $this->db->insertID(),
        ]);
    }

    /**
     * POST|PUT /api/guru/tugas/(:num)
     */
    public function tugasUpdate($id = null): ResponseInterface
    {
        $id_guru  = $this->getGuruId();
        $input    = $this->getInput();
        $id_tugas = (int) ($id ?: ($input['id_tugas'] ?? 0));

        if (! $id_tugas) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'ID tugas tidak valid',
            ]);
        }

        $existing = $this->db->query('SELECT * FROM tugas WHERE id_tugas = ? AND id_guru = ?', [$id_tugas, $id_guru])->getRowArray();
        if (! $existing) {
            return $this->response->setStatusCode(404)->setJSON([
                'status'  => 'error',
                'message' => 'Tugas tidak ditemukan atau bukan milik Anda',
            ]);
        }

        $judul     = trim((string) ($input['judul'] ?? $existing['judul']));
        $deskripsi = trim((string) ($input['deskripsi'] ?? $existing['deskripsi']));
        $id_kelas  = (int) ($input['id_kelas'] ?? $existing['id_kelas']);
        $deadline  = (string) ($input['deadline'] ?? $existing['deadline']);

        $this->db->query("
            UPDATE tugas SET
                judul = ?,
                deskripsi = ?,
                id_kelas = ?,
                deadline = ?,
                status = IF(? < NOW(), 'selesai', 'sedang berlangsung')
            WHERE id_tugas = ? AND id_guru = ?
        ", [$judul, $deskripsi, $id_kelas, $deadline, $deadline, $id_tugas, $id_guru]);

        return $this->response->setStatusCode(200)->setJSON([
            'status'  => 'success',
            'message' => 'Tugas berhasil diperbarui',
        ]);
    }

    /**
     * DELETE /api/guru/tugas/(:num)
     */
    public function tugasDelete($id = null): ResponseInterface
    {
        $id_guru  = $this->getGuruId();
        $id_tugas = (int) ($id ?: $this->request->getGet('id'));

        $this->db->query('DELETE FROM tugas WHERE id_tugas = ? AND id_guru = ?', [$id_tugas, $id_guru]);

        return $this->response->setStatusCode(200)->setJSON([
            'status'  => 'success',
            'message' => 'Tugas berhasil dihapus',
        ]);
    }

    // ─── PENILAIAN ───────────────────────────────────────────────────────────

    /**
     * GET /api/guru/penilaian
     */
    public function penilaianIndex(): ResponseInterface
    {
        $id_guru      = $this->getGuruId();
        $filter_kelas = (string) ($this->request->getGet('kelas') ?? '');

        $kelasList = $this->db->query("
            SELECT DISTINCT k.id_kelas, k.nama_kelas
            FROM kelas k
            JOIN kelas_guru kg ON k.id_kelas = kg.id_kelas
            WHERE kg.id_guru = ?
            ORDER BY k.nama_kelas ASC
        ", [$id_guru])->getResultArray();

        if ($filter_kelas !== '' && $filter_kelas !== 'semua') {
            $anakList = $this->db->query("
                SELECT DISTINCT a.id_anak, a.nama_anak, a.nomor_induk, a.foto, k.id_kelas, k.nama_kelas
                FROM anak a
                JOIN kelas k ON a.id_kelas = k.id_kelas
                JOIN kelas_guru kg ON k.id_kelas = kg.id_kelas
                WHERE kg.id_guru = ? AND k.id_kelas = ? AND a.status = 'aktif'
                ORDER BY a.nama_anak ASC
            ", [$id_guru, (int) $filter_kelas])->getResultArray();
        } else {
            $anakList = $this->db->query("
                SELECT DISTINCT a.id_anak, a.nama_anak, a.nomor_induk, a.foto, k.id_kelas, k.nama_kelas
                FROM anak a
                JOIN kelas k ON a.id_kelas = k.id_kelas
                JOIN kelas_guru kg ON k.id_kelas = kg.id_kelas
                WHERE kg.id_guru = ? AND a.status = 'aktif'
                ORDER BY a.nama_anak ASC
            ", [$id_guru])->getResultArray();
        }

        foreach ($anakList as &$a) {
            $foto          = ! empty($a['foto']) ? $a['foto'] : 'default-avatar.jpg';
            $a['foto']     = $foto;
            $a['foto_url'] = $foto === 'default-avatar.jpg'
                ? base_url('assets/img/default-avatar.jpg')
                : base_url('assets/img/anak/' . $foto);
        }
        unset($a);

        $q1 = (int) ($this->db->query('SELECT COUNT(*) AS total FROM penilaian_umum WHERE id_guru = ?', [$id_guru])->getRowArray()['total'] ?? 0);
        $q2 = (int) ($this->db->query('SELECT COUNT(*) AS total FROM penilaian_iqro WHERE id_guru = ?', [$id_guru])->getRowArray()['total'] ?? 0);
        $q3 = (int) ($this->db->query('SELECT COUNT(*) AS total FROM penilaian_abacaga WHERE id_guru = ?', [$id_guru])->getRowArray()['total'] ?? 0);
        $totalPenilaian = $q1 + $q2 + $q3;

        $kelas_nama        = '';
        $penilaianPerKelas = 0;
        if ($filter_kelas !== '' && $filter_kelas !== 'semua') {
            $fk         = (int) $filter_kelas;
            $kelasRow   = $this->db->query('SELECT nama_kelas FROM kelas WHERE id_kelas = ?', [$fk])->getRowArray();
            $kelas_nama = $kelasRow['nama_kelas'] ?? '';

            $pk1 = (int) ($this->db->query('SELECT COUNT(*) AS total FROM penilaian_umum WHERE id_guru = ? AND id_kelas = ?', [$id_guru, $fk])->getRowArray()['total'] ?? 0);
            $pk2 = (int) ($this->db->query('SELECT COUNT(*) AS total FROM penilaian_iqro WHERE id_guru = ? AND id_kelas = ?', [$id_guru, $fk])->getRowArray()['total'] ?? 0);
            $pk3 = (int) ($this->db->query('SELECT COUNT(*) AS total FROM penilaian_abacaga WHERE id_guru = ? AND id_kelas = ?', [$id_guru, $fk])->getRowArray()['total'] ?? 0);
            $penilaianPerKelas = $pk1 + $pk2 + $pk3;
        }

        $data = [
            'filter_kelas'      => $filter_kelas,
            'kelasList'         => $kelasList,
            'kelas_list'        => $kelasList,
            'anakList'          => $anakList,
            'anak_list'         => $anakList,
            'totalAnak'         => count($anakList),
            'totalPenilaian'    => $totalPenilaian,
            'kelas_nama'        => $kelas_nama,
            'penilaianPerKelas' => $penilaianPerKelas,
        ];

        return $this->response->setStatusCode(200)->setJSON(array_merge([
            'status' => 'success',
            'data'   => $data,
        ], $data));
    }

    /**
     * GET /api/guru/penilaian-umum
     */
    public function penilaianUmum(): ResponseInterface
    {
        $id_guru       = $this->getGuruId();
        $id_anak_param = $this->request->getGet('id_anak');

        if ($id_anak_param === null || $id_anak_param === '') {
            $data_anak = $this->db->query("
                SELECT DISTINCT a.id_anak, a.nama_anak, a.nomor_induk, a.foto, k.id_kelas, k.nama_kelas
                FROM anak a
                JOIN kelas k ON a.id_kelas = k.id_kelas
                JOIN kelas_guru kg ON k.id_kelas = kg.id_kelas
                WHERE kg.id_guru = ? AND a.status = 'aktif'
                ORDER BY a.nama_anak ASC
            ", [$id_guru])->getResultArray();

            $data = [
                'mode'      => 1,
                'data_anak' => $data_anak,
                'anakList'  => $data_anak,
            ];

            return $this->response->setStatusCode(200)->setJSON(array_merge([
                'status' => 'success',
                'data'   => $data,
            ], $data));
        }

        $id_anak  = (int) $id_anak_param;
        $id_kelas = (int) ($this->request->getGet('id_kelas') ?? 0);

        $anak = $this->checkStudentAccess($id_anak, $id_guru);
        if (! $anak) {
            return $this->response->setStatusCode(403)->setJSON([
                'status'  => 'error',
                'message' => 'Akses tidak diizinkan.',
            ]);
        }
        if ($id_kelas <= 0) {
            $id_kelas = (int) $anak['id_kelas'];
        }

        $today           = date('Y-m-d');
        $cekHariIni      = $this->db->query('SELECT 1 FROM penilaian_umum WHERE id_anak = ? AND tanggal_nilai = ?', [$id_anak, $today])->getRowArray();
        $sudahAdaHariIni = ! empty($cekHariIni);

        $data_riwayat = $this->db->query("
            SELECT pu.*, g.nama AS nama_guru
            FROM penilaian_umum pu
            LEFT JOIN guru g ON pu.id_guru = g.id_guru
            WHERE pu.id_anak = ?
            ORDER BY pu.tahun_ajaran DESC, pu.tanggal_nilai DESC
        ", [$id_anak])->getResultArray();

        $data = [
            'mode'            => 2,
            'id_anak'         => $id_anak,
            'id_kelas'        => $id_kelas,
            'anak'            => $anak,
            'today'           => $today,
            'sudahAdaHariIni' => $sudahAdaHariIni,
            'sudahHariIni'    => $sudahAdaHariIni,
            'data_riwayat'    => $data_riwayat,
            'riwayat'         => $data_riwayat,
        ];

        return $this->response->setStatusCode(200)->setJSON(array_merge([
            'status' => 'success',
            'data'   => $data,
        ], $data));
    }

    /**
     * POST /api/guru/penilaian-umum
     */
    public function storePenilaianUmum(): ResponseInterface
    {
        $id_guru       = $this->getGuruId();
        $input         = $this->getInput();
        $id_anak       = (int) ($input['id_anak'] ?? 0);
        $id_kelas      = (int) ($input['id_kelas'] ?? 0);
        $id_periode    = ! empty($input['id_periode']) ? (int) $input['id_periode'] : null;
        $tanggal_nilai = (string) (! empty($input['tanggal_nilai']) ? $input['tanggal_nilai'] : date('Y-m-d'));

        $enumAllowed = ['BSB', 'BSH', 'MM', 'BM'];
        $cleanEnum = function ($val) use ($enumAllowed) {
            $v = strtoupper(trim((string) $val));
            return in_array($v, $enumAllowed, true) ? $v : null;
        };

        $motorik_kasar = $cleanEnum($input['motorik_kasar'] ?? null);
        $motorik_halus = $cleanEnum($input['motorik_halus'] ?? null);
        $motorik       = (string) ($input['motorik'] ?? ($motorik_kasar ?: ($motorik_halus ?: '')));
        $kognitif      = (string) ($input['kognitif'] ?? '');
        $sosem         = $cleanEnum($input['sosem'] ?? null);
        $sosial        = (string) ($input['sosial'] ?? ($sosem ?: ''));
        $agama_moral   = (string) ($input['agama_moral'] ?? '');
        $emosi         = (string) ($input['kepribadian_emosi'] ?? ($sosem ?: ''));
        $seni          = $cleanEnum($input['seni'] ?? null);
        $bahasa        = (string) ($input['bahasa'] ?? '');
        $deskripsi     = (string) ($input['deskripsi'] ?? '');
        $catatan       = (string) ($input['catatan'] ?? $input['catatan_guru'] ?? '');

        $tahun        = (int) date('Y');
        $bulan        = (int) date('n');
        $tahun_ajaran = ($bulan >= 7) ? ($tahun . '/' . ($tahun + 1)) : (($tahun - 1) . '/' . $tahun);

        $anak = $this->checkStudentAccess($id_anak, $id_guru);
        if (! $anak) {
            return $this->response->setStatusCode(403)->setJSON([
                'status'  => 'error',
                'message' => 'Akses tidak sah.',
            ]);
        }
        if ($id_kelas <= 0) {
            $id_kelas = (int) $anak['id_kelas'];
        }

        $cekHarian = $this->db->query('SELECT 1 FROM penilaian_umum WHERE id_anak = ? AND tanggal_nilai = ?', [$id_anak, $tanggal_nilai])->getRowArray();
        if ($cekHarian) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'Penilaian untuk tanggal tersebut sudah ada.',
            ]);
        }

        $this->db->query("
            INSERT INTO penilaian_umum (
                id_anak, id_guru, id_kelas, id_periode, tahun_ajaran, tanggal_nilai,
                motorik, motorik_halus, motorik_kasar, kognitif, sosial, sosem, agama_moral, kepribadian_emosi, seni, bahasa,
                deskripsi, catatan_guru
            ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
        ", [
            $id_anak,
            $id_guru,
            $id_kelas,
            $id_periode,
            $tahun_ajaran,
            $tanggal_nilai,
            $motorik,
            $motorik_halus,
            $motorik_kasar,
            $kognitif,
            $sosial,
            $sosem,
            $agama_moral,
            $emosi,
            $seni,
            $bahasa,
            $deskripsi,
            $catatan,
        ]);

        return $this->response->setStatusCode(201)->setJSON([
            'status'  => 'success',
            'message' => 'Penilaian umum berhasil disimpan',
        ]);
    }

    /**
     * GET /api/guru/penilaian-umum/export-excel
     */
    public function exportUmumExcel()
    {
        $id_guru = $this->getGuruId();
        $id_anak = (int) ($this->request->getGet('id_anak') ?? 0);
        $bulan   = (int) ($this->request->getGet('bulan') ?? date('m'));
        $tahun   = (int) ($this->request->getGet('tahun') ?? date('Y'));

        if ($id_anak <= 0) {
            return $this->response->setStatusCode(400)->setBody('ID anak tidak valid');
        }

        $anak = $this->checkStudentAccess($id_anak, $id_guru);
        if (! $anak) {
            return $this->response->setStatusCode(403)->setBody('Data tidak valid');
        }

        $nilai = $this->db->query("
            SELECT *
            FROM penilaian_umum
            WHERE id_anak = ?
              AND MONTH(tanggal_nilai) = ?
              AND YEAR(tanggal_nilai) = ?
            ORDER BY tanggal_nilai ASC
        ", [$id_anak, $bulan, $tahun])->getResultArray();

        $filename = "Rekap_Penilaian_Umum_{$bulan}_{$tahun}_{$anak['nama_anak']}.xls";
        header('Content-Type: application/vnd.ms-excel');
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

    /**
     * GET /api/guru/penilaian-umum/export-pdf
     */
    public function exportUmumPdf()
    {
        $id_guru = $this->getGuruId();
        $id_anak = (int) ($this->request->getGet('id_anak') ?? 0);
        $bulan   = (int) ($this->request->getGet('bulan') ?? date('m'));
        $tahun   = (int) ($this->request->getGet('tahun') ?? date('Y'));

        if ($id_anak <= 0) {
            return $this->response->setStatusCode(400)->setBody('ID anak tidak valid');
        }

        $anak = $this->checkStudentAccess($id_anak, $id_guru);
        if (! $anak) {
            return $this->response->setStatusCode(403)->setBody('Data tidak valid');
        }

        $data = $this->db->query("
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
</tr>";

        if (empty($data)) {
            $html .= "<tr><td colspan='9' align='center'>Tidak ada data penilaian umum</td></tr>";
        } else {
            foreach ($data as $r) {
                $tgl   = date('d-m-Y', strtotime($r['tanggal_nilai']));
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
        $html .= '</table>';

        $dompdf = new Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        $filename = "Rekap_Penilaian_Umum_{$bulan}_{$tahun}_" . preg_replace('/\s+/', '_', $anak['nama_anak']) . '.pdf';
        $dompdf->stream($filename, ['Attachment' => true]);
        exit;
    }

    /**
     * GET /api/guru/penilaian-iqro
     */
    public function penilaianIqro(): ResponseInterface
    {
        $id_guru       = $this->getGuruId();
        $id_anak_param = $this->request->getGet('id_anak');

        if ($id_anak_param === null || $id_anak_param === '') {
            $data_anak = $this->db->query("
                SELECT DISTINCT a.id_anak, a.nama_anak, a.nomor_induk, a.foto, k.id_kelas, k.nama_kelas
                FROM anak a
                JOIN kelas k ON a.id_kelas = k.id_kelas
                JOIN kelas_guru kg ON k.id_kelas = kg.id_kelas
                WHERE kg.id_guru = ? AND a.status = 'aktif'
                ORDER BY a.nama_anak ASC
            ", [$id_guru])->getResultArray();

            $data = [
                'mode'      => 1,
                'data_anak' => $data_anak,
                'anakList'  => $data_anak,
            ];

            return $this->response->setStatusCode(200)->setJSON(array_merge([
                'status' => 'success',
                'data'   => $data,
            ], $data));
        }

        $id_anak  = (int) $id_anak_param;
        $id_kelas = (int) ($this->request->getGet('id_kelas') ?? 0);

        $anak = $this->checkStudentAccess($id_anak, $id_guru);
        if (! $anak) {
            return $this->response->setStatusCode(403)->setJSON([
                'status'  => 'error',
                'message' => 'Akses tidak diizinkan.',
            ]);
        }
        if ($id_kelas <= 0) {
            $id_kelas = (int) $anak['id_kelas'];
        }

        $tanggal_hari_ini = date('Y-m-d');
        $cekHari          = $this->db->query('SELECT 1 FROM penilaian_iqro WHERE id_anak = ? AND tanggal_nilai = ?', [$id_anak, $tanggal_hari_ini])->getRowArray();
        $sudahHariIni     = ! empty($cekHari);

        $data_riwayat = $this->db->query("
            SELECT pi.*, g.nama AS nama_guru, p.nama_periode, p.semester, p.tahun_ajaran AS tahun_ajaran_periode
            FROM penilaian_iqro pi
            LEFT JOIN guru g ON pi.id_guru = g.id_guru
            LEFT JOIN periode_penilaian p ON pi.id_periode = p.id_periode
            WHERE pi.id_anak = ?
            ORDER BY pi.tanggal_nilai DESC, pi.id_penilaian_iqro DESC
        ", [$id_anak])->getResultArray();

        $periodeList = $this->getPeriodeListForGuru();

        $data = [
            'mode'             => 2,
            'id_anak'          => $id_anak,
            'id_kelas'         => $id_kelas,
            'anak'             => $anak,
            'periode_list'     => $periodeList,
            'tanggal_hari_ini' => $tanggal_hari_ini,
            'today'            => $tanggal_hari_ini,
            'sudahHariIni'     => $sudahHariIni,
            'sudahAdaHariIni'  => $sudahHariIni,
            'data_riwayat'     => $data_riwayat,
            'riwayat'          => $data_riwayat,
        ];

        return $this->response->setStatusCode(200)->setJSON(array_merge([
            'status' => 'success',
            'data'   => $data,
        ], $data));
    }

    /**
     * POST /api/guru/penilaian-iqro
     */
    public function storePenilaianIqro(): ResponseInterface
    {
        $id_guru    = $this->getGuruId();
        $input      = $this->getInput();
        $id_anak    = (int) ($input['id_anak'] ?? 0);
        $id_kelas   = (int) ($input['id_kelas'] ?? 0);
        $id_periode = ! empty($input['id_periode']) ? (int) $input['id_periode'] : null;
        $tanggal    = (string) (! empty($input['tanggal_nilai']) ? $input['tanggal_nilai'] : date('Y-m-d'));
        $jilid      = (string) ($input['jilid'] ?? '');
        $halaman    = (string) ($input['halaman'] ?? '');
        $nilai      = (string) ($input['nilai'] ?? '');
        $desk       = (string) ($input['deskripsi'] ?? '');
        $catatan    = (string) ($input['catatan'] ?? $input['catatan_guru'] ?? '');

        $minggu = date('W', strtotime($tanggal));
        $tahun  = date('Y');

        $anak = $this->checkStudentAccess($id_anak, $id_guru);
        if (! $anak) {
            return $this->response->setStatusCode(403)->setJSON([
                'status'  => 'error',
                'message' => 'Akses tidak sah.',
            ]);
        }
        if ($id_kelas <= 0) {
            $id_kelas = (int) $anak['id_kelas'];
        }
        if (! $id_periode) {
            $id_periode = $this->resolvePeriodeIdForDate($tanggal);
        }

        if ($id_periode) {
            $pRow = $this->db->table('periode_penilaian')->where('id_periode', $id_periode)->get()->getRowArray();
            if ($pRow && ! empty($pRow['tahun_ajaran'])) {
                $tahun = (string) $pRow['tahun_ajaran'];
            }
            $cek = $this->db->query(
                'SELECT 1 FROM penilaian_iqro WHERE id_anak = ? AND tanggal_nilai = ? AND id_periode = ?',
                [$id_anak, $tanggal, $id_periode]
            )->getRowArray();
        } else {
            $cek = $this->db->query(
                'SELECT 1 FROM penilaian_iqro WHERE id_anak = ? AND tanggal_nilai = ?',
                [$id_anak, $tanggal]
            )->getRowArray();
        }

        if ($cek) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'Nilai IQRO pada tanggal dan periode tersebut sudah ada.',
            ]);
        }

        $this->db->query("
            INSERT INTO penilaian_iqro
            (id_anak, id_guru, id_kelas, id_periode, minggu, tahun_ajaran, tanggal_nilai,
             jilid, halaman, nilai, deskripsi, catatan_guru)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?)
        ", [
            $id_anak,
            $id_guru,
            $id_kelas,
            $id_periode,
            $minggu,
            $tahun,
            $tanggal,
            $jilid,
            $halaman,
            $nilai,
            $desk,
            $catatan,
        ]);

        return $this->response->setStatusCode(201)->setJSON([
            'status'  => 'success',
            'message' => 'Penilaian Iqro berhasil disimpan',
        ]);
    }

    /**
     * GET /api/guru/penilaian-iqro/export-excel
     */
    public function exportIqroExcel(): ResponseInterface
    {
        $id_guru    = $this->getGuruId();
        $id_anak    = (int) ($this->request->getGet('id_anak') ?? 0);
        $id_periode = $this->request->getGet('id_periode') ? (int) $this->request->getGet('id_periode') : null;
        $bulan      = (int) ($this->request->getGet('bulan') ?? 0);
        $tahun      = (int) ($this->request->getGet('tahun') ?? 0);

        if ($id_anak <= 0) {
            return $this->response->setStatusCode(400)->setBody('ID anak tidak valid');
        }

        $anak = $this->checkStudentAccess($id_anak, $id_guru);
        if (! $anak) {
            return $this->response->setStatusCode(403)->setBody('Data tidak valid');
        }

        $guru     = $this->getCurrentGuru();
        $namaGuru = (string) ($guru['nama'] ?? 'Guru Kelas');

        $builder = $this->db->table('penilaian_iqro pi')
            ->select('pi.*, p.nama_periode')
            ->join('periode_penilaian p', 'pi.id_periode = p.id_periode', 'left')
            ->where('pi.id_anak', $id_anak);

        if ($id_periode !== null && $id_periode > 0) {
            $builder->where('pi.id_periode', $id_periode);
        } elseif ($bulan > 0 && $tahun > 0) {
            $builder->where('MONTH(pi.tanggal_nilai)', $bulan)->where('YEAR(pi.tanggal_nilai)', $tahun);
        }

        $rows = $builder->orderBy('pi.tanggal_nilai', 'ASC')->orderBy('pi.id_penilaian_iqro', 'ASC')->get()->getResultArray();
        $e    = static fn ($v): string => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');

        $bodyRows = [];
        foreach ($rows as $idx => $r) {
            $tgl = ! empty($r['tanggal_nilai']) ? date('d-m-Y', strtotime((string) $r['tanggal_nilai'])) : '-';
            $bodyRows[] = '<tr>'
                . '<td align="center">' . ($idx + 1) . '</td>'
                . '<td align="center">' . $e($tgl) . '</td>'
                . '<td>' . $e($r['nama_periode'] ?? '-') . '</td>'
                . '<td align="center">' . $e($r['jilid']) . '</td>'
                . '<td align="center">' . $e($r['halaman']) . '</td>'
                . '<td align="center"><b>' . $e($r['nilai']) . '</b></td>'
                . '<td>' . $e($r['deskripsi'] ?? '-') . '</td>'
                . '<td>' . $e($r['catatan_guru'] ?? '-') . '</td>'
                . '</tr>';
        }

        $periodeLabel = $this->resolveExportPeriodeLabel($id_periode, $bulan, $tahun);
        $safeNama     = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) ($anak['nama_anak'] ?? 'Anak'));
        $filename     = 'Rekap_Penilaian_IQRO_' . trim((string) $safeNama, '_') . '_' . date('Ymd') . '.xls';

        return $this->renderSpkStyleExcel(
            'REKAP PENILAIAN PEMBELAJARAN IQRO',
            $anak,
            $periodeLabel,
            $namaGuru,
            ['No', 'Tanggal', 'Periode', 'Jilid', 'Halaman', 'Nilai', 'Deskripsi', 'Catatan Guru'],
            $bodyRows,
            'Belum ada data penilaian IQRO pada periode yang dipilih.',
            $filename
        );
    }

    /**
     * GET /api/guru/penilaian-iqro/export-pdf
     */
    public function exportIqroPdf(): ResponseInterface
    {
        $id_guru    = $this->getGuruId();
        $id_anak    = (int) ($this->request->getGet('id_anak') ?? 0);
        $id_periode = $this->request->getGet('id_periode') ? (int) $this->request->getGet('id_periode') : null;
        $bulan      = (int) ($this->request->getGet('bulan') ?? 0);
        $tahun      = (int) ($this->request->getGet('tahun') ?? 0);

        if ($id_anak <= 0) {
            return $this->response->setStatusCode(400)->setBody('ID anak tidak valid');
        }

        $anak = $this->checkStudentAccess($id_anak, $id_guru);
        if (! $anak) {
            return $this->response->setStatusCode(403)->setBody('Data tidak valid');
        }

        $guru     = $this->getCurrentGuru();
        $namaGuru = (string) ($guru['nama'] ?? 'Guru Kelas');

        $builder = $this->db->table('penilaian_iqro pi')
            ->select('pi.*, p.nama_periode')
            ->join('periode_penilaian p', 'pi.id_periode = p.id_periode', 'left')
            ->where('pi.id_anak', $id_anak);

        if ($id_periode !== null && $id_periode > 0) {
            $builder->where('pi.id_periode', $id_periode);
        } elseif ($bulan > 0 && $tahun > 0) {
            $builder->where('MONTH(pi.tanggal_nilai)', $bulan)->where('YEAR(pi.tanggal_nilai)', $tahun);
        }

        $rows = $builder->orderBy('pi.tanggal_nilai', 'ASC')->orderBy('pi.id_penilaian_iqro', 'ASC')->get()->getResultArray();
        $e    = static fn ($v): string => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');

        $bodyRows = [];
        foreach ($rows as $idx => $r) {
            $tgl = ! empty($r['tanggal_nilai']) ? date('d-m-Y', strtotime((string) $r['tanggal_nilai'])) : '-';
            $bodyRows[] = '<tr>'
                . '<td class="text-center">' . ($idx + 1) . '</td>'
                . '<td class="text-center">' . $e($tgl) . '</td>'
                . '<td>' . $e($r['nama_periode'] ?? '-') . '</td>'
                . '<td class="text-center">Jilid ' . $e($r['jilid']) . '</td>'
                . '<td class="text-center">' . $e($r['halaman']) . '</td>'
                . '<td class="text-center fw-bold">' . $e($r['nilai']) . '</td>'
                . '<td>' . nl2br($e($r['deskripsi'] ?? '-')) . '</td>'
                . '<td>' . nl2br($e($r['catatan_guru'] ?? '-')) . '</td>'
                . '</tr>';
        }

        $periodeLabel = $this->resolveExportPeriodeLabel($id_periode, $bulan, $tahun);
        $safeNama     = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) ($anak['nama_anak'] ?? 'Anak'));
        $filename     = 'Rekap_Penilaian_IQRO_' . trim((string) $safeNama, '_') . '_' . date('Ymd') . '.pdf';

        return $this->renderSpkStylePdf(
            'REKAP PENILAIAN PEMBELAJARAN IQRO',
            'TKA PAUDQU Nurul Yaqin — Evaluasi Kelancaran Membaca IQRO (LANCAR / ULANGI)',
            $anak,
            $periodeLabel,
            $namaGuru,
            [
                ['label' => 'No', 'width' => '28px'],
                ['label' => 'Tanggal', 'width' => '70px'],
                ['label' => 'Periode', 'width' => '120px'],
                ['label' => 'Jilid', 'width' => '55px'],
                ['label' => 'Halaman', 'width' => '55px'],
                ['label' => 'Nilai', 'width' => '65px'],
                ['label' => 'Deskripsi'],
                ['label' => 'Catatan Guru'],
            ],
            $bodyRows,
            'Belum ada data penilaian IQRO pada periode yang dipilih.',
            $filename
        );
    }

    /**
     * GET /api/guru/penilaian-abacaga
     */
    public function penilaianAbacaga(): ResponseInterface
    {
        $id_guru       = $this->getGuruId();
        $id_anak_param = $this->request->getGet('id_anak');

        if ($id_anak_param === null || $id_anak_param === '') {
            $data_anak = $this->db->query("
                SELECT DISTINCT a.id_anak, a.nama_anak, a.nomor_induk, a.foto, k.id_kelas, k.nama_kelas
                FROM anak a
                JOIN kelas k ON a.id_kelas = k.id_kelas
                JOIN kelas_guru kg ON k.id_kelas = kg.id_kelas
                WHERE kg.id_guru = ? AND a.status = 'aktif'
                ORDER BY a.nama_anak ASC
            ", [$id_guru])->getResultArray();

            $data = [
                'mode'      => 1,
                'data_anak' => $data_anak,
                'anakList'  => $data_anak,
            ];

            return $this->response->setStatusCode(200)->setJSON(array_merge([
                'status' => 'success',
                'data'   => $data,
            ], $data));
        }

        $id_anak  = (int) $id_anak_param;
        $id_kelas = (int) ($this->request->getGet('id_kelas') ?? 0);

        $anak = $this->checkStudentAccess($id_anak, $id_guru);
        if (! $anak) {
            return $this->response->setStatusCode(403)->setJSON([
                'status'  => 'error',
                'message' => 'Akses tidak diizinkan.',
            ]);
        }
        if ($id_kelas <= 0) {
            $id_kelas = (int) $anak['id_kelas'];
        }

        $tanggal_hari_ini = date('Y-m-d');
        $cekHari          = $this->db->query('SELECT 1 FROM penilaian_abacaga WHERE id_anak = ? AND tanggal_nilai = ?', [$id_anak, $tanggal_hari_ini])->getRowArray();
        $sudahHariIni     = ! empty($cekHari);

        $data_riwayat = $this->db->query("
            SELECT pa.*, g.nama AS nama_guru, p.nama_periode, p.semester, p.tahun_ajaran AS tahun_ajaran_periode
            FROM penilaian_abacaga pa
            LEFT JOIN guru g ON pa.id_guru = g.id_guru
            LEFT JOIN periode_penilaian p ON pa.id_periode = p.id_periode
            WHERE pa.id_anak = ?
            ORDER BY pa.tanggal_nilai DESC, pa.id_penilaian_abacaga DESC
        ", [$id_anak])->getResultArray();

        $periodeList = $this->getPeriodeListForGuru();

        $data = [
            'mode'             => 2,
            'id_anak'          => $id_anak,
            'id_kelas'         => $id_kelas,
            'anak'             => $anak,
            'periode_list'     => $periodeList,
            'tanggal_hari_ini' => $tanggal_hari_ini,
            'today'            => $tanggal_hari_ini,
            'sudahHariIni'     => $sudahHariIni,
            'sudahAdaHariIni'  => $sudahHariIni,
            'data_riwayat'     => $data_riwayat,
            'riwayat'          => $data_riwayat,
        ];

        return $this->response->setStatusCode(200)->setJSON(array_merge([
            'status' => 'success',
            'data'   => $data,
        ], $data));
    }

    /**
     * POST /api/guru/penilaian-abacaga
     */
    public function storePenilaianAbacaga(): ResponseInterface
    {
        $id_guru    = $this->getGuruId();
        $input      = $this->getInput();
        $id_anak    = (int) ($input['id_anak'] ?? 0);
        $id_kelas   = (int) ($input['id_kelas'] ?? 0);
        $id_periode = ! empty($input['id_periode']) ? (int) $input['id_periode'] : null;
        $tanggal    = (string) (! empty($input['tanggal_nilai']) ? $input['tanggal_nilai'] : date('Y-m-d'));
        $jilid      = (string) ($input['jilid'] ?? '');
        $halaman    = (string) ($input['halaman'] ?? '');
        $nilai      = (string) ($input['nilai'] ?? '');
        $desk       = (string) ($input['deskripsi'] ?? '');
        $catatan    = (string) ($input['catatan'] ?? $input['catatan_guru'] ?? '');

        $minggu = (int) date('W', strtotime($tanggal));

        $anak = $this->checkStudentAccess($id_anak, $id_guru);
        if (! $anak) {
            return $this->response->setStatusCode(403)->setJSON([
                'status'  => 'error',
                'message' => 'Akses tidak sah.',
            ]);
        }
        if ($id_kelas <= 0) {
            $id_kelas = (int) $anak['id_kelas'];
        }
        if (! $id_periode) {
            $id_periode = $this->resolvePeriodeIdForDate($tanggal);
        }

        if ($id_periode) {
            $cek = $this->db->query(
                'SELECT 1 FROM penilaian_abacaga WHERE id_anak = ? AND tanggal_nilai = ? AND id_periode = ?',
                [$id_anak, $tanggal, $id_periode]
            )->getRowArray();
        } else {
            $cek = $this->db->query(
                'SELECT 1 FROM penilaian_abacaga WHERE id_anak = ? AND tanggal_nilai = ?',
                [$id_anak, $tanggal]
            )->getRowArray();
        }

        if ($cek) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'Nilai ABACAGA pada tanggal dan periode tersebut sudah diinput.',
            ]);
        }

        $this->db->query("
            INSERT INTO penilaian_abacaga
            (id_anak, id_guru, id_kelas, id_periode, minggu, tanggal_nilai,
             jilid, halaman, nilai, deskripsi, catatan_guru)
            VALUES (?,?,?,?,?,?,?,?,?,?,?)
        ", [
            $id_anak,
            $id_guru,
            $id_kelas,
            $id_periode,
            $minggu,
            $tanggal,
            $jilid,
            $halaman,
            $nilai,
            $desk,
            $catatan,
        ]);

        return $this->response->setStatusCode(201)->setJSON([
            'status'  => 'success',
            'message' => 'Penilaian Abacaga berhasil disimpan',
        ]);
    }

    /**
     * GET /api/guru/penilaian-abacaga/export-excel
     */
    public function exportAbacagaExcel(): ResponseInterface
    {
        $id_guru    = $this->getGuruId();
        $id_anak    = (int) ($this->request->getGet('id_anak') ?? 0);
        $id_periode = $this->request->getGet('id_periode') ? (int) $this->request->getGet('id_periode') : null;
        $bulan      = (int) ($this->request->getGet('bulan') ?? 0);
        $tahun      = (int) ($this->request->getGet('tahun') ?? 0);

        if ($id_anak <= 0) {
            return $this->response->setStatusCode(400)->setBody('ID anak tidak valid');
        }

        $anak = $this->checkStudentAccess($id_anak, $id_guru);
        if (! $anak) {
            return $this->response->setStatusCode(403)->setBody('Data tidak valid / bukan kelas Anda');
        }

        $guru     = $this->getCurrentGuru();
        $namaGuru = (string) ($guru['nama'] ?? 'Guru Kelas');

        $builder = $this->db->table('penilaian_abacaga pa')
            ->select('pa.*, p.nama_periode')
            ->join('periode_penilaian p', 'pa.id_periode = p.id_periode', 'left')
            ->where('pa.id_anak', $id_anak);

        if ($id_periode !== null && $id_periode > 0) {
            $builder->where('pa.id_periode', $id_periode);
        } elseif ($bulan > 0 && $tahun > 0) {
            $builder->where('MONTH(pa.tanggal_nilai)', $bulan)->where('YEAR(pa.tanggal_nilai)', $tahun);
        }

        $rows = $builder->orderBy('pa.tanggal_nilai', 'ASC')->orderBy('pa.id_penilaian_abacaga', 'ASC')->get()->getResultArray();
        $e    = static fn ($v): string => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');

        $bodyRows = [];
        foreach ($rows as $idx => $r) {
            $tgl = ! empty($r['tanggal_nilai']) ? date('d-m-Y', strtotime((string) $r['tanggal_nilai'])) : '-';
            $bodyRows[] = '<tr>'
                . '<td align="center">' . ($idx + 1) . '</td>'
                . '<td align="center">' . $e($tgl) . '</td>'
                . '<td>' . $e($r['nama_periode'] ?? '-') . '</td>'
                . '<td align="center">' . $e($r['jilid']) . '</td>'
                . '<td align="center">' . $e($r['halaman']) . '</td>'
                . '<td align="center"><b>' . $e($r['nilai']) . '</b></td>'
                . '<td>' . $e($r['deskripsi'] ?? '-') . '</td>'
                . '<td>' . $e($r['catatan_guru'] ?? '-') . '</td>'
                . '</tr>';
        }

        $periodeLabel = $this->resolveExportPeriodeLabel($id_periode, $bulan, $tahun);
        $safeNama     = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) ($anak['nama_anak'] ?? 'Anak'));
        $filename     = 'Rekap_Penilaian_ABACAGA_' . trim((string) $safeNama, '_') . '_' . date('Ymd') . '.xls';

        return $this->renderSpkStyleExcel(
            'REKAP PENILAIAN MEMBACA ABACAGA',
            $anak,
            $periodeLabel,
            $namaGuru,
            ['No', 'Tanggal', 'Periode', 'Jilid', 'Halaman', 'Nilai', 'Deskripsi', 'Catatan Guru'],
            $bodyRows,
            'Belum ada data penilaian ABACAGA pada periode yang dipilih.',
            $filename
        );
    }

    /**
     * GET /api/guru/penilaian-abacaga/export-pdf
     */
    public function exportAbacagaPdf(): ResponseInterface
    {
        $id_guru    = $this->getGuruId();
        $id_anak    = (int) ($this->request->getGet('id_anak') ?? 0);
        $id_periode = $this->request->getGet('id_periode') ? (int) $this->request->getGet('id_periode') : null;
        $bulan      = (int) ($this->request->getGet('bulan') ?? 0);
        $tahun      = (int) ($this->request->getGet('tahun') ?? 0);

        if ($id_anak <= 0) {
            return $this->response->setStatusCode(400)->setBody('ID anak tidak valid');
        }

        $anak = $this->checkStudentAccess($id_anak, $id_guru);
        if (! $anak) {
            return $this->response->setStatusCode(403)->setBody('Data tidak valid');
        }

        $guru     = $this->getCurrentGuru();
        $namaGuru = (string) ($guru['nama'] ?? 'Guru Kelas');

        $builder = $this->db->table('penilaian_abacaga pa')
            ->select('pa.*, p.nama_periode')
            ->join('periode_penilaian p', 'pa.id_periode = p.id_periode', 'left')
            ->where('pa.id_anak', $id_anak);

        if ($id_periode !== null && $id_periode > 0) {
            $builder->where('pa.id_periode', $id_periode);
        } elseif ($bulan > 0 && $tahun > 0) {
            $builder->where('MONTH(pa.tanggal_nilai)', $bulan)->where('YEAR(pa.tanggal_nilai)', $tahun);
        }

        $rows = $builder->orderBy('pa.tanggal_nilai', 'ASC')->orderBy('pa.id_penilaian_abacaga', 'ASC')->get()->getResultArray();
        $e    = static fn ($v): string => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');

        $bodyRows = [];
        foreach ($rows as $idx => $r) {
            $tgl = ! empty($r['tanggal_nilai']) ? date('d-m-Y', strtotime((string) $r['tanggal_nilai'])) : '-';
            $bodyRows[] = '<tr>'
                . '<td class="text-center">' . ($idx + 1) . '</td>'
                . '<td class="text-center">' . $e($tgl) . '</td>'
                . '<td>' . $e($r['nama_periode'] ?? '-') . '</td>'
                . '<td class="text-center">Jilid ' . $e($r['jilid']) . '</td>'
                . '<td class="text-center">' . $e($r['halaman']) . '</td>'
                . '<td class="text-center fw-bold">' . $e($r['nilai']) . '</td>'
                . '<td>' . nl2br($e($r['deskripsi'] ?? '-')) . '</td>'
                . '<td>' . nl2br($e($r['catatan_guru'] ?? '-')) . '</td>'
                . '</tr>';
        }

        $periodeLabel = $this->resolveExportPeriodeLabel($id_periode, $bulan, $tahun);
        $safeNama     = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) ($anak['nama_anak'] ?? 'Anak'));
        $filename     = 'Rekap_Penilaian_ABACAGA_' . trim((string) $safeNama, '_') . '_' . date('Ymd') . '.pdf';

        return $this->renderSpkStylePdf(
            'REKAP PENILAIAN MEMBACA ABACAGA',
            'TKA PAUDQU Nurul Yaqin — Evaluasi Kelancaran Membaca ABACAGA (LANCAR / ULANGI)',
            $anak,
            $periodeLabel,
            $namaGuru,
            [
                ['label' => 'No', 'width' => '28px'],
                ['label' => 'Tanggal', 'width' => '70px'],
                ['label' => 'Periode', 'width' => '120px'],
                ['label' => 'Jilid', 'width' => '55px'],
                ['label' => 'Halaman', 'width' => '55px'],
                ['label' => 'Nilai', 'width' => '65px'],
                ['label' => 'Deskripsi'],
                ['label' => 'Catatan Guru'],
            ],
            $bodyRows,
            'Belum ada data penilaian ABACAGA pada periode yang dipilih.',
            $filename
        );
    }

    // ─── PENILAIAN TAMBAHAN (OPSIONAL, MASUK KE SUMMARY & PENGAYAAN SPK SAW) ───

    private function resolvePeriodeIdForDate(string $tanggal): ?int
    {
        $row = $this->db->table('periode_penilaian')
            ->select('id_periode')
            ->where('tanggal_mulai <=', $tanggal)
            ->where('tanggal_selesai >=', $tanggal)
            ->orderBy('is_active', 'DESC')
            ->orderBy('id_periode', 'DESC')
            ->limit(1)
            ->get()
            ->getRowArray();

        if ($row) {
            return (int) $row['id_periode'];
        }

        $active = $this->db->table('periode_penilaian')
            ->select('id_periode')
            ->where('is_active', 1)
            ->orderBy('id_periode', 'DESC')
            ->limit(1)
            ->get()
            ->getRowArray();

        return $active ? (int) $active['id_periode'] : null;
    }

    /**
     * GET /api/guru/penilaian-tambahan
     */
    public function penilaianTambahan(): ResponseInterface
    {
        $id_guru = $this->getGuruId();
        $id_anak = (int) ($this->request->getGet('id_anak') ?? 0);

        if ($id_anak <= 0) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'ID anak wajib diisi.',
            ]);
        }

        $anak = $this->checkStudentAccess($id_anak, $id_guru);
        if (! $anak) {
            return $this->response->setStatusCode(403)->setJSON([
                'status'  => 'error',
                'message' => 'Anda tidak memiliki akses terhadap anak didik tersebut.',
            ]);
        }

        $aspekList = $this->db->table('ref_aspek_perkembangan')
            ->select('id_aspek, kode_aspek, nama_aspek, urutan')
            ->where('is_wajib', 1)
            ->where('is_active', 1)
            ->orderBy('urutan', 'ASC')
            ->orderBy('id_aspek', 'ASC')
            ->get()
            ->getResultArray();

        $periodeList = $this->db->table('periode_penilaian')
            ->select('id_periode, nama_periode, tahun_ajaran, semester, tanggal_mulai, tanggal_selesai, is_active')
            ->orderBy('is_active', 'DESC')
            ->orderBy('tanggal_mulai', 'DESC')
            ->get()
            ->getResultArray();

        $riwayat = [];
        if ($this->db->tableExists('penilaian_tambahan')) {
            $riwayat = $this->db->table('penilaian_tambahan pt')
                ->select('pt.*, r.nama_aspek, r.kode_aspek, p.nama_periode, g.nama AS nama_guru')
                ->join('ref_aspek_perkembangan r', 'pt.id_aspek = r.id_aspek', 'left')
                ->join('periode_penilaian p', 'pt.id_periode = p.id_periode', 'left')
                ->join('guru g', 'pt.id_guru = g.id_guru', 'left')
                ->where('pt.id_anak', $id_anak)
                ->orderBy('pt.tanggal_nilai', 'DESC')
                ->orderBy('pt.id_penilaian_tambahan', 'DESC')
                ->get()
                ->getResultArray();
        }

        $data = [
            'anak'         => $anak,
            'aspek_list'   => $aspekList,
            'periode_list' => $periodeList,
            'data_riwayat' => $riwayat,
            'riwayat'      => $riwayat,
        ];

        return $this->response->setStatusCode(200)->setJSON(array_merge([
            'status' => 'success',
            'data'   => $data,
        ], $data));
    }

    /**
     * POST /api/guru/penilaian-tambahan
     */
    public function storePenilaianTambahan(): ResponseInterface
    {
        $id_guru       = $this->getGuruId();
        $input         = $this->getInput();
        $id_anak       = (int) ($input['id_anak'] ?? 0);
        $id_kelas      = (int) ($input['id_kelas'] ?? 0);
        $id_aspek      = (int) ($input['id_aspek'] ?? 0);
        $id_periode    = ! empty($input['id_periode']) ? (int) $input['id_periode'] : null;
        $tanggal       = trim((string) (! empty($input['tanggal_nilai']) ? $input['tanggal_nilai'] : date('Y-m-d')));
        $namaPenilaian = trim((string) ($input['nama_penilaian'] ?? ''));
        $rawNilai      = trim((string) ($input['nilai'] ?? ''));
        $catatan       = trim((string) ($input['catatan_guru'] ?? $input['catatan'] ?? ''));

        $anak = $this->checkStudentAccess($id_anak, $id_guru);
        if (! $anak) {
            return $this->response->setStatusCode(403)->setJSON([
                'status'  => 'error',
                'message' => 'Akses tidak sah.',
            ]);
        }

        if ($namaPenilaian === '' || mb_strlen($namaPenilaian) < 2) {
            return $this->response->setStatusCode(422)->setJSON([
                'status'  => 'error',
                'message' => 'Nama penilaian tambahan wajib diisi (misal: Hafalan Surat Pendek, Kedisiplinan, Kemandirian).',
            ]);
        }

        if ($id_aspek <= 0) {
            return $this->response->setStatusCode(422)->setJSON([
                'status'  => 'error',
                'message' => 'Aspek perkembangan sasaran wajib dipilih.',
            ]);
        }

        $aspekExists = $this->db->table('ref_aspek_perkembangan')
            ->where('id_aspek', $id_aspek)
            ->where('is_active', 1)
            ->countAllResults() > 0;
        if (! $aspekExists) {
            return $this->response->setStatusCode(422)->setJSON([
                'status'  => 'error',
                'message' => 'Aspek perkembangan yang dipilih tidak valid.',
            ]);
        }

        if (! preg_match('/^[0-9]+$/', $rawNilai) || (int) $rawNilai < 1 || (int) $rawNilai > 100) {
            return $this->response->setStatusCode(422)->setJSON([
                'status'  => 'error',
                'message' => 'Nilai penilaian tambahan wajib berupa bilangan bulat antara 1 sampai 100.',
            ]);
        }

        if ($id_kelas <= 0) {
            $id_kelas = (int) $anak['id_kelas'];
        }
        if (! $id_periode) {
            $id_periode = $this->resolvePeriodeIdForDate($tanggal);
        }

        $nowSql = date('Y-m-d H:i:s');
        $this->db->table('penilaian_tambahan')->insert([
            'id_anak'        => $id_anak,
            'id_kelas'       => $id_kelas,
            'id_guru'        => $id_guru,
            'id_periode'     => $id_periode,
            'id_aspek'       => $id_aspek,
            'tanggal_nilai'  => $tanggal,
            'nama_penilaian' => mb_substr($namaPenilaian, 0, 150),
            'nilai'          => (int) $rawNilai,
            'catatan_guru'   => $catatan !== '' ? $catatan : null,
            'created_at'     => $nowSql,
            'updated_at'     => $nowSql,
        ]);

        return $this->response->setStatusCode(201)->setJSON([
            'status'                => 'success',
            'message'               => 'Penilaian tambahan berhasil disimpan.',
            'id_penilaian_tambahan' => (int) $this->db->insertID(),
        ]);
    }

    /**
     * DELETE /api/guru/penilaian-tambahan/(:num)
     */
    public function deletePenilaianTambahan($id = null): ResponseInterface
    {
        $id_guru = $this->getGuruId();
        $idRow   = (int) $id;
        if ($idRow <= 0) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'ID penilaian tambahan tidak valid.',
            ]);
        }

        $row = $this->db->table('penilaian_tambahan')->where('id_penilaian_tambahan', $idRow)->get()->getRowArray();
        if (! $row) {
            return $this->response->setStatusCode(404)->setJSON([
                'status'  => 'error',
                'message' => 'Data penilaian tambahan tidak ditemukan.',
            ]);
        }

        if (! $this->checkStudentAccess((int) $row['id_anak'], $id_guru)) {
            return $this->response->setStatusCode(403)->setJSON([
                'status'  => 'error',
                'message' => 'Anda tidak memiliki akses menghapus penilaian anak di luar kelas Anda.',
            ]);
        }

        $this->db->table('penilaian_tambahan')->where('id_penilaian_tambahan', $idRow)->delete();

        return $this->response->setStatusCode(200)->setJSON([
            'status'  => 'success',
            'message' => 'Penilaian tambahan berhasil dihapus.',
        ]);
    }

    /**
     * GET /api/guru/penilaian-tambahan/export-excel
     */
    public function exportTambahanExcel(): ResponseInterface
    {
        $id_guru    = $this->getGuruId();
        $id_anak    = (int) ($this->request->getGet('id_anak') ?? 0);
        $id_periode = $this->request->getGet('id_periode') ? (int) $this->request->getGet('id_periode') : null;
        $bulan      = (int) ($this->request->getGet('bulan') ?? 0);
        $tahun      = (int) ($this->request->getGet('tahun') ?? 0);

        $anak = $this->checkStudentAccess($id_anak, $id_guru);
        if (! $anak) {
            return $this->response->setStatusCode(403)->setBody('Data tidak valid');
        }

        $guru     = $this->getCurrentGuru();
        $namaGuru = (string) ($guru['nama'] ?? 'Guru Kelas');

        $builder = $this->db->table('penilaian_tambahan pt')
            ->select('pt.*, r.nama_aspek, p.nama_periode')
            ->join('ref_aspek_perkembangan r', 'pt.id_aspek = r.id_aspek', 'left')
            ->join('periode_penilaian p', 'pt.id_periode = p.id_periode', 'left')
            ->where('pt.id_anak', $id_anak);

        if ($id_periode !== null && $id_periode > 0) {
            $builder->where('pt.id_periode', $id_periode);
        } elseif ($bulan > 0 && $tahun > 0) {
            $builder->where('MONTH(pt.tanggal_nilai)', $bulan)->where('YEAR(pt.tanggal_nilai)', $tahun);
        }

        $rows = $builder->orderBy('pt.tanggal_nilai', 'ASC')->orderBy('pt.id_penilaian_tambahan', 'ASC')->get()->getResultArray();
        $e    = static fn ($v): string => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');

        $bodyRows = [];
        foreach ($rows as $i => $r) {
            $tgl = ! empty($r['tanggal_nilai']) ? date('d-m-Y', strtotime((string) $r['tanggal_nilai'])) : '-';
            $bodyRows[] = '<tr>'
                . '<td align="center">' . ($i + 1) . '</td>'
                . '<td align="center">' . $e($tgl) . '</td>'
                . '<td>' . $e($r['nama_periode'] ?? '-') . '</td>'
                . '<td>' . $e($r['nama_penilaian']) . '</td>'
                . '<td>' . $e($r['nama_aspek'] ?? '-') . '</td>'
                . '<td align="center"><b>' . (int) $r['nilai'] . '</b></td>'
                . '<td>' . $e($r['catatan_guru'] ?? '-') . '</td>'
                . '</tr>';
        }

        $periodeLabel = $this->resolveExportPeriodeLabel($id_periode, $bulan, $tahun);
        $safeNama     = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) ($anak['nama_anak'] ?? 'Anak'));
        $filename     = 'Rekap_Penilaian_Tambahan_' . trim((string) $safeNama, '_') . '_' . date('Ymd') . '.xls';

        return $this->renderSpkStyleExcel(
            'REKAP PENILAIAN TAMBAHAN ANAK',
            $anak,
            $periodeLabel,
            $namaGuru,
            ['No', 'Tanggal', 'Periode', 'Nama Penilaian', 'Aspek Perkembangan', 'Nilai (1–100)', 'Catatan Guru'],
            $bodyRows,
            'Belum ada data penilaian tambahan pada periode yang dipilih.',
            $filename
        );
    }

    /**
     * GET /api/guru/penilaian-tambahan/export-pdf
     */
    public function exportTambahanPdf(): ResponseInterface
    {
        $id_guru    = $this->getGuruId();
        $id_anak    = (int) ($this->request->getGet('id_anak') ?? 0);
        $id_periode = $this->request->getGet('id_periode') ? (int) $this->request->getGet('id_periode') : null;
        $bulan      = (int) ($this->request->getGet('bulan') ?? 0);
        $tahun      = (int) ($this->request->getGet('tahun') ?? 0);

        $anak = $this->checkStudentAccess($id_anak, $id_guru);
        if (! $anak) {
            return $this->response->setStatusCode(403)->setBody('Data tidak valid');
        }

        $guru     = $this->getCurrentGuru();
        $namaGuru = (string) ($guru['nama'] ?? 'Guru Kelas');

        $builder = $this->db->table('penilaian_tambahan pt')
            ->select('pt.*, r.nama_aspek, p.nama_periode')
            ->join('ref_aspek_perkembangan r', 'pt.id_aspek = r.id_aspek', 'left')
            ->join('periode_penilaian p', 'pt.id_periode = p.id_periode', 'left')
            ->where('pt.id_anak', $id_anak);

        if ($id_periode !== null && $id_periode > 0) {
            $builder->where('pt.id_periode', $id_periode);
        } elseif ($bulan > 0 && $tahun > 0) {
            $builder->where('MONTH(pt.tanggal_nilai)', $bulan)->where('YEAR(pt.tanggal_nilai)', $tahun);
        }

        $rows = $builder->orderBy('pt.tanggal_nilai', 'ASC')->orderBy('pt.id_penilaian_tambahan', 'ASC')->get()->getResultArray();
        $e    = static fn ($v): string => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');

        $bodyRows = [];
        foreach ($rows as $i => $r) {
            $tgl = ! empty($r['tanggal_nilai']) ? date('d-m-Y', strtotime((string) $r['tanggal_nilai'])) : '-';
            $bodyRows[] = '<tr>'
                . '<td class="text-center">' . ($i + 1) . '</td>'
                . '<td class="text-center">' . $e($tgl) . '</td>'
                . '<td>' . $e($r['nama_periode'] ?? '-') . '</td>'
                . '<td>' . $e($r['nama_penilaian']) . '</td>'
                . '<td>' . $e($r['nama_aspek'] ?? '-') . '</td>'
                . '<td class="text-center fw-bold">' . (int) $r['nilai'] . '</td>'
                . '<td>' . nl2br($e($r['catatan_guru'] ?? '-')) . '</td>'
                . '</tr>';
        }

        $periodeLabel = $this->resolveExportPeriodeLabel($id_periode, $bulan, $tahun);
        $safeNama     = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) ($anak['nama_anak'] ?? 'Anak'));
        $filename     = 'Rekap_Penilaian_Tambahan_' . trim((string) $safeNama, '_') . '_' . date('Ymd') . '.pdf';

        return $this->renderSpkStylePdf(
            'REKAP PENILAIAN TAMBAHAN ANAK',
            'TKA PAUDQU Nurul Yaqin — Skala Skor Penilaian 1–100',
            $anak,
            $periodeLabel,
            $namaGuru,
            [
                ['label' => 'No', 'width' => '28px'],
                ['label' => 'Tanggal', 'width' => '70px'],
                ['label' => 'Periode', 'width' => '120px'],
                ['label' => 'Nama Penilaian', 'width' => '160px'],
                ['label' => 'Aspek Perkembangan', 'width' => '120px'],
                ['label' => 'Nilai (1–100)', 'width' => '68px'],
                ['label' => 'Catatan Guru'],
            ],
            $bodyRows,
            'Belum ada data penilaian tambahan pada periode yang dipilih.',
            $filename
        );
    }

    // ─── LAPORAN GURU ────────────────────────────────────────────────────────

    /**
     * GET /api/guru/laporan
     */
    public function laporanIndex(): ResponseInterface
    {
        $id_guru  = $this->getGuruId();
        $tahunGet = $this->request->getGet('tahun');
        $tahun    = ($tahunGet !== null) ? trim((string) $tahunGet) : '';

        $tahunList = $this->db->query("
            SELECT DISTINCT YEAR(tanggal_laporan) AS tahun
            FROM laporan
            WHERE id_guru = ?
            ORDER BY tahun DESC
        ", [$id_guru])->getResultArray();

        if ($tahun === '' || strtolower($tahun) === 'semua') {
            $laporan = $this->db->query("
                SELECT l.*, k.nama_kelas, a.nama_anak
                FROM laporan l
                LEFT JOIN kelas k ON l.id_kelas = k.id_kelas
                LEFT JOIN anak a ON l.id_anak = a.id_anak
                WHERE l.id_guru = ?
                ORDER BY l.tanggal_laporan DESC
            ", [$id_guru])->getResultArray();
        } else {
            $laporan = $this->db->query("
                SELECT l.*, k.nama_kelas, a.nama_anak
                FROM laporan l
                LEFT JOIN kelas k ON l.id_kelas = k.id_kelas
                LEFT JOIN anak a ON l.id_anak = a.id_anak
                WHERE l.id_guru = ? AND YEAR(l.tanggal_laporan) = ?
                ORDER BY l.tanggal_laporan DESC
            ", [$id_guru, $tahun])->getResultArray();
        }

        foreach ($laporan as &$row) {
            $row['file_url'] = ! empty($row['file_laporan'])
                ? base_url('assets/uploads/laporan/' . $row['file_laporan'])
                : '';
        }
        unset($row);

        $kelasList = $this->db->query("
            SELECT DISTINCT k.*
            FROM kelas k
            JOIN kelas_guru kg ON k.id_kelas = kg.id_kelas
            WHERE kg.id_guru = ?
            ORDER BY k.nama_kelas ASC
        ", [$id_guru])->getResultArray();

        $anakList = $this->db->query("
            SELECT DISTINCT a.id_anak, a.nama_anak, a.id_kelas, k.nama_kelas
            FROM anak a
            JOIN kelas k ON a.id_kelas = k.id_kelas
            JOIN kelas_guru kg ON k.id_kelas = kg.id_kelas
            WHERE kg.id_guru = ?
            ORDER BY a.nama_anak ASC
        ", [$id_guru])->getResultArray();

        $data = [
            'laporanList'  => $laporan,
            'laporan'      => $laporan,
            'tahunList'    => $tahunList,
            'tahun_list'   => $tahunList,
            'kelasList'    => $kelasList,
            'kelas_list'   => $kelasList,
            'anakList'     => $anakList,
            'anak_list'    => $anakList,
            'totalLaporan' => count($laporan),
            'tahun'        => $tahun,
        ];

        return $this->response->setStatusCode(200)->setJSON(array_merge([
            'status' => 'success',
            'data'   => $data,
        ], $data));
    }

    /**
     * POST /api/guru/laporan
     */
    public function laporanStore(): ResponseInterface
    {
        $id_guru  = $this->getGuruId();
        $input    = $this->getInput();
        $id_kelas = (int) ($input['id_kelas'] ?? 0);
        $id_anak  = (int) ($input['id_anak'] ?? 0);
        $tanggal  = trim((string) ($input['tanggal_laporan'] ?? date('Y-m-d')));

        if ($id_kelas <= 0 || $id_anak <= 0 || $tanggal === '') {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'Semua data wajib diisi',
            ]);
        }

        $today = date('Y-m-d');
        if ($tanggal > $today) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'Tanggal laporan tidak boleh lebih dari hari ini',
            ]);
        }

        $file = $this->request->getFile('file_laporan') ?? $this->request->getFile('file');
        if (! $file || ! $file->isValid()) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'File laporan wajib diupload',
            ]);
        }

        $allowed = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png'];
        $ext     = strtolower($file->getClientExtension());

        if (! in_array($ext, $allowed, true)) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'Format file tidak diizinkan',
            ]);
        }

        if ($file->getSize() > 10 * 1024 * 1024) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'Ukuran file maksimal 10MB',
            ]);
        }

        $filename     = time() . '_' . basename($file->getClientName());
        $publicFolder = FCPATH . 'assets/uploads/laporan/';
        $rootFolder   = ROOTPATH . 'assets/uploads/laporan/';

        if (! is_dir($publicFolder)) {
            mkdir($publicFolder, 0777, true);
        }

        $file->move($publicFolder, $filename);

        if (realpath($publicFolder) !== realpath($rootFolder)) {
            if (! is_dir($rootFolder)) {
                mkdir($rootFolder, 0777, true);
            }
            @copy($publicFolder . $filename, $rootFolder . $filename);
        }

        $this->db->query("
            INSERT INTO laporan (id_guru, id_kelas, id_anak, tanggal_laporan, file_laporan)
            VALUES (?, ?, ?, ?, ?)
        ", [$id_guru, $id_kelas, $id_anak, $tanggal, $filename]);

        return $this->response->setStatusCode(201)->setJSON([
            'status'     => 'success',
            'message'    => 'Laporan berhasil diupload',
            'id_laporan' => (int) $this->db->insertID(),
        ]);
    }

    /**
     * DELETE /api/guru/laporan/(:num)
     */
    public function laporanDelete($id = null): ResponseInterface
    {
        $id_guru = $this->getGuruId();
        $id      = (int) ($id ?: $this->request->getGet('id'));

        $data = $this->db->query('SELECT file_laporan FROM laporan WHERE id_laporan = ? AND id_guru = ?', [$id, $id_guru])->getRowArray();
        if (! $data) {
            return $this->response->setStatusCode(403)->setJSON([
                'status'  => 'error',
                'message' => 'Akses ditolak atau laporan tidak ditemukan!',
            ]);
        }

        if (! empty($data['file_laporan'])) {
            $p1 = FCPATH . 'assets/uploads/laporan/' . $data['file_laporan'];
            $p2 = ROOTPATH . 'assets/uploads/laporan/' . $data['file_laporan'];
            if (is_file($p1)) {
                @unlink($p1);
            }
            if (is_file($p2)) {
                @unlink($p2);
            }
        }

        $this->db->query('DELETE FROM laporan WHERE id_laporan = ? AND id_guru = ?', [$id, $id_guru]);

        return $this->response->setStatusCode(200)->setJSON([
            'status'  => 'success',
            'message' => 'Laporan berhasil dihapus',
        ]);
    }

    // ─── PENGATURAN GURU ─────────────────────────────────────────────────────

    /**
     * GET /api/guru/pengaturan
     */
    public function pengaturanShow(): ResponseInterface
    {
        $guru = $this->getCurrentGuru();
        unset($guru['password']);

        return $this->response->setStatusCode(200)->setJSON([
            'status' => 'success',
            'data'   => $guru,
            'user'   => $guru,
            'guru'   => $guru,
        ]);
    }

    /**
     * POST /api/guru/pengaturan
     */
    public function pengaturanUpdate(): ResponseInterface
    {
        $id_guru = $this->getGuruId();
        $guru    = $this->db->query('SELECT * FROM guru WHERE id_guru = ?', [$id_guru])->getRowArray();

        if (! $guru) {
            return $this->response->setStatusCode(404)->setJSON([
                'status'  => 'error',
                'message' => 'Data guru tidak ditemukan',
            ]);
        }

        $input = $this->getInput();
        $aksi  = (string) ($input['aksi'] ?? '');

        if ($aksi === 'foto') {
            $file = $this->request->getFile('foto');
            if (! $file || ! $file->isValid()) {
                return $this->response->setStatusCode(400)->setJSON([
                    'status'  => 'error',
                    'message' => 'File foto tidak valid',
                ]);
            }

            $allowed = ['jpg', 'jpeg', 'png'];
            $ext     = strtolower($file->getClientExtension());

            if (! in_array($ext, $allowed, true)) {
                return $this->response->setStatusCode(400)->setJSON([
                    'status'  => 'error',
                    'message' => 'Format foto harus JPG, JPEG, atau PNG',
                ]);
            }

            if ($file->getSize() > 2 * 1024 * 1024) {
                return $this->response->setStatusCode(400)->setJSON([
                    'status'  => 'error',
                    'message' => 'Ukuran foto maksimal 2MB',
                ]);
            }

            $newName      = 'guru_' . time() . '.' . $ext;
            $publicFolder = FCPATH . 'assets/img/';
            $rootFolder   = ROOTPATH . 'assets/img/';

            if (! is_dir($publicFolder)) {
                mkdir($publicFolder, 0777, true);
            }

            if (! $file->move($publicFolder, $newName)) {
                return $this->response->setStatusCode(500)->setJSON([
                    'status'  => 'error',
                    'message' => 'Gagal upload foto',
                ]);
            }

            if (realpath($publicFolder) !== realpath($rootFolder)) {
                if (! is_dir($rootFolder)) {
                    mkdir($rootFolder, 0777, true);
                }
                @copy($publicFolder . $newName, $rootFolder . $newName);
            }

            if (! empty($guru['foto']) && $guru['foto'] !== 'default-avatar.jpg') {
                if (is_file($publicFolder . $guru['foto'])) {
                    @unlink($publicFolder . $guru['foto']);
                }
                if (is_file($rootFolder . $guru['foto'])) {
                    @unlink($rootFolder . $guru['foto']);
                }
            }

            $this->db->query('UPDATE guru SET foto = ? WHERE id_guru = ?', [$newName, $id_guru]);
            try {
                session()->set('user_foto', $newName);
            } catch (\Throwable $e) {
            }

            return $this->response->setStatusCode(200)->setJSON([
                'status'   => 'success',
                'message'  => 'Foto profil berhasil diperbarui',
                'foto'     => $newName,
                'foto_url' => base_url('assets/img/' . $newName),
            ]);
        }

        if ($aksi === 'akun') {
            $nama     = trim((string) ($input['nama'] ?? $guru['nama'] ?? ''));
            $username = trim((string) ($input['username'] ?? $guru['username'] ?? ''));
            $no_hp    = trim((string) ($input['no_hp'] ?? $input['email'] ?? $guru['no_hp'] ?? ''));

            if ($nama === '' || $username === '') {
                return $this->response->setStatusCode(400)->setJSON([
                    'status'  => 'error',
                    'message' => 'Nama dan Username wajib diisi',
                ]);
            }

            $cek = $this->db->query('SELECT id_guru FROM guru WHERE username = ? AND id_guru != ?', [$username, $id_guru])->getRowArray();
            if ($cek) {
                return $this->response->setStatusCode(400)->setJSON([
                    'status'  => 'error',
                    'message' => 'Username sudah digunakan',
                ]);
            }

            $this->db->query('UPDATE guru SET nama = ?, username = ?, no_hp = ? WHERE id_guru = ?', [$nama, $username, $no_hp, $id_guru]);

            try {
                session()->set([
                    'user_nama' => $nama,
                    'username'  => $username,
                ]);
            } catch (\Throwable $e) {
            }

            return $this->response->setStatusCode(200)->setJSON([
                'status'  => 'success',
                'message' => 'Informasi akun berhasil diperbarui',
            ]);
        }

        if ($aksi === 'password') {
            $old = (string) ($input['old'] ?? $input['old_password'] ?? $input['password_lama'] ?? '');
            $new = (string) ($input['new'] ?? $input['new_password'] ?? $input['password_baru'] ?? '');

            if ($old === '' || $new === '') {
                return $this->response->setStatusCode(400)->setJSON([
                    'status'  => 'error',
                    'message' => 'Password lama dan baru wajib diisi',
                ]);
            }

            if (strlen($new) < 6) {
                return $this->response->setStatusCode(400)->setJSON([
                    'status'  => 'error',
                    'message' => 'Password baru minimal 6 karakter',
                ]);
            }

            $storedPass = (string) ($guru['password'] ?? '');
            if (! password_verify($old, $storedPass) && $old !== $storedPass) {
                return $this->response->setStatusCode(400)->setJSON([
                    'status'  => 'error',
                    'message' => 'Password lama salah',
                ]);
            }

            $new_password = password_hash($new, PASSWORD_DEFAULT);
            $this->db->query('UPDATE guru SET password = ? WHERE id_guru = ?', [$new_password, $id_guru]);

            return $this->response->setStatusCode(200)->setJSON([
                'status'  => 'success',
                'message' => 'Password berhasil diubah',
            ]);
        }

        return $this->response->setStatusCode(400)->setJSON([
            'status'  => 'error',
            'message' => 'Aksi pengaturan tidak valid',
        ]);
    }
}
