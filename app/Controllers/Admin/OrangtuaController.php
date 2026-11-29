<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use CodeIgniter\Database\BaseConnection;

class OrangtuaController extends BaseController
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
                SELECT orang_tua.*, COUNT(anak.id_anak) AS jumlah_anak
                FROM orang_tua
                LEFT JOIN anak ON orang_tua.id_ortu = anak.id_ortu
                WHERE orang_tua.nama_ortu LIKE ? ESCAPE '!'
                   OR orang_tua.email LIKE ? ESCAPE '!'
                   OR orang_tua.no_hp LIKE ? ESCAPE '!'
                   OR orang_tua.alamat LIKE ? ESCAPE '!'
                GROUP BY orang_tua.id_ortu
                ORDER BY orang_tua.nama_ortu ASC
            ";
            $orangtua = $this->db->query($sql, [$like, $like, $like, $like])->getResultArray();
        } else {
            $sql = "
                SELECT orang_tua.*, COUNT(anak.id_anak) AS jumlah_anak
                FROM orang_tua
                LEFT JOIN anak ON orang_tua.id_ortu = anak.id_ortu
                GROUP BY orang_tua.id_ortu
                ORDER BY orang_tua.nama_ortu ASC
            ";
            $orangtua = $this->db->query($sql)->getResultArray();
        }

        $data['orangtua'] = $orangtua;
        $data['cari']     = $cari;

        return view('admin/orangtua', $data);
    }

    public function create(): string
    {
        $data = $this->getAdminUserData();
        return view('admin/orangtua-add', $data);
    }

    public function store()
    {
        $nama   = trim((string) $this->request->getPost('nama_ortu'));
        $email  = trim((string) $this->request->getPost('email'));
        $no_hp  = trim((string) $this->request->getPost('no_hp'));
        $alamat = trim((string) $this->request->getPost('alamat'));

        $ok = $this->db->query(
            'INSERT INTO orang_tua (nama_ortu, email, no_hp, alamat) VALUES (?, ?, ?, ?)',
            [$nama, $email, $no_hp, $alamat]
        );

        if ($ok) {
            return redirect()->to(base_url('admin/orangtua?success=' . urlencode('Data berhasil ditambahkan')))
                ->with('success', 'Data berhasil ditambahkan');
        }

        return redirect()->to(base_url('admin/orangtua?error=' . urlencode('Gagal menambah data')))
            ->with('error', 'Gagal menambah data');
    }

    public function edit()
    {
        $id = $this->request->getGet('id');
        if (! $id) {
            return redirect()->to(base_url('admin/orangtua'));
        }

        $ot = $this->db->query('SELECT * FROM orang_tua WHERE id_ortu = ?', [$id])->getRowArray();
        if (! $ot) {
            return redirect()->to(base_url('admin/orangtua?error=' . urlencode('Data orang tua tidak ditemukan')))
                ->with('error', 'Data orang tua tidak ditemukan');
        }

        $anakList = $this->db->query('SELECT * FROM anak WHERE id_ortu = ?', [$id])->getResultArray();

        $data             = $this->getAdminUserData();
        $data['ot']       = $ot;
        $data['anakList'] = $anakList;

        return view('admin/orangtua-edit', $data);
    }

    public function update()
    {
        $id     = $this->request->getPost('id_ortu');
        $nama   = trim((string) $this->request->getPost('nama_ortu'));
        $email  = trim((string) $this->request->getPost('email'));
        $no_hp  = trim((string) $this->request->getPost('no_hp'));
        $alamat = trim((string) $this->request->getPost('alamat'));

        if (! $id) {
            return redirect()->to(base_url('admin/orangtua'));
        }

        $ok = $this->db->query(
            'UPDATE orang_tua SET nama_ortu = ?, email = ?, no_hp = ?, alamat = ? WHERE id_ortu = ?',
            [$nama, $email, $no_hp, $alamat, $id]
        );

        if ($ok) {
            return redirect()->to(base_url('admin/orangtua?success=' . urlencode('Data berhasil diupdate')))
                ->with('success', 'Data berhasil diupdate');
        }

        return redirect()->to(base_url('admin/orangtua?error=' . urlencode('Gagal update data')))
            ->with('error', 'Gagal update data');
    }

    public function delete()
    {
        $id_ortu = (int) $this->request->getGet('id');
        if (! $id_ortu) {
            return redirect()->to(base_url('admin/orangtua?error=' . urlencode('ID tidak ditemukan')))
                ->with('error', 'ID tidak ditemukan');
        }

        $anakModel = new \App\Models\AnakModel();
        $anakList  = $this->db->table('anak')->select('id_anak, nama_anak, foto')->where('id_ortu', $id_ortu)->get()->getResultArray();

        foreach ($anakList as $anak) {
            $reason = $anakModel->hasProtectedHistory((int) $anak['id_anak']);
            if ($reason !== null) {
                $msg = 'Data orang tua tidak dapat dihapus karena anak "' . $anak['nama_anak'] . '" dilindungi: ' . $reason;
                return redirect()->to(base_url('admin/orangtua?error=' . urlencode($msg)))
                    ->with('error', $msg);
            }
        }

        $this->db->transBegin();
        try {
            foreach ($anakList as $anak) {
                if (! $anakModel->deleteWithRelations((int) $anak['id_anak'])) {
                    throw new \RuntimeException($anakModel->getLastDeleteError() ?: 'Gagal menghapus anak terkait.');
                }
            }
            $this->db->query('DELETE FROM orang_tua WHERE id_ortu = ?', [$id_ortu]);
            if ($this->db->transStatus() === false) {
                throw new \RuntimeException('Gagal menghapus data orang tua.');
            }
            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            return redirect()->to(base_url('admin/orangtua?error=' . urlencode($e->getMessage())))
                ->with('error', $e->getMessage());
        }

        foreach ($anakList as $anak) {
            $foto = trim((string) ($anak['foto'] ?? ''));
            if ($foto !== '' && $foto !== 'default-avatar.jpg') {
                if (file_exists(FCPATH . 'assets/img/anak/' . $foto)) {
                    @unlink(FCPATH . 'assets/img/anak/' . $foto);
                }
                if (file_exists(ROOTPATH . 'assets/img/anak/' . $foto)) {
                    @unlink(ROOTPATH . 'assets/img/anak/' . $foto);
                }
            }
        }

        return redirect()->to(base_url('admin/orangtua?success=' . urlencode('Data orang tua berhasil dihapus')))
            ->with('success', 'Data orang tua berhasil dihapus');
    }
}
