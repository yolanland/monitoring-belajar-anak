<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * AnakTahunAjaranModel
 *
 * Menyimpan riwayat tahun ajaran & kelas per anak (Tahun ke-1 & Tahun ke-2)
 * sesuai aturan TKA PAUDQU Nurul Yaqin:
 * - Program 1 Tahun: 1 tahun ajaran (2 semester), lalu lulus.
 * - Program 2 Tahun:
 *   - Masuk Kelas A (Tahun ke-1) → Tahun ke-2 naik ke Kelas B.
 *   - Masuk Kelas B (Tahun ke-1) → Tahun ke-2 tetap di Kelas B.
 */
class AnakTahunAjaranModel extends Model
{
    protected $table            = 'anak_tahun_ajaran';
    protected $primaryKey       = 'id_riwayat';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';

    protected $allowedFields = [
        'id_anak',
        'tahun_ajaran',
        'id_kelas',
        'nama_kelas_snapshot',
        'tahun_ke',
        'status',
        'catatan',
    ];

    public function isTableReady(): bool
    {
        return $this->db->tableExists($this->table);
    }

    /**
     * Ambil seluruh riwayat tahun ajaran satu anak (urutan Tahun ke-1 -> Tahun ke-2).
     *
     * @return list<array<string, mixed>>
     */
    public function getByAnak(int $idAnak): array
    {
        if (! $this->isTableReady() || $idAnak <= 0) {
            return [];
        }

        $rows = $this->db->table($this->table . ' r')
            ->select('r.*, k.nama_kelas AS nama_kelas_live')
            ->join('kelas k', 'r.id_kelas = k.id_kelas', 'left')
            ->where('r.id_anak', $idAnak)
            ->orderBy('r.tahun_ke', 'ASC')
            ->orderBy('r.id_riwayat', 'ASC')
            ->get()
            ->getResultArray();

        foreach ($rows as &$r) {
            $r['id_riwayat'] = (int) $r['id_riwayat'];
            $r['id_anak']    = (int) $r['id_anak'];
            $r['id_kelas']   = $r['id_kelas'] !== null ? (int) $r['id_kelas'] : null;
            $r['tahun_ke']   = (int) $r['tahun_ke'];
            $r['nama_kelas'] = ! empty($r['nama_kelas_snapshot'])
                ? (string) $r['nama_kelas_snapshot']
                : (! empty($r['nama_kelas_live']) ? (string) $r['nama_kelas_live'] : '-');
        }
        unset($r);

        return $rows;
    }

    /**
     * Pastikan baris Tahun ke-1 tercatat saat anak baru dibuat.
     */
    public function recordInitialYear(
        int $idAnak,
        string $tahunAjaran,
        ?int $idKelas,
        string $anakStatus = 'aktif'
    ): void {
        if (! $this->isTableReady() || $idAnak <= 0) {
            return;
        }

        $ta = trim($tahunAjaran);
        if ($ta === '') {
            $ta = $this->resolveDefaultTahunAjaran();
        }

        $namaKelas = $this->resolveNamaKelas($idKelas);
        $status    = strtolower($anakStatus) === 'aktif' ? 'aktif' : 'selesai';

        $existing = $this->db->table($this->table)
            ->where('id_anak', $idAnak)
            ->where('tahun_ke', 1)
            ->get()
            ->getRowArray();

        $nowSql = date('Y-m-d H:i:s');
        if ($existing) {
            $this->db->table($this->table)
                ->where('id_riwayat', (int) $existing['id_riwayat'])
                ->update([
                    'tahun_ajaran'        => $ta,
                    'id_kelas'            => $idKelas,
                    'nama_kelas_snapshot' => $namaKelas,
                    'updated_at'          => $nowSql,
                ]);
            return;
        }

        $this->db->table($this->table)->insert([
            'id_anak'             => $idAnak,
            'tahun_ajaran'        => $ta,
            'id_kelas'            => $idKelas,
            'nama_kelas_snapshot' => $namaKelas,
            'tahun_ke'            => 1,
            'status'              => $status,
            'catatan'             => 'Pendaftaran awal (Tahun ke-1)',
            'created_at'          => $nowSql,
            'updated_at'          => $nowSql,
        ]);
    }

    /**
     * Sinkronisasi baris tahun berjalan saat Admin mengedit kelas / tahun ajaran anak.
     */
    public function syncCurrentYearOnUpdate(
        int $idAnak,
        ?string $tahunAjaranMasuk,
        ?int $idKelas,
        string $anakStatus
    ): void {
        if (! $this->isTableReady() || $idAnak <= 0) {
            return;
        }

        $rows = $this->getByAnak($idAnak);
        if (empty($rows)) {
            $this->recordInitialYear($idAnak, (string) ($tahunAjaranMasuk ?? ''), $idKelas, $anakStatus);
            return;
        }

        $latest    = $rows[count($rows) - 1];
        $namaKelas = $this->resolveNamaKelas($idKelas);
        $nowSql    = date('Y-m-d H:i:s');

        $update = [
            'id_kelas'            => $idKelas,
            'nama_kelas_snapshot' => $namaKelas,
            'status'              => strtolower($anakStatus) === 'aktif' ? 'aktif' : 'selesai',
            'updated_at'          => $nowSql,
        ];

        // Jika masih Tahun ke-1 dan tahun_ajaran_masuk diedit, ikut perbarui tahun_ajaran baris Tahun ke-1
        if ((int) $latest['tahun_ke'] === 1 && $tahunAjaranMasuk !== null && trim($tahunAjaranMasuk) !== '') {
            $update['tahun_ajaran'] = trim($tahunAjaranMasuk);
        }

        $this->db->table($this->table)
            ->where('id_riwayat', (int) $latest['id_riwayat'])
            ->update($update);
    }

    /**
     * Sinkronisasi status aktif/selesai saat status siswa diubah cepat (Lulus / Keluar / Aktifkan).
     */
    public function syncStatusChange(int $idAnak, string $newAnakStatus): void
    {
        if (! $this->isTableReady() || $idAnak <= 0) {
            return;
        }

        $nowSql = date('Y-m-d H:i:s');
        if (strtolower($newAnakStatus) !== 'aktif') {
            $this->db->table($this->table)
                ->where('id_anak', $idAnak)
                ->where('status', 'aktif')
                ->update([
                    'status'     => 'selesai',
                    'updated_at' => $nowSql,
                ]);
            return;
        }

        // Aktifkan kembali baris tahun terbaru
        $latest = $this->db->table($this->table)
            ->where('id_anak', $idAnak)
            ->orderBy('tahun_ke', 'DESC')
            ->orderBy('id_riwayat', 'DESC')
            ->get()
            ->getRowArray();

        if ($latest) {
            $this->db->table($this->table)
                ->where('id_riwayat', (int) $latest['id_riwayat'])
                ->update([
                    'status'     => 'aktif',
                    'updated_at' => $nowSql,
                ]);
        }
    }

    /**
     * Proses naik ke Tahun Ajaran Kedua (untuk anak Program 2 Tahun):
     * - Menutup Tahun ke-1 menjadi `selesai`
     * - Menambahkan baris Tahun ke-2 (Kelas A → Kelas B, atau Kelas B → tetap Kelas B)
     * - Memperbarui `anak.id_kelas` dan memastikan `anak.program_tk = '2_tahun'`
     *
     * @return array{success: bool, code?: int, message: string, data?: array<string, mixed>}
     */
    public function promoteToSecondYear(
        int $idAnak,
        string $tahunAjaranBaru,
        int $idKelasBaru,
        ?string $catatan = null
    ): array {
        if (! $this->isTableReady()) {
            return ['success' => false, 'code' => 500, 'message' => 'Tabel riwayat tahun ajaran belum tersedia.'];
        }

        $tahunAjaranBaru = trim($tahunAjaranBaru);
        if ($tahunAjaranBaru === '') {
            return ['success' => false, 'code' => 422, 'message' => 'Tahun ajaran baru wajib diisi (contoh: 2027/2028).'];
        }

        if ($idKelasBaru <= 0) {
            return ['success' => false, 'code' => 422, 'message' => 'Kelas tujuan untuk Tahun ke-2 wajib dipilih.'];
        }

        $anak = $this->db->table('anak')->where('id_anak', $idAnak)->get()->getRowArray();
        if (! $anak) {
            return ['success' => false, 'code' => 404, 'message' => 'Data anak tidak ditemukan.'];
        }

        if (strtolower((string) ($anak['status'] ?? 'aktif')) !== 'aktif') {
            return ['success' => false, 'code' => 422, 'message' => 'Hanya siswa berstatus Aktif yang dapat dilanjutkan ke Tahun ke-2.'];
        }

        $kelasBaru = $this->db->table('kelas')->where('id_kelas', $idKelasBaru)->get()->getRowArray();
        if (! $kelasBaru) {
            return ['success' => false, 'code' => 404, 'message' => 'Kelas tujuan tidak ditemukan.'];
        }

        // Pastikan baris Tahun ke-1 sudah tercatat
        $riwayat = $this->getByAnak($idAnak);
        if (empty($riwayat)) {
            $this->recordInitialYear(
                $idAnak,
                (string) ($anak['tahun_ajaran_masuk'] ?? ''),
                ! empty($anak['id_kelas']) ? (int) $anak['id_kelas'] : null,
                'aktif'
            );
            $riwayat = $this->getByAnak($idAnak);
        }

        foreach ($riwayat as $r) {
            if ((int) $r['tahun_ke'] >= 2) {
                return [
                    'success' => false,
                    'code'    => 409,
                    'message' => 'Siswa ini sudah tercatat berada di Tahun Ajaran Kedua (' . $r['tahun_ajaran'] . ' — ' . $r['nama_kelas'] . ').',
                ];
            }
            if (strtolower(trim((string) $r['tahun_ajaran'])) === strtolower($tahunAjaranBaru)) {
                return [
                    'success' => false,
                    'code'    => 422,
                    'message' => 'Tahun ajaran kedua harus berbeda dari tahun ajaran pertama (' . $r['tahun_ajaran'] . ').',
                ];
            }
        }

        $tahunPertama = $riwayat[0];
        $kelasAsal    = (string) ($tahunPertama['nama_kelas'] ?? '-');
        $kelasTujuan  = (string) $kelasBaru['nama_kelas'];
        $defaultNote  = (strtolower($kelasAsal) === strtolower($kelasTujuan))
            ? 'Lanjut Tahun ke-2 (Tetap di ' . $kelasTujuan . ')'
            : 'Lanjut Tahun ke-2 (Naik dari ' . $kelasAsal . ' ke ' . $kelasTujuan . ')';

        $nowSql = date('Y-m-d H:i:s');
        $this->db->transBegin();
        try {
            // 1. Tutup Tahun ke-1 menjadi selesai
            $this->db->table($this->table)
                ->where('id_anak', $idAnak)
                ->where('tahun_ke', 1)
                ->update([
                    'status'     => 'selesai',
                    'updated_at' => $nowSql,
                ]);

            // 2. Tambahkan baris Tahun ke-2
            $this->db->table($this->table)->insert([
                'id_anak'             => $idAnak,
                'tahun_ajaran'        => substr($tahunAjaranBaru, 0, 20),
                'id_kelas'            => $idKelasBaru,
                'nama_kelas_snapshot' => $kelasTujuan,
                'tahun_ke'            => 2,
                'status'              => 'aktif',
                'catatan'             => ($catatan !== null && trim($catatan) !== '') ? substr(trim($catatan), 0, 255) : $defaultNote,
                'created_at'          => $nowSql,
                'updated_at'          => $nowSql,
            ]);

            // 3. Update kelas aktif anak & pastikan program_tk = 2_tahun
            $anakUpdate = ['id_kelas' => $idKelasBaru];
            if ($this->db->fieldExists('program_tk', 'anak')) {
                $anakUpdate['program_tk'] = '2_tahun';
            }
            $this->db->table('anak')->where('id_anak', $idAnak)->update($anakUpdate);

            if ($this->db->transStatus() === false) {
                throw new \RuntimeException('Gagal menyimpan perubahan tahun ajaran kedua.');
            }
            $this->db->transCommit();

            return [
                'success' => true,
                'code'    => 200,
                'message' => 'Siswa "' . $anak['nama_anak'] . '" berhasil dilanjutkan ke Tahun ke-2 (' . $tahunAjaranBaru . ' — ' . $kelasTujuan . ').',
                'data'    => [
                    'riwayat_tahun_ajaran' => $this->getByAnak($idAnak),
                ],
            ];
        } catch (\Throwable $e) {
            $this->db->transRollback();
            return [
                'success' => false,
                'code'    => 500,
                'message' => $e->getMessage(),
            ];
        }
    }

    private function resolveNamaKelas(?int $idKelas): ?string
    {
        if (! $idKelas || $idKelas <= 0) {
            return null;
        }
        $row = $this->db->table('kelas')->select('nama_kelas')->where('id_kelas', $idKelas)->get()->getRowArray();
        return $row ? (string) $row['nama_kelas'] : null;
    }

    private function resolveDefaultTahunAjaran(): string
    {
        if ($this->db->tableExists('periode_penilaian')) {
            $row = $this->db->table('periode_penilaian')
                ->select('tahun_ajaran')
                ->orderBy('is_active', 'DESC')
                ->orderBy('id_periode', 'DESC')
                ->get()
                ->getRowArray();
            if (! empty($row['tahun_ajaran'])) {
                return (string) $row['tahun_ajaran'];
            }
        }
        return date('Y') . '/' . (date('Y') + 1);
    }
}
