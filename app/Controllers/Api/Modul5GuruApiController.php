<?php

namespace App\Controllers\Api;

use CodeIgniter\HTTP\ResponseInterface;

/**
 * Modul5GuruApiController
 *
 * Endpoint REST API Modul 5 (SPK Rekomendasi Kegiatan Metode SAW) untuk role Guru (`filter => api_auth:guru`).
 * Seluruh operasi kelas & anak dijaga ketat oleh relasi `kelas_guru`.
 */
class Modul5GuruApiController extends Modul5BaseApiController
{
    // ─── STATUS KESELURUHAN & KEGIATAN PER SEMESTER ───────────────────────────

    /**
     * GET /api/guru/modul5/status
     */
    public function status(): ResponseInterface
    {
        $idGuru = $this->resolveValidGuruId();
        if ($idGuru <= 0) {
            return $this->jsonError('Akun Guru tidak valid.', 401);
        }

        $idPeriode = $this->request->getGet('id_periode') ? (int) $this->request->getGet('id_periode') : null;
        $activePeriode = $idPeriode
            ? $this->periodeModel->find($idPeriode)
            : $this->resolveFirstActivePeriode();

        $targetPeriodeId = $activePeriode ? (int) $activePeriode['id_periode'] : null;
        $configs         = $this->spkKonfigModel->getAllConfigurations($targetPeriodeId);
        $activeConfigRes = $this->spkKonfigModel->resolveActiveValidatedConfig($targetPeriodeId);

        $kelasIds = $this->getAssignedKelasIds($idGuru);
        $riwayatCount = 0;
        if (! empty($kelasIds)) {
            $riwayatCount = count($this->spkPerhitunganModel->getHistoryList([
                'kelas_ids'   => $kelasIds,
                'id_periode'  => $targetPeriodeId,
                'only_latest' => true,
            ]));
        }

        $kegiatanSemester = $targetPeriodeId
            ? $this->spkKonfigModel->getKegiatanByPeriode($targetPeriodeId, true)
            : [];

        $aspekWajibAktif = $this->db->table('ref_aspek_perkembangan')
            ->where('is_wajib', 1)
            ->where('is_active', 1)
            ->countAllResults();

        $activeKonfig = $activeConfigRes['konfigurasi'] ?? null;
        $matrixRows   = $activeKonfig
            ? $this->spkKonfigModel->getAlternatifMatrix((int) $activeKonfig['id_konfigurasi'], $targetPeriodeId)
            : [];
        $alternatifSiapCount = count(array_filter(
            $matrixRows,
            static fn (array $r): bool => ! empty($r['lengkap']) && (int) ($r['kegiatan_aktif'] ?? 0) === 1
        ));

        return $this->jsonSuccess([
            'periode_aktif'            => $activePeriode,
            'konfigurasi_aktif_valid'  => $activeKonfig,
            'konfigurasi_siap'         => (bool) ($activeConfigRes['valid'] ?? false),
            'pesan_kesiapan'           => $activeConfigRes['message'] ?? null,
            'total_versi_konfigurasi'  => count($configs),
            'jumlah_kegiatan_semester' => count($kegiatanSemester),
            'jumlah_alternatif_total'  => count($matrixRows),
            'jumlah_alternatif_siap'   => $alternatifSiapCount,
            'jumlah_aspek_aktif'       => (int) $aspekWajibAktif,
            'jumlah_anak_terhitung'    => $riwayatCount,
            'kelas_diampu'             => $this->getAssignedKelasList($idGuru),
        ], 'Status kesiapan Modul 5 SPK SAW berhasil dimuat.');
    }

    /**
     * GET /api/guru/modul5/periode/(:num)/kegiatan
     */
    public function periodeKegiatanIndex($id = null): ResponseInterface
    {
        $idGuru = $this->resolveValidGuruId();
        if ($idGuru <= 0) {
            return $this->jsonError('Akun Guru tidak valid.', 401);
        }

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
        ], 'Daftar kegiatan per semester berhasil dimuat.');
    }

    /**
     * POST /api/guru/modul5/periode/(:num)/kegiatan
     */
    public function periodeKegiatanStore($id = null): ResponseInterface
    {
        $idGuru = $this->resolveValidGuruId();
        if ($idGuru <= 0) {
            return $this->jsonError('Akun Guru tidak valid.', 401);
        }

        $idPeriode = (int) $id;
        if ($idPeriode <= 0) {
            return $this->jsonError('ID periode tidak valid.', 400);
        }

        $input               = $this->getJsonOrPostInput();
        $input['id_periode'] = $idPeriode;

        $res = $this->spkKonfigModel->assignKegiatanToPeriode($idGuru, $input);
        if (! $res['success']) {
            return $this->jsonError($res['message'], (int) ($res['code'] ?? $this->resolveErrorHttpCode($res['message'])));
        }

        return $this->jsonSuccess($res['data'] ?? [], $res['message'], 201);
    }

    /**
     * DELETE /api/guru/modul5/periode/kegiatan/(:num)
     */
    public function periodeKegiatanDelete($id = null): ResponseInterface
    {
        $idGuru = $this->resolveValidGuruId();
        if ($idGuru <= 0) {
            return $this->jsonError('Akun Guru tidak valid.', 401);
        }

        $idRelasi = (int) $id;
        if ($idRelasi <= 0) {
            return $this->jsonError('ID relasi kegiatan-semester tidak valid.', 400);
        }

        $res = $this->spkKonfigModel->removeKegiatanFromPeriode($idRelasi);
        if (! $res['success']) {
            return $this->jsonError($res['message'], (int) ($res['code'] ?? $this->resolveErrorHttpCode($res['message'])));
        }

        return $this->jsonSuccess([], $res['message']);
    }

    // ─── KONFIGURASI SAW & KRITERIA ───────────────────────────────────────────

    /**
     * GET /api/guru/modul5/konfigurasi
     */
    public function konfigurasiIndex(): ResponseInterface
    {
        if ($this->resolveValidGuruId() <= 0) {
            return $this->jsonError('Akun Guru tidak valid.', 401);
        }

        $idPeriode = $this->request->getGet('id_periode') ? (int) $this->request->getGet('id_periode') : null;
        $list      = $this->spkKonfigModel->getAllConfigurations($idPeriode);

        return $this->jsonSuccess([
            'konfigurasi' => $list,
            'total'       => count($list),
        ]);
    }

    /**
     * POST /api/guru/modul5/konfigurasi
     */
    public function konfigurasiStore(): ResponseInterface
    {
        $idGuru = $this->resolveValidGuruId();
        if ($idGuru <= 0) {
            return $this->jsonError('Akun Guru tidak valid.', 401);
        }

        $res = $this->spkKonfigModel->createConfiguration($idGuru, $this->getJsonOrPostInput());
        if (! $res['success']) {
            return $this->jsonError($res['message'], (int) ($res['code'] ?? $this->resolveErrorHttpCode($res['message'])));
        }

        return $this->jsonSuccess([
            'konfigurasi' => $res['data'] ?? [],
        ], $res['message'], 201);
    }

    /**
     * GET /api/guru/modul5/konfigurasi/(:num)
     */
    public function konfigurasiShow($id = null): ResponseInterface
    {
        if ($this->resolveValidGuruId() <= 0) {
            return $this->jsonError('Akun Guru tidak valid.', 401);
        }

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
        ]);
    }

    /**
     * POST|PUT|PATCH /api/guru/modul5/konfigurasi/(:num)
     */
    public function konfigurasiUpdate($id = null): ResponseInterface
    {
        $idGuru = $this->resolveValidGuruId();
        if ($idGuru <= 0) {
            return $this->jsonError('Akun Guru tidak valid.', 401);
        }

        $idKonfig = (int) $id;
        if ($idKonfig <= 0) {
            return $this->jsonError('ID konfigurasi tidak valid.', 400);
        }

        $res = $this->spkKonfigModel->updateConfigurationMeta($idKonfig, $idGuru, $this->getJsonOrPostInput());
        if (! $res['success']) {
            return $this->jsonError($res['message'], (int) ($res['code'] ?? $this->resolveErrorHttpCode($res['message'])));
        }

        return $this->jsonSuccess([
            'konfigurasi' => $res['data'] ?? [],
        ], $res['message']);
    }

    /**
     * POST /api/guru/modul5/konfigurasi/(:num)/validasi
     */
    public function konfigurasiValidateAndActivate($id = null): ResponseInterface
    {
        $idGuru = $this->resolveValidGuruId();
        if ($idGuru <= 0) {
            return $this->jsonError('Akun Guru tidak valid.', 401);
        }

        $idKonfig = (int) $id;
        if ($idKonfig <= 0) {
            return $this->jsonError('ID konfigurasi tidak valid.', 400);
        }

        $input   = $this->getJsonOrPostInput();
        $catatan = isset($input['catatan_validasi']) ? (string) $input['catatan_validasi'] : null;

        $res = $this->spkKonfigModel->validateAndActivate($idKonfig, $idGuru, $catatan);
        if (! $res['success']) {
            return $this->jsonError($res['message'], (int) ($res['code'] ?? $this->resolveErrorHttpCode($res['message'])));
        }

        return $this->jsonSuccess([
            'konfigurasi' => $res['data'] ?? [],
        ], $res['message']);
    }

    /**
     * POST /api/guru/modul5/konfigurasi/(:num)/kriteria
     */
    public function kriteriaStore($id = null): ResponseInterface
    {
        $idGuru = $this->resolveValidGuruId();
        if ($idGuru <= 0) {
            return $this->jsonError('Akun Guru tidak valid.', 401);
        }

        $idKonfig = (int) $id;
        if ($idKonfig <= 0) {
            return $this->jsonError('ID konfigurasi tidak valid.', 400);
        }

        $res = $this->spkKonfigModel->saveKriteria($idKonfig, $idGuru, $this->getJsonOrPostInput());
        if (! $res['success']) {
            return $this->jsonError($res['message'], (int) ($res['code'] ?? $this->resolveErrorHttpCode($res['message'])));
        }

        return $this->jsonSuccess([
            'konfigurasi' => $res['data'] ?? [],
        ], $res['message'], 201);
    }

    /**
     * POST|PUT|PATCH /api/guru/modul5/kriteria/(:num)
     */
    public function kriteriaUpdate($id = null): ResponseInterface
    {
        $idGuru = $this->resolveValidGuruId();
        if ($idGuru <= 0) {
            return $this->jsonError('Akun Guru tidak valid.', 401);
        }

        $idKriteria = (int) $id;
        if ($idKriteria <= 0) {
            return $this->jsonError('ID kriteria tidak valid.', 400);
        }

        $row = $this->db->table('spk_kriteria')->where('id_kriteria', $idKriteria)->get()->getRowArray();
        if (! $row) {
            return $this->jsonError('Kriteria SPK SAW tidak ditemukan.', 404);
        }

        $res = $this->spkKonfigModel->saveKriteria((int) $row['id_konfigurasi'], $idGuru, $this->getJsonOrPostInput(), $idKriteria);
        if (! $res['success']) {
            return $this->jsonError($res['message'], (int) ($res['code'] ?? $this->resolveErrorHttpCode($res['message'])));
        }

        return $this->jsonSuccess([
            'konfigurasi' => $res['data'] ?? [],
        ], $res['message']);
    }

    /**
     * DELETE /api/guru/modul5/kriteria/(:num)
     */
    public function kriteriaDelete($id = null): ResponseInterface
    {
        $idGuru = $this->resolveValidGuruId();
        if ($idGuru <= 0) {
            return $this->jsonError('Akun Guru tidak valid.', 401);
        }

        $idKriteria = (int) $id;
        if ($idKriteria <= 0) {
            return $this->jsonError('ID kriteria tidak valid.', 400);
        }

        $res = $this->spkKonfigModel->deleteKriteria($idKriteria, $idGuru);
        if (! $res['success']) {
            return $this->jsonError($res['message'], (int) ($res['code'] ?? $this->resolveErrorHttpCode($res['message'])));
        }

        return $this->jsonSuccess([
            'konfigurasi' => $res['data'] ?? [],
        ], $res['message']);
    }

    // ─── PEMETAAN SKOR ANAK (1-100 -> 1-5) & NILAI ALTERNATIF ────────────────

    /**
     * GET /api/guru/modul5/konfigurasi/(:num)/pemetaan-skor
     */
    public function pemetaanIndex($id = null): ResponseInterface
    {
        if ($this->resolveValidGuruId() <= 0) {
            return $this->jsonError('Akun Guru tidak valid.', 401);
        }

        $idKonfig = (int) $id;
        if ($idKonfig <= 0) {
            return $this->jsonError('ID konfigurasi tidak valid.', 400);
        }

        if (! $this->spkKonfigModel->find($idKonfig)) {
            return $this->jsonError('Konfigurasi SPK SAW tidak ditemukan.', 404);
        }

        $idAspek = $this->request->getGet('id_aspek') ? (int) $this->request->getGet('id_aspek') : null;
        $rules   = $this->spkKonfigModel->getPemetaanSkorByKonfig($idKonfig, $idAspek);

        return $this->jsonSuccess([
            'id_konfigurasi' => $idKonfig,
            'pemetaan_skor'  => $rules,
            'total'          => count($rules),
        ]);
    }

    /**
     * POST /api/guru/modul5/konfigurasi/(:num)/pemetaan-skor
     */
    public function pemetaanStore($id = null): ResponseInterface
    {
        $idGuru = $this->resolveValidGuruId();
        if ($idGuru <= 0) {
            return $this->jsonError('Akun Guru tidak valid.', 401);
        }

        $idKonfig = (int) $id;
        if ($idKonfig <= 0) {
            return $this->jsonError('ID konfigurasi tidak valid.', 400);
        }

        $res = $this->spkKonfigModel->savePemetaanSkor($idKonfig, $idGuru, $this->getJsonOrPostInput());
        if (! $res['success']) {
            return $this->jsonError($res['message'], (int) ($res['code'] ?? $this->resolveErrorHttpCode($res['message'])));
        }

        return $this->jsonSuccess([
            'pemetaan' => $res['data'] ?? [],
        ], $res['message'], 201);
    }

    /**
     * POST|PUT|PATCH /api/guru/modul5/pemetaan-skor/(:num)
     */
    public function pemetaanUpdate($id = null): ResponseInterface
    {
        $idGuru = $this->resolveValidGuruId();
        if ($idGuru <= 0) {
            return $this->jsonError('Akun Guru tidak valid.', 401);
        }

        $idPemetaan = (int) $id;
        if ($idPemetaan <= 0) {
            return $this->jsonError('ID pemetaan skor tidak valid.', 400);
        }

        $row = $this->db->table('spk_pemetaan_skor')->where('id_pemetaan', $idPemetaan)->get()->getRowArray();
        if (! $row) {
            return $this->jsonError('Aturan pemetaan skor tidak ditemukan.', 404);
        }

        $res = $this->spkKonfigModel->savePemetaanSkor((int) $row['id_konfigurasi'], $idGuru, $this->getJsonOrPostInput(), $idPemetaan);
        if (! $res['success']) {
            return $this->jsonError($res['message'], (int) ($res['code'] ?? $this->resolveErrorHttpCode($res['message'])));
        }

        return $this->jsonSuccess([
            'pemetaan' => $res['data'] ?? [],
        ], $res['message']);
    }

    /**
     * DELETE /api/guru/modul5/pemetaan-skor/(:num)
     */
    public function pemetaanDelete($id = null): ResponseInterface
    {
        if ($this->resolveValidGuruId() <= 0) {
            return $this->jsonError('Akun Guru tidak valid.', 401);
        }

        $idPemetaan = (int) $id;
        if ($idPemetaan <= 0) {
            return $this->jsonError('ID pemetaan skor tidak valid.', 400);
        }

        $res = $this->spkKonfigModel->deletePemetaanSkor($idPemetaan);
        if (! $res['success']) {
            return $this->jsonError($res['message'], (int) ($res['code'] ?? $this->resolveErrorHttpCode($res['message'])));
        }

        return $this->jsonSuccess([], $res['message']);
    }

    /**
     * GET /api/guru/modul5/konfigurasi/(:num)/alternatif-nilai
     */
    public function alternatifMatrix($id = null): ResponseInterface
    {
        if ($this->resolveValidGuruId() <= 0) {
            return $this->jsonError('Akun Guru tidak valid.', 401);
        }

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

        $matrixRows = $this->spkKonfigModel->getAlternatifMatrix($idKonfig, $idPeriode, $idAspek);
        $lengkapCnt = count(array_filter($matrixRows, static fn (array $r): bool => ! empty($r['lengkap'])));

        return $this->jsonSuccess([
            'id_konfigurasi'      => $idKonfig,
            'id_periode'          => $idPeriode,
            'id_aspek'            => $idAspek,
            'konfigurasi'         => $konfig,
            'alternatif_matrix'   => $matrixRows,
            'total'               => count($matrixRows),
            'lengkap_count'       => $lengkapCnt,
            'belum_lengkap_count' => count($matrixRows) - $lengkapCnt,
        ]);
    }

    /**
     * POST|PUT /api/guru/modul5/alternatif-nilai
     */
    public function alternatifNilaiUpsert(): ResponseInterface
    {
        $idGuru = $this->resolveValidGuruId();
        if ($idGuru <= 0) {
            return $this->jsonError('Akun Guru tidak valid.', 401);
        }

        $res = $this->spkKonfigModel->upsertAlternatifNilai($idGuru, $this->getJsonOrPostInput());
        if (! $res['success']) {
            return $this->jsonError($res['message'], (int) ($res['code'] ?? $this->resolveErrorHttpCode($res['message'])));
        }

        return $this->jsonSuccess([
            'nilai_tersimpan' => $res['data'] ?? [],
        ], $res['message']);
    }

    // ─── PERHITUNGAN SAW, KONFIRMASI TIE, & RIWAYAT (SCOPED KELAS GURU) ───────

    /**
     * POST /api/guru/modul5/hitung
     */
    public function hitungStore(): ResponseInterface
    {
        return $this->executeSawCalculation('manual_guru');
    }

    /**
     * POST /api/guru/modul5/hitung-ulang
     */
    public function hitungUlangStore(): ResponseInterface
    {
        return $this->executeSawCalculation('hitung_ulang_guru');
    }

    private function executeSawCalculation(string $pemicu): ResponseInterface
    {
        $idGuru = $this->resolveValidGuruId();
        if ($idGuru <= 0) {
            return $this->jsonError('Akun Guru tidak valid.', 401);
        }

        $input         = $this->getJsonOrPostInput();
        $idPenilaian   = isset($input['id_penilaian']) ? (int) $input['id_penilaian'] : 0;
        $idAnak        = isset($input['id_anak']) ? (int) $input['id_anak'] : 0;
        $idPeriode     = isset($input['id_periode']) ? (int) $input['id_periode'] : 0;
        $overrideKonfig = isset($input['id_konfigurasi']) && (int) $input['id_konfigurasi'] > 0
            ? (int) $input['id_konfigurasi']
            : null;

        if ($idPenilaian > 0) {
            $penilaian = $this->penilaianModel->find($idPenilaian);
            if (! $penilaian) {
                return $this->jsonError('Data penilaian Modul 3 tidak ditemukan.', 404);
            }
            $idAnak = (int) $penilaian['id_anak'];
            if (! $this->guruHasStudentAccess($idGuru, $idAnak)) {
                return $this->jsonError('Anda tidak memiliki akses menghitung rekomendasi SAW untuk anak di luar kelas Anda.', 403);
            }

            $res = $this->sawService->runForAssessment($idPenilaian, $idGuru, $pemicu, $overrideKonfig);
        } else {
            if ($idAnak <= 0) {
                return $this->jsonError('id_anak atau id_penilaian wajib diisi.', 422);
            }
            if (! $this->childExists($idAnak)) {
                return $this->jsonError('Data anak tidak ditemukan.', 404);
            }
            if (! $this->guruHasStudentAccess($idGuru, $idAnak)) {
                return $this->jsonError('Anda tidak memiliki akses menghitung rekomendasi SAW untuk anak di luar kelas Anda.', 403);
            }

            if ($idPeriode <= 0) {
                $activePeriode = $this->resolveFirstActivePeriode();
                $idPeriode     = $activePeriode ? (int) $activePeriode['id_periode'] : 0;
            }
            if ($idPeriode <= 0) {
                return $this->jsonError('id_periode wajib diisi atau aktifkan periode penilaian terlebih dahulu.', 422);
            }

            $res = $this->sawService->runForChildPeriod($idAnak, $idPeriode, $idGuru, $pemicu, null, $overrideKonfig);
        }

        if (! $res['success']) {
            return $this->jsonError($res['message'], (int) ($res['code'] ?? $this->resolveErrorHttpCode($res['message'])));
        }

        return $this->jsonSuccess([
            'perhitungan' => $res['data'] ?? [],
        ], $res['message'], 201);
    }

    /**
     * POST /api/guru/modul5/rekomendasi/(:num)/pilih-kandidat
     */
    public function pilihKandidat($id = null): ResponseInterface
    {
        $idGuru = $this->resolveValidGuruId();
        if ($idGuru <= 0) {
            return $this->jsonError('Akun Guru tidak valid.', 401);
        }

        $idRekomendasi = (int) $id;
        if ($idRekomendasi <= 0) {
            return $this->jsonError('ID rekomendasi aspek tidak valid.', 400);
        }

        $rek = $this->db->table('spk_rekomendasi_detail r')
            ->select('r.id_rekomendasi, p.id_anak')
            ->join('spk_perhitungan p', 'r.id_perhitungan = p.id_perhitungan', 'inner')
            ->where('r.id_rekomendasi', $idRekomendasi)
            ->get()
            ->getRowArray();

        if (! $rek) {
            return $this->jsonError('Detail rekomendasi aspek tidak ditemukan.', 404);
        }

        if (! $this->guruHasStudentAccess($idGuru, (int) $rek['id_anak'])) {
            return $this->jsonError('Anda tidak memiliki akses mengonfirmasi rekomendasi anak di luar kelas Anda.', 403);
        }

        $input          = $this->getJsonOrPostInput();
        $idKegiatanBaru = (int) ($input['id_kegiatan'] ?? 0);
        if ($idKegiatanBaru <= 0) {
            return $this->jsonError('id_kegiatan kandidat seri wajib dipilih.', 422);
        }

        $catatan = isset($input['catatan']) ? (string) $input['catatan'] : null;
        $res     = $this->sawService->selectTiedCandidate($idRekomendasi, $idKegiatanBaru, $idGuru, $catatan);
        if (! $res['success']) {
            return $this->jsonError($res['message'], (int) ($res['code'] ?? $this->resolveErrorHttpCode($res['message'])));
        }

        $updatedPerhitungan = $res['data'] ?? [];
        $updatedRekomendasi = null;
        foreach ($updatedPerhitungan['hasil_aspek'] ?? [] as $ha) {
            if ((int) ($ha['id_rekomendasi'] ?? 0) === $idRekomendasi) {
                $updatedRekomendasi = $ha;
                break;
            }
        }

        return $this->jsonSuccess([
            'rekomendasi' => $updatedRekomendasi ?? $updatedPerhitungan,
            'perhitungan' => $updatedPerhitungan,
        ], $res['message']);
    }

    /**
     * GET /api/guru/modul5/anak
     */
    public function anakIndex(): ResponseInterface
    {
        $idGuru = $this->resolveValidGuruId();
        if ($idGuru <= 0) {
            return $this->jsonError('Akun Guru tidak valid.', 401);
        }

        $filterIdKelas   = $this->request->getGet('id_kelas') ? (int) $this->request->getGet('id_kelas') : null;
        $filterIdPeriode = $this->request->getGet('id_periode') ? (int) $this->request->getGet('id_periode') : null;
        if (! $filterIdPeriode) {
            $activePeriode   = $this->resolveFirstActivePeriode();
            $filterIdPeriode = $activePeriode ? (int) $activePeriode['id_periode'] : null;
        }

        if ($filterIdKelas !== null && $filterIdKelas > 0 && ! $this->guruHasKelasAccess($idGuru, $filterIdKelas)) {
            return $this->jsonError('Anda tidak memiliki akses ke kelas yang dipilih.', 403);
        }

        $kelasIds = $this->getAssignedKelasIds($idGuru);
        if (empty($kelasIds)) {
            return $this->jsonSuccess([
                'kelas_diampu' => [],
                'anak_list'    => [],
                'total'        => 0,
            ]);
        }

        $builder = $this->db->table('anak a')
            ->select('a.id_anak, a.nama_anak, a.nomor_induk, a.nisn, a.id_kelas, k.nama_kelas')
            ->join('kelas k', 'a.id_kelas = k.id_kelas', 'inner')
            ->whereIn('a.id_kelas', $filterIdKelas ? [$filterIdKelas] : $kelasIds);

        $anakRows = $builder->orderBy('k.nama_kelas', 'ASC')->orderBy('a.nama_anak', 'ASC')->get()->getResultArray();
        $latestSpkByAnak       = [];
        $latestPenilaianByAnak = [];
        $iqroCountByAnak       = [];
        $abacagaCountByAnak    = [];
        $tambahanCountByAnak   = [];

        if ($filterIdPeriode && ! empty($anakRows)) {
            $anakIds    = array_map(static fn (array $a): int => (int) $a['id_anak'], $anakRows);
            $periodeRow = $this->periodeModel->find($filterIdPeriode);
            $tglMulai   = (string) ($periodeRow['tanggal_mulai'] ?? '2000-01-01');
            $tglSelesai = (string) ($periodeRow['tanggal_selesai'] ?? '2099-12-31');

            $histories = $this->spkPerhitunganModel->getHistoryList([
                'kelas_ids'   => $filterIdKelas ? [$filterIdKelas] : $kelasIds,
                'id_periode'  => $filterIdPeriode,
                'only_latest' => true,
            ]);
            foreach ($histories as $h) {
                $latestSpkByAnak[(int) $h['id_anak']] = $h;
            }

            // Cek kelengkapan penilaian 7 aspek terbaru anak pada periode terpilih
            $penRows = $this->db->table('penilaian_umum_header h')
                ->select('h.id_penilaian, h.id_anak, h.tanggal_nilai, h.versi, COUNT(d.id_detail) AS jumlah_aspek_terisi')
                ->join('penilaian_umum_detail d', 'h.id_penilaian = d.id_penilaian', 'left')
                ->whereIn('h.id_anak', $anakIds)
                ->where('h.id_periode', $filterIdPeriode)
                ->groupBy('h.id_penilaian')
                ->orderBy('h.tanggal_nilai', 'DESC')
                ->orderBy('h.id_penilaian', 'DESC')
                ->get()
                ->getResultArray();

            foreach ($penRows as $pr) {
                $pidAnak = (int) $pr['id_anak'];
                if (isset($latestPenilaianByAnak[$pidAnak])) {
                    continue;
                }
                $cntAspek = (int) $pr['jumlah_aspek_terisi'];
                $latestPenilaianByAnak[$pidAnak] = [
                    'id_penilaian'        => (int) $pr['id_penilaian'],
                    'tanggal_nilai'       => (string) $pr['tanggal_nilai'],
                    'versi'               => (int) $pr['versi'],
                    'jumlah_aspek_terisi' => $cntAspek,
                    'status_penilaian'    => $cntAspek === 7 ? 'lengkap_7_aspek' : 'belum_lengkap',
                ];
            }

            // Cek kelengkapan Tab IQRO pada periode terpilih
            $iqroCounts = $this->db->table('penilaian_iqro')
                ->select('id_anak, COUNT(*) AS cnt')
                ->whereIn('id_anak', $anakIds)
                ->groupStart()
                    ->where('id_periode', $filterIdPeriode)
                    ->orGroupStart()
                        ->where('id_periode IS NULL', null, false)
                        ->where('tanggal_nilai >=', $tglMulai)
                        ->where('tanggal_nilai <=', $tglSelesai)
                    ->groupEnd()
                ->groupEnd()
                ->groupBy('id_anak')
                ->get()
                ->getResultArray();
            foreach ($iqroCounts as $ic) {
                $iqroCountByAnak[(int) $ic['id_anak']] = (int) $ic['cnt'];
            }

            // Cek kelengkapan Tab ABACAGA pada periode terpilih
            $abacagaCounts = $this->db->table('penilaian_abacaga')
                ->select('id_anak, COUNT(*) AS cnt')
                ->whereIn('id_anak', $anakIds)
                ->groupStart()
                    ->where('id_periode', $filterIdPeriode)
                    ->orGroupStart()
                        ->where('id_periode IS NULL', null, false)
                        ->where('tanggal_nilai >=', $tglMulai)
                        ->where('tanggal_nilai <=', $tglSelesai)
                    ->groupEnd()
                ->groupEnd()
                ->groupBy('id_anak')
                ->get()
                ->getResultArray();
            foreach ($abacagaCounts as $ac) {
                $abacagaCountByAnak[(int) $ac['id_anak']] = (int) $ac['cnt'];
            }

            // Cek jumlah Penilaian Tambahan (opsional) pada periode terpilih
            if ($this->db->tableExists('penilaian_tambahan')) {
                $tambahanCounts = $this->db->table('penilaian_tambahan')
                    ->select('id_anak, COUNT(*) AS cnt')
                    ->whereIn('id_anak', $anakIds)
                    ->groupStart()
                        ->where('id_periode', $filterIdPeriode)
                        ->orGroupStart()
                            ->where('id_periode IS NULL', null, false)
                            ->where('tanggal_nilai >=', $tglMulai)
                            ->where('tanggal_nilai <=', $tglSelesai)
                        ->groupEnd()
                    ->groupEnd()
                    ->groupBy('id_anak')
                    ->get()
                    ->getResultArray();
                foreach ($tambahanCounts as $tc) {
                    $tambahanCountByAnak[(int) $tc['id_anak']] = (int) $tc['cnt'];
                }
            }
        }

        foreach ($anakRows as &$anak) {
            $aid        = (int) $anak['id_anak'];
            $penInfo    = $latestPenilaianByAnak[$aid] ?? null;
            $spk7Ready  = ($penInfo['status_penilaian'] ?? '') === 'lengkap_7_aspek';
            $iqroReady  = ($iqroCountByAnak[$aid] ?? 0) > 0;
            $abacReady  = ($abacagaCountByAnak[$aid] ?? 0) > 0;
            $tambCount  = $tambahanCountByAnak[$aid] ?? 0;

            $missingTabs = [];
            if (! $iqroReady) {
                $missingTabs[] = 'Penilaian IQRO';
            }
            if (! $abacReady) {
                $missingTabs[] = 'Penilaian ABACAGA';
            }
            if (! $spk7Ready) {
                $missingTabs[] = 'Penilaian SPK (7 Aspek)';
            }

            if (empty($missingTabs)) {
                $overallStatus = 'lengkap_7_aspek';
            } elseif ($spk7Ready || $iqroReady || $abacReady || ($penInfo['jumlah_aspek_terisi'] ?? 0) > 0) {
                $overallStatus = 'belum_lengkap';
            } else {
                $overallStatus = 'belum_ada_penilaian';
            }

            $anak['id_anak']                    = $aid;
            $anak['id_kelas']                   = (int) $anak['id_kelas'];
            $anak['spk_terakhir']               = $latestSpkByAnak[$aid] ?? null;
            $anak['status_penilaian']           = $overallStatus;
            $anak['iqro_terisi']                = $iqroReady;
            $anak['abacaga_terisi']             = $abacReady;
            $anak['spk_7_aspek_terisi']         = $spk7Ready;
            $anak['jumlah_tambahan']            = $tambCount;
            $anak['tab_belum_lengkap']          = $missingTabs;
            $anak['tanggal_penilaian_terakhir'] = $penInfo['tanggal_nilai'] ?? null;
            $anak['id_penilaian_terbaru']       = $penInfo['id_penilaian'] ?? null;
            $anak['jumlah_aspek_terisi']        = $penInfo['jumlah_aspek_terisi'] ?? 0;
        }
        unset($anak);

        return $this->jsonSuccess([
            'kelas_diampu' => $this->getAssignedKelasList($idGuru),
            'id_periode'   => $filterIdPeriode,
            'anak_list'    => $anakRows,
            'total'        => count($anakRows),
        ]);
    }

    /**
     * GET /api/guru/modul5/anak/(:num)/rekomendasi
     */
    public function anakRekomendasi($id = null): ResponseInterface
    {
        $idGuru = $this->resolveValidGuruId();
        if ($idGuru <= 0) {
            return $this->jsonError('Akun Guru tidak valid.', 401);
        }

        $idAnak = (int) $id;
        if ($idAnak <= 0) {
            return $this->jsonError('ID anak tidak valid.', 400);
        }
        if (! $this->childExists($idAnak)) {
            return $this->jsonError('Data anak tidak ditemukan.', 404);
        }
        if (! $this->guruHasStudentAccess($idGuru, $idAnak)) {
            return $this->jsonError('Anda tidak memiliki akses melihat rekomendasi anak di luar kelas Anda.', 403);
        }

        $idPeriode = $this->request->getGet('id_periode') ? (int) $this->request->getGet('id_periode') : null;
        if (! $idPeriode) {
            $activePeriode = $this->resolveFirstActivePeriode();
            $idPeriode     = $activePeriode ? (int) $activePeriode['id_periode'] : 0;
        }

        $latest = $idPeriode > 0
            ? $this->spkPerhitunganModel->getLatestForAnakPeriode($idAnak, $idPeriode, true)
            : null;

        return $this->jsonSuccess([
            'id_anak'     => $idAnak,
            'id_periode'  => $idPeriode > 0 ? $idPeriode : null,
            'perhitungan' => $latest,
            'rekomendasi' => $latest['hasil_aspek'] ?? [],
        ]);
    }

    /**
     * GET /api/guru/modul5/riwayat
     */
    public function riwayatIndex(): ResponseInterface
    {
        $idGuru = $this->resolveValidGuruId();
        if ($idGuru <= 0) {
            return $this->jsonError('Akun Guru tidak valid.', 401);
        }

        $reqAnak  = $this->request->getGet('id_anak') ? (int) $this->request->getGet('id_anak') : null;
        $reqKelas = $this->request->getGet('id_kelas') ? (int) $this->request->getGet('id_kelas') : null;

        if ($reqKelas !== null && $reqKelas > 0 && ! $this->guruHasKelasAccess($idGuru, $reqKelas)) {
            return $this->jsonError('Anda tidak memiliki akses melihat riwayat SPK di luar kelas Anda.', 403);
        }
        if ($reqAnak !== null && $reqAnak > 0 && ! $this->guruHasStudentAccess($idGuru, $reqAnak)) {
            return $this->jsonError('Anda tidak memiliki akses melihat riwayat SPK anak di luar kelas Anda.', 403);
        }

        $kelasIds = $this->getAssignedKelasIds($idGuru);
        if (empty($kelasIds)) {
            return $this->jsonSuccess(['riwayat' => [], 'total' => 0]);
        }

        $filters = [
            'kelas_ids'          => $kelasIds,
            'id_kelas'           => $reqKelas,
            'id_anak'            => $reqAnak,
            'id_periode'         => $this->request->getGet('id_periode') ?: null,
            'status_perhitungan' => $this->request->getGet('status_perhitungan') ?: null,
            'only_latest'        => $this->request->getGet('only_latest') !== null
                ? $this->parseBoolFlag($this->request->getGet('only_latest'))
                : null,
        ];

        $list = $this->spkPerhitunganModel->getHistoryList($filters);

        return $this->jsonSuccess([
            'riwayat' => $list,
            'total'   => count($list),
        ]);
    }

    /**
     * GET /api/guru/modul5/perhitungan/(:num)
     */
    public function perhitunganShow($id = null): ResponseInterface
    {
        $idGuru = $this->resolveValidGuruId();
        if ($idGuru <= 0) {
            return $this->jsonError('Akun Guru tidak valid.', 401);
        }

        $idPerhitungan = (int) $id;
        if ($idPerhitungan <= 0) {
            return $this->jsonError('ID perhitungan tidak valid.', 400);
        }

        $detail = $this->spkPerhitunganModel->getPerhitunganDetail($idPerhitungan, true);
        if (! $detail) {
            return $this->jsonError('Riwayat perhitungan SPK SAW tidak ditemukan.', 404);
        }

        if (! $this->guruHasStudentAccess($idGuru, (int) $detail['id_anak'])) {
            return $this->jsonError('Anda tidak memiliki akses melihat detail perhitungan SPK anak di luar kelas Anda.', 403);
        }

        return $this->jsonSuccess([
            'perhitungan' => $detail,
        ]);
    }
}

