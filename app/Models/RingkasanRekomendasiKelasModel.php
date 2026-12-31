<?php

namespace App\Models;

use CodeIgniter\Database\BaseConnection;

/**
 * RingkasanRekomendasiKelasModel (Modul 6)
 *
 * Mengagregasi hasil rekomendasi FINAL dari Modul 5 (`spk_perhitungan` + `spk_rekomendasi_detail`)
 * per kelas, tahun ajaran, semester, dan 7 aspek perkembangan anak.
 *
 * Aturan bisnis wajib:
 * 1. Hanya mengambil hasil rekomendasi final dari Modul 5 (`is_latest = 1`, `status_perhitungan IN ('selesai','sebagian')`,
 *    `status_aspek = 'direkomendasikan'`, dan `id_kegiatan IS NOT NULL`).
 * 2. Dikelompokkan berdasarkan kelas yang sedang dipilih Guru.
 * 3. Mengikuti tahun ajaran dan semester (periode penilaian) yang dipilih.
 * 4. Kegiatan dikelompokkan berdasarkan 7 aspek perkembangan (`ref_aspek_perkembangan`).
 * 5. Menghitung jumlah anak unik yang mendapatkan setiap kegiatan.
 * 6. Mengurutkan kegiatan dari jumlah anak terbanyak ke paling sedikit.
 * 7. Menyediakan daftar detail anak per kegiatan (termasuk untuk tombol Detail).
 * 8. Anak tidak dihitung dua kali untuk kegiatan yang sama dalam aspek dan periode yang sama.
 * 9. Rekomendasi belum dikonfirmasi (`seri_perlu_konfirmasi`) atau belum tersedia (`belum_tersedia`)
 *    TIDAK dimasukkan ke jumlah rekomendasi final.
 */
class RingkasanRekomendasiKelasModel
{
    protected BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? \Config\Database::connect();
    }

    /**
     * Ambil daftar opsi filter (tahun ajaran, semester, periode, dan kelas diampu Guru).
     *
     * @return array<string, mixed>
     */
    public function getFilterOptionsForGuru(int $idGuru): array
    {
        // Kelas yang diampu oleh Guru (berdasarkan relasi kelas_guru) beserta jumlah anak aktif dari Data Anak Admin
        $kelasRows = $this->db->table('kelas k')
            ->select('k.id_kelas, k.nama_kelas, COUNT(DISTINCT a.id_anak) AS jumlah_anak')
            ->join('kelas_guru kg', 'k.id_kelas = kg.id_kelas', 'inner')
            ->join('anak a', "k.id_kelas = a.id_kelas AND (a.status = 'aktif' OR a.status IS NULL OR a.status = '')", 'left')
            ->where('kg.id_guru', $idGuru)
            ->groupBy('k.id_kelas, k.nama_kelas')
            ->orderBy('k.nama_kelas', 'ASC')
            ->get()
            ->getResultArray();

        foreach ($kelasRows as &$k) {
            $k['id_kelas']    = (int) $k['id_kelas'];
            $k['jumlah_anak'] = (int) $k['jumlah_anak'];
        }
        unset($k);

        // Semua periode penilaian untuk pilihan Tahun Ajaran & Semester
        $periodeRows = $this->db->table('periode_penilaian')
            ->select('id_periode, nama_periode, tahun_ajaran, semester, jenis_periode, tanggal_mulai, tanggal_selesai, is_active')
            ->orderBy('is_active', 'DESC')
            ->orderBy('tahun_ajaran', 'DESC')
            ->orderBy('tanggal_mulai', 'DESC')
            ->orderBy('id_periode', 'DESC')
            ->get()
            ->getResultArray();

        $tahunAjaranSet      = [];
        $semesterByTahun     = [];
        $defaultPeriode      = null;

        foreach ($periodeRows as &$p) {
            $p['id_periode'] = (int) $p['id_periode'];
            $p['is_active']  = (int) $p['is_active'];

            $ta  = trim((string) ($p['tahun_ajaran'] ?? ''));
            $sem = trim((string) ($p['semester'] ?? ''));

            if ($ta !== '') {
                $tahunAjaranSet[$ta] = true;
                if (! isset($semesterByTahun[$ta])) {
                    $semesterByTahun[$ta] = [];
                }
                if ($sem !== '' && ! in_array($sem, $semesterByTahun[$ta], true)) {
                    $semesterByTahun[$ta][] = $sem;
                }
            }

            if ($defaultPeriode === null && $p['is_active'] === 1) {
                $defaultPeriode = $p;
            }
        }
        unset($p);

        if ($defaultPeriode === null && ! empty($periodeRows)) {
            $defaultPeriode = $periodeRows[0];
        }

        $tahunAjaranList = array_keys($tahunAjaranSet);
        $semesterList    = ['Ganjil', 'Genap'];

        return [
            'kelas_diampu'         => $kelasRows,
            'periode_list'         => $periodeRows,
            'tahun_ajaran_list'    => $tahunAjaranList,
            'semester_list'        => $semesterList,
            'semester_by_tahun'    => $semesterByTahun,
            'default_selection'    => [
                'id_kelas'     => ! empty($kelasRows) ? (int) $kelasRows[0]['id_kelas'] : null,
                'id_periode'   => $defaultPeriode ? (int) $defaultPeriode['id_periode'] : null,
                'tahun_ajaran' => $defaultPeriode ? (string) $defaultPeriode['tahun_ajaran'] : null,
                'semester'     => $defaultPeriode ? (string) $defaultPeriode['semester'] : null,
            ],
        ];
    }

    /**
     * Resolusi daftar periode penilaian berdasarkan id_periode atau pasangan (tahun_ajaran, semester).
     *
     * @return array{
     *   periode_list: list<array<string, mixed>>,
     *   periode_ids: list<int>,
     *   primary_periode: ?array<string, mixed>,
     *   tahun_ajaran: ?string,
     *   semester: ?string
     * }
     */
    public function resolvePeriodeFilter(?string $tahunAjaran, ?string $semester, ?int $idPeriode): array
    {
        $tahunAjaran = $tahunAjaran !== null ? trim($tahunAjaran) : '';
        $semester    = $semester !== null ? trim($semester) : '';

        if ($idPeriode !== null && $idPeriode > 0 && $tahunAjaran === '' && $semester === '') {
            $row = $this->db->table('periode_penilaian')
                ->where('id_periode', $idPeriode)
                ->get()
                ->getRowArray();

            if (! $row) {
                return [
                    'periode_list'    => [],
                    'periode_ids'     => [],
                    'primary_periode' => null,
                    'tahun_ajaran'    => null,
                    'semester'        => null,
                ];
            }

            $row['id_periode'] = (int) $row['id_periode'];
            $row['is_active']  = (int) $row['is_active'];

            return [
                'periode_list'    => [$row],
                'periode_ids'     => [$row['id_periode']],
                'primary_periode' => $row,
                'tahun_ajaran'    => (string) $row['tahun_ajaran'],
                'semester'        => (string) $row['semester'],
            ];
        }

        if ($tahunAjaran !== '' || $semester !== '') {
            $builder = $this->db->table('periode_penilaian');
            if ($tahunAjaran !== '') {
                $builder->where('tahun_ajaran', $tahunAjaran);
            }
            if ($semester !== '') {
                $builder->where('semester', $semester);
            }
            $rows = $builder
                ->orderBy('is_active', 'DESC')
                ->orderBy('tanggal_mulai', 'DESC')
                ->orderBy('id_periode', 'DESC')
                ->get()
                ->getResultArray();

            foreach ($rows as &$r) {
                $r['id_periode'] = (int) $r['id_periode'];
                $r['is_active']  = (int) $r['is_active'];
            }
            unset($r);

            $primary = $rows[0] ?? null;

            return [
                'periode_list'    => $rows,
                'periode_ids'     => array_values(array_map(static fn (array $r): int => (int) $r['id_periode'], $rows)),
                'primary_periode' => $primary,
                'tahun_ajaran'    => $tahunAjaran !== '' ? $tahunAjaran : ($primary['tahun_ajaran'] ?? null),
                'semester'        => $semester !== '' ? $semester : ($primary['semester'] ?? null),
            ];
        }

        // Default ke periode aktif terbaru
        $active = $this->db->table('periode_penilaian')
            ->orderBy('is_active', 'DESC')
            ->orderBy('tanggal_mulai', 'DESC')
            ->orderBy('id_periode', 'DESC')
            ->limit(1)
            ->get()
            ->getRowArray();

        if (! $active) {
            return [
                'periode_list'    => [],
                'periode_ids'     => [],
                'primary_periode' => null,
                'tahun_ajaran'    => null,
                'semester'        => null,
            ];
        }

        $active['id_periode'] = (int) $active['id_periode'];
        $active['is_active']  = (int) $active['is_active'];

        return [
            'periode_list'    => [$active],
            'periode_ids'     => [$active['id_periode']],
            'primary_periode' => $active,
            'tahun_ajaran'    => (string) $active['tahun_ajaran'],
            'semester'        => (string) $active['semester'],
        ];
    }

    /**
     * Ambil ringkasan rekomendasi final Modul 5 yang dikelompokkan untuk 1 kelas pada periode terpilih.
     *
     * @return array<string, mixed>
     */
    public function getRingkasanKelas(
        int $idKelas,
        ?string $tahunAjaran = null,
        ?string $semester = null,
        ?int $idPeriode = null,
        ?string $search = null
    ): array {
        $kelas = $this->db->table('kelas')
            ->select('id_kelas, nama_kelas')
            ->where('id_kelas', $idKelas)
            ->get()
            ->getRowArray();

        $resolvedPeriode = $this->resolvePeriodeFilter($tahunAjaran, $semester, $idPeriode);
        $periodeIds      = $resolvedPeriode['periode_ids'];

        // Ambil 7 aspek perkembangan wajib & aktif secara terurut
        $aspekMaster = $this->db->table('ref_aspek_perkembangan')
            ->select('id_aspek, kode_aspek, nama_aspek, deskripsi, urutan')
            ->where('is_wajib', 1)
            ->where('is_active', 1)
            ->orderBy('urutan', 'ASC')
            ->orderBy('id_aspek', 'ASC')
            ->get()
            ->getResultArray();

        // Ambil seluruh anak aktif di kelas terpilih langsung dari tabel master anak (input Admin)
        $anakRows = $this->db->table('anak a')
            ->select('a.id_anak, a.nama_anak, a.nama_panggilan, a.nomor_induk, a.nisn, a.jenis_kelamin, a.status, a.foto, a.id_kelas')
            ->where('a.id_kelas', $idKelas)
            ->groupStart()
                ->where('a.status', 'aktif')
                ->orWhere('a.status IS NULL', null, false)
                ->orWhere('a.status', '')
            ->groupEnd()
            ->orderBy('a.nama_anak', 'ASC')
            ->get()
            ->getResultArray();

        $anakById = [];
        foreach ($anakRows as $a) {
            $aid = (int) $a['id_anak'];
            $foto = ! empty($a['foto']) ? (string) $a['foto'] : 'default-avatar.jpg';
            $anakById[$aid] = [
                'id_anak'        => $aid,
                'nama_anak'      => (string) $a['nama_anak'],
                'nama_panggilan' => (string) ($a['nama_panggilan'] ?? ''),
                'nomor_induk'    => (string) ($a['nomor_induk'] ?? ''),
                'nisn'           => (string) ($a['nisn'] ?? ''),
                'jenis_kelamin'  => (string) ($a['jenis_kelamin'] ?? ''),
                'status'         => (string) ($a['status'] ?? 'aktif'),
                'foto'           => $foto,
                'foto_url'       => $foto === 'default-avatar.jpg'
                    ? base_url('assets/img/default-avatar.jpg')
                    : base_url('assets/img/anak/' . $foto),
            ];
        }

        $totalAnakKelas = count($anakById);

        // Siapkan bucket untuk 7 aspek perkembangan
        $aspekBuckets = [];
        foreach ($aspekMaster as $asp) {
            $idAspek = (int) $asp['id_aspek'];
            $aspekBuckets[$idAspek] = [
                'id_aspek'               => $idAspek,
                'kode_aspek'             => (string) $asp['kode_aspek'],
                'nama_aspek'             => (string) $asp['nama_aspek'],
                'deskripsi_aspek'        => (string) ($asp['deskripsi'] ?? ''),
                'urutan_aspek'           => (int) $asp['urutan'],
                'kegiatan_map'           => [],
                'anak_final_set'         => [],
                'belum_dikonfirmasi_set' => [],
                'belum_tersedia_set'     => [],
            ];
        }

        $latestPerhitunganByAnak = [];
        $anakPunyaFinalSet       = [];
        $anakMenungguKonfirmSet  = [];
        $anakBelumTersediaSet    = [];
        $totalFinalSlot          = 0;
        $totalSeriBelumKonfirm   = 0;
        $totalBelumTersedia      = 0;

        if (! empty($periodeIds) && ! empty($anakById)) {
            $anakIds = array_keys($anakById);

            // Aturan 1, 2, 3, 8:
            // Ambil HANYA 1 perhitungan terbaru (`is_latest = 1`) yang valid per anak pada periode & kelas terpilih
            $calcRows = $this->db->table('spk_perhitungan p')
                ->select('p.id_perhitungan, p.kode_perhitungan, p.id_anak, p.id_periode, p.status_perhitungan, p.dihitung_pada, p.nama_periode_snapshot, p.tahun_ajaran_snapshot, p.semester_snapshot')
                ->whereIn('p.id_anak', $anakIds)
                ->whereIn('p.id_periode', $periodeIds)
                ->where('p.is_latest', 1)
                ->whereIn('p.status_perhitungan', ['selesai', 'sebagian'])
                ->orderBy('p.dihitung_pada', 'DESC')
                ->orderBy('p.id_perhitungan', 'DESC')
                ->get()
                ->getResultArray();

            foreach ($calcRows as $cr) {
                $aid = (int) $cr['id_anak'];
                // Deduplikasi tegas: maksimal 1 perhitungan terbaru per anak dalam periode terpilih
                if (isset($latestPerhitunganByAnak[$aid])) {
                    continue;
                }
                $latestPerhitunganByAnak[$aid] = [
                    'id_perhitungan'   => (int) $cr['id_perhitungan'],
                    'kode_perhitungan' => (string) $cr['kode_perhitungan'],
                    'id_periode'       => (int) $cr['id_periode'],
                    'status'           => (string) $cr['status_perhitungan'],
                    'dihitung_pada'    => (string) $cr['dihitung_pada'],
                ];
            }

            if (! empty($latestPerhitunganByAnak)) {
                $perhitunganIds = array_values(array_map(
                    static fn (array $item): int => (int) $item['id_perhitungan'],
                    $latestPerhitunganByAnak
                ));

                $detailRows = $this->db->table('spk_rekomendasi_detail d')
                    ->select('d.id_rekomendasi, d.id_perhitungan, d.id_anak, d.id_periode, d.id_aspek, d.kode_aspek_snapshot, d.nama_aspek_snapshot, d.urutan_aspek, d.skor_perkembangan_anak, d.status_aspek, d.id_kegiatan, d.nama_kegiatan_snapshot, d.tingkat_kesulitan_snapshot, d.deskripsi_kegiatan_snapshot, d.nilai_preferensi, d.alasan_rekomendasi, k.tujuan_pembelajaran, k.alat_bahan, k.langkah_pelaksanaan, k.hasil_diharapkan')
                    ->join('kegiatan k', 'd.id_kegiatan = k.id_kegiatan', 'left')
                    ->whereIn('d.id_perhitungan', $perhitunganIds)
                    ->orderBy('d.urutan_aspek', 'ASC')
                    ->orderBy('d.id_aspek', 'ASC')
                    ->orderBy('d.id_rekomendasi', 'ASC')
                    ->get()
                    ->getResultArray();

                foreach ($detailRows as $dr) {
                    $idAnak  = (int) $dr['id_anak'];
                    $idAspek = (int) $dr['id_aspek'];

                    if (! isset($anakById[$idAnak])) {
                        continue;
                    }

                    // Pastikan bucket aspek tersedia bila ada aspek di luar daftar default
                    if (! isset($aspekBuckets[$idAspek])) {
                        $aspekBuckets[$idAspek] = [
                            'id_aspek'               => $idAspek,
                            'kode_aspek'             => (string) ($dr['kode_aspek_snapshot'] ?? ''),
                            'nama_aspek'             => (string) ($dr['nama_aspek_snapshot'] ?? ''),
                            'deskripsi_aspek'        => '',
                            'urutan_aspek'           => (int) ($dr['urutan_aspek'] ?? 99),
                            'kegiatan_map'           => [],
                            'anak_final_set'         => [],
                            'belum_dikonfirmasi_set' => [],
                            'belum_tersedia_set'     => [],
                        ];
                    }

                    $statusAspek = (string) ($dr['status_aspek'] ?? 'belum_tersedia');
                    $idKegiatan  = $dr['id_kegiatan'] !== null ? (int) $dr['id_kegiatan'] : 0;

                    // Aturan 9: Rekomendasi yang belum dikonfirmasi atau belum tersedia
                    // TIDAK dimasukkan ke jumlah rekomendasi final
                    if ($statusAspek === 'seri_perlu_konfirmasi') {
                        $aspekBuckets[$idAspek]['belum_dikonfirmasi_set'][$idAnak] = true;
                        $anakMenungguKonfirmSet[$idAnak] = true;
                        $totalSeriBelumKonfirm++;
                        continue;
                    }

                    if ($statusAspek !== 'direkomendasikan' || $idKegiatan <= 0) {
                        $aspekBuckets[$idAspek]['belum_tersedia_set'][$idAnak] = true;
                        $anakBelumTersediaSet[$idAnak] = true;
                        $totalBelumTersedia++;
                        continue;
                    }

                    // Inisialisasi item kegiatan dalam aspek
                    if (! isset($aspekBuckets[$idAspek]['kegiatan_map'][$idKegiatan])) {
                        $aspekBuckets[$idAspek]['kegiatan_map'][$idKegiatan] = [
                            'id_kegiatan'         => $idKegiatan,
                            'id_aspek'            => $idAspek,
                            'nama_kegiatan'       => (string) ($dr['nama_kegiatan_snapshot'] ?? 'Kegiatan Pembelajaran'),
                            'tingkat_kesulitan'   => (string) ($dr['tingkat_kesulitan_snapshot'] ?? 'sedang'),
                            'deskripsi_kegiatan'  => (string) ($dr['deskripsi_kegiatan_snapshot'] ?? ''),
                            'tujuan_pembelajaran' => $dr['tujuan_pembelajaran'] ?? null,
                            'alat_bahan'          => $dr['alat_bahan'] ?? null,
                            'langkah_pelaksanaan' => $dr['langkah_pelaksanaan'] ?? null,
                            'hasil_diharapkan'    => $dr['hasil_diharapkan'] ?? null,
                            'anak_map'            => [],
                        ];
                    }

                    // Aturan 8: Deduplikasi keras per (id_aspek, id_kegiatan, id_anak)
                    if (! isset($aspekBuckets[$idAspek]['kegiatan_map'][$idKegiatan]['anak_map'][$idAnak])) {
                        $anakInfo = $anakById[$idAnak];
                        $calcInfo = $latestPerhitunganByAnak[$idAnak] ?? null;

                        $aspekBuckets[$idAspek]['kegiatan_map'][$idKegiatan]['anak_map'][$idAnak] = [
                            'id_anak'                => $idAnak,
                            'nama_anak'              => $anakInfo['nama_anak'],
                            'nama_panggilan'         => $anakInfo['nama_panggilan'],
                            'nomor_induk'            => $anakInfo['nomor_induk'],
                            'nisn'                   => $anakInfo['nisn'],
                            'jenis_kelamin'          => $anakInfo['jenis_kelamin'],
                            'foto_url'               => $anakInfo['foto_url'],
                            'skor_perkembangan_anak' => (int) $dr['skor_perkembangan_anak'],
                            'nilai_preferensi'       => $dr['nilai_preferensi'] !== null ? round((float) $dr['nilai_preferensi'], 4) : null,
                            'alasan_rekomendasi'     => $dr['alasan_rekomendasi'] ?? null,
                            'id_rekomendasi'         => (int) $dr['id_rekomendasi'],
                            'id_perhitungan'         => (int) $dr['id_perhitungan'],
                            'kode_perhitungan'       => $calcInfo['kode_perhitungan'] ?? null,
                            'dihitung_pada'          => $calcInfo['dihitung_pada'] ?? null,
                        ];

                        $aspekBuckets[$idAspek]['anak_final_set'][$idAnak] = true;
                        $anakPunyaFinalSet[$idAnak] = true;
                        $totalFinalSlot++;
                    }
                }
            }
        }

        // Normalisasi kata kunci pencarian (jika ada parameter `q` dari API)
        $needle = $search !== null ? mb_strtolower(trim($search)) : '';

        // Susun final output per aspek, hitung jumlah anak, dan urutkan terbanyak -> tersedikit
        $ringkasanAspek        = [];
        $totalKegiatanUnik     = 0;
        $kegiatanTeratasKelas  = [];

        usort($aspekBuckets, static fn (array $a, array $b): int => ($a['urutan_aspek'] <=> $b['urutan_aspek']) ?: ($a['id_aspek'] <=> $b['id_aspek']));

        foreach ($aspekBuckets as $bucket) {
            $kegiatanList = [];

            foreach ($bucket['kegiatan_map'] as $keg) {
                $daftarAnak = array_values($keg['anak_map']);
                usort($daftarAnak, static fn (array $a, array $b): int => strcasecmp($a['nama_anak'], $b['nama_anak']));

                // Jika filter pencarian aktif di sisi server, cocokkan nama kegiatan, kesulitan, deskripsi, atau nama anak
                $matchedAnakNames = [];
                if ($needle !== '') {
                    $kegMatch = str_contains(mb_strtolower($keg['nama_kegiatan']), $needle)
                        || str_contains(mb_strtolower($keg['tingkat_kesulitan']), $needle)
                        || str_contains(mb_strtolower($keg['deskripsi_kegiatan']), $needle)
                        || str_contains(mb_strtolower($bucket['nama_aspek']), $needle);

                    foreach ($daftarAnak as $da) {
                        if (
                            str_contains(mb_strtolower($da['nama_anak']), $needle)
                            || str_contains(mb_strtolower($da['nama_panggilan']), $needle)
                            || str_contains(mb_strtolower($da['nomor_induk']), $needle)
                        ) {
                            $matchedAnakNames[] = $da['nama_anak'];
                        }
                    }

                    if (! $kegMatch && empty($matchedAnakNames)) {
                        continue;
                    }
                }

                $jumlahAnak = count($daftarAnak);
                $skorSum    = 0;
                $prefSum    = 0.0;
                $prefCount  = 0;

                foreach ($daftarAnak as $da) {
                    $skorSum += (int) $da['skor_perkembangan_anak'];
                    if ($da['nilai_preferensi'] !== null) {
                        $prefSum += (float) $da['nilai_preferensi'];
                        $prefCount++;
                    }
                }

                $rataSkor = $jumlahAnak > 0 ? round($skorSum / $jumlahAnak, 1) : null;
                $rataPref = $prefCount > 0 ? round($prefSum / $prefCount, 4) : null;
                $persen   = $totalAnakKelas > 0 ? round(($jumlahAnak / $totalAnakKelas) * 100, 1) : 0.0;

                $kegiatanList[] = [
                    'id_kegiatan'          => $keg['id_kegiatan'],
                    'id_aspek'             => $bucket['id_aspek'],
                    'nama_aspek'           => $bucket['nama_aspek'],
                    'nama_kegiatan'        => $keg['nama_kegiatan'],
                    'tingkat_kesulitan'    => $keg['tingkat_kesulitan'],
                    'deskripsi_kegiatan'   => $keg['deskripsi_kegiatan'],
                    'tujuan_pembelajaran'  => $keg['tujuan_pembelajaran'],
                    'alat_bahan'           => $keg['alat_bahan'],
                    'langkah_pelaksanaan'  => $keg['langkah_pelaksanaan'],
                    'hasil_diharapkan'     => $keg['hasil_diharapkan'],
                    'jumlah_anak'          => $jumlahAnak,
                    'persentase_kelas'     => $persen,
                    'rata_rata_skor_anak'  => $rataSkor,
                    'rata_rata_preferensi' => $rataPref,
                    'daftar_anak'          => $daftarAnak,
                    'matched_anak_names'   => $matchedAnakNames,
                ];
            }

            // Aturan 6: Urutkan kegiatan dari jumlah anak terbanyak ke paling sedikit
            usort($kegiatanList, static function (array $a, array $b): int {
                $cmpCount = $b['jumlah_anak'] <=> $a['jumlah_anak'];
                if ($cmpCount !== 0) {
                    return $cmpCount;
                }
                $cmpPref = ($b['rata_rata_preferensi'] ?? -1) <=> ($a['rata_rata_preferensi'] ?? -1);
                if ($cmpPref !== 0) {
                    return $cmpPref;
                }

                return strcasecmp($a['nama_kegiatan'], $b['nama_kegiatan']);
            });

            foreach ($kegiatanList as $idx => &$item) {
                $item['urutan_peringkat'] = $idx + 1;
            }
            unset($item);

            $totalKegiatanUnik += count($kegiatanList);

            if (! empty($kegiatanList)) {
                $top = $kegiatanList[0];
                $kegiatanTeratasKelas[] = [
                    'id_aspek'          => $bucket['id_aspek'],
                    'nama_aspek'        => $bucket['nama_aspek'],
                    'id_kegiatan'       => $top['id_kegiatan'],
                    'nama_kegiatan'     => $top['nama_kegiatan'],
                    'tingkat_kesulitan' => $top['tingkat_kesulitan'],
                    'jumlah_anak'       => $top['jumlah_anak'],
                    'persentase_kelas'  => $top['persentase_kelas'],
                ];
            }

            $ringkasanAspek[] = [
                'id_aspek'                   => $bucket['id_aspek'],
                'kode_aspek'                 => $bucket['kode_aspek'],
                'nama_aspek'                 => $bucket['nama_aspek'],
                'deskripsi_aspek'            => $bucket['deskripsi_aspek'],
                'urutan_aspek'               => $bucket['urutan_aspek'],
                'total_anak_final'           => count($bucket['anak_final_set']),
                'total_kegiatan'             => count($kegiatanList),
                'jumlah_belum_dikonfirmasi'  => count($bucket['belum_dikonfirmasi_set']),
                'jumlah_belum_tersedia'      => count($bucket['belum_tersedia_set']),
                'kegiatan_list'              => $kegiatanList,
            ];
        }

        $jumlahAnakPunyaFinal = count($anakPunyaFinalSet);
        $jumlahAnakTerhitung  = count($latestPerhitunganByAnak);
        $jumlahAnakBelumSpk   = max(0, $totalAnakKelas - $jumlahAnakTerhitung);

        return [
            'kelas' => $kelas ? [
                'id_kelas'   => (int) $kelas['id_kelas'],
                'nama_kelas' => (string) $kelas['nama_kelas'],
            ] : null,
            'periode' => [
                'ditemukan'     => ! empty($periodeIds),
                'id_periode'    => $resolvedPeriode['primary_periode']['id_periode'] ?? null,
                'nama_periode'  => $resolvedPeriode['primary_periode']['nama_periode'] ?? null,
                'tahun_ajaran'  => $resolvedPeriode['tahun_ajaran'],
                'semester'      => $resolvedPeriode['semester'],
                'periode_ids'   => $periodeIds,
            ],
            'statistik' => [
                'total_anak_kelas'            => $totalAnakKelas,
                'anak_punya_rekomendasi_final' => $jumlahAnakPunyaFinal,
                'anak_belum_dihitung_spk'     => $jumlahAnakBelumSpk,
                'total_rekomendasi_final'     => $totalFinalSlot,
                'total_kegiatan_muncul'       => $totalKegiatanUnik,
                'jumlah_seri_belum_konfirmasi' => $totalSeriBelumKonfirm,
                'jumlah_belum_tersedia'       => $totalBelumTersedia,
                'anak_menunggu_konfirmasi'    => count($anakMenungguKonfirmSet),
                'anak_belum_tersedia'         => count($anakBelumTersediaSet),
            ],
            'kegiatan_teratas_per_aspek' => $kegiatanTeratasKelas,
            'ringkasan_aspek'            => $ringkasanAspek,
        ];
    }

    /**
     * Ambil detail 1 kegiatan pada 1 aspek beserta daftar anak yang mendapatkannya.
     *
     * @return ?array<string, mixed>
     */
    public function getDetailKegiatanAnak(
        int $idKelas,
        int $idAspek,
        int $idKegiatan,
        ?string $tahunAjaran = null,
        ?string $semester = null,
        ?int $idPeriode = null
    ): ?array {
        $summary = $this->getRingkasanKelas($idKelas, $tahunAjaran, $semester, $idPeriode);

        foreach ($summary['ringkasan_aspek'] as $aspek) {
            if ((int) $aspek['id_aspek'] !== $idAspek) {
                continue;
            }
            foreach ($aspek['kegiatan_list'] as $keg) {
                if ((int) $keg['id_kegiatan'] === $idKegiatan) {
                    return [
                        'kelas'    => $summary['kelas'],
                        'periode'  => $summary['periode'],
                        'aspek'    => [
                            'id_aspek'   => $aspek['id_aspek'],
                            'kode_aspek' => $aspek['kode_aspek'],
                            'nama_aspek' => $aspek['nama_aspek'],
                        ],
                        'kegiatan' => $keg,
                    ];
                }
            }
        }

        return null;
    }
}
