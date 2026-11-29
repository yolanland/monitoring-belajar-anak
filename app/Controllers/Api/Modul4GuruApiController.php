<?php

namespace App\Controllers\Api;

use App\Models\KegiatanModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Modul4GuruApiController
 *
 * Controller REST API untuk Guru sebagai pengelola utama Modul 4 (Kegiatan Pembelajaran)
 * serta monitoring SPK/SAW & rekomendasi berbasis kelas yang diampu.
 */
class Modul4GuruApiController extends Modul3BaseApiController
{
    /**
     * GET /api/guru/modul4/kegiatan
     */
    public function index(): ResponseInterface
    {
        $idAspekRaw = $this->request->getGet('id_aspek');
        $idAspek    = ($idAspekRaw !== null && $idAspekRaw !== '') ? (int) $idAspekRaw : null;
        $tingkat    = $this->request->getGet('tingkat_kesulitan');
        $onlyActRaw = $this->request->getGet('only_active');
        $search     = $this->request->getGet('q');

        $onlyActive = null;
        if ($onlyActRaw !== null && $onlyActRaw !== '') {
            $onlyActive = $this->parseBoolFlag($onlyActRaw);
        }

        $items = $this->kegiatanModel()->getAllWithRelations(
            $idAspek,
            $tingkat !== null ? (string) $tingkat : null,
            $onlyActive,
            $search !== null ? (string) $search : null
        );

        return $this->jsonSuccess([
            'kegiatan' => $items,
            'meta'     => [
                'aspek_tersedia'          => $this->aspekModel->getMandatoryActiveAspek(),
                'tingkat_kesulitan_valid' => KegiatanModel::TINGKAT_KESULITAN_VALID,
            ],
        ]);
    }

    /**
     * GET /api/guru/modul4/kegiatan/(:num)
     */
    public function show(int $id): ResponseInterface
    {
        $item = $this->kegiatanModel()->getDetailWithRelations($id);
        if (! $item) {
            return $this->jsonError('Kegiatan pembelajaran tidak ditemukan.', 404);
        }

        return $this->jsonSuccess(['kegiatan' => $item]);
    }

    /**
     * POST /api/guru/modul4/kegiatan
     */
    public function store(): ResponseInterface
    {
        $idGuru = $this->getActorIdFromToken('id_guru', 'guru_id');
        if ($idGuru <= 0) {
            return $this->jsonError('Identitas guru tidak valid.', 401);
        }

        $input = $this->getJsonOrPostInput();
        $res   = $this->kegiatanModel()->createByGuru($idGuru, $input);

        if (! $res['success']) {
            return $this->jsonError($res['message'], (int) ($res['code'] ?? 422));
        }

        return $this->jsonSuccess(['kegiatan' => $res['data']], $res['message'], 201);
    }

    /**
     * POST|PUT /api/guru/modul4/kegiatan/(:num)
     */
    public function update(int $id): ResponseInterface
    {
        $idGuru = $this->getActorIdFromToken('id_guru', 'guru_id');
        if ($idGuru <= 0) {
            return $this->jsonError('Identitas guru tidak valid.', 401);
        }

        $input = $this->getJsonOrPostInput();
        $res   = $this->kegiatanModel()->updateByGuru($id, $idGuru, $input);

        if (! $res['success']) {
            return $this->jsonError($res['message'], (int) ($res['code'] ?? 422));
        }

        return $this->jsonSuccess(['kegiatan' => $res['data']], $res['message']);
    }

    /**
     * PATCH|POST /api/guru/modul4/kegiatan/(:num)/status
     */
    public function toggleActive(int $id): ResponseInterface
    {
        $idGuru = $this->getActorIdFromToken('id_guru', 'guru_id');
        if ($idGuru <= 0) {
            return $this->jsonError('Identitas guru tidak valid.', 401);
        }

        $input  = $this->getJsonOrPostInput();
        $active = array_key_exists('is_active', $input)
            ? $this->parseBoolFlag($input['is_active'])
            : true;

        $res = $this->kegiatanModel()->toggleActiveByGuru($id, $idGuru, $active);
        if (! $res['success']) {
            return $this->jsonError($res['message'], (int) ($res['code'] ?? 422));
        }

        return $this->jsonSuccess(['kegiatan' => $res['data']], $res['message']);
    }

    /**
     * DELETE /api/guru/modul4/kegiatan/(:num)
     */
    public function delete(int $id): ResponseInterface
    {
        $res = $this->kegiatanModel()->deleteSafeByGuru($id);
        if (! $res['success']) {
            return $this->jsonError($res['message'], (int) ($res['code'] ?? 409));
        }

        return $this->jsonSuccess([], $res['message']);
    }

    /**
     * GET /api/guru/modul4/spk-rekomendasi
     *
     * Menampilkan kesiapan data SPK 7 aspek untuk anak/kelas yang diampu Guru,
     * daftar alternatif kegiatan Modul 4 yang aktif, dan riwayat rekomendasi
     * apabila tabel Modul 5 (SAW) telah tersedia (tanpa menghitung SAW di sini).
     */
    public function spkRekomendasi(): ResponseInterface
    {
        $idGuru = $this->getActorIdFromToken('id_guru', 'guru_id');
        if ($idGuru <= 0) {
            return $this->jsonError('Identitas guru tidak valid.', 401);
        }

        $kelasRows = $this->db->table('kelas_guru kg')
            ->select('k.id_kelas, k.nama_kelas')
            ->join('kelas k', 'kg.id_kelas = k.id_kelas', 'inner')
            ->where('kg.id_guru', $idGuru)
            ->orderBy('k.nama_kelas', 'ASC')
            ->get()
            ->getResultArray();

        $allowedKelasIds = array_map(static fn (array $r): int => (int) $r['id_kelas'], $kelasRows);

        $filterKelasRaw = $this->request->getGet('id_kelas');
        $filterKelas    = ($filterKelasRaw !== null && $filterKelasRaw !== '') ? (int) $filterKelasRaw : null;

        if ($filterKelas !== null && $filterKelas > 0 && ! in_array($filterKelas, $allowedKelasIds, true)) {
            return $this->jsonError('Anda tidak memiliki akses ke kelas ini.', 403);
        }

        $filterAnakRaw = $this->request->getGet('id_anak');
        $filterAnak    = ($filterAnakRaw !== null && $filterAnakRaw !== '') ? (int) $filterAnakRaw : null;
        if ($filterAnak !== null && $filterAnak > 0) {
            $anakRow = $this->db->table('anak')
                ->select('id_anak, id_kelas')
                ->where('id_anak', $filterAnak)
                ->get()
                ->getRowArray();
            if (! $anakRow) {
                return $this->jsonError('Data anak tidak ditemukan.', 404);
            }
            if (! in_array((int) ($anakRow['id_kelas'] ?? 0), $allowedKelasIds, true)) {
                return $this->jsonError('Anda tidak memiliki akses ke data SPK anak pada kelas lain.', 403);
            }
            if ($filterKelas !== null && (int) $anakRow['id_kelas'] !== $filterKelas) {
                return $this->jsonError('Anak tidak berada pada kelas yang dipilih.', 422);
            }
        }

        $periodeList = $this->periodeModel->getAllPeriode(false);
        $idPeriode   = (int) ($this->request->getGet('id_periode') ?? 0);
        if ($idPeriode <= 0) {
            $activeList = $this->periodeModel->getActivePeriode();
            if (! empty($activeList)) {
                $idPeriode = (int) $activeList[0]['id_periode'];
            } elseif (! empty($periodeList)) {
                $idPeriode = (int) $periodeList[0]['id_periode'];
            }
        }

        $selectedPeriode = null;
        if ($idPeriode > 0) {
            $selectedPeriode = $this->periodeModel->find($idPeriode);
        }

        $targetKelasIds = ($filterKelas !== null && $filterKelas > 0) ? [$filterKelas] : $allowedKelasIds;
        $dataAnakSpk    = [];

        if ($idPeriode > 0 && ! empty($targetKelasIds)) {
            foreach ($targetKelasIds as $kid) {
                $rows = $this->penilaianModel->getSpkScoresByKelasPeriode($kid, $idPeriode);
                foreach ($rows as $row) {
                    if ($filterAnak !== null && (int) $row['id_anak'] !== $filterAnak) {
                        continue;
                    }
                    $dataAnakSpk[] = $row;
                }
            }
        }

        $anakIdsForRek = array_map(static fn (array $r): int => (int) $r['id_anak'], $dataAnakSpk);
        $rekomendasi   = $this->kegiatanModel()->getRecommendationReadOnlyForKelas($anakIdsForRek, $idPeriode > 0 ? $idPeriode : null);
        $alternatif    = $this->kegiatanModel()->getSpkAlternatives();

        $sudahDinilaiCount = 0;
        foreach ($dataAnakSpk as $row) {
            if (! empty($row['sudah_dinilai'])) {
                $sudahDinilaiCount++;
            }
        }

        return $this->jsonSuccess([
            'periode_aktif'         => $selectedPeriode,
            'daftar_periode'        => $periodeList,
            'kelas_diampu'          => $kelasRows,
            'data_anak_spk'         => $dataAnakSpk,
            'alternatif_kegiatan'   => $alternatif,
            'rekomendasi_tersimpan' => $rekomendasi,
            'ringkasan_siap_spk'    => [
                'total_anak_tercakup'        => count($dataAnakSpk),
                'anak_sudah_dinilai_7_aspek' => $sudahDinilaiCount,
                'anak_belum_dinilai'         => max(0, count($dataAnakSpk) - $sudahDinilaiCount),
                'total_kegiatan_aktif'       => count($alternatif),
                'modul5_tersedia'            => (bool) ($rekomendasi['modul5_tersedia'] ?? false),
            ],
        ]);
    }
}

