<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Filters\ApiAuthFilter;
use App\Models\AnakModel;
use App\Models\AnakTahunAjaranModel;
use App\Models\GuruModel;
use App\Models\KelasModel;
use App\Models\OrangTuaModel;
use App\Models\PasswordResetRequestModel;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\ResponseInterface;

class AdminApiController extends BaseController
{
    protected BaseConnection $db;
    protected GuruModel $guruModel;
    protected OrangTuaModel $orangtuaModel;
    protected AnakModel $anakModel;
    protected AnakTahunAjaranModel $anakTahunModel;
    protected KelasModel $kelasModel;

    public function __construct()
    {
        $this->db             = \Config\Database::connect();
        $this->guruModel      = new GuruModel();
        $this->orangtuaModel  = new OrangTuaModel();
        $this->anakModel      = new AnakModel();
        $this->anakTahunModel = new AnakTahunAjaranModel();
        $this->kelasModel     = new KelasModel();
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

    private function getCurrentAdmin(): array
    {
        $curr     = ApiAuthFilter::$currentUser ?? [];
        $userId   = $curr['id_admin'] ?? $curr['id'] ?? session('user_id') ?? session('id_admin');
        $username = $curr['username'] ?? session('username');

        $user = null;
        if ($userId) {
            $user = $this->db->table('admin')->where('id_admin', $userId)->get()->getRowArray();
        }
        if (! $user && $username) {
            $user = $this->db->table('admin')->where('username', $username)->get()->getRowArray();
        }

        if ($user) {
            $foto             = ! empty($user['foto']) ? $user['foto'] : 'default-avatar.jpg';
            $user['foto']     = $foto;
            $user['foto_url'] = base_url('assets/img/' . rawurlencode($foto));
            $user['no_hp']    = (string) ($user['no_hp'] ?? '');
        }

        return $user ?? [
            'id_admin' => $userId,
            'nama'     => $curr['nama'] ?? 'Admin',
            'username' => $username ?? 'admin',
            'no_hp'    => '',
            'email'    => '',
            'foto'     => 'default-avatar.jpg',
            'foto_url' => base_url('assets/img/default-avatar.jpg'),
        ];
    }

    /**
     * GET /api/admin/dashboard
     */
    public function dashboard(): ResponseInterface
    {
        $admin = $this->getCurrentAdmin();
        unset($admin['password']);

        $jumlahGuru    = (int) ($this->db->query('SELECT COUNT(*) AS total FROM guru')->getRowArray()['total'] ?? 0);
        $jumlahOrtu    = (int) ($this->db->query('SELECT COUNT(*) AS total FROM orang_tua')->getRowArray()['total'] ?? 0);
        $jumlahAnak    = (int) ($this->db->query('SELECT COUNT(*) AS total FROM anak')->getRowArray()['total'] ?? 0);
        $jumlahKelas   = (int) ($this->db->query('SELECT COUNT(*) AS total FROM kelas')->getRowArray()['total'] ?? 0);
        $jumlahLaporan         = (int) ($this->db->query('SELECT COUNT(*) AS total FROM laporan')->getRowArray()['total'] ?? 0);
        $jumlahKegiatan        = (int) ($this->db->query('SELECT COUNT(*) AS total FROM kegiatan WHERE is_active = 1')->getRowArray()['total'] ?? 0);
        $pendingPasswordResets = (new PasswordResetRequestModel($this->db))->countPending();

        $data = [
            'jumlahGuru'            => $jumlahGuru,
            'jumlahOrtu'            => $jumlahOrtu,
            'jumlahAnak'            => $jumlahAnak,
            'jumlahKelas'           => $jumlahKelas,
            'jumlahLaporan'         => $jumlahLaporan,
            'jumlahKegiatan'        => $jumlahKegiatan,
            'pendingPasswordResets' => $pendingPasswordResets,
            'admin'                 => $admin,
        ];

        return $this->response->setStatusCode(200)->setJSON(array_merge([
            'status' => 'success',
            'data'   => $data,
        ], $data));
    }

    // ─── GURU CRUD (Tanpa Kolom NIP) ──────────────────────────────────────────

    /**
     * GET /api/admin/guru
     */
    public function guruIndex(): ResponseInterface
    {
        $cari  = trim((string) ($this->request->getGet('cari') ?? ''));
        $gurus = $this->guruModel->getGurusWithSearch($cari);

        return $this->response->setStatusCode(200)->setJSON([
            'status' => 'success',
            'data'   => $gurus,
            'gurus'  => $gurus,
        ]);
    }

    /**
     * GET /api/admin/guru/(:num)
     */
    public function guruShow($id = null): ResponseInterface
    {
        $id     = (int) ($id ?: $this->request->getGet('id'));
        $detail = $this->guruModel->getGuruDetail($id);

        if (! $detail) {
            return $this->response->setStatusCode(404)->setJSON([
                'status'  => 'error',
                'message' => 'Data guru tidak ditemukan',
            ]);
        }

        return $this->response->setStatusCode(200)->setJSON(array_merge([
            'status' => 'success',
            'data'   => $detail,
        ], $detail));
    }

    /**
     * POST /api/admin/guru
     */
    public function guruStore(): ResponseInterface
    {
        $input         = $this->getInput();
        $nama          = trim((string) ($input['nama'] ?? ''));
        $username      = trim((string) ($input['username'] ?? ''));
        $password      = trim((string) ($input['password'] ?? ''));
        $no_hp         = trim((string) ($input['no_hp'] ?? $input['email'] ?? ''));
        $nik           = trim((string) ($input['nik'] ?? ''));
        $tempat_lahir  = trim((string) ($input['tempat_lahir'] ?? ''));
        $tanggal_lahir = ! empty($input['tanggal_lahir']) ? trim((string) $input['tanggal_lahir']) : null;
        $jenis_kelamin = trim((string) ($input['jenis_kelamin'] ?? ''));

        if ($nama === '' || $username === '' || $password === '') {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'Semua field wajib diisi (Nama, Username, Password)',
            ]);
        }

        $cek = $this->db->query('SELECT id_guru FROM guru WHERE username = ?', [$username])->getRowArray();
        if ($cek) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'Username sudah digunakan',
            ]);
        }

        $foto = '';
        $file = $this->request->getFile('foto');
        if ($file && $file->isValid() && ! $file->hasMoved() && $file->getName() !== '') {
            $ext   = strtolower($file->getClientExtension());
            $valid = ['jpg', 'jpeg', 'png', 'gif'];
            if (! in_array($ext, $valid, true)) {
                return $this->response->setStatusCode(400)->setJSON([
                    'status'  => 'error',
                    'message' => 'Format foto tidak valid',
                ]);
            }

            $foto      = time() . '_' . $file->getClientName();
            $targetDir = FCPATH . 'assets/img/';
            if (! is_dir($targetDir)) {
                mkdir($targetDir, 0775, true);
            }
            $file->move($targetDir, $foto);

            $rootTargetDir = ROOTPATH . 'assets/img/';
            if (realpath($targetDir) !== realpath($rootTargetDir)) {
                if (! is_dir($rootTargetDir)) {
                    mkdir($rootTargetDir, 0775, true);
                }
                @copy($targetDir . $foto, $rootTargetDir . $foto);
            }
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);

        $insertData = [
            'nama'          => $nama,
            'username'      => $username,
            'nik'           => $nik !== '' ? $nik : null,
            'tempat_lahir'  => $tempat_lahir !== '' ? $tempat_lahir : null,
            'tanggal_lahir' => $tanggal_lahir ?: null,
            'jenis_kelamin' => $jenis_kelamin !== '' ? $jenis_kelamin : null,
            'password'      => $hash,
            'no_hp'         => $no_hp,
            'foto'          => $foto,
        ];

        $ok = $this->db->table('guru')->insert($insertData);

        if ($ok) {
            return $this->response->setStatusCode(201)->setJSON([
                'status'  => 'success',
                'message' => 'Guru berhasil ditambahkan',
                'id_guru' => (int) $this->db->insertID(),
            ]);
        }

        return $this->response->setStatusCode(500)->setJSON([
            'status'  => 'error',
            'message' => 'Gagal menambah guru',
        ]);
    }

    /**
     * POST|PUT /api/admin/guru/(:num)
     */
    public function guruUpdate($id = null): ResponseInterface
    {
        $input   = $this->getInput();
        $id_guru = (int) ($id ?: ($input['id_guru'] ?? 0));

        if (! $id_guru) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'ID guru tidak valid',
            ]);
        }

        $existing = $this->db->query('SELECT * FROM guru WHERE id_guru = ?', [$id_guru])->getRowArray();
        if (! $existing) {
            return $this->response->setStatusCode(404)->setJSON([
                'status'  => 'error',
                'message' => 'Data guru tidak ditemukan',
            ]);
        }

        $nama             = trim((string) ($input['nama'] ?? $existing['nama']));
        $username         = trim((string) ($input['username'] ?? $existing['username']));
        $no_hp            = trim((string) ($input['no_hp'] ?? $input['email'] ?? $existing['no_hp'] ?? ''));
        $nik              = trim((string) ($input['nik'] ?? ($existing['nik'] ?? '')));
        $tempat_lahir     = trim((string) ($input['tempat_lahir'] ?? ($existing['tempat_lahir'] ?? '')));
        $tanggal_lahir    = ! empty($input['tanggal_lahir']) ? trim((string) $input['tanggal_lahir']) : ($existing['tanggal_lahir'] ?? null);
        $jenis_kelamin    = trim((string) ($input['jenis_kelamin'] ?? ($existing['jenis_kelamin'] ?? '')));
        $foto_lama        = (string) ($input['foto_lama'] ?? $existing['foto'] ?? '');
        $new_password     = (string) ($input['new_password'] ?? $input['password'] ?? '');
        $confirm_password = (string) ($input['confirm_password'] ?? '');

        $cekUsername = $this->db->query(
            'SELECT id_guru FROM guru WHERE username = ? AND id_guru != ?',
            [$username, $id_guru]
        )->getRowArray();
        if ($cekUsername) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'Username sudah digunakan oleh guru lain',
            ]);
        }

        $hashed_password = null;
        if ($new_password !== '' || $confirm_password !== '') {
            if ($confirm_password !== '' && $new_password !== $confirm_password) {
                return $this->response->setStatusCode(400)->setJSON([
                    'status'  => 'error',
                    'message' => 'Password baru dan konfirmasi password tidak sama',
                ]);
            }
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        }

        $foto_baru = $foto_lama;
        $file      = $this->request->getFile('foto');
        if ($file && $file->isValid() && ! $file->hasMoved() && $file->getName() !== '') {
            $ext   = strtolower($file->getClientExtension());
            $valid = ['jpg', 'jpeg', 'png', 'gif'];
            if (! in_array($ext, $valid, true)) {
                return $this->response->setStatusCode(400)->setJSON([
                    'status'  => 'error',
                    'message' => 'Format file tidak didukung. Hanya JPG, JPEG, PNG, GIF yang diperbolehkan',
                ]);
            }

            if ($file->getSize() > 2097152) {
                return $this->response->setStatusCode(400)->setJSON([
                    'status'  => 'error',
                    'message' => 'Ukuran file terlalu besar. Maksimal 2MB',
                ]);
            }

            $foto_baru = time() . '_' . uniqid() . '.' . $ext;
            $targetDir = FCPATH . 'assets/img/';
            if (! is_dir($targetDir)) {
                mkdir($targetDir, 0775, true);
            }

            if ($foto_lama !== '' && $foto_lama !== 'default-avatar.jpg') {
                if (file_exists($targetDir . $foto_lama)) {
                    @unlink($targetDir . $foto_lama);
                }
                if (file_exists(ROOTPATH . 'assets/img/' . $foto_lama)) {
                    @unlink(ROOTPATH . 'assets/img/' . $foto_lama);
                }
            }

            if ($file->move($targetDir, $foto_baru)) {
                $rootTargetDir = ROOTPATH . 'assets/img/';
                if (realpath($targetDir) !== realpath($rootTargetDir)) {
                    if (! is_dir($rootTargetDir)) {
                        mkdir($rootTargetDir, 0775, true);
                    }
                    @copy($targetDir . $foto_baru, $rootTargetDir . $foto_baru);
                }
            } else {
                $foto_baru = $foto_lama;
            }
        }

        $updateData = [
            'nama'          => $nama,
            'username'      => $username,
            'nik'           => $nik !== '' ? $nik : null,
            'tempat_lahir'  => $tempat_lahir !== '' ? $tempat_lahir : null,
            'tanggal_lahir' => $tanggal_lahir ?: null,
            'jenis_kelamin' => $jenis_kelamin !== '' ? $jenis_kelamin : null,
            'no_hp'         => $no_hp,
            'foto'          => $foto_baru,
        ];
        if ($hashed_password !== null) {
            $updateData['password'] = $hashed_password;
        }

        $ok = $this->db->table('guru')->where('id_guru', $id_guru)->update($updateData);
        if ($ok) {
            return $this->response->setStatusCode(200)->setJSON([
                'status'  => 'success',
                'message' => 'Data guru berhasil diperbarui',
            ]);
        }

        return $this->response->setStatusCode(500)->setJSON([
            'status'  => 'error',
            'message' => 'Terjadi kesalahan saat memperbarui data guru',
        ]);
    }

    /**
     * DELETE /api/admin/guru/(:num)
     */
    public function guruDelete($id = null): ResponseInterface
    {
        $id = (int) ($id ?: $this->request->getGet('id'));
        if (! $id) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'ID tidak ditemukan',
            ]);
        }

        $data = $this->db->query('SELECT foto FROM guru WHERE id_guru = ?', [$id])->getRowArray();
        if (! $data) {
            return $this->response->setStatusCode(404)->setJSON([
                'status'  => 'error',
                'message' => 'Guru tidak ditemukan',
            ]);
        }

        $cekWali = $this->db->query('SELECT 1 FROM kelas WHERE id_wali_kelas = ?', [$id])->getRowArray();
        if ($cekWali) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'Guru masih menjadi wali kelas. Harap ganti wali kelas terlebih dahulu.',
            ]);
        }

        $cekLaporan = $this->db->query('SELECT 1 FROM laporan WHERE id_guru = ?', [$id])->getRowArray();
        if ($cekLaporan) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'Guru tidak bisa dihapus karena memiliki riwayat laporan',
            ]);
        }

        if (! empty($data['foto']) && $data['foto'] !== 'default-avatar.jpg') {
            if (file_exists(FCPATH . 'assets/img/' . $data['foto'])) {
                @unlink(FCPATH . 'assets/img/' . $data['foto']);
            }
            if (file_exists(ROOTPATH . 'assets/img/' . $data['foto'])) {
                @unlink(ROOTPATH . 'assets/img/' . $data['foto']);
            }
        }

        $this->db->query('DELETE FROM kelas_guru WHERE id_guru = ?', [$id]);
        $this->db->query('DELETE FROM guru WHERE id_guru = ?', [$id]);

        return $this->response->setStatusCode(200)->setJSON([
            'status'  => 'success',
            'message' => 'Guru berhasil dihapus',
        ]);
    }

    // ─── ORANG TUA CRUD (Tanpa Kolom Email) ───────────────────────────────────

    /**
     * GET /api/admin/orangtua
     */
    public function orangtuaIndex(): ResponseInterface
    {
        $cari     = trim((string) ($this->request->getGet('cari') ?? ''));
        $orangtua = $this->orangtuaModel->getOrangTuaWithCount($cari);

        return $this->response->setStatusCode(200)->setJSON([
            'status'   => 'success',
            'data'     => $orangtua,
            'orangtua' => $orangtua,
        ]);
    }

    /**
     * GET /api/admin/orangtua/(:num)
     */
    public function orangtuaShow($id = null): ResponseInterface
    {
        $id     = (int) ($id ?: $this->request->getGet('id'));
        $detail = $this->orangtuaModel->getOrangTuaDetail($id);

        if (! $detail) {
            return $this->response->setStatusCode(404)->setJSON([
                'status'  => 'error',
                'message' => 'Data orang tua tidak ditemukan',
            ]);
        }

        return $this->response->setStatusCode(200)->setJSON(array_merge([
            'status' => 'success',
            'data'   => $detail,
        ], $detail));
    }

    /**
     * POST /api/admin/orangtua
     */
    public function orangtuaStore(): ResponseInterface
    {
        $input     = $this->getInput();
        $nama_ayah = trim((string) ($input['nama_ayah'] ?? ''));
        $nama_ibu  = trim((string) ($input['nama_ibu'] ?? ''));
        $no_hp     = trim((string) ($input['no_hp'] ?? ''));
        $alamat    = trim((string) ($input['alamat'] ?? ''));

        // Fallback jika input mengirim 'nama_ortu'
        if ($nama_ayah === '' && $nama_ibu === '' && ! empty($input['nama_ortu'])) {
            $parts     = explode(',', (string) $input['nama_ortu'], 2);
            $nama_ayah = trim($parts[0] ?? '');
            $nama_ibu  = isset($parts[1]) ? trim($parts[1]) : '';
        }

        if ($nama_ayah === '' && $nama_ibu === '') {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'Setidaknya Nama Ayah atau Nama Ibu wajib diisi',
            ]);
        }

        // Susun nama panggilan gabungan untuk data anak
        $nama_ortu = '';
        if ($nama_ayah !== '' && $nama_ibu !== '') {
            $nama_ortu = $nama_ayah . ' & ' . $nama_ibu;
        } elseif ($nama_ayah !== '') {
            $nama_ortu = $nama_ayah;
        } else {
            $nama_ortu = $nama_ibu;
        }

        $ok = $this->db->query(
            'INSERT INTO orang_tua (nama_ayah, nama_ibu, nama_ortu, no_hp, alamat) VALUES (?, ?, ?, ?, ?)',
            [$nama_ayah, $nama_ibu, $nama_ortu, $no_hp, $alamat]
        );

        if ($ok) {
            return $this->response->setStatusCode(201)->setJSON([
                'status'  => 'success',
                'message' => 'Data orang tua berhasil ditambahkan',
                'id_ortu' => (int) $this->db->insertID(),
            ]);
        }

        return $this->response->setStatusCode(500)->setJSON([
            'status'  => 'error',
            'message' => 'Gagal menambah data orang tua',
        ]);
    }

    /**
     * POST|PUT /api/admin/orangtua/(:num)
     */
    public function orangtuaUpdate($id = null): ResponseInterface
    {
        $input = $this->getInput();
        $id    = (int) ($id ?: ($input['id_ortu'] ?? 0));

        if (! $id) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'ID orang tua tidak valid',
            ]);
        }

        $existing = $this->db->query('SELECT * FROM orang_tua WHERE id_ortu = ?', [$id])->getRowArray();
        if (! $existing) {
            return $this->response->setStatusCode(404)->setJSON([
                'status'  => 'error',
                'message' => 'Data orang tua tidak ditemukan',
            ]);
        }

        $nama_ayah = trim((string) ($input['nama_ayah'] ?? $existing['nama_ayah'] ?? ''));
        $nama_ibu  = trim((string) ($input['nama_ibu'] ?? $existing['nama_ibu'] ?? ''));
        $no_hp     = trim((string) ($input['no_hp'] ?? $existing['no_hp'] ?? ''));
        $alamat    = trim((string) ($input['alamat'] ?? $existing['alamat'] ?? ''));

        // Fallback jika input mengirim 'nama_ortu'
        if ($nama_ayah === '' && $nama_ibu === '' && ! empty($input['nama_ortu'])) {
            $parts     = explode(',', (string) $input['nama_ortu'], 2);
            $nama_ayah = trim($parts[0] ?? '');
            $nama_ibu  = isset($parts[1]) ? trim($parts[1]) : '';
        }

        if ($nama_ayah === '' && $nama_ibu === '') {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'Setidaknya Nama Ayah atau Nama Ibu wajib diisi',
            ]);
        }

        // Susun nama panggilan gabungan untuk data anak
        $nama_ortu = '';
        if ($nama_ayah !== '' && $nama_ibu !== '') {
            $nama_ortu = $nama_ayah . ' & ' . $nama_ibu;
        } elseif ($nama_ayah !== '') {
            $nama_ortu = $nama_ayah;
        } else {
            $nama_ortu = $nama_ibu;
        }

        $ok = $this->db->query(
            'UPDATE orang_tua SET nama_ayah = ?, nama_ibu = ?, nama_ortu = ?, no_hp = ?, alamat = ? WHERE id_ortu = ?',
            [$nama_ayah, $nama_ibu, $nama_ortu, $no_hp, $alamat, $id]
        );

        if ($ok) {
            return $this->response->setStatusCode(200)->setJSON([
                'status'  => 'success',
                'message' => 'Data orang tua berhasil diupdate',
            ]);
        }

        return $this->response->setStatusCode(500)->setJSON([
            'status'  => 'error',
            'message' => 'Gagal update data orang tua',
        ]);
    }

    /**
     * Hapus file foto fisik anak hanya setelah transaksi penghapusan database berhasil.
     *
     * @param list<?string> $fotos
     */
    private function deleteAnakPhotoFiles(array $fotos): void
    {
        foreach ($fotos as $foto) {
            $namaFile = trim((string) $foto);
            if ($namaFile === '' || $namaFile === 'default-avatar.jpg') {
                continue;
            }
            if (file_exists(FCPATH . 'assets/img/anak/' . $namaFile)) {
                @unlink(FCPATH . 'assets/img/anak/' . $namaFile);
            }
            if (file_exists(ROOTPATH . 'assets/img/anak/' . $namaFile)) {
                @unlink(ROOTPATH . 'assets/img/anak/' . $namaFile);
            }
        }
    }

    /**
     * DELETE /api/admin/orangtua/(:num)
     */
    public function orangtuaDelete($id = null): ResponseInterface
    {
        $id_ortu = (int) ($id ?: $this->request->getGet('id'));
        if (! $id_ortu) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'ID tidak ditemukan',
            ]);
        }

        $ortu = $this->db->table('orang_tua')->where('id_ortu', $id_ortu)->get()->getRowArray();
        if (! $ortu) {
            return $this->response->setStatusCode(404)->setJSON([
                'status'  => 'error',
                'message' => 'Data orang tua tidak ditemukan',
            ]);
        }

        $anakList = $this->db->table('anak')
            ->select('id_anak, nama_anak, foto')
            ->where('id_ortu', $id_ortu)
            ->get()
            ->getResultArray();

        // Cek seluruh anak terhubung SEBELUM transaksi maupun penghapusan foto fisik
        foreach ($anakList as $anak) {
            $reason = $this->anakModel->hasProtectedHistory((int) $anak['id_anak']);
            if ($reason !== null) {
                return $this->response->setStatusCode(409)->setJSON([
                    'status'  => 'error',
                    'message' => 'Data orang tua tidak dapat dihapus karena anak "' . $anak['nama_anak'] . '" dilindungi: ' . $reason,
                ]);
            }
        }

        $this->db->transBegin();
        try {
            $fotosToDelete = [];
            foreach ($anakList as $anak) {
                $ok = $this->anakModel->deleteWithRelations((int) $anak['id_anak']);
                if (! $ok) {
                    throw new \RuntimeException(
                        $this->anakModel->getLastDeleteError() ?: ('Gagal menghapus data anak "' . $anak['nama_anak'] . '".')
                    );
                }
                if (! empty($anak['foto'])) {
                    $fotosToDelete[] = (string) $anak['foto'];
                }
            }

            $this->db->query('DELETE FROM orang_tua WHERE id_ortu = ?', [$id_ortu]);

            if ($this->db->transStatus() === false) {
                throw new \RuntimeException('Gagal menghapus data orang tua');
            }

            $this->db->transCommit();
            $this->deleteAnakPhotoFiles($fotosToDelete);

            return $this->response->setStatusCode(200)->setJSON([
                'status'  => 'success',
                'message' => 'Data orang tua berhasil dihapus',
            ]);
        } catch (\Throwable $e) {
            $this->db->transRollback();
            return $this->response->setStatusCode(409)->setJSON([
                'status'  => 'error',
                'message' => $e->getMessage(),
            ]);
        }
    }

    // ─── ANAK CRUD ───────────────────────────────────────────────────────────

    /**
     * GET /api/admin/anak
     */
    public function anakIndex(): ResponseInterface
    {
        $cari        = trim((string) ($this->request->getGet('cari') ?? ''));
        $id_kelas    = (int) ($this->request->getGet('id_kelas') ?? 0);
        $status      = trim((string) ($this->request->getGet('status') ?? ''));
        $tahunAjaran = trim((string) ($this->request->getGet('tahun_ajaran') ?? ''));
        $anak_list   = $this->anakModel->getAnakWithRelations(
            $cari,
            $id_kelas > 0 ? $id_kelas : null,
            $status !== '' ? $status : null,
            $tahunAjaran !== '' ? $tahunAjaran : null
        );

        $kelas_list = $this->db->query('SELECT * FROM kelas ORDER BY nama_kelas ASC')->getResultArray();
        $ortu_list  = $this->db->query('SELECT * FROM orang_tua ORDER BY nama_ortu ASC')->getResultArray();

        // Kumpulkan daftar Tahun Ajaran yang tersedia (gabungan periode_penilaian & anak)
        $tahunSet = [];
        if ($this->db->tableExists('periode_penilaian')) {
            $pYears = $this->db->table('periode_penilaian')->select('tahun_ajaran')->distinct()->get()->getResultArray();
            foreach ($pYears as $py) {
                $t = trim((string) ($py['tahun_ajaran'] ?? ''));
                if ($t !== '') {
                    $tahunSet[$t] = 0;
                }
            }
        }
        if ($this->db->tableExists('anak_tahun_ajaran')) {
            $ataYears = $this->db->table('anak_tahun_ajaran')
                ->select('tahun_ajaran, COUNT(DISTINCT id_anak) AS jml')
                ->where('tahun_ajaran IS NOT NULL', null, false)
                ->where('tahun_ajaran !=', '')
                ->groupBy('tahun_ajaran')
                ->get()
                ->getResultArray();
            foreach ($ataYears as $ay) {
                $t = trim((string) ($ay['tahun_ajaran'] ?? ''));
                if ($t !== '') {
                    $tahunSet[$t] = (int) $ay['jml'];
                }
            }
        } elseif ($this->db->fieldExists('tahun_ajaran_masuk', 'anak')) {
            $aYears = $this->db->table('anak')
                ->select('tahun_ajaran_masuk, COUNT(*) AS jml')
                ->where('tahun_ajaran_masuk IS NOT NULL', null, false)
                ->where('tahun_ajaran_masuk !=', '')
                ->groupBy('tahun_ajaran_masuk')
                ->get()
                ->getResultArray();
            foreach ($aYears as $ay) {
                $t = trim((string) ($ay['tahun_ajaran_masuk'] ?? ''));
                if ($t !== '') {
                    $tahunSet[$t] = (int) $ay['jml'];
                }
            }
        }
        krsort($tahunSet);
        $tahun_ajaran_list = [];
        foreach ($tahunSet as $th => $cnt) {
            $tahun_ajaran_list[] = [
                'tahun_ajaran' => $th,
                'jumlah_anak'  => $cnt,
            ];
        }

        // Summary counts by status
        $totalAnak  = (int) ($this->db->query('SELECT COUNT(*) AS c FROM anak')->getRowArray()['c'] ?? 0);
        $aktifAnak  = (int) ($this->db->query("SELECT COUNT(*) AS c FROM anak WHERE status = 'aktif'")->getRowArray()['c'] ?? 0);
        $lulusAnak  = (int) ($this->db->query("SELECT COUNT(*) AS c FROM anak WHERE status = 'lulus'")->getRowArray()['c'] ?? 0);
        $keluarAnak = (int) ($this->db->query("SELECT COUNT(*) AS c FROM anak WHERE status = 'keluar'")->getRowArray()['c'] ?? 0);

        return $this->response->setStatusCode(200)->setJSON([
            'status'            => 'success',
            'data'              => $anak_list,
            'anak'              => $anak_list,
            'anak_list'         => $anak_list,
            'kelas_list'        => $kelas_list,
            'ortu_list'         => $ortu_list,
            'tahun_ajaran_list' => $tahun_ajaran_list,
            'summary'           => [
                'total'  => $totalAnak,
                'aktif'  => $aktifAnak,
                'lulus'  => $lulusAnak,
                'keluar' => $keluarAnak,
            ],
        ]);
    }

    /**
     * GET /api/admin/anak/(:num)
     */
    public function anakShow($id = null): ResponseInterface
    {
        $id     = (int) ($id ?: $this->request->getGet('id'));
        $detail = $this->anakModel->getAnakDetail($id);

        if (! $detail) {
            return $this->response->setStatusCode(404)->setJSON([
                'status'  => 'error',
                'message' => 'Data anak tidak ditemukan',
            ]);
        }

        $kelas_list = $this->db->query('SELECT * FROM kelas ORDER BY nama_kelas ASC')->getResultArray();
        $ortu_list  = $this->db->query('SELECT * FROM orang_tua ORDER BY nama_ortu ASC')->getResultArray();

        $detail['kelas_list'] = $kelas_list;
        $detail['ortu_list']  = $ortu_list;

        return $this->response->setStatusCode(200)->setJSON(array_merge([
            'status' => 'success',
            'data'   => $detail,
        ], $detail));
    }

    /**
     * POST /api/admin/anak
     */
    public function anakStore(): ResponseInterface
    {
        $input          = $this->getInput();
        $nama_anak      = trim((string) ($input['nama_anak'] ?? ''));
        $nama_panggilan = trim((string) ($input['nama_panggilan'] ?? ''));
        $jenis_kelamin  = trim((string) ($input['jenis_kelamin'] ?? ''));
        $nomor_induk    = trim((string) ($input['nomor_induk'] ?? $input['nik'] ?? ''));
        $nisn           = trim((string) ($input['nisn'] ?? ''));
        $tempat_lahir   = trim((string) ($input['tempat_lahir'] ?? ''));
        $tanggal_lahir  = ! empty($input['tanggal_lahir']) ? trim((string) $input['tanggal_lahir']) : null;
        $username       = trim((string) ($input['username'] ?? ''));
        $password       = (string) ($input['password'] ?? '');
        $id_kelas       = $input['id_kelas'] ?? '';
        $id_ortu        = $input['id_ortu'] ?? '';

        if ($nama_anak === '' || $nomor_induk === '' || $username === '' || $password === '' || empty($id_kelas) || empty($id_ortu)) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'Semua field wajib diisi',
            ]);
        }

        $cekUser = $this->db->query('SELECT id_anak FROM anak WHERE username = ?', [$username])->getRowArray();
        if ($cekUser) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'Username sudah digunakan',
            ]);
        }

        $cekNomorInduk = $this->db->query('SELECT id_anak FROM anak WHERE nomor_induk = ?', [$nomor_induk])->getRowArray();
        if ($cekNomorInduk) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'Nomor Induk sudah digunakan',
            ]);
        }

        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        $foto_name = '';
        $file      = $this->request->getFile('foto');
        if ($file && $file->isValid() && ! $file->hasMoved() && $file->getName() !== '') {
            $allowed = ['jpg', 'jpeg', 'png'];
            $ext     = strtolower($file->getClientExtension());

            if (! in_array($ext, $allowed, true)) {
                return $this->response->setStatusCode(400)->setJSON([
                    'status'  => 'error',
                    'message' => 'Format foto tidak valid',
                ]);
            }

            if ($file->getSize() > 2 * 1024 * 1024) {
                return $this->response->setStatusCode(400)->setJSON([
                    'status'  => 'error',
                    'message' => 'Ukuran foto max 2MB',
                ]);
            }

            $foto_name = 'anak_' . time() . '_' . uniqid() . '.' . $ext;
            $targetDir = FCPATH . 'assets/img/anak/';
            if (! is_dir($targetDir)) {
                mkdir($targetDir, 0775, true);
            }
            $file->move($targetDir, $foto_name);

            $rootTargetDir = ROOTPATH . 'assets/img/anak/';
            if (realpath($targetDir) !== realpath($rootTargetDir)) {
                if (! is_dir($rootTargetDir)) {
                    mkdir($rootTargetDir, 0775, true);
                }
                @copy($targetDir . $foto_name, $rootTargetDir . $foto_name);
            }
        }

        $insertData = [
            'nama_anak'      => $nama_anak,
            'nama_panggilan' => $nama_panggilan,
            'jenis_kelamin'  => $jenis_kelamin,
            'status'         => in_array(strtolower((string) ($input['status'] ?? 'aktif')), ['aktif', 'lulus', 'keluar'], true) ? strtolower($input['status']) : 'aktif',
            'nomor_induk'    => $nomor_induk,
            'nisn'           => $nisn !== '' ? $nisn : null,
            'tempat_lahir'   => $tempat_lahir !== '' ? $tempat_lahir : null,
            'tanggal_lahir'  => $tanggal_lahir ?: null,
            'username'       => $username,
            'password'       => $hashed_password,
            'id_kelas'       => $id_kelas,
            'id_ortu'        => $id_ortu,
            'foto'           => $foto_name,
        ];
        if ($this->db->fieldExists('tahun_ajaran_masuk', 'anak')) {
            $ta = trim((string) ($input['tahun_ajaran_masuk'] ?? ''));
            $insertData['tahun_ajaran_masuk'] = $ta !== '' ? $ta : null;
        }
        if ($this->db->fieldExists('program_tk', 'anak')) {
            $prog = strtolower(trim((string) ($input['program_tk'] ?? '1_tahun')));
            $insertData['program_tk'] = in_array($prog, ['1_tahun', '2_tahun'], true) ? $prog : '1_tahun';
        }

        $ok = $this->db->table('anak')->insert($insertData);

        if ($ok) {
            $newAnakId = (int) $this->db->insertID();
            $this->anakTahunModel->recordInitialYear(
                $newAnakId,
                (string) ($insertData['tahun_ajaran_masuk'] ?? ''),
                ! empty($id_kelas) ? (int) $id_kelas : null,
                (string) ($insertData['status'] ?? 'aktif')
            );

            return $this->response->setStatusCode(201)->setJSON([
                'status'  => 'success',
                'message' => 'Data anak berhasil ditambahkan',
                'id_anak' => $newAnakId,
            ]);
        }

        return $this->response->setStatusCode(500)->setJSON([
            'status'  => 'error',
            'message' => 'Gagal menyimpan data anak',
        ]);
    }

    /**
     * POST|PUT /api/admin/anak/(:num)
     */
    public function anakUpdate($id = null): ResponseInterface
    {
        $input   = $this->getInput();
        $id_anak = (int) ($id ?: ($input['id_anak'] ?? 0));

        if (! $id_anak) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'ID anak tidak valid',
            ]);
        }

        $existing = $this->db->query('SELECT * FROM anak WHERE id_anak = ?', [$id_anak])->getRowArray();
        if (! $existing) {
            return $this->response->setStatusCode(404)->setJSON([
                'status'  => 'error',
                'message' => 'Data anak tidak ditemukan',
            ]);
        }

        $nama_anak        = trim((string) ($input['nama_anak'] ?? $existing['nama_anak']));
        $nama_panggilan   = trim((string) ($input['nama_panggilan'] ?? $existing['nama_panggilan'] ?? ''));
        $jenis_kelamin    = trim((string) ($input['jenis_kelamin'] ?? $existing['jenis_kelamin'] ?? ''));
        $nomor_induk      = trim((string) ($input['nomor_induk'] ?? $input['nik'] ?? $existing['nomor_induk']));
        $nisn             = trim((string) ($input['nisn'] ?? ($existing['nisn'] ?? '')));
        $tempat_lahir     = trim((string) ($input['tempat_lahir'] ?? ($existing['tempat_lahir'] ?? '')));
        $tanggal_lahir    = ! empty($input['tanggal_lahir']) ? trim((string) $input['tanggal_lahir']) : ($existing['tanggal_lahir'] ?? null);
        $username         = trim((string) ($input['username'] ?? $existing['username']));
        $id_kelas         = $input['id_kelas'] ?? $existing['id_kelas'];
        $id_ortu          = $input['id_ortu'] ?? $existing['id_ortu'];
        $foto_lama        = (string) ($input['foto_lama'] ?? $existing['foto'] ?? '');
        $new_password     = (string) ($input['new_password'] ?? $input['password'] ?? '');
        $confirm_password = (string) ($input['confirm_password'] ?? '');

        $checkUser = $this->db->query(
            'SELECT id_anak FROM anak WHERE username = ? AND id_anak != ?',
            [$username, $id_anak]
        )->getRowArray();
        if ($checkUser) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'Username sudah digunakan oleh anak lain',
            ]);
        }

        $checkNomorInduk = $this->db->query(
            'SELECT id_anak FROM anak WHERE nomor_induk = ? AND id_anak != ?',
            [$nomor_induk, $id_anak]
        )->getRowArray();
        if ($checkNomorInduk) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'Nomor Induk sudah digunakan oleh anak lain',
            ]);
        }

        $foto_name = $foto_lama;
        $file      = $this->request->getFile('foto');
        if ($file && $file->isValid() && ! $file->hasMoved() && $file->getName() !== '') {
            $allowed_extensions = ['jpg', 'jpeg', 'png'];
            $max_size           = 2 * 1024 * 1024;
            $file_extension     = strtolower($file->getClientExtension());

            if (! in_array($file_extension, $allowed_extensions, true)) {
                return $this->response->setStatusCode(400)->setJSON([
                    'status'  => 'error',
                    'message' => 'Format file harus JPG, JPEG, atau PNG',
                ]);
            }

            if ($file->getSize() > $max_size) {
                return $this->response->setStatusCode(400)->setJSON([
                    'status'  => 'error',
                    'message' => 'Ukuran file maksimal 2MB',
                ]);
            }

            $foto_name = 'anak_' . time() . '_' . uniqid() . '.' . $file_extension;
            $targetDir = FCPATH . 'assets/img/anak/';
            if (! is_dir($targetDir)) {
                mkdir($targetDir, 0775, true);
            }

            if ($file->move($targetDir, $foto_name)) {
                $rootTargetDir = ROOTPATH . 'assets/img/anak/';
                if (realpath($targetDir) !== realpath($rootTargetDir)) {
                    if (! is_dir($rootTargetDir)) {
                        mkdir($rootTargetDir, 0775, true);
                    }
                    @copy($targetDir . $foto_name, $rootTargetDir . $foto_name);
                }

                if ($foto_lama !== '' && $foto_lama !== 'default-avatar.jpg') {
                    if (file_exists($targetDir . $foto_lama)) {
                        @unlink($targetDir . $foto_lama);
                    }
                    if (file_exists($rootTargetDir . $foto_lama)) {
                        @unlink($rootTargetDir . $foto_lama);
                    }
                }
            } else {
                $foto_name = $foto_lama;
            }
        }

        $hashed_password = null;
        if ($new_password !== '') {
            if ($confirm_password !== '' && $new_password !== $confirm_password) {
                return $this->response->setStatusCode(400)->setJSON([
                    'status'  => 'error',
                    'message' => 'Password baru dan konfirmasi password tidak sama',
                ]);
            }

            if (strlen($new_password) < 6) {
                return $this->response->setStatusCode(400)->setJSON([
                    'status'  => 'error',
                    'message' => 'Password minimal 6 karakter',
                ]);
            }

            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        }

        $updateData = [
            'nama_anak'      => $nama_anak,
            'nama_panggilan' => $nama_panggilan,
            'jenis_kelamin'  => $jenis_kelamin,
            'status'         => in_array(strtolower((string) ($input['status'] ?? ($existing['status'] ?? 'aktif'))), ['aktif', 'lulus', 'keluar'], true) ? strtolower($input['status'] ?? $existing['status']) : ($existing['status'] ?? 'aktif'),
            'nomor_induk'    => $nomor_induk,
            'nisn'           => $nisn !== '' ? $nisn : null,
            'tempat_lahir'   => $tempat_lahir !== '' ? $tempat_lahir : null,
            'tanggal_lahir'  => $tanggal_lahir ?: null,
            'username'       => $username,
            'id_kelas'       => $id_kelas,
            'id_ortu'        => $id_ortu,
            'foto'           => $foto_name,
        ];
        if ($this->db->fieldExists('tahun_ajaran_masuk', 'anak')) {
            $ta = trim((string) ($input['tahun_ajaran_masuk'] ?? ($existing['tahun_ajaran_masuk'] ?? '')));
            $updateData['tahun_ajaran_masuk'] = $ta !== '' ? $ta : null;
        }
        if ($this->db->fieldExists('program_tk', 'anak')) {
            $prog = strtolower(trim((string) ($input['program_tk'] ?? ($existing['program_tk'] ?? '1_tahun'))));
            $updateData['program_tk'] = in_array($prog, ['1_tahun', '2_tahun'], true) ? $prog : '1_tahun';
        }
        if ($hashed_password !== null) {
            $updateData['password'] = $hashed_password;
        }

        $ok = $this->db->table('anak')->where('id_anak', $id_anak)->update($updateData);
        if ($ok) {
            $this->anakTahunModel->syncCurrentYearOnUpdate(
                $id_anak,
                $updateData['tahun_ajaran_masuk'] ?? null,
                ! empty($id_kelas) ? (int) $id_kelas : null,
                (string) ($updateData['status'] ?? 'aktif')
            );

            return $this->response->setStatusCode(200)->setJSON([
                'status'  => 'success',
                'message' => 'Data anak berhasil diperbarui',
            ]);
        }

        return $this->response->setStatusCode(500)->setJSON([
            'status'  => 'error',
            'message' => 'Gagal memperbarui data anak',
        ]);
    }

    /**
     * DELETE /api/admin/anak/(:num)
     */
    public function anakDelete($id = null): ResponseInterface
    {
        $id_anak = (int) ($id ?: $this->request->getGet('id'));
        if (! $id_anak) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'ID anak tidak ditemukan',
            ]);
        }

        $cek = $this->db->query('SELECT id_anak, nama_anak, foto FROM anak WHERE id_anak = ?', [$id_anak])->getRowArray();
        if (! $cek) {
            return $this->response->setStatusCode(404)->setJSON([
                'status'  => 'error',
                'message' => 'Data anak tidak ditemukan',
            ]);
        }

        // 1. Cek histori penilaian & laporan terlebih dahulu sebelum menyentuh foto fisik atau DB
        $protectedReason = $this->anakModel->hasProtectedHistory($id_anak);
        if ($protectedReason !== null) {
            return $this->response->setStatusCode(409)->setJSON([
                'status'  => 'error',
                'message' => $protectedReason,
            ]);
        }

        // 2. Hapus dari database terlebih dahulu
        $ok = $this->anakModel->deleteWithRelations($id_anak);
        if (! $ok) {
            $reason = $this->anakModel->getLastDeleteError();
            return $this->response->setStatusCode($reason !== '' ? 409 : 500)->setJSON([
                'status'  => 'error',
                'message' => $reason !== '' ? $reason : 'Gagal menghapus data anak',
            ]);
        }

        // 3. Hapus foto fisik HANYA setelah penghapusan database berhasil
        $this->deleteAnakPhotoFiles([$cek['foto'] ?? null]);

        return $this->response->setStatusCode(200)->setJSON([
            'status'  => 'success',
            'message' => 'Data anak berhasil dihapus',
        ]);
    }

    /**
     * POST /api/admin/anak/(:num)/status
     */
    public function anakSetStatus($id = null): ResponseInterface
    {
        $id_anak = (int) ($id ?: $this->request->getGet('id'));
        if (! $id_anak) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'ID anak tidak valid',
            ]);
        }

        $existing = $this->anakModel->find($id_anak);
        if (! $existing) {
            return $this->response->setStatusCode(404)->setJSON([
                'status'  => 'error',
                'message' => 'Data anak tidak ditemukan',
            ]);
        }

        $input  = $this->getInput();
        $status = strtolower(trim((string) ($input['status'] ?? 'aktif')));
        if (! in_array($status, ['aktif', 'lulus', 'keluar'], true)) {
            return $this->response->setStatusCode(422)->setJSON([
                'status'  => 'error',
                'message' => 'Status tidak valid. Pilihan status: aktif, lulus, keluar.',
            ]);
        }

        $this->db->table('anak')->where('id_anak', $id_anak)->update(['status' => $status]);
        $this->anakTahunModel->syncStatusChange($id_anak, $status);

        $statusLabels = [
            'aktif'  => 'Aktif',
            'lulus'  => 'Lulus',
            'keluar' => 'Pindah/Keluar',
        ];

        return $this->response->setStatusCode(200)->setJSON([
            'status'  => 'success',
            'message' => 'Status siswa "' . $existing['nama_anak'] . '" berhasil diubah menjadi ' . ($statusLabels[$status] ?? ucfirst($status)) . '.',
            'data'    => [
                'id_anak' => $id_anak,
                'status'  => $status,
            ],
        ]);
    }

    /**
     * POST /api/admin/anak/(:num)/lanjut-tahun-kedua
     * Melanjutkan siswa Program 2 Tahun ke Tahun Ajaran Kedua (A → B, atau B → tetap B).
     */
    public function anakLanjutTahunKedua($id = null): ResponseInterface
    {
        $id_anak = (int) ($id ?: $this->request->getGet('id'));
        if (! $id_anak) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'ID anak tidak valid',
            ]);
        }

        $input           = $this->getInput();
        $tahunAjaranBaru = trim((string) ($input['tahun_ajaran_baru'] ?? $input['tahun_ajaran'] ?? ''));
        $idKelasBaru     = (int) ($input['id_kelas_baru'] ?? $input['id_kelas'] ?? 0);
        $catatan         = isset($input['catatan']) ? (string) $input['catatan'] : null;

        $res = $this->anakTahunModel->promoteToSecondYear($id_anak, $tahunAjaranBaru, $idKelasBaru, $catatan);
        if (! $res['success']) {
            return $this->response->setStatusCode((int) ($res['code'] ?? 422))->setJSON([
                'status'  => 'error',
                'message' => $res['message'],
            ]);
        }

        return $this->response->setStatusCode(200)->setJSON([
            'status'  => 'success',
            'message' => $res['message'],
            'data'    => $res['data'] ?? [],
        ]);
    }

    // ─── KELAS CRUD (Jumlah Anak & Guru Pendamping Opsional) ──────────────────

    /**
     * GET /api/admin/kelas
     */
    public function kelasIndex(): ResponseInterface
    {
        $cari      = trim((string) ($this->request->getGet('cari') ?? ''));
        $kelasList = $this->kelasModel->getKelasWithDetails($cari);

        $guruList = $this->db->query('SELECT id_guru, nama, username, no_hp, foto FROM guru ORDER BY nama ASC')->getResultArray();

        return $this->response->setStatusCode(200)->setJSON([
            'status'     => 'success',
            'data'       => $kelasList,
            'kelas'      => $kelasList,
            'kelas_list' => $kelasList,
            'guru_list'  => $guruList,
            'guruList'   => $guruList,
        ]);
    }

    /**
     * GET /api/admin/kelas/(:num)
     */
    public function kelasShow($id = null): ResponseInterface
    {
        $id    = (int) ($id ?: $this->request->getGet('id'));
        $kelas = $this->db->query('SELECT * FROM kelas WHERE id_kelas = ?', [$id])->getRowArray();

        if (! $kelas) {
            return $this->response->setStatusCode(404)->setJSON([
                'status'  => 'error',
                'message' => 'Data kelas tidak ditemukan',
            ]);
        }

        $guruList     = $this->db->query('SELECT id_guru, nama, username, no_hp, foto FROM guru ORDER BY nama ASC')->getResultArray();
        $kelasGuru    = $this->db->query('SELECT id_guru FROM kelas_guru WHERE id_kelas = ?', [$id])->getResultArray();
        $selectedGuru = array_map('intval', array_column($kelasGuru, 'id_guru'));

        $data = [
            'kelas'         => $kelas,
            'selected_guru' => $selectedGuru,
            'selectedGuru'  => $selectedGuru,
            'guru_ids'      => $selectedGuru,
            'guru_list'     => $guruList,
            'guruList'      => $guruList,
        ];

        return $this->response->setStatusCode(200)->setJSON(array_merge([
            'status' => 'success',
            'data'   => $data,
        ], $data));
    }

    /**
     * POST /api/admin/kelas
     */
    public function kelasStore(): ResponseInterface
    {
        $input         = $this->getInput();
        $nama_kelas    = trim((string) ($input['nama_kelas'] ?? ''));
        $wali_kelas    = (int) ($input['wali_kelas'] ?? $input['id_wali_kelas'] ?? 0);
        $guru_pengajar = $input['guru'] ?? $input['guru_ids'] ?? $input['selected_guru'] ?? [];

        if (is_string($guru_pengajar)) {
            $decoded       = json_decode($guru_pengajar, true);
            $guru_pengajar = is_array($decoded) ? $decoded : array_filter(explode(',', $guru_pengajar));
        }
        if (! is_array($guru_pengajar)) {
            $guru_pengajar = [];
        }

        if ($nama_kelas === '' || ! $wali_kelas) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'Nama kelas dan wali kelas wajib diisi',
            ]);
        }

        $cek = $this->db->query('SELECT id_kelas FROM kelas WHERE nama_kelas = ?', [$nama_kelas])->getRowArray();
        if ($cek) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'Nama kelas sudah digunakan',
            ]);
        }

        $this->db->transBegin();
        try {
            $this->db->query(
                'INSERT INTO kelas (nama_kelas, id_wali_kelas, id_guru) VALUES (?, ?, ?)',
                [$nama_kelas, $wali_kelas, $wali_kelas]
            );
            $id_kelas = (int) $this->db->insertID();

            // Sinkronkan wali kelas dan guru pendamping (opsional)
            $this->kelasModel->syncKelasDanGuru($id_kelas, $wali_kelas, $guru_pengajar);

            if ($this->db->transStatus() === false) {
                throw new \RuntimeException('Gagal menyimpan kelas');
            }

            $this->db->transCommit();
            return $this->response->setStatusCode(201)->setJSON([
                'status'   => 'success',
                'message'  => "Kelas '$nama_kelas' berhasil ditambahkan",
                'id_kelas' => $id_kelas,
            ]);
        } catch (\Throwable $e) {
            $this->db->transRollback();
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => $e->getMessage(),
            ]);
        }
    }

    /**
     * POST|PUT /api/admin/kelas/(:num)
     */
    public function kelasUpdate($id = null): ResponseInterface
    {
        $input      = $this->getInput();
        $id_kelas   = (int) ($id ?: ($input['id_kelas'] ?? 0));
        $nama_kelas = trim((string) ($input['nama_kelas'] ?? ''));
        $wali_kelas = (int) ($input['id_wali_kelas'] ?? $input['wali_kelas'] ?? 0);
        $guru       = $input['guru'] ?? $input['guru_ids'] ?? $input['selected_guru'] ?? [];

        if (is_string($guru)) {
            $decoded = json_decode($guru, true);
            $guru    = is_array($decoded) ? $decoded : array_filter(explode(',', $guru));
        }
        if (! is_array($guru)) {
            $guru = [];
        }

        if (! $id_kelas || $nama_kelas === '' || ! $wali_kelas) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'Semua data wajib diisi (Nama Kelas dan Wali Kelas)',
            ]);
        }

        $this->db->transBegin();
        try {
            $checkWali = $this->db->query(
                'SELECT id_kelas FROM kelas WHERE id_wali_kelas = ? AND id_kelas != ?',
                [$wali_kelas, $id_kelas]
            )->getRowArray();

            if ($checkWali) {
                throw new \RuntimeException('Guru ini sudah menjadi wali kelas di kelas lain!');
            }

            $this->db->query(
                'UPDATE kelas SET nama_kelas = ?, id_wali_kelas = ?, id_guru = ? WHERE id_kelas = ?',
                [$nama_kelas, $wali_kelas, $wali_kelas, $id_kelas]
            );

            // Sinkronkan guru pengajar (wali kelas wajib, guru pendamping opsional)
            $this->kelasModel->syncKelasDanGuru($id_kelas, $wali_kelas, $guru);

            if ($this->db->transStatus() === false) {
                throw new \RuntimeException('Gagal mengupdate kelas');
            }

            $this->db->transCommit();
            return $this->response->setStatusCode(200)->setJSON([
                'status'  => 'success',
                'message' => 'Data kelas berhasil diupdate',
            ]);
        } catch (\Throwable $e) {
            $this->db->transRollback();
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => $e->getMessage(),
            ]);
        }
    }

    /**
     * DELETE /api/admin/kelas/(:num)
     */
    public function kelasDelete($id = null): ResponseInterface
    {
        $id_kelas = (int) ($id ?: $this->request->getGet('id'));
        if (! $id_kelas) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'ID kelas tidak ditemukan',
            ]);
        }

        $cek = $this->db->query('SELECT * FROM kelas WHERE id_kelas = ?', [$id_kelas])->getRowArray();
        if (! $cek) {
            return $this->response->setStatusCode(404)->setJSON([
                'status'  => 'error',
                'message' => 'Kelas tidak ditemukan',
            ]);
        }

        $this->db->transBegin();
        try {
            $this->db->query('DELETE FROM kelas_guru WHERE id_kelas = ?', [$id_kelas]);
            $this->db->query('UPDATE anak SET id_kelas = NULL WHERE id_kelas = ?', [$id_kelas]);
            $this->db->query('DELETE FROM laporan WHERE id_kelas = ?', [$id_kelas]);
            $this->db->query('DELETE FROM kelas WHERE id_kelas = ?', [$id_kelas]);

            if ($this->db->transStatus() === false) {
                throw new \RuntimeException('Gagal menghapus kelas');
            }

            $this->db->transCommit();
            return $this->response->setStatusCode(200)->setJSON([
                'status'  => 'success',
                'message' => 'Kelas berhasil dihapus',
            ]);
        } catch (\Throwable $e) {
            $this->db->transRollback();
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'Gagal menghapus kelas: ' . $e->getMessage(),
            ]);
        }
    }

    // ─── LAPORAN ─────────────────────────────────────────────────────────────

    /**
     * GET /api/admin/laporan
     */
    public function laporanIndex(): ResponseInterface
    {
        $tahunGet  = $this->request->getGet('tahun');
        $tahun     = ($tahunGet !== null) ? trim((string) $tahunGet) : '';
        $tahunList = $this->db->query('SELECT DISTINCT YEAR(tanggal_laporan) AS tahun FROM laporan ORDER BY tahun DESC')->getResultArray();

        if ($tahun === '' || strtolower($tahun) === 'semua') {
            $sql = "
                SELECT l.*, g.nama AS nama_guru, k.nama_kelas, a.nama_anak
                FROM laporan l
                LEFT JOIN guru g ON l.id_guru = g.id_guru
                LEFT JOIN kelas k ON l.id_kelas = k.id_kelas
                LEFT JOIN anak a ON l.id_anak = a.id_anak
                ORDER BY l.tanggal_laporan DESC
            ";
            $laporan = $this->db->query($sql)->getResultArray();
        } else {
            $sql = "
                SELECT l.*, g.nama AS nama_guru, k.nama_kelas, a.nama_anak
                FROM laporan l
                LEFT JOIN guru g ON l.id_guru = g.id_guru
                LEFT JOIN kelas k ON l.id_kelas = k.id_kelas
                LEFT JOIN anak a ON l.id_anak = a.id_anak
                WHERE YEAR(l.tanggal_laporan) = ?
                ORDER BY l.tanggal_laporan DESC
            ";
            $laporan = $this->db->query($sql, [$tahun])->getResultArray();
        }

        foreach ($laporan as &$row) {
            $row['file_url'] = ! empty($row['file_laporan'])
                ? base_url('assets/uploads/laporan/' . $row['file_laporan'])
                : '';
        }
        unset($row);

        return $this->response->setStatusCode(200)->setJSON([
            'status'       => 'success',
            'data'         => $laporan,
            'laporan'      => $laporan,
            'laporan_list' => $laporan,
            'tahun_list'   => $tahunList,
            'tahunList'    => $tahunList,
            'tahun'        => $tahun,
        ]);
    }

    // ─── PENGATURAN ADMIN ────────────────────────────────────────────────────

    /**
     * GET /api/admin/pengaturan
     */
    public function pengaturanShow(): ResponseInterface
    {
        $admin = $this->getCurrentAdmin();
        unset($admin['password']);

        $settings = [];
        try {
            $rows = $this->db->table('settings')->get()->getResultArray();
            foreach ($rows as $r) {
                $settings[$r['key']] = $r['value'];
            }
        } catch (\Throwable $e) {
        }

        return $this->response->setStatusCode(200)->setJSON([
            'status'   => 'success',
            'data'     => $admin,
            'user'     => $admin,
            'admin'    => $admin,
            'app_name' => 'Monitoring Anak TKA PAUDQU Nurul Yaqin',
            'settings' => $settings,
        ]);
    }

    /**
     * POST /api/admin/pengaturan
     */
    public function pengaturanUpdate(): ResponseInterface
    {
        $admin    = $this->getCurrentAdmin();
        $id_admin = $admin['id_admin'] ?? null;

        if (! $id_admin) {
            return $this->response->setStatusCode(401)->setJSON([
                'status'  => 'error',
                'message' => 'Unauthorized',
            ]);
        }

        $input = $this->getInput();
        $aksi  = (string) ($input['aksi'] ?? '');

        if ($aksi === 'foto') {
            $file = $this->request->getFile('foto');
            if ($file && $file->isValid() && ! $file->hasMoved() && $file->getName() !== '') {
                $ext   = strtolower($file->getClientExtension());
                $valid = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

                if (! in_array($ext, $valid, true)) {
                    return $this->response->setStatusCode(400)->setJSON([
                        'status'  => 'error',
                        'message' => 'Format foto tidak valid (gunakan JPG, PNG, GIF, atau WEBP)',
                    ]);
                }

                if ($file->getSize() > 2 * 1024 * 1024) {
                    return $this->response->setStatusCode(400)->setJSON([
                        'status'  => 'error',
                        'message' => 'Ukuran foto maksimal 2MB',
                    ]);
                }

                $fotoLama  = (string) ($admin['foto'] ?? '');
                $foto      = 'admin_' . time() . '_' . uniqid() . '.' . $ext;
                $targetDir = FCPATH . 'assets/img/';
                if (! is_dir($targetDir)) {
                    mkdir($targetDir, 0775, true);
                }
                $file->move($targetDir, $foto);

                $rootTargetDir = ROOTPATH . 'assets/img/';
                if (realpath($targetDir) !== realpath($rootTargetDir)) {
                    if (! is_dir($rootTargetDir)) {
                        mkdir($rootTargetDir, 0775, true);
                    }
                    @copy($targetDir . $foto, $rootTargetDir . $foto);
                }

                // Hapus foto lama jika bukan default avatar
                if ($fotoLama !== '' && $fotoLama !== 'default-avatar.jpg' && $fotoLama !== $foto) {
                    if (file_exists($targetDir . $fotoLama)) {
                        @unlink($targetDir . $fotoLama);
                    }
                    if (file_exists($rootTargetDir . $fotoLama)) {
                        @unlink($rootTargetDir . $fotoLama);
                    }
                }

                $this->db->query('UPDATE admin SET foto = ? WHERE id_admin = ?', [$foto, $id_admin]);
                try {
                    session()->set('user_foto', $foto);
                } catch (\Throwable $e) {
                }

                return $this->response->setStatusCode(200)->setJSON([
                    'status'   => 'success',
                    'message'  => 'Foto berhasil diperbarui',
                    'foto'     => $foto,
                    'foto_url' => base_url('assets/img/' . rawurlencode($foto)),
                ]);
            }

            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'Tidak ada foto yang diupload',
            ]);
        }

        if ($aksi === 'akun') {
            $nama  = trim((string) ($input['nama'] ?? $admin['nama'] ?? ''));
            $user  = trim((string) ($input['username'] ?? $admin['username'] ?? ''));
            $noHp  = trim((string) ($input['no_hp'] ?? $admin['no_hp'] ?? ''));

            if ($nama === '' || $user === '') {
                return $this->response->setStatusCode(400)->setJSON([
                    'status'  => 'error',
                    'message' => 'Nama dan Username wajib diisi',
                ]);
            }

            $updateAdmin = [
                'nama'     => $nama,
                'username' => $user,
            ];
            if ($this->db->fieldExists('no_hp', 'admin')) {
                $updateAdmin['no_hp'] = $noHp !== '' ? $noHp : null;
            }

            $this->db->table('admin')->where('id_admin', $id_admin)->update($updateAdmin);

            try {
                session()->set([
                    'username'  => $user,
                    'user_nama' => $nama,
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

            $storedPass = (string) ($admin['password'] ?? '');
            if (! password_verify($old, $storedPass) && $old !== $storedPass) {
                return $this->response->setStatusCode(400)->setJSON([
                    'status'  => 'error',
                    'message' => 'Password lama salah',
                ]);
            }

            if (strlen($new) < 6) {
                return $this->response->setStatusCode(400)->setJSON([
                    'status'  => 'error',
                    'message' => 'Password baru minimal 6 karakter',
                ]);
            }

            $hash = password_hash($new, PASSWORD_DEFAULT);
            $this->db->query('UPDATE admin SET password = ? WHERE id_admin = ?', [$hash, $id_admin]);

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

    // ─── PERMINTAAN RESET PASSWORD (OPSI B: ADMIN-ASSISTED RESET) ────────────

    /**
     * GET /api/admin/password-resets
     */
    public function passwordResetsIndex(): ResponseInterface
    {
        $status = $this->request->getGet('status');
        $model  = new PasswordResetRequestModel($this->db);
        $result = $model->getListForAdmin($status !== null ? (string) $status : null);

        return $this->response->setStatusCode(200)->setJSON([
            'status'   => 'success',
            'requests' => $result['requests'],
            'counts'   => $result['counts'],
            'data'     => $result,
        ]);
    }

    /**
     * POST /api/admin/password-resets/(:num)/approve
     */
    public function passwordResetApprove($id = null): ResponseInterface
    {
        $idRequest = (int) $id;
        if ($idRequest <= 0) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'ID permintaan reset password tidak valid.',
            ]);
        }

        $admin   = $this->getCurrentAdmin();
        $idAdmin = (int) ($admin['id_admin'] ?? 0);
        $input   = $this->getInput();
        $catatan = isset($input['catatan_admin']) ? (string) $input['catatan_admin'] : null;

        $model = new PasswordResetRequestModel($this->db);
        $res   = $model->approveRequest($idRequest, $idAdmin, $catatan);

        if (! $res['success']) {
            return $this->response->setStatusCode((int) ($res['code'] ?? 422))->setJSON([
                'status'  => 'error',
                'message' => $res['message'],
            ]);
        }

        return $this->response->setStatusCode(200)->setJSON([
            'status'  => 'success',
            'message' => $res['message'],
            'data'    => $res['data'] ?? [],
        ]);
    }

    /**
     * POST /api/admin/password-resets/(:num)/reject
     */
    public function passwordResetReject($id = null): ResponseInterface
    {
        $idRequest = (int) $id;
        if ($idRequest <= 0) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'ID permintaan reset password tidak valid.',
            ]);
        }

        $admin   = $this->getCurrentAdmin();
        $idAdmin = (int) ($admin['id_admin'] ?? 0);
        $input   = $this->getInput();
        $catatan = isset($input['catatan_admin']) ? (string) $input['catatan_admin'] : null;

        $model = new PasswordResetRequestModel($this->db);
        $res   = $model->rejectRequest($idRequest, $idAdmin, $catatan);

        if (! $res['success']) {
            return $this->response->setStatusCode((int) ($res['code'] ?? 422))->setJSON([
                'status'  => 'error',
                'message' => $res['message'],
            ]);
        }

        return $this->response->setStatusCode(200)->setJSON([
            'status'  => 'success',
            'message' => $res['message'],
        ]);
    }
}
