<?php

namespace App\Controllers\Api;

use CodeIgniter\HTTP\ResponseInterface;

/**
 * Modul5AdminApiController
 *
 * Endpoint REST API Modul 5 khusus role Admin (`filter => api_auth:admin`):
 * - Bersifat READ-ONLY MONITORING atas konfigurasi SPK SAW, pemetaan semester, matriks alternatif, dan riwayat rekomendasi.
 * - Admin DILARANG menambah/mengubah bobot, kriteria, pemetaan skor, nilai alternatif, maupun memicu perhitungan SAW (`403`).
 */
class Modul5AdminApiController extends Modul5BaseApiController
{
    /**
     * GET /api/admin/modul5/konfigurasi
     */
    public function konfigurasiIndex(): ResponseInterface
    {
        $idPeriode = $this->request->getGet('id_periode') ? (int) $this->request->getGet('id_periode') : null;
        $configs   = $this->spkKonfigModel->getAllConfigurations($idPeriode);

        return $this->jsonSuccess([
            'konfigurasi' => $configs,
            'total'       => count($configs),
            'mode'        => 'read_only_monitoring',
        ]);
    }

    /**
     * GET /api/admin/modul5/konfigurasi/(:num)
     */
    public function konfigurasiShow($id = null): ResponseInterface
    {
        $idKonfig = (int) $id;
        if ($idKonfig <= 0) {
            return $this->jsonError('ID konfigurasi tidak valid.', 400);
        }

        $detail = $this->spkKonfigModel->getConfigurationDetail($idKonfig);
        if (! $detail) {
            return $this->jsonError('Konfigurasi SPK SAW tidak ditemukan.', 404);
        }

        return $this->jsonSuccess([
            'konfigurasi' => $detail,
            'mode'        => 'read_only_monitoring',
        ]);
    }

    /**
     * GET /api/admin/modul5/periode/(:num)/kegiatan
     */
    public function periodeKegiatanIndex($id = null): ResponseInterface
    {
        $idPeriode = (int) $id;
        if ($idPeriode <= 0) {
            return $this->jsonError('ID periode tidak valid.', 400);
        }

        $periode = $this->periodeModel->find($idPeriode);
        if (! $periode) {
            return $this->jsonError('Periode penilaian tidak ditemukan.', 404);
        }

        $onlyActive = $this->parseBoolFlag($this->request->getGet('only_active'));
        $items      = $this->spkKonfigModel->getKegiatanByPeriode($idPeriode, $onlyActive);

        return $this->jsonSuccess([
            'periode'  => $periode,
            'kegiatan' => $items,
            'total'    => count($items),
            'mode'     => 'read_only_monitoring',
        ]);
    }

    /**
     * GET /api/admin/modul5/konfigurasi/(:num)/alternatif-nilai
     */
    public function alternatifMatrix($id = null): ResponseInterface
    {
        $idKonfig = (int) $id;
        if ($idKonfig <= 0) {
            return $this->jsonError('ID konfigurasi tidak valid.', 400);
        }

        $idPeriode = $this->request->getGet('id_periode') ? (int) $this->request->getGet('id_periode') : null;
        $idAspek   = $this->request->getGet('id_aspek') ? (int) $this->request->getGet('id_aspek') : null;

        $konfig = $this->spkKonfigModel->getConfigurationDetail($idKonfig);
        if (! $konfig) {
            return $this->jsonError('Konfigurasi SPK SAW tidak ditemukan.', 404);
        }

        $rows = $this->spkKonfigModel->getAlternatifMatrix($idKonfig, $idPeriode, $idAspek);

        return $this->jsonSuccess([
            'id_konfigurasi'    => $idKonfig,
            'id_periode'        => $idPeriode,
            'id_aspek'          => $idAspek,
            'konfigurasi'       => $konfig,
            'alternatif_matrix' => $rows,
            'total'             => count($rows),
            'mode'              => 'read_only_monitoring',
        ]);
    }

    /**
     * GET /api/admin/modul5/riwayat
     */
    public function riwayatIndex(): ResponseInterface
    {
        $filters = [
            'id_anak'            => $this->request->getGet('id_anak') ?: null,
            'id_periode'         => $this->request->getGet('id_periode') ?: null,
            'id_kelas'           => $this->request->getGet('id_kelas') ?: null,
            'status_perhitungan' => $this->request->getGet('status_perhitungan') ?: null,
            'only_latest'        => $this->request->getGet('only_latest') !== null
                ? $this->parseBoolFlag($this->request->getGet('only_latest'))
                : null,
        ];

        $list = $this->spkPerhitunganModel->getHistoryList($filters);

        return $this->jsonSuccess([
            'riwayat' => $list,
            'total'   => count($list),
            'mode'    => 'read_only_monitoring',
        ]);
    }

    /**
     * GET /api/admin/modul5/perhitungan/(:num)
     */
    public function perhitunganShow($id = null): ResponseInterface
    {
        $idPerhitungan = (int) $id;
        if ($idPerhitungan <= 0) {
            return $this->jsonError('ID perhitungan tidak valid.', 400);
        }

        $detail = $this->spkPerhitunganModel->getPerhitunganDetail($idPerhitungan, true);
        if (! $detail) {
            return $this->jsonError('Riwayat perhitungan SPK SAW tidak ditemukan.', 404);
        }

        return $this->jsonSuccess([
            'perhitungan' => $detail,
            'mode'        => 'read_only_monitoring',
        ]);
    }

    /**
     * GET /api/admin/modul5/anak/(:num)/rekomendasi
     */
    public function anakRekomendasi($id = null): ResponseInterface
    {
        $idAnak = (int) $id;
        if ($idAnak <= 0) {
            return $this->jsonError('ID anak tidak valid.', 400);
        }

        if (! $this->childExists($idAnak)) {
            return $this->jsonError('Data anak tidak ditemukan.', 404);
        }

        $idPeriode = $this->request->getGet('id_periode') ? (int) $this->request->getGet('id_periode') : null;
        if (! $idPeriode) {
            $activePeriode = $this->resolveFirstActivePeriode();
            $idPeriode     = $activePeriode ? (int) $activePeriode['id_periode'] : 0;
        }

        if ($idPeriode <= 0) {
            return $this->jsonSuccess([
                'perhitungan' => null,
                'rekomendasi' => [],
                'mode'        => 'read_only_monitoring',
            ], 'Belum ada periode penilaian aktif.');
        }

        $latest = $this->spkPerhitunganModel->getLatestForAnakPeriode($idAnak, $idPeriode, true);

        return $this->jsonSuccess([
            'perhitungan' => $latest,
            'rekomendasi' => $latest['hasil_aspek'] ?? [],
            'mode'        => 'read_only_monitoring',
        ]);
    }

    /**
     * Blokir tegas seluruh operasi tulis Admin pada Modul 5.
     */
    public function forbiddenWrite(): ResponseInterface
    {
        return $this->jsonError(
            'Admin hanya memiliki akses monitoring (read-only) pada Modul 5 SPK SAW dan tidak berwenang mengubah bobot, kriteria, pemetaan skor, nilai alternatif, maupun memicu perhitungan.',
            403
        );
    }
}

