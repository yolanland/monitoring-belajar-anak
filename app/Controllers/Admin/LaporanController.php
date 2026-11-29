<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use CodeIgniter\Database\BaseConnection;

class LaporanController extends BaseController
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

        $tahunGet  = $this->request->getGet('tahun');
        $tahun     = ($tahunGet !== null) ? (string) $tahunGet : date('Y');
        $tahunList = $this->db->query('SELECT DISTINCT YEAR(tanggal_laporan) AS tahun FROM laporan ORDER BY tahun DESC')->getResultArray();

        if ($tahun === '') {
            $sql = "
                SELECT l.*, g.nama AS nama_guru, k.nama_kelas, a.nama_anak
                FROM laporan l
                LEFT JOIN guru g ON l.id_guru = g.id_guru
                LEFT JOIN kelas k ON l.id_kelas = k.id_kelas
                LEFT JOIN anak a ON l.id_anak = a.id_anak
                ORDER BY l.tanggal_laporan DESC
            ";
            $laporan      = $this->db->query($sql)->getResultArray();
            $display_year = 'Semua Tahun';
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
            $laporan      = $this->db->query($sql, [$tahun])->getResultArray();
            $display_year = 'Tahun ' . $tahun;
        }

        $data['tahun']        = $tahun;
        $data['tahunList']    = $tahunList;
        $data['laporan']      = $laporan;
        $data['totalLaporan'] = count($laporan);
        $data['display_year'] = $display_year;

        return view('admin/laporan', $data);
    }
}
