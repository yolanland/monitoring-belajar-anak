<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * PeriodePenilaianModel
 *
 * Mengelola master periode penilaian pada tabel `periode_penilaian`.
 * Periode yang sudah direferensikan oleh `penilaian_umum_header` tidak dapat dihapus (RESTRICT).
 */
class PeriodePenilaianModel extends Model
{
    public const SEMESTER_VALID = ['Ganjil', 'Genap'];
    public const JENIS_VALID    = ['Mingguan', 'Bulanan', 'Triwulan', 'Semester'];

    protected $table            = 'periode_penilaian';
    protected $primaryKey       = 'id_periode';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';

    protected $allowedFields = [
        'nama_periode',
        'tahun_ajaran',
        'semester',
        'jenis_periode',
        'tanggal_mulai',
        'tanggal_selesai',
        'keterangan',
        'is_active',
        'created_by_admin',
        'created_by_guru',
        'updated_by_guru',
    ];

    protected $beforeDelete = ['guardBeforeDelete'];

    /**
     * Cegah penghapusan periode jika sudah dipakai di histori penilaian umum.
     */
    protected function guardBeforeDelete(array $eventData): array
    {
        $ids = $eventData['id'] ?? [];
        if (empty($ids) || ! is_array($ids)) {
            return $eventData;
        }

        $usedCount = $this->db->table('penilaian_umum_header')
            ->whereIn('id_periode', $ids)
            ->countAllResults();

        if ($usedCount > 0) {
            throw new \RuntimeException('Periode penilaian tidak dapat dihapus karena sudah digunakan pada riwayat penilaian anak.');
        }

        if ($this->db->tableExists('spk_perhitungan')) {
            $spkCount = $this->db->table('spk_perhitungan')
                ->whereIn('id_periode', $ids)
                ->countAllResults();
            if ($spkCount > 0) {
                throw new \RuntimeException('Periode penilaian tidak dapat dihapus karena sudah memiliki riwayat perhitungan SPK SAW.');
            }
        }

        if ($this->db->tableExists('kegiatan_periode')) {
            $kpCount = $this->db->table('kegiatan_periode')
                ->whereIn('id_periode', $ids)
                ->countAllResults();
            if ($kpCount > 0) {
                throw new \RuntimeException('Periode penilaian tidak dapat dihapus karena masih memiliki kegiatan semester terhubung.');
            }
        }

        return $eventData;
    }

    /**
     * Ambil daftar periode penilaian.
     *
     * @return list<array<string, mixed>>
     */
    public function getAllPeriode(bool $onlyActive = false, ?string $tahunAjaran = null): array
    {
        $builder = $this->db->table($this->table);

        if ($onlyActive) {
            $builder->where('is_active', 1);
        }
        if ($tahunAjaran !== null && trim($tahunAjaran) !== '') {
            $builder->where('tahun_ajaran', trim($tahunAjaran));
        }

        $rows = $builder
            ->orderBy('is_active', 'DESC')
            ->orderBy('tanggal_mulai', 'DESC')
            ->orderBy('id_periode', 'DESC')
            ->get()
            ->getResultArray();

        foreach ($rows as &$row) {
            $row['id_periode'] = (int) $row['id_periode'];
            $row['is_active']  = (int) $row['is_active'];
        }
        unset($row);

        return $this->attachUsageStats($rows);
    }

    /**
     * Perkaya daftar periode dengan jumlah penggunaan penilaian, izin hapus, & status konfirmasi Admin.
     *
     * @param list<array<string, mixed>> $rows
     * @return list<array<string, mixed>>
     */
    public function attachUsageStats(array $rows): array
    {
        if (empty($rows)) {
            return [];
        }

        $ids = array_map(static fn (array $r): int => (int) $r['id_periode'], $rows);

        $usageRows = $this->db->table('penilaian_umum_header')
            ->select('id_periode, COUNT(*) AS total')
            ->whereIn('id_periode', $ids)
            ->groupBy('id_periode')
            ->get()
            ->getResultArray();

        $usageMap = [];
        foreach ($usageRows as $u) {
            $usageMap[(int) $u['id_periode']] = (int) $u['total'];
        }

        foreach ($rows as &$row) {
            $pid                       = (int) $row['id_periode'];
            $count                     = $usageMap[$pid] ?? 0;
            $row['jumlah_penilaian']   = $count;
            $row['bisa_dihapus']       = ($count === 0);
            $row['siap_digunakan']     = ((int) $row['is_active'] === 1);
            $row['is_confirmed_admin'] = true;
            $row['is_seed_draft']      = false;
        }
        unset($row);

        return $rows;
    }

    /**
     * Ambil periode yang sedang aktif.
     *
     * @return list<array<string, mixed>>
     */
    public function getActivePeriode(): array
    {
        return $this->getAllPeriode(true);
    }

    /**
     * Admin menambah periode penilaian baru.
     *
     * @return array{success: bool, message: string, id_periode?: int, data?: array<string, mixed>}
     */
    public function createPeriodeByAdmin(int $idAdmin, array $data): array
    {
        $validated = $this->validatePeriodePayload($data, false);
        if (! $validated['success']) {
            return $validated;
        }

        $adminExists = $this->db->table('admin')->where('id_admin', $idAdmin)->countAllResults();
        if ($adminExists === 0) {
            return ['success' => false, 'message' => 'Akun Admin tidak ditemukan.'];
        }

        $fields                     = $validated['fields'];
        $fields['created_by_admin'] = $idAdmin;

        $insertId = $this->insert($fields, true);
        if (! $insertId) {
            return ['success' => false, 'message' => 'Gagal menyimpan periode penilaian baru.'];
        }

        $row = $this->find((int) $insertId);

        return [
            'success'    => true,
            'message'    => 'Periode penilaian berhasil ditambahkan.',
            'id_periode' => (int) $insertId,
            'data'       => $row ? ($this->attachUsageStats([$row])[0] ?? []) : [],
        ];
    }

    /**
     * Admin memperbarui atau mengonfirmasi periode penilaian.
     *
     * @return array{success: bool, message: string, data?: array<string, mixed>}
     */
    public function updatePeriodeByAdmin(int $idPeriode, array $data, ?int $idAdmin = null): array
    {
        $existing = $this->find($idPeriode);
        if (! $existing) {
            return ['success' => false, 'message' => 'Periode penilaian tidak ditemukan.'];
        }

        $merged = array_merge($existing, $data);
        $validated = $this->validatePeriodePayload($merged, true);
        if (! $validated['success']) {
            return $validated;
        }

        $fields = $validated['fields'];
        if ($existing['created_by_admin'] === null && $idAdmin !== null && $idAdmin > 0) {
            $adminExists = $this->db->table('admin')->where('id_admin', $idAdmin)->countAllResults();
            if ($adminExists > 0) {
                $fields['created_by_admin'] = $idAdmin;
            }
        }

        $this->update($idPeriode, $fields);
        $updated = $this->find($idPeriode);

        return [
            'success' => true,
            'message' => 'Periode penilaian berhasil diperbarui.',
            'data'    => $updated ? ($this->attachUsageStats([$updated])[0] ?? []) : [],
        ];
    }

    /**
     * Konfirmasi resmi periode oleh Admin (kompatibilitas).
     *
     * @return array{success: bool, message: string, data?: array<string, mixed>}
     */
    public function confirmPeriodeByAdmin(int $idPeriode, int $idAdmin, array $overrides = []): array
    {
        $adminExists = $this->db->table('admin')->where('id_admin', $idAdmin)->countAllResults();
        if ($adminExists === 0) {
            return ['success' => false, 'message' => 'Akun Admin tidak ditemukan.'];
        }

        return $this->updatePeriodeByAdmin($idPeriode, $overrides, $idAdmin);
    }

    /**
     * Guru menambahkan periode penilaian baru secara langsung dan langsung siap digunakan.
     *
     * @return array{success: bool, message: string, id_periode?: int, data?: array<string, mixed>}
     */
    public function createPeriodeByGuru(int $idGuru, array $data): array
    {
        $validated = $this->validatePeriodePayload($data, false);
        if (! $validated['success']) {
            return $validated;
        }

        $guruExists = $this->db->table('guru')->where('id_guru', $idGuru)->countAllResults();
        if ($guruExists === 0) {
            return ['success' => false, 'message' => 'Akun Guru tidak ditemukan.'];
        }

        $fields                    = $validated['fields'];
        $fields['created_by_guru'] = $idGuru;
        $fields['updated_by_guru'] = $idGuru;

        $insertId = $this->insert($fields, true);
        if (! $insertId) {
            return ['success' => false, 'message' => 'Gagal menyimpan periode penilaian baru.'];
        }

        $row = $this->find((int) $insertId);

        return [
            'success'    => true,
            'message'    => 'Periode penilaian berhasil ditambahkan oleh Guru.',
            'id_periode' => (int) $insertId,
            'data'       => $row ? ($this->attachUsageStats([$row])[0] ?? []) : [],
        ];
    }

    /**
     * Guru memperbarui periode penilaian secara langsung (termasuk status aktif/nonaktif).
     *
     * @return array{success: bool, message: string, code?: int, data?: array<string, mixed>}
     */
    public function updatePeriodeByGuru(int $idPeriode, int $idGuru, array $data): array
    {
        $existing = $this->find($idPeriode);
        if (! $existing) {
            return ['success' => false, 'code' => 404, 'message' => 'Periode penilaian tidak ditemukan.'];
        }

        $guruExists = $this->db->table('guru')->where('id_guru', $idGuru)->countAllResults();
        if ($guruExists === 0) {
            return ['success' => false, 'code' => 404, 'message' => 'Akun Guru tidak ditemukan.'];
        }

        $merged    = array_merge($existing, $data);
        $validated = $this->validatePeriodePayload($merged, true);
        if (! $validated['success']) {
            return array_merge($validated, ['code' => 422]);
        }

        $fields                    = $validated['fields'];
        $fields['updated_by_guru'] = $idGuru;

        $this->update($idPeriode, $fields);
        $updated = $this->find($idPeriode);

        return [
            'success' => true,
            'message' => 'Periode penilaian berhasil diperbarui.',
            'data'    => $updated ? ($this->attachUsageStats([$updated])[0] ?? []) : [],
        ];
    }

    /**
     * Hapus periode secara aman; diblokir jika sudah digunakan pada penilaian anak.
     *
     * @return array{success: bool, message: string}
     */
    public function deletePeriodeSafe(int $idPeriode): array
    {
        $existing = $this->find($idPeriode);
        if (! $existing) {
            return ['success' => false, 'message' => 'Periode penilaian tidak ditemukan.'];
        }

        $usedCount = $this->db->table('penilaian_umum_header')
            ->where('id_periode', $idPeriode)
            ->countAllResults();

        if ($usedCount > 0) {
            return [
                'success' => false,
                'message' => 'Periode penilaian tidak dapat dihapus karena sudah digunakan pada ' . $usedCount . ' catatan penilaian anak. Nonaktifkan periode jika tidak lagi dipakai.',
            ];
        }

        $this->delete($idPeriode);

        return ['success' => true, 'message' => 'Periode penilaian berhasil dihapus.'];
    }

    /**
     * @return array{success: bool, message: string, fields?: array<string, mixed>}
     */
    private function validatePeriodePayload(array $data, bool $isUpdate): array
    {
        $nama         = trim((string) ($data['nama_periode'] ?? ''));
        $tahunAjaran  = trim((string) ($data['tahun_ajaran'] ?? ''));
        $semester     = trim((string) ($data['semester'] ?? ''));
        $jenis        = trim((string) ($data['jenis_periode'] ?? ($isUpdate ? '' : 'Bulanan')));
        $tglMulai     = trim((string) ($data['tanggal_mulai'] ?? ''));
        $tglSelesai   = trim((string) ($data['tanggal_selesai'] ?? ''));

        if ($nama === '' || $tahunAjaran === '') {
            return ['success' => false, 'message' => 'Nama periode dan tahun ajaran wajib diisi.'];
        }
        if (! in_array($semester, self::SEMESTER_VALID, true)) {
            return ['success' => false, 'message' => 'Semester harus bernilai Ganjil atau Genap.'];
        }
        if (! in_array($jenis, self::JENIS_VALID, true)) {
            return ['success' => false, 'message' => 'Jenis periode tidak valid.'];
        }
        if (! $this->isValidDate($tglMulai) || ! $this->isValidDate($tglSelesai)) {
            return ['success' => false, 'message' => 'Format tanggal mulai dan tanggal selesai harus YYYY-MM-DD.'];
        }
        if ($tglMulai > $tglSelesai) {
            return ['success' => false, 'message' => 'Tanggal mulai tidak boleh melebihi tanggal selesai.'];
        }

        return [
            'success' => true,
            'message' => 'OK',
            'fields'  => [
                'nama_periode'    => $nama,
                'tahun_ajaran'    => $tahunAjaran,
                'semester'        => $semester,
                'jenis_periode'   => $jenis,
                'tanggal_mulai'   => $tglMulai,
                'tanggal_selesai' => $tglSelesai,
                'keterangan'      => array_key_exists('keterangan', $data) && $data['keterangan'] !== null ? trim((string) $data['keterangan']) : null,
                'is_active'       => array_key_exists('is_active', $data) ? ((int) $data['is_active'] ? 1 : 0) : 1,
            ],
        ];
    }

    private function isValidDate(string $date): bool
    {
        $dt = \DateTimeImmutable::createFromFormat('Y-m-d', $date);

        return $dt !== false && $dt->format('Y-m-d') === $date;
    }
}

