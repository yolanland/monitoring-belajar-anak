<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use CodeIgniter\Database\BaseConnection;

class JadwalController extends BaseController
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
        $data         = $this->getAdminUserData();
        $cari         = trim((string) ($this->request->getGet('cari') ?? ''));
        $filter_kelas = trim((string) ($this->request->getGet('kelas') ?? ''));

        $sql = "
            SELECT j.*, k.nama_kelas, g.nama AS nama_wali_kelas
            FROM jadwal j
            LEFT JOIN kelas k ON j.id_kelas = k.id_kelas
            LEFT JOIN guru g ON k.id_wali_kelas = g.id_guru
            WHERE 1=1
        ";
        $params = [];

        if ($cari !== '') {
            $like    = '%' . $this->db->escapeLikeString($cari) . '%';
            $sql    .= " AND (j.kegiatan LIKE ? ESCAPE '!' OR k.nama_kelas LIKE ? ESCAPE '!' OR g.nama LIKE ? ESCAPE '!')";
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        if ($filter_kelas !== '') {
            $sql     .= ' AND j.id_kelas = ?';
            $params[] = $filter_kelas;
        }

        $sql .= ' ORDER BY j.id_jadwal DESC';

        $jadwalList   = $this->db->query($sql, $params)->getResultArray();
        $kelasOptions = $this->db->query('SELECT * FROM kelas ORDER BY nama_kelas ASC')->getResultArray();

        $data['cari']         = $cari;
        $data['filter_kelas'] = $filter_kelas;
        $data['jadwalList']   = $jadwalList;
        $data['kelasOptions'] = $kelasOptions;

        return view('admin/jadwal', $data);
    }

    public function create(): string
    {
        $data          = $this->getAdminUserData();
        $data['kelas'] = $this->db->query('SELECT * FROM kelas ORDER BY nama_kelas ASC')->getResultArray();

        return view('admin/jadwal-add', $data);
    }

    public function store()
    {
        $id_kelas = trim((string) $this->request->getPost('id_kelas'));
        $kegiatan = trim((string) $this->request->getPost('kegiatan'));

        if ($id_kelas === '' || $kegiatan === '') {
            return redirect()->to(base_url('admin/jadwal-add?error=' . urlencode('Semua field wajib diisi')))
                ->with('error', 'Semua field wajib diisi');
        }

        $ok = $this->db->query(
            'INSERT INTO jadwal (id_kelas, kegiatan) VALUES (?, ?)',
            [$id_kelas, $kegiatan]
        );

        if ($ok) {
            return redirect()->to(base_url('admin/jadwal?success=' . urlencode('Jadwal berhasil ditambahkan')))
                ->with('success', 'Jadwal berhasil ditambahkan');
        }

        return redirect()->to(base_url('admin/jadwal-add?error=' . urlencode('Gagal menambah jadwal')))
            ->with('error', 'Gagal menambah jadwal');
    }

    public function edit()
    {
        $id_jadwal = $this->request->getGet('id');
        if (! $id_jadwal) {
            return redirect()->to(base_url('admin/jadwal?error=' . urlencode('ID jadwal tidak ditemukan')))
                ->with('error', 'ID jadwal tidak ditemukan');
        }

        $jadwal = $this->db->query('SELECT * FROM jadwal WHERE id_jadwal = ?', [$id_jadwal])->getRowArray();
        if (! $jadwal) {
            return redirect()->to(base_url('admin/jadwal?error=' . urlencode('Data jadwal tidak ditemukan')))
                ->with('error', 'Data jadwal tidak ditemukan');
        }

        $data           = $this->getAdminUserData();
        $data['jadwal'] = $jadwal;
        $data['kelas']  = $this->db->query('SELECT * FROM kelas ORDER BY nama_kelas ASC')->getResultArray();

        return view('admin/jadwal-edit', $data);
    }

    public function update()
    {
        $id_jadwal = trim((string) $this->request->getPost('id_jadwal'));
        $id_kelas  = trim((string) $this->request->getPost('id_kelas'));
        $kegiatan  = trim((string) $this->request->getPost('kegiatan'));

        if ($id_jadwal === '' || $id_kelas === '' || $kegiatan === '') {
            return redirect()->to(base_url('admin/jadwal-edit?id=' . $id_jadwal . '&error=' . urlencode('Semua field wajib diisi')))
                ->with('error', 'Semua field wajib diisi');
        }

        $ok = $this->db->query(
            'UPDATE jadwal SET id_kelas = ?, kegiatan = ? WHERE id_jadwal = ?',
            [$id_kelas, $kegiatan, $id_jadwal]
        );

        if ($ok) {
            return redirect()->to(base_url('admin/jadwal?success=' . urlencode('Jadwal berhasil diupdate')))
                ->with('success', 'Jadwal berhasil diupdate');
        }

        return redirect()->to(base_url('admin/jadwal-edit?id=' . $id_jadwal . '&error=' . urlencode('Gagal mengupdate jadwal')))
            ->with('error', 'Gagal mengupdate jadwal');
    }

    public function delete()
    {
        $id = $this->request->getGet('id');
        if (! $id) {
            return redirect()->to(base_url('admin/jadwal?error=' . urlencode('ID jadwal tidak ditemukan')))
                ->with('error', 'ID jadwal tidak ditemukan');
        }

        $cek = $this->db->query('SELECT * FROM jadwal WHERE id_jadwal = ?', [$id])->getRowArray();
        if (! $cek) {
            return redirect()->to(base_url('admin/jadwal?error=' . urlencode('Jadwal tidak ditemukan')))
                ->with('error', 'Jadwal tidak ditemukan');
        }

        $ok = $this->db->query('DELETE FROM jadwal WHERE id_jadwal = ?', [$id]);
        if ($ok) {
            return redirect()->to(base_url('admin/jadwal?success=' . urlencode('Jadwal berhasil dihapus')))
                ->with('success', 'Jadwal berhasil dihapus');
        }

        return redirect()->to(base_url('admin/jadwal?error=' . urlencode('Gagal menghapus jadwal')))
            ->with('error', 'Gagal menghapus jadwal');
    }
}
