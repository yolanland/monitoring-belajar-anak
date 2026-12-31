<?php

namespace App\Controllers\Api;

use CodeIgniter\HTTP\ResponseInterface;
use Dompdf\Dompdf;

/**
 * Modul3GuruApiController
 *
 * Endpoint REST API Modul 3 khusus role Guru (`filter => api_auth:guru`):
 * - Membaca pedoman/rubrik 7 aspek & indikator tervalidasi yang siap digunakan
 * - Mengajukan usulan perubahan rubrik/indikator tanpa mengubah master aktif
 * - Melihat anak didik khusus di kelas yang diampu Guru (`kelas_guru`)
 * - Mencatat penilaian umum 7 aspek (bilangan bulat 1–100) + indikator teramati
 * - Merevisi penilaian secara berversi dengan pencatatan snapshot log revisi penuh
 * - Memantau riwayat revisi dan perbandingan perkembangan kronologis per anak
 */
class Modul3GuruApiController extends Modul3BaseApiController
{
    // =========================================================================
    // PENGELOLAAN LANGSUNG ASPEK/RUBRIK, INDIKATOR, & PERIODE OLEH GURU
    // (Tanpa menunggu persetujuan / validasi Admin)
    // =========================================================================

    /**
     * GET /api/guru/modul3/aspek
     */
    public function aspekIndex(): ResponseInterface
    {
        $aspek = $this->aspekModel->getAllAspek(false, true);

        return $this->jsonSuccess([
            'aspek'     => $aspek,
            'readiness' => $this->aspekModel->getReadinessSummary(),
        ]);
    }

    /**
     * GET /api/guru/modul3/aspek/(:num)
     */
    public function aspekShow(int $idAspek): ResponseInterface
    {
        $aspek = $this->aspekModel->find($idAspek);
        if (! $aspek) {
            return $this->jsonError('Aspek perkembangan tidak ditemukan.', 404);
        }

        $aspek['id_aspek']  = (int) $aspek['id_aspek'];
        $aspek['urutan']    = (int) $aspek['urutan'];
        $aspek['is_wajib']  = (int) $aspek['is_wajib'];
        $aspek['is_active'] = (int) $aspek['is_active'];
        $aspek['rubrik']    = $this->aspekModel->decodeRubrik($aspek['rubrik_json'] ?? null);

        return $this->jsonSuccess([
            'aspek'     => $aspek,
            'indikator' => $this->indikatorModel->getAllForGuru($idAspek, true),
        ]);
    }

    /**
     * POST|PUT /api/guru/modul3/aspek/(:num)
     * Guru memperbarui pedoman/rubrik aspek secara langsung.
     */
    public function aspekUpdate(int $idAspek): ResponseInterface
    {
        $idGuru = $this->getActorIdFromToken('id_guru', 'guru_id');
        if ($idGuru <= 0) {
            return $this->jsonError('Identitas guru tidak valid.', 401);
        }

        $input = $this->getJsonOrPostInput();
        try {
            $res = $this->aspekModel->updateRubrikByGuru($idAspek, $idGuru, $input);
        } catch (\RuntimeException $e) {
            return $this->jsonError($e->getMessage(), 403);
        }

        if (! $res['success']) {
            $msg = (string) $res['message'];
            $code = str_contains($msg, 'tidak ditemukan')
                ? 404
                : (str_contains($msg, 'wajib') ? 403 : 422);

            return $this->jsonError($msg, $code);
        }

        return $this->jsonSuccess([
            'aspek'     => $res['data'] ?? [],
            'readiness' => $this->aspekModel->getReadinessSummary(),
        ], $res['message']);
    }

    /**
     * DELETE /api/guru/modul3/aspek/(:num)
     * 7 aspek inti wajib (`is_wajib = 1`) selalu dilindungi dari penghapusan.
     */
    public function aspekDelete(int $idAspek): ResponseInterface
    {
        $res = $this->aspekModel->deleteAspekSafe($idAspek);
        if (! $res['success']) {
            $msg  = (string) $res['message'];
            $code = str_contains($msg, 'tidak ditemukan')
                ? 404
                : (str_contains($msg, 'wajib') ? 403 : 409);

            return $this->jsonError($msg, $code);
        }

        return $this->jsonSuccess([], $res['message']);
    }

    /**
     * GET /api/guru/modul3/indikator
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
            'aspek'     => $this->aspekModel->getMandatoryActiveAspek(),
        ]);
    }

    /**
     * POST /api/guru/modul3/indikator
     */
    public function indikatorStore(): ResponseInterface
    {
        $idGuru = $this->getActorIdFromToken('id_guru', 'guru_id');
        if ($idGuru <= 0) {
            return $this->jsonError('Identitas guru tidak valid.', 401);
        }

        $input = $this->getJsonOrPostInput();
        $res   = $this->indikatorModel->createByGuru($idGuru, $input);

        if (! $res['success']) {
            return $this->jsonError($res['message'], 422);
        }

        return $this->jsonSuccess([
            'indikator' => $res['data'] ?? [],
        ], $res['message'], 201);
    }

    /**
     * POST|PUT /api/guru/modul3/indikator/(:num)
     */
    public function indikatorUpdate(int $idIndikator): ResponseInterface
    {
        $idGuru = $this->getActorIdFromToken('id_guru', 'guru_id');
        if ($idGuru <= 0) {
            return $this->jsonError('Identitas guru tidak valid.', 401);
        }

        $input = $this->getJsonOrPostInput();
        $res   = $this->indikatorModel->updateByGuru($idIndikator, $idGuru, $input);

        if (! $res['success']) {
            return $this->jsonError($res['message'], (int) ($res['code'] ?? 422));
        }

        return $this->jsonSuccess([
            'indikator' => $res['data'] ?? [],
        ], $res['message']);
    }

    /**
     * PATCH|POST /api/guru/modul3/indikator/(:num)/status
     */
    public function indikatorToggleStatus(int $idIndikator): ResponseInterface
    {
        $idGuru = $this->getActorIdFromToken('id_guru', 'guru_id');
        if ($idGuru <= 0) {
            return $this->jsonError('Identitas guru tidak valid.', 401);
        }

        $input  = $this->getJsonOrPostInput();
        $active = array_key_exists('is_active', $input)
            ? $this->parseBoolFlag($input['is_active'])
            : true;

        $res = $this->indikatorModel->toggleActiveByGuru($idIndikator, $idGuru, $active);
        if (! $res['success']) {
            return $this->jsonError($res['message'], (int) ($res['code'] ?? 422));
        }

        return $this->jsonSuccess([
            'indikator' => $res['data'] ?? [],
        ], $active ? 'Indikator diaktifkan.' : 'Indikator dinonaktifkan.');
    }

    /**
     * DELETE /api/guru/modul3/indikator/(:num)
     */
    public function indikatorDelete(int $idIndikator): ResponseInterface
    {
        $res = $this->indikatorModel->deleteSafeByGuru($idIndikator);
        if (! $res['success']) {
            return $this->jsonError($res['message'], (int) ($res['code'] ?? 409));
        }

        return $this->jsonSuccess([], $res['message']);
    }

    /**
     * GET /api/guru/modul3/periode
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
     * POST /api/guru/modul3/periode
     */
    public function periodeStore(): ResponseInterface
    {
        $idGuru = $this->getActorIdFromToken('id_guru', 'guru_id');
        if ($idGuru <= 0) {
            return $this->jsonError('Identitas guru tidak valid.', 401);
        }

        $input = $this->getJsonOrPostInput();
        $res   = $this->periodeModel->createPeriodeByGuru($idGuru, $input);

        if (! $res['success']) {
            return $this->jsonError($res['message'], 422);
        }

        return $this->jsonSuccess([
            'periode' => $res['data'] ?? [],
        ], $res['message'], 201);
    }

    /**
     * POST|PUT /api/guru/modul3/periode/(:num)
     */
    public function periodeUpdate(int $idPeriode): ResponseInterface
    {
        $idGuru = $this->getActorIdFromToken('id_guru', 'guru_id');
        if ($idGuru <= 0) {
            return $this->jsonError('Identitas guru tidak valid.', 401);
        }

        $input = $this->getJsonOrPostInput();
        $res   = $this->periodeModel->updatePeriodeByGuru($idPeriode, $idGuru, $input);

        if (! $res['success']) {
            return $this->jsonError($res['message'], (int) ($res['code'] ?? 422));
        }

        return $this->jsonSuccess([
            'periode' => $res['data'] ?? [],
        ], $res['message']);
    }

    /**
     * DELETE /api/guru/modul3/periode/(:num)
     */
    public function periodeDelete(int $idPeriode): ResponseInterface
    {
        $res = $this->periodeModel->deletePeriodeSafe($idPeriode);
        if (! $res['success']) {
            $code = str_contains($res['message'], 'tidak ditemukan') ? 404 : 409;

            return $this->jsonError($res['message'], $code);
        }

        return $this->jsonSuccess([], $res['message']);
    }

    private function resolveValidGuruId(): int
    {
        $idGuru = $this->getActorIdFromToken('id_guru', 'id_guru');
        if ($idGuru <= 0) {
            return 0;
        }

        $exists = $this->db->table('guru')->where('id_guru', $idGuru)->countAllResults();

        return $exists > 0 ? $idGuru : 0;
    }

    /**
     * Ambil daftar kelas yang secara resmi diampu oleh Guru dari tabel `kelas_guru`.
     *
     * @return list<array<string, mixed>>
     */
    private function getAssignedKelasList(int $idGuru): array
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
    private function getAssignedKelasIds(int $idGuru): array
    {
        $kelas = $this->getAssignedKelasList($idGuru);

        return array_values(array_map(static fn (array $r): int => (int) $r['id_kelas'], $kelas));
    }

    private function guruHasKelasAccess(int $idGuru, int $idKelas): bool
    {
        if ($idGuru <= 0 || $idKelas <= 0) {
            return false;
        }

        return in_array($idKelas, $this->getAssignedKelasIds($idGuru), true);
    }

    private function guruHasStudentAccess(int $idGuru, int $idAnak): bool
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

    private function childExists(int $idAnak): bool
    {
        if ($idAnak <= 0) {
            return false;
        }

        return $this->db->table('anak')->where('id_anak', $idAnak)->countAllResults() > 0;
    }

    /**
     * Ambil arsip penilaian umum lama secara read-only untuk anak di kelas Guru.
     *
     * @return list<array<string, mixed>>
     */
    private function getLegacyArchiveScopedToGuru(int $idGuru, ?int $idAnak = null): array
    {
        if (! $this->db->tableExists('penilaian_umum')) {
            return [];
        }

        $builder = $this->db->table('penilaian_umum pu')
            ->select('pu.*, a.nama_anak, a.nomor_induk, a.nisn, k.nama_kelas')
            ->join('anak a', 'pu.id_anak = a.id_anak', 'inner')
            ->join('kelas k', 'a.id_kelas = k.id_kelas', 'left')
            ->join('kelas_guru kg', 'a.id_kelas = kg.id_kelas', 'inner')
            ->where('kg.id_guru', $idGuru);

        if ($idAnak !== null && $idAnak > 0) {
            $builder->where('pu.id_anak', $idAnak);
        }

        return $builder
            ->orderBy('pu.tanggal_nilai', 'DESC')
            ->orderBy('pu.id_penilaian_umum', 'DESC')
            ->get()
            ->getResultArray();
    }

    // ─── PEDOMAN, KESIAPAN MASTER & USULAN GURU ──────────────────────────────

    /**
     * GET /api/guru/modul3/referensi
     * Memuat 7 aspek, indikator siap pakai (`disetujui + tervalidasi + aktif`), periode aktif, dan kelas Guru.
     */
    public function referensi(): ResponseInterface
    {
        $idGuru = $this->resolveValidGuruId();
        if ($idGuru <= 0) {
            return $this->jsonError('Akun Guru tidak valid.', 401);
        }

        $readiness         = $this->aspekModel->getReadinessSummary();
        $aspekList         = $this->aspekModel->getAllAspek(true, true);
        $indikatorPerAspek = $this->indikatorModel->getSelectableGroupedByAspek();
        $periodeList       = $this->periodeModel->getAllPeriode(false);
        $kelasSaya         = $this->getAssignedKelasList($idGuru);

        return $this->jsonSuccess([
            'readiness'           => $readiness,
            'aspek_list'          => $aspekList,
            'indikator_per_aspek' => $indikatorPerAspek,
            'periode_list'        => $periodeList,
            'kelas_saya'          => $kelasSaya,
        ], 'Referensi pedoman penilaian Modul 3 berhasil dimuat.');
    }

    /**
     * POST /api/guru/modul3/aspek/(:num)/usulan-rubrik
     * Guru mengajukan usulan perbaikan pedoman/rubrik aspek tanpa mengubah master aktif.
     */
    public function usulanRubrik($id = null): ResponseInterface
    {
        $idGuru = $this->resolveValidGuruId();
        if ($idGuru <= 0) {
            return $this->jsonError('Akun Guru tidak valid.', 401);
        }

        $idAspek = (int) $id;
        if ($idAspek <= 0) {
            return $this->jsonError('ID aspek tidak valid.', 400);
        }

        $input   = $this->getJsonOrPostInput();
        $catatan = trim((string) ($input['catatan_usulan'] ?? $input['usulan_perubahan'] ?? ''));

        $res = $this->aspekModel->submitRubrikProposalByGuru($idAspek, $idGuru, $catatan);
        if (! $res['success']) {
            $status = str_contains($res['message'], 'tidak ditemukan') ? 404 : 422;

            return $this->jsonError($res['message'], $status);
        }

        return $this->jsonSuccess([
            'aspek' => $res['data'] ?? [],
        ], $res['message']);
    }

    /**
     * GET /api/guru/modul3/indikator/usulan
     */
    public function usulanIndikatorIndex(): ResponseInterface
    {
        $idGuru = $this->resolveValidGuruId();
        if ($idGuru <= 0) {
            return $this->jsonError('Akun Guru tidak valid.', 401);
        }

        $status  = $this->request->getGet('status');
        $idAspek = $this->request->getGet('id_aspek') ? (int) $this->request->getGet('id_aspek') : null;

        $selectable = $this->indikatorModel->getSelectableGroupedByAspek();
        $usulanSaya = $this->indikatorModel->getProposals(
            $status !== null ? (string) $status : null,
            $idGuru,
            $idAspek
        );

        return $this->jsonSuccess([
            'indikator_aktif_per_aspek' => $selectable,
            'usulan_saya'               => $usulanSaya,
            'total_usulan'              => count($usulanSaya),
        ], 'Daftar usulan indikator Guru berhasil dimuat.');
    }

    /**
     * POST /api/guru/modul3/indikator/usulan
     * Guru mengajukan `usulan_baru` atau `usulan_ubah` (selalu nonaktif/draft sampai disetujui & divalidasi Admin).
     */
    public function usulanIndikatorStore(): ResponseInterface
    {
        $idGuru = $this->resolveValidGuruId();
        if ($idGuru <= 0) {
            return $this->jsonError('Akun Guru tidak valid.', 401);
        }

        $input = $this->getJsonOrPostInput();

        // Tolak tegas apabila klien mencoba mem-bypass persetujuan/validasi lembaga dari endpoint Guru.
        if (
            (isset($input['status_persetujuan']) && trim((string) $input['status_persetujuan']) === 'disetujui')
            || (isset($input['status_validasi']) && trim((string) $input['status_validasi']) === 'tervalidasi')
        ) {
            return $this->jsonError(
                'Guru tidak memiliki wewenang menyetujui atau mengesahkan indikator secara langsung. Usulan harus diproses Admin.',
                403
            );
        }

        $res = $this->indikatorModel->submitProposalByGuru($idGuru, $input);
        if (! $res['success']) {
            $status = str_contains($res['message'], 'tidak ditemukan') ? 404 : 422;

            return $this->jsonError($res['message'], $status);
        }

        return $this->jsonSuccess([
            'usulan' => $res['data'] ?? [],
        ], $res['message'], 201);
    }

    // ─── DAFTAR ANAK DIDIK & PENILAIAN 7 ASPEK (SCOPED KE KELAS GURU) ────────

    /**
     * GET /api/guru/modul3/anak
     */
    public function anakIndex(): ResponseInterface
    {
        $idGuru = $this->resolveValidGuruId();
        if ($idGuru <= 0) {
            return $this->jsonError('Akun Guru tidak valid.', 401);
        }

        $filterIdKelas   = $this->request->getGet('id_kelas') ? (int) $this->request->getGet('id_kelas') : null;
        $filterIdPeriode = $this->request->getGet('id_periode') ? (int) $this->request->getGet('id_periode') : null;
        $cari            = trim((string) ($this->request->getGet('cari') ?? ''));

        if ($filterIdKelas !== null && $filterIdKelas > 0 && ! $this->guruHasKelasAccess($idGuru, $filterIdKelas)) {
            return $this->jsonError('Anda tidak memiliki akses ke kelas yang dipilih.', 403);
        }

        $kelasSaya = $this->getAssignedKelasList($idGuru);

        $builder = $this->db->table('anak a')
            ->select('a.id_anak, a.nama_anak, a.nomor_induk, a.nisn, a.jenis_kelamin, a.tempat_lahir, a.tanggal_lahir, a.foto, a.id_kelas, k.nama_kelas')
            ->join('kelas k', 'a.id_kelas = k.id_kelas', 'inner')
            ->join('kelas_guru kg', 'k.id_kelas = kg.id_kelas', 'inner')
            ->where('kg.id_guru', $idGuru)
            ->distinct();

        if ($filterIdKelas !== null && $filterIdKelas > 0) {
            $builder->where('a.id_kelas', $filterIdKelas);
        }
        if ($cari !== '') {
            $builder->groupStart()
                ->like('a.nama_anak', $cari)
                ->orLike('a.nomor_induk', $cari)
                ->orLike('a.nisn', $cari)
                ->groupEnd();
        }

        $anakList = $builder
            ->orderBy('k.nama_kelas', 'ASC')
            ->orderBy('a.nama_anak', 'ASC')
            ->get()
            ->getResultArray();

        $anakIds    = array_values(array_map(static fn (array $r): int => (int) $r['id_anak'], $anakList));
        $statByAnak = [];

        if (! empty($anakIds)) {
            $statBuilder = $this->db->table('penilaian_umum_header')
                ->select('id_anak, COUNT(*) AS jumlah_penilaian, MAX(tanggal_nilai) AS tanggal_nilai_terakhir')
                ->whereIn('id_anak', $anakIds);

            if ($filterIdPeriode !== null && $filterIdPeriode > 0) {
                $statBuilder->where('id_periode', $filterIdPeriode);
            }

            $stats = $statBuilder->groupBy('id_anak')->get()->getResultArray();
            foreach ($stats as $s) {
                $statByAnak[(int) $s['id_anak']] = [
                    'jumlah_penilaian'       => (int) $s['jumlah_penilaian'],
                    'tanggal_nilai_terakhir' => $s['tanggal_nilai_terakhir'],
                ];
            }
        }

        foreach ($anakList as &$a) {
            $aid                         = (int) $a['id_anak'];
            $a['id_anak']                = $aid;
            $a['id_kelas']               = $a['id_kelas'] !== null ? (int) $a['id_kelas'] : null;
            $a['foto_url']               = $this->resolveAnakFotoUrl($a['foto'] ?? null);
            $a['jumlah_penilaian_modul3'] = $statByAnak[$aid]['jumlah_penilaian'] ?? 0;
            $a['tanggal_nilai_terakhir'] = $statByAnak[$aid]['tanggal_nilai_terakhir'] ?? null;
        }
        unset($a);

        return $this->jsonSuccess([
            'anak_list'  => $anakList,
            'kelas_saya' => $kelasSaya,
            'total'      => count($anakList),
        ], 'Daftar anak didik kelas Guru berhasil dimuat.');
    }

    /**
     * GET /api/guru/modul3/penilaian
     */
    public function penilaianIndex(): ResponseInterface
    {
        $idGuru = $this->resolveValidGuruId();
        if ($idGuru <= 0) {
            return $this->jsonError('Akun Guru tidak valid.', 401);
        }

        $idAnak       = $this->request->getGet('id_anak') ? (int) $this->request->getGet('id_anak') : null;
        $idKelas      = $this->request->getGet('id_kelas') ? (int) $this->request->getGet('id_kelas') : null;
        $includeArsip = $this->parseBoolFlag($this->request->getGet('include_arsip'));

        if ($idKelas !== null && $idKelas > 0 && ! $this->guruHasKelasAccess($idGuru, $idKelas)) {
            return $this->jsonError('Anda tidak memiliki akses membaca penilaian pada kelas tersebut.', 403);
        }

        if ($idAnak !== null && $idAnak > 0) {
            if (! $this->childExists($idAnak)) {
                return $this->jsonError('Data anak tidak ditemukan.', 404);
            }
            if (! $this->guruHasStudentAccess($idGuru, $idAnak)) {
                return $this->jsonError('Anda tidak memiliki akses terhadap anak didik tersebut.', 403);
            }
        }

        $filters = [
            'id_guru_akses'  => $idGuru,
            'id_anak'        => $idAnak,
            'id_kelas'       => $idKelas,
            'id_periode'     => $this->request->getGet('id_periode'),
            'tanggal_dari'   => $this->request->getGet('tanggal_dari'),
            'tanggal_sampai' => $this->request->getGet('tanggal_sampai'),
            'cari'           => $this->request->getGet('cari'),
        ];

        $list  = $this->penilaianModel->getListByFilter($filters, true);
        $arsip = $includeArsip ? $this->getLegacyArchiveScopedToGuru($idGuru, $idAnak) : [];

        return $this->jsonSuccess([
            'penilaian_list'       => $list,
            'total'                => count($list),
            'arsip_penilaian_umum' => $arsip,
        ], 'Daftar penilaian umum Modul 3 berhasil dimuat.');
    }

    /**
     * GET /api/guru/modul3/penilaian/(:num)
     */
    public function penilaianShow($id = null): ResponseInterface
    {
        $idGuru = $this->resolveValidGuruId();
        if ($idGuru <= 0) {
            return $this->jsonError('Akun Guru tidak valid.', 401);
        }

        $idPenilaian = (int) $id;
        if ($idPenilaian <= 0) {
            return $this->jsonError('ID penilaian tidak valid.', 400);
        }

        $detail = $this->penilaianModel->getDetailWithLogs($idPenilaian);
        if (! $detail) {
            return $this->jsonError('Data penilaian tidak ditemukan.', 404);
        }

        if (! $this->guruHasStudentAccess($idGuru, (int) $detail['id_anak'])) {
            return $this->jsonError('Anda tidak memiliki akses terhadap penilaian anak di luar kelas Anda.', 403);
        }

        return $this->jsonSuccess([
            'penilaian' => $detail,
        ]);
    }

    /**
     * Pastikan payload menerima kunci `aspek_nilai`, `details`, maupun alias `aspek`.
     *
     * @param array<string, mixed> $input
     *
     * @return array<string, mixed>
     */
    private function normalizeAssessmentPayload(array $input): array
    {
        if (! isset($input['aspek_nilai']) && ! isset($input['details']) && isset($input['aspek']) && is_array($input['aspek'])) {
            $input['aspek_nilai'] = $input['aspek'];
        }

        return $input;
    }

    /**
     * POST /api/guru/modul3/penilaian
     */
    public function penilaianStore(): ResponseInterface
    {
        $idGuru = $this->resolveValidGuruId();
        if ($idGuru <= 0) {
            return $this->jsonError('Akun Guru tidak valid.', 401);
        }

        $input  = $this->normalizeAssessmentPayload($this->getJsonOrPostInput());
        $idAnak = (int) ($input['id_anak'] ?? 0);

        if ($idAnak > 0) {
            if (! $this->childExists($idAnak)) {
                return $this->jsonError('Data anak tidak ditemukan.', 404);
            }
            if (! $this->guruHasStudentAccess($idGuru, $idAnak)) {
                return $this->jsonError('Anda hanya dapat menilai anak didik pada kelas yang Anda ampu.', 403);
            }
        }

        $res = $this->penilaianModel->createAssessmentWithDetails($idGuru, $input);
        if (! $res['success']) {
            $status = (
                str_contains($res['message'], 'sudah tercatat')
                || str_contains($res['message'], 'sudah memiliki penilaian')
            ) ? 409 : 422;

            return $this->jsonError($res['message'], $status);
        }

        $penilaianData = $res['data'] ?? [];
        $idPenilaian   = (int) ($penilaianData['id_penilaian'] ?? 0);
        $spkStatus     = $this->triggerModul5AutoSaw($idPenilaian, $idGuru);

        return $this->jsonSuccess([
            'penilaian'  => $penilaianData,
            'spk_status' => $spkStatus,
        ], $res['message'], 201);
    }

    /**
     * POST|PUT /api/guru/modul3/penilaian/(:num)
     */
    public function penilaianUpdate($id = null): ResponseInterface
    {
        $idGuru = $this->resolveValidGuruId();
        if ($idGuru <= 0) {
            return $this->jsonError('Akun Guru tidak valid.', 401);
        }

        $idPenilaian = (int) $id;
        if ($idPenilaian <= 0) {
            return $this->jsonError('ID penilaian tidak valid.', 400);
        }

        $existing = $this->penilaianModel->find($idPenilaian);
        if (! $existing) {
            return $this->jsonError('Data penilaian yang akan direvisi tidak ditemukan.', 404);
        }

        if (! $this->guruHasStudentAccess($idGuru, (int) $existing['id_anak'])) {
            return $this->jsonError('Anda tidak memiliki akses merevisi penilaian anak di luar kelas Anda.', 403);
        }

        $input = $this->normalizeAssessmentPayload($this->getJsonOrPostInput());
        $res   = $this->penilaianModel->updateAssessmentWithRevision($idPenilaian, $idGuru, $input);

        if (! $res['success']) {
            if (
                str_contains($res['message'], 'sudah tercatat')
                || str_contains($res['message'], 'sudah digunakan')
            ) {
                $status = 409;
            } elseif (str_contains($res['message'], 'tidak ditemukan')) {
                $status = 404;
            } else {
                $status = 422;
            }

            return $this->jsonError($res['message'], $status);
        }

        $penilaianData = $res['data'] ?? [];
        $spkStatus     = $this->triggerModul5AutoSaw($idPenilaian, $idGuru);

        return $this->jsonSuccess([
            'penilaian'  => $penilaianData,
            'spk_status' => $spkStatus,
        ], $res['message']);
    }

    /**
     * Pemicu otomatis SAW Modul 5 yang aman (fail-safe):
     * simpan/revisi Modul 3 tetap berhasil meski konfigurasi SPK belum divalidasi atau alternatif belum lengkap.
     *
     * @return array<string, mixed>
     */
    private function triggerModul5AutoSaw(int $idPenilaian, int $idGuru): array
    {
        if ($idPenilaian <= 0 || ! class_exists(\App\Libraries\SawSpkService::class) || ! $this->db->tableExists('spk_perhitungan')) {
            return [
                'triggered' => false,
                'status'    => 'modul5_belum_aktif',
            ];
        }

        try {
            $service = new \App\Libraries\SawSpkService($this->db);
            $sawRes  = $service->runForAssessment($idPenilaian, $idGuru, 'auto_modul3');

            return [
                'triggered'          => true,
                'success'            => (bool) ($sawRes['success'] ?? false),
                'status_perhitungan' => $sawRes['status_perhitungan'] ?? ($sawRes['data']['status_perhitungan'] ?? null),
                'id_perhitungan'     => $sawRes['data']['id_perhitungan'] ?? null,
                'message'            => $sawRes['message'] ?? null,
            ];
        } catch (\Throwable $e) {
            return [
                'triggered' => true,
                'success'   => false,
                'message'   => 'Perhitungan otomatis SPK SAW tertunda: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * GET /api/guru/modul3/penilaian/(:num)/riwayat
     */
    public function penilaianRiwayat($id = null): ResponseInterface
    {
        $idGuru = $this->resolveValidGuruId();
        if ($idGuru <= 0) {
            return $this->jsonError('Akun Guru tidak valid.', 401);
        }

        $idPenilaian = (int) $id;
        if ($idPenilaian <= 0) {
            return $this->jsonError('ID penilaian tidak valid.', 400);
        }

        $detail = $this->penilaianModel->getDetailWithLogs($idPenilaian);
        if (! $detail) {
            return $this->jsonError('Data penilaian tidak ditemukan.', 404);
        }

        if (! $this->guruHasStudentAccess($idGuru, (int) $detail['id_anak'])) {
            return $this->jsonError('Anda tidak memiliki akses melihat riwayat revisi anak di luar kelas Anda.', 403);
        }

        $logs = $detail['logs'] ?? [];

        return $this->jsonSuccess([
            'penilaian_ringkas' => [
                'id_penilaian'       => (int) $detail['id_penilaian'],
                'id_anak'            => (int) $detail['id_anak'],
                'nama_anak_snapshot' => $detail['nama_anak_snapshot'],
                'id_periode'         => (int) $detail['id_periode'],
                'nama_periode'       => $detail['nama_periode'] ?? null,
                'tanggal_nilai'      => $detail['tanggal_nilai'],
                'versi_saat_ini'     => (int) $detail['versi'],
                'updated_at'         => $detail['updated_at'],
            ],
            'logs'         => $logs,
            'total_revisi' => count($logs),
        ], 'Riwayat revisi penilaian berhasil dimuat.');
    }

    /**
     * GET /api/guru/modul3/anak/(:num)/perbandingan
     */
    public function perbandinganAnak($id = null): ResponseInterface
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
            return $this->jsonError('Anda tidak memiliki akses melihat perkembangan anak di luar kelas Anda.', 403);
        }

        $idPeriode = $this->request->getGet('id_periode') ? (int) $this->request->getGet('id_periode') : null;
        $timeline  = $this->penilaianModel->getComparisonByAnak($idAnak, $idPeriode);

        $anakRow = $this->db->table('anak a')
            ->select('a.id_anak, a.nama_anak, a.nomor_induk, a.nisn, a.jenis_kelamin, a.tempat_lahir, a.tanggal_lahir, a.foto, a.id_kelas, k.nama_kelas')
            ->join('kelas k', 'a.id_kelas = k.id_kelas', 'left')
            ->where('a.id_anak', $idAnak)
            ->get()
            ->getRowArray();

        if ($anakRow) {
            $anakRow['id_anak']  = (int) $anakRow['id_anak'];
            $anakRow['id_kelas'] = $anakRow['id_kelas'] !== null ? (int) $anakRow['id_kelas'] : null;
            $anakRow['foto_url'] = $this->resolveAnakFotoUrl($anakRow['foto'] ?? null);
        }

        return $this->jsonSuccess([
            'anak'       => $anakRow,
            'aspek_list' => $this->aspekModel->getAllAspek(true, false),
            'timeline'   => $timeline,
            'total'      => count($timeline),
        ], 'Perbandingan perkembangan anak berhasil dimuat.');
    }

    /**
     * Helper bersama untuk menyiapkan data ekspor PDF & Excel Penilaian SPK (7 Aspek 1–100).
     *
     * @return array{error?: ResponseInterface, anak?: array<string, mixed>, periodeLabel?: string, aspekList?: list<array<string, mixed>>, rows?: list<array<string, mixed>>, namaGuru?: string}
     */
    private function resolveExportSpkData(): array
    {
        $idGuru = $this->resolveValidGuruId();
        if ($idGuru <= 0) {
            return ['error' => $this->jsonError('Akun Guru tidak valid.', 401)];
        }

        $idAnak = (int) ($this->request->getGet('id_anak') ?? 0);
        if ($idAnak <= 0) {
            return ['error' => $this->jsonError('ID anak tidak valid.', 400)];
        }

        if (! $this->childExists($idAnak)) {
            return ['error' => $this->jsonError('Data anak tidak ditemukan.', 404)];
        }

        if (! $this->guruHasStudentAccess($idGuru, $idAnak)) {
            return ['error' => $this->jsonError('Anda tidak memiliki akses mengunduh penilaian anak di luar kelas Anda.', 403)];
        }

        $idPeriode = $this->request->getGet('id_periode') ? (int) $this->request->getGet('id_periode') : null;

        $anak = $this->db->table('anak a')
            ->select('a.id_anak, a.nama_anak, a.nomor_induk, a.nisn, a.id_kelas, k.nama_kelas')
            ->join('kelas k', 'a.id_kelas = k.id_kelas', 'left')
            ->where('a.id_anak', $idAnak)
            ->get()
            ->getRowArray();

        $guruRow  = $this->db->table('guru')->select('nama')->where('id_guru', $idGuru)->get()->getRowArray();
        $namaGuru = (string) ($guruRow['nama'] ?? 'Guru Kelas');

        $periodeLabel = 'Semua Periode';
        if ($idPeriode !== null && $idPeriode > 0) {
            $pRow = $this->db->table('periode_penilaian')->where('id_periode', $idPeriode)->get()->getRowArray();
            if ($pRow) {
                $periodeLabel = (string) ($pRow['nama_periode'] ?? 'Periode Terpilih');
            }
        }

        $aspekList = $this->db->table('ref_aspek_perkembangan')
            ->select('id_aspek, kode_aspek, nama_aspek, urutan')
            ->where('is_wajib', 1)
            ->where('is_active', 1)
            ->orderBy('urutan', 'ASC')
            ->orderBy('id_aspek', 'ASC')
            ->get()
            ->getResultArray();

        $rows = $this->penilaianModel->getListByFilter([
            'id_guru_akses' => $idGuru,
            'id_anak'       => $idAnak,
            'id_periode'    => $idPeriode ?: null,
        ], true);

        // Urutkan kronologis dari tanggal paling awal ke terbaru untuk laporan cetak
        usort($rows, static function (array $a, array $b): int {
            $cmpDate = strcmp((string) ($a['tanggal_nilai'] ?? ''), (string) ($b['tanggal_nilai'] ?? ''));
            if ($cmpDate !== 0) {
                return $cmpDate;
            }
            return ((int) ($a['id_penilaian'] ?? 0)) <=> ((int) ($b['id_penilaian'] ?? 0));
        });

        return [
            'anak'         => $anak ?: [],
            'periodeLabel' => $periodeLabel,
            'aspekList'    => $aspekList,
            'rows'         => $rows,
            'namaGuru'     => $namaGuru,
        ];
    }

    /**
     * GET /api/guru/modul3/penilaian/export-excel
     */
    public function penilaianExportExcel(): ResponseInterface
    {
        $resolved = $this->resolveExportSpkData();
        if (isset($resolved['error'])) {
            return $resolved['error'];
        }

        $anak         = $resolved['anak'];
        $periodeLabel = $resolved['periodeLabel'];
        $aspekList    = $resolved['aspekList'];
        $rows         = $resolved['rows'];
        $namaGuru     = $resolved['namaGuru'];

        $totalCols = 6 + count($aspekList);
        $e         = static fn ($v): string => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');

        $html = '<!DOCTYPE html><html><head><meta charset="UTF-8"><style>'
            . 'table { border-collapse: collapse; font-family: Arial, sans-serif; font-size: 11pt; }'
            . 'th, td { border: 1px solid #333; padding: 6px 8px; vertical-align: middle; }'
            . 'th { background-color: #065f46; color: #ffffff; font-weight: bold; text-align: center; }'
            . '.meta td { border: none; padding: 3px 6px; }'
            . '</style></head><body>';

        $html .= '<table border="1" cellpadding="6">';
        $html .= '<tr><th colspan="' . $totalCols . '" style="font-size:14pt; background:#065f46; color:#ffffff; text-align:center;">'
            . 'REKAP PENILAIAN SPK (7 ASPEK PERKEMBANGAN ANAK) — TKA PAUDQU NURUL YAQIN'
            . '</th></tr>';
        $html .= '<tr><td colspan="2"><b>Nama Anak</b></td><td colspan="' . ($totalCols - 2) . '">' . $e($anak['nama_anak'] ?? '-') . '</td></tr>';
        $html .= '<tr><td colspan="2"><b>Nomor Induk / NISN</b></td><td colspan="' . ($totalCols - 2) . '">' . $e(($anak['nomor_induk'] ?? '-') . (! empty($anak['nisn']) ? ' / ' . $anak['nisn'] : '')) . '</td></tr>';
        $html .= '<tr><td colspan="2"><b>Kelas</b></td><td colspan="' . ($totalCols - 2) . '">' . $e($anak['nama_kelas'] ?? '-') . '</td></tr>';
        $html .= '<tr><td colspan="2"><b>Periode</b></td><td colspan="' . ($totalCols - 2) . '">' . $e($periodeLabel) . '</td></tr>';
        $html .= '<tr><td colspan="2"><b>Guru Pengampu</b></td><td colspan="' . ($totalCols - 2) . '">' . $e($namaGuru) . '</td></tr>';
        $html .= '<tr><td colspan="' . $totalCols . '"></td></tr>';

        $html .= '<tr>';
        $html .= '<th>No</th><th>Tanggal</th><th>Periode</th><th>Versi</th>';
        foreach ($aspekList as $asp) {
            $html .= '<th>' . $e($asp['nama_aspek']) . '</th>';
        }
        $html .= '<th>Rata-rata</th><th>Catatan Umum</th>';
        $html .= '</tr>';

        if (empty($rows)) {
            $html .= '<tr><td colspan="' . $totalCols . '" align="center">Belum ada data penilaian SPK pada periode yang dipilih.</td></tr>';
        } else {
            foreach ($rows as $idx => $r) {
                $scoreMap = [];
                $sum      = 0;
                $cnt      = 0;
                foreach ($r['details'] ?? [] as $d) {
                    $scoreMap[(int) $d['id_aspek']] = (int) $d['nilai'];
                    $sum += (int) $d['nilai'];
                    $cnt++;
                }
                $avg = $cnt > 0 ? number_format($sum / $cnt, 1) : '-';
                $tgl = ! empty($r['tanggal_nilai']) ? date('d-m-Y', strtotime((string) $r['tanggal_nilai'])) : '-';

                $html .= '<tr>';
                $html .= '<td align="center">' . ($idx + 1) . '</td>';
                $html .= '<td align="center">' . $e($tgl) . '</td>';
                $html .= '<td>' . $e($r['nama_periode'] ?? '-') . '</td>';
                $html .= '<td align="center">v' . (int) ($r['versi'] ?? 1) . '</td>';
                foreach ($aspekList as $asp) {
                    $val = $scoreMap[(int) $asp['id_aspek']] ?? '-';
                    $html .= '<td align="center">' . $e($val) . '</td>';
                }
                $html .= '<td align="center"><b>' . $e($avg) . '</b></td>';
                $html .= '<td>' . $e($r['catatan_umum'] ?? '-') . '</td>';
                $html .= '</tr>';
            }
        }

        $html .= '</table></body></html>';

        $safeNama = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) ($anak['nama_anak'] ?? 'Anak'));
        $filename = 'Rekap_Penilaian_SPK_' . trim((string) $safeNama, '_') . '_' . date('Ymd') . '.xls';

        return $this->response
            ->setStatusCode(200)
            ->setHeader('Content-Type', 'application/vnd.ms-excel; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->setHeader('Cache-Control', 'max-age=0')
            ->setBody("\xEF\xBB\xBF" . $html);
    }

    /**
     * GET /api/guru/modul3/penilaian/export-pdf
     */
    public function penilaianExportPdf(): ResponseInterface
    {
        $resolved = $this->resolveExportSpkData();
        if (isset($resolved['error'])) {
            return $resolved['error'];
        }

        $anak         = $resolved['anak'];
        $periodeLabel = $resolved['periodeLabel'];
        $aspekList    = $resolved['aspekList'];
        $rows         = $resolved['rows'];
        $namaGuru     = $resolved['namaGuru'];

        $totalCols = 6 + count($aspekList);
        $e         = static fn ($v): string => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');

        $html = '<!DOCTYPE html><html><head><meta charset="UTF-8"><style>'
            . 'body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1f2937; }'
            . '.header { text-align: center; border-bottom: 2px solid #065f46; padding-bottom: 8px; margin-bottom: 12px; }'
            . '.header h2 { margin: 0 0 3px 0; font-size: 14px; color: #065f46; }'
            . '.header p { margin: 0; font-size: 10px; color: #4b5563; }'
            . '.info-table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }'
            . '.info-table td { border: none; padding: 3px 4px; font-size: 10px; }'
            . '.data-table { width: 100%; border-collapse: collapse; }'
            . '.data-table th, .data-table td { border: 1px solid #cbd5e1; padding: 5px 6px; vertical-align: middle; }'
            . '.data-table th { background: #065f46; color: #ffffff; font-weight: bold; text-align: center; font-size: 9.5px; }'
            . '.data-table tr:nth-child(even) td { background: #f8fafc; }'
            . '.text-center { text-align: center; }'
            . '.fw-bold { font-weight: bold; }'
            . '.footer-sign { margin-top: 24px; width: 100%; border-collapse: collapse; }'
            . '.footer-sign td { border: none; vertical-align: top; }'
            . '</style></head><body>';

        $html .= '<div class="header">'
            . '<h2>REKAP PENILAIAN SPK (7 ASPEK PERKEMBANGAN ANAK)</h2>'
            . '<p>TKA PAUDQU Nurul Yaqin — Skala Skor Penilaian 1–100</p>'
            . '</div>';

        $html .= '<table class="info-table">'
            . '<tr>'
            . '<td style="width:15%;"><b>Nama Anak</b></td><td style="width:35%;">: ' . $e($anak['nama_anak'] ?? '-') . '</td>'
            . '<td style="width:15%;"><b>Periode</b></td><td style="width:35%;">: ' . $e($periodeLabel) . '</td>'
            . '</tr>'
            . '<tr>'
            . '<td><b>Kelas</b></td><td>: ' . $e($anak['nama_kelas'] ?? '-') . '</td>'
            . '<td><b>Tanggal Cetak</b></td><td>: ' . $e(date('d-m-Y')) . '</td>'
            . '</tr>'
            . '<tr>'
            . '<td><b>NIS / NISN</b></td><td>: ' . $e(($anak['nomor_induk'] ?? '-') . (! empty($anak['nisn']) ? ' / ' . $anak['nisn'] : '')) . '</td>'
            . '<td><b>Guru Pengampu</b></td><td>: ' . $e($namaGuru) . '</td>'
            . '</tr>'
            . '</table>';

        $html .= '<table class="data-table"><thead><tr>';
        $html .= '<th style="width:28px;">No</th><th style="width:68px;">Tanggal</th><th style="width:110px;">Periode</th><th style="width:36px;">Versi</th>';
        foreach ($aspekList as $asp) {
            $html .= '<th>' . $e($asp['nama_aspek']) . '</th>';
        }
        $html .= '<th style="width:52px;">Rata-rata</th><th style="width:150px;">Catatan Umum</th>';
        $html .= '</tr></thead><tbody>';

        if (empty($rows)) {
            $html .= '<tr><td colspan="' . $totalCols . '" class="text-center">Belum ada data penilaian SPK pada periode yang dipilih.</td></tr>';
        } else {
            foreach ($rows as $idx => $r) {
                $scoreMap = [];
                $sum      = 0;
                $cnt      = 0;
                foreach ($r['details'] ?? [] as $d) {
                    $scoreMap[(int) $d['id_aspek']] = (int) $d['nilai'];
                    $sum += (int) $d['nilai'];
                    $cnt++;
                }
                $avg = $cnt > 0 ? number_format($sum / $cnt, 1) : '-';
                $tgl = ! empty($r['tanggal_nilai']) ? date('d-m-Y', strtotime((string) $r['tanggal_nilai'])) : '-';

                $html .= '<tr>';
                $html .= '<td class="text-center">' . ($idx + 1) . '</td>';
                $html .= '<td class="text-center">' . $e($tgl) . '</td>';
                $html .= '<td>' . $e($r['nama_periode'] ?? '-') . '</td>';
                $html .= '<td class="text-center">v' . (int) ($r['versi'] ?? 1) . '</td>';
                foreach ($aspekList as $asp) {
                    $val = $scoreMap[(int) $asp['id_aspek']] ?? '-';
                    $html .= '<td class="text-center">' . $e($val) . '</td>';
                }
                $html .= '<td class="text-center fw-bold">' . $e($avg) . '</td>';
                $html .= '<td>' . $e($r['catatan_umum'] ?? '-') . '</td>';
                $html .= '</tr>';
            }
        }

        $html .= '</tbody></table>';

        $html .= '<table class="footer-sign"><tr>'
            . '<td style="width:65%;"></td>'
            . '<td style="width:35%; text-align:center;">'
            . 'Guru Kelas,<br><br><br><br>'
            . '<b>' . $e($namaGuru) . '</b>'
            . '</td>'
            . '</tr></table>';

        $html .= '</body></html>';

        $dompdf = new Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        $safeNama = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) ($anak['nama_anak'] ?? 'Anak'));
        $filename = 'Rekap_Penilaian_SPK_' . trim((string) $safeNama, '_') . '_' . date('Ymd') . '.pdf';

        return $this->response
            ->setStatusCode(200)
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->setBody($dompdf->output());
    }
}

