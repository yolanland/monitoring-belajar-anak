<?php

namespace App\Controllers\Api;

use App\Filters\ApiAuthFilter;
use App\Libraries\SawSpkService;
use App\Models\SpkKonfigurasiModel;
use App\Models\SpkPerhitunganModel;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * Modul5BaseApiController
 *
 * Kelas dasar bersama controller API Modul 5 (SPK Rekomendasi Kegiatan SAW)
 * untuk menyatukan model SAW, resolusi aktor Guru/Orang Tua, dan penjaga RBAC kelas/anak.
 */
abstract class Modul5BaseApiController extends Modul3BaseApiController
{
    protected SpkKonfigurasiModel $spkKonfigModel;
    protected SpkPerhitunganModel $spkPerhitunganModel;
    protected SawSpkService $sawService;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->spkKonfigModel      = new SpkKonfigurasiModel();
        $this->spkPerhitunganModel = new SpkPerhitunganModel();
        $this->sawService          = new SawSpkService($this->db);
    }

    protected function resolveValidGuruId(): int
    {
        $idGuru = $this->getActorIdFromToken('id_guru', 'id_guru');
        if ($idGuru <= 0) {
            return 0;
        }

        $exists = $this->db->table('guru')->where('id_guru', $idGuru)->countAllResults();

        return $exists > 0 ? $idGuru : 0;
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function getAssignedKelasList(int $idGuru): array
    {
        $rows = $this->db->table('kelas k')
            ->select('k.id_kelas, k.nama_kelas')
            ->join('kelas_guru kg', 'k.id_kelas = kg.id_kelas', 'inner')
            ->where('kg.id_guru', $idGuru)
            ->distinct()
            ->orderBy('k.nama_kelas', 'ASC')
            ->get()
            ->getResultArray();

        foreach ($rows as &$row) {
            $row['id_kelas'] = (int) $row['id_kelas'];
        }
        unset($row);

        return $rows;
    }

    /**
     * @return list<int>
     */
    protected function getAssignedKelasIds(int $idGuru): array
    {
        $kelas = $this->getAssignedKelasList($idGuru);

        return array_values(array_map(static fn (array $r): int => (int) $r['id_kelas'], $kelas));
    }

    protected function guruHasKelasAccess(int $idGuru, int $idKelas): bool
    {
        if ($idGuru <= 0 || $idKelas <= 0) {
            return false;
        }

        return in_array($idKelas, $this->getAssignedKelasIds($idGuru), true);
    }

    protected function guruHasStudentAccess(int $idGuru, int $idAnak): bool
    {
        if ($idGuru <= 0 || $idAnak <= 0) {
            return false;
        }

        $row = $this->db->table('anak a')
            ->select('a.id_anak')
            ->join('kelas_guru kg', 'a.id_kelas = kg.id_kelas', 'inner')
            ->where('a.id_anak', $idAnak)
            ->where('kg.id_guru', $idGuru)
            ->limit(1)
            ->get()
            ->getRowArray();

        return $row !== null;
    }

    protected function childExists(int $idAnak): bool
    {
        if ($idAnak <= 0) {
            return false;
        }

        return $this->db->table('anak')->where('id_anak', $idAnak)->countAllResults() > 0;
    }

    /**
     * @return ?array<string, mixed>
     */
    protected function resolveConnectedChild(): ?array
    {
        $curr   = ApiAuthFilter::$currentUser ?? [];
        $idAnak = (int) ($curr['id_anak'] ?? $curr['id'] ?? session('id_anak') ?? 0);
        $idOrtu = (int) ($curr['id_ortu'] ?? session('id_ortu') ?? 0);

        if ($idAnak <= 0) {
            return null;
        }

        $row = $this->db->table('anak a')
            ->select('a.id_anak, a.id_ortu, a.id_kelas, a.nama_anak, a.nomor_induk, a.nisn, a.jenis_kelamin, a.tempat_lahir, a.tanggal_lahir, a.foto, k.nama_kelas')
            ->join('kelas k', 'a.id_kelas = k.id_kelas', 'left')
            ->where('a.id_anak', $idAnak)
            ->get()
            ->getRowArray();

        if (! $row) {
            return null;
        }

        if ($idOrtu > 0 && (int) ($row['id_ortu'] ?? 0) !== $idOrtu) {
            return null;
        }

        $row['id_anak']  = (int) $row['id_anak'];
        $row['id_ortu']  = (int) ($row['id_ortu'] ?? 0);
        $row['id_kelas'] = $row['id_kelas'] !== null ? (int) $row['id_kelas'] : null;
        $row['foto_url'] = $this->resolveAnakFotoUrl($row['foto'] ?? null);

        return $row;
    }

    protected function guardRequestedAnakParam(int $connectedIdAnak): ?ResponseInterface
    {
        $reqAnak = $this->request->getGet('id_anak');
        if ($reqAnak !== null && trim((string) $reqAnak) !== '' && (int) $reqAnak !== $connectedIdAnak) {
            return $this->jsonError('Akses ditolak. Anda hanya dapat melihat rekomendasi perkembangan anak Anda sendiri.', 403);
        }

        return null;
    }

    /**
     * Ambil satu periode penilaian aktif pertama (karena `getActivePeriode()` mengembalikan array daftar).
     *
     * @return ?array<string, mixed>
     */
    protected function resolveFirstActivePeriode(): ?array
    {
        $rows = $this->periodeModel->getActivePeriode();
        if (empty($rows)) {
            return null;
        }

        if (isset($rows['id_periode'])) {
            return $rows;
        }

        return is_array($rows[0] ?? null) ? $rows[0] : null;
    }

    /**
     * Petakan pesan hasil error model/service ke kode status HTTP yang sesuai.
     */
    protected function resolveErrorHttpCode(string $message, int $defaultCode = 422): int
    {
        if (str_contains($message, 'tidak ditemukan')) {
            return 404;
        }
        if (str_contains($message, 'sudah ada') || str_contains($message, 'sudah dipakai') || str_contains($message, 'Riwayat')) {
            return 409;
        }

        return $defaultCode;
    }
}

