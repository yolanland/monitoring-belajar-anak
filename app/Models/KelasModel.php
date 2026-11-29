<?php

namespace App\Models;

use CodeIgniter\Model;

class KelasModel extends Model
{
    protected $table            = 'kelas';
    protected $primaryKey       = 'id_kelas';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'nama_kelas',
        'id_wali_kelas',
        'id_guru',
    ];

    protected $validationRules = [
        'nama_kelas'    => 'required|min_length[2]|max_length[50]|is_unique[kelas.nama_kelas,id_kelas,{id_kelas}]',
        'id_wali_kelas' => 'required|is_natural_no_zero',
    ];

    /**
     * Ambil daftar kelas lengkap dengan wali kelas, guru pendamping, dan jumlah anak per kelas.
     */
    public function getKelasWithDetails(?string $cari = null): array
    {
        $builder = $this->db->table('kelas k');
        $builder->select('k.*, g.nama AS nama_wali_kelas, g.nama AS nama_wali, (SELECT COUNT(*) FROM anak a WHERE a.id_kelas = k.id_kelas) AS jumlah_anak');
        $builder->join('guru g', 'k.id_wali_kelas = g.id_guru', 'left');

        if (! empty($cari)) {
            $like = '%' . $this->db->escapeLikeString($cari) . '%';
            $builder->where("(k.nama_kelas LIKE '$like' OR g.nama LIKE '$like')", null, false);
        }

        $builder->orderBy('k.nama_kelas', 'ASC');
        $kelasList = $builder->get()->getResultArray();

        foreach ($kelasList as &$k) {
            $id_kelas = (int) $k['id_kelas'];
            $id_wali  = (int) ($k['id_wali_kelas'] ?? 0);

            // Guru pendamping lainnya (selain wali kelas)
            $k['guru_lainnya'] = $this->db->query("
                SELECT g.id_guru, g.nama
                FROM kelas_guru kg
                JOIN guru g ON kg.id_guru = g.id_guru
                WHERE kg.id_kelas = ? AND g.id_guru != ?
                ORDER BY g.nama ASC
            ", [$id_kelas, $id_wali])->getResultArray();

            $allGuruRows   = $this->db->query('SELECT id_guru FROM kelas_guru WHERE id_kelas = ?', [$id_kelas])->getResultArray();
            $k['guru_ids'] = array_map('intval', array_column($allGuruRows, 'id_guru'));
            $k['jumlah_anak'] = (int) ($k['jumlah_anak'] ?? 0);
        }
        unset($k);

        return $kelasList;
    }

    /**
     * Sinkronkan relasi wali kelas dan guru pendamping ke tabel kelas_guru.
     * Guru pendamping lainnya bersifat OPSIONAL.
     */
    public function syncKelasDanGuru(int $id_kelas, int $id_wali_kelas, array $guruPendampingIds = []): bool
    {
        // Pastikan wali kelas selalu masuk ke daftar pengampu kelas
        $allGurus = array_unique(array_merge([$id_wali_kelas], array_map('intval', $guruPendampingIds)));

        // Hapus relasi lama
        $this->db->table('kelas_guru')->where('id_kelas', $id_kelas)->delete();

        // Masukkan relasi baru
        $batch = [];
        foreach ($allGurus as $gid) {
            if ($gid > 0) {
                $batch[] = [
                    'id_kelas' => $id_kelas,
                    'id_guru'  => $gid,
                ];
            }
        }

        if (! empty($batch)) {
            $this->db->table('kelas_guru')->insertBatch($batch);
        }

        return true;
    }
}

