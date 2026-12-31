<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * KegiatanModel
 *
 * Mengelola master kegiatan pembelajaran (Modul 4) pada tabel `kegiatan`,
 * relasi multi-aspek (`kegiatan_aspek`), serta indikator pengamatan (`kegiatan_indikator`).
 * Guru memiliki otonomi penuh tanpa persetujuan Admin.
 */
class KegiatanModel extends Model
{
    public const TINGKAT_KESULITAN_VALID = ['mudah', 'sedang', 'sulit'];

    protected $table            = 'kegiatan';
    protected $primaryKey       = 'id_kegiatan';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';

    protected $allowedFields = [
        'nama_kegiatan',
        'deskripsi_kegiatan',
        'tujuan_pembelajaran',
        'indikator_dilatih',
        'tingkat_kesulitan',
        'semester_target',
        'alat_bahan',
        'langkah_pelaksanaan',
        'hasil_diharapkan',
        'is_active',
        'created_by_guru',
        'updated_by_guru',
    ];

    /**
     * Mengambil daftar kegiatan pembelajaran beserta relasi aspek dan indikator.
     *
     * @return list<array<string, mixed>>
     */
    public function getAllWithRelations(
        ?int $idAspek = null,
        ?string $tingkatKesulitan = null,
        ?bool $onlyActive = null,
        ?string $search = null,
        ?string $semesterTarget = null
    ): array {
        $builder = $this->db->table($this->table . ' k')
            ->select('k.*, g_crt.nama AS nama_guru_pembuat, g_upd.nama AS nama_guru_pengubah')
            ->join('guru g_crt', 'k.created_by_guru = g_crt.id_guru', 'left')
            ->join('guru g_upd', 'k.updated_by_guru = g_upd.id_guru', 'left');

        if ($onlyActive === true) {
            $builder->where('k.is_active', 1);
        } elseif ($onlyActive === false) {
            $builder->where('k.is_active', 0);
        }

        if ($tingkatKesulitan !== null && in_array(strtolower(trim($tingkatKesulitan)), self::TINGKAT_KESULITAN_VALID, true)) {
            $builder->where('k.tingkat_kesulitan', strtolower(trim($tingkatKesulitan)));
        }

        if ($semesterTarget !== null && trim($semesterTarget) !== '' && $this->db->fieldExists('semester_target', 'kegiatan')) {
            $semNorm = ucfirst(strtolower(trim($semesterTarget)));
            if (in_array($semNorm, ['Ganjil', 'Genap'], true)) {
                $builder->where('k.semester_target', $semNorm);
            }
        }

        if ($search !== null && trim($search) !== '') {
            $q = trim($search);
            $builder->groupStart()
                ->like('k.nama_kegiatan', $q)
                ->orLike('k.deskripsi_kegiatan', $q)
                ->orLike('k.tujuan_pembelajaran', $q)
                ->orLike('k.indikator_dilatih', $q)
                ->groupEnd();
        }

        if ($idAspek !== null && $idAspek > 0) {
            $kegIdsRows = $this->db->table('kegiatan_aspek')
                ->select('id_kegiatan')
                ->where('id_aspek', $idAspek)
                ->get()
                ->getResultArray();
            $kegIds = array_map(static fn (array $r): int => (int) $r['id_kegiatan'], $kegIdsRows);
            if (empty($kegIds)) {
                return [];
            }
            $builder->whereIn('k.id_kegiatan', $kegIds);
        }

        $rows = $builder
            ->orderBy('k.is_active', 'DESC')
            ->orderBy('k.id_kegiatan', 'DESC')
            ->get()
            ->getResultArray();

        return $this->hydrateRelations($rows);
    }

    /**
     * Memindahkan relasi kegiatan_periode secara otomatis saat Admin mengubah kategori
     * semester kegiatan (Ganjil <-> Genap) agar langsung muncul di semester tujuannya.
     */
    private function syncPeriodeOnSemesterChange(int $idKegiatan, string $newSemester): void
    {
        if (! $this->db->tableExists('kegiatan_periode') || ! $this->db->tableExists('periode_penilaian')) {
            return;
        }

        $now          = date('Y-m-d H:i:s');
        $existingRels = $this->db->table('kegiatan_periode kp')
            ->select('kp.id, kp.id_periode, kp.is_active, p.tahun_ajaran, p.semester')
            ->join('periode_penilaian p', 'kp.id_periode = p.id_periode', 'inner')
            ->where('kp.id_kegiatan', $idKegiatan)
            ->get()
            ->getResultArray();

        $movedToAny = false;

        foreach ($existingRels as $rel) {
            $relSem = ucfirst(strtolower(trim((string) ($rel['semester'] ?? ''))));
            if ($relSem === $newSemester) {
                $movedToAny = true;
                continue;
            }

            $oldPeriodeId = (int) $rel['id_periode'];
            $relId        = (int) $rel['id'];
            $tahunAjaran  = (string) ($rel['tahun_ajaran'] ?? '');

            // Cari periode semester tujuan di tahun ajaran yang sama (fallback: periode aktif/terbaru semester tujuan)
            $targetPeriode = null;
            if ($tahunAjaran !== '') {
                $targetPeriode = $this->db->table('periode_penilaian')
                    ->where('tahun_ajaran', $tahunAjaran)
                    ->where('semester', $newSemester)
                    ->orderBy('is_active', 'DESC')
                    ->orderBy('id_periode', 'DESC')
                    ->get()
                    ->getRowArray();
            }
            if (! $targetPeriode) {
                $targetPeriode = $this->db->table('periode_penilaian')
                    ->where('semester', $newSemester)
                    ->orderBy('is_active', 'DESC')
                    ->orderBy('id_periode', 'DESC')
                    ->get()
                    ->getRowArray();
            }

            if ($targetPeriode) {
                $targetPeriodeId = (int) $targetPeriode['id_periode'];
                $alreadyInTarget = $this->db->table('kegiatan_periode')
                    ->where('id_kegiatan', $idKegiatan)
                    ->where('id_periode', $targetPeriodeId)
                    ->get()
                    ->getRowArray();

                if ($alreadyInTarget) {
                    $this->db->table('kegiatan_periode')
                        ->where('id', (int) $alreadyInTarget['id'])
                        ->update([
                            'is_active'  => (int) ($rel['is_active'] ?? 1),
                            'updated_at' => $now,
                        ]);
                } else {
                    $this->db->table('kegiatan_periode')->insert([
                        'id_kegiatan'      => $idKegiatan,
                        'id_periode'       => $targetPeriodeId,
                        'is_active'        => (int) ($rel['is_active'] ?? 1),
                        'catatan_semester' => 'Dipindahkan otomatis ke Semester ' . $newSemester,
                        'created_by_guru'  => null,
                        'created_at'       => $now,
                        'updated_at'       => $now,
                    ]);
                }
                $movedToAny = true;
            }

            // Bersihkan atau nonaktifkan relasi lama pada semester sebelumnya secara aman
            $usedInOldPeriod = 0;
            if ($this->db->tableExists('spk_rekomendasi_detail') && $this->db->tableExists('spk_perhitungan')) {
                $usedInOldPeriod = (int) $this->db->table('spk_rekomendasi_detail d')
                    ->join('spk_perhitungan h', 'd.id_perhitungan = h.id_perhitungan', 'inner')
                    ->where('d.id_kegiatan', $idKegiatan)
                    ->where('h.id_periode', $oldPeriodeId)
                    ->countAllResults();
            }

            if ($usedInOldPeriod > 0) {
                $this->db->table('kegiatan_periode')
                    ->where('id', $relId)
                    ->update(['is_active' => 0, 'updated_at' => $now]);
            } else {
                $this->db->table('kegiatan_periode')->where('id', $relId)->delete();
            }
        }

        // Jika sebelumnya belum punya relasi periode sama sekali, pasangkan ke periode aktif/terbaru semester tujuan
        if (! $movedToAny) {
            $fallbackPeriode = $this->db->table('periode_penilaian')
                ->where('semester', $newSemester)
                ->orderBy('is_active', 'DESC')
                ->orderBy('id_periode', 'DESC')
                ->get()
                ->getRowArray();

            if ($fallbackPeriode) {
                $this->db->table('kegiatan_periode')->insert([
                    'id_kegiatan'      => $idKegiatan,
                    'id_periode'       => (int) $fallbackPeriode['id_periode'],
                    'is_active'        => 1,
                    'catatan_semester' => 'Dipasangkan otomatis ke Semester ' . $newSemester,
                    'created_by_guru'  => null,
                    'created_at'       => $now,
                    'updated_at'       => $now,
                ]);
            }
        }
    }

    /**
     * Mengambil detail satu kegiatan beserta relasi aspek, indikator, dan status penggunaan.
     *
     * @return ?array<string, mixed>
     */
    public function getDetailWithRelations(int $idKegiatan): ?array
    {
        $row = $this->db->table($this->table . ' k')
            ->select('k.*, g_crt.nama AS nama_guru_pembuat, g_upd.nama AS nama_guru_pengubah')
            ->join('guru g_crt', 'k.created_by_guru = g_crt.id_guru', 'left')
            ->join('guru g_upd', 'k.updated_by_guru = g_upd.id_guru', 'left')
            ->where('k.id_kegiatan', $idKegiatan)
            ->get()
            ->getRowArray();

        if (! $row) {
            return null;
        }

        return $this->hydrateRelations([$row])[0] ?? null;
    }

    /**
     * Admin membuat kegiatan pembelajaran master baru.
     *
     * @return array{success: bool, code?: int, message: string, id_kegiatan?: int, data?: array<string, mixed>}
     */
    public function createByAdmin(int $idAdmin, array $payload): array
    {
        $validated = $this->validatePayload($payload, false);
        if (! $validated['success']) {
            return $validated;
        }

        $fields = $validated['fields'];
        $fields['created_by_guru'] = null;
        $fields['updated_by_guru'] = null;

        $this->db->transBegin();
        try {
            $insertId = $this->insert($fields, true);
            if (! $insertId) {
                $this->db->transRollback();

                return ['success' => false, 'code' => 500, 'message' => 'Gagal menyimpan kegiatan pembelajaran baru.'];
            }

            $idKegiatan = (int) $insertId;
            $this->syncAspekRelations($idKegiatan, $validated['aspek_links']);
            $this->syncIndikatorRelations($idKegiatan, $validated['indikator_ids']);

            if ($this->db->transStatus() === false) {
                $this->db->transRollback();

                return ['success' => false, 'code' => 500, 'message' => 'Terjadi kesalahan transaksi saat menyimpan kegiatan.'];
            }

            $this->db->transCommit();

            return [
                'success'     => true,
                'code'        => 201,
                'message'     => 'Kegiatan pembelajaran berhasil ditambahkan oleh Admin.',
                'id_kegiatan' => $idKegiatan,
                'data'        => $this->getDetailWithRelations($idKegiatan) ?? [],
            ];
        } catch (\Throwable $e) {
            $this->db->transRollback();

            return ['success' => false, 'code' => 500, 'message' => 'Gagal menyimpan kegiatan: ' . $e->getMessage()];
        }
    }

    /**
     * Admin memperbarui data dan relasi kegiatan pembelajaran master.
     *
     * @return array{success: bool, code?: int, message: string, data?: array<string, mixed>}
     */
    public function updateByAdmin(int $idKegiatan, int $idAdmin, array $payload): array
    {
        $existing = $this->find($idKegiatan);
        if (! $existing) {
            return ['success' => false, 'code' => 404, 'message' => 'Kegiatan pembelajaran tidak ditemukan.'];
        }

        $existingDetail = $this->getDetailWithRelations($idKegiatan) ?? [];
        $merged         = array_merge($existing, $payload);
        if (! array_key_exists('aspek_ids', $payload) && ! array_key_exists('aspek_items', $payload)) {
            $merged['aspek_items'] = array_map(
                static fn (array $a): array => [
                    'id_aspek'        => (int) $a['id_aspek'],
                    'bobot_relevansi' => (float) ($a['bobot_relevansi'] ?? 1.00),
                ],
                $existingDetail['aspek_terkait'] ?? []
            );
        }
        if (! array_key_exists('indikator_ids', $payload)) {
            $merged['indikator_ids'] = array_map(
                static fn (array $i): int => (int) $i['id_indikator'],
                $existingDetail['indikator_terkait'] ?? []
            );
        }

        $validated = $this->validatePayload($merged, true);
        if (! $validated['success']) {
            return $validated;
        }

        $fields = $validated['fields'];
        $fields['updated_by_guru'] = null;
        $oldSemester = ucfirst(strtolower(trim((string) ($existing['semester_target'] ?? 'Ganjil'))));
        $newSemester = ucfirst(strtolower(trim((string) ($fields['semester_target'] ?? $oldSemester))));

        $this->db->transBegin();
        try {
            $this->update($idKegiatan, $fields);
            if (array_key_exists('aspek_ids', $payload) || array_key_exists('aspek_items', $payload)) {
                $this->syncAspekRelations($idKegiatan, $validated['aspek_links']);
            }
            if (array_key_exists('indikator_ids', $payload)) {
                $this->syncIndikatorRelations($idKegiatan, $validated['indikator_ids']);
            }
            if (
                $this->db->fieldExists('semester_target', $this->table)
                && in_array($newSemester, ['Ganjil', 'Genap'], true)
                && $newSemester !== $oldSemester
            ) {
                $this->syncPeriodeOnSemesterChange($idKegiatan, $newSemester);
            }

            if ($this->db->transStatus() === false) {
                $this->db->transRollback();

                return ['success' => false, 'code' => 500, 'message' => 'Terjadi kesalahan transaksi saat memperbarui kegiatan.'];
            }

            $this->db->transCommit();

            return [
                'success' => true,
                'code'    => 200,
                'message' => 'Kegiatan pembelajaran berhasil diperbarui oleh Admin.',
                'data'    => $this->getDetailWithRelations($idKegiatan) ?? [],
            ];
        } catch (\Throwable $e) {
            $this->db->transRollback();

            return ['success' => false, 'code' => 500, 'message' => 'Gagal memperbarui kegiatan: ' . $e->getMessage()];
        }
    }

    /**
     * Admin mengaktifkan / menonaktifkan kegiatan pembelajaran master.
     *
     * @return array{success: bool, code?: int, message: string, data?: array<string, mixed>}
     */
    public function toggleActiveByAdmin(int $idKegiatan, int $idAdmin, bool $active): array
    {
        $existing = $this->find($idKegiatan);
        if (! $existing) {
            return ['success' => false, 'code' => 404, 'message' => 'Kegiatan pembelajaran tidak ditemukan.'];
        }

        $this->update($idKegiatan, [
            'is_active' => $active ? 1 : 0,
        ]);

        return [
            'success' => true,
            'code'    => 200,
            'message' => $active ? 'Kegiatan pembelajaran diaktifkan.' : 'Kegiatan pembelajaran dinonaktifkan.',
            'data'    => $this->getDetailWithRelations($idKegiatan) ?? [],
        ];
    }

    /**
     * Guru membuat kegiatan pembelajaran baru langsung aktif tanpa persetujuan Admin.
     *
     * @return array{success: bool, code?: int, message: string, id_kegiatan?: int, data?: array<string, mixed>}
     */
    public function createByGuru(int $idGuru, array $payload): array
    {
        $guruExists = $this->db->table('guru')->where('id_guru', $idGuru)->countAllResults();
        if ($guruExists === 0) {
            return ['success' => false, 'code' => 404, 'message' => 'Akun Guru tidak ditemukan.'];
        }

        $validated = $this->validatePayload($payload, false);
        if (! $validated['success']) {
            return $validated;
        }

        $fields                    = $validated['fields'];
        $fields['created_by_guru'] = $idGuru;
        $fields['updated_by_guru'] = $idGuru;

        $this->db->transBegin();
        try {
            $insertId = $this->insert($fields, true);
            if (! $insertId) {
                $this->db->transRollback();

                return ['success' => false, 'code' => 500, 'message' => 'Gagal menyimpan kegiatan pembelajaran baru.'];
            }

            $idKegiatan = (int) $insertId;
            $this->syncAspekRelations($idKegiatan, $validated['aspek_links']);
            $this->syncIndikatorRelations($idKegiatan, $validated['indikator_ids']);

            if ($this->db->transStatus() === false) {
                $this->db->transRollback();

                return ['success' => false, 'code' => 500, 'message' => 'Terjadi kesalahan transaksi saat menyimpan kegiatan.'];
            }

            $this->db->transCommit();

            return [
                'success'     => true,
                'code'        => 201,
                'message'     => 'Kegiatan pembelajaran berhasil ditambahkan.',
                'id_kegiatan' => $idKegiatan,
                'data'        => $this->getDetailWithRelations($idKegiatan) ?? [],
            ];
        } catch (\Throwable $e) {
            $this->db->transRollback();

            return ['success' => false, 'code' => 500, 'message' => 'Gagal menyimpan kegiatan: ' . $e->getMessage()];
        }
    }

    /**
     * Guru memperbarui data dan relasi kegiatan pembelajaran.
     *
     * @return array{success: bool, code?: int, message: string, data?: array<string, mixed>}
     */
    public function updateByGuru(int $idKegiatan, int $idGuru, array $payload): array
    {
        $existing = $this->find($idKegiatan);
        if (! $existing) {
            return ['success' => false, 'code' => 404, 'message' => 'Kegiatan pembelajaran tidak ditemukan.'];
        }

        $guruExists = $this->db->table('guru')->where('id_guru', $idGuru)->countAllResults();
        if ($guruExists === 0) {
            return ['success' => false, 'code' => 404, 'message' => 'Akun Guru tidak ditemukan.'];
        }

        // Ambil relasi lama jika payload tidak mengirim aspek/indikator baru
        $existingDetail = $this->getDetailWithRelations($idKegiatan) ?? [];
        $merged         = array_merge($existing, $payload);
        if (! array_key_exists('aspek_ids', $payload) && ! array_key_exists('aspek_items', $payload)) {
            $merged['aspek_items'] = array_map(
                static fn (array $a): array => [
                    'id_aspek'        => (int) $a['id_aspek'],
                    'bobot_relevansi' => (float) ($a['bobot_relevansi'] ?? 1.00),
                ],
                $existingDetail['aspek'] ?? []
            );
        }
        if (! array_key_exists('indikator_ids', $payload)) {
            $merged['indikator_ids'] = $existingDetail['indikator_ids'] ?? [];
        }

        $validated = $this->validatePayload($merged, true);
        if (! $validated['success']) {
            return $validated;
        }

        $fields                    = $validated['fields'];
        $fields['updated_by_guru'] = $idGuru;

        $this->db->transBegin();
        try {
            $this->update($idKegiatan, $fields);

            if (array_key_exists('aspek_ids', $payload) || array_key_exists('aspek_items', $payload)) {
                $this->syncAspekRelations($idKegiatan, $validated['aspek_links']);
            }
            if (array_key_exists('indikator_ids', $payload) || array_key_exists('aspek_ids', $payload) || array_key_exists('aspek_items', $payload)) {
                $this->syncIndikatorRelations($idKegiatan, $validated['indikator_ids']);
            }

            if ($this->db->transStatus() === false) {
                $this->db->transRollback();

                return ['success' => false, 'code' => 500, 'message' => 'Gagal memperbarui kegiatan pembelajaran.'];
            }

            $this->db->transCommit();

            return [
                'success' => true,
                'code'    => 200,
                'message' => 'Kegiatan pembelajaran berhasil diperbarui.',
                'data'    => $this->getDetailWithRelations($idKegiatan) ?? [],
            ];
        } catch (\Throwable $e) {
            $this->db->transRollback();

            return ['success' => false, 'code' => 500, 'message' => 'Gagal memperbarui kegiatan: ' . $e->getMessage()];
        }
    }

    /**
     * Guru mengaktifkan / menonaktifkan kegiatan pembelajaran.
     *
     * @return array{success: bool, code?: int, message: string, data?: array<string, mixed>}
     */
    public function toggleActiveByGuru(int $idKegiatan, int $idGuru, bool $active): array
    {
        $existing = $this->find($idKegiatan);
        if (! $existing) {
            return ['success' => false, 'code' => 404, 'message' => 'Kegiatan pembelajaran tidak ditemukan.'];
        }

        $this->update($idKegiatan, [
            'is_active'       => $active ? 1 : 0,
            'updated_by_guru' => $idGuru,
        ]);

        return [
            'success' => true,
            'code'    => 200,
            'message' => $active ? 'Kegiatan pembelajaran diaktifkan.' : 'Kegiatan pembelajaran dinonaktifkan.',
            'data'    => $this->getDetailWithRelations($idKegiatan) ?? [],
        ];
    }

    /**
     * Hapus kegiatan secara aman; ditolak (409) bila sudah dipakai di tabel rekomendasi SPK / jadwal.
     *
     * @return array{success: bool, code?: int, message: string}
     */
    public function deleteSafeByGuru(int $idKegiatan): array
    {
        $existing = $this->find($idKegiatan);
        if (! $existing) {
            return ['success' => false, 'code' => 404, 'message' => 'Kegiatan pembelajaran tidak ditemukan.'];
        }

        $reasons = $this->getUsageReasons($idKegiatan);
        if (! empty($reasons)) {
            return [
                'success' => false,
                'code'    => 409,
                'message' => 'Kegiatan tidak dapat dihapus karena masih direferensikan (' . implode(', ', $reasons) . '). Nonaktifkan kegiatan jika tidak ingin dipakai lagi.',
            ];
        }

        $this->db->transBegin();
        try {
            $this->db->table('kegiatan_indikator')->where('id_kegiatan', $idKegiatan)->delete();
            $this->db->table('kegiatan_aspek')->where('id_kegiatan', $idKegiatan)->delete();
            $this->delete($idKegiatan);

            if ($this->db->transStatus() === false) {
                $this->db->transRollback();

                return ['success' => false, 'code' => 500, 'message' => 'Gagal menghapus kegiatan pembelajaran.'];
            }

            $this->db->transCommit();

            return [
                'success' => true,
                'code'    => 200,
                'message' => 'Kegiatan pembelajaran berhasil dihapus.',
            ];
        } catch (\Throwable $e) {
            $this->db->transRollback();

            return ['success' => false, 'code' => 409, 'message' => 'Kegiatan tidak dapat dihapus karena masih digunakan pada relasi lain.'];
        }
    }

    /**
     * Daftar alternatif kegiatan aktif terstruktur yang siap dikonsumsi Modul 5 (SAW).
     *
     * @return list<array<string, mixed>>
     */
    public function getSpkAlternatives(?int $idAspek = null): array
    {
        $items = $this->getAllWithRelations($idAspek, null, true, null);

        return array_values(array_map(static function (array $item): array {
            return [
                'id_kegiatan'         => (int) $item['id_kegiatan'],
                'nama_kegiatan'       => (string) $item['nama_kegiatan'],
                'tingkat_kesulitan'   => (string) $item['tingkat_kesulitan'],
                'tujuan_pembelajaran' => $item['tujuan_pembelajaran'],
                'aspek_terhubung'     => array_map(static fn (array $a): array => [
                    'id_aspek'        => (int) $a['id_aspek'],
                    'kode_aspek'      => (string) $a['kode_aspek'],
                    'nama_aspek'      => (string) $a['nama_aspek'],
                    'bobot_relevansi' => (float) $a['bobot_relevansi'],
                ], $item['aspek']),
                'indikator_terhubung' => $item['indikator'],
            ];
        }, $items));
    }

    /**
     * Mengambil rekomendasi kegiatan untuk anak dari tabel Modul 5 secara non-destruktif.
     * Memfilter snapshot terbaru (`sp.is_latest = 1`) saat memakai tabel `spk_rekomendasi_detail`.
     *
     * @param list<int> $anakIds
     * @return array{found_table: ?string, rows: list<array<string, mixed>>}
     */
    private function querySpkRecommendations(array $anakIds, ?int $idPeriode = null, bool $includeDetailCols = false): array
    {
        $candidates = ['rekomendasi_kegiatan', 'spk_rekomendasi_detail', 'spk_rekomendasi', 'spk_hasil'];
        $foundTable = null;
        foreach ($candidates as $tableName) {
            if ($this->db->tableExists($tableName)) {
                $foundTable = $tableName;
                break;
            }
        }

        if ($foundTable === null || empty($anakIds)) {
            return [
                'found_table' => $foundTable,
                'rows'        => [],
            ];
        }

        $builder = $this->db->table($foundTable . ' r');

        if ($foundTable === 'spk_rekomendasi_detail' && $this->db->tableExists('spk_perhitungan')) {
            $select = $includeDetailCols
                ? 'r.*, sp.id_anak, sp.id_periode, sp.status_perhitungan, sp.ringkasan_catatan AS catatan_perhitungan, sp.created_at AS tanggal_perhitungan, a.kode_aspek, a.nama_aspek, a.urutan, k.nama_kegiatan, k.deskripsi_kegiatan, k.tingkat_kesulitan, k.alat_bahan, k.langkah_pelaksanaan, k.hasil_diharapkan'
                : 'r.*, sp.id_anak, sp.id_periode, sp.status_perhitungan, a.kode_aspek, a.nama_aspek, a.urutan, k.nama_kegiatan, k.tingkat_kesulitan';

            $builder->select($select)
                ->join('spk_perhitungan sp', 'sp.id_perhitungan = r.id_perhitungan', 'inner')
                ->join('ref_aspek_perkembangan a', 'a.id_aspek = r.id_aspek', 'left')
                ->join('kegiatan k', 'r.id_kegiatan = k.id_kegiatan', 'left')
                ->where('sp.is_latest', 1)
                ->whereIn('sp.id_anak', $anakIds);

            if ($idPeriode !== null && $idPeriode > 0) {
                $builder->where('sp.id_periode', $idPeriode);
            }

            $rows = $builder
                ->orderBy('sp.id_anak', 'ASC')
                ->orderBy('a.urutan', 'ASC')
                ->orderBy('r.id_rekomendasi', 'ASC')
                ->get()
                ->getResultArray();

            return [
                'found_table' => $foundTable,
                'rows'        => $rows,
            ];
        }

        if ($this->db->fieldExists('id_anak', $foundTable)) {
            $builder->whereIn('r.id_anak', $anakIds);
        }
        if ($idPeriode !== null && $idPeriode > 0 && $this->db->fieldExists('id_periode', $foundTable)) {
            $builder->where('r.id_periode', $idPeriode);
        }
        if ($this->db->fieldExists('id_kegiatan', $foundTable)) {
            $select = $includeDetailCols
                ? 'r.*, k.nama_kegiatan, k.deskripsi_kegiatan, k.tingkat_kesulitan, k.alat_bahan, k.langkah_pelaksanaan, k.hasil_diharapkan'
                : 'r.*, k.nama_kegiatan, k.tingkat_kesulitan';
            $builder->select($select)
                ->join('kegiatan k', 'r.id_kegiatan = k.id_kegiatan', 'left');
        }

        return [
            'found_table' => $foundTable,
            'rows'        => $builder->get()->getResultArray(),
        ];
    }

    /**
     * Mengambil status rekomendasi kegiatan tersimpan jika tabel Modul 5 sudah tersedia.
     * Tidak melakukan perhitungan SAW (kewenangan Modul 5).
     *
     * @return array<string, mixed>
     */
    public function getRecommendationReadOnlyForAnak(int $idAnak, ?int $idPeriode = null): array
    {
        $query = $this->querySpkRecommendations([$idAnak], $idPeriode, true);
        if ($query['found_table'] === null) {
            return [
                'modul5_tersedia'    => false,
                'sumber_tabel'       => null,
                'daftar_rekomendasi' => [],
                'pesan'              => 'Data penilaian dan katalog kegiatan aktif sudah siap. Hasil rekomendasi peringkat SAW akan muncul otomatis setelah Modul 5 diaktifkan.',
            ];
        }

        return [
            'modul5_tersedia'    => true,
            'sumber_tabel'       => $query['found_table'],
            'daftar_rekomendasi' => $query['rows'],
            'pesan'              => null,
        ];
    }

    /**
     * Mengambil ringkasan rekomendasi kegiatan per kelas untuk tampilan Guru jika tabel Modul 5 tersedia.
     *
     * @param list<int> $anakIds
     * @return array<string, mixed>
     */
    public function getRecommendationReadOnlyForKelas(array $anakIds, ?int $idPeriode = null): array
    {
        $query = $this->querySpkRecommendations($anakIds, $idPeriode, false);
        if ($query['found_table'] === null || empty($anakIds)) {
            return [
                'modul5_tersedia'       => $query['found_table'] !== null,
                'sumber_tabel'          => $query['found_table'],
                'riwayat_rekomendasi'   => [],
                'ringkasan_per_kegiatan' => [],
            ];
        }

        $rows = $query['rows'];
        $summaryByKegiatan = [];
        foreach ($rows as $row) {
            $kid = (int) ($row['id_kegiatan'] ?? 0);
            if ($kid <= 0) {
                continue;
            }
            if (! isset($summaryByKegiatan[$kid])) {
                $summaryByKegiatan[$kid] = [
                    'id_kegiatan'   => $kid,
                    'nama_kegiatan' => (string) ($row['nama_kegiatan'] ?? ''),
                    'jumlah_anak'   => 0,
                ];
            }
            $summaryByKegiatan[$kid]['jumlah_anak']++;
        }

        return [
            'modul5_tersedia'        => true,
            'sumber_tabel'           => $query['found_table'],
            'riwayat_rekomendasi'    => $rows,
            'ringkasan_per_kegiatan' => array_values($summaryByKegiatan),
        ];
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return list<array<string, mixed>>
     */
    private function hydrateRelations(array $rows): array
    {
        if (empty($rows)) {
            return [];
        }

        $kegIds = array_map(static fn (array $r): int => (int) $r['id_kegiatan'], $rows);

        $aspekRows = $this->db->table('kegiatan_aspek ka')
            ->select('ka.id_kegiatan, ka.id_aspek, ka.bobot_relevansi, a.kode_aspek, a.nama_aspek, a.urutan')
            ->join('ref_aspek_perkembangan a', 'ka.id_aspek = a.id_aspek', 'inner')
            ->whereIn('ka.id_kegiatan', $kegIds)
            ->orderBy('a.urutan', 'ASC')
            ->orderBy('ka.id', 'ASC')
            ->get()
            ->getResultArray();

        $aspekByKeg = [];
        foreach ($aspekRows as $ar) {
            $kid                  = (int) $ar['id_kegiatan'];
            $aspekByKeg[$kid][]   = [
                'id_aspek'        => (int) $ar['id_aspek'],
                'kode_aspek'      => (string) $ar['kode_aspek'],
                'nama_aspek'      => (string) $ar['nama_aspek'],
                'urutan'          => (int) $ar['urutan'],
                'bobot_relevansi' => (float) $ar['bobot_relevansi'],
            ];
        }

        $indRows = $this->db->table('kegiatan_indikator ki')
            ->select('ki.id_kegiatan, ki.id_indikator, i.id_aspek, i.nama_indikator, i.is_active, a.kode_aspek, a.nama_aspek')
            ->join('indikator_perkembangan i', 'ki.id_indikator = i.id_indikator', 'inner')
            ->join('ref_aspek_perkembangan a', 'i.id_aspek = a.id_aspek', 'inner')
            ->whereIn('ki.id_kegiatan', $kegIds)
            ->orderBy('a.urutan', 'ASC')
            ->orderBy('i.urutan', 'ASC')
            ->get()
            ->getResultArray();

        $indByKeg = [];
        foreach ($indRows as $ir) {
            $kid                = (int) $ir['id_kegiatan'];
            $indByKeg[$kid][]   = [
                'id_indikator'   => (int) $ir['id_indikator'],
                'id_aspek'       => (int) $ir['id_aspek'],
                'kode_aspek'     => (string) $ir['kode_aspek'],
                'nama_aspek'     => (string) $ir['nama_aspek'],
                'nama_indikator' => (string) $ir['nama_indikator'],
                'is_active'      => (int) $ir['is_active'],
            ];
        }

        foreach ($rows as &$row) {
            $kid                   = (int) $row['id_kegiatan'];
            $aspekList             = $aspekByKeg[$kid] ?? [];
            $indList               = $indByKeg[$kid] ?? [];
            $usageReasons          = $this->getUsageReasons($kid);

            $row['id_kegiatan']     = $kid;
            $row['is_active']       = (int) ($row['is_active'] ?? 1);
            $row['aspek']           = $aspekList;
            $row['aspek_terkait']   = $aspekList;
            $row['aspek_ids']       = array_map(static fn (array $a): int => (int) $a['id_aspek'], $aspekList);
            $row['indikator']       = $indList;
            $row['indikator_ids']   = array_map(static fn (array $i): int => (int) $i['id_indikator'], $indList);
            $row['bisa_dihapus']    = empty($usageReasons);
            $row['alasan_terpakai'] = $usageReasons;
        }
        unset($row);

        return $rows;
    }

    /**
     * @return array{
     *   success: bool,
     *   code?: int,
     *   message: string,
     *   fields?: array<string, mixed>,
     *   aspek_links?: list<array{id_aspek: int, bobot_relevansi: float}>,
     *   indikator_ids?: list<int>
     * }
     */
    private function validatePayload(array $payload, bool $isUpdate): array
    {
        $nama = trim((string) ($payload['nama_kegiatan'] ?? ''));
        if ($nama === '') {
            return ['success' => false, 'code' => 422, 'message' => 'Nama kegiatan pembelajaran wajib diisi.'];
        }
        if (mb_strlen($nama) > 255) {
            return ['success' => false, 'code' => 422, 'message' => 'Nama kegiatan maksimal 255 karakter.'];
        }

        $tingkat = strtolower(trim((string) ($payload['tingkat_kesulitan'] ?? ($isUpdate ? '' : 'sedang'))));
        if (! in_array($tingkat, self::TINGKAT_KESULITAN_VALID, true)) {
            return ['success' => false, 'code' => 422, 'message' => 'Tingkat kesulitan harus bernilai mudah, sedang, atau sulit.'];
        }

        // Parse aspek links (`aspek_items` atau `aspek_ids` / `id_aspek`)
        $aspekMap = [];
        if (isset($payload['aspek_items']) && is_array($payload['aspek_items'])) {
            foreach ($payload['aspek_items'] as $item) {
                if (is_array($item) && isset($item['id_aspek']) && is_numeric($item['id_aspek'])) {
                    $aid   = (int) $item['id_aspek'];
                    $bobot = isset($item['bobot_relevansi']) && is_numeric($item['bobot_relevansi'])
                        ? max(0.01, min(99.99, (float) $item['bobot_relevansi']))
                        : 1.00;
                    if ($aid > 0) {
                        $aspekMap[$aid] = ['id_aspek' => $aid, 'bobot_relevansi' => $bobot];
                    }
                }
            }
        } elseif (isset($payload['aspek_ids']) && is_array($payload['aspek_ids'])) {
            foreach ($payload['aspek_ids'] as $aidRaw) {
                if (is_numeric($aidRaw) && (int) $aidRaw > 0) {
                    $aid            = (int) $aidRaw;
                    $aspekMap[$aid] = ['id_aspek' => $aid, 'bobot_relevansi' => 1.00];
                }
            }
        } elseif (isset($payload['id_aspek']) && is_numeric($payload['id_aspek']) && (int) $payload['id_aspek'] > 0) {
            $aid            = (int) $payload['id_aspek'];
            $aspekMap[$aid] = ['id_aspek' => $aid, 'bobot_relevansi' => 1.00];
        }

        if (empty($aspekMap)) {
            return ['success' => false, 'code' => 422, 'message' => 'Minimal 1 aspek perkembangan wajib dipilih untuk kegiatan pembelajaran.'];
        }

        $selectedAspekIds = array_keys($aspekMap);
        $validAspekRows   = $this->db->table('ref_aspek_perkembangan')
            ->select('id_aspek')
            ->where('is_active', 1)
            ->whereIn('id_aspek', $selectedAspekIds)
            ->get()
            ->getResultArray();

        if (count($validAspekRows) !== count($selectedAspekIds)) {
            return ['success' => false, 'code' => 422, 'message' => 'Sebagian aspek perkembangan tidak ditemukan atau sedang nonaktif.'];
        }

        // Parse & validate optional indikator_ids
        $rawIndIds    = $payload['indikator_ids'] ?? [];
        $indikatorMap = [];
        if ($rawIndIds !== null && ! is_array($rawIndIds)) {
            return ['success' => false, 'code' => 422, 'message' => 'Format daftar indikator tidak valid.'];
        }
        foreach ((array) $rawIndIds as $indRaw) {
            if (! is_numeric($indRaw) || (int) $indRaw <= 0) {
                return ['success' => false, 'code' => 422, 'message' => 'Terdapat ID indikator kegiatan yang tidak valid.'];
            }
            $indId                = (int) $indRaw;
            $indikatorMap[$indId] = $indId;
        }
        $selectedIndIds = array_values($indikatorMap);

        if (! empty($selectedIndIds)) {
            $validIndRows = $this->db->table('indikator_perkembangan')
                ->select('id_indikator, id_aspek')
                ->where('status_persetujuan !=', 'ditolak')
                ->where('is_active', 1)
                ->whereIn('id_indikator', $selectedIndIds)
                ->get()
                ->getResultArray();

            if (count($validIndRows) !== count($selectedIndIds)) {
                return ['success' => false, 'code' => 422, 'message' => 'Sebagian indikator kegiatan tidak ditemukan atau sedang nonaktif.'];
            }

            foreach ($validIndRows as $vir) {
                if (! in_array((int) $vir['id_aspek'], $selectedAspekIds, true)) {
                    return [
                        'success' => false,
                        'code'    => 422,
                        'message' => 'Indikator #' . $vir['id_indikator'] . ' tidak sesuai dengan aspek perkembangan yang dipilih pada kegiatan ini.',
                    ];
                }
            }
        }

        $normalizeNullableText = static function (mixed $val): ?string {
            if ($val === null) {
                return null;
            }
            $trimmed = trim((string) $val);

            return $trimmed === '' ? null : $trimmed;
        };

        $fields = [
            'nama_kegiatan'       => $nama,
            'deskripsi_kegiatan'  => $normalizeNullableText($payload['deskripsi_kegiatan'] ?? null),
            'tujuan_pembelajaran' => $normalizeNullableText($payload['tujuan_pembelajaran'] ?? null),
            'indikator_dilatih'   => $normalizeNullableText($payload['indikator_dilatih'] ?? null),
            'tingkat_kesulitan'   => $tingkat,
            'alat_bahan'          => $normalizeNullableText($payload['alat_bahan'] ?? null),
            'langkah_pelaksanaan' => $normalizeNullableText($payload['langkah_pelaksanaan'] ?? null),
            'hasil_diharapkan'    => $normalizeNullableText($payload['hasil_diharapkan'] ?? null),
            'is_active'           => array_key_exists('is_active', $payload) ? ((int) $payload['is_active'] ? 1 : 0) : 1,
        ];
        if ($this->db->fieldExists('semester_target', 'kegiatan')) {
            $semRaw = ucfirst(strtolower(trim((string) ($payload['semester_target'] ?? 'Ganjil'))));
            $fields['semester_target'] = in_array($semRaw, ['Ganjil', 'Genap'], true) ? $semRaw : 'Ganjil';
        }

        return [
            'success'       => true,
            'message'       => 'OK',
            'fields'        => $fields,
            'aspek_links'   => array_values($aspekMap),
            'indikator_ids' => $selectedIndIds,
        ];
    }

    /**
     * @param list<array{id_aspek: int, bobot_relevansi: float}> $links
     */
    private function syncAspekRelations(int $idKegiatan, array $links): void
    {
        $this->db->table('kegiatan_aspek')->where('id_kegiatan', $idKegiatan)->delete();
        $now = date('Y-m-d H:i:s');
        foreach ($links as $link) {
            $this->db->table('kegiatan_aspek')->insert([
                'id_kegiatan'     => $idKegiatan,
                'id_aspek'        => (int) $link['id_aspek'],
                'bobot_relevansi' => (float) $link['bobot_relevansi'],
                'created_at'      => $now,
            ]);
        }
    }

    /**
     * @param list<int> $indikatorIds
     */
    private function syncIndikatorRelations(int $idKegiatan, array $indikatorIds): void
    {
        $this->db->table('kegiatan_indikator')->where('id_kegiatan', $idKegiatan)->delete();
        $now = date('Y-m-d H:i:s');
        foreach ($indikatorIds as $indId) {
            $this->db->table('kegiatan_indikator')->insert([
                'id_kegiatan'  => $idKegiatan,
                'id_indikator' => (int) $indId,
                'created_at'   => $now,
            ]);
        }
    }

    /**
     * Memeriksa referensi eksternal (tabel rekomendasi SPK / jadwal Modul 5+ jika ada).
     *
     * @return list<string>
     */
    private function getUsageReasons(int $idKegiatan): array
    {
        $reasons = [];
        $tables  = [
            'rekomendasi_kegiatan'   => 'riwayat rekomendasi SPK',
            'spk_rekomendasi'        => 'hasil rekomendasi SPK',
            'spk_rekomendasi_detail' => 'detail rekomendasi SPK',
            'spk_hasil'              => 'hasil perhitungan SPK',
            'jadwal'                 => 'jadwal kegiatan',
        ];

        foreach ($tables as $tableName => $label) {
            if (! $this->db->tableExists($tableName) || ! $this->db->fieldExists('id_kegiatan', $tableName)) {
                continue;
            }
            $count = $this->db->table($tableName)
                ->where('id_kegiatan', $idKegiatan)
                ->countAllResults();
            if ($count > 0) {
                $reasons[] = $label;
            }
        }

        return $reasons;
    }
}

