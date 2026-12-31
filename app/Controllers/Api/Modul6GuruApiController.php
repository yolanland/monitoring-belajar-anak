<?php

namespace App\Controllers\Api;

use App\Models\RingkasanRekomendasiKelasModel;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * Modul6GuruApiController
 *
 * Endpoint REST API Modul 6 (Ringkasan Rekomendasi Kelas) khusus untuk role Guru (`filter => api_auth:guru`).
 * Seluruh endpoint dibatasi ketat hanya untuk kelas yang diampu Guru (`kelas_guru`).
 */
class Modul6GuruApiController extends Modul5BaseApiController
{
    protected RingkasanRekomendasiKelasModel $ringkasanModel;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        $this->ringkasanModel = new RingkasanRekomendasiKelasModel($this->db);
    }

    /**
     * GET /api/guru/modul6/filter-options
     *
     * Mengembalikan daftar Tahun Ajaran, Semester, Periode Penilaian,
     * dan daftar Kelas yang menjadi tanggung jawab Guru login.
     */
    public function filterOptions(): ResponseInterface
    {
        $idGuru = $this->resolveValidGuruId();
        if ($idGuru <= 0) {
            return $this->jsonError('Akun Guru tidak valid.', 401);
        }

        $options = $this->ringkasanModel->getFilterOptionsForGuru($idGuru);

        return $this->jsonSuccess($options, 'Opsi filter Ringkasan Rekomendasi Kelas berhasil dimuat.');
    }

    /**
     * GET /api/guru/modul6/ringkasan-kelas
     *
     * Query Params:
     * - id_kelas      (opsional, default ke kelas pertama yang diampu Guru; 403 bila di luar kelas Guru)
     * - tahun_ajaran  (opsional, contoh: 2026/2027)
     * - semester      (opsional, contoh: Ganjil | Genap)
     * - id_periode    (opsional)
     * - q             (opsional, pencarian nama kegiatan atau nama anak)
     */
    public function ringkasanKelas(): ResponseInterface
    {
        $idGuru = $this->resolveValidGuruId();
        if ($idGuru <= 0) {
            return $this->jsonError('Akun Guru tidak valid.', 401);
        }

        $assignedIds = $this->getAssignedKelasIds($idGuru);
        if (empty($assignedIds)) {
            return $this->jsonSuccess([
                'kelas_diampu'               => [],
                'kelas'                      => null,
                'periode'                    => null,
                'statistik'                  => [
                    'total_anak_kelas'             => 0,
                    'anak_punya_rekomendasi_final' => 0,
                    'anak_belum_dihitung_spk'      => 0,
                    'total_rekomendasi_final'      => 0,
                    'total_kegiatan_muncul'        => 0,
                    'jumlah_seri_belum_konfirmasi' => 0,
                    'jumlah_belum_tersedia'        => 0,
                    'anak_menunggu_konfirmasi'     => 0,
                    'anak_belum_tersedia'          => 0,
                ],
                'kegiatan_teratas_per_aspek' => [],
                'ringkasan_aspek'            => [],
            ], 'Anda belum memiliki kelas yang diampu.');
        }

        $reqKelas = $this->request->getGet('id_kelas');
        $idKelas  = ($reqKelas !== null && trim((string) $reqKelas) !== '')
            ? (int) $reqKelas
            : $assignedIds[0];

        // Pembatasan akses ketat: Guru hanya boleh mengakses kelas yang diampunya
        if ($idKelas <= 0 || ! $this->guruHasKelasAccess($idGuru, $idKelas)) {
            return $this->jsonError(
                'Akses ditolak. Anda hanya dapat melihat ringkasan rekomendasi untuk kelas yang Anda ampu.',
                403
            );
        }

        $tahunAjaran = $this->request->getGet('tahun_ajaran');
        $semester    = $this->request->getGet('semester');
        $idPeriode   = $this->request->getGet('id_periode') ? (int) $this->request->getGet('id_periode') : null;
        $search      = $this->request->getGet('q');

        $data = $this->ringkasanModel->getRingkasanKelas(
            $idKelas,
            $tahunAjaran !== null ? (string) $tahunAjaran : null,
            $semester !== null ? (string) $semester : null,
            $idPeriode,
            $search !== null ? (string) $search : null
        );

        $filterOpts           = $this->ringkasanModel->getFilterOptionsForGuru($idGuru);
        $data['kelas_diampu'] = $filterOpts['kelas_diampu'];

        return $this->jsonSuccess($data, 'Ringkasan rekomendasi kelas berhasil dimuat.');
    }

    /**
     * GET /api/guru/modul6/ringkasan-kelas/detail
     *
     * Query Params:
     * - id_kelas      (wajib, harus termasuk kelas yang diampu Guru)
     * - id_aspek      (wajib)
     * - id_kegiatan   (wajib)
     * - tahun_ajaran  (opsional)
     * - semester      (opsional)
     * - id_periode    (opsional)
     */
    public function detailKegiatan(): ResponseInterface
    {
        $idGuru = $this->resolveValidGuruId();
        if ($idGuru <= 0) {
            return $this->jsonError('Akun Guru tidak valid.', 401);
        }

        $idKelas    = (int) ($this->request->getGet('id_kelas') ?? 0);
        $idAspek    = (int) ($this->request->getGet('id_aspek') ?? 0);
        $idKegiatan = (int) ($this->request->getGet('id_kegiatan') ?? 0);

        if ($idKelas <= 0 || $idAspek <= 0 || $idKegiatan <= 0) {
            return $this->jsonError('Parameter id_kelas, id_aspek, dan id_kegiatan wajib diisi.', 400);
        }

        if (! $this->guruHasKelasAccess($idGuru, $idKelas)) {
            return $this->jsonError(
                'Akses ditolak. Anda tidak memiliki kewenangan melihat detail anak di luar kelas Anda.',
                403
            );
        }

        $tahunAjaran = $this->request->getGet('tahun_ajaran');
        $semester    = $this->request->getGet('semester');
        $idPeriode   = $this->request->getGet('id_periode') ? (int) $this->request->getGet('id_periode') : null;

        $detail = $this->ringkasanModel->getDetailKegiatanAnak(
            $idKelas,
            $idAspek,
            $idKegiatan,
            $tahunAjaran !== null ? (string) $tahunAjaran : null,
            $semester !== null ? (string) $semester : null,
            $idPeriode
        );

        if (! $detail) {
            return $this->jsonError('Detail kegiatan pada aspek dan periode tersebut tidak ditemukan.', 404);
        }

        return $this->jsonSuccess($detail, 'Detail daftar anak untuk kegiatan berhasil dimuat.');
    }
}
