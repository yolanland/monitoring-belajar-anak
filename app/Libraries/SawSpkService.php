<?php

namespace App\Libraries;

use App\Models\AspekPerkembanganModel;
use App\Models\PenilaianUmumModel;
use App\Models\SpkKonfigurasiModel;
use App\Models\SpkPerhitunganModel;
use CodeIgniter\Database\BaseConnection;

/**
 * SawSpkService — Mesin Perhitungan Simple Additive Weighting (SAW) Modul 5
 *
 * Prinsip kerja:
 * 1. Mengambil penilaian lengkap 7 aspek terbaru milik anak pada periode terpilih (tanpa rata-rata lintas tanggal/periode).
 * 2. Memvalidasi konfigurasi SAW (berstatus `tervalidasi` dan total bobot aktif = 100.00%).
 * 3. Mengambil alternatif kegiatan secara terpisah untuk masing-masing 7 aspek HANYA dari kegiatan aktif
 *    yang ditugaskan pada semester/periode tersebut (`kegiatan.is_active = 1` & `kegiatan_periode.is_active = 1`).
 * 4. Memastikan kelengkapan semua nilai kriteria aktif (benefit & cost) + pemetaan skor dinamis anak (1-100 -> 1-5).
 *    Alternatif yang belum lengkap nilainya dicatat terpisah dan tidak dimasukkan ke matriks normalisasi.
 * 5. Menghitung normalisasi benefit (`x_ij / max(x_ij)`) dan cost (`min(x_ij) / x_ij`) dengan validasi pembagian nol,
 *    lalu menghitung `V_i = Σ(w_j * r_ij)`.
 * 6. Memilih tepat satu kegiatan terbaik per aspek dengan aturan tie-break deterministik & transparan.
 * 7. Menyimpan seluruh riwayat, snapshot bobot/kriteria, hasil per aspek, dan rincian matriks kandidat dalam transaksi atomik.
 */
class SawSpkService
{
    private const EPSILON = 1e-6;

    private BaseConnection $db;
    private SpkKonfigurasiModel $konfigModel;
    private SpkPerhitunganModel $perhitunganModel;
    private PenilaianUmumModel $penilaianModel;
    private AspekPerkembanganModel $aspekModel;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db               = $db ?? \Config\Database::connect();
        $this->konfigModel      = new SpkKonfigurasiModel();
        $this->perhitunganModel = new SpkPerhitunganModel();
        $this->penilaianModel   = new PenilaianUmumModel();
        $this->aspekModel       = new AspekPerkembanganModel();
    }

    /**
     * Menjalankan perhitungan SAW berdasarkan ID penilaian Modul 3 tertentu.
     *
     * @return array{success: bool, code?: int, status_perhitungan?: string, message: string, data?: array<string, mixed>}
     */
    public function runForAssessment(
        int $idPenilaian,
        ?int $idGuru = null,
        string $pemicu = 'auto_modul3',
        ?int $overrideIdKonfig = null
    ): array {
        $header = $this->db->table('penilaian_umum_header')
            ->where('id_penilaian', $idPenilaian)
            ->get()
            ->getRowArray();

        if (! $header) {
            return ['success' => false, 'code' => 404, 'message' => 'Data penilaian anak tidak ditemukan.'];
        }

        return $this->runForChildPeriod(
            (int) $header['id_anak'],
            (int) $header['id_periode'],
            $idGuru,
            $pemicu,
            $idPenilaian,
            $overrideIdKonfig
        );
    }

    /**
     * Menjalankan perhitungan SAW untuk satu anak pada satu periode/semester tertentu.
     *
     * @return array{success: bool, code?: int, status_perhitungan?: string, message: string, data?: array<string, mixed>}
     */
    public function runForChildPeriod(
        int $idAnak,
        int $idPeriode,
        ?int $idGuru = null,
        string $pemicu = 'manual_guru',
        ?int $explicitIdPenilaian = null,
        ?int $overrideIdKonfig = null
    ): array {
        $anak = $this->db->table('anak a')
            ->select('a.id_anak, a.nama_anak, a.id_kelas, k.nama_kelas')
            ->join('kelas k', 'a.id_kelas = k.id_kelas', 'left')
            ->where('a.id_anak', $idAnak)
            ->get()
            ->getRowArray();

        if (! $anak) {
            return ['success' => false, 'code' => 404, 'message' => 'Data anak tidak ditemukan.'];
        }

        $periode = $this->db->table('periode_penilaian')
            ->where('id_periode', $idPeriode)
            ->get()
            ->getRowArray();

        if (! $periode) {
            return ['success' => false, 'code' => 404, 'message' => 'Periode penilaian tidak ditemukan.'];
        }

        // 1. Validasi keberadaan penilaian lengkap 7 aspek milik anak ini pada periode terpilih
        $penilaianCheck = $this->resolveAndValidateAssessment($idAnak, $idPeriode, $explicitIdPenilaian);
        if (! $penilaianCheck['valid']) {
            if ($pemicu === 'auto_modul3') {
                return $this->recordBlockedAutoRun(
                    $anak,
                    $periode,
                    $explicitIdPenilaian,
                    null,
                    $idGuru,
                    $pemicu,
                    $penilaianCheck['message']
                );
            }

            return ['success' => false, 'code' => 422, 'message' => $penilaianCheck['message']];
        }

        $penilaianHeader  = $penilaianCheck['header'];
        $penilaianDetails = $penilaianCheck['details_by_aspek'];
        $aspekWajib       = $penilaianCheck['aspek_wajib'];

        // 1b. Validasi & gabungkan sumber nilai multi-tab:
        //     Wajib 3 Tab: IQRO (LANCAR=100, ULANGI=0 -> Keagamaan & Moral),
        //                  ABACAGA (LANCAR=100, ULANGI=0 -> Bahasa),
        //                  Penilaian SPK (7 Aspek 1-100)
        //     Opsional   : Penilaian Tambahan (1-100 -> Aspek pilihan Guru)
        $multiTabCheck = $this->resolveAndMergeMultiTabScores($idAnak, $periode, $aspekWajib, $penilaianDetails);
        if (! $multiTabCheck['valid']) {
            if ($pemicu === 'auto_modul3') {
                return $this->recordBlockedAutoRun(
                    $anak,
                    $periode,
                    (int) $penilaianHeader['id_penilaian'],
                    null,
                    $idGuru,
                    $pemicu,
                    $multiTabCheck['message'],
                    (int) $penilaianHeader['versi']
                );
            }

            return ['success' => false, 'code' => 422, 'message' => $multiTabCheck['message']];
        }

        $penilaianDetails     = $multiTabCheck['merged_details'];
        $ringkasanSumberNilai = $multiTabCheck['ringkasan_sumber_nilai'];

        // 2. Validasi konfigurasi SAW aktif (harus tervalidasi, total bobot aktif 100%, & pemetaan skor lengkap)
        $konfigCheck = $this->konfigModel->resolveActiveValidatedConfig($idPeriode, $overrideIdKonfig);
        if (! $konfigCheck['valid']) {
            if ($pemicu === 'auto_modul3') {
                return $this->recordBlockedAutoRun(
                    $anak,
                    $periode,
                    (int) $penilaianHeader['id_penilaian'],
                    $konfigCheck['konfigurasi'] ?? null,
                    $idGuru,
                    $pemicu,
                    $konfigCheck['message'],
                    (int) $penilaianHeader['versi']
                );
            }

            return ['success' => false, 'code' => 422, 'message' => $konfigCheck['message']];
        }

        $konfig         = $konfigCheck['konfigurasi'];
        $idKonfig       = (int) $konfig['id_konfigurasi'];
        $kriteriaAktif  = array_values(array_filter(
            $konfig['kriteria'],
            static fn (array $kr): bool => (int) $kr['is_active'] === 1
        ));

        // 2b. Hitung Bobot Kebutuhan Stimulasi Anak (W) berdasarkan skor 7 aspek Tab 4
        // Aspek yang capaiannya lebih rendah memiliki kebutuhan stimulasi (defisit) lebih tinggi
        $defisitMap   = [];
        $totalDefisit = 0;
        foreach ($aspekWajib as $asp) {
            $aid              = (int) $asp['id_aspek'];
            $skor             = (int) ($penilaianDetails[$aid]['nilai'] ?? 50);
            $def              = max(10, (100 - $skor) + 10);
            $defisitMap[$aid] = $def;
            $totalDefisit    += $def;
        }

        // Tentukan bobot kriteria terhitung (w_j) untuk 7 kriteria aktif
        $topWeightKode = '';
        $maxWeight     = -1.0;
        foreach ($kriteriaAktif as &$kr) {
            $kode               = (string) $kr['kode_kriteria'];
            $aid                = $this->resolveIdAspekForKriteria($kr, $aspekWajib);
            $def                = $defisitMap[$aid] ?? 10;
            $bobotPersen        = round(($def / $totalDefisit) * 100.0, 2);
            $kr['bobot_persen'] = $bobotPersen;
            $kr['bobot_desimal'] = round($bobotPersen / 100.0, 4);
            $kr['id_aspek_terkait'] = $aid;
            $kr['skor_anak']    = $penilaianDetails[$aid]['nilai'] ?? 50;

            if ($bobotPersen > $maxWeight) {
                $maxWeight     = $bobotPersen;
                $topWeightKode = $kode;
            }
        }
        unset($kr);

        // Preload semua nilai alternatif manual untuk kriteria aktif konfigurasi ini jika ada
        $kritIdsManual = [];
        foreach ($kriteriaAktif as $kr) {
            $kritIdsManual[] = (int) $kr['id_kriteria'];
        }
        $altNilaiMap = [];
        if (! empty($kritIdsManual)) {
            $altNilaiRows = $this->db->table('spk_alternatif_nilai')
                ->whereIn('id_kriteria', $kritIdsManual)
                ->get()
                ->getResultArray();
            foreach ($altNilaiRows as $anr) {
                $k               = (int) $anr['id_kegiatan'] . ':' . (int) $anr['id_aspek'] . ':' . (int) $anr['id_kriteria'];
                $altNilaiMap[$k] = (float) $anr['nilai'];
            }
        }

        // Preload pemetaan skor anak terhadap tingkat kesulitan kegiatan (mudah/sedang/sulit)
        $pemetaanMap = [];
        $rawPemetaan = ! empty($konfig['pemetaan_skor'])
            ? $konfig['pemetaan_skor']
            : $this->db->table('spk_pemetaan_skor')->where('is_active', 1)->get()->getResultArray();
        foreach ($rawPemetaan as $ps) {
            $aid = (int) $ps['id_aspek'];
            $tk  = strtolower(trim((string) $ps['tingkat_kesulitan']));
            $pemetaanMap[$aid][$tk][] = [
                'min' => (int) $ps['skor_min'],
                'max' => (int) $ps['skor_max'],
                'val' => (float) $ps['nilai_kesesuaian'],
            ];
        }

        // 3. Evaluasi masing-masing 7 aspek secara terpisah
        $hasilPerAspek    = [];
        $countTersedia    = 0;
        $countBelum       = 0;
        $countSeriManual  = 0;

        foreach ($aspekWajib as $aspek) {
            $idAspek   = (int) $aspek['id_aspek'];
            $detail    = $penilaianDetails[$idAspek];
            $skorAnak  = (int) $detail['nilai'];

            // Ambil kegiatan aktif yang terhubung ke aspek ini DAN berlaku di semester/periode terpilih
            $kandidatRaw = $this->db->table('kegiatan k')
                ->select('k.id_kegiatan, k.nama_kegiatan, k.deskripsi_kegiatan, k.tingkat_kesulitan, ka.bobot_relevansi')
                ->join('kegiatan_aspek ka', 'k.id_kegiatan = ka.id_kegiatan', 'inner')
                ->join('kegiatan_periode kp', 'k.id_kegiatan = kp.id_kegiatan', 'inner')
                ->where('ka.id_aspek', $idAspek)
                ->where('kp.id_periode', $idPeriode)
                ->where('kp.is_active', 1)
                ->where('k.is_active', 1)
                ->orderBy('k.id_kegiatan', 'ASC')
                ->get()
                ->getResultArray();

            $lengkapList      = [];
            $tidakLengkapList = [];

            foreach ($kandidatRaw as $cand) {
                $idKegiatan  = (int) $cand['id_kegiatan'];
                $tingkat     = strtolower((string) $cand['tingkat_kesulitan']);
                $xValues     = [];
                $mappingDesc = [];

                foreach ($kriteriaAktif as $kr) {
                    $idKrit        = (int) $kr['id_kriteria'];
                    $kode          = (string) $kr['kode_kriteria'];
                    $targetAspekId = $this->resolveIdAspekForKriteria($kr, $aspekWajib);

                    // Cek relasi kegiatan_aspek
                    $relasi = $this->db->table('kegiatan_aspek')
                        ->where('id_kegiatan', $idKegiatan)
                        ->where('id_aspek', $targetAspekId)
                        ->get()
                        ->getRowArray();

                    if ($relasi) {
                        $skorKesesuaian = $this->resolveNilaiKesesuaianPemetaan(
                            $pemetaanMap,
                            $targetAspekId,
                            $tingkat,
                            (int) ($penilaianDetails[$targetAspekId]['nilai'] ?? 50)
                        );
                        $xValues[$kode]     = $skorKesesuaian;
                        $mappingDesc[$kode] = ucfirst($tingkat) . ' (Kesesuaian ' . number_format($skorKesesuaian, 1) . '/5)';
                    } else {
                        $altKey = $idKegiatan . ':' . $targetAspekId . ':' . $idKrit;
                        if (isset($altNilaiMap[$altKey]) && (float) $altNilaiMap[$altKey] > 0) {
                            $xVal              = min(5.0, max(1.0, (float) $altNilaiMap[$altKey]));
                            $xValues[$kode]    = $xVal;
                            $mappingDesc[$kode] = 'Nilai Alternatif Manual (Skor ' . (int) $xVal . '/5)';
                        } else {
                            $xValues[$kode]    = 1.0;
                            $mappingDesc[$kode] = 'Stimulasi Dasar (Skor 1/5)';
                        }
                    }
                }

                $lengkapList[] = [
                    'id_kegiatan'                => $idKegiatan,
                    'nama_kegiatan_snapshot'     => (string) $cand['nama_kegiatan'],
                    'deskripsi_kegiatan_snapshot' => $cand['deskripsi_kegiatan'],
                    'tingkat_kesulitan_snapshot' => $tingkat,
                    'bobot_relevansi_aspek'      => (float) $cand['bobot_relevansi'],
                    'status_kelengkapan'         => 'lengkap',
                    'kriteria_kurang'            => [],
                    'nilai_awal'                 => $xValues,
                    'mapping_desc'               => $mappingDesc,
                ];
            }

            if (empty($lengkapList)) {
                $countBelum++;
                $alasanKosong = 'Belum ada kegiatan pembelajaran aktif pada semester "' . $periode['nama_periode'] . '" untuk aspek ' . $aspek['nama_aspek'] . '.';

                $hasilPerAspek[] = [
                    'id_aspek'                     => $idAspek,
                    'kode_aspek_snapshot'          => (string) $aspek['kode_aspek'],
                    'nama_aspek_snapshot'          => (string) $aspek['nama_aspek'],
                    'urutan_aspek'                 => (int) $aspek['urutan'],
                    'skor_perkembangan_anak'       => $skorAnak,
                    'status_aspek'                 => 'belum_tersedia',
                    'id_kegiatan'                  => null,
                    'nama_kegiatan_snapshot'       => null,
                    'tingkat_kesulitan_snapshot'   => null,
                    'deskripsi_kegiatan_snapshot'  => null,
                    'nilai_preferensi'             => null,
                    'jumlah_alternatif_dievaluasi' => 0,
                    'is_tie'                       => 0,
                    'tie_kandidat'                 => [],
                    'catatan_tie_break'            => null,
                    'alasan_rekomendasi'           => $alasanKosong,
                    'rincian_nilai_kriteria'       => [],
                    'alternatif_rows'              => [],
                ];
                continue;
            }

            // 4. Hitung Nilai Maksimum tiap kriteria pada himpunan kandidat lengkap aspek ini (Benefit)
            $extrema = [];
            foreach ($kriteriaAktif as $kr) {
                $kode = (string) $kr['kode_kriteria'];
                $vals = array_map(static fn (array $item): float => (float) $item['nilai_awal'][$kode], $lengkapList);
                $maxV = max($vals);
                $extrema[$kode] = ['min' => min($vals), 'max' => $maxV > 0 ? $maxV : 1.0];
            }

            // 5. Normalisasi r_ij dan hitung preferensi V_i = Σ(w_j * r_ij)
            foreach ($lengkapList as &$cand) {
                $rValues    = [];
                $wContrib   = [];
                $rincian    = [];
                $prefScore  = 0.0;

                foreach ($kriteriaAktif as $kr) {
                    $kode  = (string) $kr['kode_kriteria'];
                    $jenis = (string) $kr['jenis_kriteria'];
                    $w     = ((float) $kr['bobot_persen']) / 100.0;
                    $x     = (float) $cand['nilai_awal'][$kode];

                    $maxV = $extrema[$kode]['max'];
                    $r    = $maxV > 0 ? ($x / $maxV) : 1.0;

                    $contrib    = $w * $r;
                    $prefScore += $contrib;

                    $rRounded         = round($r, 4);
                    $contribRounded   = round($contrib, 4);
                    $rValues[$kode]   = $rRounded;
                    $wContrib[$kode]  = $contribRounded;
                    $rincian[]        = [
                        'kode_kriteria'     => $kode,
                        'nama_kriteria'     => (string) $kr['nama_kriteria'],
                        'jenis_kriteria'    => $jenis,
                        'bobot_persen'      => (float) $kr['bobot_persen'],
                        'nilai_awal'        => $x,
                        'nilai_normalisasi' => $rRounded,
                        'kontribusi_bobot'  => $contribRounded,
                        'extrema_acuan'     => $maxV,
                    ];
                }

                $cand['nilai_normalisasi'] = $rValues;
                $cand['kontribusi_bobot']  = $wContrib;
                $cand['nilai_preferensi']  = round($prefScore, 4);
                $cand['rincian_kriteria']  = $rincian;
            }
            unset($cand);

            // 6. Urutkan kandidat dengan aturan deterministik & deteksi nilai preferensi seri
            usort($lengkapList, static function (array $a, array $b) use ($topWeightKode): int {
                $diffPref = $b['nilai_preferensi'] <=> $a['nilai_preferensi'];
                if (abs($b['nilai_preferensi'] - $a['nilai_preferensi']) > self::EPSILON) {
                    return $diffPref;
                }
                // Tie-break 1: bobot_relevansi pada aspek terkait (lebih tinggi menang)
                if (abs($b['bobot_relevansi_aspek'] - $a['bobot_relevansi_aspek']) > 0.0001) {
                    return $b['bobot_relevansi_aspek'] <=> $a['bobot_relevansi_aspek'];
                }
                // Tie-break 2: nilai awal tertinggi pada kriteria berbobot paling besar
                if ($topWeightKode !== '') {
                    $xa = (float) ($a['nilai_awal'][$topWeightKode] ?? 0);
                    $xb = (float) ($b['nilai_awal'][$topWeightKode] ?? 0);
                    if (abs($xb - $xa) > 0.0001) {
                        return $xb <=> $xa;
                    }
                }
                // Tie-break 3: ID kegiatan terkecil (konsisten, tidak pernah acak)
                return $a['id_kegiatan'] <=> $b['id_kegiatan'];
            });

            $topPref    = (float) $lengkapList[0]['nilai_preferensi'];
            $tiedItems  = array_values(array_filter(
                $lengkapList,
                static fn (array $item): bool => abs((float) $item['nilai_preferensi'] - $topPref) <= self::EPSILON
            ));
            $isTie      = count($tiedItems) > 1;
            $statusAspek = 'direkomendasikan';
            $catatanTie = null;
            $tieKandidatPayload = [];

            if ($isTie) {
                $tieKandidatPayload = array_map(static fn (array $item): array => [
                    'id_kegiatan'           => $item['id_kegiatan'],
                    'nama_kegiatan'         => $item['nama_kegiatan_snapshot'],
                    'tingkat_kesulitan'     => $item['tingkat_kesulitan_snapshot'],
                    'nilai_preferensi'      => $item['nilai_preferensi'],
                    'bobot_relevansi_aspek' => $item['bobot_relevansi_aspek'],
                ], $tiedItems);

                $topRel = (float) $tiedItems[0]['bobot_relevansi_aspek'];
                $sameTopRel = array_filter(
                    $tiedItems,
                    static fn (array $item): bool => abs((float) $item['bobot_relevansi_aspek'] - $topRel) <= 0.0001
                );

                if (count($sameTopRel) === 1) {
                    $catatanTie = 'Nilai preferensi tertinggi seri (' . number_format($topPref, 4) . ') di antara ' . count($tiedItems) . ' kegiatan. Kandidat utama dipilih menggunakan tie-break bobot relevansi aspek tertinggi (' . $topRel . ').';
                } else {
                    $statusAspek = 'seri_perlu_konfirmasi';
                    $countSeriManual++;
                    $catatanTie = 'Terdapat ' . count($tiedItems) . ' kegiatan dengan nilai preferensi tertinggi sama (' . number_format($topPref, 4) . ') dan relevansi setara. Ditampilkan kandidat utama secara konsisten serta daftar kandidat seri untuk konfirmasi Guru.';
                }
            }

            $winner = $lengkapList[0];
            $countTersedia++;

            foreach ($lengkapList as $idx => &$cand) {
                $cand['peringkat_aspek'] = $idx + 1;
                $cand['is_terpilih']     = ($idx === 0) ? 1 : 0;
            }
            unset($cand);

            $alasanMenang = 'Kegiatan "' . $winner['nama_kegiatan_snapshot'] . '" memperoleh nilai preferensi SAW tertinggi ('
                . number_format((float) $winner['nilai_preferensi'], 4) . ') dari ' . count($lengkapList)
                . ' alternatif pada aspek ' . $aspek['nama_aspek']
                . ' (skor anak: ' . $skorAnak . ', kesulitan: ' . $winner['tingkat_kesulitan_snapshot'] . ').';
            if ($catatanTie !== null) {
                $alasanMenang .= ' ' . $catatanTie;
            }

            $hasilPerAspek[] = [
                'id_aspek'                     => $idAspek,
                'kode_aspek_snapshot'          => (string) $aspek['kode_aspek'],
                'nama_aspek_snapshot'          => (string) $aspek['nama_aspek'],
                'urutan_aspek'                 => (int) $aspek['urutan'],
                'skor_perkembangan_anak'       => $skorAnak,
                'status_aspek'                 => $statusAspek,
                'id_kegiatan'                  => $winner['id_kegiatan'],
                'nama_kegiatan_snapshot'       => $winner['nama_kegiatan_snapshot'],
                'tingkat_kesulitan_snapshot'   => $winner['tingkat_kesulitan_snapshot'],
                'deskripsi_kegiatan_snapshot'  => $winner['deskripsi_kegiatan_snapshot'],
                'nilai_preferensi'             => $winner['nilai_preferensi'],
                'jumlah_alternatif_dievaluasi' => count($lengkapList),
                'is_tie'                       => $isTie ? 1 : 0,
                'tie_kandidat'                 => $tieKandidatPayload,
                'catatan_tie_break'            => $catatanTie,
                'alasan_rekomendasi'           => $alasanMenang,
                'rincian_nilai_kriteria'       => $winner['rincian_kriteria'],
                'alternatif_rows'              => array_merge($lengkapList, $tidakLengkapList),
            ];
        }

        // Tentukan status perhitungan keseluruhan
        $statusPerhitungan = ($countBelum === 0 && $countTersedia === count($aspekWajib))
            ? 'selesai'
            : ($countTersedia > 0 ? 'sebagian' : 'terkendala');

        $ringkasanCatatan = 'Perhitungan SAW selesai: ' . $countTersedia . ' aspek memiliki rekomendasi'
            . ($countBelum > 0 ? ', ' . $countBelum . ' aspek belum memiliki alternatif yang memenuhi syarat' : '')
            . ($countSeriManual > 0 ? ', ' . $countSeriManual . ' aspek memiliki kondisi seri untuk tinjauan Guru' : '')
            . '.';

        // Snapshot konfigurasi kriteria & pemetaan skor agar riwayat tetap utuh meski konfigurasi berubah di masa depan
        $kritSnapshot = array_map(static fn (array $kr): array => [
            'id_kriteria'    => (int) $kr['id_kriteria'],
            'kode_kriteria'  => (string) $kr['kode_kriteria'],
            'nama_kriteria'  => (string) $kr['nama_kriteria'],
            'jenis_kriteria' => (string) $kr['jenis_kriteria'],
            'bobot_persen'   => (float) $kr['bobot_persen'],
            'bobot_desimal'  => round(((float) $kr['bobot_persen']) / 100.0, 4),
            'sumber_nilai'   => (string) $kr['sumber_nilai'],
        ], $kriteriaAktif);

        $pemetaanSnapshot = $konfig['pemetaan_skor'] ?? [];
        $namaGuru         = $this->resolveNamaGuru($idGuru);

        // 7. Simpan seluruh hasil perhitungan dalam satu transaksi atomik
        $this->db->transBegin();
        try {
            $now = date('Y-m-d H:i:s');

            // Tandai hasil sebelumnya sebagai riwayat (`is_latest = 0`) tanpa pernah menghapusnya
            $this->db->table('spk_perhitungan')
                ->where('id_anak', $idAnak)
                ->where('id_periode', $idPeriode)
                ->where('is_latest', 1)
                ->update([
                    'is_latest'  => 0,
                    'updated_at' => $now,
                ]);

            $kodePerhitungan = 'SAW-' . date('YmdHis') . '-A' . $idAnak . '-P' . $idPeriode . '-' . random_int(100, 999);

            $insertHeaderData = [
                'kode_perhitungan'             => $kodePerhitungan,
                'id_anak'                      => $idAnak,
                'id_penilaian'                 => (int) $penilaianHeader['id_penilaian'],
                'versi_penilaian'              => (int) $penilaianHeader['versi'],
                'id_periode'                   => $idPeriode,
                'id_konfigurasi'               => $idKonfig,
                'kode_versi_konfigurasi'       => (string) $konfig['kode_versi'],
                'pemicu'                       => $pemicu,
                'status_perhitungan'           => $statusPerhitungan,
                'is_latest'                    => 1,
                'nama_anak_snapshot'           => (string) $anak['nama_anak'],
                'nama_kelas_snapshot'          => $anak['nama_kelas'] ?? null,
                'nama_periode_snapshot'        => (string) $periode['nama_periode'],
                'tahun_ajaran_snapshot'        => (string) $periode['tahun_ajaran'],
                'semester_snapshot'            => (string) $periode['semester'],
                'kriteria_bobot_snapshot_json' => json_encode($kritSnapshot, JSON_UNESCAPED_UNICODE),
                'pemetaan_skor_snapshot_json'  => json_encode($pemetaanSnapshot, JSON_UNESCAPED_UNICODE),
                'ringkasan_catatan'            => $ringkasanCatatan,
                'dihitung_oleh_guru'           => $idGuru,
                'nama_guru_snapshot'           => $namaGuru,
                'dihitung_pada'                => $now,
                'created_at'                   => $now,
                'updated_at'                   => $now,
            ];
            if ($this->db->fieldExists('ringkasan_sumber_nilai_json', 'spk_perhitungan')) {
                $insertHeaderData['ringkasan_sumber_nilai_json'] = json_encode($ringkasanSumberNilai, JSON_UNESCAPED_UNICODE);
            }
            $this->db->table('spk_perhitungan')->insert($insertHeaderData);
            $idPerhitungan = (int) $this->db->insertID();

            foreach ($hasilPerAspek as $ha) {
                $this->db->table('spk_rekomendasi_detail')->insert([
                    'id_perhitungan'               => $idPerhitungan,
                    'id_anak'                      => $idAnak,
                    'id_periode'                   => $idPeriode,
                    'id_penilaian'                 => (int) $penilaianHeader['id_penilaian'],
                    'id_aspek'                     => $ha['id_aspek'],
                    'kode_aspek_snapshot'          => $ha['kode_aspek_snapshot'],
                    'nama_aspek_snapshot'          => $ha['nama_aspek_snapshot'],
                    'urutan_aspek'                 => $ha['urutan_aspek'],
                    'skor_perkembangan_anak'       => $ha['skor_perkembangan_anak'],
                    'status_aspek'                 => $ha['status_aspek'],
                    'id_kegiatan'                  => $ha['id_kegiatan'],
                    'nama_kegiatan_snapshot'       => $ha['nama_kegiatan_snapshot'],
                    'tingkat_kesulitan_snapshot'   => $ha['tingkat_kesulitan_snapshot'],
                    'deskripsi_kegiatan_snapshot'  => $ha['deskripsi_kegiatan_snapshot'],
                    'nilai_preferensi'             => $ha['nilai_preferensi'],
                    'jumlah_alternatif_dievaluasi' => $ha['jumlah_alternatif_dievaluasi'],
                    'is_tie'                       => $ha['is_tie'],
                    'tie_kandidat_json'            => ! empty($ha['tie_kandidat'])
                        ? json_encode($ha['tie_kandidat'], JSON_UNESCAPED_UNICODE)
                        : null,
                    'catatan_tie_break'            => $ha['catatan_tie_break'],
                    'alasan_rekomendasi'           => $ha['alasan_rekomendasi'],
                    'rincian_nilai_kriteria_json'  => ! empty($ha['rincian_nilai_kriteria'])
                        ? json_encode($ha['rincian_nilai_kriteria'], JSON_UNESCAPED_UNICODE)
                        : null,
                    'created_at'                   => $now,
                ]);
                $idRekomendasi = (int) $this->db->insertID();

                foreach ($ha['alternatif_rows'] as $altRow) {
                    $this->db->table('spk_perhitungan_alternatif')->insert([
                        'id_perhitungan'             => $idPerhitungan,
                        'id_rekomendasi'             => $idRekomendasi,
                        'id_aspek'                   => $ha['id_aspek'],
                        'id_kegiatan'                => $altRow['id_kegiatan'],
                        'nama_kegiatan_snapshot'     => $altRow['nama_kegiatan_snapshot'],
                        'tingkat_kesulitan_snapshot' => $altRow['tingkat_kesulitan_snapshot'],
                        'bobot_relevansi_aspek'      => $altRow['bobot_relevansi_aspek'],
                        'status_kelengkapan'         => $altRow['status_kelengkapan'],
                        'kriteria_kurang_json'       => ! empty($altRow['kriteria_kurang'])
                            ? json_encode($altRow['kriteria_kurang'], JSON_UNESCAPED_UNICODE)
                            : null,
                        'nilai_awal_json'            => ! empty($altRow['nilai_awal'])
                            ? json_encode($altRow['nilai_awal'], JSON_UNESCAPED_UNICODE)
                            : null,
                        'nilai_normalisasi_json'     => $altRow['nilai_normalisasi'] !== null
                            ? json_encode($altRow['nilai_normalisasi'], JSON_UNESCAPED_UNICODE)
                            : null,
                        'kontribusi_bobot_json'      => $altRow['kontribusi_bobot'] !== null
                            ? json_encode($altRow['kontribusi_bobot'], JSON_UNESCAPED_UNICODE)
                            : null,
                        'nilai_preferensi'           => $altRow['nilai_preferensi'],
                        'peringkat_aspek'            => $altRow['peringkat_aspek'],
                        'is_terpilih'                => $altRow['is_terpilih'],
                        'created_at'                 => $now,
                    ]);
                }
            }

            if ($this->db->transStatus() === false) {
                $this->db->transRollback();

                return ['success' => false, 'code' => 500, 'message' => 'Gagal menyimpan hasil perhitungan SAW ke database.'];
            }

            $this->db->transCommit();

            return [
                'success'            => true,
                'status_perhitungan' => $statusPerhitungan,
                'message'            => $ringkasanCatatan,
                'data'               => $this->perhitunganModel->getPerhitunganDetail($idPerhitungan, true),
            ];
        } catch (\Throwable $e) {
            $this->db->transRollback();

            return ['success' => false, 'code' => 500, 'message' => 'Kesalahan perhitungan SAW: ' . $e->getMessage()];
        }
    }

    /**
     * Memungkinkan Guru mengonfirmasi salah satu kandidat alternatif pada kondisi nilai preferensi seri.
     *
     * @return array{success: bool, code?: int, message: string, data?: array<string, mixed>}
     */
    public function selectTiedCandidate(int $idRekomendasi, int $idKegiatanBaru, int $idGuru, ?string $catatan = null): array
    {
        $rek = $this->db->table('spk_rekomendasi_detail')
            ->where('id_rekomendasi', $idRekomendasi)
            ->get()
            ->getRowArray();

        if (! $rek) {
            return ['success' => false, 'code' => 404, 'message' => 'Detail rekomendasi aspek tidak ditemukan.'];
        }
        if ((int) $rek['is_tie'] !== 1) {
            return ['success' => false, 'code' => 422, 'message' => 'Aspek ini tidak berada dalam kondisi seri.'];
        }

        $tieKandidat = json_decode((string) ($rek['tie_kandidat_json'] ?? '[]'), true) ?: [];
        $matched     = null;
        foreach ($tieKandidat as $tk) {
            if ((int) ($tk['id_kegiatan'] ?? 0) === $idKegiatanBaru) {
                $matched = $tk;
                break;
            }
        }

        if ($matched === null) {
            return ['success' => false, 'code' => 422, 'message' => 'Kegiatan yang dipilih bukan bagian dari daftar kandidat seri pada perhitungan ini.'];
        }

        $kegiatanRow = $this->db->table('kegiatan')
            ->where('id_kegiatan', $idKegiatanBaru)
            ->get()
            ->getRowArray();
        if (! $kegiatanRow) {
            return ['success' => false, 'code' => 404, 'message' => 'Data kegiatan tidak ditemukan.'];
        }

        $altRow = $this->db->table('spk_perhitungan_alternatif')
            ->where('id_rekomendasi', $idRekomendasi)
            ->where('id_kegiatan', $idKegiatanBaru)
            ->get()
            ->getRowArray();

        $namaGuru = $this->resolveNamaGuru($idGuru) ?? 'Guru';
        $catatanFinal = trim((string) ($catatan ?? ''));
        $tieNote = 'Keputusan tie-break dikonfirmasi oleh ' . $namaGuru . ': memilih "' . $kegiatanRow['nama_kegiatan'] . '"'
            . ($catatanFinal !== '' ? ' (' . $catatanFinal . ').' : '.');

        $this->db->transBegin();
        try {
            $this->db->table('spk_perhitungan_alternatif')
                ->where('id_rekomendasi', $idRekomendasi)
                ->update(['is_terpilih' => 0]);

            if ($altRow) {
                $this->db->table('spk_perhitungan_alternatif')
                    ->where('id_alt_hasil', (int) $altRow['id_alt_hasil'])
                    ->update(['is_terpilih' => 1]);
            }

            $this->db->table('spk_rekomendasi_detail')
                ->where('id_rekomendasi', $idRekomendasi)
                ->update([
                    'status_aspek'                => 'direkomendasikan',
                    'id_kegiatan'                 => $idKegiatanBaru,
                    'nama_kegiatan_snapshot'      => (string) $kegiatanRow['nama_kegiatan'],
                    'tingkat_kesulitan_snapshot'  => (string) $kegiatanRow['tingkat_kesulitan'],
                    'deskripsi_kegiatan_snapshot' => $kegiatanRow['deskripsi_kegiatan'],
                    'catatan_tie_break'           => $tieNote,
                    'alasan_rekomendasi'          => 'Kegiatan "' . $kegiatanRow['nama_kegiatan'] . '" ditetapkan dari kandidat seri (Vi=' . number_format((float) $rek['nilai_preferensi'], 4) . '). ' . $tieNote,
                ]);

            if ($this->db->transStatus() === false) {
                $this->db->transRollback();

                return ['success' => false, 'code' => 500, 'message' => 'Gagal memperbarui konfirmasi kandidat seri.'];
            }

            $this->db->transCommit();

            return [
                'success' => true,
                'message' => 'Kandidat seri berhasil dikonfirmasi untuk aspek ' . $rek['nama_aspek_snapshot'] . '.',
                'data'    => $this->perhitunganModel->getPerhitunganDetail((int) $rek['id_perhitungan'], true),
            ];
        } catch (\Throwable $e) {
            $this->db->transRollback();

            return ['success' => false, 'code' => 500, 'message' => 'Gagal memilih kandidat seri: ' . $e->getMessage()];
        }
    }

    /**
     * Memastikan sumber penilaian sah, lengkap tepat 7 aspek wajib, sesuai anak & periode.
     *
     * @return array{
     *   valid: bool,
     *   message: string,
     *   header?: array<string, mixed>,
     *   details_by_aspek?: array<int, array<string, mixed>>,
     *   aspek_wajib?: list<array<string, mixed>>
     * }
     */
    private function resolveAndValidateAssessment(int $idAnak, int $idPeriode, ?int $explicitIdPenilaian = null): array
    {
        $aspekWajib = $this->aspekModel->getMandatoryActiveAspek();
        if (count($aspekWajib) !== 7) {
            return ['valid' => false, 'message' => 'Master 7 aspek perkembangan wajib belum lengkap aktif (saat ini: ' . count($aspekWajib) . ').'];
        }

        if ($explicitIdPenilaian !== null && $explicitIdPenilaian > 0) {
            $header = $this->db->table('penilaian_umum_header')
                ->where('id_penilaian', $explicitIdPenilaian)
                ->where('id_anak', $idAnak)
                ->where('id_periode', $idPeriode)
                ->get()
                ->getRowArray();

            if (! $header) {
                return ['valid' => false, 'message' => 'Penilaian yang dipilih tidak sesuai dengan anak atau periode penilaian.'];
            }
        } else {
            // Ambil 1 penilaian terbaru pada periode terpilih (TIDAK merata-rata penilaian lama & baru)
            $header = $this->db->table('penilaian_umum_header')
                ->where('id_anak', $idAnak)
                ->where('id_periode', $idPeriode)
                ->orderBy('tanggal_nilai', 'DESC')
                ->orderBy('id_penilaian', 'DESC')
                ->get()
                ->getRowArray();

            if (! $header) {
                return ['valid' => false, 'message' => 'Anak belum memiliki penilaian 7 aspek yang lengkap pada periode ini.'];
            }
        }

        $detailRows = $this->db->table('penilaian_umum_detail')
            ->where('id_penilaian', (int) $header['id_penilaian'])
            ->get()
            ->getResultArray();

        $detailByAspek = [];
        foreach ($detailRows as $dr) {
            $aid                 = (int) $dr['id_aspek'];
            $detailByAspek[$aid] = $dr;
        }

        $missingAspek = [];
        foreach ($aspekWajib as $aw) {
            $aid = (int) $aw['id_aspek'];
            if (! isset($detailByAspek[$aid])) {
                $missingAspek[] = (string) $aw['nama_aspek'];
                continue;
            }
            $score = $this->penilaianModel->parseStrictIntegerScore($detailByAspek[$aid]['nilai'] ?? null);
            if ($score === null) {
                $missingAspek[] = (string) $aw['nama_aspek'] . ' (skor tidak valid)';
            }
        }

        if (! empty($missingAspek)) {
            return [
                'valid'   => false,
                'message' => 'Penilaian perkembangan anak belum lengkap untuk 7 aspek (' . implode(', ', $missingAspek) . ').',
            ];
        }

        return [
            'valid'            => true,
            'message'          => 'OK',
            'header'           => $header,
            'details_by_aspek' => $detailByAspek,
            'aspek_wajib'      => $aspekWajib,
        ];
    }

    /**
     * Mencatat status kendala saat Modul 3 memicu perhitungan otomatis tetapi konfigurasi/data SAW belum siap,
     * tanpa menggagalkan penyimpanan penilaian Modul 3 dan tanpa menimpa rekomendasi valid sebelumnya.
     *
     * @param array<string, mixed>      $anak
     * @param array<string, mixed>      $periode
     * @param ?array<string, mixed>     $konfig
     * @return array<string, mixed>
     */
    private function recordBlockedAutoRun(
        array $anak,
        array $periode,
        ?int $idPenilaian,
        ?array $konfig,
        ?int $idGuru,
        string $pemicu,
        string $alasan,
        ?int $versiPenilaian = null
    ): array {
        $idAnak    = (int) $anak['id_anak'];
        $idPeriode = (int) $periode['id_periode'];
        $now       = date('Y-m-d H:i:s');

        // Pertahankan is_latest = 1 pada hasil valid sebelumnya jika sudah ada
        $hasPriorValid = $this->db->table('spk_perhitungan')
            ->where('id_anak', $idAnak)
            ->where('id_periode', $idPeriode)
            ->where('is_latest', 1)
            ->whereIn('status_perhitungan', ['selesai', 'sebagian'])
            ->countAllResults() > 0;

        $isLatest = $hasPriorValid ? 0 : 1;

        if (! $hasPriorValid) {
            $this->db->table('spk_perhitungan')
                ->where('id_anak', $idAnak)
                ->where('id_periode', $idPeriode)
                ->where('is_latest', 1)
                ->update(['is_latest' => 0, 'updated_at' => $now]);
        }

        $kode = 'SAW-BLOCK-' . date('YmdHis') . '-A' . $idAnak . '-P' . $idPeriode . '-' . random_int(100, 999);
        $this->db->table('spk_perhitungan')->insert([
            'kode_perhitungan'       => $kode,
            'id_anak'                => $idAnak,
            'id_penilaian'           => $idPenilaian,
            'versi_penilaian'        => $versiPenilaian,
            'id_periode'             => $idPeriode,
            'id_konfigurasi'         => isset($konfig['id_konfigurasi']) ? (int) $konfig['id_konfigurasi'] : null,
            'kode_versi_konfigurasi' => $konfig['kode_versi'] ?? null,
            'pemicu'                 => $pemicu,
            'status_perhitungan'     => 'terkendala',
            'is_latest'              => $isLatest,
            'nama_anak_snapshot'     => (string) $anak['nama_anak'],
            'nama_kelas_snapshot'    => $anak['nama_kelas'] ?? null,
            'nama_periode_snapshot'  => (string) $periode['nama_periode'],
            'tahun_ajaran_snapshot'  => (string) $periode['tahun_ajaran'],
            'semester_snapshot'      => (string) $periode['semester'],
            'ringkasan_catatan'      => $alasan,
            'dihitung_oleh_guru'     => $idGuru,
            'nama_guru_snapshot'     => $this->resolveNamaGuru($idGuru),
            'dihitung_pada'          => $now,
            'created_at'             => $now,
            'updated_at'             => $now,
        ]);

        return [
            'success'            => false,
            'code'               => 200,
            'status_perhitungan' => 'terkendala',
            'message'            => $alasan,
            'data'               => [
                'id_perhitungan' => (int) $this->db->insertID(),
                'status'         => 'terkendala',
            ],
        ];
    }

    /**
     * Memetakan kriteria SAW ke ID aspek perkembangan PAUD yang bersesuaian.
     *
     * @param array<string, mixed> $kriteria
     * @param array<int, array<string, mixed>> $aspekList
     */
    private function resolveIdAspekForKriteria(array $kriteria, array $aspekList): int
    {
        $kode = strtoupper(trim((string) ($kriteria['kode_kriteria'] ?? '')));
        $nama = strtolower(trim((string) ($kriteria['nama_kriteria'] ?? '')));

        // Pemetaan standar 7 kriteria ke ref_aspek_perkembangan
        if ($kode === 'C1' || str_contains($nama, 'agama') || str_contains($nama, 'moral')) {
            return 7; // keagamaan_moral
        }
        if ($kode === 'C2' || str_contains($nama, 'kasar')) {
            return 3; // motorik_kasar
        }
        if ($kode === 'C3' || str_contains($nama, 'halus')) {
            return 2; // motorik_halus
        }
        if ($kode === 'C4' || str_contains($nama, 'kognitif')) {
            return 1; // kognitif
        }
        if ($kode === 'C5' || str_contains($nama, 'bahasa')) {
            return 4; // bahasa
        }
        if ($kode === 'C6' || str_contains($nama, 'sosial') || str_contains($nama, 'emosional')) {
            return 5; // sosial_emosional
        }
        if ($kode === 'C7' || str_contains($nama, 'seni')) {
            return 6; // seni
        }

        // Pencocokan dinamis berdasarkan aspek list
        foreach ($aspekList as $asp) {
            $aspKode = strtolower((string) ($asp['kode_aspek'] ?? ''));
            $aspNama = strtolower((string) ($asp['nama_aspek'] ?? ''));
            if ($aspKode !== '' && str_contains($nama, $aspKode)) {
                return (int) $asp['id_aspek'];
            }
            if ($aspNama !== '' && (str_contains($nama, $aspNama) || str_contains($aspNama, $nama))) {
                return (int) $asp['id_aspek'];
            }
        }

        // Fallback berdasarkan urutan jika ada
        $urutan = (int) ($kriteria['urutan'] ?? 1);
        if (isset($aspekList[$urutan - 1]['id_aspek'])) {
            return (int) $aspekList[$urutan - 1]['id_aspek'];
        }

        return 1;
    }

    private function resolveNamaGuru(?int $idGuru): ?string
    {
        if ($idGuru === null || $idGuru <= 0) {
            return null;
        }
        $row = $this->db->table('guru')->select('nama')->where('id_guru', $idGuru)->get()->getRowArray();

        return $row['nama'] ?? null;
    }

    /**
     * Menentukan skor kesesuaian alternatif kegiatan (1-5) berdasarkan skor capaian perkembangan anak dan tingkat kesulitan kegiatan.
     * Menggunakan tabel master spk_pemetaan_skor dengan fallback pedagogis standar PAUD.
     */
    private function resolveNilaiKesesuaianPemetaan(
        array $pemetaanMap,
        int $idAspek,
        string $tingkatKesulitan,
        int $skorAnak
    ): float {
        $tingkat = strtolower(trim($tingkatKesulitan));
        $ranges  = $pemetaanMap[$idAspek][$tingkat] ?? [];
        foreach ($ranges as $r) {
            if ($skorAnak >= $r['min'] && $skorAnak <= $r['max']) {
                return (float) $r['val'];
            }
        }

        // Fallback pedagogis standar PAUD:
        // Skor 1-35 (Tahap Awal): mudah = 5, sedang = 3, sulit = 1
        // Skor 36-70 (Tahap Berkembang): sedang = 5, mudah = 3, sulit = 3
        // Skor 71-100 (Tahap Mahir / Pengayaan): sulit = 5, sedang = 4, mudah = 2
        if ($skorAnak <= 35) {
            return match ($tingkat) {
                'mudah' => 5.0,
                'sedang' => 3.0,
                default => 1.0,
            };
        }
        if ($skorAnak <= 70) {
            return match ($tingkat) {
                'sedang' => 5.0,
                'mudah' => 3.0,
                default => 3.0,
            };
        }

        return match ($tingkat) {
            'sulit' => 5.0,
            'sedang' => 4.0,
            default => 2.0,
        };
    }

    /**
     * Mengambil, memvalidasi, dan menggabungkan nilai dari:
     * - Tab 1: IQRO (WAJIB, LANCAR = 100, ULANGI = 0 -> memperkaya Aspek Keagamaan & Moral; Jilid/Halaman hanya catatan)
     * - Tab 2: ABACAGA (WAJIB, LANCAR = 100, ULANGI = 0 -> memperkaya Aspek Bahasa; Jilid/Halaman hanya catatan)
     * - Tab 3: Penilaian Tambahan (OPSIONAL, skor 1-100 -> memperkaya Aspek pilihan Guru)
     * - Tab 4: Penilaian SPK 7 Aspek (WAJIB, skor 1-100)
     *
     * @param array<string, mixed>              $periode
     * @param list<array<string, mixed>>        $aspekWajib
     * @param array<int, array<string, mixed>>  $penilaianDetails
     * @return array<string, mixed>
     */
    public function resolveAndMergeMultiTabScores(
        int $idAnak,
        array $periode,
        array $aspekWajib,
        array $penilaianDetails
    ): array {
        $idPeriode  = (int) $periode['id_periode'];
        $tglMulai   = (string) ($periode['tanggal_mulai'] ?? '2000-01-01');
        $tglSelesai = (string) ($periode['tanggal_selesai'] ?? '2099-12-31');

        // 1. Ambil nilai IQRO pada periode terpilih
        $iqroRows = $this->db->table('penilaian_iqro')
            ->where('id_anak', $idAnak)
            ->groupStart()
                ->where('id_periode', $idPeriode)
                ->orGroupStart()
                    ->where('id_periode IS NULL', null, false)
                    ->where('tanggal_nilai >=', $tglMulai)
                    ->where('tanggal_nilai <=', $tglSelesai)
                ->groupEnd()
            ->groupEnd()
            ->orderBy('tanggal_nilai', 'DESC')
            ->orderBy('id_penilaian_iqro', 'DESC')
            ->get()
            ->getResultArray();

        // 2. Ambil nilai ABACAGA pada periode terpilih
        $abacagaRows = $this->db->table('penilaian_abacaga')
            ->where('id_anak', $idAnak)
            ->groupStart()
                ->where('id_periode', $idPeriode)
                ->orGroupStart()
                    ->where('id_periode IS NULL', null, false)
                    ->where('tanggal_nilai >=', $tglMulai)
                    ->where('tanggal_nilai <=', $tglSelesai)
                ->groupEnd()
            ->groupEnd()
            ->orderBy('tanggal_nilai', 'DESC')
            ->orderBy('id_penilaian_abacaga', 'DESC')
            ->get()
            ->getResultArray();

        // 3. Validasi syarat wajib 3 tab (IQRO, ABACAGA, dan Penilaian SPK 7 Aspek)
        $missingTabs = [];
        if (empty($iqroRows)) {
            $missingTabs[] = 'Penilaian IQRO';
        }
        if (empty($abacagaRows)) {
            $missingTabs[] = 'Penilaian ABACAGA';
        }
        if (! empty($missingTabs)) {
            return [
                'valid'        => false,
                'missing_tabs' => $missingTabs,
                'message'      => 'Perhitungan SPK belum dapat dijalankan karena penilaian wajib pada periode ini belum lengkap: '
                    . implode(' dan ', $missingTabs)
                    . '. Pastikan 3 tab wajib (IQRO, ABACAGA, dan Penilaian SPK 7 Aspek) sudah diisi terlebih dahulu.',
            ];
        }

        // Konversi IQRO: LANCAR = 100, ULANGI = 0
        $iqroSum = 0;
        foreach ($iqroRows as $ir) {
            $iqroSum += strtoupper(trim((string) ($ir['nilai'] ?? ''))) === 'LANCAR' ? 100 : 0;
        }
        $skorIqro   = round($iqroSum / count($iqroRows), 1);
        $latestIqro = $iqroRows[0];

        // Konversi ABACAGA: LANCAR = 100, ULANGI = 0
        $abacagaSum = 0;
        foreach ($abacagaRows as $ar) {
            $abacagaSum += strtoupper(trim((string) ($ar['nilai'] ?? ''))) === 'LANCAR' ? 100 : 0;
        }
        $skorAbacaga   = round($abacagaSum / count($abacagaRows), 1);
        $latestAbacaga = $abacagaRows[0];

        // 4. Ambil Penilaian Tambahan (OPSIONAL) pada periode terpilih
        $tambahanRows = [];
        if ($this->db->tableExists('penilaian_tambahan')) {
            $tambahanRows = $this->db->table('penilaian_tambahan pt')
                ->select('pt.*, r.nama_aspek, r.kode_aspek')
                ->join('ref_aspek_perkembangan r', 'pt.id_aspek = r.id_aspek', 'left')
                ->where('pt.id_anak', $idAnak)
                ->groupStart()
                    ->where('pt.id_periode', $idPeriode)
                    ->orGroupStart()
                        ->where('pt.id_periode IS NULL', null, false)
                        ->where('pt.tanggal_nilai >=', $tglMulai)
                        ->where('pt.tanggal_nilai <=', $tglSelesai)
                    ->groupEnd()
                ->groupEnd()
                ->orderBy('pt.tanggal_nilai', 'DESC')
                ->orderBy('pt.id_penilaian_tambahan', 'DESC')
                ->get()
                ->getResultArray();
        }

        $tambahanByAspek = [];
        $tambahanSummaryItems = [];
        foreach ($tambahanRows as $tr) {
            $aid = (int) $tr['id_aspek'];
            $tambahanByAspek[$aid][] = $tr;
            $tambahanSummaryItems[]  = [
                'id_penilaian_tambahan' => (int) $tr['id_penilaian_tambahan'],
                'id_aspek'              => $aid,
                'nama_aspek'            => (string) ($tr['nama_aspek'] ?? '-'),
                'nama_penilaian'        => (string) $tr['nama_penilaian'],
                'nilai'                 => (int) $tr['nilai'],
                'catatan_guru'          => $tr['catatan_guru'] ?? null,
                'tanggal_nilai'         => (string) $tr['tanggal_nilai'],
            ];
        }

        // Identifikasi ID Aspek Keagamaan & Moral (untuk IQRO) dan Aspek Bahasa (untuk ABACAGA)
        $idAspekAgama  = 7;
        $idAspekBahasa = 4;
        foreach ($aspekWajib as $aw) {
            $kode = strtolower(trim((string) ($aw['kode_aspek'] ?? '')));
            if ($kode === 'keagamaan_moral') {
                $idAspekAgama = (int) $aw['id_aspek'];
            } elseif ($kode === 'bahasa') {
                $idAspekBahasa = (int) $aw['id_aspek'];
            }
        }

        // 5. Gabungkan skor per aspek secara transparan (Cara A)
        $mergedDetails  = $penilaianDetails;
        $rincian7Aspek  = [];

        foreach ($aspekWajib as $aw) {
            $aid         = (int) $aw['id_aspek'];
            $skorSpkAwal = (int) ($penilaianDetails[$aid]['nilai'] ?? 50);

            $komponen = [
                [
                    'sumber' => 'Penilaian SPK',
                    'label'  => 'Skor Observasi Aspek',
                    'nilai'  => $skorSpkAwal,
                ],
            ];

            if ($aid === $idAspekAgama) {
                $komponen[] = [
                    'sumber' => 'IQRO',
                    'label'  => 'Konversi IQRO (' . count($iqroRows) . ' catatan, terbaru: ' . $latestIqro['nilai'] . ')',
                    'nilai'  => $skorIqro,
                ];
            }

            if ($aid === $idAspekBahasa) {
                $komponen[] = [
                    'sumber' => 'ABACAGA',
                    'label'  => 'Konversi ABACAGA (' . count($abacagaRows) . ' catatan, terbaru: ' . $latestAbacaga['nilai'] . ')',
                    'nilai'  => $skorAbacaga,
                ];
            }

            if (! empty($tambahanByAspek[$aid])) {
                $sumT  = 0;
                $names = [];
                foreach ($tambahanByAspek[$aid] as $tItem) {
                    $sumT   += (int) $tItem['nilai'];
                    $names[] = (string) $tItem['nama_penilaian'];
                }
                $avgT = round($sumT / count($tambahanByAspek[$aid]), 1);
                $komponen[] = [
                    'sumber' => 'Penilaian Tambahan',
                    'label'  => implode(', ', array_unique($names)),
                    'nilai'  => $avgT,
                ];
            }

            $totalVal = 0.0;
            foreach ($komponen as $kItem) {
                $totalVal += (float) $kItem['nilai'];
            }
            $skorAkhir = max(1, min(100, (int) round($totalVal / count($komponen))));

            $mergedDetails[$aid]['nilai_spk_awal'] = $skorSpkAwal;
            $mergedDetails[$aid]['nilai']          = $skorAkhir;

            $rincian7Aspek[] = [
                'id_aspek'            => $aid,
                'kode_aspek'          => (string) ($aw['kode_aspek'] ?? ''),
                'nama_aspek'          => (string) ($aw['nama_aspek'] ?? ''),
                'skor_spk_awal'       => $skorSpkAwal,
                'skor_akhir_gabungan' => $skorAkhir,
                'diperkaya'           => count($komponen) > 1,
                'komponen'            => $komponen,
            ];
        }

        return [
            'valid'                  => true,
            'message'                => 'OK',
            'merged_details'         => $mergedDetails,
            'ringkasan_sumber_nilai' => [
                'iqro' => [
                    'terisi'           => true,
                    'jumlah_catatan'   => count($iqroRows),
                    'nilai_terakhir'   => (string) $latestIqro['nilai'],
                    'skor_konversi'    => $skorIqro,
                    'jilid_terakhir'   => (string) ($latestIqro['jilid'] ?? '-'),
                    'halaman_terakhir' => (string) ($latestIqro['halaman'] ?? '-'),
                    'tanggal_terakhir' => (string) ($latestIqro['tanggal_nilai'] ?? ''),
                    'aspek_tujuan'     => 'Keagamaan dan Moral',
                ],
                'abacaga' => [
                    'terisi'           => true,
                    'jumlah_catatan'   => count($abacagaRows),
                    'nilai_terakhir'   => (string) $latestAbacaga['nilai'],
                    'skor_konversi'    => $skorAbacaga,
                    'jilid_terakhir'   => (string) ($latestAbacaga['jilid'] ?? '-'),
                    'halaman_terakhir' => (string) ($latestAbacaga['halaman'] ?? '-'),
                    'tanggal_terakhir' => (string) ($latestAbacaga['tanggal_nilai'] ?? ''),
                    'aspek_tujuan'     => 'Bahasa',
                ],
                'tambahan' => [
                    'opsional'       => true,
                    'jumlah_catatan' => count($tambahanSummaryItems),
                    'items'          => $tambahanSummaryItems,
                ],
                'rincian_7_aspek' => $rincian7Aspek,
            ],
        ];
    }
}

