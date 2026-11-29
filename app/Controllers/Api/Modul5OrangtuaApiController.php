<?php

namespace App\Controllers\Api;

use CodeIgniter\HTTP\ResponseInterface;

/**
 * Modul5OrangtuaApiController
 *
 * Endpoint REST API Modul 5 khusus role Orang Tua (`filter => api_auth:orangtua`):
 * - Bersifat READ-ONLY untuk rekomendasi kegiatan terbaik & alasan perkembangan anak terhubung.
 * - DILARANG melihat anak lain, rekap kelas, maupun memicu/mengubah konfigurasi SAW (`403`).
 */
class Modul5OrangtuaApiController extends Modul5BaseApiController
{
    /**
     * GET /api/orangtua/modul5/rekomendasi
     */
    public function rekomendasi(): ResponseInterface
    {
        $anak = $this->resolveConnectedChild();
        if (! $anak) {
            return $this->jsonError('Sesi Orang Tua atau data anak terhubung tidak valid.', 401);
        }

        $idAnak = (int) $anak['id_anak'];
        if ($guard = $this->guardRequestedAnakParam($idAnak)) {
            return $guard;
        }
        if ($guardKelas = $this->guardClassQueryForbidden()) {
            return $guardKelas;
        }

        $idPeriode = $this->request->getGet('id_periode') ? (int) $this->request->getGet('id_periode') : null;
        if (! $idPeriode) {
            $activePeriode = $this->resolveFirstActivePeriode();
            $idPeriode     = $activePeriode ? (int) $activePeriode['id_periode'] : 0;
        }

        $latest = $idPeriode > 0
            ? $this->spkPerhitunganModel->getLatestForAnakPeriode($idAnak, $idPeriode, false)
            : null;

        $ringkasan = $latest ? $this->spkPerhitunganModel->formatForOrangtua($latest) : null;

        return $this->jsonSuccess([
            'anak'         => $anak,
            'id_periode'   => $idPeriode > 0 ? $idPeriode : null,
            'periode_list' => $this->periodeModel->getAllPeriode(true),
            'hasil_spk'    => $ringkasan,
            'rekomendasi'  => $ringkasan['rekomendasi_per_aspek'] ?? [],
        ], $ringkasan ? 'Rekomendasi kegiatan anak berhasil dimuat.' : 'Belum ada rekomendasi kegiatan untuk periode ini.');
    }

    /**
     * GET /api/orangtua/modul5/riwayat
     */
    public function riwayat(): ResponseInterface
    {
        $anak = $this->resolveConnectedChild();
        if (! $anak) {
            return $this->jsonError('Sesi Orang Tua atau data anak terhubung tidak valid.', 401);
        }

        $idAnak = (int) $anak['id_anak'];
        if ($guard = $this->guardRequestedAnakParam($idAnak)) {
            return $guard;
        }
        if ($guardKelas = $this->guardClassQueryForbidden()) {
            return $guardKelas;
        }

        $idPeriode = $this->request->getGet('id_periode') ? (int) $this->request->getGet('id_periode') : null;
        $rawList   = $this->spkPerhitunganModel->getHistoryList([
            'id_anak'    => $idAnak,
            'id_periode' => $idPeriode,
        ]);

        // Bersihkan field internal Guru/konfigurasi agar tidak terekspos ke Orang Tua
        $list = array_map(static fn (array $r): array => [
            'id_perhitungan'        => (int) $r['id_perhitungan'],
            'kode_perhitungan'      => (string) $r['kode_perhitungan'],
            'id_periode'            => (int) $r['id_periode'],
            'nama_periode_snapshot' => (string) $r['nama_periode_snapshot'],
            'tahun_ajaran_snapshot' => (string) $r['tahun_ajaran_snapshot'],
            'semester_snapshot'     => (string) $r['semester_snapshot'],
            'tanggal_nilai'         => $r['tanggal_nilai'] ?? null,
            'versi_penilaian'       => $r['versi_penilaian'] ?? null,
            'dihitung_pada'         => (string) $r['dihitung_pada'],
            'status_perhitungan'    => (string) $r['status_perhitungan'],
            'is_latest'             => (int) $r['is_latest'],
            'ringkasan_catatan'     => $r['ringkasan_catatan'] ?? null,
            'ringkasan_aspek'       => $r['ringkasan_aspek'] ?? [],
        ], $rawList);

        return $this->jsonSuccess([
            'anak'    => $anak,
            'riwayat' => $list,
            'total'   => count($list),
        ], 'Riwayat rekomendasi kegiatan anak berhasil dimuat.');
    }

    /**
     * GET /api/orangtua/modul5/perhitungan/(:num)
     */
    public function perhitunganShow($id = null): ResponseInterface
    {
        $anak = $this->resolveConnectedChild();
        if (! $anak) {
            return $this->jsonError('Sesi Orang Tua atau data anak terhubung tidak valid.', 401);
        }

        $idPerhitungan = (int) $id;
        if ($idPerhitungan <= 0) {
            return $this->jsonError('ID perhitungan tidak valid.', 400);
        }

        $detail = $this->spkPerhitunganModel->getPerhitunganDetail($idPerhitungan, false);
        if (! $detail) {
            return $this->jsonError('Riwayat rekomendasi tidak ditemukan.', 404);
        }

        if ((int) $detail['id_anak'] !== (int) $anak['id_anak']) {
            return $this->jsonError('Akses ditolak. Anda hanya dapat melihat rekomendasi anak Anda sendiri.', 403);
        }

        return $this->jsonSuccess([
            'anak'      => $anak,
            'hasil_spk' => $this->spkPerhitunganModel->formatForOrangtua($detail),
        ]);
    }

    /**
     * Blokir akses ringkasan kelas maupun aksi tulis dari role Orang Tua.
     */
    public function forbiddenAccess(): ResponseInterface
    {
        return $this->jsonError(
            'Akses ditolak. Orang Tua hanya dapat melihat ringkasan rekomendasi perkembangan anak sendiri (read-only).',
            403
        );
    }

    private function guardClassQueryForbidden(): ?ResponseInterface
    {
        $reqKelas = $this->request->getGet('id_kelas');
        if ($reqKelas !== null && trim((string) $reqKelas) !== '') {
            return $this->jsonError('Akses ditolak. Orang Tua tidak berwenang melihat rekap SPK tingkat kelas.', 403);
        }

        return null;
    }
}

