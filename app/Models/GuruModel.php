<?php

namespace App\Models;

use CodeIgniter\Model;

class GuruModel extends Model
{
    protected $table            = 'guru';
    protected $primaryKey       = 'id_guru';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'nama',
        'username',
        'nik',
        'tempat_lahir',
        'tanggal_lahir',
        'jenis_kelamin',
        'no_hp',
        'password',
        'foto',
    ];

    protected $validationRules = [
        'nama'          => 'required|min_length[2]|max_length[100]',
        'username'      => 'required|min_length[3]|max_length[50]|is_unique[guru.username,id_guru,{id_guru}]',
        'nik'           => 'permit_empty|max_length[25]',
        'tempat_lahir'  => 'permit_empty|max_length[50]',
        'tanggal_lahir' => 'permit_empty|valid_date',
        'jenis_kelamin' => 'permit_empty|in_list[Laki-laki,Perempuan]',
        'no_hp'         => 'permit_empty|max_length[20]',
    ];

    /**
     * Ambil data guru dengan filter pencarian nama, username, no_hp, atau nik.
     */
    public function getGurusWithSearch(?string $cari = null): array
    {
        $builder = $this->builder();
        if (! empty($cari)) {
            $like = '%' . $this->db->escapeLikeString($cari) . '%';
            $builder->where("(nama LIKE '$like' OR username LIKE '$like' OR no_hp LIKE '$like' OR nik LIKE '$like')", null, false);
        }
        $builder->orderBy('nama', 'ASC');
        $gurus = $builder->get()->getResultArray();

        foreach ($gurus as &$g) {
            unset($g['password']);
            $foto          = ! empty($g['foto']) ? $g['foto'] : 'default-avatar.jpg';
            $g['foto']     = $foto;
            $g['foto_url'] = base_url('assets/img/' . $foto);

            // Ambil daftar kelas yang diampu oleh guru (Wali maupun Pendamping)
            $id_guru = (int) $g['id_guru'];
            $kelasRows = $this->db->query("
                SELECT k.id_kelas, k.nama_kelas,
                       CASE WHEN k.id_wali_kelas = ? THEN 1 ELSE 0 END AS is_wali
                FROM kelas_guru kg
                JOIN kelas k ON kg.id_kelas = k.id_kelas
                WHERE kg.id_guru = ?
                ORDER BY k.nama_kelas ASC
            ", [$id_guru, $id_guru])->getResultArray();

            $g['kelas_list'] = $kelasRows;
            $namaList = [];
            foreach ($kelasRows as $kr) {
                $role = ((int)$kr['is_wali'] === 1) ? 'Wali' : 'Pendamping';
                $namaList[] = $kr['nama_kelas'] . ' (' . $role . ')';
            }
            $g['kelas_text'] = ! empty($namaList) ? implode(', ', $namaList) : 'Belum ada kelas';
        }
        unset($g);

        return $gurus;
    }

    /**
     * Ambil detail data guru beserta kelas yang diajar.
     */
    public function getGuruDetail(int $id): ?array
    {
        $guru = $this->find($id);
        if (! $guru) {
            return null;
        }

        unset($guru['password']);
        $foto             = ! empty($guru['foto']) ? $guru['foto'] : 'default-avatar.jpg';
        $guru['foto']     = $foto;
        $guru['foto_url'] = base_url('assets/img/' . $foto);

        $kelas_diajar = $this->db->query("
            SELECT k.nama_kelas, k.id_kelas, kg.id_kelas_guru
            FROM kelas_guru kg
            JOIN kelas k ON kg.id_kelas = k.id_kelas
            WHERE kg.id_guru = ?
        ", [$id])->getResultArray();

        $nama_kelas_list   = array_column($kelas_diajar, 'nama_kelas');
        $kelas_diajar_text = ! empty($nama_kelas_list) ? implode(', ', $nama_kelas_list) : 'Belum ada kelas';

        return [
            'guru'              => $guru,
            'kelas_diajar'      => $kelas_diajar,
            'jumlah_kelas'      => count($kelas_diajar),
            'kelas_diajar_text' => $kelas_diajar_text,
        ];
    }
}

