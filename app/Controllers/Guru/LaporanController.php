<?php

namespace App\Controllers\Guru;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RedirectResponse;

class LaporanController extends BaseController
{
    public function index(): string
    {
        $db = \Config\Database::connect();
        $id_guru = (int) (session('id_guru') ?? session('user_id'));

        $guru = $db->query("SELECT * FROM guru WHERE id_guru = ?", [$id_guru])->getRowArray() ?? [];
        $nama_guru = $guru['nama'] ?? session('user_nama') ?? 'Guru';
        $profile_picture = !empty($guru['foto']) ? $guru['foto'] : 'default-avatar.jpg';
        $user_role = 'Guru';

        $tahun = $this->request->getGet('tahun') !== null ? (string) $this->request->getGet('tahun') : date('Y');

        $tahunList = $db->query("
            SELECT DISTINCT YEAR(tanggal_laporan) AS tahun 
            FROM laporan 
            WHERE id_guru = ? 
            ORDER BY tahun DESC
        ", [$id_guru])->getResultArray();

        if ($tahun === '') {
            $laporan = $db->query("
                SELECT l.*, k.nama_kelas, a.nama_anak 
                FROM laporan l 
                LEFT JOIN kelas k ON l.id_kelas = k.id_kelas 
                LEFT JOIN anak a ON l.id_anak = a.id_anak 
                WHERE l.id_guru = ? 
                ORDER BY l.tanggal_laporan DESC
            ", [$id_guru])->getResultArray();
            $display_year = "Semua Tahun";
        } else {
            $laporan = $db->query("
                SELECT l.*, k.nama_kelas, a.nama_anak 
                FROM laporan l 
                LEFT JOIN kelas k ON l.id_kelas = k.id_kelas 
                LEFT JOIN anak a ON l.id_anak = a.id_anak 
                WHERE l.id_guru = ? 
                AND YEAR(l.tanggal_laporan) = ? 
                ORDER BY l.tanggal_laporan DESC
            ", [$id_guru, $tahun])->getResultArray();
            $display_year = $tahun;
        }

        $totalLaporan = count($laporan);

        return view('guru/laporan-guru', [
            'guru'            => $guru,
            'nama_guru'       => $nama_guru,
            'profile_picture' => $profile_picture,
            'user_role'       => $user_role,
            'tahun'           => $tahun,
            'display_year'    => $display_year,
            'tahunList'       => $tahunList,
            'laporan'         => $laporan,
            'totalLaporan'    => $totalLaporan,
        ]);
    }

    public function create(): string
    {
        $db = \Config\Database::connect();
        $id_guru = (int) (session('id_guru') ?? session('user_id'));

        $guru = $db->query("SELECT * FROM guru WHERE id_guru = ?", [$id_guru])->getRowArray() ?? [];
        $nama_guru = $guru['nama'] ?? session('user_nama') ?? 'Guru';
        $profile_picture = !empty($guru['foto']) ? $guru['foto'] : 'default-avatar.jpg';
        $user_role = 'Guru';

        $kelasList = $db->query("
            SELECT k.* 
            FROM kelas k 
            JOIN kelas_guru kg ON k.id_kelas = kg.id_kelas 
            WHERE kg.id_guru = ?
        ", [$id_guru])->getResultArray();

        $anakList = $db->query("
            SELECT a.* 
            FROM anak a 
            JOIN kelas k ON a.id_kelas = k.id_kelas 
            JOIN kelas_guru kg ON k.id_kelas = kg.id_kelas 
            WHERE kg.id_guru = ? 
            ORDER BY a.nama_anak
        ", [$id_guru])->getResultArray();

        return view('guru/laporan-add', [
            'id_guru'         => $id_guru,
            'guru'            => $guru,
            'nama_guru'       => $nama_guru,
            'profile_picture' => $profile_picture,
            'user_role'       => $user_role,
            'kelasList'       => $kelasList,
            'anakList'        => $anakList,
        ]);
    }

    public function store(): RedirectResponse
    {
        $db = \Config\Database::connect();
        $id_guru  = (int) (session('id_guru') ?? session('user_id'));
        $id_kelas = (int) $this->request->getPost('id_kelas');
        $id_anak  = (int) $this->request->getPost('id_anak');
        $tanggal  = trim((string) $this->request->getPost('tanggal_laporan'));

        if ($id_kelas <= 0 || $id_anak <= 0 || $tanggal === '') {
            return redirect()->to(base_url('guru/laporan-add?error=' . urlencode('Semua data wajib diisi')))
                ->with('error', 'Semua data wajib diisi');
        }

        $today = date('Y-m-d');
        if ($tanggal > $today) {
            return redirect()->to(base_url('guru/laporan-add?error=' . urlencode('Tanggal laporan tidak boleh lebih dari hari ini')))
                ->with('error', 'Tanggal laporan tidak boleh lebih dari hari ini');
        }

        $file = $this->request->getFile('file_laporan');
        if (!$file || !$file->isValid()) {
            return redirect()->to(base_url('guru/laporan-add?error=' . urlencode('File laporan wajib diupload')))
                ->with('error', 'File laporan wajib diupload');
        }

        $allowed = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png'];
        $ext = strtolower($file->getClientExtension());

        if (!in_array($ext, $allowed, true)) {
            return redirect()->to(base_url('guru/laporan-add?error=' . urlencode('Format file tidak diizinkan')))
                ->with('error', 'Format file tidak diizinkan');
        }

        if ($file->getSize() > 10 * 1024 * 1024) {
            return redirect()->to(base_url('guru/laporan-add?error=' . urlencode('Ukuran file maksimal 10MB')))
                ->with('error', 'Ukuran file maksimal 10MB');
        }

        $filename = time() . "_" . basename($file->getClientName());
        $publicFolder = FCPATH . 'assets/uploads/laporan/';
        $rootFolder   = ROOTPATH . 'assets/uploads/laporan/';

        if (!is_dir($publicFolder)) {
            mkdir($publicFolder, 0777, true);
        }

        $file->move($publicFolder, $filename);

        if (realpath($publicFolder) !== realpath($rootFolder)) {
            if (!is_dir($rootFolder)) {
                mkdir($rootFolder, 0777, true);
            }
            @copy($publicFolder . $filename, $rootFolder . $filename);
        }

        $db->query("
            INSERT INTO laporan (id_guru, id_kelas, id_anak, tanggal_laporan, file_laporan)
            VALUES (?, ?, ?, ?, ?)
        ", [$id_guru, $id_kelas, $id_anak, $tanggal, $filename]);

        return redirect()->to(base_url('guru/laporan-guru?success=' . urlencode('Laporan berhasil diupload')))
            ->with('success', 'Laporan berhasil diupload');
    }

    public function delete(): RedirectResponse
    {
        $db = \Config\Database::connect();
        $id_guru = (int) (session('id_guru') ?? session('user_id'));
        $id      = (int) $this->request->getGet('id');

        $data = $db->query("
            SELECT file_laporan FROM laporan WHERE id_laporan = ? AND id_guru = ?
        ", [$id, $id_guru])->getRowArray();

        if (!$data) {
            return redirect()->to(base_url('guru/laporan-guru?error=' . urlencode('Akses ditolak!')))
                ->with('error', 'Akses ditolak!');
        }

        if (!empty($data['file_laporan'])) {
            $p1 = FCPATH . 'assets/uploads/laporan/' . $data['file_laporan'];
            $p2 = ROOTPATH . 'assets/uploads/laporan/' . $data['file_laporan'];
            if (is_file($p1)) {
                @unlink($p1);
            }
            if (is_file($p2)) {
                @unlink($p2);
            }
        }

        $db->query("DELETE FROM laporan WHERE id_laporan = ? AND id_guru = ?", [$id, $id_guru]);

        return redirect()->to(base_url('guru/laporan-guru?success=' . urlencode('Laporan berhasil dihapus')))
            ->with('success', 'Laporan berhasil dihapus');
    }
}
