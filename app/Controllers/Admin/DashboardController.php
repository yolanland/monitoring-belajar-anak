<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use CodeIgniter\Database\BaseConnection;

class DashboardController extends BaseController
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

        $data['jumlahGuru']    = (int) ($this->db->query('SELECT COUNT(*) AS total FROM guru')->getRowArray()['total'] ?? 0);
        $data['jumlahOrtu']    = (int) ($this->db->query('SELECT COUNT(*) AS total FROM orang_tua')->getRowArray()['total'] ?? 0);
        $data['jumlahAnak']    = (int) ($this->db->query('SELECT COUNT(*) AS total FROM anak')->getRowArray()['total'] ?? 0);
        $data['jumlahKelas']   = (int) ($this->db->query('SELECT COUNT(*) AS total FROM kelas')->getRowArray()['total'] ?? 0);
        $data['jumlahLaporan'] = (int) ($this->db->query('SELECT COUNT(*) AS total FROM laporan')->getRowArray()['total'] ?? 0);

        return view('admin/dashboard', $data);
    }
}
