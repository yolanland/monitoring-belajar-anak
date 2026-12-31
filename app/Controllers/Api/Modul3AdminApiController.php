<?php

namespace App\Controllers\Api;

use CodeIgniter\HTTP\ResponseInterface;

/**
 * Modul3AdminApiController
 *
 * Sesuai revisi arsitektur hak akses:
 * - Admin berperan sebagai pengelola sistem (Guru, Orang Tua, Anak, Kelas, Pengaturan)
 *   dan pemantau READ-ONLY untuk data Modul 3 & Modul 4.
 * - Admin TIDAK memiliki wewenang persetujuan/validasi maupun mengubah data operasional Guru
 *   (indikator, rubrik, periode, penilaian, maupun kegiatan pembelajaran).
 */
class Modul3AdminApiController extends Modul3BaseApiController
{
    /**
     * GET /api/admin/modul3/aspek
     */
    public function aspekIndex(): ResponseInterface
    {
        $onlyActive = $this->parseBoolFlag($this->request->getGet('only_active'));
        $aspek      = $this->aspekModel->getAllAspek($onlyActive, true);

        return $this->jsonSuccess([
            'aspek'     => $aspek,
            'readiness' => $this->aspekModel->getReadinessSummary(),
            'mode'      => 'read_only_monitoring',
        ]);
    }

    /**
     * GET /api/admin/modul3/aspek/(:num)
     */
    public function aspekShow(int $idAspek): ResponseInterface
    {
        $aspek = $this->aspekModel->find($idAspek);
        if (! $aspek) {
            return $this->jsonError('Data aspek perkembangan tidak ditemukan.', 404);
        }

        $aspek['id_aspek']  = (int) $aspek['id_aspek'];
        $aspek['urutan']    = (int) $aspek['urutan'];
        $aspek['is_wajib']  = (int) $aspek['is_wajib'];
        $aspek['is_active'] = (int) $aspek['is_active'];
        $aspek['rubrik']    = $this->aspekModel->decodeRubrik($aspek['rubrik_json'] ?? null);

        return $this->jsonSuccess([
            'aspek'     => $aspek,
            'indikator' => $this->indikatorModel->getAllForGuru($idAspek, true),
            'mode'      => 'read_only_monitoring',
        ]);
    }

    /**
     * GET /api/admin/modul3/indikator
     */
    public function indikatorIndex(): ResponseInterface
    {
        $idAspekRaw      = $this->request->getGet('id_aspek');
        $idAspek         = ($idAspekRaw !== null && $idAspekRaw !== '') ? (int) $idAspekRaw : null;
        $includeInactive = $this->request->getGet('include_inactive') === null
            ? true
            : $this->parseBoolFlag($this->request->getGet('include_inactive'));

        return $this->jsonSuccess([
            'indikator' => $this->indikatorModel->getAllForGuru($idAspek, $includeInactive),
            'mode'      => 'read_only_monitoring',
        ]);
    }

    /**
     * GET /api/admin/modul3/periode
     */
    public function periodeIndex(): ResponseInterface
    {
        $onlyActive  = $this->parseBoolFlag($this->request->getGet('only_active'));
        $tahunAjaran = $this->request->getGet('tahun_ajaran');

        return $this->jsonSuccess([
            'periode' => $this->periodeModel->getAllPeriode(
                $onlyActive,
                $tahunAjaran !== null ? (string) $tahunAjaran : null
            ),
        ]);
    }

    /**
     * POST /api/admin/modul3/periode
     */
    public function periodeStore(): ResponseInterface
    {
        $idAdmin = $this->getActorIdFromToken('id_admin', 'admin_id');
        $input   = $this->getJsonOrPostInput();
        $res     = $this->periodeModel->createPeriodeByAdmin($idAdmin, $input);

        if (! $res['success']) {
            return $this->jsonError($res['message'], 422);
        }

        return $this->jsonSuccess(['periode' => $res['data']], $res['message'], 201);
    }

    /**
     * POST|PUT /api/admin/modul3/periode/(:num)
     */
    public function periodeUpdate(int $id): ResponseInterface
    {
        $idAdmin = $this->getActorIdFromToken('id_admin', 'admin_id');
        $input   = $this->getJsonOrPostInput();
        $res     = $this->periodeModel->updatePeriodeByAdmin($id, $input, $idAdmin);

        if (! $res['success']) {
            return $this->jsonError($res['message'], 422);
        }

        return $this->jsonSuccess(['periode' => $res['data']], $res['message']);
    }

    /**
     * DELETE /api/admin/modul3/periode/(:num)
     */
    public function periodeDelete(int $id): ResponseInterface
    {
        try {
            $res = $this->periodeModel->deletePeriodeSafe($id);
            if (! $res['success']) {
                return $this->jsonError($res['message'], 409);
            }
            return $this->jsonSuccess([], $res['message']);
        } catch (\Throwable $e) {
            return $this->jsonError($e->getMessage(), 409);
        }
    }

    /**
     * GET /api/admin/modul3/penilaian
     */
    public function penilaianIndex(): ResponseInterface
    {
        $filters = [
            'id_anak'       => $this->request->getGet('id_anak'),
            'id_kelas'      => $this->request->getGet('id_kelas'),
            'id_periode'    => $this->request->getGet('id_periode'),
            'id_guru'       => $this->request->getGet('id_guru'),
            'tanggal_mulai' => $this->request->getGet('tanggal_mulai'),
            'tanggal_akhir' => $this->request->getGet('tanggal_akhir'),
        ];

        $headers = $this->penilaianModel->getListByFilter($filters);

        return $this->jsonSuccess([
            'penilaian' => $headers,
            'total'     => count($headers),
            'mode'      => 'read_only_monitoring',
        ]);
    }

    /**
     * GET /api/admin/modul3/penilaian/(:num)
     */
    public function penilaianShow(int $idPenilaian): ResponseInterface
    {
        $detail = $this->penilaianModel->getDetailWithLogs($idPenilaian);
        if (! $detail) {
            return $this->jsonError('Data penilaian tidak ditemukan.', 404);
        }

        $detail['foto_anak_url'] = $this->resolveAnakFotoUrl($detail['foto_anak'] ?? null);

        return $this->jsonSuccess([
            'penilaian' => $detail,
            'mode'      => 'read_only_monitoring',
        ]);
    }

    /**
     * GET /api/admin/modul4/kegiatan (Read-only monitoring Admin)
     */
    public function kegiatanIndex(): ResponseInterface
    {
        $idAspekRaw = $this->request->getGet('id_aspek');
        $idAspek    = ($idAspekRaw !== null && $idAspekRaw !== '') ? (int) $idAspekRaw : null;
        $tingkat    = $this->request->getGet('tingkat_kesulitan');
        $onlyActRaw = $this->request->getGet('only_active');
        $search     = $this->request->getGet('q');
        $semTarget  = $this->request->getGet('semester_target');

        $onlyActive = null;
        if ($onlyActRaw !== null && $onlyActRaw !== '') {
            $onlyActive = $this->parseBoolFlag($onlyActRaw);
        }

        $items = $this->kegiatanModel()->getAllWithRelations(
            $idAspek,
            $tingkat !== null ? (string) $tingkat : null,
            $onlyActive,
            $search !== null ? (string) $search : null,
            $semTarget !== null ? (string) $semTarget : null
        );

        return $this->jsonSuccess([
            'kegiatan' => $items,
            'total'    => count($items),
            'meta'     => [
                'aspek_tersedia' => $this->aspekModel->getAllAspek(true, true),
            ],
        ]);
    }

    /**
     * GET /api/admin/modul4/kegiatan/(:num)
     */
    public function kegiatanShow(int $idKegiatan): ResponseInterface
    {
        $item = $this->kegiatanModel()->getDetailWithRelations($idKegiatan);
        if (! $item) {
            return $this->jsonError('Kegiatan pembelajaran tidak ditemukan.', 404);
        }

        return $this->jsonSuccess([
            'kegiatan' => $item,
        ]);
    }

    /**
     * POST /api/admin/modul4/kegiatan
     */
    public function kegiatanStore(): ResponseInterface
    {
        $idAdmin = $this->getActorIdFromToken('id_admin', 'admin_id');
        $input   = $this->getJsonOrPostInput();
        $res     = $this->kegiatanModel()->createByAdmin($idAdmin, $input);

        if (! $res['success']) {
            return $this->jsonError($res['message'], (int) ($res['code'] ?? 422));
        }

        return $this->jsonSuccess(['kegiatan' => $res['data']], $res['message'], 201);
    }

    /**
     * POST|PUT /api/admin/modul4/kegiatan/(:num)
     */
    public function kegiatanUpdate(int $id): ResponseInterface
    {
        $idAdmin = $this->getActorIdFromToken('id_admin', 'admin_id');
        $input   = $this->getJsonOrPostInput();
        $res     = $this->kegiatanModel()->updateByAdmin($id, $idAdmin, $input);

        if (! $res['success']) {
            return $this->jsonError($res['message'], (int) ($res['code'] ?? 422));
        }

        return $this->jsonSuccess(['kegiatan' => $res['data']], $res['message']);
    }

    /**
     * PATCH|POST /api/admin/modul4/kegiatan/(:num)/status
     */
    public function kegiatanToggleActive(int $id): ResponseInterface
    {
        $idAdmin = $this->getActorIdFromToken('id_admin', 'admin_id');
        $input   = $this->getJsonOrPostInput();
        $active  = array_key_exists('is_active', $input)
            ? $this->parseBoolFlag($input['is_active'])
            : true;

        $res = $this->kegiatanModel()->toggleActiveByAdmin($id, $idAdmin, $active);
        if (! $res['success']) {
            return $this->jsonError($res['message'], (int) ($res['code'] ?? 422));
        }

        return $this->jsonSuccess(['kegiatan' => $res['data']], $res['message']);
    }

    /**
     * DELETE /api/admin/modul4/kegiatan/(:num)
     */
    public function kegiatanDelete(int $id): ResponseInterface
    {
        $res = $this->kegiatanModel()->deleteSafeByGuru($id);
        if (! $res['success']) {
            return $this->jsonError($res['message'], (int) ($res['code'] ?? 409));
        }

        return $this->jsonSuccess([], $res['message']);
    }

    /**
     * GET /api/admin/modul5/periode/(:num)/kegiatan
     */
    public function periodeKegiatanIndex(int $idPeriode): ResponseInterface
    {
        $periode = $this->periodeModel->find($idPeriode);
        if (! $periode) {
            return $this->jsonError('Periode / semester tidak ditemukan.', 404);
        }

        $onlyActive = $this->parseBoolFlag($this->request->getGet('only_active'));
        $konfigModel = new \App\Models\SpkKonfigurasiModel();
        $items = $konfigModel->getKegiatanByPeriode($idPeriode, $onlyActive);

        return $this->jsonSuccess([
            'periode'  => $periode,
            'kegiatan' => $items,
            'total'    => count($items),
        ]);
    }

    /**
     * POST /api/admin/modul5/periode/(:num)/kegiatan
     */
    public function periodeKegiatanAssign(int $idPeriode): ResponseInterface
    {
        $input = $this->getJsonOrPostInput();
        $input['id_periode'] = $idPeriode;

        $konfigModel = new \App\Models\SpkKonfigurasiModel();
        $res = $konfigModel->assignKegiatanToPeriode(0, $input);

        if (! $res['success']) {
            return $this->jsonError($res['message'], (int) ($res['code'] ?? 422));
        }

        return $this->jsonSuccess($res['data'] ?? [], $res['message']);
    }

    /**
     * POST /api/admin/modul5/periode/(:num)/kegiatan/assign-all
     */
    public function periodeKegiatanAssignAll(int $idPeriode): ResponseInterface
    {
        $periode = $this->periodeModel->find($idPeriode);
        if (! $periode) {
            return $this->jsonError('Periode / semester tidak ditemukan.', 404);
        }

        $konfigModel = new \App\Models\SpkKonfigurasiModel();
        $res = $konfigModel->assignAllKegiatanToPeriode($idPeriode);

        if (! $res['success']) {
            return $this->jsonError($res['message'], (int) ($res['code'] ?? 422));
        }

        return $this->jsonSuccess($res['data'] ?? [], $res['message']);
    }

    /**
     * POST /api/admin/modul5/periode/(:num)/kegiatan/bulk
     */
    public function periodeKegiatanBulk(int $idPeriode): ResponseInterface
    {
        $input     = $this->getJsonOrPostInput();
        $action    = (string) ($input['action'] ?? '');
        $relasiIds = is_array($input['relasi_ids'] ?? null) ? $input['relasi_ids'] : [];

        $konfigModel = new \App\Models\SpkKonfigurasiModel();
        $res         = $konfigModel->bulkUpdatePeriodeKegiatan($idPeriode, $action, $relasiIds);

        if (! $res['success']) {
            return $this->jsonError($res['message'], (int) ($res['code'] ?? 422));
        }

        return $this->jsonSuccess($res['data'] ?? [], $res['message']);
    }

    /**
     * DELETE /api/admin/modul5/periode/kegiatan/(:num)
     */
    public function periodeKegiatanRemove(int $idRelasi): ResponseInterface
    {
        $konfigModel = new \App\Models\SpkKonfigurasiModel();
        $res = $konfigModel->removeKegiatanFromPeriode($idRelasi);

        if (! $res['success']) {
            return $this->jsonError($res['message'], (int) ($res['code'] ?? 422));
        }

        return $this->jsonSuccess([], $res['message']);
    }

    /**
     * Penjaga tegas agar Admin tidak mengubah data penilaian atau indikator operasional Guru.
     */
    public function forbiddenOperationalWrite(): ResponseInterface
    {
        return $this->jsonError(
            'Admin hanya berwenang mengelola data master kegiatan pembelajaran dan pengguna sistem, bukan mengubah penilaian atau indikator operasional guru.',
            403
        );
    }
}
