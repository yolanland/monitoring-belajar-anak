<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use CodeIgniter\Database\BaseConnection;

class KelasController extends BaseController
{
    protected BaseConnection $db;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    protected function getAdminUserData(): array
    {
        $userId   = session('user_id') ?? session('id_admin');
        $username = session('username');

        $user = null;
        if ($userId) {
            $user = $this->db->table('admin')->where('id_admin', $userId)->get()->getRowArray();
        }
        if (! $user && $username) {
            $user = $this->db->table('admin')->where('username', $username)->get()->getRowArray();
        }

        $profile_picture = ! empty($user['foto']) ? $user['foto'] : (session('user_foto') ?: 'default-avatar.jpg');
        $nama            = $user['nama'] ?? session('user_nama') ?? 'Admin';
        $user_role       = 'Admin';

        return [
            'user'            => $user ?? [],
            'profile_picture' => $profile_picture,
            'nama'            => $nama,
            'user_role'       => $user_role,
        ];
    }

    public function index(): string
    {
        $data = $this->getAdminUserData();
        $cari = trim((string) ($this->request->getGet('cari') ?? ''));

        if ($cari !== '') {
            $like = '%' . $this->db->escapeLikeString($cari) . '%';
            $sql  = "
                SELECT k.*, g.nama AS nama_wali_kelas, g.nama AS nama_wali, g.nip AS nip_wali
                FROM kelas k
                LEFT JOIN guru g ON k.id_wali_kelas = g.id_guru
                WHERE k.nama_kelas LIKE ? ESCAPE '!'
                   OR g.nama LIKE ? ESCAPE '!'
                ORDER BY k.nama_kelas ASC
            ";
            $kelasList = $this->db->query($sql, [$like, $like])->getResultArray();
        } else {
            $sql = "
                SELECT k.*, g.nama AS nama_wali_kelas, g.nama AS nama_wali, g.nip AS nip_wali
                FROM kelas k
                LEFT JOIN guru g ON k.id_wali_kelas = g.id_guru
                ORDER BY k.nama_kelas ASC
            ";
            $kelasList = $this->db->query($sql)->getResultArray();
        }

        foreach ($kelasList as &$k) {
            $id_kelas = $k['id_kelas'];
            $id_wali  = $k['id_wali_kelas'] ?? 0;
            $k['guru_lainnya'] = $this->db->query(
                'SELECT g.nama FROM kelas_guru kg JOIN guru g ON kg.id_guru = g.id_guru WHERE kg.id_kelas = ? AND g.id_guru != ?',
                [$id_kelas, $id_wali]
            )->getResultArray();
        }
        unset($k);

        $data['kelasList'] = $kelasList;
        $data['cari']      = $cari;

        return view('admin/kelas', $data);
    }

    public function create(): string
    {
        $data             = $this->getAdminUserData();
        $data['guruList'] = $this->db->query('SELECT * FROM guru ORDER BY nama ASC')->getResultArray();

        return view('admin/kelas-add', $data);
    }

    public function store()
    {
        $nama_kelas    = trim((string) $this->request->getPost('nama_kelas'));
        $wali_kelas    = trim((string) $this->request->getPost('wali_kelas'));
        $guru_pengajar = $this->request->getPost('guru') ?? [];
        if (! is_array($guru_pengajar)) {
            $guru_pengajar = [];
        }

        $errors = [];
        if ($nama_kelas === '') {
            $errors[] = 'Nama kelas harus diisi';
        }
        if ($wali_kelas === '') {
            $errors[] = 'Wali kelas harus dipilih';
        }
        if (empty($guru_pengajar)) {
            $errors[] = 'Minimal satu guru pengajar harus dipilih';
        }

        if ($wali_kelas !== '' && ! in_array($wali_kelas, $guru_pengajar)) {
            $guru_pengajar[] = $wali_kelas;
        }

        if (! empty($errors)) {
            $errStr = implode(', ', $errors);
            return redirect()->to(base_url('admin/kelas-add?error=' . urlencode($errStr)))
                ->with('error', $errStr);
        }

        $cek = $this->db->query('SELECT id_kelas FROM kelas WHERE nama_kelas = ?', [$nama_kelas])->getRowArray();
        if ($cek) {
            return redirect()->to(base_url('admin/kelas-add?error=' . urlencode('Nama kelas sudah digunakan')))
                ->with('error', 'Nama kelas sudah digunakan');
        }

        $this->db->transBegin();
        try {
            $this->db->query(
                'INSERT INTO kelas (nama_kelas, id_wali_kelas, id_guru) VALUES (?, ?, ?)',
                [$nama_kelas, $wali_kelas, $wali_kelas]
            );
            $id_kelas = $this->db->insertID();

            foreach ($guru_pengajar as $id_guru) {
                $this->db->query(
                    'INSERT INTO kelas_guru (id_kelas, id_guru) VALUES (?, ?)',
                    [$id_kelas, $id_guru]
                );
            }

            if ($this->db->transStatus() === false) {
                throw new \RuntimeException('Gagal menyimpan kelas');
            }

            $this->db->transCommit();
            $msg = "Kelas '$nama_kelas' berhasil ditambahkan";
            return redirect()->to(base_url('admin/kelas?success=' . urlencode($msg)))
                ->with('success', $msg);
        } catch (\Throwable $e) {
            $this->db->transRollback();
            return redirect()->to(base_url('admin/kelas-add?error=' . urlencode($e->getMessage())))
                ->with('error', $e->getMessage());
        }
    }

    public function edit()
    {
        $id = $this->request->getGet('id');
        if (! $id) {
            return redirect()->to(base_url('admin/kelas?error=' . urlencode('ID kelas tidak valid')))
                ->with('error', 'ID kelas tidak valid');
        }

        $kelas = $this->db->query('SELECT * FROM kelas WHERE id_kelas = ?', [$id])->getRowArray();
        if (! $kelas) {
            return redirect()->to(base_url('admin/kelas?error=' . urlencode('Data kelas tidak ditemukan')))
                ->with('error', 'Data kelas tidak ditemukan');
        }

        $guruList     = $this->db->query('SELECT * FROM guru ORDER BY nama ASC')->getResultArray();
        $kelasGuru    = $this->db->query('SELECT id_guru FROM kelas_guru WHERE id_kelas = ?', [$id])->getResultArray();
        $selectedGuru = array_column($kelasGuru, 'id_guru');

        $data                  = $this->getAdminUserData();
        $data['id']            = $id;
        $data['kelas']         = $kelas;
        $data['guruList']      = $guruList;
        $data['selectedGuru']  = $selectedGuru;
        $data['guru_terpilih'] = $selectedGuru;

        return view('admin/kelas-edit', $data);
    }

    public function update()
    {
        $id_kelas   = $this->request->getPost('id_kelas');
        $nama_kelas = trim((string) $this->request->getPost('nama_kelas'));
        $wali_kelas = trim((string) $this->request->getPost('id_wali_kelas'));
        $guru       = $this->request->getPost('guru') ?? [];
        if (! is_array($guru)) {
            $guru = [];
        }

        if (! $id_kelas) {
            return redirect()->to(base_url('admin/kelas'));
        }

        if ($nama_kelas === '' || $wali_kelas === '' || empty($guru)) {
            return redirect()->to(base_url('admin/kelas-edit?id=' . $id_kelas . '&error=' . urlencode('Semua data harus diisi')))
                ->with('error', 'Semua data harus diisi');
        }

        if (! in_array($wali_kelas, $guru)) {
            $guru[] = $wali_kelas;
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

            $this->db->query('DELETE FROM kelas_guru WHERE id_kelas = ?', [$id_kelas]);

            foreach ($guru as $id_guru) {
                $this->db->query(
                    'INSERT INTO kelas_guru (id_kelas, id_guru) VALUES (?, ?)',
                    [$id_kelas, $id_guru]
                );
            }

            if ($this->db->transStatus() === false) {
                throw new \RuntimeException('Gagal mengupdate kelas');
            }

            $this->db->transCommit();
            return redirect()->to(base_url('admin/kelas?success=' . urlencode('Data kelas berhasil diupdate')))
                ->with('success', 'Data kelas berhasil diupdate');
        } catch (\Throwable $e) {
            $this->db->transRollback();
            return redirect()->to(base_url('admin/kelas-edit?id=' . $id_kelas . '&error=' . urlencode($e->getMessage())))
                ->with('error', $e->getMessage());
        }
    }

    public function delete()
    {
        $id_kelas = $this->request->getGet('id');
        if (! $id_kelas) {
            return redirect()->to(base_url('admin/kelas?error=' . urlencode('ID kelas tidak ditemukan')))
                ->with('error', 'ID kelas tidak ditemukan');
        }

        $cek = $this->db->query('SELECT * FROM kelas WHERE id_kelas = ?', [$id_kelas])->getRowArray();
        if (! $cek) {
            return redirect()->to(base_url('admin/kelas?error=' . urlencode('Kelas tidak ditemukan')))
                ->with('error', 'Kelas tidak ditemukan');
        }

        $this->db->transBegin();
        try {
            $this->db->query('DELETE FROM kelas_guru WHERE id_kelas = ?', [$id_kelas]);
            $this->db->query('UPDATE anak SET id_kelas = NULL WHERE id_kelas = ?', [$id_kelas]);
            $this->db->query('DELETE FROM jadwal WHERE id_kelas = ?', [$id_kelas]);
            $this->db->query('DELETE FROM laporan WHERE id_kelas = ?', [$id_kelas]);
            $this->db->query('DELETE FROM kelas WHERE id_kelas = ?', [$id_kelas]);

            if ($this->db->transStatus() === false) {
                throw new \RuntimeException('Gagal menghapus kelas');
            }

            $this->db->transCommit();
            return redirect()->to(base_url('admin/kelas?success=' . urlencode('Kelas berhasil dihapus')))
                ->with('success', 'Kelas berhasil dihapus');
        } catch (\Throwable $e) {
            $this->db->transRollback();
            $msg = 'Gagal menghapus kelas: ' . $e->getMessage();
            return redirect()->to(base_url('admin/kelas?error=' . urlencode($msg)))
                ->with('error', $msg);
        }
    }
}
