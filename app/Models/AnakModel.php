<?php

namespace App\Models;

use CodeIgniter\Model;

class AnakModel extends Model
{
    protected $table            = 'anak';
    protected $primaryKey       = 'id_anak';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $beforeDelete     = ['guardBeforeDelete'];
    private string $lastDeleteError = '';
    protected $allowedFields    = [
        'nama_anak',
        'nama_panggilan',
        'jenis_kelamin',
        'status',
        'tahun_ajaran_masuk',
        'program_tk',
        'tempat_lahir',
        'tanggal_lahir',
        'id_kelas',
        'id_ortu',
        'nomor_induk',
        'nisn',
        'username',
        'password',
        'foto',
    ];

    protected $validationRules = [
        'nama_anak'      => 'required|min_length[3]|max_length[100]',
        'nama_panggilan' => 'required|min_length[1]|max_length[30]',
        'jenis_kelamin'  => 'required|in_list[Laki-laki,Perempuan]',
        'status'         => 'permit_empty|in_list[aktif,lulus,keluar]',
        'tempat_lahir'   => 'permit_empty|max_length[50]',
        'tanggal_lahir'  => 'permit_empty|valid_date',
        'nomor_induk'    => 'required|max_length[20]|is_unique[anak.nomor_induk,id_anak,{id_anak}]',
        'nisn'           => 'permit_empty|max_length[25]',
        'username'       => 'required|min_length[3]|max_length[50]|is_unique[anak.username,id_anak,{id_anak}]',
        'id_kelas'       => 'required|is_natural_no_zero',
        'id_ortu'        => 'required|is_natural_no_zero',
    ];

    /**
     * Ambil daftar anak lengkap dengan nama kelas dan nama orang tua.
     */
    public function getAnakWithRelations(?string $cari = null, ?int $idKelas = null, ?string $status = null, ?string $tahunAjaran = null): array
    {
        $builder = $this->db->table('anak a');
        $builder->select('a.*, k.nama_kelas, ot.nama_ortu, ot.nama_ayah, ot.nama_ibu, ot.no_hp AS no_hp_ortu');
        $builder->join('kelas k', 'a.id_kelas = k.id_kelas', 'left');
        $builder->join('orang_tua ot', 'a.id_ortu = ot.id_ortu', 'left');

        if (! empty($cari)) {
            $like = '%' . $this->db->escapeLikeString($cari) . '%';
            $builder->where("(a.nama_anak LIKE '$like' OR a.nama_panggilan LIKE '$like' OR a.nomor_induk LIKE '$like' OR a.nisn LIKE '$like' OR a.username LIKE '$like' OR k.nama_kelas LIKE '$like' OR ot.nama_ortu LIKE '$like' OR ot.nama_ayah LIKE '$like' OR ot.nama_ibu LIKE '$like')", null, false);
        }

        if ($idKelas !== null && $idKelas > 0) {
            $builder->where('a.id_kelas', $idKelas);
        }

        if ($status !== null && $status !== '' && in_array(strtolower($status), ['aktif', 'lulus', 'keluar'], true)) {
            $builder->where('a.status', strtolower($status));
        }

        if ($tahunAjaran !== null && trim($tahunAjaran) !== '') {
            $cleanTa = trim($tahunAjaran);
            if ($this->db->tableExists('anak_tahun_ajaran')) {
                $escapedTa = $this->db->escape($cleanTa);
                $builder->where(
                    "(EXISTS (SELECT 1 FROM anak_tahun_ajaran ata WHERE ata.id_anak = a.id_anak AND ata.tahun_ajaran = {$escapedTa}) OR a.tahun_ajaran_masuk = {$escapedTa})",
                    null,
                    false
                );
            } elseif ($this->db->fieldExists('tahun_ajaran_masuk', 'anak')) {
                $builder->where('a.tahun_ajaran_masuk', $cleanTa);
            }
        }

        $builder->orderBy('a.nama_anak', 'ASC');
        $anakList = $builder->get()->getResultArray();

        // Muat riwayat tahun ajaran seluruh anak dalam 1 query agar efisien
        $riwayatByAnak = [];
        if (! empty($anakList) && $this->db->tableExists('anak_tahun_ajaran')) {
            $ids = array_map(static fn (array $row): int => (int) $row['id_anak'], $anakList);
            $ataRows = $this->db->table('anak_tahun_ajaran r')
                ->select('r.*, k.nama_kelas AS nama_kelas_live')
                ->join('kelas k', 'r.id_kelas = k.id_kelas', 'left')
                ->whereIn('r.id_anak', $ids)
                ->orderBy('r.tahun_ke', 'ASC')
                ->orderBy('r.id_riwayat', 'ASC')
                ->get()
                ->getResultArray();

            foreach ($ataRows as $r) {
                $aid = (int) $r['id_anak'];
                $r['id_riwayat'] = (int) $r['id_riwayat'];
                $r['id_anak']    = $aid;
                $r['id_kelas']   = $r['id_kelas'] !== null ? (int) $r['id_kelas'] : null;
                $r['tahun_ke']   = (int) $r['tahun_ke'];
                $r['nama_kelas'] = ! empty($r['nama_kelas_snapshot'])
                    ? (string) $r['nama_kelas_snapshot']
                    : (! empty($r['nama_kelas_live']) ? (string) $r['nama_kelas_live'] : '-');
                $riwayatByAnak[$aid][] = $r;
            }
        }

        foreach ($anakList as &$a) {
            unset($a['password']);
            $foto          = ! empty($a['foto']) ? $a['foto'] : 'default-avatar.jpg';
            $a['foto']     = $foto;
            $a['foto_url'] = $foto === 'default-avatar.jpg'
                ? base_url('assets/img/default-avatar.jpg')
                : base_url('assets/img/anak/' . $foto);

            $aid  = (int) $a['id_anak'];
            $hist = $riwayatByAnak[$aid] ?? [];
            $latest = ! empty($hist) ? $hist[count($hist) - 1] : null;
            $a['riwayat_tahun_ajaran'] = $hist;
            $a['tahun_ke']             = $latest ? (int) $latest['tahun_ke'] : 1;
            $a['tahun_ajaran_aktif']   = $latest ? (string) $latest['tahun_ajaran'] : (string) ($a['tahun_ajaran_masuk'] ?? '');
        }
        unset($a);

        return $anakList;
    }

    /**
     * Ambil detail lengkap satu anak beserta info orang tua, kelas, dan wali kelas.
     */
    public function getAnakDetail(int $id): ?array
    {
        $anak = $this->find($id);
        if (! $anak) {
            return null;
        }

        unset($anak['password']);
        $foto             = ! empty($anak['foto']) ? $anak['foto'] : 'default-avatar.jpg';
        $anak['foto']     = $foto;
        $anak['foto_url'] = $foto === 'default-avatar.jpg'
            ? base_url('assets/img/default-avatar.jpg')
            : base_url('assets/img/anak/' . $foto);

        $ortu_id   = $anak['id_ortu'] ?? null;
        $ortu      = $ortu_id ? $this->db->table('orang_tua')->where('id_ortu', $ortu_id)->get()->getRowArray() : null;
        $nama_ortu = $ortu ? $ortu['nama_ortu'] : 'Tidak tersedia';

        $kelas_id   = $anak['id_kelas'] ?? null;
        $kelas      = $kelas_id ? $this->db->table('kelas')->where('id_kelas', $kelas_id)->get()->getRowArray() : null;
        $nama_kelas = $kelas ? $kelas['nama_kelas'] : 'Belum ditetapkan';

        $id_guru_wali = $kelas ? ($kelas['id_wali_kelas'] ?? null) : null;
        $guru_wali    = null;
        if ($id_guru_wali) {
            $guru_wali = $this->db->table('guru')->where('id_guru', $id_guru_wali)->get()->getRowArray();
            if ($guru_wali) {
                unset($guru_wali['password'], $guru_wali['username'], $guru_wali['nik']);
                $guru_wali['foto_url'] = base_url('assets/img/' . ($guru_wali['foto'] ?: 'default-avatar.jpg'));
            }
        }

        // Ambil guru pendamping lainnya di kelas ini (jika ada) - tanpa menampilkan NIK atau username guru
        $guru_pendamping = [];
        if ($kelas_id) {
            $pendampingRows = $this->db->query("
                SELECT g.id_guru, g.nama, g.no_hp, g.foto
                FROM kelas_guru kg
                JOIN guru g ON kg.id_guru = g.id_guru
                WHERE kg.id_kelas = ? AND kg.id_guru != ?
                ORDER BY g.nama ASC
            ", [(int) $kelas_id, (int) ($id_guru_wali ?? 0)])->getResultArray();

            foreach ($pendampingRows as &$gp) {
                unset($gp['password'], $gp['username'], $gp['nik']);
                $gp['foto_url'] = base_url('assets/img/' . ($gp['foto'] ?: 'default-avatar.jpg'));
            }
            unset($gp);
            $guru_pendamping = $pendampingRows;
        }

        $riwayatTahun = (new AnakTahunAjaranModel())->getByAnak($id);
        $latestTahun  = ! empty($riwayatTahun) ? $riwayatTahun[count($riwayatTahun) - 1] : null;
        $anak['nama_kelas']         = $nama_kelas;
        $anak['nama_ortu']          = $nama_ortu;
        $anak['tahun_ke']           = $latestTahun ? (int) $latestTahun['tahun_ke'] : 1;
        $anak['tahun_ajaran_aktif'] = $latestTahun ? (string) $latestTahun['tahun_ajaran'] : (string) ($anak['tahun_ajaran_masuk'] ?? '');

        return [
            'anak'                 => $anak,
            'ortu'                 => $ortu,
            'orang_tua'            => $ortu,
            'nama_ortu'            => $nama_ortu,
            'kelas'                => $kelas,
            'nama_kelas'           => $nama_kelas,
            'wali_kelas'           => $guru_wali,
            'guru_wali'            => $guru_wali,
            'guru_pendamping'      => $guru_pendamping,
            'riwayat_tahun_ajaran' => $riwayatTahun,
        ];
    }

    public function getLastDeleteError(): string
    {
        return $this->lastDeleteError;
    }

    /**
     * Cek apakah anak memiliki histori penilaian atau laporan yang dilindungi agar tidak ikut terhapus.
     */
    public function hasProtectedHistory(int $id): ?string
    {
        $modul3Count = (int) $this->db->table('penilaian_umum_header')
            ->where('id_anak', $id)
            ->countAllResults();

        $arsipUmumCount = (int) $this->db->table('penilaian_umum')
            ->where('id_anak', $id)
            ->countAllResults();

        $iqroCount = (int) $this->db->table('penilaian_iqro')
            ->where('id_anak', $id)
            ->countAllResults();

        $abacagaCount = (int) $this->db->table('penilaian_abacaga')
            ->where('id_anak', $id)
            ->countAllResults();

        $laporanCount = (int) $this->db->table('laporan')
            ->where('id_anak', $id)
            ->countAllResults();

        $bagian = [];
        if ($modul3Count > 0) {
            $bagian[] = $modul3Count . ' riwayat penilaian umum';
        }
        if ($arsipUmumCount > 0) {
            $bagian[] = $arsipUmumCount . ' arsip penilaian umum';
        }
        if ($iqroCount > 0) {
            $bagian[] = $iqroCount . ' penilaian Iqro';
        }
        if ($abacagaCount > 0) {
            $bagian[] = $abacagaCount . ' penilaian Abacaga';
        }
        if ($laporanCount > 0) {
            $bagian[] = $laporanCount . ' laporan perkembangan';
        }

        if (empty($bagian)) {
            return null;
        }

        return 'Data anak tidak dapat dihapus karena masih memiliki histori penting (' . implode(', ', $bagian) . ').';
    }

    /**
     * Guard level Model untuk memblokir penghapusan langsung anak yang memiliki histori dilindungi.
     */
    protected function guardBeforeDelete(array $eventData): array
    {
        $ids = $eventData['id'] ?? [];
        if (empty($ids) || ! is_array($ids)) {
            return $eventData;
        }

        foreach ($ids as $id) {
            $reason = $this->hasProtectedHistory((int) $id);
            if ($reason !== null) {
                $this->lastDeleteError = $reason;
                throw new \RuntimeException($reason);
            }
        }

        return $eventData;
    }

    /**
     * Hapus anak secara aman dalam database transaction.
     * Menolak penghapusan apabila anak sudah memiliki riwayat penilaian atau laporan.
     */
    public function deleteWithRelations(int $id): bool
    {
        $this->lastDeleteError = '';

        $protectedReason = $this->hasProtectedHistory($id);
        if ($protectedReason !== null) {
            $this->lastDeleteError = $protectedReason;
            return false;
        }

        $this->db->transBegin();
        try {
            if ($this->db->tableExists('anak_tahun_ajaran')) {
                $this->db->table('anak_tahun_ajaran')->where('id_anak', $id)->delete();
            }
            $this->delete($id);

            if ($this->db->transStatus() === false) {
                $this->db->transRollback();
                return false;
            }

            $this->db->transCommit();
            return true;
        } catch (\Throwable $e) {
            $this->db->transRollback();
            $this->lastDeleteError = $e->getMessage();
            return false;
        }
    }
}

