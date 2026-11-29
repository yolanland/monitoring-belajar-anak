<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * PenilaianUmumModel
 *
 * Model inti Modul 3 – Monitoring Perkembangan Anak (Penilaian Umum 7 Aspek, skor bilangan bulat 1–100).
 *
 * Fitur utama:
 * - Validasi ketat kelengkapan seluruh 7 aspek perkembangan wajib tanpa auto-fill & tanpa nilai akhir gabungan.
 * - Transaksi atomik header + 7 detail (`createAssessmentWithDetails`).
 * - Revisi penilaian berversi dengan pencatatan snapshot penuh sebelum perubahan ke `penilaian_umum_log`
 *   (`updateAssessmentWithRevision`) sehingga perubahan master indikator/periode di masa depan tidak merusak histori.
 * - Antarmuka pembacaan data & penyedia skor terstruktur bagi Modul 5 (SPK SAW) tanpa mencampurkan logika SAW.
 */
class PenilaianUmumModel extends Model
{
    public const NILAI_MIN = 1;
    public const NILAI_MAX = 100;

    protected $table            = 'penilaian_umum_header';
    protected $primaryKey       = 'id_penilaian';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = false;

    protected $allowedFields = [
        'id_anak',
        'nama_anak_snapshot',
        'nomor_induk_snapshot',
        'nisn_snapshot',
        'id_guru',
        'nama_guru_snapshot',
        'id_kelas',
        'nama_kelas_snapshot',
        'id_periode',
        'tanggal_nilai',
        'catatan_guru',
        'versi',
        'updated_by_guru',
        'created_at',
        'updated_at',
    ];

    /**
     * Validasi ketat skor bilangan bulat 1..100 tanpa desimal.
     */
    public function parseStrictIntegerScore(mixed $value): ?int
    {
        if (is_int($value)) {
            return ($value >= self::NILAI_MIN && $value <= self::NILAI_MAX) ? $value : null;
        }

        if (is_float($value) || is_bool($value) || is_array($value) || is_object($value) || $value === null) {
            return null;
        }

        $trimmed = trim((string) $value);
        if ($trimmed === '' || preg_match('/^[0-9]+$/', $trimmed) !== 1) {
            return null;
        }

        $intVal = (int) $trimmed;

        return ($intVal >= self::NILAI_MIN && $intVal <= self::NILAI_MAX) ? $intVal : null;
    }

    /**
     * Validasi format tanggal YYYY-MM-DD secara ketat.
     */
    public function isValidDateString(string $date): bool
    {
        $trimmed = trim($date);
        $dt      = \DateTimeImmutable::createFromFormat('Y-m-d', $trimmed);

        return $dt !== false && $dt->format('Y-m-d') === $trimmed;
    }

    /**
     * Validasi dan normalisasi seluruh payload penilaian (header + kelengkapan 7 aspek + indikator teramati).
     *
     * @return array{success: bool, message: string, data?: array<string, mixed>}
     */
    public function validateAndNormalizePayload(
        array $payload,
        bool $isUpdate = false,
        ?int $excludeIdPenilaian = null
    ): array {
        $idAnak       = (int) ($payload['id_anak'] ?? 0);
        $idPeriode    = (int) ($payload['id_periode'] ?? 0);
        $tanggalNilai = trim((string) ($payload['tanggal_nilai'] ?? ''));

        if ($idAnak <= 0) {
            return ['success' => false, 'message' => 'Data anak didik wajib dipilih.'];
        }
        if ($idPeriode <= 0) {
            return ['success' => false, 'message' => 'Periode penilaian wajib dipilih.'];
        }
        if (! $this->isValidDateString($tanggalNilai)) {
            return ['success' => false, 'message' => 'Format tanggal penilaian harus YYYY-MM-DD.'];
        }

        $anak = $this->db->table('anak a')
            ->select('a.id_anak, a.nama_anak, a.nomor_induk, a.nisn, a.id_kelas, k.nama_kelas')
            ->join('kelas k', 'a.id_kelas = k.id_kelas', 'left')
            ->where('a.id_anak', $idAnak)
            ->get()
            ->getRowArray();

        if (! $anak) {
            return ['success' => false, 'message' => 'Data anak didik tidak ditemukan.'];
        }

        $periode = $this->db->table('periode_penilaian')
            ->where('id_periode', $idPeriode)
            ->get()
            ->getRowArray();

        if (! $periode) {
            return ['success' => false, 'message' => 'Periode penilaian tidak ditemukan.'];
        }
        if (! $isUpdate && (int) ($periode['is_active'] ?? 0) !== 1) {
            return ['success' => false, 'message' => 'Periode penilaian yang dipilih sedang tidak aktif.'];
        }
        if ($tanggalNilai < (string) $periode['tanggal_mulai'] || $tanggalNilai > (string) $periode['tanggal_selesai']) {
            return [
                'success' => false,
                'message' => 'Tanggal penilaian (' . $tanggalNilai . ') harus berada dalam rentang periode '
                    . $periode['nama_periode'] . ' (' . $periode['tanggal_mulai'] . ' s.d. ' . $periode['tanggal_selesai'] . ').',
            ];
        }

        $dupBuilder = $this->db->table($this->table)
            ->where('id_anak', $idAnak)
            ->where('id_periode', $idPeriode)
            ->where('tanggal_nilai', $tanggalNilai);

        if ($excludeIdPenilaian !== null && $excludeIdPenilaian > 0) {
            $dupBuilder->where('id_penilaian !=', $excludeIdPenilaian);
        }

        if ($dupBuilder->countAllResults() > 0) {
            return [
                'success' => false,
                'message' => 'Penilaian untuk anak, periode, dan tanggal tersebut sudah tercatat. Gunakan fitur edit/revisi untuk memperbarui nilai.',
            ];
        }

        // Ambil tepat 7 aspek wajib yang aktif dari master
        $mandatoryAspek = $this->db->table('ref_aspek_perkembangan')
            ->where('is_wajib', 1)
            ->where('is_active', 1)
            ->orderBy('urutan', 'ASC')
            ->orderBy('id_aspek', 'ASC')
            ->get()
            ->getResultArray();

        if (count($mandatoryAspek) !== 7) {
            return [
                'success' => false,
                'message' => 'Konfigurasi master 7 aspek perkembangan wajib belum lengkap atau ada aspek yang nonaktif.',
            ];
        }

        $aspekById   = [];
        $aspekByKode = [];
        foreach ($mandatoryAspek as $a) {
            $idAspek               = (int) $a['id_aspek'];
            $aspekById[$idAspek]   = $a;
            $aspekByKode[$a['kode_aspek']] = $a;
        }

        $rawDetails = $payload['aspek_nilai'] ?? ($payload['details'] ?? null);
        if (! is_array($rawDetails) || empty($rawDetails)) {
            return [
                'success' => false,
                'message' => 'Nilai untuk seluruh 7 aspek perkembangan wajib diisi lengkap.',
            ];
        }

        $resolvedEntries = [];
        foreach ($rawDetails as $key => $entry) {
            $targetAspek = null;

            if (is_array($entry) && (isset($entry['id_aspek']) || isset($entry['kode_aspek']))) {
                if (isset($entry['id_aspek']) && is_numeric($entry['id_aspek'])) {
                    $targetAspek = $aspekById[(int) $entry['id_aspek']] ?? null;
                } elseif (isset($entry['kode_aspek'])) {
                    $targetAspek = $aspekByKode[trim((string) $entry['kode_aspek'])] ?? null;
                }
            } else {
                if (is_int($key) || (is_string($key) && preg_match('/^[0-9]+$/', $key) === 1)) {
                    $targetAspek = $aspekById[(int) $key] ?? null;
                } elseif (is_string($key)) {
                    $targetAspek = $aspekByKode[trim($key)] ?? null;
                }
            }

            if ($targetAspek === null) {
                return [
                    'success' => false,
                    'message' => 'Terdapat aspek perkembangan yang tidak dikenal atau tidak aktif dalam daftar nilai.',
                ];
            }

            $idAspek = (int) $targetAspek['id_aspek'];
            if (isset($resolvedEntries[$idAspek])) {
                return [
                    'success' => false,
                    'message' => 'Terdapat duplikasi penilaian pada aspek ' . $targetAspek['nama_aspek'] . '.',
                ];
            }

            $itemArray = is_array($entry) ? $entry : ['nilai' => $entry];
            $nilai     = $this->parseStrictIntegerScore($itemArray['nilai'] ?? null);

            if ($nilai === null) {
                return [
                    'success' => false,
                    'message' => 'Nilai aspek ' . $targetAspek['nama_aspek'] . ' wajib berupa bilangan bulat antara 1 sampai 100 (tanpa desimal).',
                ];
            }

            $rawIndikatorIds = $itemArray['indikator_ids'] ?? ($itemArray['indikator_teramati_ids'] ?? []);
            if ($rawIndikatorIds !== null && ! is_array($rawIndikatorIds)) {
                return [
                    'success' => false,
                    'message' => 'Format daftar indikator pada aspek ' . $targetAspek['nama_aspek'] . ' tidak valid.',
                ];
            }

            $indikatorIds = [];
            foreach ((array) $rawIndikatorIds as $indId) {
                if (is_int($indId) || (is_string($indId) && preg_match('/^[0-9]+$/', trim($indId)) === 1)) {
                    $parsedId = (int) $indId;
                    if ($parsedId > 0) {
                        $indikatorIds[$parsedId] = $parsedId;
                    }
                } else {
                    return [
                        'success' => false,
                        'message' => 'ID indikator pada aspek ' . $targetAspek['nama_aspek'] . ' tidak valid.',
                    ];
                }
            }
            $uniqueIndikatorIds = array_values($indikatorIds);

            $indikatorSnapshot = [];
            if (! empty($uniqueIndikatorIds)) {
                $indikatorRows = $this->db->table('indikator_perkembangan')
                    ->select('id_indikator, nama_indikator, contoh_kegiatan')
                    ->where('id_aspek', $idAspek)
                    ->where('status_persetujuan !=', 'ditolak')
                    ->where('id_indikator_induk IS NULL', null, false)
                    ->where('is_active', 1)
                    ->whereIn('id_indikator', $uniqueIndikatorIds)
                    ->orderBy('urutan', 'ASC')
                    ->orderBy('id_indikator', 'ASC')
                    ->get()
                    ->getResultArray();

                if (count($indikatorRows) !== count($uniqueIndikatorIds)) {
                    return [
                        'success' => false,
                        'message' => 'Sebagian indikator pada aspek ' . $targetAspek['nama_aspek'] . ' tidak ditemukan, nonaktif, ditolak, atau bukan milik aspek tersebut.',
                    ];
                }

                foreach ($indikatorRows as $indRow) {
                    $indikatorSnapshot[] = [
                        'id_indikator'    => (int) $indRow['id_indikator'],
                        'nama_indikator'  => (string) $indRow['nama_indikator'],
                        'contoh_kegiatan' => $indRow['contoh_kegiatan'],
                    ];
                }
            }

            $catatanAspek = array_key_exists('catatan_aspek', $itemArray) && $itemArray['catatan_aspek'] !== null
                ? trim((string) $itemArray['catatan_aspek'])
                : null;
            if ($catatanAspek === '') {
                $catatanAspek = null;
            }

            $resolvedEntries[$idAspek] = [
                'id_aspek'                => $idAspek,
                'kode_aspek'              => (string) $targetAspek['kode_aspek'],
                'nama_aspek_snapshot'     => (string) $targetAspek['nama_aspek'],
                'nilai'                   => $nilai,
                'indikator_teramati'      => $indikatorSnapshot,
                'indikator_teramati_json' => json_encode($indikatorSnapshot, JSON_UNESCAPED_UNICODE),
                'catatan_aspek'           => $catatanAspek,
            ];
        }

        // Pastikan tepat 7 aspek wajib terisi semua — tidak boleh kurang!
        $missingAspekNames = [];
        $orderedDetails    = [];
        foreach ($mandatoryAspek as $a) {
            $aid = (int) $a['id_aspek'];
            if (! isset($resolvedEntries[$aid])) {
                $missingAspekNames[] = $a['nama_aspek'];
            } else {
                $orderedDetails[] = $resolvedEntries[$aid];
            }
        }

        if (! empty($missingAspekNames)) {
            return [
                'success' => false,
                'message' => 'Penilaian tidak lengkap. Aspek berikut belum diisi: ' . implode(', ', $missingAspekNames) . '.',
            ];
        }

        $catatanGuru = array_key_exists('catatan_guru', $payload) && $payload['catatan_guru'] !== null
            ? trim((string) $payload['catatan_guru'])
            : null;
        if ($catatanGuru === '') {
            $catatanGuru = null;
        }

        return [
            'success' => true,
            'message' => 'OK',
            'data'    => [
                'anak'          => $anak,
                'periode'       => $periode,
                'id_anak'       => $idAnak,
                'id_periode'    => $idPeriode,
                'tanggal_nilai' => $tanggalNilai,
                'catatan_guru'  => $catatanGuru,
                'details'       => $orderedDetails,
            ],
        ];
    }

    /**
     * Simpan sesi penilaian baru (1 header + 7 detail aspek) secara atomik dalam transaksi DB.
     *
     * @return array{success: bool, message: string, id_penilaian?: int, data?: ?array<string, mixed>}
     */
    public function createAssessmentWithDetails(int $idGuru, array $payload): array
    {
        if ($idGuru <= 0) {
            return ['success' => false, 'message' => 'Data guru penilai tidak valid.'];
        }

        $guru = $this->db->table('guru')
            ->select('id_guru, nama')
            ->where('id_guru', $idGuru)
            ->get()
            ->getRowArray();

        if (! $guru) {
            return ['success' => false, 'message' => 'Data guru penilai tidak ditemukan.'];
        }

        $validated = $this->validateAndNormalizePayload($payload, false);
        if (! $validated['success']) {
            return $validated;
        }

        $norm    = $validated['data'];
        $anak    = $norm['anak'];
        $details = $norm['details'];
        $now     = date('Y-m-d H:i:s');

        $this->db->transBegin();
        try {
            $this->db->table($this->table)->insert([
                'id_anak'              => (int) $anak['id_anak'],
                'nama_anak_snapshot'   => (string) $anak['nama_anak'],
                'nomor_induk_snapshot' => $anak['nomor_induk'] !== null ? (string) $anak['nomor_induk'] : null,
                'nisn_snapshot'        => $anak['nisn'] !== null ? (string) $anak['nisn'] : null,
                'id_guru'              => (int) $guru['id_guru'],
                'nama_guru_snapshot'   => (string) $guru['nama'],
                'id_kelas'             => ! empty($anak['id_kelas']) ? (int) $anak['id_kelas'] : null,
                'nama_kelas_snapshot'  => (string) ($anak['nama_kelas'] ?? ''),
                'id_periode'           => (int) $norm['id_periode'],
                'tanggal_nilai'        => (string) $norm['tanggal_nilai'],
                'catatan_guru'         => $norm['catatan_guru'],
                'versi'                => 1,
                'updated_by_guru'      => null,
                'created_at'           => $now,
                'updated_at'           => null,
            ]);

            $idPenilaian = (int) $this->db->insertID();
            if ($idPenilaian <= 0) {
                $this->db->transRollback();

                return ['success' => false, 'message' => 'Gagal membuat header penilaian anak.'];
            }

            foreach ($details as $d) {
                $this->db->table('penilaian_umum_detail')->insert([
                    'id_penilaian'            => $idPenilaian,
                    'id_aspek'                => $d['id_aspek'],
                    'nama_aspek_snapshot'     => $d['nama_aspek_snapshot'],
                    'nilai'                   => $d['nilai'],
                    'indikator_teramati_json' => $d['indikator_teramati_json'],
                    'catatan_aspek'           => $d['catatan_aspek'],
                ]);
            }

            // Pastikan seluruh 7 detail benar-benar tersimpan sebelum commit.
            $insertedDetailCount = (int) $this->db->table('penilaian_umum_detail')
                ->where('id_penilaian', $idPenilaian)
                ->countAllResults();

            if ($insertedDetailCount !== 7 || $this->db->transStatus() === false) {
                $this->db->transRollback();

                return ['success' => false, 'message' => 'Penyimpanan gagal karena kelengkapan 7 aspek tidak terpenuhi.'];
            }

            $this->db->transCommit();

            return [
                'success'      => true,
                'message'      => 'Penilaian perkembangan 7 aspek berhasil disimpan.',
                'id_penilaian' => $idPenilaian,
                'data'         => $this->getDetailWithLogs($idPenilaian),
            ];
        } catch (\Throwable $e) {
            $this->db->transRollback();

            return [
                'success' => false,
                'message' => 'Gagal menyimpan penilaian: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Perbarui/revisi penilaian yang sudah ada dalam transaksi DB:
     * 1. Mencatat snapshot utuh versi sebelumnya ke `penilaian_umum_log`.
     * 2. Memperbarui nilai pada 7 detail aspek & header (versi + 1).
     *
     * @return array{success: bool, message: string, id_penilaian?: int, data?: ?array<string, mixed>}
     */
    public function updateAssessmentWithRevision(int $idPenilaian, int $idGuruPengubah, array $payload): array
    {
        if ($idPenilaian <= 0) {
            return ['success' => false, 'message' => 'ID penilaian tidak valid.'];
        }

        $alasanPerubahan = trim((string) ($payload['alasan_perubahan'] ?? ''));
        if ($alasanPerubahan === '') {
            return ['success' => false, 'message' => 'Alasan perubahan/revisi wajib diisi.'];
        }
        if (mb_strlen($alasanPerubahan) > 255) {
            return ['success' => false, 'message' => 'Alasan perubahan maksimal 255 karakter.'];
        }

        $guruPengubah = $this->db->table('guru')
            ->select('id_guru, nama')
            ->where('id_guru', $idGuruPengubah)
            ->get()
            ->getRowArray();

        if (! $guruPengubah) {
            return ['success' => false, 'message' => 'Data guru pengubah tidak ditemukan.'];
        }

        $this->db->transBegin();
        try {
            $header = $this->db->query(
                'SELECT * FROM penilaian_umum_header WHERE id_penilaian = ? FOR UPDATE',
                [$idPenilaian]
            )->getRowArray();

            if (! $header) {
                $this->db->transRollback();

                return ['success' => false, 'message' => 'Data penilaian yang akan direvisi tidak ditemukan.'];
            }

            if (isset($payload['id_anak']) && (int) $payload['id_anak'] > 0 && (int) $payload['id_anak'] !== (int) $header['id_anak']) {
                $this->db->transRollback();

                return ['success' => false, 'message' => 'Identitas anak pada catatan penilaian tidak dapat dipindahkan ke anak lain.'];
            }

            $oldDetails = $this->db->table('penilaian_umum_detail d')
                ->select('d.*, a.kode_aspek, a.urutan')
                ->join('ref_aspek_perkembangan a', 'd.id_aspek = a.id_aspek', 'left')
                ->where('d.id_penilaian', $idPenilaian)
                ->orderBy('a.urutan', 'ASC')
                ->orderBy('d.id_detail', 'ASC')
                ->get()
                ->getResultArray();

            $oldPeriode = $this->db->table('periode_penilaian')
                ->where('id_periode', (int) $header['id_periode'])
                ->get()
                ->getRowArray();

            $mergedPayload                  = $payload;
            $mergedPayload['id_anak']       = (int) $header['id_anak'];
            $mergedPayload['id_periode']    = (int) ($payload['id_periode'] ?? $header['id_periode']);
            $mergedPayload['tanggal_nilai'] = (string) ($payload['tanggal_nilai'] ?? $header['tanggal_nilai']);
            if (! array_key_exists('catatan_guru', $mergedPayload)) {
                $mergedPayload['catatan_guru'] = $header['catatan_guru'];
            }

            $validated = $this->validateAndNormalizePayload($mergedPayload, true, $idPenilaian);
            if (! $validated['success']) {
                $this->db->transRollback();

                return $validated;
            }

            // Jika periode diubah ke periode berbeda, pastikan periode tujuan aktif.
            if ($mergedPayload['id_periode'] !== (int) $header['id_periode']) {
                if ((int) ($validated['data']['periode']['is_active'] ?? 0) !== 1) {
                    $this->db->transRollback();

                    return ['success' => false, 'message' => 'Periode tujuan yang baru dipilih sedang tidak aktif.'];
                }
            }

            // Susun snapshot guru penilai versi sebelumnya (versi 1 oleh id_guru, versi >=2 oleh updated_by_guru).
            $idGuruPrev = ! empty($header['updated_by_guru']) ? (int) $header['updated_by_guru'] : (int) $header['id_guru'];
            $namaGuruPrev = (string) $header['nama_guru_snapshot'];
            if (! empty($header['updated_by_guru'])) {
                $prevGuruRow = $this->db->table('guru')->select('nama')->where('id_guru', $idGuruPrev)->get()->getRowArray();
                if (! empty($prevGuruRow['nama'])) {
                    $namaGuruPrev = (string) $prevGuruRow['nama'];
                }
            }

            $snapshotAspek = [];
            foreach ($oldDetails as $od) {
                $decodedInd = json_decode((string) ($od['indikator_teramati_json'] ?? '[]'), true);
                $snapshotAspek[] = [
                    'id_aspek'            => (int) $od['id_aspek'],
                    'kode_aspek'          => (string) ($od['kode_aspek'] ?? ''),
                    'nama_aspek_snapshot' => (string) $od['nama_aspek_snapshot'],
                    'nilai'               => (int) $od['nilai'],
                    'indikator_teramati'  => is_array($decodedInd) ? $decodedInd : [],
                    'catatan_aspek'       => $od['catatan_aspek'],
                ];
            }

            $snapshotPeriode = [
                'id_periode'      => (int) ($oldPeriode['id_periode'] ?? $header['id_periode']),
                'nama_periode'    => (string) ($oldPeriode['nama_periode'] ?? ''),
                'tahun_ajaran'    => (string) ($oldPeriode['tahun_ajaran'] ?? ''),
                'semester'        => (string) ($oldPeriode['semester'] ?? ''),
                'jenis_periode'   => (string) ($oldPeriode['jenis_periode'] ?? ''),
                'tanggal_mulai'   => (string) ($oldPeriode['tanggal_mulai'] ?? ''),
                'tanggal_selesai' => (string) ($oldPeriode['tanggal_selesai'] ?? ''),
            ];

            $now = date('Y-m-d H:i:s');

            // 1. Simpan snapshot penuh versi sebelumnya ke `penilaian_umum_log`.
            $this->db->table('penilaian_umum_log')->insert([
                'id_penilaian'                 => $idPenilaian,
                'versi_sebelumnya'             => (int) $header['versi'],
                'id_guru_penilai_sebelumnya'   => $idGuruPrev,
                'nama_guru_penilai_sebelumnya' => $namaGuruPrev,
                'id_guru_pengubah'             => (int) $guruPengubah['id_guru'],
                'nama_guru_pengubah_snapshot'  => (string) $guruPengubah['nama'],
                'tanggal_nilai_sebelumnya'     => (string) $header['tanggal_nilai'],
                'id_periode_sebelumnya'        => (int) $header['id_periode'],
                'periode_snapshot_json'        => json_encode($snapshotPeriode, JSON_UNESCAPED_UNICODE),
                'catatan_guru_sebelumnya'      => $header['catatan_guru'],
                'snapshot_aspek_json'          => json_encode($snapshotAspek, JSON_UNESCAPED_UNICODE),
                'alasan_perubahan'             => $alasanPerubahan,
                'created_at'                   => $now,
            ]);

            $norm    = $validated['data'];
            $details = $norm['details'];

            // 2. Perbarui header dengan versi inkremental.
            $this->db->table($this->table)
                ->where('id_penilaian', $idPenilaian)
                ->update([
                    'id_periode'      => (int) $norm['id_periode'],
                    'tanggal_nilai'   => (string) $norm['tanggal_nilai'],
                    'catatan_guru'    => $norm['catatan_guru'],
                    'versi'           => ((int) $header['versi']) + 1,
                    'updated_by_guru' => (int) $guruPengubah['id_guru'],
                    'updated_at'      => $now,
                ]);

            // 3. Perbarui ketujuh detail aspek di tempat (hindari delete agar ON DELETE RESTRICT aman).
            foreach ($details as $d) {
                $existingDetail = $this->db->table('penilaian_umum_detail')
                    ->select('id_detail')
                    ->where('id_penilaian', $idPenilaian)
                    ->where('id_aspek', $d['id_aspek'])
                    ->get()
                    ->getRowArray();

                $detailData = [
                    'nama_aspek_snapshot'     => $d['nama_aspek_snapshot'],
                    'nilai'                   => $d['nilai'],
                    'indikator_teramati_json' => $d['indikator_teramati_json'],
                    'catatan_aspek'           => $d['catatan_aspek'],
                ];

                if ($existingDetail) {
                    $this->db->table('penilaian_umum_detail')
                        ->where('id_detail', (int) $existingDetail['id_detail'])
                        ->update($detailData);
                } else {
                    $detailData['id_penilaian'] = $idPenilaian;
                    $detailData['id_aspek']     = $d['id_aspek'];
                    $this->db->table('penilaian_umum_detail')->insert($detailData);
                }
            }

            $detailCount = (int) $this->db->table('penilaian_umum_detail')
                ->where('id_penilaian', $idPenilaian)
                ->countAllResults();

            if ($detailCount !== 7 || $this->db->transStatus() === false) {
                $this->db->transRollback();

                return ['success' => false, 'message' => 'Revisi gagal karena kelengkapan 7 aspek tidak terpenuhi.'];
            }

            $this->db->transCommit();

            return [
                'success'      => true,
                'message'      => 'Revisi penilaian berhasil disimpan beserta riwayat versi sebelumnya.',
                'id_penilaian' => $idPenilaian,
                'data'         => $this->getDetailWithLogs($idPenilaian),
            ];
        } catch (\Throwable $e) {
            $this->db->transRollback();

            return [
                'success' => false,
                'message' => 'Gagal menyimpan revisi penilaian: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Ambil daftar penilaian berdasarkan filter tanpa menghitung nilai gabungan/SAW.
     *
     * @return list<array<string, mixed>>
     */
    public function getListByFilter(array $filters = [], bool $withDetails = true): array
    {
        $builder = $this->db->table($this->table . ' h')
            ->select('
                h.*,
                p.nama_periode, p.tahun_ajaran, p.semester, p.jenis_periode,
                a.nama_panggilan, a.foto AS foto_anak,
                g_upd.nama AS nama_guru_pengubah_terakhir
            ')
            ->join('periode_penilaian p', 'h.id_periode = p.id_periode', 'left')
            ->join('anak a', 'h.id_anak = a.id_anak', 'left')
            ->join('guru g_upd', 'h.updated_by_guru = g_upd.id_guru', 'left');

        if (! empty($filters['id_guru_akses'])) {
            $builder->join('kelas_guru kg', 'a.id_kelas = kg.id_kelas', 'inner');
            $builder->where('kg.id_guru', (int) $filters['id_guru_akses']);
            $builder->distinct();
        }
        if (! empty($filters['id_anak'])) {
            $builder->where('h.id_anak', (int) $filters['id_anak']);
        }
        if (! empty($filters['id_kelas'])) {
            $builder->where('h.id_kelas', (int) $filters['id_kelas']);
        }
        if (! empty($filters['id_periode'])) {
            $builder->where('h.id_periode', (int) $filters['id_periode']);
        }
        if (! empty($filters['id_guru'])) {
            $builder->where('h.id_guru', (int) $filters['id_guru']);
        }
        if (! empty($filters['tanggal_dari'])) {
            $builder->where('h.tanggal_nilai >=', trim((string) $filters['tanggal_dari']));
        }
        if (! empty($filters['tanggal_sampai'])) {
            $builder->where('h.tanggal_nilai <=', trim((string) $filters['tanggal_sampai']));
        }
        if (! empty($filters['cari'])) {
            $like = '%' . $this->db->escapeLikeString(trim((string) $filters['cari'])) . '%';
            $builder->where("(h.nama_anak_snapshot LIKE '$like' OR h.nomor_induk_snapshot LIKE '$like' OR h.nisn_snapshot LIKE '$like' OR h.nama_kelas_snapshot LIKE '$like')", null, false);
        }

        $headers = $builder
            ->orderBy('h.tanggal_nilai', 'DESC')
            ->orderBy('h.id_penilaian', 'DESC')
            ->get()
            ->getResultArray();

        if (empty($headers) || ! $withDetails) {
            return $headers;
        }

        $headerIds = array_map(static fn (array $r): int => (int) $r['id_penilaian'], $headers);

        $detailRows = $this->db->table('penilaian_umum_detail d')
            ->select('d.*, r.kode_aspek, r.urutan')
            ->join('ref_aspek_perkembangan r', 'd.id_aspek = r.id_aspek', 'left')
            ->whereIn('d.id_penilaian', $headerIds)
            ->orderBy('r.urutan', 'ASC')
            ->orderBy('d.id_detail', 'ASC')
            ->get()
            ->getResultArray();

        $detailsByHeader = [];
        foreach ($detailRows as $d) {
            $d['id_detail']         = (int) $d['id_detail'];
            $d['id_penilaian']      = (int) $d['id_penilaian'];
            $d['id_aspek']          = (int) $d['id_aspek'];
            $d['nilai']             = (int) $d['nilai'];
            $decoded                = json_decode((string) ($d['indikator_teramati_json'] ?? '[]'), true);
            $d['indikator_teramati'] = is_array($decoded) ? $decoded : [];
            $detailsByHeader[$d['id_penilaian']][] = $d;
        }

        $logCountRows = $this->db->table('penilaian_umum_log')
            ->select('id_penilaian, COUNT(*) AS jumlah_revisi')
            ->whereIn('id_penilaian', $headerIds)
            ->groupBy('id_penilaian')
            ->get()
            ->getResultArray();

        $logCountMap = [];
        foreach ($logCountRows as $lc) {
            $logCountMap[(int) $lc['id_penilaian']] = (int) $lc['jumlah_revisi'];
        }

        foreach ($headers as &$h) {
            $hid                = (int) $h['id_penilaian'];
            $h['id_penilaian']  = $hid;
            $h['versi']         = (int) $h['versi'];
            $h['jumlah_revisi'] = $logCountMap[$hid] ?? 0;
            $h['details']       = $detailsByHeader[$hid] ?? [];
        }
        unset($h);

        return $headers;
    }

    /**
     * Ambil detail utuh satu penilaian beserta 7 detail aspek dan riwayat revisi (`penilaian_umum_log`).
     *
     * @return ?array<string, mixed>
     */
    public function getDetailWithLogs(int $idPenilaian): ?array
    {
        $header = $this->db->table($this->table . ' h')
            ->select('
                h.*,
                p.nama_periode, p.tahun_ajaran, p.semester, p.jenis_periode, p.tanggal_mulai, p.tanggal_selesai,
                a.nama_panggilan, a.jenis_kelamin, a.foto AS foto_anak,
                g_upd.nama AS nama_guru_pengubah_terakhir
            ')
            ->join('periode_penilaian p', 'h.id_periode = p.id_periode', 'left')
            ->join('anak a', 'h.id_anak = a.id_anak', 'left')
            ->join('guru g_upd', 'h.updated_by_guru = g_upd.id_guru', 'left')
            ->where('h.id_penilaian', $idPenilaian)
            ->get()
            ->getRowArray();

        if (! $header) {
            return null;
        }

        $details = $this->db->table('penilaian_umum_detail d')
            ->select('d.*, r.kode_aspek, r.urutan, r.pedoman_penilaian')
            ->join('ref_aspek_perkembangan r', 'd.id_aspek = r.id_aspek', 'left')
            ->where('d.id_penilaian', $idPenilaian)
            ->orderBy('r.urutan', 'ASC')
            ->orderBy('d.id_detail', 'ASC')
            ->get()
            ->getResultArray();

        foreach ($details as &$d) {
            $d['id_detail']          = (int) $d['id_detail'];
            $d['id_penilaian']       = (int) $d['id_penilaian'];
            $d['id_aspek']           = (int) $d['id_aspek'];
            $d['nilai']              = (int) $d['nilai'];
            $decoded                 = json_decode((string) ($d['indikator_teramati_json'] ?? '[]'), true);
            $d['indikator_teramati'] = is_array($decoded) ? $decoded : [];
        }
        unset($d);

        $logs = $this->db->table('penilaian_umum_log')
            ->where('id_penilaian', $idPenilaian)
            ->orderBy('versi_sebelumnya', 'DESC')
            ->orderBy('id_log', 'DESC')
            ->get()
            ->getResultArray();

        foreach ($logs as &$log) {
            $log['id_log']                = (int) $log['id_log'];
            $log['id_penilaian']          = (int) $log['id_penilaian'];
            $log['versi_sebelumnya']      = (int) $log['versi_sebelumnya'];
            $decodedPeriode               = json_decode((string) ($log['periode_snapshot_json'] ?? '{}'), true);
            $decodedAspek                 = json_decode((string) ($log['snapshot_aspek_json'] ?? '[]'), true);
            $log['periode_snapshot']      = is_array($decodedPeriode) ? $decodedPeriode : [];
            $log['snapshot_aspek']        = is_array($decodedAspek) ? $decodedAspek : [];
        }
        unset($log);

        $header['id_penilaian'] = (int) $header['id_penilaian'];
        $header['versi']        = (int) $header['versi'];
        $header['details']      = $details;
        $header['logs']         = $logs;

        return $header;
    }

    /**
     * Ambil riwayat perkembangan kronologis seorang anak lintas tanggal/periode untuk grafik perbandingan.
     *
     * @return list<array<string, mixed>>
     */
    public function getComparisonByAnak(int $idAnak, ?int $idPeriode = null): array
    {
        $filters = ['id_anak' => $idAnak];
        if ($idPeriode !== null && $idPeriode > 0) {
            $filters['id_periode'] = $idPeriode;
        }

        $rows = $this->getListByFilter($filters, true);

        return array_reverse($rows);
    }

    /**
     * Baca arsip tabel `penilaian_umum` lama secara read-only (tidak mengubah data lama).
     *
     * @return list<array<string, mixed>>
     */
    public function getLegacyArchiveByAnak(?int $idAnak = null): array
    {
        $builder = $this->db->table('penilaian_umum pu')
            ->select('pu.*, a.nama_anak, a.nomor_induk, g.nama AS nama_guru')
            ->join('anak a', 'pu.id_anak = a.id_anak', 'left')
            ->join('guru g', 'pu.id_guru = g.id_guru', 'left');

        if ($idAnak !== null && $idAnak > 0) {
            $builder->where('pu.id_anak', $idAnak);
        }

        return $builder
            ->orderBy('pu.tanggal_nilai', 'DESC')
            ->orderBy('pu.id_penilaian_umum', 'DESC')
            ->get()
            ->getResultArray();
    }

    /**
     * Penyedia data input terstruktur untuk Modul 5 (SPK SAW) per anak & periode.
     * Mengembalikan ketujuh nilai bilangan bulat 1–100 apa adanya tanpa pembobotan atau kalkulasi SAW.
     *
     * @return ?array<string, mixed>
     */
    public function getSpkScoresByAnakPeriode(int $idAnak, int $idPeriode): ?array
    {
        $latestHeader = $this->db->table($this->table . ' h')
            ->select('h.*, p.nama_periode, p.tahun_ajaran, p.semester, p.jenis_periode')
            ->join('periode_penilaian p', 'h.id_periode = p.id_periode', 'left')
            ->where('h.id_anak', $idAnak)
            ->where('h.id_periode', $idPeriode)
            ->orderBy('h.tanggal_nilai', 'DESC')
            ->orderBy('h.id_penilaian', 'DESC')
            ->get()
            ->getRowArray();

        if (! $latestHeader) {
            return null;
        }

        $sesiCount = (int) $this->db->table($this->table)
            ->where('id_anak', $idAnak)
            ->where('id_periode', $idPeriode)
            ->countAllResults();

        $details = $this->db->table('penilaian_umum_detail d')
            ->select('d.id_aspek, d.nama_aspek_snapshot, d.nilai, r.kode_aspek, r.nama_aspek, r.urutan')
            ->join('ref_aspek_perkembangan r', 'd.id_aspek = r.id_aspek', 'inner')
            ->where('d.id_penilaian', (int) $latestHeader['id_penilaian'])
            ->orderBy('r.urutan', 'ASC')
            ->orderBy('d.id_aspek', 'ASC')
            ->get()
            ->getResultArray();

        $skorPerAspek = [];
        $detailAspek  = [];
        foreach ($details as $d) {
            $kode                = (string) $d['kode_aspek'];
            $nilai               = (int) $d['nilai'];
            $skorPerAspek[$kode] = $nilai;
            $detailAspek[]       = [
                'id_aspek'   => (int) $d['id_aspek'],
                'kode_aspek' => $kode,
                'nama_aspek' => (string) $d['nama_aspek'],
                'urutan'     => (int) $d['urutan'],
                'nilai'      => $nilai,
            ];
        }

        return [
            'id_anak'              => (int) $latestHeader['id_anak'],
            'nama_anak'            => (string) $latestHeader['nama_anak_snapshot'],
            'nomor_induk'          => $latestHeader['nomor_induk_snapshot'],
            'nisn'                 => $latestHeader['nisn_snapshot'],
            'id_kelas'             => $latestHeader['id_kelas'] !== null ? (int) $latestHeader['id_kelas'] : null,
            'nama_kelas'           => (string) $latestHeader['nama_kelas_snapshot'],
            'id_periode'           => (int) $latestHeader['id_periode'],
            'nama_periode'         => (string) ($latestHeader['nama_periode'] ?? ''),
            'tahun_ajaran'         => (string) ($latestHeader['tahun_ajaran'] ?? ''),
            'semester'             => (string) ($latestHeader['semester'] ?? ''),
            'id_penilaian_terbaru' => (int) $latestHeader['id_penilaian'],
            'tanggal_nilai'        => (string) $latestHeader['tanggal_nilai'],
            'versi'                => (int) $latestHeader['versi'],
            'jumlah_sesi_periode'  => $sesiCount,
            'skor_per_aspek'       => $skorPerAspek,
            'detail_aspek'         => $detailAspek,
        ];
    }

    /**
     * Penyedia data input terstruktur untuk Modul 5 (SPK SAW) per kelas & periode.
     * Mengembalikan daftar seluruh anak di kelas beserta skor penilaian umum terbarunya pada periode tersebut.
     *
     * @return list<array<string, mixed>>
     */
    public function getSpkScoresByKelasPeriode(int $idKelas, int $idPeriode): array
    {
        $anakList = $this->db->table('anak a')
            ->select('a.id_anak, a.nama_anak, a.nama_panggilan, a.nomor_induk, a.nisn, a.id_kelas, k.nama_kelas')
            ->join('kelas k', 'a.id_kelas = k.id_kelas', 'left')
            ->where('a.id_kelas', $idKelas)
            ->orderBy('a.nama_anak', 'ASC')
            ->get()
            ->getResultArray();

        if (empty($anakList)) {
            return [];
        }

        $periode = $this->db->table('periode_penilaian')
            ->where('id_periode', $idPeriode)
            ->get()
            ->getRowArray();

        $anakIds = array_map(static fn (array $r): int => (int) $r['id_anak'], $anakList);

        $headers = $this->db->table($this->table)
            ->where('id_periode', $idPeriode)
            ->whereIn('id_anak', $anakIds)
            ->orderBy('tanggal_nilai', 'DESC')
            ->orderBy('id_penilaian', 'DESC')
            ->get()
            ->getResultArray();

        $latestHeaderByAnak = [];
        $sessionCountByAnak = [];
        foreach ($headers as $h) {
            $aid = (int) $h['id_anak'];
            $sessionCountByAnak[$aid] = ($sessionCountByAnak[$aid] ?? 0) + 1;
            if (! isset($latestHeaderByAnak[$aid])) {
                $latestHeaderByAnak[$aid] = $h;
            }
        }

        $latestHeaderIds = array_map(
            static fn (array $h): int => (int) $h['id_penilaian'],
            array_values($latestHeaderByAnak)
        );

        $detailsByHeader = [];
        if (! empty($latestHeaderIds)) {
            $detailRows = $this->db->table('penilaian_umum_detail d')
                ->select('d.id_penilaian, d.id_aspek, d.nilai, r.kode_aspek, r.nama_aspek, r.urutan')
                ->join('ref_aspek_perkembangan r', 'd.id_aspek = r.id_aspek', 'inner')
                ->whereIn('d.id_penilaian', $latestHeaderIds)
                ->orderBy('r.urutan', 'ASC')
                ->orderBy('d.id_aspek', 'ASC')
                ->get()
                ->getResultArray();

            foreach ($detailRows as $d) {
                $detailsByHeader[(int) $d['id_penilaian']][] = $d;
            }
        }

        $result = [];
        foreach ($anakList as $a) {
            $aid          = (int) $a['id_anak'];
            $latest       = $latestHeaderByAnak[$aid] ?? null;
            $skorPerAspek = null;
            $detailAspek  = [];

            if ($latest !== null) {
                $skorPerAspek = [];
                foreach ($detailsByHeader[(int) $latest['id_penilaian']] ?? [] as $d) {
                    $kode                = (string) $d['kode_aspek'];
                    $nilai               = (int) $d['nilai'];
                    $skorPerAspek[$kode] = $nilai;
                    $detailAspek[]       = [
                        'id_aspek'   => (int) $d['id_aspek'],
                        'kode_aspek' => $kode,
                        'nama_aspek' => (string) $d['nama_aspek'],
                        'urutan'     => (int) $d['urutan'],
                        'nilai'      => $nilai,
                    ];
                }
            }

            $result[] = [
                'id_anak'              => $aid,
                'nama_anak'            => (string) $a['nama_anak'],
                'nama_panggilan'       => (string) $a['nama_panggilan'],
                'nomor_induk'          => $a['nomor_induk'],
                'nisn'                 => $a['nisn'],
                'id_kelas'             => (int) $a['id_kelas'],
                'nama_kelas'           => (string) ($a['nama_kelas'] ?? ''),
                'id_periode'           => $idPeriode,
                'nama_periode'         => (string) ($periode['nama_periode'] ?? ''),
                'sudah_dinilai'        => $latest !== null,
                'id_penilaian_terbaru' => $latest !== null ? (int) $latest['id_penilaian'] : null,
                'tanggal_nilai'        => $latest !== null ? (string) $latest['tanggal_nilai'] : null,
                'versi'                => $latest !== null ? (int) $latest['versi'] : null,
                'jumlah_sesi_periode'  => $sessionCountByAnak[$aid] ?? 0,
                'skor_per_aspek'       => $skorPerAspek,
                'detail_aspek'         => $detailAspek,
            ];
        }

        return $result;
    }
}

