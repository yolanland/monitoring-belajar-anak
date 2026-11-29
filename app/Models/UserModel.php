<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * UserModel
 *
 * Model untuk tabel users (unified: admin, guru, orangtua).
 * Password TIDAK pernah dikirim ke View atau response publik.
 * Gunakan password_verify() di Controller setelah memanggil findByUsernameOrEmail().
 */
class UserModel extends Model
{
    protected $table         = 'users';
    protected $primaryKey    = 'id';
    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';

    protected $allowedFields = [
        'username',
        'email',
        'password',
        'role',
        'nama',
        'foto',
        'status',
        'must_change_password',
    ];

    protected $validationRules = [
        'username' => 'required|min_length[3]|max_length[100]|is_unique[users.username,id,{id}]',
        'email'    => 'required|valid_email|max_length[150]|is_unique[users.email,id,{id}]',
        'password' => 'required|min_length[8]',
        'role'     => 'required|in_list[admin,guru,orangtua]',
        'nama'     => 'required|min_length[2]|max_length[150]',
    ];

    protected $validationMessages = [
        'username' => [
            'is_unique' => 'Username sudah digunakan.',
        ],
        'email' => [
            'is_unique' => 'Email sudah digunakan.',
        ],
    ];

    /**
     * Cari user berdasarkan username atau email.
     * Mengembalikan array lengkap termasuk password untuk keperluan verifikasi di Controller.
     * Caller WAJIB menggunakan password_verify() dan TIDAK mengirim password ke View.
     *
     * @return array<string, mixed>|null
     */
    public function findByUsernameOrEmail(string $input): ?array
    {
        return $this->where('username', $input)
                    ->orWhere('email', $input)
                    ->first();
    }

    /**
     * Update password user (sudah di-hash sebelum dipanggil).
     */
    public function updatePassword(int $id, string $hash): bool
    {
        return $this->update($id, ['password' => $hash]);
    }

    /**
     * Reset flag wajib ganti password.
     */
    public function clearMustChangePassword(int $id): bool
    {
        return $this->update($id, ['must_change_password' => 0]);
    }
}
