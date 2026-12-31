<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * SpkPerhitunganModel
 *
 * Membaca riwayat perhitungan SAW, detail rekomendasi maksimal 7 aspek per anak,
 * serta matriks rincian nilai alternatif (`x_ij`, `r_ij`, `V_i`) untuk Guru, Admin (read-only),
 * dan Orang Tua (khusus anak yang terhubung).
 */
class SpkPerhitunganModel extends Model
{
    protected $table            = 'spk_perhitungan';
    protected $primaryKey       = 'id_perhitungan';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';

    /**
     * Mengambil detail lengkap satu proses perhitungan SAW beserta 7 aspek & seluruh kandidat alternatif.
     *
     * @return ?array<string, mixed>
     */
    public function getPerhitunganDetail(int $idPerhitungan, bool $includeAllAlternatives = true): ?array
    {
        $header = $this->db->table($this->table . ' p')
            ->select('p.*, a.id_kelas, pu.tanggal_nilai, k_konf.nama_konfigurasi, k_konf.status_validasi AS status_konfigurasi')
            ->join('anak a', 'p.id_anak = a.id_anak', 'left')
            ->join('penilaian_umum_header pu', 'p.id_penilaian = pu.id_penilaian', 'left')
            ->join('spk_konfigurasi_saw k_konf', 'p.id_konfigurasi = k_konf.id_konfigurasi', 'left')
            ->where('p.id_perhitungan', $idPerhitungan)
            ->get()
            ->getRowArray();

        if (! $header) {
            return null;
        }

        $details = $this->db->table('spk_rekomendasi_detail d')
            ->select('d.*, k.tujuan_pembelajaran, k.alat_bahan, k.langkah_pelaksanaan, k.hasil_diharapkan, k.is_active AS kegiatan_masih_aktif')
            ->join('kegiatan k', 'd.id_kegiatan = k.id_kegiatan', 'left')
            ->where('d.id_perhitungan', $idPerhitungan)
            ->orderBy('d.urutan_aspek', 'ASC')
            ->orderBy('d.id_aspek', 'ASC')
            ->get()
            ->getResultArray();

        $altByRekId = [];
        if ($includeAllAlternatives && ! empty($details)) {
            $altRows = $this->db->table('spk_perhitungan_alternatif')
                ->where('id_perhitungan', $idPerhitungan)
                ->orderBy('id_aspek', 'ASC')
                ->orderBy('status_kelengkapan', 'ASC')
                ->orderBy('peringkat_aspek', 'ASC')
                ->orderBy('id_kegiatan', 'ASC')
                ->get()
                ->getResultArray();

            foreach ($altRows as $ar) {
                $ar['id_alt_hasil']            = (int) $ar['id_alt_hasil'];
                $ar['id_kegiatan']             = (int) $ar['id_kegiatan'];
                $ar['bobot_relevansi_aspek']   = (float) $ar['bobot_relevansi_aspek'];
                $ar['nilai_preferensi']        = $ar['nilai_preferensi'] !== null ? (float) $ar['nilai_preferensi'] : null;
                $ar['peringkat_aspek']         = $ar['peringkat_aspek'] !== null ? (int) $ar['peringkat_aspek'] : null;
                $ar['is_terpilih']             = (int) $ar['is_terpilih'];
                $ar['kriteria_kurang']         = json_decode((string) ($ar['kriteria_kurang_json'] ?? '[]'), true) ?: [];
                $ar['nilai_awal']              = json_decode((string) ($ar['nilai_awal_json'] ?? '{}'), true) ?: [];
                $ar['nilai_normalisasi']       = json_decode((string) ($ar['nilai_normalisasi_json'] ?? '{}'), true) ?: [];
                $ar['kontribusi_bobot']        = json_decode((string) ($ar['kontribusi_bobot_json'] ?? '{}'), true) ?: [];
                unset(
                    $ar['kriteria_kurang_json'],
                    $ar['nilai_awal_json'],
                    $ar['nilai_normalisasi_json'],
                    $ar['kontribusi_bobot_json']
                );
                $altByRekId[(int) $ar['id_rekomendasi']][] = $ar;
            }
        }

        foreach ($details as &$d) {
            $rid                              = (int) $d['id_rekomendasi'];
            $d['id_rekomendasi']              = $rid;
            $d['id_perhitungan']              = (int) $d['id_perhitungan'];
            $d['id_aspek']                    = (int) $d['id_aspek'];
            $d['urutan_aspek']                = (int) $d['urutan_aspek'];
            $d['skor_perkembangan_anak']      = (int) $d['skor_perkembangan_anak'];
            $d['id_kegiatan']                 = $d['id_kegiatan'] !== null ? (int) $d['id_kegiatan'] : null;
            $d['nilai_preferensi']            = $d['nilai_preferensi'] !== null ? (float) $d['nilai_preferensi'] : null;
            $d['jumlah_alternatif_dievaluasi'] = (int) $d['jumlah_alternatif_dievaluasi'];
            $d['is_tie']                      = (int) $d['is_tie'];
            $d['tie_kandidat']                = json_decode((string) ($d['tie_kandidat_json'] ?? '[]'), true) ?: [];
            $d['rincian_nilai_kriteria']      = json_decode((string) ($d['rincian_nilai_kriteria_json'] ?? '[]'), true) ?: [];
            if ($includeAllAlternatives) {
                $d['kandidat_alternatif'] = $altByRekId[$rid] ?? [];
            }
            unset($d['tie_kandidat_json'], $d['rincian_nilai_kriteria_json']);
        }
        unset($d);

        $header['id_perhitungan']   = (int) $header['id_perhitungan'];
        $header['id_anak']          = (int) $header['id_anak'];
        $header['id_penilaian']     = $header['id_penilaian'] !== null ? (int) $header['id_penilaian'] : null;
        $header['versi_penilaian']  = $header['versi_penilaian'] !== null ? (int) $header['versi_penilaian'] : null;
        $header['id_periode']       = (int) $header['id_periode'];
        $header['id_konfigurasi']   = $header['id_konfigurasi'] !== null ? (int) $header['id_konfigurasi'] : null;
        $header['is_latest']        = (int) $header['is_latest'];
        $header['kriteria_bobot']          = json_decode((string) ($header['kriteria_bobot_snapshot_json'] ?? '[]'), true) ?: [];
        $header['pemetaan_skor']           = json_decode((string) ($header['pemetaan_skor_snapshot_json'] ?? '[]'), true) ?: [];
        $header['ringkasan_sumber_nilai']  = json_decode((string) ($header['ringkasan_sumber_nilai_json'] ?? 'null'), true) ?: null;
        $header['hasil_aspek']             = $details;
        unset($header['kriteria_bobot_snapshot_json'], $header['pemetaan_skor_snapshot_json'], $header['ringkasan_sumber_nilai_json']);

        return $header;
    }

    /**
     * Mengambil riwayat perhitungan SAW berdasarkan filter.
     *
     * @param array<string, mixed> $filters
     * @return list<array<string, mixed>>
     */
    public function getHistoryList(array $filters = []): array
    {
        $builder = $this->db->table($this->table . ' p')
            ->select('p.id_perhitungan, p.kode_perhitungan, p.id_anak, p.id_penilaian, p.versi_penilaian, p.id_periode, p.id_konfigurasi, p.kode_versi_konfigurasi, p.pemicu, p.status_perhitungan, p.is_latest, p.nama_anak_snapshot, p.nama_kelas_snapshot, p.nama_periode_snapshot, p.tahun_ajaran_snapshot, p.semester_snapshot, p.ringkasan_catatan, p.nama_guru_snapshot, p.dihitung_pada, a.id_kelas, pu.tanggal_nilai')
            ->join('anak a', 'p.id_anak = a.id_anak', 'left')
            ->join('penilaian_umum_header pu', 'p.id_penilaian = pu.id_penilaian', 'left');

        if (! empty($filters['id_anak'])) {
            $builder->where('p.id_anak', (int) $filters['id_anak']);
        }
        if (! empty($filters['id_periode'])) {
            $builder->where('p.id_periode', (int) $filters['id_periode']);
        }
        if (! empty($filters['id_kelas'])) {
            $builder->where('a.id_kelas', (int) $filters['id_kelas']);
        }
        if (! empty($filters['kelas_ids']) && is_array($filters['kelas_ids'])) {
            $builder->whereIn('a.id_kelas', array_map('intval', $filters['kelas_ids']));
        }
        if (! empty($filters['status_perhitungan'])) {
            $builder->where('p.status_perhitungan', (string) $filters['status_perhitungan']);
        }
        if (! empty($filters['only_latest'])) {
            $builder->where('p.is_latest', 1);
        }

        $rows = $builder
            ->orderBy('p.dihitung_pada', 'DESC')
            ->orderBy('p.id_perhitungan', 'DESC')
            ->get()
            ->getResultArray();

        if (empty($rows)) {
            return [];
        }

        $ids      = array_map(static fn (array $r): int => (int) $r['id_perhitungan'], $rows);
        $sumRows  = $this->db->table('spk_rekomendasi_detail')
            ->select('id_perhitungan, status_aspek, COUNT(*) AS jml')
            ->whereIn('id_perhitungan', $ids)
            ->groupBy('id_perhitungan, status_aspek')
            ->get()
            ->getResultArray();

        $statMap = [];
        foreach ($sumRows as $sr) {
            $pid = (int) $sr['id_perhitungan'];
            if (! isset($statMap[$pid])) {
                $statMap[$pid] = ['direkomendasikan' => 0, 'seri_perlu_konfirmasi' => 0, 'belum_tersedia' => 0];
            }
            $statMap[$pid][(string) $sr['status_aspek']] = (int) $sr['jml'];
        }

        foreach ($rows as &$r) {
            $pid                    = (int) $r['id_perhitungan'];
            $r['id_perhitungan']    = $pid;
            $r['id_anak']           = (int) $r['id_anak'];
            $r['id_periode']        = (int) $r['id_periode'];
            $r['id_penilaian']      = $r['id_penilaian'] !== null ? (int) $r['id_penilaian'] : null;
            $r['versi_penilaian']   = $r['versi_penilaian'] !== null ? (int) $r['versi_penilaian'] : null;
            $r['is_latest']         = (int) $r['is_latest'];
            $r['ringkasan_aspek']   = $statMap[$pid] ?? ['direkomendasikan' => 0, 'seri_perlu_konfirmasi' => 0, 'belum_tersedia' => 0];
        }
        unset($r);

        return $rows;
    }

    /**
     * Mengambil hasil rekomendasi terbaru milik satu anak pada periode tertentu.
     *
     * @return ?array<string, mixed>
     */
    public function getLatestForAnakPeriode(int $idAnak, int $idPeriode, bool $includeAllAlternatives = true): ?array
    {
        $row = $this->db->table($this->table)
            ->select('id_perhitungan')
            ->where('id_anak', $idAnak)
            ->where('id_periode', $idPeriode)
            ->where('is_latest', 1)
            ->orderBy('id_perhitungan', 'DESC')
            ->get()
            ->getRowArray();

        if (! $row) {
            return null;
        }

        return $this->getPerhitunganDetail((int) $row['id_perhitungan'], $includeAllAlternatives);
    }

    /**
     * Mengubah hasil perhitungan detail agar ramah dibaca Orang Tua (tanpa ekspos skor internal teknis jika tidak perlu).
     *
     * @param array<string, mixed> $perhitunganDetail
     * @return array<string, mixed>
     */
    public function formatForOrangtua(array $perhitunganDetail): array
    {
        $aspekItems = [];
        foreach ($perhitunganDetail['hasil_aspek'] ?? [] as $ha) {
            $statusAspek   = (string) $ha['status_aspek'];
            $isConfirmed   = $statusAspek === 'direkomendasikan';
            $isWaitingGuru = $statusAspek === 'seri_perlu_konfirmasi';

            $rincianAman = [];
            if ($isConfirmed && ! empty($ha['rincian_nilai_kriteria']) && is_array($ha['rincian_nilai_kriteria'])) {
                foreach ($ha['rincian_nilai_kriteria'] as $rk) {
                    $rincianAman[] = [
                        'nama_kriteria'     => (string) ($rk['nama_kriteria'] ?? ''),
                        'jenis_kriteria'    => (string) ($rk['jenis_kriteria'] ?? 'benefit'),
                        'bobot_persen'      => (float) ($rk['bobot_persen'] ?? 0),
                        'nilai_awal'        => isset($rk['nilai_awal']) ? (float) $rk['nilai_awal'] : null,
                        'nilai_normalisasi' => isset($rk['nilai_normalisasi']) ? (float) $rk['nilai_normalisasi'] : null,
                        'kontribusi_bobot'  => isset($rk['kontribusi_bobot']) ? (float) $rk['kontribusi_bobot'] : null,
                    ];
                }
            }

            $aspekItems[] = [
                'id_aspek'               => (int) $ha['id_aspek'],
                'kode_aspek'             => (string) $ha['kode_aspek_snapshot'],
                'nama_aspek'             => (string) $ha['nama_aspek_snapshot'],
                'skor_perkembangan_anak' => (int) $ha['skor_perkembangan_anak'],
                'status_aspek'           => $statusAspek,
                'id_kegiatan'            => $isConfirmed ? $ha['id_kegiatan'] : null,
                'nama_kegiatan'          => $isConfirmed ? $ha['nama_kegiatan_snapshot'] : null,
                'tingkat_kesulitan'      => $isConfirmed ? $ha['tingkat_kesulitan_snapshot'] : null,
                'deskripsi_kegiatan'     => $isConfirmed ? $ha['deskripsi_kegiatan_snapshot'] : null,
                'tujuan_pembelajaran'    => $isConfirmed ? ($ha['tujuan_pembelajaran'] ?? null) : null,
                'alat_bahan'             => $isConfirmed ? ($ha['alat_bahan'] ?? null) : null,
                'langkah_pelaksanaan'    => $isConfirmed ? ($ha['langkah_pelaksanaan'] ?? null) : null,
                'hasil_diharapkan'       => $isConfirmed ? ($ha['hasil_diharapkan'] ?? null) : null,
                'alasan_rekomendasi'     => $isWaitingGuru
                    ? 'Rekomendasi kegiatan untuk aspek ini sedang dalam tahap konfirmasi oleh Guru.'
                    : ($isConfirmed
                        ? ($ha['alasan_rekomendasi'] ?? null)
                        : 'Rekomendasi kegiatan untuk aspek ini belum tersedia. Guru akan melengkapi kegiatan pembelajaran yang sesuai.'),
                'nilai_preferensi'       => $isConfirmed ? $ha['nilai_preferensi'] : null,
                'rincian_perhitungan'    => $rincianAman,
            ];
        }

        return [
            'id_perhitungan'        => (int) $perhitunganDetail['id_perhitungan'],
            'kode_perhitungan'      => (string) $perhitunganDetail['kode_perhitungan'],
            'status_perhitungan'    => (string) $perhitunganDetail['status_perhitungan'],
            'nama_periode'          => (string) $perhitunganDetail['nama_periode_snapshot'],
            'tahun_ajaran'          => (string) $perhitunganDetail['tahun_ajaran_snapshot'],
            'semester'              => (string) $perhitunganDetail['semester_snapshot'],
            'tanggal_penilaian'     => $perhitunganDetail['tanggal_nilai'] ?? null,
            'versi_penilaian'       => $perhitunganDetail['versi_penilaian'],
            'dihitung_pada'         => (string) $perhitunganDetail['dihitung_pada'],
            'ringkasan_catatan'     => $perhitunganDetail['ringkasan_catatan'],
            'rekomendasi_per_aspek' => $aspekItems,
        ];
    }
}

