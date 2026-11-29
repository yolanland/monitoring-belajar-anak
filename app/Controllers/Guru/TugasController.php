<?php

namespace App\Controllers\Guru;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RedirectResponse;

class TugasController extends BaseController
{
    public function index(): string
    {
        $db = \Config\Database::connect();
        $id_guru = (int) (session('id_guru') ?? session('user_id'));

        $guru = $db->query("SELECT * FROM guru WHERE id_guru = ?", [$id_guru])->getRowArray() ?? [];
        $nama_guru = $guru['nama'] ?? session('user_nama') ?? 'Guru';
        $profile_picture = !empty($guru['foto']) ? $guru['foto'] : 'default-avatar.jpg';
        $user_role = 'Guru';

        // Update status otomatis
        $db->query("UPDATE tugas SET status = 'selesai' WHERE deadline < NOW()");

        $tugasList = $db->query("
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

        $totalTugas = count($tugasList);

        $berlangsung = (int) ($db->query("
            SELECT COUNT(*) as total 
            FROM tugas 
            WHERE id_guru = ? AND status != 'selesai'
        ", [$id_guru])->getRowArray()['total'] ?? 0);

        return view('guru/tugas-anak', [
            'guru'            => $guru,
            'nama_guru'       => $nama_guru,
            'profile_picture' => $profile_picture,
            'user_role'       => $user_role,
            'tugasList'       => $tugasList,
            'totalTugas'      => $totalTugas,
            'berlangsung'     => $berlangsung,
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

        $kelas = $db->query("
            SELECT k.* 
            FROM kelas k 
            JOIN kelas_guru kg ON k.id_kelas = kg.id_kelas 
            WHERE kg.id_guru = ? 
            ORDER BY k.nama_kelas ASC
        ", [$id_guru])->getResultArray();

        $defaultDeadline = date('Y-m-d\T15:00', strtotime('+1 day'));

        return view('guru/tugas-add', [
            'id_guru'         => $id_guru,
            'guru'            => $guru,
            'nama_guru'       => $nama_guru,
            'profile_picture' => $profile_picture,
            'user_role'       => $user_role,
            'kelas'           => $kelas,
            'defaultDeadline' => $defaultDeadline,
        ]);
    }

    public function store(): RedirectResponse
    {
        $db = \Config\Database::connect();
        $id_guru = (int) (session('id_guru') ?? session('user_id'));

        $judul     = trim((string) $this->request->getPost('judul'));
        $deskripsi = trim((string) $this->request->getPost('deskripsi'));
        $id_kelas  = (int) $this->request->getPost('id_kelas');
        $deadline  = (string) $this->request->getPost('deadline');

        $errors = [];

        if ($judul === '') {
            $errors[] = "Judul tugas wajib diisi";
        }

        if ($id_kelas === 0) {
            $errors[] = "Kelas wajib dipilih";
        }

        if ($deadline === '') {
            $errors[] = "Deadline wajib diisi";
        } else {
            try {
                $deadline_dt = new \DateTime($deadline);
                $min_dt = new \DateTime('+1 hour');
                if ($deadline_dt < $min_dt) {
                    $errors[] = "Deadline minimal 1 jam dari sekarang";
                }
            } catch (\Exception $e) {
                $errors[] = "Format deadline tidak valid";
            }
        }

        $cekKelas = $db->query("
            SELECT 1 FROM kelas_guru 
            WHERE id_guru = ? AND id_kelas = ?
        ", [$id_guru, $id_kelas])->getRowArray();

        if (!$cekKelas) {
            $errors[] = "Anda tidak mengajar kelas ini";
        }

        if ($errors) {
            $msg = implode(', ', $errors);
            return redirect()->to(base_url('guru/tugas-add?error=' . urlencode($msg)))
                ->with('error', $msg);
        }

        $status = 'sedang berlangsung';

        $db->query("
            INSERT INTO tugas 
            (id_guru, id_kelas, judul, deskripsi, deadline, status)
            VALUES (?, ?, ?, ?, ?, ?)
        ", [$id_guru, $id_kelas, $judul, $deskripsi, $deadline, $status]);

        return redirect()->to(base_url('guru/tugas-anak?success=' . urlencode('Tugas berhasil ditambahkan')))
            ->with('success', 'Tugas berhasil ditambahkan');
    }

    public function edit(): string|RedirectResponse
    {
        $db = \Config\Database::connect();
        $id_guru = (int) (session('id_guru') ?? session('user_id'));

        $id_tugas = (int) $this->request->getGet('id');
        if ($id_tugas <= 0) {
            return redirect()->to(base_url('guru/tugas-anak?error=' . urlencode('ID tugas tidak valid')))
                ->with('error', 'ID tugas tidak valid');
        }

        $tugas = $db->query("
            SELECT * FROM tugas 
            WHERE id_tugas = ? 
            AND id_guru = ?
        ", [$id_tugas, $id_guru])->getRowArray();

        if (!$tugas) {
            return redirect()->to(base_url('guru/tugas-anak?error=' . urlencode('Tugas tidak ditemukan atau bukan milik Anda')))
                ->with('error', 'Tugas tidak ditemukan atau bukan milik Anda');
        }

        $guru = $db->query("SELECT * FROM guru WHERE id_guru = ?", [$id_guru])->getRowArray() ?? [];
        $nama_guru = $guru['nama'] ?? session('user_nama') ?? 'Guru';
        $profile_picture = !empty($guru['foto']) ? $guru['foto'] : 'default-avatar.jpg';
        $user_role = 'Guru';

        $kelas = $db->query("
            SELECT k.* 
            FROM kelas k 
            JOIN kelas_guru kg ON k.id_kelas = kg.id_kelas 
            WHERE kg.id_guru = ? 
            ORDER BY k.nama_kelas ASC
        ", [$id_guru])->getResultArray();

        $deadline_formatted = date('Y-m-d\TH:i', strtotime($tugas['deadline']));

        return view('guru/tugas-edit', [
            'id_guru'            => $id_guru,
            'guru'               => $guru,
            'nama_guru'          => $nama_guru,
            'profile_picture'    => $profile_picture,
            'user_role'          => $user_role,
            'tugas'              => $tugas,
            'kelas'              => $kelas,
            'deadline_formatted' => $deadline_formatted,
        ]);
    }

    public function update(): RedirectResponse
    {
        $db = \Config\Database::connect();
        $id_guru  = (int) (session('id_guru') ?? session('user_id'));
        $id_tugas = (int) $this->request->getPost('id_tugas');

        $judul     = trim((string) $this->request->getPost('judul'));
        $deskripsi = trim((string) $this->request->getPost('deskripsi'));
        $id_kelas  = (int) $this->request->getPost('id_kelas');
        $deadline  = (string) $this->request->getPost('deadline');

        $db->query("
            UPDATE tugas SET
                judul = ?,
                deskripsi = ?,
                id_kelas = ?,
                deadline = ?,
                status = IF(? < NOW(), 'selesai', 'sedang berlangsung')
            WHERE id_tugas = ?
            AND id_guru = ?
        ", [$judul, $deskripsi, $id_kelas, $deadline, $deadline, $id_tugas, $id_guru]);

        return redirect()->to(base_url('guru/tugas-anak?success=' . urlencode('Tugas berhasil diperbarui')))
            ->with('success', 'Tugas berhasil diperbarui');
    }

    public function delete(): RedirectResponse
    {
        $db = \Config\Database::connect();
        $id_guru  = (int) (session('id_guru') ?? session('user_id'));
        $id_tugas = (int) $this->request->getGet('id');

        $db->query("
            DELETE FROM tugas 
            WHERE id_tugas = ? AND id_guru = ?
        ", [$id_tugas, $id_guru]);

        return redirect()->to(base_url('guru/tugas-anak?success=' . urlencode('Tugas berhasil dihapus')))
            ->with('success', 'Tugas berhasil dihapus');
    }
}
