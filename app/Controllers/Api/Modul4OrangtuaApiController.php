<?php

namespace App\Controllers\Api;

use App\Filters\ApiAuthFilter;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Modul4OrangtuaApiController
 *
 * Read-only API untuk Orang Tua melihat rekomendasi & detail kegiatan pembelajaran
 * khusus bagi anak yang terhubung dengan akun Orang Tua.
 * Menolak seluruh akses ringkasan kelas maupun data anak milik keluarga lain.
 */
class Modul4OrangtuaApiController extends Modul3BaseApiController
{
    /**
     * GET /api/orangtua/modul4/rekomendasi
     */
    public function rekomendasi(): ResponseInterface
    {
        // Blokir keras upaya meminta ringkasan tingkat kelas atau semua anak
        if (
            $this->request->getGet('id_kelas') !== null
            || $this->request->getGet('ringkasan_kelas') !== null
            || $this->request->getGet('semua_anak') !== null
        ) {
            return $this->jsonError('Orang Tua tidak diizinkan mengakses ringkasan rekomendasi kelas.', 403);
        }

        $context = $this->resolveOrangTuaAnakContext();
        if (isset($context['error'])) {
            return $context['error'];
        }

        $anak    = $context['anak'];
        $idAnak  = (int) $anak['id_anak'];

        $requestedAnak = (int) ($this->request->getGet('id_anak') ?? 0);
        if ($requestedAnak > 0 && $requestedAnak !== $idAnak) {
            return $this->jsonError('Anda tidak memiliki akses untuk melihat rekomendasi kegiatan anak lain.', 403);
        }

        $idPeriode = (int) ($this->request->getGet('id_periode') ?? 0);
        if ($idPeriode <= 0) {
            $activePeriodes = $this->periodeModel->getActivePeriode();
            if (! empty($activePeriodes)) {
                $idPeriode = (int) $activePeriodes[0]['id_periode'];
            }
        }

        $spkRaw = null;
        if ($idPeriode > 0) {
            $spkRaw = $this->penilaianModel->getSpkScoresByAnakPeriode($idAnak, $idPeriode);
        }
        $spkAnak = $spkRaw !== null
            ? array_merge(['sudah_dinilai' => true], $spkRaw)
            : ['sudah_dinilai' => false, 'id_anak' => $idAnak, 'id_periode' => $idPeriode > 0 ? $idPeriode : null, 'skor_per_aspek' => null];

        $kegiatanModel   = $this->kegiatanModel();
        $rekomendasiAnak = $kegiatanModel->getRecommendationReadOnlyForAnak($idAnak, $idPeriode > 0 ? $idPeriode : null);

        // Sertakan katalog kegiatan aktif sebagai referensi stimulasi rumah untuk aspek perkembangan anak
        $referensiKegiatan = $kegiatanModel->getAllWithRelations(null, null, true, null);
        $referensiSanitized = array_map(static function (array $k): array {
            return [
                'id_kegiatan'         => (int) $k['id_kegiatan'],
                'nama_kegiatan'       => (string) $k['nama_kegiatan'],
                'deskripsi_kegiatan'  => $k['deskripsi_kegiatan'],
                'tujuan_pembelajaran' => $k['tujuan_pembelajaran'],
                'indikator_dilatih'   => $k['indikator_dilatih'],
                'tingkat_kesulitan'   => $k['tingkat_kesulitan'],
                'alat_bahan'          => $k['alat_bahan'],
                'langkah_pelaksanaan' => $k['langkah_pelaksanaan'],
                'hasil_diharapkan'    => $k['hasil_diharapkan'],
                'aspek'               => $k['aspek'],
                'indikator'           => $k['indikator'],
            ];
        }, $referensiKegiatan);

        return $this->jsonSuccess([
            'anak' => [
                'id_anak'        => $idAnak,
                'nama_anak'      => (string) $anak['nama_anak'],
                'nama_panggilan' => (string) $anak['nama_panggilan'],
                'nama_kelas'     => $anak['nama_kelas'] ?? null,
                'foto_url'       => $this->resolveAnakFotoUrl($anak['foto'] ?? null),
            ],
            'id_periode_aktif'         => $idPeriode > 0 ? $idPeriode : null,
            'ringkasan_penilaian_anak' => $spkAnak,
            'rekomendasi'              => $rekomendasiAnak,
            'referensi_kegiatan_aktif' => $referensiSanitized,
        ]);
    }

    /**
     * GET /api/orangtua/modul4/kegiatan/(:num)
     */
    public function kegiatanShow(int $id): ResponseInterface
    {
        $context = $this->resolveOrangTuaAnakContext();
        if (isset($context['error'])) {
            return $context['error'];
        }

        $kegiatan = $this->kegiatanModel()->getDetailWithRelations($id);
        if (! $kegiatan) {
            return $this->jsonError('Kegiatan pembelajaran tidak ditemukan.', 404);
        }

        // Pastikan Orang Tua hanya melihat kegiatan yang aktif (atau pernah direkomendasikan untuk anaknya)
        if ((int) $kegiatan['is_active'] !== 1) {
            $rekAnak = $this->kegiatanModel()->getRecommendationReadOnlyForAnak((int) $context['anak']['id_anak']);
            $allowedFromRek = false;
            foreach ($rekAnak['daftar_rekomendasi'] ?? [] as $row) {
                if ((int) ($row['id_kegiatan'] ?? 0) === $id) {
                    $allowedFromRek = true;
                    break;
                }
            }
            if (! $allowedFromRek) {
                return $this->jsonError('Kegiatan pembelajaran tidak tersedia.', 404);
            }
        }

        return $this->jsonSuccess([
            'kegiatan' => [
                'id_kegiatan'         => (int) $kegiatan['id_kegiatan'],
                'nama_kegiatan'       => (string) $kegiatan['nama_kegiatan'],
                'deskripsi_kegiatan'  => $kegiatan['deskripsi_kegiatan'],
                'tujuan_pembelajaran' => $kegiatan['tujuan_pembelajaran'],
                'indikator_dilatih'   => $kegiatan['indikator_dilatih'],
                'tingkat_kesulitan'   => $kegiatan['tingkat_kesulitan'],
                'alat_bahan'          => $kegiatan['alat_bahan'],
                'langkah_pelaksanaan' => $kegiatan['langkah_pelaksanaan'],
                'hasil_diharapkan'    => $kegiatan['hasil_diharapkan'],
                'aspek'               => $kegiatan['aspek'],
                'indikator'           => $kegiatan['indikator'],
            ],
        ]);
    }

    /**
     * @return array{orangtua?: array<string, mixed>, anak?: array<string, mixed>, error?: ResponseInterface}
     */
    private function resolveOrangTuaAnakContext(): array
    {
        $curr   = ApiAuthFilter::$currentUser ?? [];
        $idAnak = (int) ($curr['id_anak'] ?? $curr['id'] ?? session('id_anak') ?? session('user_id') ?? 0);
        $idOrtu = (int) ($curr['id_ortu'] ?? session('id_ortu') ?? 0);

        if ($idAnak <= 0 && $idOrtu <= 0) {
            return ['error' => $this->jsonError('Identitas akun orang tua tidak valid.', 401)];
        }

        $builder = $this->db->table('anak a')
            ->select('
                a.id_anak, a.id_ortu, a.nama_anak, a.nama_panggilan, a.foto,
                k.nama_kelas, ot.nama_ortu
            ')
            ->join('orang_tua ot', 'a.id_ortu = ot.id_ortu', 'left')
            ->join('kelas k', 'a.id_kelas = k.id_kelas', 'left');

        if ($idAnak > 0) {
            $builder->where('a.id_anak', $idAnak);
        } else {
            $builder->where('a.id_ortu', $idOrtu);
        }

        $row = $builder->orderBy('a.id_anak', 'ASC')->get()->getRowArray();

        if (! $row) {
            return ['error' => $this->jsonError('Data anak yang terhubung dengan akun orang tua tidak ditemukan.', 404)];
        }

        if ($idOrtu > 0 && (int) ($row['id_ortu'] ?? 0) !== $idOrtu) {
            return ['error' => $this->jsonError('Akses ditolak: anak tidak terhubung dengan akun orang tua ini.', 403)];
        }

        return [
            'orangtua' => $row,
            'anak'     => $row,
        ];
    }
}
