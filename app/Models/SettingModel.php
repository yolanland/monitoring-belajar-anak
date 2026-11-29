<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * SettingModel
 *
 * Model key-value store untuk pengaturan aplikasi:
 * nama_instansi, logo_path, alamat, dsb.
 */
class SettingModel extends Model
{
    protected $table         = 'settings';
    protected $primaryKey    = 'id';
    protected $useTimestamps = true;

    protected $allowedFields = ['key', 'value'];

    /**
     * Ambil nilai berdasarkan key.
     */
    public function getValue(string $key): ?string
    {
        $row = $this->where('key', $key)->first();
        return $row ? (string) $row['value'] : null;
    }

    /**
     * Simpan atau perbarui nilai berdasarkan key (upsert).
     */
    public function setValue(string $key, string $value): bool
    {
        $existing = $this->where('key', $key)->first();

        if ($existing) {
            return $this->update($existing['id'], ['value' => $value]);
        }

        return (bool) $this->insert(['key' => $key, 'value' => $value]);
    }
}
