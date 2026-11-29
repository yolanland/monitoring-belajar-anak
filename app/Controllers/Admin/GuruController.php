<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use CodeIgniter\Database\BaseConnection;

class GuruController extends BaseController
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
            $sql  = "SELECT * FROM guru WHERE nama LIKE ? ESCAPE '!' OR username LIKE ? ESCAPE '!' OR nip LIKE ? ESCAPE '!' OR email LIKE ? ESCAPE '!'";
            $gurus = $this->db->query($sql, [$like, $like, $like, $like])->getResultArray();
        } else {
            $gurus = $this->db->query('SELECT * FROM guru')->getResultArray();
        }

        $data['gurus'] = $gurus;
        $data['cari']  = $cari;

        return view('admin/guru', $data);
    }

    public function create(): string
    {
        $data = $this->getAdminUserData();
        return view('admin/guru-add', $data);
    }

    public function store()
    {
        $nama     = trim((string) $this->request->getPost('nama'));
        $nip      = trim((string) $this->request->getPost('nip'));
        $username = trim((string) $this->request->getPost('username'));
        $password = trim((string) $this->request->getPost('password'));
        $email    = trim((string) $this->request->getPost('email'));

        if ($nama === '' || $nip === '' || $username === '' || $password === '') {
            return redirect()->to(base_url('admin/guru-add?error=' . urlencode('Semua field wajib diisi')))
                ->with('error', 'Semua field wajib diisi');
        }

        $cek = $this->db->query('SELECT id_guru FROM guru WHERE username = ?', [$username])->getRowArray();
        if ($cek) {
            return redirect()->to(base_url('admin/guru-add?error=' . urlencode('Username sudah digunakan')))
                ->with('error', 'Username sudah digunakan');
        }

        $foto = '';
        $file = $this->request->getFile('foto');
        if ($file && $file->isValid() && ! $file->hasMoved() && $file->getName() !== '') {
            $ext   = strtolower($file->getClientExtension());
            $valid = ['jpg', 'jpeg', 'png', 'gif'];
            if (! in_array($ext, $valid, true)) {
                return redirect()->to(base_url('admin/guru-add?error=' . urlencode('Format foto tidak valid')))
                    ->with('error', 'Format foto tidak valid');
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

        $ok = $this->db->query(
            'INSERT INTO guru (nama, nip, username, password, email, foto) VALUES (?, ?, ?, ?, ?, ?)',
            [$nama, $nip, $username, $hash, $email, $foto]
        );

        if ($ok) {
            return redirect()->to(base_url('admin/guru?success=' . urlencode('Guru berhasil ditambahkan')))
                ->with('success', 'Guru berhasil ditambahkan');
        }

        return redirect()->to(base_url('admin/guru-add?error=' . urlencode('Gagal menambah guru')))
            ->with('error', 'Gagal menambah guru');
    }

    public function edit()
    {
        $id = $this->request->getGet('id');
        if (! $id) {
            return redirect()->to(base_url('admin/guru'));
        }

        $g = $this->db->query('SELECT * FROM guru WHERE id_guru = ?', [$id])->getRowArray();
        if (! $g) {
            return redirect()->to(base_url('admin/guru?error=' . urlencode('Data guru tidak ditemukan')))
                ->with('error', 'Data guru tidak ditemukan');
        }

        $data      = $this->getAdminUserData();
        $data['g'] = $g;

        return view('admin/guru-edit', $data);
    }

    public function update()
    {
        $id_guru = $this->request->getPost('id_guru');
        if (! $id_guru) {
            return redirect()->to(base_url('admin/guru'));
        }

        $nama             = trim((string) $this->request->getPost('nama'));
        $username         = trim((string) $this->request->getPost('username'));
        $email            = trim((string) $this->request->getPost('email'));
        $nip              = trim((string) $this->request->getPost('nip'));
        $foto_lama        = (string) ($this->request->getPost('foto_lama') ?? '');
        $new_password     = (string) ($this->request->getPost('new_password') ?? '');
        $confirm_password = (string) ($this->request->getPost('confirm_password') ?? '');

        $cekUsername = $this->db->query(
            'SELECT id_guru FROM guru WHERE username = ? AND id_guru != ?',
            [$username, $id_guru]
        )->getRowArray();
        if ($cekUsername) {
            return redirect()->to(base_url('admin/guru-edit?id=' . $id_guru . '&error=' . urlencode('Username sudah digunakan oleh guru lain')))
                ->with('error', 'Username sudah digunakan oleh guru lain');
        }

        $cekNip = $this->db->query(
            'SELECT id_guru FROM guru WHERE nip = ? AND id_guru != ?',
            [$nip, $id_guru]
        )->getRowArray();
        if ($cekNip) {
            return redirect()->to(base_url('admin/guru-edit?id=' . $id_guru . '&error=' . urlencode('NIP sudah digunakan oleh guru lain')))
                ->with('error', 'NIP sudah digunakan oleh guru lain');
        }

        if ($email !== '' && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return redirect()->to(base_url('admin/guru-edit?id=' . $id_guru . '&error=' . urlencode('Format email tidak valid')))
                ->with('error', 'Format email tidak valid');
        }

        $hashed_password = null;
        if ($new_password !== '' || $confirm_password !== '') {
            if ($new_password === '' || $confirm_password === '') {
                return redirect()->to(base_url('admin/guru-edit?id=' . $id_guru . '&error=' . urlencode('Harap isi kedua kolom password jika ingin mengubah password')))
                    ->with('error', 'Harap isi kedua kolom password jika ingin mengubah password');
            }
            if ($new_password !== $confirm_password) {
                return redirect()->to(base_url('admin/guru-edit?id=' . $id_guru . '&error=' . urlencode('Password baru dan konfirmasi password tidak sama')))
                    ->with('error', 'Password baru dan konfirmasi password tidak sama');
            }
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        }

        $foto_baru = $foto_lama;
        $file      = $this->request->getFile('foto');
        if ($file && $file->isValid() && ! $file->hasMoved() && $file->getName() !== '') {
            $ext   = strtolower($file->getClientExtension());
            $valid = ['jpg', 'jpeg', 'png', 'gif'];
            if (! in_array($ext, $valid, true)) {
                return redirect()->to(base_url('admin/guru-edit?id=' . $id_guru . '&error=' . urlencode('Format file tidak didukung. Hanya JPG, JPEG, PNG, GIF yang diperbolehkan')))
                    ->with('error', 'Format file tidak didukung. Hanya JPG, JPEG, PNG, GIF yang diperbolehkan');
            }

            if ($file->getSize() > 2097152) {
                return redirect()->to(base_url('admin/guru-edit?id=' . $id_guru . '&error=' . urlencode('Ukuran file terlalu besar. Maksimal 2MB')))
                    ->with('error', 'Ukuran file terlalu besar. Maksimal 2MB');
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
            'nama'     => $nama,
            'username' => $username,
            'email'    => $email,
            'nip'      => $nip,
            'foto'     => $foto_baru,
        ];
        if ($hashed_password !== null) {
            $updateData['password'] = $hashed_password;
        }

        $ok = $this->db->table('guru')->where('id_guru', $id_guru)->update($updateData);
        if ($ok) {
            return redirect()->to(base_url('admin/guru?success=' . urlencode('Data guru berhasil diperbarui')))
                ->with('success', 'Data guru berhasil diperbarui');
        }

        return redirect()->to(base_url('admin/guru-edit?id=' . $id_guru . '&error=' . urlencode('Terjadi kesalahan saat memperbarui data guru')))
            ->with('error', 'Terjadi kesalahan saat memperbarui data guru');
    }

    public function profil()
    {
        $id = $this->request->getGet('id');
        if (! $id) {
            return redirect()->to(base_url('admin/guru'));
        }

        $guru = $this->db->query('SELECT * FROM guru WHERE id_guru = ?', [$id])->getRowArray();
        if (! $guru) {
            return redirect()->to(base_url('admin/guru'));
        }

        $kelas_diajar = $this->db->query("
            SELECT k.nama_kelas, k.id_kelas, kg.id_kelas_guru
            FROM kelas_guru kg
            JOIN kelas k ON kg.id_kelas = k.id_kelas
            WHERE kg.id_guru = ?
        ", [$id])->getResultArray();

        $jumlah_kelas    = count($kelas_diajar);
        $nama_kelas_list = [];
        foreach ($kelas_diajar as $kelas) {
            $nama_kelas_list[] = $kelas['nama_kelas'];
        }
        $kelas_diajar_text = ! empty($nama_kelas_list) ? implode(', ', $nama_kelas_list) : 'Belum ada kelas';

        $data                      = $this->getAdminUserData();
        $data['id']                = $id;
        $data['guru']              = $guru;
        $data['kelas_diajar']      = $kelas_diajar;
        $data['jumlah_kelas']      = $jumlah_kelas;
        $data['kelas_diajar_text'] = $kelas_diajar_text;

        return view('admin/guru-profil', $data);
    }

    public function delete()
    {
        $id = (int) $this->request->getGet('id');
        if (! $id) {
            return redirect()->to(base_url('admin/guru?error=' . urlencode('ID tidak ditemukan')))
                ->with('error', 'ID tidak ditemukan');
        }

        $data = $this->db->query('SELECT foto FROM guru WHERE id_guru = ?', [$id])->getRowArray();
        if (! $data) {
            return redirect()->to(base_url('admin/guru?error=' . urlencode('Guru tidak ditemukan')))
                ->with('error', 'Guru tidak ditemukan');
        }

        $cekWali = $this->db->query('SELECT 1 FROM kelas WHERE id_wali_kelas = ?', [$id])->getRowArray();
        if ($cekWali) {
            return redirect()->to(base_url('admin/guru?error=' . urlencode('Guru masih menjadi wali kelas')))
                ->with('error', 'Guru masih menjadi wali kelas');
        }

        $cekGuru = $this->db->query('SELECT 1 FROM kelas_guru WHERE id_guru = ?', [$id])->getRowArray();
        if ($cekGuru) {
            return redirect()->to(base_url('admin/guru?error=' . urlencode('Guru masih terdaftar sebagai pengajar di kelas')))
                ->with('error', 'Guru masih terdaftar sebagai pengajar di kelas');
        }

        $cekLaporan = $this->db->query('SELECT 1 FROM laporan WHERE id_guru = ?', [$id])->getRowArray();
        if ($cekLaporan) {
            return redirect()->to(base_url('admin/guru?error=' . urlencode('Guru tidak bisa dihapus karena sudah memiliki laporan')))
                ->with('error', 'Guru tidak bisa dihapus karena sudah memiliki laporan');
        }

        if (! empty($data['foto']) && $data['foto'] !== 'default-avatar.jpg') {
            if (file_exists(FCPATH . 'assets/img/' . $data['foto'])) {
                @unlink(FCPATH . 'assets/img/' . $data['foto']);
            }
            if (file_exists(ROOTPATH . 'assets/img/' . $data['foto'])) {
                @unlink(ROOTPATH . 'assets/img/' . $data['foto']);
            }
        }

        $this->db->query('DELETE FROM guru WHERE id_guru = ?', [$id]);

        return redirect()->to(base_url('admin/guru?success=' . urlencode('Guru berhasil dihapus')))
            ->with('success', 'Guru berhasil dihapus');
    }
}
