<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Filters\ApiAuthFilter;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\ResponseInterface;

class OrangtuaApiController extends BaseController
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

    private function getAnakAndOrtu(): array
    {
        $curr    = ApiAuthFilter::$currentUser ?? [];
        $id_anak = (int) ($curr['id_anak'] ?? $curr['id'] ?? session('id_anak') ?? session('user_id') ?? 0);
        $id_ortu = (int) ($curr['id_ortu'] ?? session('id_ortu') ?? 0);

        $builderAnak = $this->db->table('anak a')
            ->select('a.*, k.nama_kelas, o.nama_ortu, o.no_hp, o.alamat')
            ->join('kelas k', 'a.id_kelas = k.id_kelas', 'left')
            ->join('orang_tua o', 'a.id_ortu = o.id_ortu', 'left')
            ->where('a.id_anak', $id_anak);

        if ($id_ortu > 0) {
            $builderAnak->where('a.id_ortu', $id_ortu);
        }

        $anak = $builderAnak->get()->getRowArray();

        if (! $anak) {
            $anak = $this->db->table('anak a')
                ->select('a.*, k.nama_kelas, o.nama_ortu, o.no_hp, o.alamat')
                ->join('kelas k', 'a.id_kelas = k.id_kelas', 'left')
                ->join('orang_tua o', 'a.id_ortu = o.id_ortu', 'left')
                ->where('a.id_anak', $id_anak)
                ->get()
                ->getRowArray() ?? [];
        }

        if ($anak) {
            unset($anak['password']);
            $foto             = ! empty($anak['foto']) ? $anak['foto'] : 'default-avatar.jpg';
            $anak['foto']     = $foto;
            $anak['foto_url'] = $foto === 'default-avatar.jpg'
                ? base_url('assets/img/default-avatar.jpg')
                : base_url('assets/img/anak/' . $foto);
            if ($id_ortu === 0 && ! empty($anak['id_ortu'])) {
                $id_ortu = (int) $anak['id_ortu'];
            }
        }

        $orangtua = $id_ortu > 0
            ? ($this->db->table('orang_tua')->where('id_ortu', $id_ortu)->get()->getRowArray() ?? [])
            : [];

        return [
            'id_anak'   => (int) ($anak['id_anak'] ?? $id_anak),
            'id_ortu'   => $id_ortu,
            'orangtua'  => $orangtua,
            'nama_ortu' => $orangtua['nama_ortu'] ?? $anak['nama_ortu'] ?? 'Orang Tua',
            'anak'      => $anak,
        ];
    }

    /**
     * GET /api/orangtua/dashboard
     */
    public function dashboard(): ResponseInterface
    {
        $base     = $this->getAnakAndOrtu();
        $anak     = $base['anak'];
        $orangtua = $base['orangtua'];
        $id_kelas = (int) ($anak['id_kelas'] ?? 0);

        $tugas = $this->db->query("
            SELECT tugas.*, guru.nama AS nama_guru
            FROM tugas
            INNER JOIN guru ON tugas.id_guru = guru.id_guru
            WHERE tugas.id_kelas = ?
              AND tugas.deadline >= NOW()
            ORDER BY tugas.deadline ASC
        ", [$id_kelas])->getResultArray();

        $totalTugas = (int) ($this->db->query("
            SELECT COUNT(*) AS jml
            FROM tugas
            WHERE id_kelas = ?
              AND deadline >= NOW()
        ", [$id_kelas])->getRowArray()['jml'] ?? 0);

        $tugas_berlangsung = (int) ($this->db->query("
            SELECT COUNT(*) AS jml
            FROM tugas
            WHERE id_kelas = ?
              AND status = 'sedang berlangsung'
              AND deadline >= NOW()
        ", [$id_kelas])->getRowArray()['jml'] ?? 0);

        $tugas_mendekati = (int) ($this->db->query("
            SELECT COUNT(*) AS jml
            FROM tugas
            WHERE id_kelas = ?
              AND status = 'sedang berlangsung'
              AND deadline BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 2 DAY)
        ", [$id_kelas])->getRowArray()['jml'] ?? 0);

        $data = [
            'anak'              => $anak,
            'orangtua'          => $orangtua,
            'id_kelas'          => $id_kelas,
            'totalTugas'        => $totalTugas,
            'tugas_berlangsung' => $tugas_berlangsung,
            'tugas_mendekati'   => $tugas_mendekati,
            'tugasList'         => $tugas,
            'tugas'             => $tugas,
        ];

        return $this->response->setStatusCode(200)->setJSON(array_merge([
            'status' => 'success',
            'data'   => $data,
        ], $data));
    }

    /**
     * GET /api/orangtua/nilai
     */
    public function nilaiIndex(): ResponseInterface
    {
        $base    = $this->getAnakAndOrtu();
        $id_anak = $base['id_anak'];

        $total_umum    = (int) ($this->db->query('SELECT COUNT(*) AS total FROM penilaian_umum WHERE id_anak = ?', [$id_anak])->getRowArray()['total'] ?? 0);
        $total_iqro    = (int) ($this->db->query('SELECT COUNT(*) AS total FROM penilaian_iqro WHERE id_anak = ?', [$id_anak])->getRowArray()['total'] ?? 0);
        $total_abacaga = (int) ($this->db->query('SELECT COUNT(*) AS total FROM penilaian_abacaga WHERE id_anak = ?', [$id_anak])->getRowArray()['total'] ?? 0);

        $terakhir_umum    = $this->db->query('SELECT MAX(tanggal_nilai) AS last_date FROM penilaian_umum WHERE id_anak = ?', [$id_anak])->getRowArray()['last_date'] ?? '-';
        $terakhir_iqro    = $this->db->query('SELECT MAX(tanggal_nilai) AS last_date FROM penilaian_iqro WHERE id_anak = ?', [$id_anak])->getRowArray()['last_date'] ?? '-';
        $terakhir_abacaga = $this->db->query('SELECT MAX(tanggal_nilai) AS last_date FROM penilaian_abacaga WHERE id_anak = ?', [$id_anak])->getRowArray()['last_date'] ?? '-';

        $total_semua = $total_umum + $total_iqro + $total_abacaga;

        $data = [
            'anak'             => $base['anak'],
            'orangtua'         => $base['orangtua'],
            'total_umum'       => $total_umum,
            'total_iqro'       => $total_iqro,
            'total_abacaga'    => $total_abacaga,
            'total_semua'      => $total_semua,
            'terakhir_umum'    => $terakhir_umum ?: '-',
            'terakhir_iqro'    => $terakhir_iqro ?: '-',
            'terakhir_abacaga' => $terakhir_abacaga ?: '-',
            'last_umum'        => $terakhir_umum ?: '-',
            'last_iqro'        => $terakhir_iqro ?: '-',
            'last_abacaga'     => $terakhir_abacaga ?: '-',
        ];

        return $this->response->setStatusCode(200)->setJSON(array_merge([
            'status' => 'success',
            'data'   => $data,
        ], $data));
    }

    /**
     * GET /api/orangtua/nilai-umum
     */
    public function nilaiUmum(): ResponseInterface
    {
        $base    = $this->getAnakAndOrtu();
        $id_anak = $base['id_anak'];

        $penilaian = $this->db->query("
            SELECT pu.*, g.nama AS nama_guru
            FROM penilaian_umum pu
            LEFT JOIN guru g ON pu.id_guru = g.id_guru
            WHERE pu.id_anak = ?
            ORDER BY pu.tanggal_nilai DESC
        ", [$id_anak])->getResultArray();

        $opsi_nilai = [
            'BSB' => 'Berkembang Sangat Baik',
            'BSH' => 'Berkembang Sesuai Harapan',
            'MM'  => 'Mulai Muncul',
            'BM'  => 'Belum Muncul',
        ];

        $data = [
            'anak'        => $base['anak'],
            'orangtua'    => $base['orangtua'],
            'riwayat'     => $penilaian,
            'penilaian'   => $penilaian,
            'total_nilai' => count($penilaian),
            'opsi_nilai'  => $opsi_nilai,
        ];

        return $this->response->setStatusCode(200)->setJSON(array_merge([
            'status' => 'success',
            'data'   => $data,
        ], $data));
    }

    /**
     * GET /api/orangtua/nilai-iqro
     */
    public function nilaiIqro(): ResponseInterface
    {
        $base    = $this->getAnakAndOrtu();
        $id_anak = $base['id_anak'];

        $penilaian = $this->db->query("
            SELECT pi.*, g.nama AS nama_guru
            FROM penilaian_iqro pi
            LEFT JOIN guru g ON pi.id_guru = g.id_guru
            WHERE pi.id_anak = ?
            ORDER BY pi.tanggal_nilai DESC
        ", [$id_anak])->getResultArray();

        $progressRow = $this->db->query("
            SELECT jilid, COUNT(*) AS total
            FROM penilaian_iqro
            WHERE id_anak = ? AND nilai = 'LANCAR'
            GROUP BY jilid
            ORDER BY jilid DESC
            LIMIT 1
        ", [$id_anak])->getRowArray();

        $last_jilid = $progressRow ? $progressRow['jilid'] : 'Belum ada';

        $data = [
            'anak'           => $base['anak'],
            'orangtua'       => $base['orangtua'],
            'jilid_terakhir' => $last_jilid,
            'last_jilid'     => $last_jilid,
            'riwayat'        => $penilaian,
            'penilaian'      => $penilaian,
            'total_nilai'    => count($penilaian),
        ];

        return $this->response->setStatusCode(200)->setJSON(array_merge([
            'status' => 'success',
            'data'   => $data,
        ], $data));
    }

    /**
     * GET /api/orangtua/nilai-abacaga
     */
    public function nilaiAbacaga(): ResponseInterface
    {
        $base    = $this->getAnakAndOrtu();
        $id_anak = $base['id_anak'];

        $penilaian = $this->db->query("
            SELECT pa.*, g.nama AS nama_guru
            FROM penilaian_abacaga pa
            LEFT JOIN guru g ON pa.id_guru = g.id_guru
            WHERE pa.id_anak = ?
            ORDER BY pa.tanggal_nilai DESC
        ", [$id_anak])->getResultArray();

        $progressRow = $this->db->query("
            SELECT jilid, COUNT(*) AS total
            FROM penilaian_abacaga
            WHERE id_anak = ? AND nilai = 'LANCAR'
            GROUP BY jilid
            ORDER BY jilid DESC
            LIMIT 1
        ", [$id_anak])->getRowArray();

        $last_jilid = $progressRow ? $progressRow['jilid'] : 'Belum ada';

        $huruf_per_jilid = [
            1 => ['A', 'B', 'C', 'D', 'E'],
            2 => ['F', 'G', 'H', 'I', 'J'],
            3 => ['K', 'L', 'M', 'N', 'O'],
            4 => ['P', 'Q', 'R', 'S', 'T'],
            5 => ['U', 'V', 'W', 'X', 'Y', 'Z'],
        ];

        $data = [
            'anak'            => $base['anak'],
            'orangtua'        => $base['orangtua'],
            'jilid_terakhir'  => $last_jilid,
            'last_jilid'      => $last_jilid,
            'riwayat'         => $penilaian,
            'penilaian'       => $penilaian,
            'total_nilai'     => count($penilaian),
            'huruf_per_jilid' => $huruf_per_jilid,
        ];

        return $this->response->setStatusCode(200)->setJSON(array_merge([
            'status' => 'success',
            'data'   => $data,
        ], $data));
    }

    /**
     * GET /api/orangtua/laporan
     */
    public function laporanIndex(): ResponseInterface
    {
        $base    = $this->getAnakAndOrtu();
        $id_anak = $base['id_anak'];
        $tahun   = trim((string) ($this->request->getGet('tahun') ?? ''));

        $tahunList = $this->db->query("
            SELECT DISTINCT YEAR(tanggal_laporan) AS tahun
            FROM laporan
            WHERE id_anak = ?
            ORDER BY tahun DESC
        ", [$id_anak])->getResultArray();

        if ($tahun === '' || strtolower($tahun) === 'semua') {
            $laporan = $this->db->query("
                SELECT l.*, g.nama AS nama_guru, k.nama_kelas
                FROM laporan l
                LEFT JOIN guru g ON l.id_guru = g.id_guru
                LEFT JOIN anak a ON l.id_anak = a.id_anak
                LEFT JOIN kelas k ON a.id_kelas = k.id_kelas
                WHERE l.id_anak = ?
                ORDER BY l.tanggal_laporan DESC
            ", [$id_anak])->getResultArray();
        } else {
            $laporan = $this->db->query("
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

        foreach ($laporan as &$row) {
            $row['file_url'] = ! empty($row['file_laporan'])
                ? base_url('assets/uploads/laporan/' . $row['file_laporan'])
                : '';
        }
        unset($row);

        $data = [
            'anak'         => $base['anak'],
            'orangtua'     => $base['orangtua'],
            'tahun'        => $tahun,
            'tahunList'    => $tahunList,
            'tahun_list'   => $tahunList,
            'laporanList'  => $laporan,
            'laporan'      => $laporan,
            'totalLaporan' => count($laporan),
        ];

        return $this->response->setStatusCode(200)->setJSON(array_merge([
            'status' => 'success',
            'data'   => $data,
        ], $data));
    }

    /**
     * GET /api/orangtua/pengaturan
     */
    public function pengaturanShow(): ResponseInterface
    {
        $base = $this->getAnakAndOrtu();
        $anak = $base['anak'];

        $data = [
            'anak'     => $anak,
            'orangtua' => $base['orangtua'],
            'user'     => $anak,
            'foto'     => $anak['foto'] ?? 'default-avatar.jpg',
            'foto_url' => $anak['foto_url'] ?? base_url('assets/img/default-avatar.jpg'),
        ];

        return $this->response->setStatusCode(200)->setJSON(array_merge([
            'status' => 'success',
            'data'   => $data,
        ], $data));
    }

    /**
     * POST /api/orangtua/pengaturan
     */
    public function pengaturanUpdate(): ResponseInterface
    {
        $base    = $this->getAnakAndOrtu();
        $id_anak = $base['id_anak'];
        $id_ortu = $base['id_ortu'];
        $input   = $this->getInput();
        $aksi    = (string) ($input['aksi'] ?? '');

        if (! $aksi || ! $id_anak) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'Data tidak valid',
            ]);
        }

        $builderAnak = $this->db->table('anak')->where('id_anak', $id_anak);
        if ($id_ortu > 0) {
            $builderAnak->where('id_ortu', $id_ortu);
        }

        $data = $builderAnak->get()->getRowArray();
        if (! $data) {
            $data = $this->db->table('anak')->where('id_anak', $id_anak)->get()->getRowArray();
        }

        if (! $data) {
            return $this->response->setStatusCode(403)->setJSON([
                'status'  => 'error',
                'message' => 'Akses ditolak',
            ]);
        }

        if ($aksi === 'foto') {
            $file = $this->request->getFile('foto');

            if (! $file || ! $file->isValid() || $file->hasMoved()) {
                return $this->response->setStatusCode(400)->setJSON([
                    'status'  => 'error',
                    'message' => 'File foto tidak valid',
                ]);
            }

            $ext   = strtolower($file->getClientExtension() ?: pathinfo($file->getName(), PATHINFO_EXTENSION));
            $valid = ['jpg', 'jpeg', 'png'];

            if (! in_array($ext, $valid, true)) {
                return $this->response->setStatusCode(400)->setJSON([
                    'status'  => 'error',
                    'message' => 'Format foto salah (hanya JPG, JPEG, PNG)',
                ]);
            }

            if ($file->getSize() > 2 * 1024 * 1024) {
                return $this->response->setStatusCode(400)->setJSON([
                    'status'  => 'error',
                    'message' => 'Ukuran foto maksimal 2MB',
                ]);
            }

            $namaBaru = 'anak_' . time() . '.' . $ext;
            $fcDir    = rtrim(FCPATH, '\\/') . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'img' . DIRECTORY_SEPARATOR . 'anak' . DIRECTORY_SEPARATOR;
            $rootDir  = rtrim(ROOTPATH, '\\/') . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'img' . DIRECTORY_SEPARATOR . 'anak' . DIRECTORY_SEPARATOR;

            if (! is_dir($fcDir)) {
                mkdir($fcDir, 0777, true);
            }
            if (! is_dir($rootDir)) {
                mkdir($rootDir, 0777, true);
            }

            $file->move($fcDir, $namaBaru);

            if (realpath($fcDir) !== realpath($rootDir)) {
                @copy($fcDir . $namaBaru, $rootDir . $namaBaru);
            }

            if (! empty($data['foto']) && $data['foto'] !== 'default-avatar.jpg') {
                if (is_file($fcDir . $data['foto'])) {
                    @unlink($fcDir . $data['foto']);
                }
                if (is_file($rootDir . $data['foto'])) {
                    @unlink($rootDir . $data['foto']);
                }
            }

            $this->db->table('anak')->where('id_anak', $id_anak)->update(['foto' => $namaBaru]);
            try {
                session()->set('user_foto', $namaBaru);
            } catch (\Throwable $e) {
            }

            return $this->response->setStatusCode(200)->setJSON([
                'status'   => 'success',
                'message'  => 'Foto berhasil diubah',
                'foto'     => $namaBaru,
                'foto_url' => base_url('assets/img/anak/' . $namaBaru),
            ]);
        }

        if ($aksi === 'akun') {
            $username  = trim((string) ($input['username'] ?? $data['username'] ?? ''));
            $nama      = trim((string) ($input['nama'] ?? $input['nama_anak'] ?? $data['nama_anak'] ?? ''));
            $panggilan = trim((string) ($input['nama_panggilan'] ?? $data['nama_panggilan'] ?? ''));
            $hasNoHp   = array_key_exists('no_hp', $input);
            $noHp      = $hasNoHp ? trim((string) $input['no_hp']) : null;

            if ($username === '' || $nama === '') {
                return $this->response->setStatusCode(400)->setJSON([
                    'status'  => 'error',
                    'message' => 'Field nama dan username tidak boleh kosong',
                ]);
            }

            $cek = $this->db->query('SELECT id_anak FROM anak WHERE LOWER(username) = LOWER(?) AND id_anak != ?', [$username, $id_anak])->getRowArray();
            if ($cek) {
                return $this->response->setStatusCode(400)->setJSON([
                    'status'  => 'error',
                    'message' => 'Username sudah digunakan',
                ]);
            }

            $this->db->table('anak')->where('id_anak', $id_anak)->update([
                'username'       => $username,
                'nama_anak'      => $nama,
                'nama_panggilan' => $panggilan,
            ]);

            if ($hasNoHp && $id_ortu > 0) {
                $this->db->table('orang_tua')->where('id_ortu', $id_ortu)->update([
                    'no_hp' => $noHp,
                ]);
            }

            try {
                session()->set([
                    'user_nama' => $nama,
                    'username'  => $username,
                ]);
            } catch (\Throwable $e) {
            }

            return $this->response->setStatusCode(200)->setJSON([
                'status'  => 'success',
                'message' => 'Data akun diperbarui',
            ]);
        }

        if ($aksi === 'password') {
            $old = (string) ($input['old'] ?? $input['old_password'] ?? $input['password_lama'] ?? '');
            $new = (string) ($input['new'] ?? $input['new_password'] ?? $input['password_baru'] ?? '');

            if (strlen($new) < 6) {
                return $this->response->setStatusCode(400)->setJSON([
                    'status'  => 'error',
                    'message' => 'Password minimal 6 karakter',
                ]);
            }

            $storedPass = (string) ($data['password'] ?? '');
            if (! password_verify($old, $storedPass) && $old !== $storedPass) {
                return $this->response->setStatusCode(400)->setJSON([
                    'status'  => 'error',
                    'message' => 'Password lama salah',
                ]);
            }

            $hash = password_hash($new, PASSWORD_DEFAULT);
            $this->db->table('anak')->where('id_anak', $id_anak)->update(['password' => $hash]);

            return $this->response->setStatusCode(200)->setJSON([
                'status'  => 'success',
                'message' => 'Password berhasil diganti',
            ]);
        }

        return $this->response->setStatusCode(400)->setJSON([
            'status'  => 'error',
            'message' => 'Aksi tidak dikenali',
        ]);
    }
}
