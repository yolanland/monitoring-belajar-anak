<?php

namespace App\Models;

use CodeIgniter\Model;

class OrangTuaModel extends Model
{
    protected $table            = 'orang_tua';
    protected $primaryKey       = 'id_ortu';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'nama_ayah',
        'nama_ibu',
        'nama_ortu',
        'no_hp',
        'alamat',
    ];

    protected $validationRules = [
        'no_hp' => 'permit_empty|max_length[20]',
    ];

    /**
     * Ambil data orang tua beserta jumlah anak terdaftar.
     */
    public function getOrangTuaWithCount(?string $cari = null): array
    {
        $builder = $this->db->table('orang_tua ot');
        $builder->select('ot.id_ortu, ot.nama_ayah, ot.nama_ibu, ot.nama_ortu, ot.no_hp, ot.alamat, COUNT(a.id_anak) AS jumlah_anak');
        $builder->join('anak a', 'ot.id_ortu = a.id_ortu', 'left');

        if (! empty($cari)) {
            $like = '%' . $this->db->escapeLikeString($cari) . '%';
            $builder->where("(ot.nama_ayah LIKE '$like' OR ot.nama_ibu LIKE '$like' OR ot.nama_ortu LIKE '$like' OR ot.no_hp LIKE '$like' OR ot.alamat LIKE '$like')", null, false);
        }

        $builder->groupBy('ot.id_ortu');
        $builder->orderBy('ot.nama_ortu', 'ASC');

        return $builder->get()->getResultArray();
    }

    /**
     * Ambil detail orang tua beserta daftar anak yang terhubung.
     */
    public function getOrangTuaDetail(int $id): ?array
    {
        $ot = $this->find($id);
        if (! $ot) {
            return null;
        }

        $anakList = $this->db->query("
            SELECT a.*, k.nama_kelas
            FROM anak a
            LEFT JOIN kelas k ON a.id_kelas = k.id_kelas
            WHERE a.id_ortu = ?
            ORDER BY a.nama_anak ASC
        ", [$id])->getResultArray();

        foreach ($anakList as &$a) {
            unset($a['password']);
            $foto          = ! empty($a['foto']) ? $a['foto'] : 'default-avatar.jpg';
            $a['foto']     = $foto;
            $a['foto_url'] = $foto === 'default-avatar.jpg'
                ? base_url('assets/img/default-avatar.jpg')
                : base_url('assets/img/anak/' . $foto);
        }

        return [
            'orangtua'  => $ot,
            'ot'        => $ot,
            'anak_list' => $anakList,
            'anakList'  => $anakList,
        ];
    }
}

