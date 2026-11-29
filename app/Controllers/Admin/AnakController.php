<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use CodeIgniter\Database\BaseConnection;

class AnakController extends BaseController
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
                SELECT anak.*, kelas.nama_kelas, orang_tua.nama_ortu
                FROM anak
                LEFT JOIN kelas ON anak.id_kelas = kelas.id_kelas
                LEFT JOIN orang_tua ON anak.id_ortu = orang_tua.id_ortu
                WHERE anak.nama_anak LIKE ? ESCAPE '!'
                   OR anak.nomor_induk LIKE ? ESCAPE '!'
                   OR anak.username LIKE ? ESCAPE '!'
                   OR kelas.nama_kelas LIKE ? ESCAPE '!'
                   OR orang_tua.nama_ortu LIKE ? ESCAPE '!'
                ORDER BY anak.nama_anak ASC
            ";
            $anak_list = $this->db->query($sql, [$like, $like, $like, $like, $like])->getResultArray();
        } else {
            $sql = "
                SELECT anak.*, kelas.nama_kelas, orang_tua.nama_ortu
                FROM anak
                LEFT JOIN kelas ON anak.id_kelas = kelas.id_kelas
                LEFT JOIN orang_tua ON anak.id_ortu = orang_tua.id_ortu
                ORDER BY anak.nama_anak ASC
            ";
            $anak_list = $this->db->query($sql)->getResultArray();
        }

        $data['anak_list'] = $anak_list;
        $data['cari']      = $cari;

        return view('admin/anak', $data);
    }

    public function create(): string
    {
        $data               = $this->getAdminUserData();
        $data['kelas_list'] = $this->db->query('SELECT * FROM kelas')->getResultArray();
        $data['ortu_list']  = $this->db->query('SELECT * FROM orang_tua')->getResultArray();

        return view('admin/anak-add', $data);
    }

    public function store()
    {
        $nama_anak      = trim((string) $this->request->getPost('nama_anak'));
        $nama_panggilan = trim((string) ($this->request->getPost('nama_panggilan') ?? ''));
        $jenis_kelamin  = trim((string) ($this->request->getPost('jenis_kelamin') ?? ''));
        $nomor_induk    = trim((string) $this->request->getPost('nomor_induk'));
        $username       = trim((string) $this->request->getPost('username'));
        $password       = (string) $this->request->getPost('password');
        $id_kelas       = $this->request->getPost('id_kelas');
        $id_ortu        = $this->request->getPost('id_ortu');

        if ($nama_anak === '' || $nomor_induk === '' || $username === '' || $password === '' || empty($id_kelas) || empty($id_ortu)) {
            return redirect()->to(base_url('admin/anak-add?error=' . urlencode('Semua field wajib diisi')))
                ->with('error', 'Semua field wajib diisi');
        }

        $cekUser = $this->db->query('SELECT id_anak FROM anak WHERE username = ?', [$username])->getRowArray();
        if ($cekUser) {
            return redirect()->to(base_url('admin/anak-add?error=' . urlencode('Username sudah digunakan')))
                ->with('error', 'Username sudah digunakan');
        }

        $cekNomorInduk = $this->db->query('SELECT id_anak FROM anak WHERE nomor_induk = ?', [$nomor_induk])->getRowArray();
        if ($cekNomorInduk) {
            return redirect()->to(base_url('admin/anak-add?error=' . urlencode('Nomor Induk sudah digunakan')))
                ->with('error', 'Nomor Induk sudah digunakan');
        }

        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        $foto_name = '';
        $file      = $this->request->getFile('foto');
        if ($file && $file->isValid() && ! $file->hasMoved() && $file->getName() !== '') {
            $allowed = ['jpg', 'jpeg', 'png'];
            $ext     = strtolower($file->getClientExtension());

            if (! in_array($ext, $allowed, true)) {
                return redirect()->to(base_url('admin/anak-add?error=' . urlencode('Format foto tidak valid')))
                    ->with('error', 'Format foto tidak valid');
            }

            if ($file->getSize() > 2 * 1024 * 1024) {
                return redirect()->to(base_url('admin/anak-add?error=' . urlencode('Ukuran foto max 2MB')))
                    ->with('error', 'Ukuran foto max 2MB');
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

        $ok = $this->db->query("
            INSERT INTO anak
            (nama_anak, nama_panggilan, jenis_kelamin, nomor_induk, username, password, id_kelas, id_ortu, foto)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ", [
            $nama_anak,
            $nama_panggilan,
            $jenis_kelamin,
            $nomor_induk,
            $username,
            $hashed_password,
            $id_kelas,
            $id_ortu,
            $foto_name,
        ]);

        if ($ok) {
            return redirect()->to(base_url('admin/anak?success=' . urlencode('Data anak berhasil ditambahkan')))
                ->with('success', 'Data anak berhasil ditambahkan');
        }

        if ($foto_name !== '') {
            if (file_exists(FCPATH . 'assets/img/anak/' . $foto_name)) {
                @unlink(FCPATH . 'assets/img/anak/' . $foto_name);
            }
            if (file_exists(ROOTPATH . 'assets/img/anak/' . $foto_name)) {
                @unlink(ROOTPATH . 'assets/img/anak/' . $foto_name);
            }
        }

        return redirect()->to(base_url('admin/anak-add?error=' . urlencode('Gagal menyimpan data')))
            ->with('error', 'Gagal menyimpan data');
    }

    public function edit()
    {
        $id_anak = $this->request->getGet('id');
        if (! $id_anak) {
            return redirect()->to(base_url('admin/anak?error=' . urlencode('ID anak tidak valid')))
                ->with('error', 'ID anak tidak valid');
        }

        $anak = $this->db->query('SELECT * FROM anak WHERE id_anak = ?', [$id_anak])->getRowArray();
        if (! $anak) {
            return redirect()->to(base_url('admin/anak?error=' . urlencode('Data anak tidak ditemukan')))
                ->with('error', 'Data anak tidak ditemukan');
        }

        $data               = $this->getAdminUserData();
        $data['anak']       = $anak;
        $data['kelas_list'] = $this->db->query('SELECT * FROM kelas')->getResultArray();
        $data['ortu_list']  = $this->db->query('SELECT * FROM orang_tua')->getResultArray();

        return view('admin/anak-edit', $data);
    }

    public function update()
    {
        $id_anak          = $this->request->getPost('id_anak');
        if (! $id_anak) {
            return redirect()->to(base_url('admin/anak'));
        }

        $nama_anak        = trim((string) $this->request->getPost('nama_anak'));
        $nama_panggilan   = trim((string) ($this->request->getPost('nama_panggilan') ?? ''));
        $jenis_kelamin    = trim((string) ($this->request->getPost('jenis_kelamin') ?? ''));
        $nomor_induk      = trim((string) $this->request->getPost('nomor_induk'));
        $username         = trim((string) $this->request->getPost('username'));
        $id_kelas         = $this->request->getPost('id_kelas');
        $id_ortu          = $this->request->getPost('id_ortu');
        $foto_lama        = (string) ($this->request->getPost('foto_lama') ?? '');
        $new_password     = (string) ($this->request->getPost('new_password') ?? '');
        $confirm_password = (string) ($this->request->getPost('confirm_password') ?? '');

        $checkUser = $this->db->query(
            'SELECT id_anak FROM anak WHERE username = ? AND id_anak != ?',
            [$username, $id_anak]
        )->getRowArray();
        if ($checkUser) {
            return redirect()->to(base_url('admin/anak-edit?id=' . $id_anak . '&error=' . urlencode('Username sudah digunakan oleh anak lain')))
                ->with('error', 'Username sudah digunakan oleh anak lain');
        }

        $checkNomorInduk = $this->db->query(
            'SELECT id_anak FROM anak WHERE nomor_induk = ? AND id_anak != ?',
            [$nomor_induk, $id_anak]
        )->getRowArray();
        if ($checkNomorInduk) {
            return redirect()->to(base_url('admin/anak-edit?id=' . $id_anak . '&error=' . urlencode('Nomor Induk sudah digunakan oleh anak lain')))
                ->with('error', 'Nomor Induk sudah digunakan oleh anak lain');
        }

        $foto_name = $foto_lama;
        $file      = $this->request->getFile('foto');
        if ($file && $file->isValid() && ! $file->hasMoved() && $file->getName() !== '') {
            $allowed_extensions = ['jpg', 'jpeg', 'png'];
            $max_size           = 2 * 1024 * 1024;
            $file_extension     = strtolower($file->getClientExtension());

            if (! in_array($file_extension, $allowed_extensions, true)) {
                return redirect()->to(base_url('admin/anak-edit?id=' . $id_anak . '&error=' . urlencode('Format file harus JPG, JPEG, atau PNG')))
                    ->with('error', 'Format file harus JPG, JPEG, atau PNG');
            }

            if ($file->getSize() > $max_size) {
                return redirect()->to(base_url('admin/anak-edit?id=' . $id_anak . '&error=' . urlencode('Ukuran file maksimal 2MB')))
                    ->with('error', 'Ukuran file maksimal 2MB');
            }

            $foto_name = 'anak_' . time() . '_' . uniqid() . '.' . $file_extension;
            $targetDir = FCPATH . 'assets/img/anak/';
            if (! is_dir($targetDir)) {
                mkdir($targetDir, 0775, true);
            }

            if (! $file->move($targetDir, $foto_name)) {
                return redirect()->to(base_url('admin/anak-edit?id=' . $id_anak . '&error=' . urlencode('Gagal mengupload foto')))
                    ->with('error', 'Gagal mengupload foto');
            }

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
        }

        $hashed_password = null;
        if ($new_password !== '' && $confirm_password !== '') {
            if ($new_password !== $confirm_password) {
                return redirect()->to(base_url('admin/anak?id=' . $id_anak . '&error=' . urlencode('Password baru dan konfirmasi password tidak sama')))
                    ->with('error', 'Password baru dan konfirmasi password tidak sama');
            }

            if (strlen($new_password) < 6) {
                return redirect()->to(base_url('admin/anak-edit?id=' . $id_anak . '&error=' . urlencode('Password minimal 6 karakter')))
                    ->with('error', 'Password minimal 6 karakter');
            }

            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        }

        $updateData = [
            'nama_anak'      => $nama_anak,
            'nama_panggilan' => $nama_panggilan,
            'jenis_kelamin'  => $jenis_kelamin,
            'nomor_induk'    => $nomor_induk,
            'username'       => $username,
            'id_kelas'       => $id_kelas,
            'id_ortu'        => $id_ortu,
            'foto'           => $foto_name,
        ];
        if ($hashed_password !== null) {
            $updateData['password'] = $hashed_password;
        }

        $ok = $this->db->table('anak')->where('id_anak', $id_anak)->update($updateData);
        if ($ok) {
            return redirect()->to(base_url('admin/anak?id=' . $id_anak . '&success=' . urlencode('Data anak berhasil diperbarui')))
                ->with('success', 'Data anak berhasil diperbarui');
        }

        return redirect()->to(base_url('admin/anak-edit?id=' . $id_anak . '&error=' . urlencode('Gagal memperbarui data')))
            ->with('error', 'Gagal memperbarui data');
    }

    public function profil()
    {
        $id = $this->request->getGet('id');
        if (! $id) {
            return redirect()->to(base_url('admin/anak'));
        }

        $anak = $this->db->query('SELECT * FROM anak WHERE id_anak = ?', [$id])->getRowArray();
        if (! $anak) {
            return redirect()->to(base_url('admin/anak'));
        }

        $ortu_id   = $anak['id_ortu'];
        $ortu      = $ortu_id ? $this->db->query('SELECT * FROM orang_tua WHERE id_ortu = ?', [$ortu_id])->getRowArray() : null;
        $nama_ortu = $ortu ? $ortu['nama_ortu'] : 'Tidak tersedia';

        $kelas_id   = $anak['id_kelas'];
        $kelas      = $kelas_id ? $this->db->query('SELECT * FROM kelas WHERE id_kelas = ?', [$kelas_id])->getRowArray() : null;
        $nama_kelas = $kelas ? $kelas['nama_kelas'] : 'Belum ditetapkan';

        $id_guru_wali = $kelas ? ($kelas['id_wali_kelas'] ?? null) : null;
        $guru_wali    = null;
        if ($id_guru_wali) {
            $guru_wali = $this->db->query('SELECT * FROM guru WHERE id_guru = ?', [$id_guru_wali])->getRowArray();
        }

        $ortu_info = [];
        if ($ortu) {
            if (! empty($ortu['email'])) {
                $ortu_info[] = $ortu['email'];
            }
            if (! empty($ortu['no_hp'])) {
                $ortu_info[] = $ortu['no_hp'];
            }
        }
        $ortu_info_text = ! empty($ortu_info) ? implode(' · ', $ortu_info) : 'Tidak ada kontak';

        $data                   = $this->getAdminUserData();
        $data['id']             = $id;
        $data['id_guru_wali']   = $id_guru_wali;
        $data['anak']           = $anak;
        $data['ortu']           = $ortu;
        $data['nama_ortu']      = $nama_ortu;
        $data['kelas']          = $kelas;
        $data['nama_kelas']     = $nama_kelas;
        $data['guru_wali']      = $guru_wali;
        $data['ortu_info_text'] = $ortu_info_text;

        return view('admin/anak-profil', $data);
    }

    public function delete()
    {
        $id_anak = (int) $this->request->getGet('id');
        if (! $id_anak) {
            return redirect()->to(base_url('admin/anak?error=' . urlencode('ID anak tidak ditemukan')))
                ->with('error', 'ID anak tidak ditemukan');
        }

        $cek = $this->db->query('SELECT id_anak, foto FROM anak WHERE id_anak = ?', [$id_anak])->getRowArray();
        if (! $cek) {
            return redirect()->to(base_url('admin/anak?error=' . urlencode('Data anak tidak ditemukan')))
                ->with('error', 'Data anak tidak ditemukan');
        }

        $anakModel       = new \App\Models\AnakModel();
        $protectedReason = $anakModel->hasProtectedHistory($id_anak);
        if ($protectedReason !== null) {
            return redirect()->to(base_url('admin/anak?error=' . urlencode($protectedReason)))
                ->with('error', $protectedReason);
        }

        $ok = $anakModel->deleteWithRelations($id_anak);
        if ($ok) {
            if (! empty($cek['foto']) && $cek['foto'] !== 'default-avatar.jpg') {
                if (file_exists(FCPATH . 'assets/img/anak/' . $cek['foto'])) {
                    @unlink(FCPATH . 'assets/img/anak/' . $cek['foto']);
                }
                if (file_exists(ROOTPATH . 'assets/img/anak/' . $cek['foto'])) {
                    @unlink(ROOTPATH . 'assets/img/anak/' . $cek['foto']);
                }
            }

            return redirect()->to(base_url('admin/anak?success=' . urlencode('Data anak berhasil dihapus')))
                ->with('success', 'Data anak berhasil dihapus');
        }

        $errMsg = $anakModel->getLastDeleteError() ?: 'Gagal menghapus data anak';
        return redirect()->to(base_url('admin/anak?error=' . urlencode($errMsg)))
            ->with('error', $errMsg);
    }
}
