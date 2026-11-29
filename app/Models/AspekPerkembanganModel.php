<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * AspekPerkembanganModel
 *
 * Mengelola master 7 aspek perkembangan wajib pada tabel `ref_aspek_perkembangan`,
 * pedoman & rubrik penilaian yang dikelola langsung oleh Guru, serta perlindungan aspek wajib
 * agar ketujuh aspek inti selalu tersedia untuk penilaian.
 */
class AspekPerkembanganModel extends Model
{
    public const KODE_ASPEK_WAJIB = [
        'kognitif',
        'motorik_halus',
        'motorik_kasar',
        'bahasa',
        'sosial_emosional',
        'seni',
        'keagamaan_moral',
    ];

    protected $table            = 'ref_aspek_perkembangan';
    protected $primaryKey       = 'id_aspek';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';

    protected $allowedFields = [
        'kode_aspek',
        'nama_aspek',
        'deskripsi',
        'pedoman_penilaian',
        'rubrik_json',
        'status_validasi',
        'catatan_validasi',
        'divalidasi_oleh_admin',
        'divalidasi_pada',
        'usulan_rubrik_catatan',
        'usulan_rubrik_oleh_guru',
        'usulan_rubrik_pada',
        'updated_by_guru',
        'urutan',
        'is_wajib',
        'is_active',
    ];

    protected $beforeUpdate = ['guardMandatoryAspectUpdate'];
    protected $beforeDelete = ['guardMandatoryAspectDelete'];

    /**
     * Cegah penonaktifan, pencabutan flag wajib, atau pengubahan kode pada aspek wajib.
     */
    protected function guardMandatoryAspectUpdate(array $eventData): array
    {
        $ids  = $eventData['id'] ?? [];
        $data = $eventData['data'] ?? [];
        if (empty($ids) || ! is_array($ids)) {
            return $eventData;
        }

        $rows = $this->db->table($this->table)
            ->select('id_aspek, kode_aspek, is_wajib')
            ->whereIn($this->primaryKey, $ids)
            ->get()
            ->getResultArray();

        foreach ($rows as $row) {
            if ((int) ($row['is_wajib'] ?? 0) !== 1) {
                continue;
            }
            if (array_key_exists('is_active', $data) && (int) $data['is_active'] !== 1) {
                throw new \RuntimeException('Aspek perkembangan wajib tidak dapat dinonaktifkan karena seluruh 7 aspek harus selalu tersedia untuk penilaian baru.');
            }
            if (array_key_exists('is_wajib', $data) && (int) $data['is_wajib'] !== 1) {
                throw new \RuntimeException('Status aspek wajib tidak dapat dicabut pada 7 aspek perkembangan utama.');
            }
            if (array_key_exists('kode_aspek', $data) && (string) $data['kode_aspek'] !== (string) $row['kode_aspek']) {
                throw new \RuntimeException('Kode aspek wajib tidak dapat diubah.');
            }
        }

        return $eventData;
    }

    /**
     * Cegah penghapusan aspek perkembangan wajib di level Model.
     */
    protected function guardMandatoryAspectDelete(array $eventData): array
    {
        $ids = $eventData['id'] ?? [];
        if (empty($ids) || ! is_array($ids)) {
            return $eventData;
        }

        $wajibRow = $this->db->table($this->table)
            ->select('id_aspek, nama_aspek')
            ->whereIn($this->primaryKey, $ids)
            ->where('is_wajib', 1)
            ->get()
            ->getRowArray();

        if ($wajibRow) {
            throw new \RuntimeException('Aspek perkembangan wajib (' . $wajibRow['nama_aspek'] . ') tidak boleh dihapus.');
        }

        return $eventData;
    }

    /**
     * Decode `rubrik_json` menjadi array terstruktur.
     *
     * @return array<string, mixed>
     */
    public function decodeRubrik(?string $rubrikJson): array
    {
        if ($rubrikJson === null || trim($rubrikJson) === '') {
            return [];
        }

        $decoded = json_decode($rubrikJson, true);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Ambil seluruh aspek perkembangan terurut berdasarkan `urutan`.
     *
     * @return list<array<string, mixed>>
     */
    public function getAllAspek(bool $onlyActive = true, bool $withIndikatorCount = false): array
    {
        $builder = $this->db->table($this->table . ' a')
            ->select('a.*');

        if ($onlyActive) {
            $builder->where('a.is_active', 1);
        }

        $rows = $builder
            ->orderBy('a.urutan', 'ASC')
            ->orderBy('a.id_aspek', 'ASC')
            ->get()
            ->getResultArray();

        $countsByAspek = [];
        if ($withIndikatorCount && ! empty($rows)) {
            $countRows = $this->db->table('indikator_perkembangan')
                ->select('id_aspek, COUNT(*) AS total')
                ->where('status_persetujuan !=', 'ditolak')
                ->where('is_active', 1)
                ->groupBy('id_aspek')
                ->get()
                ->getResultArray();

            foreach ($countRows as $c) {
                $countsByAspek[(int) $c['id_aspek']] = (int) $c['total'];
            }
        }

        foreach ($rows as &$row) {
            $row['id_aspek']  = (int) $row['id_aspek'];
            $row['urutan']    = (int) $row['urutan'];
            $row['is_wajib']  = (int) $row['is_wajib'];
            $row['is_active'] = (int) $row['is_active'];
            $row['rubrik']    = $this->decodeRubrik($row['rubrik_json'] ?? null);

            if ($withIndikatorCount) {
                $row['jumlah_indikator_aktif'] = $countsByAspek[$row['id_aspek']] ?? 0;
            }
        }
        unset($row);

        return $rows;
    }

    /**
     * Ambil tepat 7 aspek wajib yang aktif untuk kebutuhan form & validasi penilaian.
     *
     * @return list<array<string, mixed>>
     */
    public function getMandatoryActiveAspek(): array
    {
        $rows = $this->db->table($this->table)
            ->where('is_wajib', 1)
            ->where('is_active', 1)
            ->orderBy('urutan', 'ASC')
            ->orderBy('id_aspek', 'ASC')
            ->get()
            ->getResultArray();

        foreach ($rows as &$row) {
            $row['id_aspek']  = (int) $row['id_aspek'];
            $row['urutan']    = (int) $row['urutan'];
            $row['is_wajib']  = (int) $row['is_wajib'];
            $row['is_active'] = (int) $row['is_active'];
            $row['rubrik']    = $this->decodeRubrik($row['rubrik_json'] ?? null);
        }
        unset($row);

        return $rows;
    }

    /**
     * Ambil satu aspek berdasarkan `kode_aspek`.
     *
     * @return ?array<string, mixed>
     */
    public function getByKode(string $kodeAspek): ?array
    {
        $row = $this->db->table($this->table)
            ->where('kode_aspek', trim($kodeAspek))
            ->get()
            ->getRowArray();

        if (! $row) {
            return null;
        }

        $row['id_aspek']  = (int) $row['id_aspek'];
        $row['urutan']    = (int) $row['urutan'];
        $row['is_wajib']  = (int) $row['is_wajib'];
        $row['is_active'] = (int) $row['is_active'];
        $row['rubrik']    = $this->decodeRubrik($row['rubrik_json'] ?? null);

        return $row;
    }

    /**
     * Admin memperbarui informasi master/pedoman/rubrik aspek.
     * Menjaga 7 aspek wajib agar tidak dapat dinonaktifkan atau diubah kode aspeknya.
     *
     * @return array{success: bool, message: string, data?: array<string, mixed>}
     */
    public function updateMasterByAdmin(int $idAspek, array $payload): array
    {
        $existing = $this->find($idAspek);
        if (! $existing) {
            return ['success' => false, 'message' => 'Data aspek perkembangan tidak ditemukan.'];
        }

        $isWajib = (int) ($existing['is_wajib'] ?? 0) === 1;

        if ($isWajib) {
            if (array_key_exists('is_active', $payload) && (int) $payload['is_active'] !== 1) {
                return [
                    'success' => false,
                    'message' => 'Aspek perkembangan wajib tidak dapat dinonaktifkan karena seluruh 7 aspek harus selalu tersedia untuk penilaian baru.',
                ];
            }
            if (array_key_exists('kode_aspek', $payload) && trim((string) $payload['kode_aspek']) !== (string) $existing['kode_aspek']) {
                return [
                    'success' => false,
                    'message' => 'Kode aspek wajib tidak dapat diubah.',
                ];
            }
            if (array_key_exists('is_wajib', $payload) && (int) $payload['is_wajib'] !== 1) {
                return [
                    'success' => false,
                    'message' => 'Status aspek wajib tidak dapat dicabut.',
                ];
            }
        }

        $updateData = [];

        if (array_key_exists('nama_aspek', $payload)) {
            $nama = trim((string) $payload['nama_aspek']);
            if ($nama === '') {
                return ['success' => false, 'message' => 'Nama aspek tidak boleh kosong.'];
            }
            $updateData['nama_aspek'] = $nama;
        }

        if (array_key_exists('deskripsi', $payload)) {
            $updateData['deskripsi'] = $payload['deskripsi'] !== null ? trim((string) $payload['deskripsi']) : null;
        }

        $pedomanOrRubrikChanged = false;
        if (array_key_exists('pedoman_penilaian', $payload)) {
            $newPedoman = $payload['pedoman_penilaian'] !== null ? trim((string) $payload['pedoman_penilaian']) : null;
            if ($newPedoman !== ($existing['pedoman_penilaian'] ?? null)) {
                $pedomanOrRubrikChanged = true;
            }
            $updateData['pedoman_penilaian'] = $newPedoman;
        }

        if (array_key_exists('rubrik', $payload) || array_key_exists('rubrik_json', $payload)) {
            $rawRubrik = array_key_exists('rubrik', $payload) ? $payload['rubrik'] : $payload['rubrik_json'];
            if ($rawRubrik === null || $rawRubrik === '') {
                $encodedRubrik = null;
            } elseif (is_array($rawRubrik)) {
                $encodedRubrik = json_encode($rawRubrik, JSON_UNESCAPED_UNICODE);
            } elseif (is_string($rawRubrik)) {
                json_decode($rawRubrik, true);
                if (json_last_error() !== JSON_ERROR_NONE) {
                    return ['success' => false, 'message' => 'Format JSON rubrik tidak valid.'];
                }
                $encodedRubrik = $rawRubrik;
            } else {
                return ['success' => false, 'message' => 'Format data rubrik tidak valid.'];
            }

            if ($encodedRubrik !== ($existing['rubrik_json'] ?? null)) {
                $pedomanOrRubrikChanged = true;
            }
            $updateData['rubrik_json'] = $encodedRubrik;
        }

        if (array_key_exists('urutan', $payload)) {
            $urutan = (int) $payload['urutan'];
            if ($urutan < 1 || $urutan > 99) {
                return ['success' => false, 'message' => 'Urutan aspek harus bernilai antara 1 hingga 99.'];
            }
            $updateData['urutan'] = $urutan;
        }

        if (! $isWajib && array_key_exists('is_active', $payload)) {
            $updateData['is_active'] = (int) $payload['is_active'] ? 1 : 0;
        }

        if (empty($updateData)) {
            return ['success' => false, 'message' => 'Tidak ada perubahan data aspek yang dikirim.'];
        }

        // Perubahan pada pedoman/rubrik mengembalikan status validasi menjadi draft
        // hingga disahkan kembali oleh pihak berwenang lembaga melalui Admin.
        if ($pedomanOrRubrikChanged) {
            $updateData['status_validasi']       = 'draft';
            $updateData['divalidasi_oleh_admin'] = null;
            $updateData['divalidasi_pada']       = null;
        }

        $this->update($idAspek, $updateData);
        $updated = $this->find($idAspek);
        if ($updated) {
            $updated['rubrik'] = $this->decodeRubrik($updated['rubrik_json'] ?? null);
        }

        return [
            'success' => true,
            'message' => 'Data aspek perkembangan berhasil diperbarui.',
            'data'    => $updated ?: [],
        ];
    }

    /**
     * Validasi/pengesahan akhir pedoman & rubrik aspek oleh pihak berwenang lembaga (via Admin).
     *
     * @return array{success: bool, message: string, data?: array<string, mixed>}
     */
    public function validatePedomanByAdmin(int $idAspek, int $idAdmin, ?string $catatanValidasi = null): array
    {
        $existing = $this->find($idAspek);
        if (! $existing) {
            return ['success' => false, 'message' => 'Data aspek perkembangan tidak ditemukan.'];
        }

        $adminExists = $this->db->table('admin')->where('id_admin', $idAdmin)->countAllResults();
        if ($adminExists === 0) {
            return ['success' => false, 'message' => 'Akun Admin validator tidak ditemukan.'];
        }

        $this->update($idAspek, [
            'status_validasi'       => 'tervalidasi',
            'catatan_validasi'      => $catatanValidasi !== null ? trim($catatanValidasi) : $existing['catatan_validasi'],
            'divalidasi_oleh_admin' => $idAdmin,
            'divalidasi_pada'       => date('Y-m-d H:i:s'),
        ]);

        $updated = $this->find($idAspek);
        if ($updated) {
            $updated['rubrik'] = $this->decodeRubrik($updated['rubrik_json'] ?? null);
        }

        return [
            'success' => true,
            'message' => 'Pedoman dan rubrik aspek berhasil divalidasi.',
            'data'    => $updated ?: [],
        ];
    }

    /**
     * Validasi/pengesahan massal aspek perkembangan oleh Admin atas persetujuan lembaga.
     *
     * @param list<int> $ids
     * @return array{success: bool, message: string, validated_ids?: list<int>}
     */
    public function validateBulkByAdmin(array $ids, int $idAdmin, ?string $catatanValidasi = null): array
    {
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $ids), static fn (int $v): bool => $v > 0)));
        if (empty($cleanIds)) {
            return ['success' => false, 'message' => 'Pilih minimal satu aspek perkembangan untuk divalidasi.'];
        }

        $adminExists = $this->db->table('admin')->where('id_admin', $idAdmin)->countAllResults();
        if ($adminExists === 0) {
            return ['success' => false, 'message' => 'Akun Admin validator tidak ditemukan.'];
        }

        $foundRows = $this->db->table($this->table)
            ->select('id_aspek')
            ->whereIn($this->primaryKey, $cleanIds)
            ->get()
            ->getResultArray();

        if (count($foundRows) !== count($cleanIds)) {
            return ['success' => false, 'message' => 'Sebagian aspek perkembangan tidak ditemukan.'];
        }

        $now = date('Y-m-d H:i:s');
        $this->db->transBegin();
        try {
            $updateFields = [
                'status_validasi'       => 'tervalidasi',
                'divalidasi_oleh_admin' => $idAdmin,
                'divalidasi_pada'       => $now,
                'updated_at'            => $now,
            ];
            if ($catatanValidasi !== null && trim($catatanValidasi) !== '') {
                $updateFields['catatan_validasi'] = trim($catatanValidasi);
            }

            $this->db->table($this->table)
                ->whereIn($this->primaryKey, $cleanIds)
                ->update($updateFields);

            if ($this->db->transStatus() === false) {
                $this->db->transRollback();

                return ['success' => false, 'message' => 'Gagal melakukan validasi massal aspek.'];
            }

            $this->db->transCommit();

            return [
                'success'       => true,
                'message'       => count($cleanIds) . ' aspek perkembangan berhasil divalidasi.',
                'validated_ids' => $cleanIds,
            ];
        } catch (\Throwable $e) {
            $this->db->transRollback();

            return ['success' => false, 'message' => 'Terjadi kesalahan saat validasi massal aspek: ' . $e->getMessage()];
        }
    }

    /**
     * Ringkasan kesiapan master 7 aspek wajib dan indikator sebelum penilaian dibuka.
     *
     * @return array<string, mixed>
     */
    public function getReadinessSummary(): array
    {
        $rows = $this->db->table($this->table)
            ->select('id_aspek, kode_aspek, nama_aspek, status_validasi, urutan')
            ->where('is_wajib', 1)
            ->where('is_active', 1)
            ->orderBy('urutan', 'ASC')
            ->orderBy('id_aspek', 'ASC')
            ->get()
            ->getResultArray();

        $draftAspects   = [];
        $validatedCount = 0;
        foreach ($rows as $r) {
            if (($r['status_validasi'] ?? 'draft') === 'tervalidasi') {
                $validatedCount++;
            } else {
                $draftAspects[] = [
                    'id_aspek'   => (int) $r['id_aspek'],
                    'kode_aspek' => (string) $r['kode_aspek'],
                    'nama_aspek' => (string) $r['nama_aspek'],
                ];
            }
        }

        $totalMandatory    = count($rows);
        // Dalam alur terbaru, Guru mengelola pedoman & rubrik secara langsung tanpa menunggu validasi Admin.
        $allAspekReady     = ($totalMandatory === 7);

        $indikatorSiap = (int) $this->db->table('indikator_perkembangan i')
            ->join($this->table . ' a', 'i.id_aspek = a.id_aspek', 'inner')
            ->where('i.status_persetujuan !=', 'ditolak')
            ->where('i.is_active', 1)
            ->where('a.is_active', 1)
            ->countAllResults();

        return [
            'master_ready'            => $allAspekReady,
            'total_aspek_wajib'       => $totalMandatory,
            'aspek_tervalidasi_count' => $validatedCount,
            'aspek_draft_count'       => count($draftAspects),
            'aspek_belum_validasi'    => $draftAspects,
            'indikator_siap_count'    => $indikatorSiap,
            'indikator_draft_count'   => 0,
            'usulan_pending_count'    => 0,
        ];
    }

    /**
     * Guru memperbarui deskripsi, pedoman penilaian, & rubrik aspek secara langsung tanpa persetujuan Admin.
     * Aspek wajib (7 aspek inti) tetap terlindungi dari penghapusan/penonaktifan/perubahan kode_aspek.
     *
     * @return array{success: bool, message: string, data?: array<string, mixed>}
     */
    public function updateRubrikByGuru(int $idAspek, int $idGuru, array $payload): array
    {
        $existing = $this->find($idAspek);
        if (! $existing) {
            return ['success' => false, 'message' => 'Data aspek perkembangan tidak ditemukan.'];
        }

        $guruExists = $this->db->table('guru')->where('id_guru', $idGuru)->countAllResults();
        if ($guruExists === 0) {
            return ['success' => false, 'message' => 'Akun Guru tidak ditemukan.'];
        }

        $isWajib = (int) ($existing['is_wajib'] ?? 0) === 1;
        if ($isWajib && array_key_exists('is_active', $payload) && (int) $payload['is_active'] !== 1) {
            return ['success' => false, 'message' => 'Aspek perkembangan wajib tidak dapat dinonaktifkan.'];
        }
        if ($isWajib && array_key_exists('kode_aspek', $payload) && trim((string) $payload['kode_aspek']) !== (string) $existing['kode_aspek']) {
            return ['success' => false, 'message' => 'Kode aspek wajib tidak dapat diubah.'];
        }

        $updateData = [];

        if (array_key_exists('nama_aspek', $payload)) {
            $nama = trim((string) $payload['nama_aspek']);
            if ($nama === '') {
                return ['success' => false, 'message' => 'Nama aspek tidak boleh kosong.'];
            }
            $updateData['nama_aspek'] = $nama;
        }

        if (array_key_exists('deskripsi', $payload)) {
            $updateData['deskripsi'] = $payload['deskripsi'] !== null ? trim((string) $payload['deskripsi']) : null;
        }

        if (array_key_exists('pedoman_penilaian', $payload)) {
            $updateData['pedoman_penilaian'] = $payload['pedoman_penilaian'] !== null ? trim((string) $payload['pedoman_penilaian']) : null;
        }

        if (array_key_exists('rubrik', $payload) || array_key_exists('rubrik_json', $payload)) {
            $rawRubrik = array_key_exists('rubrik', $payload) ? $payload['rubrik'] : $payload['rubrik_json'];
            if ($rawRubrik === null || $rawRubrik === '') {
                $encodedRubrik = null;
            } elseif (is_array($rawRubrik)) {
                $encodedRubrik = json_encode($rawRubrik, JSON_UNESCAPED_UNICODE);
            } elseif (is_string($rawRubrik)) {
                json_decode($rawRubrik, true);
                if (json_last_error() !== JSON_ERROR_NONE) {
                    return ['success' => false, 'message' => 'Format JSON rubrik tidak valid.'];
                }
                $encodedRubrik = $rawRubrik;
            } else {
                return ['success' => false, 'message' => 'Format data rubrik tidak valid.'];
            }

            $updateData['rubrik_json'] = $encodedRubrik;
        }

        if (array_key_exists('urutan', $payload)) {
            $urutan = (int) $payload['urutan'];
            if ($urutan < 1 || $urutan > 99) {
                return ['success' => false, 'message' => 'Urutan aspek harus bernilai antara 1 hingga 99.'];
            }
            $updateData['urutan'] = $urutan;
        }

        if (! $isWajib && array_key_exists('is_active', $payload)) {
            $updateData['is_active'] = (int) $payload['is_active'] ? 1 : 0;
        }

        if (empty($updateData)) {
            return ['success' => false, 'message' => 'Tidak ada perubahan data aspek/rubrik yang dikirim.'];
        }

        $updateData['status_validasi'] = 'tervalidasi';
        $updateData['updated_by_guru'] = $idGuru;
        if (array_key_exists('catatan_perubahan', $payload) || array_key_exists('catatan_usulan', $payload)) {
            $note = trim((string) ($payload['catatan_perubahan'] ?? $payload['catatan_usulan'] ?? ''));
            if ($note !== '') {
                $updateData['usulan_rubrik_catatan']   = $note;
                $updateData['usulan_rubrik_oleh_guru'] = $idGuru;
                $updateData['usulan_rubrik_pada']      = date('Y-m-d H:i:s');
            }
        }

        $this->update($idAspek, $updateData);
        $updated = $this->find($idAspek);
        if ($updated) {
            $updated['id_aspek']  = (int) $updated['id_aspek'];
            $updated['urutan']    = (int) $updated['urutan'];
            $updated['is_wajib']  = (int) $updated['is_wajib'];
            $updated['is_active'] = (int) $updated['is_active'];
            $updated['rubrik']    = $this->decodeRubrik($updated['rubrik_json'] ?? null);
        }

        return [
            'success' => true,
            'message' => 'Pedoman dan rubrik aspek berhasil diperbarui langsung oleh Guru.',
            'data'    => $updated ?: [],
        ];
    }

    /**
     * Guru mengajukan usulan perbaikan pedoman/rubrik aspek (kompatibilitas catatan).
     *
     * @return array{success: bool, message: string, data?: array<string, mixed>}
     */
    public function submitRubrikProposalByGuru(int $idAspek, int $idGuru, string $catatanUsulan): array
    {
        $catatan = trim($catatanUsulan);
        if ($catatan === '') {
            return ['success' => false, 'message' => 'Catatan usulan perubahan pedoman/rubrik wajib diisi.'];
        }

        $existing = $this->find($idAspek);
        if (! $existing) {
            return ['success' => false, 'message' => 'Data aspek perkembangan tidak ditemukan.'];
        }

        $guruExists = $this->db->table('guru')->where('id_guru', $idGuru)->countAllResults();
        if ($guruExists === 0) {
            return ['success' => false, 'message' => 'Data guru pengusul tidak ditemukan.'];
        }

        $this->update($idAspek, [
            'usulan_rubrik_catatan'   => $catatan,
            'usulan_rubrik_oleh_guru' => $idGuru,
            'usulan_rubrik_pada'      => date('Y-m-d H:i:s'),
        ]);

        $updated = $this->find($idAspek);

        return [
            'success' => true,
            'message' => 'Usulan perbaikan pedoman/rubrik berhasil dikirim ke Admin. Master aktif belum berubah sebelum divalidasi.',
            'data'    => $updated ?: [],
        ];
    }

    /**
     * Nonaktifkan aspek secara aman (diblokir untuk seluruh aspek wajib).
     *
     * @return array{success: bool, message: string}
     */
    public function disableAspekSafe(int $idAspek): array
    {
        $existing = $this->find($idAspek);
        if (! $existing) {
            return ['success' => false, 'message' => 'Data aspek perkembangan tidak ditemukan.'];
        }

        if ((int) ($existing['is_wajib'] ?? 0) === 1) {
            return [
                'success' => false,
                'message' => 'Aspek perkembangan wajib (' . $existing['nama_aspek'] . ') tidak dapat dinonaktifkan.',
            ];
        }

        $this->update($idAspek, ['is_active' => 0]);

        return ['success' => true, 'message' => 'Aspek non-wajib berhasil dinonaktifkan.'];
    }

    /**
     * Hapus aspek secara aman (diblokir jika wajib atau masih direferensikan).
     *
     * @return array{success: bool, message: string}
     */
    public function deleteAspekSafe(int $idAspek): array
    {
        $existing = $this->find($idAspek);
        if (! $existing) {
            return ['success' => false, 'message' => 'Data aspek perkembangan tidak ditemukan.'];
        }

        if ((int) ($existing['is_wajib'] ?? 0) === 1) {
            return [
                'success' => false,
                'message' => 'Aspek perkembangan wajib (' . $existing['nama_aspek'] . ') tidak boleh dihapus.',
            ];
        }

        $usedInDetail = $this->db->table('penilaian_umum_detail')->where('id_aspek', $idAspek)->countAllResults();
        $usedInIndikator = $this->db->table('indikator_perkembangan')->where('id_aspek', $idAspek)->countAllResults();

        if ($usedInDetail > 0 || $usedInIndikator > 0) {
            return [
                'success' => false,
                'message' => 'Aspek tidak dapat dihapus karena masih memiliki data indikator atau riwayat penilaian.',
            ];
        }

        $this->delete($idAspek);

        return ['success' => true, 'message' => 'Aspek berhasil dihapus.'];
    }
}

