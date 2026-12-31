<?php

namespace App\Controllers\Api;

use App\Filters\ApiAuthFilter;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Modul3OrangtuaApiController
 *
 * Endpoint REST API Modul 3 khusus role Orang Tua (`filter => api_auth:orangtua`), bersifat READ-ONLY:
 * - Hanya dapat melihat perkembangan anak yang terhubung pada akun login (`id_anak` / `id_ortu`)
 * - Tidak dapat menulis, mengubah, atau menghapus data penilaian
 * - Tidak mengekspos password, username, atau NIK guru/user lain
 */
class Modul3OrangtuaApiController extends Modul3BaseApiController
{
    /**
     * Resolusi anak terhubung dari token JWT / session Orang Tua secara aman.
     *
     * @return ?array<string, mixed>
     */
    private function resolveConnectedChild(): ?array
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

    /**
     * Pastikan jika klien mengirim `?id_anak=`, nilainya tepat sama dengan anak terhubung.
     */
    private function guardRequestedAnakParam(int $connectedIdAnak): ?ResponseInterface
    {
        $reqAnak = $this->request->getGet('id_anak');
        if ($reqAnak !== null && trim((string) $reqAnak) !== '' && (int) $reqAnak !== $connectedIdAnak) {
            return $this->jsonError('Akses ditolak. Anda hanya dapat melihat hasil perkembangan anak Anda sendiri.', 403);
        }

        return null;
    }

    /**
     * GET /api/orangtua/modul3/ringkasan
     */
    public function ringkasan(): ResponseInterface
    {
        $anak = $this->resolveConnectedChild();
        if (! $anak) {
            return $this->jsonError('Sesi Orang Tua atau data anak terhubung tidak valid.', 401);
        }

        $idAnak = (int) $anak['id_anak'];
        if ($guard = $this->guardRequestedAnakParam($idAnak)) {
            return $guard;
        }

        $semuaPenilaian = $this->penilaianModel->getListByFilter(['id_anak' => $idAnak], true);
        $terbaru        = array_slice($semuaPenilaian, 0, 5);

        $arsipCount = 0;
        if ($this->db->tableExists('penilaian_umum')) {
            $arsipCount = (int) $this->db->table('penilaian_umum')
                ->where('id_anak', $idAnak)
                ->countAllResults();
        }

        $aspekList   = $this->aspekModel->getAllAspek(true, false);
        $periodeList = $this->periodeModel->getAllPeriode(false);

        return $this->jsonSuccess([
            'anak'                       => $anak,
            'aspek_list'                 => $aspekList,
            'periode_list'               => $periodeList,
            'penilaian_terbaru'          => $terbaru,
            'total_penilaian_modul3'     => count($semuaPenilaian),
            'total_arsip_penilaian_umum' => $arsipCount,
        ], 'Ringkasan perkembangan anak berhasil dimuat.');
    }

    /**
     * GET /api/orangtua/modul3/penilaian
     */
    public function penilaianIndex(): ResponseInterface
    {
        $anak = $this->resolveConnectedChild();
        if (! $anak) {
            return $this->jsonError('Sesi Orang Tua atau data anak terhubung tidak valid.', 401);
        }

        $idAnak = (int) $anak['id_anak'];
        if ($guard = $this->guardRequestedAnakParam($idAnak)) {
            return $guard;
        }

        $includeArsip = $this->parseBoolFlag($this->request->getGet('include_arsip'));

        $filters = [
            'id_anak'        => $idAnak,
            'id_periode'     => $this->request->getGet('id_periode'),
            'tanggal_dari'   => $this->request->getGet('tanggal_dari'),
            'tanggal_sampai' => $this->request->getGet('tanggal_sampai'),
        ];

        $list  = $this->penilaianModel->getListByFilter($filters, true);
        $arsip = $includeArsip ? $this->penilaianModel->getLegacyArchiveByAnak($idAnak) : [];

        return $this->jsonSuccess([
            'anak'                 => $anak,
            'penilaian_list'       => $list,
            'total'                => count($list),
            'arsip_penilaian_umum' => $arsip,
        ], 'Daftar riwayat penilaian perkembangan anak berhasil dimuat.');
    }

    /**
     * GET /api/orangtua/modul3/penilaian/(:num)
     */
    public function penilaianShow($id = null): ResponseInterface
    {
        $anak = $this->resolveConnectedChild();
        if (! $anak) {
            return $this->jsonError('Sesi Orang Tua atau data anak terhubung tidak valid.', 401);
        }

        $idPenilaian = (int) $id;
        if ($idPenilaian <= 0) {
            return $this->jsonError('ID penilaian tidak valid.', 400);
        }

        $detail = $this->penilaianModel->getDetailWithLogs($idPenilaian);
        if (! $detail) {
            return $this->jsonError('Data penilaian tidak ditemukan.', 404);
        }

        if ((int) $detail['id_anak'] !== (int) $anak['id_anak']) {
            return $this->jsonError('Akses ditolak. Anda hanya dapat melihat penilaian anak Anda sendiri.', 403);
        }

        return $this->jsonSuccess([
            'anak'      => $anak,
            'penilaian' => $detail,
        ]);
    }

    /**
     * GET /api/orangtua/modul3/penilaian/(:num)/riwayat
     */
    public function penilaianRiwayat($id = null): ResponseInterface
    {
        $anak = $this->resolveConnectedChild();
        if (! $anak) {
            return $this->jsonError('Sesi Orang Tua atau data anak terhubung tidak valid.', 401);
        }

        $idPenilaian = (int) $id;
        if ($idPenilaian <= 0) {
            return $this->jsonError('ID penilaian tidak valid.', 400);
        }

        $detail = $this->penilaianModel->getDetailWithLogs($idPenilaian);
        if (! $detail) {
            return $this->jsonError('Data penilaian tidak ditemukan.', 404);
        }

        if ((int) $detail['id_anak'] !== (int) $anak['id_anak']) {
            return $this->jsonError('Akses ditolak. Anda hanya dapat melihat riwayat penilaian anak Anda sendiri.', 403);
        }

        $logs = $detail['logs'] ?? [];

        return $this->jsonSuccess([
            'anak'              => $anak,
            'penilaian_ringkas' => [
                'id_penilaian'       => (int) $detail['id_penilaian'],
                'nama_anak_snapshot' => $detail['nama_anak_snapshot'],
                'id_periode'         => (int) $detail['id_periode'],
                'nama_periode'       => $detail['nama_periode'] ?? null,
                'tanggal_nilai'      => $detail['tanggal_nilai'],
                'versi_saat_ini'     => (int) $detail['versi'],
                'updated_at'         => $detail['updated_at'],
            ],
            'logs'         => $logs,
            'total_revisi' => count($logs),
        ], 'Riwayat perubahan penilaian anak berhasil dimuat.');
    }

    /**
     * GET /api/orangtua/modul3/perbandingan
     */
    public function perbandingan(): ResponseInterface
    {
        $anak = $this->resolveConnectedChild();
        if (! $anak) {
            return $this->jsonError('Sesi Orang Tua atau data anak terhubung tidak valid.', 401);
        }

        $idAnak = (int) $anak['id_anak'];
        if ($guard = $this->guardRequestedAnakParam($idAnak)) {
            return $guard;
        }

        $idPeriode = $this->request->getGet('id_periode') ? (int) $this->request->getGet('id_periode') : null;
        $timeline  = $this->penilaianModel->getComparisonByAnak($idAnak, $idPeriode);

        return $this->jsonSuccess([
            'anak'       => $anak,
            'aspek_list' => $this->aspekModel->getAllAspek(true, false),
            'timeline'   => $timeline,
            'total'      => count($timeline),
        ], 'Perbandingan perkembangan anak berhasil dimuat.');
    }
}

