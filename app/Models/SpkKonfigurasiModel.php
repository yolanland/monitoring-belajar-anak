<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * SpkKonfigurasiModel
 *
 * Mengelola seluruh konfigurasi & aturan SPK metode SAW (Modul 5):
 * - Versi konfigurasi kriteria & validasi bobot total = 100% (`spk_konfigurasi_saw`, `spk_kriteria`)
 * - Pemetaan skor anak 1–100 ke kesesuaian 1–5 (`spk_pemetaan_skor`)
 * - Penilaian alternatif kegiatan per aspek & kriteria (`spk_alternatif_nilai`)
 * - Penugasan kegiatan pembelajaran ke periode/semester (`kegiatan_periode`)
 */
class SpkKonfigurasiModel extends Model
{
    public const STATUS_VALIDASI_VALID = ['draft', 'tervalidasi', 'arsip'];
    public const JENIS_KRITERIA_VALID  = ['benefit', 'cost'];
    public const SUMBER_NILAI_VALID    = ['pemetaan_skor_anak', 'manual_alternatif'];
    public const TINGKAT_KESULITAN     = ['mudah', 'sedang', 'sulit'];

    protected $table            = 'spk_konfigurasi_saw';
    protected $primaryKey       = 'id_konfigurasi';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';

    protected $allowedFields = [
        'kode_versi',
        'nama_konfigurasi',
        'id_periode',
        'status_validasi',
        'is_active',
        'catatan_validasi',
        'divalidasi_oleh_guru',
        'divalidasi_pada',
        'created_by_guru',
        'updated_by_guru',
    ];

    /**
     * Daftar semua versi konfigurasi SAW beserta ringkasan kriteria dan kesiapan bobot.
     *
     * @return list<array<string, mixed>>
     */
    public function getAllConfigurations(?int $idPeriode = null): array
    {
        $builder = $this->db->table($this->table . ' k')
            ->select('k.*, p.nama_periode, p.tahun_ajaran, p.semester, g.nama AS nama_guru_validator')
            ->join('periode_penilaian p', 'k.id_periode = p.id_periode', 'left')
            ->join('guru g', 'k.divalidasi_oleh_guru = g.id_guru', 'left');

        if ($idPeriode !== null && $idPeriode > 0) {
            $builder->groupStart()
                ->where('k.id_periode', $idPeriode)
                ->orWhere('k.id_periode IS NULL', null, false)
                ->groupEnd();
        }

        $rows = $builder
            ->orderBy('k.is_active', 'DESC')
            ->orderBy('k.id_konfigurasi', 'DESC')
            ->get()
            ->getResultArray();

        $out = [];
        foreach ($rows as $row) {
            $out[] = $this->hydrateConfigurationSummary($row);
        }

        return $out;
    }

    /**
     * Detail lengkap satu konfigurasi SAW beserta daftar kriteria & pemetaan skor.
     *
     * @return ?array<string, mixed>
     */
    public function getConfigurationDetail(int $idKonfigurasi): ?array
    {
        $row = $this->db->table($this->table . ' k')
            ->select('k.*, p.nama_periode, p.tahun_ajaran, p.semester, g.nama AS nama_guru_validator')
            ->join('periode_penilaian p', 'k.id_periode = p.id_periode', 'left')
            ->join('guru g', 'k.divalidasi_oleh_guru = g.id_guru', 'left')
            ->where('k.id_konfigurasi', $idKonfigurasi)
            ->get()
            ->getRowArray();

        if (! $row) {
            return null;
        }

        $hydrated                  = $this->hydrateConfigurationSummary($row);
        $hydrated['pemetaan_skor'] = $this->getPemetaanSkorByKonfig($idKonfigurasi);

        return $hydrated;
    }

    /**
     * Mencari konfigurasi tervalidasi & aktif untuk periode tertentu (atau global `id_periode IS NULL`).
     *
     * @return array{valid: bool, message: string, konfigurasi?: array<string, mixed>}
     */
    public function resolveActiveValidatedConfig(?int $idPeriode = null, ?int $overrideIdKonfig = null): array
    {
        if ($overrideIdKonfig !== null && $overrideIdKonfig > 0) {
            $konfig = $this->getConfigurationDetail($overrideIdKonfig);
            if (! $konfig) {
                return ['valid' => false, 'message' => 'Konfigurasi SAW yang dipilih tidak ditemukan.'];
            }

            $check = $this->evaluateConfigReadiness($konfig);
            if (! $check['siap']) {
                return ['valid' => false, 'message' => $check['alasan'], 'konfigurasi' => $konfig];
            }

            return ['valid' => true, 'message' => 'OK', 'konfigurasi' => $konfig];
        }

        // Prioritaskan konfigurasi aktif tervalidasi khusus periode; fallback ke global aktif tervalidasi
        $row = null;
        if ($idPeriode !== null && $idPeriode > 0) {
            $row = $this->db->table($this->table)
                ->where('status_validasi', 'tervalidasi')
                ->where('is_active', 1)
                ->where('id_periode', $idPeriode)
                ->orderBy('id_konfigurasi', 'DESC')
                ->get()
                ->getRowArray();
        }

        if (! $row) {
            $row = $this->db->table($this->table)
                ->where('status_validasi', 'tervalidasi')
                ->where('is_active', 1)
                ->where('id_periode IS NULL', null, false)
                ->orderBy('id_konfigurasi', 'DESC')
                ->get()
                ->getRowArray();
        }

        if (! $row) {
            return [
                'valid'   => false,
                'message' => 'Belum ada konfigurasi kriteria SAW yang tervalidasi dan diaktifkan oleh Guru/sekolah (konfigurasi awal masih berstatus draft).',
            ];
        }

        $konfig = $this->getConfigurationDetail((int) $row['id_konfigurasi']);
        $check  = $this->evaluateConfigReadiness($konfig);
        if (! $check['siap']) {
            return ['valid' => false, 'message' => $check['alasan'], 'konfigurasi' => $konfig];
        }

        return ['valid' => true, 'message' => 'OK', 'konfigurasi' => $konfig];
    }

    /**
     * Membuat versi konfigurasi SAW baru berstatus `draft`, opsional menyalin dari versi sebelumnya.
     *
     * @return array{success: bool, code?: int, message: string, data?: array<string, mixed>}
     */
    public function createConfiguration(int $idGuru, array $payload): array
    {
        $nama = trim((string) ($payload['nama_konfigurasi'] ?? ''));
        if ($nama === '') {
            return ['success' => false, 'code' => 422, 'message' => 'Nama konfigurasi SAW wajib diisi.'];
        }

        $kode = trim((string) ($payload['kode_versi'] ?? ''));
        if ($kode === '') {
            $kode = 'V-' . date('YmdHis');
        }
        if (mb_strlen($kode) > 40) {
            return ['success' => false, 'code' => 422, 'message' => 'Kode versi konfigurasi maksimal 40 karakter.'];
        }

        $dup = $this->where('kode_versi', $kode)->countAllResults();
        if ($dup > 0) {
            return ['success' => false, 'code' => 409, 'message' => 'Kode versi konfigurasi sudah digunakan.'];
        }

        $idPeriode = null;
        if (isset($payload['id_periode']) && $payload['id_periode'] !== '' && $payload['id_periode'] !== null) {
            $idPeriode = (int) $payload['id_periode'];
            if ($this->db->table('periode_penilaian')->where('id_periode', $idPeriode)->countAllResults() === 0) {
                return ['success' => false, 'code' => 422, 'message' => 'Periode penilaian yang dipilih tidak ditemukan.'];
            }
        }

        $cloneFromId = (int) ($payload['clone_from_id'] ?? 0);

        $this->db->transBegin();
        try {
            $now = date('Y-m-d H:i:s');
            $this->insert([
                'kode_versi'       => $kode,
                'nama_konfigurasi' => $nama,
                'id_periode'       => $idPeriode,
                'status_validasi'  => 'draft',
                'is_active'        => 0,
                'catatan_validasi' => isset($payload['catatan_validasi']) ? trim((string) $payload['catatan_validasi']) : null,
                'created_by_guru'  => $idGuru,
                'updated_by_guru'  => $idGuru,
            ]);
            $newId = (int) $this->getInsertID();

            if ($cloneFromId > 0) {
                $src = $this->find($cloneFromId);
                if (! $src) {
                    $this->db->transRollback();

                    return ['success' => false, 'code' => 404, 'message' => 'Konfigurasi sumber salinan tidak ditemukan.'];
                }

                $srcKriteria = $this->db->table('spk_kriteria')
                    ->where('id_konfigurasi', $cloneFromId)
                    ->orderBy('urutan', 'ASC')
                    ->get()
                    ->getResultArray();
                foreach ($srcKriteria as $sk) {
                    $this->db->table('spk_kriteria')->insert([
                        'id_konfigurasi'    => $newId,
                        'kode_kriteria'     => $sk['kode_kriteria'],
                        'nama_kriteria'     => $sk['nama_kriteria'],
                        'jenis_kriteria'    => $sk['jenis_kriteria'],
                        'bobot_persen'      => $sk['bobot_persen'],
                        'sumber_nilai'      => $sk['sumber_nilai'],
                        'skala_min'         => $sk['skala_min'],
                        'skala_max'         => $sk['skala_max'],
                        'keterangan'        => $sk['keterangan'],
                        'panduan_penilaian' => $sk['panduan_penilaian'],
                        'urutan'            => $sk['urutan'],
                        'is_active'         => $sk['is_active'],
                        'created_at'        => $now,
                        'updated_at'        => $now,
                    ]);
                }

                $srcPemetaan = $this->db->table('spk_pemetaan_skor')
                    ->where('id_konfigurasi', $cloneFromId)
                    ->get()
                    ->getResultArray();
                foreach ($srcPemetaan as $sp) {
                    $this->db->table('spk_pemetaan_skor')->insert([
                        'id_konfigurasi'    => $newId,
                        'id_aspek'          => $sp['id_aspek'],
                        'tingkat_kesulitan' => $sp['tingkat_kesulitan'],
                        'skor_min'          => $sp['skor_min'],
                        'skor_max'          => $sp['skor_max'],
                        'nilai_kesesuaian'  => $sp['nilai_kesesuaian'],
                        'label_kategori'    => $sp['label_kategori'],
                        'dasar_pedagogis'   => $sp['dasar_pedagogis'],
                        'is_active'         => $sp['is_active'],
                        'updated_by_guru'   => $idGuru,
                        'created_at'        => $now,
                        'updated_at'        => $now,
                    ]);
                }
            }

            if ($this->db->transStatus() === false) {
                $this->db->transRollback();

                return ['success' => false, 'code' => 500, 'message' => 'Gagal membuat versi konfigurasi SAW baru.'];
            }

            $this->db->transCommit();

            return [
                'success' => true,
                'message' => 'Konfigurasi SAW draft baru berhasil dibuat.',
                'data'    => $this->getConfigurationDetail($newId),
            ];
        } catch (\Throwable $e) {
            $this->db->transRollback();

            return ['success' => false, 'code' => 500, 'message' => 'Gagal membuat konfigurasi SAW: ' . $e->getMessage()];
        }
    }

    /**
     * Memperbarui metadata konfigurasi selama belum dipakai riwayat perhitungan.
     *
     * @return array{success: bool, code?: int, message: string, data?: array<string, mixed>}
     */
    public function updateConfigurationMeta(int $idKonfig, int $idGuru, array $payload): array
    {
        $existing = $this->find($idKonfig);
        if (! $existing) {
            return ['success' => false, 'code' => 404, 'message' => 'Konfigurasi SAW tidak ditemukan.'];
        }

        if ($this->isConfigUsedInCalculation($idKonfig)) {
            return [
                'success' => false,
                'code'    => 409,
                'message' => 'Konfigurasi ini sudah digunakan dalam riwayat perhitungan SAW sehingga terkunci demi menjaga integritas riwayat. Buat versi konfigurasi baru untuk melakukan perubahan.',
            ];
        }

        $update = ['updated_by_guru' => $idGuru];
        if (isset($payload['nama_konfigurasi'])) {
            $nama = trim((string) $payload['nama_konfigurasi']);
            if ($nama === '') {
                return ['success' => false, 'code' => 422, 'message' => 'Nama konfigurasi SAW tidak boleh kosong.'];
            }
            $update['nama_konfigurasi'] = $nama;
        }
        if (array_key_exists('catatan_validasi', $payload)) {
            $update['catatan_validasi'] = $payload['catatan_validasi'] !== null ? trim((string) $payload['catatan_validasi']) : null;
        }
        if (array_key_exists('id_periode', $payload)) {
            if ($payload['id_periode'] === null || $payload['id_periode'] === '') {
                $update['id_periode'] = null;
            } else {
                $pid = (int) $payload['id_periode'];
                if ($this->db->table('periode_penilaian')->where('id_periode', $pid)->countAllResults() === 0) {
                    return ['success' => false, 'code' => 422, 'message' => 'Periode penilaian tidak ditemukan.'];
                }
                $update['id_periode'] = $pid;
            }
        }

        // Jika sebelumnya tervalidasi lalu diubah sebelum dipakai, kembalikan ke draft untuk re-validasi bobot
        if ($existing['status_validasi'] === 'tervalidasi' && ! empty($payload['kembali_draft'])) {
            $update['status_validasi'] = 'draft';
            $update['is_active']       = 0;
        }

        $this->update($idKonfig, $update);

        return [
            'success' => true,
            'message' => 'Metadata konfigurasi SAW berhasil diperbarui.',
            'data'    => $this->getConfigurationDetail($idKonfig),
        ];
    }

    /**
     * Memvalidasi dan mengaktifkan satu konfigurasi SAW (total bobot aktif wajib 100.00%).
     *
     * @return array{success: bool, code?: int, message: string, data?: array<string, mixed>}
     */
    public function validateAndActivate(int $idKonfig, int $idGuru, ?string $catatanValidasi = null): array
    {
        $konfig = $this->getConfigurationDetail($idKonfig);
        if (! $konfig) {
            return ['success' => false, 'code' => 404, 'message' => 'Konfigurasi SAW tidak ditemukan.'];
        }

        // Evaluasi kelengkapan bobot dan pemetaan sebelum mengesahkan menjadi `tervalidasi`
        $check = $this->evaluateConfigReadiness($konfig, false);
        if (! $check['siap']) {
            return ['success' => false, 'code' => 422, 'message' => $check['alasan']];
        }

        $this->db->transBegin();
        try {
            $now = date('Y-m-d H:i:s');

            // Nonaktifkan konfigurasi aktif lain pada cakupan periode yang sama (global vs spesifik periode)
            $deact = $this->db->table($this->table)
                ->where('id_konfigurasi !=', $idKonfig)
                ->where('is_active', 1);
            if (! empty($konfig['id_periode'])) {
                $deact->where('id_periode', (int) $konfig['id_periode']);
            } else {
                $deact->where('id_periode IS NULL', null, false);
            }
            $deact->update([
                'is_active'  => 0,
                'updated_at' => $now,
            ]);

            $this->update($idKonfig, [
                'status_validasi'      => 'tervalidasi',
                'is_active'            => 1,
                'catatan_validasi'     => $catatanValidasi !== null && trim($catatanValidasi) !== ''
                    ? trim($catatanValidasi)
                    : ($konfig['catatan_validasi'] ?? 'Divalidasi dan diaktifkan oleh Guru.'),
                'divalidasi_oleh_guru' => $idGuru,
                'divalidasi_pada'      => $now,
                'updated_by_guru'      => $idGuru,
            ]);

            if ($this->db->transStatus() === false) {
                $this->db->transRollback();

                return ['success' => false, 'code' => 500, 'message' => 'Gagal mengaktifkan konfigurasi SAW.'];
            }

            $this->db->transCommit();

            return [
                'success' => true,
                'message' => 'Konfigurasi SAW berhasil divalidasi dan diaktifkan (total bobot 100%).',
                'data'    => $this->getConfigurationDetail($idKonfig),
            ];
        } catch (\Throwable $e) {
            $this->db->transRollback();

            return ['success' => false, 'code' => 500, 'message' => 'Gagal memvalidasi konfigurasi SAW: ' . $e->getMessage()];
        }
    }

    /**
     * Tambah atau ubah kriteria SAW pada konfigurasi yang belum dipakai di perhitungan.
     *
     * @return array{success: bool, code?: int, message: string, data?: array<string, mixed>}
     */
    public function saveKriteria(int $idKonfig, int $idGuru, array $payload, ?int $idKriteria = null): array
    {
        $konfig = $this->find($idKonfig);
        if (! $konfig) {
            return ['success' => false, 'code' => 404, 'message' => 'Konfigurasi SAW tidak ditemukan.'];
        }
        if ($this->isConfigUsedInCalculation($idKonfig)) {
            return [
                'success' => false,
                'code'    => 409,
                'message' => 'Kriteria tidak dapat diubah karena konfigurasi ini sudah dipakai pada riwayat perhitungan SAW. Silakan salin ke versi konfigurasi baru.',
            ];
        }

        if ($idKriteria !== null) {
            $existingKrit = $this->db->table('spk_kriteria')
                ->where('id_kriteria', $idKriteria)
                ->where('id_konfigurasi', $idKonfig)
                ->get()
                ->getRowArray();
            if (! $existingKrit) {
                return ['success' => false, 'code' => 404, 'message' => 'Kriteria SAW tidak ditemukan pada konfigurasi ini.'];
            }
        }

        $kode = strtoupper(trim((string) ($payload['kode_kriteria'] ?? ($existingKrit['kode_kriteria'] ?? ''))));
        $nama = trim((string) ($payload['nama_kriteria'] ?? ($existingKrit['nama_kriteria'] ?? '')));
        $jenis = strtolower(trim((string) ($payload['jenis_kriteria'] ?? ($existingKrit['jenis_kriteria'] ?? 'benefit'))));
        $sumber = strtolower(trim((string) ($payload['sumber_nilai'] ?? ($existingKrit['sumber_nilai'] ?? 'manual_alternatif'))));

        if ($kode === '' || mb_strlen($kode) > 20) {
            return ['success' => false, 'code' => 422, 'message' => 'Kode kriteria wajib diisi (maksimal 20 karakter).'];
        }
        if ($nama === '' || mb_strlen($nama) > 120) {
            return ['success' => false, 'code' => 422, 'message' => 'Nama kriteria wajib diisi (maksimal 120 karakter).'];
        }
        if (! in_array($jenis, self::JENIS_KRITERIA_VALID, true)) {
            return ['success' => false, 'code' => 422, 'message' => 'Jenis kriteria harus bernilai benefit atau cost.'];
        }
        if (! in_array($sumber, self::SUMBER_NILAI_VALID, true)) {
            return ['success' => false, 'code' => 422, 'message' => 'Sumber nilai harus pemetaan_skor_anak atau manual_alternatif.'];
        }

        $bobotRaw = $payload['bobot_persen'] ?? ($existingKrit['bobot_persen'] ?? null);
        if (! is_numeric($bobotRaw) || (float) $bobotRaw <= 0 || (float) $bobotRaw > 100) {
            return ['success' => false, 'code' => 422, 'message' => 'Bobot kriteria harus bernilai lebih dari 0 dan maksimal 100 (%).'];
        }
        $bobot = round((float) $bobotRaw, 2);

        $skalaMin = isset($payload['skala_min']) ? (float) $payload['skala_min'] : (float) ($existingKrit['skala_min'] ?? 1.00);
        $skalaMax = isset($payload['skala_max']) ? (float) $payload['skala_max'] : (float) ($existingKrit['skala_max'] ?? 5.00);
        if ($skalaMin <= 0 || $skalaMax <= $skalaMin) {
            return ['success' => false, 'code' => 422, 'message' => 'Skala nilai kriteria harus memenuhi syarat skala_min > 0 dan skala_max > skala_min.'];
        }

        $dupBuilder = $this->db->table('spk_kriteria')
            ->where('id_konfigurasi', $idKonfig)
            ->where('kode_kriteria', $kode);
        if ($idKriteria !== null) {
            $dupBuilder->where('id_kriteria !=', $idKriteria);
        }
        if ($dupBuilder->countAllResults() > 0) {
            return ['success' => false, 'code' => 409, 'message' => 'Kode kriteria sudah dipakai dalam konfigurasi ini.'];
        }

        $now  = date('Y-m-d H:i:s');
        $data = [
            'id_konfigurasi'    => $idKonfig,
            'kode_kriteria'     => $kode,
            'nama_kriteria'     => $nama,
            'jenis_kriteria'    => $jenis,
            'bobot_persen'      => $bobot,
            'sumber_nilai'      => $sumber,
            'skala_min'         => $skalaMin,
            'skala_max'         => $skalaMax,
            'keterangan'        => array_key_exists('keterangan', $payload)
                ? ($payload['keterangan'] !== null ? trim((string) $payload['keterangan']) : null)
                : ($existingKrit['keterangan'] ?? null),
            'panduan_penilaian' => array_key_exists('panduan_penilaian', $payload)
                ? ($payload['panduan_penilaian'] !== null ? trim((string) $payload['panduan_penilaian']) : null)
                : ($existingKrit['panduan_penilaian'] ?? null),
            'urutan'            => isset($payload['urutan']) ? max(1, (int) $payload['urutan']) : (int) ($existingKrit['urutan'] ?? 1),
            'is_active'         => array_key_exists('is_active', $payload)
                ? ((int) $payload['is_active'] ? 1 : 0)
                : (int) ($existingKrit['is_active'] ?? 1),
            'updated_at'        => $now,
        ];

        $this->db->transBegin();
        try {
            if ($idKriteria === null) {
                $data['created_at'] = $now;
                $this->db->table('spk_kriteria')->insert($data);
                $savedId = (int) $this->db->insertID();
            } else {
                $this->db->table('spk_kriteria')
                    ->where('id_kriteria', $idKriteria)
                    ->update($data);
                $savedId = $idKriteria;
            }

            // Setiap perubahan kriteria mengembalikan status validasi ke draft hingga total bobot 100% divalidasi ulang
            $this->update($idKonfig, [
                'status_validasi' => 'draft',
                'is_active'       => 0,
                'updated_by_guru' => $idGuru,
            ]);

            if ($this->db->transStatus() === false) {
                $this->db->transRollback();

                return ['success' => false, 'code' => 500, 'message' => 'Gagal menyimpan kriteria SAW.'];
            }

            $this->db->transCommit();
            $savedRow = $this->db->table('spk_kriteria')->where('id_kriteria', $savedId)->get()->getRowArray();

            return [
                'success' => true,
                'message' => 'Kriteria SAW berhasil disimpan. Lakukan validasi konfigurasi saat total bobot tepat 100%.',
                'data'    => [
                    'kriteria'    => $savedRow,
                    'konfigurasi' => $this->getConfigurationDetail($idKonfig),
                ],
            ];
        } catch (\Throwable $e) {
            $this->db->transRollback();

            return ['success' => false, 'code' => 500, 'message' => 'Gagal menyimpan kriteria: ' . $e->getMessage()];
        }
    }

    /**
     * Hapus kriteria SAW dari konfigurasi yang belum dipakai dalam perhitungan/nilai alternatif.
     *
     * @return array{success: bool, code?: int, message: string}
     */
    public function deleteKriteria(int $idKriteria, int $idGuru): array
    {
        $row = $this->db->table('spk_kriteria')->where('id_kriteria', $idKriteria)->get()->getRowArray();
        if (! $row) {
            return ['success' => false, 'code' => 404, 'message' => 'Kriteria SAW tidak ditemukan.'];
        }

        $idKonfig = (int) $row['id_konfigurasi'];
        if ($this->isConfigUsedInCalculation($idKonfig)) {
            return ['success' => false, 'code' => 409, 'message' => 'Kriteria tidak dapat dihapus karena konfigurasi sudah dipakai dalam riwayat perhitungan SAW.'];
        }

        $usedAlt = $this->db->table('spk_alternatif_nilai')->where('id_kriteria', $idKriteria)->countAllResults();
        if ($usedAlt > 0) {
            return ['success' => false, 'code' => 409, 'message' => 'Kriteria sudah memiliki nilai alternatif kegiatan. Nonaktifkan saja bila tidak ingin dipakai.'];
        }

        $this->db->table('spk_kriteria')->where('id_kriteria', $idKriteria)->delete();
        $this->update($idKonfig, ['status_validasi' => 'draft', 'is_active' => 0, 'updated_by_guru' => $idGuru]);

        return ['success' => true, 'message' => 'Kriteria SAW berhasil dihapus.'];
    }

    /**
     * Ambil aturan pemetaan skor anak dalam satu konfigurasi.
     *
     * @return list<array<string, mixed>>
     */
    public function getPemetaanSkorByKonfig(int $idKonfigurasi, ?int $idAspek = null): array
    {
        $builder = $this->db->table('spk_pemetaan_skor ps')
            ->select('ps.*, r.kode_aspek, r.nama_aspek, r.urutan')
            ->join('ref_aspek_perkembangan r', 'ps.id_aspek = r.id_aspek', 'inner')
            ->where('ps.id_konfigurasi', $idKonfigurasi);

        if ($idAspek !== null && $idAspek > 0) {
            $builder->where('ps.id_aspek', $idAspek);
        }

        $rows = $builder
            ->orderBy('r.urutan', 'ASC')
            ->orderBy('ps.tingkat_kesulitan', 'ASC')
            ->orderBy('ps.skor_min', 'ASC')
            ->get()
            ->getResultArray();

        foreach ($rows as &$r) {
            $r['id_pemetaan']      = (int) $r['id_pemetaan'];
            $r['id_konfigurasi']   = (int) $r['id_konfigurasi'];
            $r['id_aspek']         = (int) $r['id_aspek'];
            $r['skor_min']         = (int) $r['skor_min'];
            $r['skor_max']         = (int) $r['skor_max'];
            $r['nilai_kesesuaian'] = (float) $r['nilai_kesesuaian'];
            $r['is_active']        = (int) $r['is_active'];
        }
        unset($r);

        return $rows;
    }

    /**
     * Tambah / ubah aturan pemetaan skor anak 1–100 ke nilai kesesuaian 1–5 (tanpa tumpang tindih).
     *
     * @return array{success: bool, code?: int, message: string, data?: array<string, mixed>}
     */
    public function savePemetaanSkor(int $idKonfig, int $idGuru, array $payload, ?int $idPemetaan = null): array
    {
        $konfig = $this->find($idKonfig);
        if (! $konfig) {
            return ['success' => false, 'code' => 404, 'message' => 'Konfigurasi SAW tidak ditemukan.'];
        }
        if ($this->isConfigUsedInCalculation($idKonfig)) {
            return ['success' => false, 'code' => 409, 'message' => 'Pemetaan skor tidak dapat diubah karena konfigurasi sudah dipakai dalam riwayat perhitungan. Buat versi baru.'];
        }

        $existing = null;
        if ($idPemetaan !== null) {
            $existing = $this->db->table('spk_pemetaan_skor')
                ->where('id_pemetaan', $idPemetaan)
                ->where('id_konfigurasi', $idKonfig)
                ->get()
                ->getRowArray();
            if (! $existing) {
                return ['success' => false, 'code' => 404, 'message' => 'Aturan pemetaan skor tidak ditemukan.'];
            }
        }

        $idAspek = (int) ($payload['id_aspek'] ?? ($existing['id_aspek'] ?? 0));
        $tingkat = strtolower(trim((string) ($payload['tingkat_kesulitan'] ?? ($existing['tingkat_kesulitan'] ?? ''))));
        $skorMin = isset($payload['skor_min']) ? (int) $payload['skor_min'] : (int) ($existing['skor_min'] ?? 0);
        $skorMax = isset($payload['skor_max']) ? (int) $payload['skor_max'] : (int) ($existing['skor_max'] ?? 0);
        $nilai   = $payload['nilai_kesesuaian'] ?? ($existing['nilai_kesesuaian'] ?? null);
        $label   = trim((string) ($payload['label_kategori'] ?? ($existing['label_kategori'] ?? '')));
        $aktif   = array_key_exists('is_active', $payload) ? ((int) $payload['is_active'] ? 1 : 0) : (int) ($existing['is_active'] ?? 1);

        if ($idAspek <= 0 || $this->db->table('ref_aspek_perkembangan')->where('id_aspek', $idAspek)->countAllResults() === 0) {
            return ['success' => false, 'code' => 422, 'message' => 'Aspek perkembangan tidak valid.'];
        }
        if (! in_array($tingkat, self::TINGKAT_KESULITAN, true)) {
            return ['success' => false, 'code' => 422, 'message' => 'Tingkat kesulitan harus mudah, sedang, atau sulit.'];
        }
        if ($skorMin < 1 || $skorMax > 100 || $skorMin > $skorMax) {
            return ['success' => false, 'code' => 422, 'message' => 'Rentang skor perkembangan harus berada pada 1–100 dengan skor_min <= skor_max.'];
        }
        if (! is_numeric($nilai) || (float) $nilai < 1 || (float) $nilai > 5) {
            return ['success' => false, 'code' => 422, 'message' => 'Nilai kesesuaian harus berada pada skala 1 sampai 5.'];
        }
        if ($label === '') {
            return ['success' => false, 'code' => 422, 'message' => 'Label kategori pemetaan skor wajib diisi.'];
        }

        if ($aktif === 1) {
            $overlapBuilder = $this->db->table('spk_pemetaan_skor')
                ->where('id_konfigurasi', $idKonfig)
                ->where('id_aspek', $idAspek)
                ->where('tingkat_kesulitan', $tingkat)
                ->where('is_active', 1)
                ->where('skor_min <=', $skorMax)
                ->where('skor_max >=', $skorMin);
            if ($idPemetaan !== null) {
                $overlapBuilder->where('id_pemetaan !=', $idPemetaan);
            }
            if ($overlapBuilder->countAllResults() > 0) {
                return ['success' => false, 'code' => 409, 'message' => 'Rentang skor bertabrakan dengan aturan pemetaan aktif lain pada aspek & tingkat kesulitan yang sama.'];
            }
        }

        $now  = date('Y-m-d H:i:s');
        $data = [
            'id_konfigurasi'    => $idKonfig,
            'id_aspek'          => $idAspek,
            'tingkat_kesulitan' => $tingkat,
            'skor_min'          => $skorMin,
            'skor_max'          => $skorMax,
            'nilai_kesesuaian'  => round((float) $nilai, 2),
            'label_kategori'    => $label,
            'dasar_pedagogis'   => array_key_exists('dasar_pedagogis', $payload)
                ? ($payload['dasar_pedagogis'] !== null ? trim((string) $payload['dasar_pedagogis']) : null)
                : ($existing['dasar_pedagogis'] ?? null),
            'is_active'         => $aktif,
            'updated_by_guru'   => $idGuru,
            'updated_at'        => $now,
        ];

        if ($idPemetaan === null) {
            $data['created_at'] = $now;
            $this->db->table('spk_pemetaan_skor')->insert($data);
            $savedId = (int) $this->db->insertID();
        } else {
            $this->db->table('spk_pemetaan_skor')->where('id_pemetaan', $idPemetaan)->update($data);
            $savedId = $idPemetaan;
        }

        $row = $this->db->table('spk_pemetaan_skor')->where('id_pemetaan', $savedId)->get()->getRowArray();

        return [
            'success' => true,
            'message' => 'Pemetaan skor anak berhasil disimpan.',
            'data'    => $row,
        ];
    }

    /**
     * Hapus aturan pemetaan skor (jika konfigurasi belum dipakai perhitungan).
     *
     * @return array{success: bool, code?: int, message: string}
     */
    public function deletePemetaanSkor(int $idPemetaan): array
    {
        $row = $this->db->table('spk_pemetaan_skor')->where('id_pemetaan', $idPemetaan)->get()->getRowArray();
        if (! $row) {
            return ['success' => false, 'code' => 404, 'message' => 'Aturan pemetaan skor tidak ditemukan.'];
        }
        if ($this->isConfigUsedInCalculation((int) $row['id_konfigurasi'])) {
            return ['success' => false, 'code' => 409, 'message' => 'Aturan pemetaan skor terkunci karena konfigurasi sudah dipakai dalam riwayat perhitungan.'];
        }

        $this->db->table('spk_pemetaan_skor')->where('id_pemetaan', $idPemetaan)->delete();

        return ['success' => true, 'message' => 'Aturan pemetaan skor berhasil dihapus.'];
    }

    /**
     * Mencari nilai kesesuaian 1-5 berdasarkan konfigurasi, aspek, skor anak, dan kesulitan kegiatan.
     *
     * @return array{found: bool, nilai?: float, label?: string, rule?: array<string, mixed>}
     */
    public function lookupScoreMapping(int $idKonfigurasi, int $idAspek, int $skorAnak, string $tingkatKesulitan): array
    {
        $rows = $this->db->table('spk_pemetaan_skor')
            ->where('id_konfigurasi', $idKonfigurasi)
            ->where('id_aspek', $idAspek)
            ->where('tingkat_kesulitan', strtolower(trim($tingkatKesulitan)))
            ->where('is_active', 1)
            ->where('skor_min <=', $skorAnak)
            ->where('skor_max >=', $skorAnak)
            ->get()
            ->getResultArray();

        if (count($rows) !== 1) {
            return ['found' => false];
        }

        $r = $rows[0];

        return [
            'found' => true,
            'nilai' => (float) $r['nilai_kesesuaian'],
            'label' => (string) $r['label_kategori'],
            'rule'  => $r,
        ];
    }

    /**
     * Simpan atau perbarui nilai alternatif kegiatan per aspek & kriteria (C2, C3, C4, dst.).
     *
     * @return array{success: bool, code?: int, message: string, data?: list<array<string, mixed>>}
     */
    public function upsertAlternatifNilai(int $idGuru, array $payload): array
    {
        $idKegiatan = (int) ($payload['id_kegiatan'] ?? 0);
        $idAspek    = (int) ($payload['id_aspek'] ?? 0);

        if ($idKegiatan <= 0 || $idAspek <= 0) {
            return ['success' => false, 'code' => 422, 'message' => 'id_kegiatan dan id_aspek wajib diisi.'];
        }

        $kegiatan = $this->db->table('kegiatan')->where('id_kegiatan', $idKegiatan)->get()->getRowArray();
        if (! $kegiatan) {
            return ['success' => false, 'code' => 404, 'message' => 'Kegiatan pembelajaran tidak ditemukan.'];
        }

        $relExists = $this->db->table('kegiatan_aspek')
            ->where('id_kegiatan', $idKegiatan)
            ->where('id_aspek', $idAspek)
            ->countAllResults();
        if ($relExists === 0) {
            return ['success' => false, 'code' => 422, 'message' => 'Kegiatan ini tidak terhubung dengan aspek perkembangan yang dipilih pada Modul 4.'];
        }

        $items = [];
        if (isset($payload['nilai_kriteria']) && is_array($payload['nilai_kriteria'])) {
            $items = $payload['nilai_kriteria'];
        } elseif (isset($payload['id_kriteria'])) {
            $items = [$payload];
        }

        if (empty($items)) {
            return ['success' => false, 'code' => 422, 'message' => 'Minimal satu nilai kriteria alternatif wajib dikirim.'];
        }

        $now       = date('Y-m-d H:i:s');
        $savedRows = [];

        $this->db->transBegin();
        try {
            foreach ($items as $item) {
                $idKriteria = (int) ($item['id_kriteria'] ?? 0);
                $nilaiRaw   = $item['nilai'] ?? null;
                $catatan    = isset($item['catatan_penilaian']) ? trim((string) $item['catatan_penilaian']) : null;

                $kriteria = $this->db->table('spk_kriteria')
                    ->where('id_kriteria', $idKriteria)
                    ->get()
                    ->getRowArray();
                if (! $kriteria) {
                    $this->db->transRollback();

                    return ['success' => false, 'code' => 404, 'message' => 'Kriteria #' . $idKriteria . ' tidak ditemukan.'];
                }

                if ($kriteria['sumber_nilai'] === 'pemetaan_skor_anak') {
                    $this->db->transRollback();

                    return [
                        'success' => false,
                        'code'    => 422,
                        'message' => 'Kriteria ' . $kriteria['kode_kriteria'] . ' menggunakan pemetaan skor anak dinamis sehingga tidak diisi nilai statis alternatif.',
                    ];
                }

                $min = (float) $kriteria['skala_min'];
                $max = (float) $kriteria['skala_max'];
                if (! is_numeric($nilaiRaw) || (float) $nilaiRaw < $min || (float) $nilaiRaw > $max || (float) $nilaiRaw <= 0) {
                    $this->db->transRollback();

                    return [
                        'success' => false,
                        'code'    => 422,
                        'message' => 'Nilai kriteria ' . $kriteria['kode_kriteria'] . " harus berada di antara {$min} sampai {$max} dan > 0.",
                    ];
                }

                $nilaiVal = round((float) $nilaiRaw, 2);

                $existing = $this->db->table('spk_alternatif_nilai')
                    ->where('id_kegiatan', $idKegiatan)
                    ->where('id_aspek', $idAspek)
                    ->where('id_kriteria', $idKriteria)
                    ->get()
                    ->getRowArray();

                if ($existing) {
                    $this->db->table('spk_alternatif_nilai')
                        ->where('id_nilai_alternatif', (int) $existing['id_nilai_alternatif'])
                        ->update([
                            'nilai'             => $nilaiVal,
                            'catatan_penilaian' => $catatan,
                            'updated_by_guru'   => $idGuru,
                            'updated_at'        => $now,
                        ]);
                    $savedId = (int) $existing['id_nilai_alternatif'];
                } else {
                    $this->db->table('spk_alternatif_nilai')->insert([
                        'id_kegiatan'       => $idKegiatan,
                        'id_aspek'          => $idAspek,
                        'id_kriteria'       => $idKriteria,
                        'nilai'             => $nilaiVal,
                        'catatan_penilaian' => $catatan,
                        'dinilai_oleh_guru' => $idGuru,
                        'updated_by_guru'   => $idGuru,
                        'created_at'        => $now,
                        'updated_at'        => $now,
                    ]);
                    $savedId = (int) $this->db->insertID();
                }

                $savedRows[] = $this->db->table('spk_alternatif_nilai')
                    ->where('id_nilai_alternatif', $savedId)
                    ->get()
                    ->getRowArray();
            }

            if ($this->db->transStatus() === false) {
                $this->db->transRollback();

                return ['success' => false, 'code' => 500, 'message' => 'Gagal menyimpan nilai alternatif kegiatan.'];
            }

            $this->db->transCommit();

            return [
                'success' => true,
                'message' => 'Nilai kriteria alternatif kegiatan berhasil disimpan.',
                'data'    => $savedRows,
            ];
        } catch (\Throwable $e) {
            $this->db->transRollback();

            return ['success' => false, 'code' => 500, 'message' => 'Gagal menyimpan nilai alternatif: ' . $e->getMessage()];
        }
    }

    /**
     * Memetakan kriteria SAW ke ID aspek perkembangan PAUD yang bersesuaian.
     *
     * @param array<string, mixed> $kriteria
     */
    private function resolveIdAspekForKriteria(array $kriteria): int
    {
        $kode = strtoupper(trim((string) ($kriteria['kode_kriteria'] ?? '')));
        $nama = strtolower(trim((string) ($kriteria['nama_kriteria'] ?? '')));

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

        $urutan = (int) ($kriteria['urutan'] ?? 1);
        $aspekUrutan = [1 => 7, 2 => 3, 3 => 2, 4 => 1, 5 => 4, 6 => 5, 7 => 6];
        return $aspekUrutan[$urutan] ?? 1;
    }

    /**
     * Daftar kegiatan per semester dan kelengkapan nilai alternatifnya pada konfigurasi tertentu.
     *
     * @return list<array<string, mixed>>
     */
    public function getAlternatifMatrix(int $idKonfigurasi, ?int $idPeriode = null, ?int $idAspek = null): array
    {
        $kriteriaActive = $this->db->table('spk_kriteria')
            ->where('id_konfigurasi', $idKonfigurasi)
            ->where('is_active', 1)
            ->orderBy('urutan', 'ASC')
            ->get()
            ->getResultArray();

        $builder = $this->db->table('kegiatan k')
            ->select('k.id_kegiatan, k.nama_kegiatan, k.tingkat_kesulitan, k.is_active AS kegiatan_aktif, ka.id_aspek, ka.bobot_relevansi, r.kode_aspek, r.nama_aspek, r.urutan AS urutan_aspek')
            ->join('kegiatan_aspek ka', 'k.id_kegiatan = ka.id_kegiatan', 'inner')
            ->join('ref_aspek_perkembangan r', 'ka.id_aspek = r.id_aspek', 'inner');

        if ($idPeriode !== null && $idPeriode > 0) {
            $builder->select('kp.id AS id_relasi_periode, kp.is_active AS aktif_di_semester')
                ->join('kegiatan_periode kp', 'k.id_kegiatan = kp.id_kegiatan AND kp.id_periode = ' . (int) $idPeriode, 'inner')
                ->where('kp.is_active', 1);
        }

        if ($idAspek !== null && $idAspek > 0) {
            $builder->where('ka.id_aspek', $idAspek);
        }

        $pairs = $builder
            ->orderBy('r.urutan', 'ASC')
            ->orderBy('k.id_kegiatan', 'ASC')
            ->get()
            ->getResultArray();

        if (empty($pairs)) {
            return [];
        }

        $kriteriaIds = array_map(static fn (array $kr): int => (int) $kr['id_kriteria'], $kriteriaActive);
        $nilaiMap    = [];
        if (! empty($kriteriaIds)) {
            $altRows = $this->db->table('spk_alternatif_nilai')
                ->whereIn('id_kriteria', $kriteriaIds)
                ->get()
                ->getResultArray();
            foreach ($altRows as $ar) {
                $key            = (int) $ar['id_kegiatan'] . ':' . (int) $ar['id_aspek'] . ':' . (int) $ar['id_kriteria'];
                $nilaiMap[$key] = $ar;
            }
        }

        $kegiatanIds    = array_values(array_unique(array_map(static fn (array $p): int => (int) $p['id_kegiatan'], $pairs)));
        $indikatorByKeg = [];
        if (! empty($kegiatanIds)) {
            $indRows = $this->db->table('kegiatan_indikator ki')
                ->select('ki.id_kegiatan, i.id_indikator, i.id_aspek, i.nama_indikator')
                ->join('indikator_perkembangan i', 'ki.id_indikator = i.id_indikator', 'inner')
                ->whereIn('ki.id_kegiatan', $kegiatanIds)
                ->orderBy('i.urutan', 'ASC')
                ->orderBy('i.id_indikator', 'ASC')
                ->get()
                ->getResultArray();
            foreach ($indRows as $ir) {
                $indikatorByKeg[(int) $ir['id_kegiatan']][] = [
                    'id_indikator'   => (int) $ir['id_indikator'],
                    'id_aspek'       => (int) $ir['id_aspek'],
                    'nama_indikator' => (string) $ir['nama_indikator'],
                ];
            }
        }

        $result = [];
        foreach ($pairs as $p) {
            $kid        = (int) $p['id_kegiatan'];
            $aid        = (int) $p['id_aspek'];
            $nilaiList  = [];
            $kurangKode = [];

            foreach ($kriteriaActive as $kr) {
                $krId = (int) $kr['id_kriteria'];
                $key  = $kid . ':' . $aid . ':' . $krId;
                $val  = $nilaiMap[$key] ?? null;
                $effectiveVal = null;
                $catatanVal = null;

                if ($val !== null && $val['nilai'] !== null) {
                    $effectiveVal = (float) $val['nilai'];
                    $catatanVal = $val['catatan_penilaian'] ?? null;
                } else {
                    $targetAspekId = $this->resolveIdAspekForKriteria($kr);
                    if ($targetAspekId === $aid) {
                        $effectiveVal = ($p['bobot_relevansi'] <= 1.01) ? 5.0 : min(5.0, max(1.0, (float) $p['bobot_relevansi']));
                        $catatanVal = 'Aspek Utama (Skor 5.0)';
                    } else {
                        $effectiveVal = 1.0;
                        $catatanVal = 'Stimulasi Dasar (Skor 1.0)';
                    }
                }

                $nilaiList[] = [
                    'id_kriteria'       => $krId,
                    'kode_kriteria'     => (string) $kr['kode_kriteria'],
                    'nama_kriteria'     => (string) $kr['nama_kriteria'],
                    'skala_min'         => (float) $kr['skala_min'],
                    'skala_max'         => (float) $kr['skala_max'],
                    'jenis_kriteria'    => (string) $kr['jenis_kriteria'],
                    'nilai'             => $effectiveVal,
                    'catatan_penilaian' => $catatanVal,
                ];
            }

            $indikatorAspek = array_values(array_filter(
                $indikatorByKeg[$kid] ?? [],
                static fn (array $ind): bool => (int) $ind['id_aspek'] === $aid
            ));

            $result[] = [
                'id_kegiatan'        => $kid,
                'nama_kegiatan'      => (string) $p['nama_kegiatan'],
                'tingkat_kesulitan'  => (string) $p['tingkat_kesulitan'],
                'kegiatan_aktif'     => (int) $p['kegiatan_aktif'],
                'id_aspek'           => $aid,
                'kode_aspek'         => (string) $p['kode_aspek'],
                'nama_aspek'         => (string) $p['nama_aspek'],
                'bobot_relevansi'    => (float) $p['bobot_relevansi'],
                'indikator_terkait'  => ! empty($indikatorAspek) ? $indikatorAspek : ($indikatorByKeg[$kid] ?? []),
                'nilai_kriteria'     => $nilaiList,
                'lengkap'            => true,
                'kriteria_kurang'    => [],
            ];
        }

        return $result;
    }

    /**
     * Daftar kegiatan yang ditugaskan pada suatu periode/semester.
     *
     * @return list<array<string, mixed>>
     */
    public function getKegiatanByPeriode(int $idPeriode, bool $onlyActive = false): array
    {
        $hasSemTarget = $this->db->fieldExists('semester_target', 'kegiatan');
        $semSelect    = $hasSemTarget ? ', k.semester_target' : '';

        $builder = $this->db->table('kegiatan_periode kp')
            ->select('kp.id AS id_relasi, kp.id_kegiatan, kp.id_periode, kp.is_active AS aktif_semester, kp.catatan_semester, kp.created_at, k.nama_kegiatan, k.tingkat_kesulitan' . $semSelect . ', k.is_active AS kegiatan_aktif, p.nama_periode, p.tahun_ajaran, p.semester')
            ->join('kegiatan k', 'kp.id_kegiatan = k.id_kegiatan', 'inner')
            ->join('periode_penilaian p', 'kp.id_periode = p.id_periode', 'inner')
            ->where('kp.id_periode', $idPeriode);

        if ($hasSemTarget) {
            $builder->where('k.semester_target = p.semester', null, false);
        }

        if ($onlyActive) {
            $builder->where('kp.is_active', 1)->where('k.is_active', 1);
        }

        $rows = $builder->orderBy('k.nama_kegiatan', 'ASC')->get()->getResultArray();
        if (empty($rows)) {
            return [];
        }

        $kegiatanIds = array_values(array_unique(array_map(
            static fn (array $r): int => (int) $r['id_kegiatan'],
            $rows
        )));

        $aspekMap = [];
        if (! empty($kegiatanIds)) {
            $aspekRows = $this->db->table('kegiatan_aspek ka')
                ->select('ka.id_kegiatan, r.id_aspek, r.kode_aspek, r.nama_aspek, r.urutan')
                ->join('ref_aspek_perkembangan r', 'ka.id_aspek = r.id_aspek', 'inner')
                ->whereIn('ka.id_kegiatan', $kegiatanIds)
                ->orderBy('r.urutan', 'ASC')
                ->orderBy('r.id_aspek', 'ASC')
                ->get()
                ->getResultArray();

            foreach ($aspekRows as $ar) {
                $kid = (int) $ar['id_kegiatan'];
                $aspekMap[$kid][] = [
                    'id_aspek'   => (int) $ar['id_aspek'],
                    'kode_aspek' => (string) $ar['kode_aspek'],
                    'nama_aspek' => (string) $ar['nama_aspek'],
                ];
            }
        }

        foreach ($rows as &$row) {
            $kid                  = (int) $row['id_kegiatan'];
            $linked               = $aspekMap[$kid] ?? [];
            $row['aspek_terkait'] = $linked;
            $row['aspek_ids']     = array_map(static fn (array $a): int => (int) $a['id_aspek'], $linked);
        }
        unset($row);

        return $rows;
    }

    /**
     * Menugaskan atau mengaktifkan/menonaktifkan kegiatan pembelajaran pada semester/periode tertentu
     * tanpa membuat duplikat di master `kegiatan`.
     *
     * @return array{success: bool, code?: int, message: string, data?: array<string, mixed>}
     */
    public function assignKegiatanToPeriode(?int $idGuru, array $payload): array
    {
        $idPeriode  = (int) ($payload['id_periode'] ?? 0);
        $periodeRow = $idPeriode > 0
            ? $this->db->table('periode_penilaian')->where('id_periode', $idPeriode)->get()->getRowArray()
            : null;
        if (! $periodeRow) {
            return ['success' => false, 'code' => 422, 'message' => 'Periode / semester penilaian tidak ditemukan.'];
        }
        $periodeSemester = ucfirst(strtolower(trim((string) ($periodeRow['semester'] ?? ''))));
        $hasSemTarget    = $this->db->fieldExists('semester_target', 'kegiatan');

        $items = [];
        if (isset($payload['kegiatan_ids']) && is_array($payload['kegiatan_ids'])) {
            foreach ($payload['kegiatan_ids'] as $kid) {
                $items[] = [
                    'id_kegiatan'      => (int) $kid,
                    'is_active'        => array_key_exists('is_active', $payload) ? ((int) $payload['is_active'] ? 1 : 0) : 1,
                    'catatan_semester' => $payload['catatan_semester'] ?? null,
                ];
            }
        } elseif (isset($payload['id_kegiatan'])) {
            $items[] = $payload;
        }

        if (empty($items)) {
            return ['success' => false, 'code' => 422, 'message' => 'Minimal satu kegiatan wajib dipilih untuk ditugaskan ke semester.'];
        }

        $now   = date('Y-m-d H:i:s');
        $saved = [];

        $this->db->transBegin();
        try {
            foreach ($items as $item) {
                $idKegiatan = (int) ($item['id_kegiatan'] ?? 0);
                $kegRow     = $idKegiatan > 0
                    ? $this->db->table('kegiatan')->where('id_kegiatan', $idKegiatan)->get()->getRowArray()
                    : null;
                if (! $kegRow) {
                    $this->db->transRollback();

                    return ['success' => false, 'code' => 404, 'message' => 'Kegiatan #' . $idKegiatan . ' tidak ditemukan.'];
                }

                // Pastikan kegiatan Ganjil hanya untuk Semester Ganjil, dan Genap hanya untuk Genap
                if ($hasSemTarget && in_array($periodeSemester, ['Ganjil', 'Genap'], true)) {
                    $kegSem = ucfirst(strtolower(trim((string) ($kegRow['semester_target'] ?? ''))));
                    if (in_array($kegSem, ['Ganjil', 'Genap'], true) && $kegSem !== $periodeSemester) {
                        $this->db->transRollback();

                        return [
                            'success' => false,
                            'code'    => 422,
                            'message' => 'Kegiatan "' . $kegRow['nama_kegiatan'] . '" merupakan kegiatan Semester ' . $kegSem . ' sehingga tidak dapat dipasang pada Semester ' . $periodeSemester . '.',
                        ];
                    }
                }

                $isActive = array_key_exists('is_active', $item) ? ((int) $item['is_active'] ? 1 : 0) : 1;
                $catatan  = isset($item['catatan_semester']) ? trim((string) $item['catatan_semester']) : null;

                $existing = $this->db->table('kegiatan_periode')
                    ->where('id_kegiatan', $idKegiatan)
                    ->where('id_periode', $idPeriode)
                    ->get()
                    ->getRowArray();

                if ($existing) {
                    $this->db->table('kegiatan_periode')
                        ->where('id', (int) $existing['id'])
                        ->update([
                            'is_active'        => $isActive,
                            'catatan_semester' => $catatan,
                            'updated_at'       => $now,
                        ]);
                    $relId = (int) $existing['id'];
                } else {
                    $this->db->table('kegiatan_periode')->insert([
                        'id_kegiatan'      => $idKegiatan,
                        'id_periode'       => $idPeriode,
                        'is_active'        => $isActive,
                        'catatan_semester' => $catatan,
                        'created_by_guru'  => ($idGuru !== null && $idGuru > 0) ? $idGuru : null,
                        'created_at'       => $now,
                        'updated_at'       => $now,
                    ]);
                    $relId = (int) $this->db->insertID();
                }

                $saved[] = $this->db->table('kegiatan_periode')->where('id', $relId)->get()->getRowArray();
            }

            if ($this->db->transStatus() === false) {
                $this->db->transRollback();

                return ['success' => false, 'code' => 500, 'message' => 'Gagal menyimpan relasi kegiatan ke semester.'];
            }

            $this->db->transCommit();

            return [
                'success' => true,
                'message' => 'Penugasan kegiatan pada semester berhasil disimpan.',
                'data'    => [
                    'relasi'   => $saved,
                    'kegiatan' => $this->getKegiatanByPeriode($idPeriode, false),
                ],
            ];
        } catch (\Throwable $e) {
            $this->db->transRollback();

            return ['success' => false, 'code' => 500, 'message' => 'Gagal menugaskan kegiatan ke semester: ' . $e->getMessage()];
        }
    }

    /**
     * Menugaskan seluruh kegiatan master aktif (is_active = 1) ke semester/periode tertentu sekaligus.
     *
     * @return array{success: bool, code?: int, message: string, data?: array<string, mixed>}
     */
    public function assignAllKegiatanToPeriode(int $idPeriode): array
    {
        $periodeRow = $idPeriode > 0
            ? $this->db->table('periode_penilaian')->where('id_periode', $idPeriode)->get()->getRowArray()
            : null;
        if (! $periodeRow) {
            return ['success' => false, 'code' => 422, 'message' => 'Periode / semester penilaian tidak ditemukan.'];
        }

        $periodeSemester = ucfirst(strtolower(trim((string) ($periodeRow['semester'] ?? ''))));
        $hasSemTarget    = $this->db->fieldExists('semester_target', 'kegiatan');

        $builder = $this->db->table('kegiatan')
            ->select('id_kegiatan, nama_kegiatan')
            ->where('is_active', 1);

        if ($hasSemTarget && in_array($periodeSemester, ['Ganjil', 'Genap'], true)) {
            $builder->where('semester_target', $periodeSemester);
        }

        $allMaster = $builder->get()->getResultArray();

        if (empty($allMaster)) {
            $labelSem = in_array($periodeSemester, ['Ganjil', 'Genap'], true)
                ? ' Semester ' . $periodeSemester
                : '';
            return ['success' => false, 'code' => 422, 'message' => 'Belum ada arsip kegiatan' . $labelSem . ' yang tersedia.'];
        }

        $now          = date('Y-m-d H:i:s');
        $newCount     = 0;
        $updatedCount = 0;

        $this->db->transBegin();
        try {
            foreach ($allMaster as $km) {
                $kid      = (int) $km['id_kegiatan'];
                $existing = $this->db->table('kegiatan_periode')
                    ->where('id_periode', $idPeriode)
                    ->where('id_kegiatan', $kid)
                    ->get()
                    ->getRowArray();

                if ($existing) {
                    if ((int) $existing['is_active'] === 0) {
                        $this->db->table('kegiatan_periode')
                            ->where('id', (int) $existing['id'])
                            ->update([
                                'is_active'  => 1,
                                'updated_at' => $now,
                            ]);
                        $updatedCount++;
                    }
                } else {
                    $this->db->table('kegiatan_periode')->insert([
                        'id_periode'       => $idPeriode,
                        'id_kegiatan'      => $kid,
                        'created_by_guru'  => null,
                        'is_active'        => 1,
                        'catatan_semester' => 'Penugasan otomatis massal semua kegiatan master',
                        'created_at'       => $now,
                        'updated_at'       => $now,
                    ]);
                    $newCount++;
                }
            }

            if ($this->db->transStatus() === false) {
                $this->db->transRollback();

                return ['success' => false, 'code' => 500, 'message' => 'Gagal menugaskan seluruh kegiatan ke semester.'];
            }

            $this->db->transCommit();

            $totalActive = $this->db->table('kegiatan_periode')
                ->where('id_periode', $idPeriode)
                ->where('is_active', 1)
                ->countAllResults();

            return [
                'success' => true,
                'code'    => 200,
                'message' => "Berhasil menerapkan seluruh kegiatan Semester {$periodeSemester} ($newCount kegiatan baru dipasang, $updatedCount diaktifkan kembali. Total aktif: $totalActive).",
                'data'    => [
                    'id_periode'   => $idPeriode,
                    'new_assigned' => $newCount,
                    'reactivated'  => $updatedCount,
                    'total_active' => $totalActive,
                    'kegiatan'     => $this->getKegiatanByPeriode($idPeriode, false),
                ],
            ];
        } catch (\Throwable $e) {
            $this->db->transRollback();

            return ['success' => false, 'code' => 500, 'message' => 'Gagal menerapkan seluruh kegiatan: ' . $e->getMessage()];
        }
    }

    /**
     * Aksi massal (aktifkan / nonaktifkan / lepas secara bersamaan) pada kegiatan di semester terpilih.
     *
     * @param list<int> $relasiIds
     * @return array{success: bool, code?: int, message: string, data?: array<string, mixed>}
     */
    public function bulkUpdatePeriodeKegiatan(int $idPeriode, string $action, array $relasiIds): array
    {
        if ($idPeriode <= 0 || $this->db->table('periode_penilaian')->where('id_periode', $idPeriode)->countAllResults() === 0) {
            return ['success' => false, 'code' => 422, 'message' => 'Periode / semester tidak ditemukan.'];
        }

        $action = strtolower(trim($action));
        if (! in_array($action, ['activate', 'deactivate', 'remove'], true)) {
            return ['success' => false, 'code' => 422, 'message' => 'Aksi massal tidak valid.'];
        }

        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $relasiIds), static fn (int $v): bool => $v > 0)));
        if (empty($cleanIds)) {
            return ['success' => false, 'code' => 422, 'message' => 'Pilih minimal satu kegiatan terlebih dahulu.'];
        }

        $now = date('Y-m-d H:i:s');

        if ($action === 'activate' || $action === 'deactivate') {
            $nextActive = $action === 'activate' ? 1 : 0;
            $this->db->table('kegiatan_periode')
                ->where('id_periode', $idPeriode)
                ->whereIn('id', $cleanIds)
                ->update([
                    'is_active'  => $nextActive,
                    'updated_at' => $now,
                ]);
            $affected = $this->db->affectedRows();
            $label    = $nextActive === 1 ? 'diaktifkan' : 'dinonaktifkan';

            return [
                'success' => true,
                'code'    => 200,
                'message' => count($cleanIds) . " kegiatan terpilih berhasil {$label} pada semester ini.",
                'data'    => [
                    'affected' => $affected,
                    'kegiatan' => $this->getKegiatanByPeriode($idPeriode, false),
                ],
            ];
        }

        // action === 'remove'
        $removed     = 0;
        $deactivated = 0;
        foreach ($cleanIds as $rid) {
            $row = $this->db->table('kegiatan_periode')
                ->where('id', $rid)
                ->where('id_periode', $idPeriode)
                ->get()
                ->getRowArray();
            if (! $row) {
                continue;
            }
            $used = $this->db->table('spk_rekomendasi_detail')
                ->where('id_periode', $idPeriode)
                ->where('id_kegiatan', (int) $row['id_kegiatan'])
                ->countAllResults();
            if ($used > 0) {
                $this->db->table('kegiatan_periode')->where('id', $rid)->update([
                    'is_active'  => 0,
                    'updated_at' => $now,
                ]);
                $deactivated++;
            } else {
                $this->db->table('kegiatan_periode')->where('id', $rid)->delete();
                $removed++;
            }
        }

        $parts = [];
        if ($removed > 0) {
            $parts[] = "$removed kegiatan dilepaskan dari semester";
        }
        if ($deactivated > 0) {
            $parts[] = "$deactivated kegiatan dinonaktifkan (karena memiliki riwayat SPK)";
        }

        return [
            'success' => true,
            'code'    => 200,
            'message' => ! empty($parts)
                ? 'Selesai: ' . implode(', ', $parts) . '.'
                : 'Tidak ada perubahan pada kegiatan terpilih.',
            'data'    => [
                'removed'     => $removed,
                'deactivated' => $deactivated,
                'kegiatan'    => $this->getKegiatanByPeriode($idPeriode, false),
            ],
        ];
    }

    /**
     * Hapus atau nonaktifkan penugasan kegiatan di semester.
     *
     * @return array{success: bool, code?: int, message: string}
     */
    public function removeKegiatanFromPeriode(int $idRelasi): array
    {
        $row = $this->db->table('kegiatan_periode')->where('id', $idRelasi)->get()->getRowArray();
        if (! $row) {
            return ['success' => false, 'code' => 404, 'message' => 'Relasi kegiatan semester tidak ditemukan.'];
        }

        // Jika sudah dipakai pada perhitungan SAW di periode ini, sarankan nonaktif daripada hapus
        $used = $this->db->table('spk_rekomendasi_detail')
            ->where('id_periode', (int) $row['id_periode'])
            ->where('id_kegiatan', (int) $row['id_kegiatan'])
            ->countAllResults();

        if ($used > 0) {
            $this->db->table('kegiatan_periode')->where('id', $idRelasi)->update([
                'is_active'  => 0,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

            return [
                'success' => true,
                'message' => 'Kegiatan sudah memiliki riwayat rekomendasi pada periode ini sehingga dinonaktifkan dari perhitungan berikutnya tanpa menghapus riwayat lama.',
            ];
        }

        $this->db->table('kegiatan_periode')->where('id', $idRelasi)->delete();

        return ['success' => true, 'message' => 'Kegiatan berhasil dilepaskan dari semester ini.'];
    }

    public function isConfigUsedInCalculation(int $idKonfigurasi): bool
    {
        return $this->db->table('spk_perhitungan')
            ->where('id_konfigurasi', $idKonfigurasi)
            ->countAllResults() > 0;
    }

    /**
     * Mengecek kelengkapan bobot 100% dan kelengkapan pemetaan skor aspek.
     *
     * @param array<string, mixed> $konfig
     * @return array{siap: bool, alasan: string}
     */
    public function evaluateConfigReadiness(array $konfig, bool $requireValidatedStatus = true): array
    {
        if ($requireValidatedStatus && ($konfig['status_validasi'] ?? 'draft') !== 'tervalidasi') {
            return [
                'siap'   => false,
                'alasan' => 'Konfigurasi SAW masih berstatus "' . ($konfig['status_validasi'] ?? 'draft') . '" dan belum divalidasi oleh Guru/sekolah.',
            ];
        }

        $kriteriaAktif = array_values(array_filter(
            $konfig['kriteria'] ?? [],
            static fn (array $kr): bool => (int) $kr['is_active'] === 1
        ));

        if (empty($kriteriaAktif)) {
            return ['siap' => false, 'alasan' => 'Konfigurasi SAW belum memiliki kriteria aktif.'];
        }

        $totalBobot = 0.0;
        $usesSkorMapping = false;
        foreach ($kriteriaAktif as $kr) {
            $totalBobot += (float) $kr['bobot_persen'];
            if (($kr['sumber_nilai'] ?? '') === 'pemetaan_skor_anak') {
                $usesSkorMapping = true;
            }
        }

        if (abs($totalBobot - 100.0) > 0.01) {
            return [
                'siap'   => false,
                'alasan' => 'Total bobot kriteria aktif saat ini ' . number_format($totalBobot, 2) . '%, harus tepat 100.00% sebelum perhitungan SAW dapat dilakukan.',
            ];
        }

        if ($usesSkorMapping) {
            $idKonfig = (int) $konfig['id_konfigurasi'];
            $aspekWajib = $this->db->table('ref_aspek_perkembangan')
                ->select('id_aspek, nama_aspek')
                ->where('is_wajib', 1)
                ->where('is_active', 1)
                ->get()
                ->getResultArray();

            foreach ($aspekWajib as $aw) {
                foreach (self::TINGKAT_KESULITAN as $tingkat) {
                    $cnt = $this->db->table('spk_pemetaan_skor')
                        ->where('id_konfigurasi', $idKonfig)
                        ->where('id_aspek', (int) $aw['id_aspek'])
                        ->where('tingkat_kesulitan', $tingkat)
                        ->where('is_active', 1)
                        ->countAllResults();
                    if ($cnt === 0) {
                        return [
                            'siap'   => false,
                            'alasan' => 'Aturan pemetaan skor anak belum lengkap untuk aspek ' . $aw['nama_aspek'] . ' (tingkat kesulitan: ' . $tingkat . ').',
                        ];
                    }
                }
            }
        }

        return ['siap' => true, 'alasan' => 'OK'];
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function hydrateConfigurationSummary(array $row): array
    {
        $idKonfig = (int) $row['id_konfigurasi'];
        $kriteria = $this->db->table('spk_kriteria')
            ->where('id_konfigurasi', $idKonfig)
            ->orderBy('urutan', 'ASC')
            ->orderBy('id_kriteria', 'ASC')
            ->get()
            ->getResultArray();

        $totalBobot = 0.0;
        foreach ($kriteria as &$kr) {
            $kr['id_kriteria']    = (int) $kr['id_kriteria'];
            $kr['id_konfigurasi'] = (int) $kr['id_konfigurasi'];
            $kr['bobot_persen']   = (float) $kr['bobot_persen'];
            $kr['skala_min']      = (float) $kr['skala_min'];
            $kr['skala_max']      = (float) $kr['skala_max'];
            $kr['urutan']         = (int) $kr['urutan'];
            $kr['is_active']      = (int) $kr['is_active'];
            if ($kr['is_active'] === 1) {
                $totalBobot += $kr['bobot_persen'];
            }
        }
        unset($kr);

        $row['id_konfigurasi']        = $idKonfig;
        if (in_array($row['kode_versi'] ?? '', ['V1-DRAFT-AWAL', 'Versi 1.0 (Standar PAUD)', 'Versi 1.0 (Standar 7 Aspek PAUD)'], true)) {
            $row['kode_versi'] = 'Perhitungan SAW';
            try {
                $this->db->table($this->table)->where('id_konfigurasi', $idKonfig)->update(['kode_versi' => 'Perhitungan SAW']);
                $this->db->table('spk_perhitungan_riwayat')->whereIn('kode_versi_konfigurasi', ['V1-DRAFT-AWAL', 'Versi 1.0 (Standar PAUD)', 'Versi 1.0 (Standar 7 Aspek PAUD)'])->update(['kode_versi_konfigurasi' => 'Perhitungan SAW']);
            } catch (\Throwable $e) {}
        }
        $row['id_periode']            = $row['id_periode'] !== null ? (int) $row['id_periode'] : null;
        $row['is_active']             = (int) $row['is_active'];
        $row['kriteria']              = $kriteria;
        $row['total_bobot_aktif']     = round($totalBobot, 2);
        $row['bobot_valid']           = abs($totalBobot - 100.0) <= 0.01 && count(array_filter($kriteria, static fn ($k) => $k['is_active'] === 1)) > 0;
        $row['terkunci_riwayat']      = $this->isConfigUsedInCalculation($idKonfig);
        $readiness                    = $this->evaluateConfigReadiness($row, false);
        $row['siap_divalidasi']       = $readiness['siap'];
        $row['alasan_belum_siap']     = $readiness['siap'] ? null : $readiness['alasan'];

        return $row;
    }
}

