<?php

namespace App\Models;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\I18n\Time;

/**
 * UserSessionModel
 *
 * Mengelola sesi login aktif di sisi server (`user_sessions`):
 * - Sliding Idle Timeout : 30 menit (1800 detik) tanpa aktivitas -> otomatis kedaluwarsa.
 * - Absolute Timeout     : 12 jam (43200 detik) batas maksimal sesi per login.
 * - Server Revocation    : Saat Logout atau reset/ganti password, sesi langsung dicabut.
 */
class UserSessionModel
{
    public const IDLE_TIMEOUT_SECONDS     = 1800;  // 30 menit
    public const IDLE_TIMEOUT_MINUTES     = 30;
    public const ABSOLUTE_TIMEOUT_SECONDS = 43200; // 12 jam
    public const TOUCH_THROTTLE_SECONDS   = 30;

    protected BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? \Config\Database::connect();
    }

    public function isTableReady(): bool
    {
        return $this->db->tableExists('user_sessions');
    }

    /**
     * Buat catatan sesi baru saat login berhasil.
     *
     * @return array{jti: string, last_activity: string, expires_at: string, idle_timeout_minutes: int}
     */
    public function createSession(
        string $role,
        int $userId,
        string $username,
        string $ipAddress = '',
        string $userAgent = ''
    ): array {
        $jti          = bin2hex(random_bytes(24));
        $nowTime      = Time::now('Asia/Jakarta');
        $nowSql       = $nowTime->toDateTimeString();
        $expiresAtSql = $nowTime->addSeconds(self::ABSOLUTE_TIMEOUT_SECONDS)->toDateTimeString();

        if ($this->isTableReady()) {
            $this->db->table('user_sessions')->insert([
                'session_jti'   => $jti,
                'user_role'     => $role,
                'user_id'       => $userId,
                'username'      => substr($username, 0, 64),
                'ip_address'    => substr($ipAddress, 0, 45),
                'user_agent'    => substr($userAgent, 0, 255),
                'last_activity' => $nowSql,
                'expires_at'    => $expiresAtSql,
                'is_revoked'    => 0,
                'created_at'    => $nowSql,
                'updated_at'    => $nowSql,
            ]);
        }

        return [
            'jti'                  => $jti,
            'last_activity'        => $nowSql,
            'expires_at'           => $expiresAtSql,
            'idle_timeout_minutes' => self::IDLE_TIMEOUT_MINUTES,
        ];
    }

    /**
     * Validasi sesi aktif berdasarkan `jti` dan perbarui `last_activity` (sliding timeout).
     *
     * @return array{valid: bool, code: string, message: string, session?: array<string, mixed>}
     */
    public function validateAndTouch(string $jti, bool $forceTouch = false): array
    {
        if (! $this->isTableReady()) {
            return ['valid' => true, 'code' => 'OK', 'message' => 'OK'];
        }

        $row = $this->db->table('user_sessions')
            ->where('session_jti', $jti)
            ->get()
            ->getRowArray();

        if (! $row) {
            return [
                'valid'   => false,
                'code'    => 'SESSION_NOT_FOUND',
                'message' => 'Sesi login tidak ditemukan atau telah berakhir. Silakan login kembali.',
            ];
        }

        if ((int) ($row['is_revoked'] ?? 0) === 1) {
            $reason = (string) ($row['revoked_reason'] ?? '');
            $msg    = match ($reason) {
                'idle_timeout'            => 'Sesi Anda telah berakhir karena tidak ada aktivitas selama 30 menit. Silakan login kembali.',
                'absolute_timeout'        => 'Masa berlaku sesi login Anda telah habis. Silakan login kembali.',
                'password_reset_by_admin' => 'Password akun Anda telah direset oleh Admin. Silakan login kembali menggunakan password sementara.',
                'password_changed'        => 'Password akun Anda telah diubah. Silakan login kembali.',
                default                   => 'Sesi Anda telah berakhir. Silakan login kembali.',
            };

            return [
                'valid'   => false,
                'code'    => $reason === 'idle_timeout' ? 'SESSION_IDLE_TIMEOUT' : 'SESSION_REVOKED',
                'message' => $msg,
            ];
        }

        $nowTime      = Time::now('Asia/Jakarta');
        $now          = $nowTime->getTimestamp();
        $expiresTs    = Time::parse((string) $row['expires_at'], 'Asia/Jakarta')->getTimestamp();
        $lastActiveTs = Time::parse((string) $row['last_activity'], 'Asia/Jakarta')->getTimestamp();

        if ($now > $expiresTs) {
            $this->revokeByJti($jti, 'absolute_timeout');

            return [
                'valid'   => false,
                'code'    => 'SESSION_EXPIRED',
                'message' => 'Masa berlaku sesi login Anda telah habis. Silakan login kembali.',
            ];
        }

        if (($now - $lastActiveTs) > self::IDLE_TIMEOUT_SECONDS) {
            $this->revokeByJti($jti, 'idle_timeout');

            return [
                'valid'   => false,
                'code'    => 'SESSION_IDLE_TIMEOUT',
                'message' => 'Sesi Anda telah berakhir karena tidak ada aktivitas selama 30 menit. Silakan login kembali.',
            ];
        }

        // Perbarui last_activity (sliding timeout) dengan throttle agar hemat query DB
        if ($forceTouch || ($now - $lastActiveTs) >= self::TOUCH_THROTTLE_SECONDS) {
            $nowSql = $nowTime->toDateTimeString();
            $this->db->table('user_sessions')
                ->where('session_jti', $jti)
                ->update([
                    'last_activity' => $nowSql,
                    'updated_at'    => $nowSql,
                ]);
            $row['last_activity'] = $nowSql;
        }

        return [
            'valid'   => true,
            'code'    => 'OK',
            'message' => 'Sesi aktif.',
            'session' => $row,
        ];
    }

    /**
     * Cabut satu sesi berdasarkan `jti` (dipakai saat Logout atau timeout).
     */
    public function revokeByJti(string $jti, string $reason = 'logout'): void
    {
        if (! $this->isTableReady() || trim($jti) === '') {
            return;
        }

        $nowSql = Time::now('Asia/Jakarta')->toDateTimeString();
        $this->db->table('user_sessions')
            ->where('session_jti', $jti)
            ->update([
                'is_revoked'     => 1,
                'revoked_reason' => substr($reason, 0, 64),
                'updated_at'     => $nowSql,
            ]);
    }

    /**
     * Cabut seluruh sesi aktif milik satu pengguna (misalnya saat password direset/diubah).
     */
    public function revokeAllForUser(
        string $role,
        int $userId,
        string $reason = 'password_changed',
        ?string $exceptJti = null
    ): void {
        if (! $this->isTableReady() || $userId <= 0) {
            return;
        }

        $nowSql  = Time::now('Asia/Jakarta')->toDateTimeString();
        $builder = $this->db->table('user_sessions')
            ->where('user_role', $role)
            ->where('user_id', $userId)
            ->where('is_revoked', 0);

        if ($exceptJti !== null && trim($exceptJti) !== '') {
            $builder->where('session_jti !=', $exceptJti);
        }

        $builder->update([
            'is_revoked'     => 1,
            'revoked_reason' => substr($reason, 0, 64),
            'updated_at'     => $nowSql,
        ]);
    }
}
