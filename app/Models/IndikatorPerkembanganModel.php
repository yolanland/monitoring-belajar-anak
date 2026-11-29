<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * IndikatorPerkembanganModel
 *
 * Mengelola indikator pengamatan per aspek perkembangan pada tabel `indikator_perkembangan`:
 * - Guru mengelola penuh indikator (lihat, tambah, ubah, aktifkan/nonaktifkan, hapus jika belum dipakai) secara langsung.
 * - Penonaktifan/perubahan master tidak merusak snapshot histori pada `penilaian_umum_detail`/`log`.
 */
class IndikatorPerkembanganModel extends Model
{
    public const STATUS_DISETUJUI   = 'disetujui';
    public const STATUS_USULAN_BARU = 'usulan_baru';
    public const STATUS_USULAN_UBAH = 'usulan_ubah';
    public const STATUS_DITOLAK     = 'ditolak';

    protected $table            = 'indikator_perkembangan';
    protected $primaryKey       = 'id_indikator';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';

    protected $allowedFields = [
        'id_aspek',
        'nama_indikator',
        'contoh_kegiatan',
        'kriteria_rubrik',
        'urutan',
        'status_persetujuan',
        'id_indikator_induk',
        'status_validasi',
        'diusulkan_oleh_guru',
        'nama_guru_pengusul',
        'catatan_usulan',
        'catatan_admin',
        'disetujui_oleh_admin',
        'disetujui_pada',
        'created_by_guru',
        'updated_by_guru',
        'is_active',
    ];

    /**
     * Ambil daftar indikator aktif yang siap digunakan Guru saat melakukan penilaian.
     *
     * @return list<array<string, mixed>>
     */
    public function getSelectableForAssessment(?int $idAspek = null): array
    {
        $builder = $this->db->table($this->table . ' i')
            ->select('i.*, a.kode_aspek, a.nama_aspek')
            ->join('ref_aspek_perkembangan a', 'i.id_aspek = a.id_aspek', 'inner')
            ->where('i.status_persetujuan !=', self::STATUS_DITOLAK)
            ->where('i.id_indikator_induk IS NULL', null, false)
            ->where('i.is_active', 1)
            ->where('a.is_active', 1);

        if ($idAspek !== null && $idAspek > 0) {
            $builder->where('i.id_aspek', $idAspek);
        }

        $rows = $builder
            ->orderBy('a.urutan', 'ASC')
            ->orderBy('i.urutan', 'ASC')
            ->orderBy('i.id_indikator', 'ASC')
            ->get()
            ->getResultArray();

        foreach ($rows as &$row) {
            $row['id_indikator'] = (int) $row['id_indikator'];
            $row['id_aspek']     = (int) $row['id_aspek'];
            $row['urutan']       = (int) $row['urutan'];
            $row['is_active']    = (int) $row['is_active'];
        }
        unset($row);

        return $rows;
    }

    /**
     * Kelompokkan indikator siap-pakai (disetujui + tervalidasi + aktif) berdasarkan `id_aspek`.
     *
     * @return array<int, list<array<string, mixed>>>
     */
    public function getSelectableGroupedByAspek(): array
    {
        $grouped = [];
        foreach ($this->getSelectableForAssessment() as $row) {
            $grouped[(int) $row['id_aspek']][] = $row;
        }

        return $grouped;
    }

    /**
     * Ambil daftar indikator master aktif yang telah disetujui (dapat menyertakan yang masih draft
     * untuk kebutuhan katalog Admin; gunakan `getSelectableForAssessment()` untuk form penilaian).
     *
     * @return list<array<string, mixed>>
     */
    public function getApprovedActiveByAspek(?int $idAspek = null, bool $onlyValidated = false): array
    {
        $builder = $this->db->table($this->table . ' i')
            ->select('i.*, a.kode_aspek, a.nama_aspek')
            ->join('ref_aspek_perkembangan a', 'i.id_aspek = a.id_aspek', 'inner')
            ->where('i.status_persetujuan !=', self::STATUS_DITOLAK)
            ->where('i.id_indikator_induk IS NULL', null, false)
            ->where('i.is_active', 1)
            ->where('a.is_active', 1);

        if ($onlyValidated) {
            $builder->where('i.status_validasi', 'tervalidasi');
            $builder->where('a.status_validasi', 'tervalidasi');
        }

        if ($idAspek !== null && $idAspek > 0) {
            $builder->where('i.id_aspek', $idAspek);
        }

        $rows = $builder
            ->orderBy('a.urutan', 'ASC')
            ->orderBy('i.urutan', 'ASC')
            ->orderBy('i.id_indikator', 'ASC')
            ->get()
            ->getResultArray();

        foreach ($rows as &$row) {
            $row['id_indikator'] = (int) $row['id_indikator'];
            $row['id_aspek']     = (int) $row['id_aspek'];
            $row['urutan']       = (int) $row['urutan'];
            $row['is_active']    = (int) $row['is_active'];
        }
        unset($row);

        return $rows;
    }

    /**
     * Kelompokkan indikator aktif disetujui berdasarkan `id_aspek`.
     *
     * @return array<int, list<array<string, mixed>>>
     */
    public function getApprovedGroupedByAspek(bool $onlyValidated = false): array
    {
        $grouped = [];
        foreach ($this->getApprovedActiveByAspek(null, $onlyValidated) as $row) {
            $grouped[(int) $row['id_aspek']][] = $row;
        }

        return $grouped;
    }

    /**
     * Ambil daftar semua indikator master (termasuk nonaktif) untuk manajemen Admin.
     *
     * @return list<array<string, mixed>>
     */
    public function getMasterListForAdmin(?int $idAspek = null, bool $includeInactive = true): array
    {
        $builder = $this->db->table($this->table . ' i')
            ->select('i.*, a.kode_aspek, a.nama_aspek')
            ->join('ref_aspek_perkembangan a', 'i.id_aspek = a.id_aspek', 'inner')
            ->where('i.status_persetujuan', self::STATUS_DISETUJUI)
            ->where('i.id_indikator_induk IS NULL', null, false);

        if ($idAspek !== null && $idAspek > 0) {
            $builder->where('i.id_aspek', $idAspek);
        }
        if (! $includeInactive) {
            $builder->where('i.is_active', 1);
        }

        return $builder
            ->orderBy('a.urutan', 'ASC')
            ->orderBy('i.urutan', 'ASC')
            ->orderBy('i.id_indikator', 'ASC')
            ->get()
            ->getResultArray();
    }

    /**
     * Ambil daftar usulan indikator dari Guru (menunggu review, disetujui dari usulan, atau ditolak).
     *
     * @return list<array<string, mixed>>
     */
    public function getProposals(?string $status = null, ?int $idGuru = null, ?int $idAspek = null): array
    {
        $builder = $this->db->table($this->table . ' i')
            ->select('i.*, a.kode_aspek, a.nama_aspek, induk.nama_indikator AS nama_indikator_induk')
            ->join('ref_aspek_perkembangan a', 'i.id_aspek = a.id_aspek', 'inner')
            ->join($this->table . ' induk', 'i.id_indikator_induk = induk.id_indikator', 'left')
            ->where('i.diusulkan_oleh_guru IS NOT NULL', null, false);

        if ($status !== null && trim($status) !== '') {
            $builder->where('i.status_persetujuan', trim($status));
        }
        if ($idGuru !== null && $idGuru > 0) {
            $builder->where('i.diusulkan_oleh_guru', $idGuru);
        }
        if ($idAspek !== null && $idAspek > 0) {
            $builder->where('i.id_aspek', $idAspek);
        }

        return $builder
            ->orderBy('i.created_at', 'DESC')
            ->orderBy('i.id_indikator', 'DESC')
            ->get()
            ->getResultArray();
    }

    /**
     * Admin menambah indikator master baru secara langsung.
     *
     * @return array{success: bool, message: string, id_indikator?: int, data?: array<string, mixed>}
     */
    public function createMasterByAdmin(int $idAdmin, array $data, bool $tervalidasi = false): array
    {
        $idAspek = (int) ($data['id_aspek'] ?? 0);
        $nama    = trim((string) ($data['nama_indikator'] ?? ''));

        if ($idAspek <= 0 || $nama === '') {
            return ['success' => false, 'message' => 'Aspek dan nama indikator wajib diisi.'];
        }

        $aspekExists = $this->db->table('ref_aspek_perkembangan')->where('id_aspek', $idAspek)->countAllResults();
        if ($aspekExists === 0) {
            return ['success' => false, 'message' => 'Aspek perkembangan tidak ditemukan.'];
        }

        $adminExists = $this->db->table('admin')->where('id_admin', $idAdmin)->countAllResults();
        if ($adminExists === 0) {
            return ['success' => false, 'message' => 'Akun Admin tidak ditemukan.'];
        }

        $urutan = isset($data['urutan']) && (int) $data['urutan'] > 0
            ? (int) $data['urutan']
            : ($this->getNextUrutan($idAspek));

        $insertId = $this->insert([
            'id_aspek'             => $idAspek,
            'nama_indikator'       => $nama,
            'contoh_kegiatan'      => isset($data['contoh_kegiatan']) ? trim((string) $data['contoh_kegiatan']) : null,
            'kriteria_rubrik'      => isset($data['kriteria_rubrik']) ? trim((string) $data['kriteria_rubrik']) : null,
            'urutan'               => $urutan,
            'status_persetujuan'   => self::STATUS_DISETUJUI,
            'id_indikator_induk'   => null,
            'status_validasi'      => $tervalidasi ? 'tervalidasi' : 'draft',
            'catatan_admin'        => isset($data['catatan_admin']) ? trim((string) $data['catatan_admin']) : null,
            'disetujui_oleh_admin' => $idAdmin,
            'disetujui_pada'       => date('Y-m-d H:i:s'),
            'is_active'            => 1,
        ], true);

        if (! $insertId) {
            return ['success' => false, 'message' => 'Gagal menyimpan indikator master baru.'];
        }

        return [
            'success'      => true,
            'message'      => 'Indikator master berhasil ditambahkan.',
            'id_indikator' => (int) $insertId,
            'data'         => $this->find((int) $insertId) ?: [],
        ];
    }

    /**
     * Admin memperbarui indikator master yang sudah disetujui.
     * Histori penilaian lama tetap aman karena snapshot indikator tersimpan di JSON detail/log.
     *
     * @return array{success: bool, message: string, data?: array<string, mixed>}
     */
    public function updateMasterByAdmin(int $idIndikator, int $idAdmin, array $data): array
    {
        $existing = $this->find($idIndikator);
        if (! $existing) {
            return ['success' => false, 'message' => 'Indikator tidak ditemukan.'];
        }

        if (($existing['status_persetujuan'] ?? '') !== self::STATUS_DISETUJUI) {
            return ['success' => false, 'message' => 'Hanya indikator master yang berstatus disetujui yang dapat diubah lewat menu ini.'];
        }

        $adminExists = $this->db->table('admin')->where('id_admin', $idAdmin)->countAllResults();
        if ($adminExists === 0) {
            return ['success' => false, 'message' => 'Akun Admin tidak ditemukan.'];
        }

        $updateData = [];
        if (array_key_exists('nama_indikator', $data)) {
            $nama = trim((string) $data['nama_indikator']);
            if ($nama === '') {
                return ['success' => false, 'message' => 'Nama indikator tidak boleh kosong.'];
            }
            $updateData['nama_indikator'] = $nama;
        }
        if (array_key_exists('contoh_kegiatan', $data)) {
            $updateData['contoh_kegiatan'] = $data['contoh_kegiatan'] !== null ? trim((string) $data['contoh_kegiatan']) : null;
        }
        if (array_key_exists('kriteria_rubrik', $data)) {
            $updateData['kriteria_rubrik'] = $data['kriteria_rubrik'] !== null ? trim((string) $data['kriteria_rubrik']) : null;
        }
        if (array_key_exists('urutan', $data)) {
            $updateData['urutan'] = max(1, (int) $data['urutan']);
        }
        if (array_key_exists('is_active', $data)) {
            $updateData['is_active'] = (int) $data['is_active'] ? 1 : 0;
        }
        if (array_key_exists('catatan_admin', $data)) {
            $updateData['catatan_admin'] = $data['catatan_admin'] !== null ? trim((string) $data['catatan_admin']) : null;
        }
        if (isset($updateData['nama_indikator']) || isset($updateData['contoh_kegiatan']) || isset($updateData['kriteria_rubrik'])) {
            $updateData['status_validasi'] = 'draft';
        }

        if (empty($updateData)) {
            return ['success' => false, 'message' => 'Tidak ada perubahan data indikator yang dikirim.'];
        }

        $updateData['disetujui_oleh_admin'] = $idAdmin;
        $updateData['disetujui_pada']       = date('Y-m-d H:i:s');

        $this->update($idIndikator, $updateData);

        return [
            'success' => true,
            'message' => 'Indikator master berhasil diperbarui tanpa mengubah arsip penilaian lama.',
            'data'    => $this->find($idIndikator) ?: [],
        ];
    }

    /**
     * Validasi akhir indikator oleh pihak berwenang lembaga (via Admin).
     *
     * @return array{success: bool, message: string, data?: array<string, mixed>}
     */
    public function validateIndicatorByAdmin(int $idIndikator, int $idAdmin, ?string $catatanAdmin = null): array
    {
        $existing = $this->find($idIndikator);
        if (! $existing || ($existing['status_persetujuan'] ?? '') !== self::STATUS_DISETUJUI || (int) ($existing['is_active'] ?? 0) !== 1) {
            return ['success' => false, 'message' => 'Indikator master tidak ditemukan, nonaktif, atau belum disetujui Admin.'];
        }

        $adminExists = $this->db->table('admin')->where('id_admin', $idAdmin)->countAllResults();
        if ($adminExists === 0) {
            return ['success' => false, 'message' => 'Akun Admin tidak ditemukan.'];
        }

        $this->update($idIndikator, [
            'status_validasi'      => 'tervalidasi',
            'catatan_admin'        => $catatanAdmin !== null ? trim($catatanAdmin) : $existing['catatan_admin'],
            'disetujui_oleh_admin' => $idAdmin,
            'disetujui_pada'       => date('Y-m-d H:i:s'),
        ]);

        return [
            'success' => true,
            'message' => 'Indikator berhasil divalidasi.',
            'data'    => $this->find($idIndikator) ?: [],
        ];
    }

    /**
     * Nonaktifkan indikator master (histori penilaian lama tetap utuh).
     *
     * @return array{success: bool, message: string}
     */
    public function deactivateMasterByAdmin(int $idIndikator, int $idAdmin, ?string $catatanAdmin = null): array
    {
        $existing = $this->find($idIndikator);
        if (! $existing) {
            return ['success' => false, 'message' => 'Indikator tidak ditemukan.'];
        }

        $update = ['is_active' => 0];
        if ($catatanAdmin !== null) {
            $update['catatan_admin'] = trim($catatanAdmin);
        }
        if ($idAdmin > 0) {
            $adminExists = $this->db->table('admin')->where('id_admin', $idAdmin)->countAllResults();
            if ($adminExists > 0) {
                $update['disetujui_oleh_admin'] = $idAdmin;
                $update['disetujui_pada']       = date('Y-m-d H:i:s');
            }
        }

        $this->update($idIndikator, $update);

        return ['success' => true, 'message' => 'Indikator dinonaktifkan. Histori penilaian lama tetap utuh.'];
    }

    /**
     * Guru mengajukan usulan indikator baru atau usulan perubahan indikator yang sudah ada.
     * Usulan tersimpan terpisah (`is_active = 0`) dan TIDAK mengubah master aktif.
     *
     * @return array{success: bool, message: string, id_indikator?: int, data?: array<string, mixed>}
     */
    public function submitProposalByGuru(int $idGuru, array $data): array
    {
        $guru = $this->db->table('guru')->select('id_guru, nama')->where('id_guru', $idGuru)->get()->getRowArray();
        if (! $guru) {
            return ['success' => false, 'message' => 'Data guru pengusul tidak ditemukan.'];
        }

        $jenis = trim((string) ($data['status_persetujuan'] ?? ($data['jenis_usulan'] ?? self::STATUS_USULAN_BARU)));
        if (! in_array($jenis, [self::STATUS_USULAN_BARU, self::STATUS_USULAN_UBAH], true)) {
            return ['success' => false, 'message' => 'Guru hanya dapat mengajukan status usulan_baru atau usulan_ubah.'];
        }

        $idAspek = (int) ($data['id_aspek'] ?? 0);
        $nama    = trim((string) ($data['nama_indikator'] ?? ''));

        if ($idAspek <= 0 || $nama === '') {
            return ['success' => false, 'message' => 'Aspek dan nama indikator usulan wajib diisi.'];
        }

        $aspekExists = $this->db->table('ref_aspek_perkembangan')->where('id_aspek', $idAspek)->countAllResults();
        if ($aspekExists === 0) {
            return ['success' => false, 'message' => 'Aspek perkembangan tidak ditemukan.'];
        }

        $idIndikatorInduk = null;
        if ($jenis === self::STATUS_USULAN_UBAH) {
            $idInduk = (int) ($data['id_indikator_induk'] ?? 0);
            if ($idInduk <= 0) {
                return ['success' => false, 'message' => 'Indikator target (`id_indikator_induk`) wajib dipilih untuk usulan perubahan.'];
            }
            $indukRow = $this->find($idInduk);
            if (! $indukRow || ($indukRow['status_persetujuan'] ?? '') !== self::STATUS_DISETUJUI || (int) $indukRow['id_aspek'] !== $idAspek) {
                return ['success' => false, 'message' => 'Indikator target perubahan tidak valid atau tidak sesuai dengan aspek yang dipilih.'];
            }
            $idIndikatorInduk = $idInduk;
        }

        $insertId = $this->insert([
            'id_aspek'            => $idAspek,
            'nama_indikator'      => $nama,
            'contoh_kegiatan'     => isset($data['contoh_kegiatan']) ? trim((string) $data['contoh_kegiatan']) : null,
            'kriteria_rubrik'     => isset($data['kriteria_rubrik']) ? trim((string) $data['kriteria_rubrik']) : null,
            'urutan'              => isset($data['urutan']) && (int) $data['urutan'] > 0 ? (int) $data['urutan'] : $this->getNextUrutan($idAspek),
            'status_persetujuan'  => $jenis,
            'id_indikator_induk'  => $idIndikatorInduk,
            'status_validasi'     => 'draft',
            'diusulkan_oleh_guru' => $idGuru,
            'nama_guru_pengusul'  => (string) $guru['nama'],
            'catatan_usulan'      => isset($data['catatan_usulan']) ? trim((string) $data['catatan_usulan']) : null,
            'is_active'           => 0,
        ], true);

        if (! $insertId) {
            return ['success' => false, 'message' => 'Gagal menyimpan usulan indikator dari guru.'];
        }

        return [
            'success'      => true,
            'message'      => 'Usulan indikator berhasil dikirim ke Admin untuk ditinjau.',
            'id_indikator' => (int) $insertId,
            'data'         => $this->find((int) $insertId) ?: [],
        ];
    }

    /**
     * Validasi/pengesahan massal indikator disetujui menjadi tervalidasi oleh Admin.
     * Usulan yang belum disetujui maupun indikator nonaktif akan ditolak.
     *
     * @param list<int> $ids
     * @return array{success: bool, message: string, validated_ids?: list<int>}
     */
    public function validateBulkByAdmin(array $ids, int $idAdmin, ?string $catatanAdmin = null): array
    {
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $ids), static fn (int $v): bool => $v > 0)));
        if (empty($cleanIds)) {
            return ['success' => false, 'message' => 'Pilih minimal satu indikator untuk divalidasi.'];
        }

        $adminExists = $this->db->table('admin')->where('id_admin', $idAdmin)->countAllResults();
        if ($adminExists === 0) {
            return ['success' => false, 'message' => 'Akun Admin tidak ditemukan.'];
        }

        $eligibleCount = (int) $this->db->table($this->table)
            ->whereIn($this->primaryKey, $cleanIds)
            ->where('status_persetujuan', self::STATUS_DISETUJUI)
            ->where('is_active', 1)
            ->countAllResults();

        if ($eligibleCount !== count($cleanIds)) {
            return [
                'success' => false,
                'message' => 'Sebagian indikator tidak ditemukan, nonaktif, atau belum disetujui Admin (masih usulan/ditolak).',
            ];
        }

        $now = date('Y-m-d H:i:s');
        $this->db->transBegin();
        try {
            $updateFields = [
                'status_validasi'      => 'tervalidasi',
                'disetujui_oleh_admin' => $idAdmin,
                'disetujui_pada'       => $now,
                'updated_at'           => $now,
            ];
            if ($catatanAdmin !== null && trim($catatanAdmin) !== '') {
                $updateFields['catatan_admin'] = trim($catatanAdmin);
            }

            $this->db->table($this->table)
                ->whereIn($this->primaryKey, $cleanIds)
                ->update($updateFields);

            if ($this->db->transStatus() === false) {
                $this->db->transRollback();

                return ['success' => false, 'message' => 'Gagal melakukan validasi massal indikator.'];
            }

            $this->db->transCommit();

            return [
                'success'       => true,
                'message'       => count($cleanIds) . ' indikator berhasil divalidasi.',
                'validated_ids' => $cleanIds,
            ];
        } catch (\Throwable $e) {
            $this->db->transRollback();

            return ['success' => false, 'message' => 'Terjadi kesalahan saat validasi massal indikator: ' . $e->getMessage()];
        }
    }

    /**
     * Admin menyetujui usulan indikator dari Guru (`usulan_baru` atau `usulan_ubah`).
     * Default status_validasi hasil persetujuan adalah `draft` sampai dikonfirmasi oleh lembaga.
     *
     * @return array{success: bool, message: string, data?: array<string, mixed>}
     */
    public function approveProposalByAdmin(
        int $idProposal,
        int $idAdmin,
        ?string $catatanAdmin = null,
        bool $tervalidasi = false
    ): array {
        $proposal = $this->find($idProposal);
        if (! $proposal) {
            return ['success' => false, 'message' => 'Data usulan indikator tidak ditemukan.'];
        }

        $status = (string) ($proposal['status_persetujuan'] ?? '');
        if (! in_array($status, [self::STATUS_USULAN_BARU, self::STATUS_USULAN_UBAH], true)) {
            return ['success' => false, 'message' => 'Usulan ini sudah diproses sebelumnya (' . $status . ').'];
        }

        $adminExists = $this->db->table('admin')->where('id_admin', $idAdmin)->countAllResults();
        if ($adminExists === 0) {
            return ['success' => false, 'message' => 'Akun Admin tidak ditemukan.'];
        }

        $now             = date('Y-m-d H:i:s');
        $statusValidasi  = $tervalidasi ? 'tervalidasi' : 'draft';
        $catatanTrimmed  = $catatanAdmin !== null ? trim($catatanAdmin) : null;

        $this->db->transBegin();
        try {
            if ($status === self::STATUS_USULAN_BARU) {
                $this->update($idProposal, [
                    'status_persetujuan'   => self::STATUS_DISETUJUI,
                    'status_validasi'      => $statusValidasi,
                    'is_active'            => 1,
                    'catatan_admin'        => $catatanTrimmed,
                    'disetujui_oleh_admin' => $idAdmin,
                    'disetujui_pada'       => $now,
                ]);
                $resultId = $idProposal;
            } else {
                $idInduk = (int) ($proposal['id_indikator_induk'] ?? 0);
                $induk   = $idInduk > 0 ? $this->find($idInduk) : null;
                if (! $induk) {
                    $this->db->transRollback();

                    return ['success' => false, 'message' => 'Indikator master tujuan perubahan tidak ditemukan.'];
                }

                // Perbarui indikator master induk tanpa menghapus snapshot lama pada histori penilaian.
                $this->update($idInduk, [
                    'nama_indikator'       => $proposal['nama_indikator'],
                    'contoh_kegiatan'      => $proposal['contoh_kegiatan'],
                    'kriteria_rubrik'      => $proposal['kriteria_rubrik'],
                    'status_validasi'      => $statusValidasi,
                    'catatan_admin'        => $catatanTrimmed ?? ('Diperbarui dari usulan guru #' . $idProposal),
                    'disetujui_oleh_admin' => $idAdmin,
                    'disetujui_pada'       => $now,
                ]);

                // Tandai baris usulan sebagai disetujui namun tetap nonaktif (`is_active = 0`)
                // agar tidak muncul sebagai indikator ganda pada form penilaian.
                $this->update($idProposal, [
                    'status_persetujuan'   => self::STATUS_DISETUJUI,
                    'status_validasi'      => $statusValidasi,
                    'is_active'            => 0,
                    'catatan_admin'        => $catatanTrimmed ?? ('Usulan perubahan diterapkan ke indikator #' . $idInduk),
                    'disetujui_oleh_admin' => $idAdmin,
                    'disetujui_pada'       => $now,
                ]);
                $resultId = $idInduk;
            }

            if ($this->db->transStatus() === false) {
                $this->db->transRollback();

                return ['success' => false, 'message' => 'Gagal menyetujui usulan indikator.'];
            }

            $this->db->transCommit();

            return [
                'success' => true,
                'message' => 'Usulan indikator berhasil disetujui.',
                'data'    => $this->find($resultId) ?: [],
            ];
        } catch (\Throwable $e) {
            $this->db->transRollback();

            return ['success' => false, 'message' => 'Terjadi kesalahan saat menyetujui usulan indikator: ' . $e->getMessage()];
        }
    }

    /**
     * Admin menolak usulan indikator dari Guru dengan catatan alasan.
     *
     * @return array{success: bool, message: string, data?: array<string, mixed>}
     */
    public function rejectProposalByAdmin(int $idProposal, int $idAdmin, string $catatanAdmin): array
    {
        $catatan = trim($catatanAdmin);
        if ($catatan === '') {
            return ['success' => false, 'message' => 'Catatan alasan penolakan wajib diisi.'];
        }

        $proposal = $this->find($idProposal);
        if (! $proposal) {
            return ['success' => false, 'message' => 'Data usulan indikator tidak ditemukan.'];
        }

        $status = (string) ($proposal['status_persetujuan'] ?? '');
        if (! in_array($status, [self::STATUS_USULAN_BARU, self::STATUS_USULAN_UBAH], true)) {
            return ['success' => false, 'message' => 'Usulan ini sudah diproses sebelumnya (' . $status . ').'];
        }

        $adminExists = $this->db->table('admin')->where('id_admin', $idAdmin)->countAllResults();
        if ($adminExists === 0) {
            return ['success' => false, 'message' => 'Akun Admin tidak ditemukan.'];
        }

        $this->update($idProposal, [
            'status_persetujuan'   => self::STATUS_DITOLAK,
            'is_active'            => 0,
            'catatan_admin'        => $catatan,
            'disetujui_oleh_admin' => $idAdmin,
            'disetujui_pada'       => date('Y-m-d H:i:s'),
        ]);

        return [
            'success' => true,
            'message' => 'Usulan indikator telah ditolak.',
            'data'    => $this->find($idProposal) ?: [],
        ];
    }

    /**
     * Ambil seluruh indikator dari 7 aspek untuk pengelolaan langsung oleh Guru (termasuk nonaktif bila diminta).
     *
     * @return list<array<string, mixed>>
     */
    public function getAllForGuru(?int $idAspek = null, bool $includeInactive = true): array
    {
        $builder = $this->db->table($this->table . ' i')
            ->select('i.*, a.kode_aspek, a.nama_aspek, a.urutan AS urutan_aspek')
            ->join('ref_aspek_perkembangan a', 'i.id_aspek = a.id_aspek', 'inner')
            ->where('i.status_persetujuan !=', self::STATUS_DITOLAK)
            ->where('i.id_indikator_induk IS NULL', null, false);

        if ($idAspek !== null && $idAspek > 0) {
            $builder->where('i.id_aspek', $idAspek);
        }
        if (! $includeInactive) {
            $builder->where('i.is_active', 1);
        }

        $rows = $builder
            ->orderBy('a.urutan', 'ASC')
            ->orderBy('i.urutan', 'ASC')
            ->orderBy('i.id_indikator', 'ASC')
            ->get()
            ->getResultArray();

        $usedMap = $this->getIndicatorUsageMap();
        foreach ($rows as &$row) {
            $idIndikator           = (int) $row['id_indikator'];
            $row['id_indikator']   = $idIndikator;
            $row['id_aspek']       = (int) $row['id_aspek'];
            $row['urutan']         = (int) $row['urutan'];
            $row['urutan_aspek']   = (int) $row['urutan_aspek'];
            $row['is_active']      = (int) $row['is_active'];
            $row['digunakan']      = isset($usedMap[$idIndikator]);
            $row['bisa_dihapus']   = ! isset($usedMap[$idIndikator]);
            $row['alasan_terpakai'] = $usedMap[$idIndikator] ?? [];
        }
        unset($row);

        return $rows;
    }

    /**
     * Guru menambahkan indikator perkembangan baru secara langsung (otomatis aktif & siap digunakan).
     *
     * @return array{success: bool, message: string, id_indikator?: int, data?: array<string, mixed>}
     */
    public function createByGuru(int $idGuru, array $data): array
    {
        $guru = $this->db->table('guru')->select('id_guru, nama')->where('id_guru', $idGuru)->get()->getRowArray();
        if (! $guru) {
            return ['success' => false, 'message' => 'Akun Guru tidak ditemukan.'];
        }

        $idAspek = (int) ($data['id_aspek'] ?? 0);
        $nama    = trim((string) ($data['nama_indikator'] ?? ''));

        if ($idAspek <= 0 || $nama === '') {
            return ['success' => false, 'message' => 'Aspek perkembangan dan nama indikator wajib diisi.'];
        }

        $aspek = $this->db->table('ref_aspek_perkembangan')
            ->where('id_aspek', $idAspek)
            ->where('is_active', 1)
            ->get()
            ->getRowArray();

        if (! $aspek) {
            return ['success' => false, 'message' => 'Aspek perkembangan tidak ditemukan atau tidak aktif.'];
        }

        $urutan = isset($data['urutan']) && (int) $data['urutan'] > 0
            ? (int) $data['urutan']
            : $this->getNextUrutan($idAspek);

        $isActive = array_key_exists('is_active', $data) ? ((int) $data['is_active'] ? 1 : 0) : 1;

        $insertId = $this->insert([
            'id_aspek'            => $idAspek,
            'nama_indikator'      => $nama,
            'contoh_kegiatan'     => isset($data['contoh_kegiatan']) && $data['contoh_kegiatan'] !== null ? trim((string) $data['contoh_kegiatan']) : null,
            'kriteria_rubrik'     => isset($data['kriteria_rubrik']) && $data['kriteria_rubrik'] !== null ? trim((string) $data['kriteria_rubrik']) : null,
            'urutan'              => $urutan,
            'status_persetujuan'  => self::STATUS_DISETUJUI,
            'id_indikator_induk'  => null,
            'status_validasi'     => 'tervalidasi',
            'diusulkan_oleh_guru' => $idGuru,
            'nama_guru_pengusul'  => (string) $guru['nama'],
            'created_by_guru'     => $idGuru,
            'updated_by_guru'     => $idGuru,
            'is_active'           => $isActive,
        ], true);

        if (! $insertId) {
            return ['success' => false, 'message' => 'Gagal menyimpan indikator perkembangan baru.'];
        }

        return [
            'success'      => true,
            'message'      => 'Indikator perkembangan berhasil ditambahkan.',
            'id_indikator' => (int) $insertId,
            'data'         => $this->find((int) $insertId) ?: [],
        ];
    }

    /**
     * Guru mengubah indikator perkembangan yang sudah ada secara langsung.
     * Histori penilaian lama tetap aman karena snapshot indikator tersimpan di JSON detail/log.
     *
     * @return array{success: bool, message: string, code?: int, data?: array<string, mixed>}
     */
    public function updateByGuru(int $idIndikator, int $idGuru, array $data): array
    {
        $existing = $this->find($idIndikator);
        if (! $existing) {
            return ['success' => false, 'code' => 404, 'message' => 'Indikator tidak ditemukan.'];
        }

        $guruExists = $this->db->table('guru')->where('id_guru', $idGuru)->countAllResults();
        if ($guruExists === 0) {
            return ['success' => false, 'code' => 404, 'message' => 'Akun Guru tidak ditemukan.'];
        }

        $updateData = [];

        if (array_key_exists('id_aspek', $data)) {
            $idAspek = (int) $data['id_aspek'];
            $aspekOk = $this->db->table('ref_aspek_perkembangan')
                ->where('id_aspek', $idAspek)
                ->where('is_active', 1)
                ->countAllResults();
            if ($aspekOk === 0) {
                return ['success' => false, 'code' => 422, 'message' => 'Aspek perkembangan tujuan tidak ditemukan atau tidak aktif.'];
            }
            $updateData['id_aspek'] = $idAspek;
        }

        if (array_key_exists('nama_indikator', $data)) {
            $nama = trim((string) $data['nama_indikator']);
            if ($nama === '') {
                return ['success' => false, 'code' => 422, 'message' => 'Nama indikator tidak boleh kosong.'];
            }
            $updateData['nama_indikator'] = $nama;
        }

        if (array_key_exists('contoh_kegiatan', $data)) {
            $updateData['contoh_kegiatan'] = $data['contoh_kegiatan'] !== null ? trim((string) $data['contoh_kegiatan']) : null;
        }

        if (array_key_exists('kriteria_rubrik', $data)) {
            $updateData['kriteria_rubrik'] = $data['kriteria_rubrik'] !== null ? trim((string) $data['kriteria_rubrik']) : null;
        }

        if (array_key_exists('urutan', $data)) {
            $updateData['urutan'] = max(1, (int) $data['urutan']);
        }

        if (array_key_exists('is_active', $data)) {
            $updateData['is_active'] = (int) $data['is_active'] ? 1 : 0;
        }

        if (empty($updateData)) {
            return ['success' => false, 'code' => 422, 'message' => 'Tidak ada perubahan data indikator yang dikirim.'];
        }

        $updateData['status_persetujuan'] = self::STATUS_DISETUJUI;
        $updateData['status_validasi']    = 'tervalidasi';
        $updateData['updated_by_guru']    = $idGuru;

        $this->update($idIndikator, $updateData);

        return [
            'success' => true,
            'message' => 'Indikator perkembangan berhasil diperbarui tanpa mengubah histori penilaian lama.',
            'data'    => $this->find($idIndikator) ?: [],
        ];
    }

    /**
     * Guru mengaktifkan atau menonaktifkan indikator perkembangan.
     *
     * @return array{success: bool, message: string, code?: int, data?: array<string, mixed>}
     */
    public function toggleActiveByGuru(int $idIndikator, int $idGuru, bool $active): array
    {
        return $this->updateByGuru($idIndikator, $idGuru, ['is_active' => $active ? 1 : 0]);
    }

    /**
     * Menghapus indikator secara aman; ditolak (409) bila pernah digunakan pada penilaian atau kegiatan Modul 4.
     *
     * @return array{success: bool, message: string, code?: int}
     */
    public function deleteSafeByGuru(int $idIndikator): array
    {
        $existing = $this->find($idIndikator);
        if (! $existing) {
            return ['success' => false, 'code' => 404, 'message' => 'Indikator tidak ditemukan.'];
        }

        $usedMap = $this->getIndicatorUsageMap($idIndikator);
        if (isset($usedMap[$idIndikator])) {
            return [
                'success' => false,
                'code'    => 409,
                'message' => 'Indikator tidak dapat dihapus karena masih digunakan (' . implode(', ', $usedMap[$idIndikator]) . '). Silakan nonaktifkan indikator jika tidak lagi dipakai.',
            ];
        }

        $this->delete($idIndikator);

        return [
            'success' => true,
            'message' => 'Indikator yang belum pernah digunakan berhasil dihapus.',
        ];
    }

    /**
     * Memetakan seluruh ID indikator yang sedang/pernah dipakai pada penilaian, log revisi, atau kegiatan Modul 4.
     *
     * @return array<int, list<string>>
     */
    public function getIndicatorUsageMap(?int $onlyForId = null): array
    {
        $used = [];
        $addUsage = static function (array &$map, int $id, string $reason): void {
            if ($id <= 0) {
                return;
            }
            if (! isset($map[$id])) {
                $map[$id] = [];
            }
            if (! in_array($reason, $map[$id], true)) {
                $map[$id][] = $reason;
            }
        };

        // 1. Dipakai pada modul 4 (`kegiatan_indikator`)
        if ($this->db->tableExists('kegiatan_indikator')) {
            $builder = $this->db->table('kegiatan_indikator')->select('id_indikator');
            if ($onlyForId !== null) {
                $builder->where('id_indikator', $onlyForId);
            }
            foreach ($builder->get()->getResultArray() as $row) {
                $addUsage($used, (int) $row['id_indikator'], 'kegiatan pembelajaran');
            }
        }

        // 2. Dipakai sebagai parent usulan lama
        $childBuilder = $this->db->table($this->table)
            ->select('id_indikator_induk')
            ->where('id_indikator_induk IS NOT NULL', null, false);
        if ($onlyForId !== null) {
            $childBuilder->where('id_indikator_induk', $onlyForId);
        }
        foreach ($childBuilder->get()->getResultArray() as $row) {
            $addUsage($used, (int) $row['id_indikator_induk'], 'relasi usulan indikator');
        }

        // 3. Dipakai pada snapshot `penilaian_umum_detail.indikator_teramati_json`
        if ($this->db->tableExists('penilaian_umum_detail')) {
            $detailRows = $this->db->table('penilaian_umum_detail')
                ->select('indikator_teramati_json')
                ->where('indikator_teramati_json IS NOT NULL', null, false)
                ->get()
                ->getResultArray();

            foreach ($detailRows as $row) {
                $decoded = json_decode((string) ($row['indikator_teramati_json'] ?? '[]'), true);
                if (! is_array($decoded)) {
                    continue;
                }
                foreach ($decoded as $item) {
                    $indId = (int) ($item['id_indikator'] ?? 0);
                    if ($onlyForId === null || $indId === $onlyForId) {
                        $addUsage($used, $indId, 'riwayat penilaian');
                    }
                }
            }
        }

        // 4. Dipakai pada snapshot revisi `penilaian_umum_log.snapshot_aspek_json`
        if ($this->db->tableExists('penilaian_umum_log')) {
            $logRows = $this->db->table('penilaian_umum_log')
                ->select('snapshot_aspek_json')
                ->where('snapshot_aspek_json IS NOT NULL', null, false)
                ->get()
                ->getResultArray();

            foreach ($logRows as $row) {
                $decoded = json_decode((string) ($row['snapshot_aspek_json'] ?? '[]'), true);
                if (! is_array($decoded)) {
                    continue;
                }
                foreach ($decoded as $aspekItem) {
                    $indList = $aspekItem['indikator_teramati'] ?? [];
                    if (! is_array($indList)) {
                        continue;
                    }
                    foreach ($indList as $item) {
                        $indId = (int) ($item['id_indikator'] ?? 0);
                        if ($onlyForId === null || $indId === $onlyForId) {
                            $addUsage($used, $indId, 'log revisi penilaian');
                        }
                    }
                }
            }
        }

        return $used;
    }

    private function getNextUrutan(int $idAspek): int
    {
        $row = $this->db->table($this->table)
            ->selectMax('urutan')
            ->where('id_aspek', $idAspek)
            ->get()
            ->getRowArray();

        return ((int) ($row['urutan'] ?? 0)) + 1;
    }
}

