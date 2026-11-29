<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * SettingSeeder
 *
 * Mengisi data awal tabel settings (idempotent — aman dijalankan berkali-kali).
 * Tidak menyentuh tabel lama.
 */
class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            ['key' => 'nama_instansi',   'value' => 'TKA PAUDQU Nurul Yaqin'],
            ['key' => 'singkatan',       'value' => 'PAUDQU Nurul Yaqin'],
            ['key' => 'alamat',          'value' => 'Bogor, Jawa Barat'],
            ['key' => 'logo_path',       'value' => 'assets/img/logo.png'],
            ['key' => 'tahun_ajaran',    'value' => '2026/2027'],
            ['key' => 'spk_metode',      'value' => 'SAW'],
        ];

        foreach ($defaults as $item) {
            // Idempotent: hanya insert jika key belum ada
            $exists = $this->db->table('settings')
                ->where('key', $item['key'])
                ->countAllResults();

            if ($exists === 0) {
                $this->db->table('settings')->insert([
                    'key'        => $item['key'],
                    'value'      => $item['value'],
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
            }
        }

        echo "SettingSeeder: data pengaturan awal berhasil diisi.\n";
    }
}
