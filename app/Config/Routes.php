<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// Auto-routing dinonaktifkan agar tidak ada bypass filter lewat URL langsung
$routes->setAutoRoute(false);

// ─── CORS PREFLIGHT ───────────────────────────────────────────────────────────
$routes->options('(:any)', static function () {
    return service('response')->setStatusCode(200);
});

// ─── RESTFUL API (/api) ───────────────────────────────────────────────────────
$registerApiRoutes = function ($routes) {
    // Auth API
    $routes->get('auth/app-info', 'AuthApiController::appInfo');
    $routes->post('auth/login', 'AuthApiController::login');
    $routes->post('auth/forgot-password', 'AuthApiController::forgotPassword');
    $routes->get('auth/me', 'AuthApiController::me', ['filter' => 'api_auth']);
    $routes->post('auth/ping', 'AuthApiController::ping', ['filter' => 'api_auth']);
    $routes->post('auth/force-change-password', 'AuthApiController::forceChangePassword', ['filter' => 'api_auth']);
    $routes->post('auth/logout', 'AuthApiController::logout');

    // Admin API
    $routes->group('admin', ['filter' => 'api_auth:admin'], function ($routes) {
        $routes->get('dashboard', 'AdminApiController::dashboard');

        // Guru CRUD
        $routes->get('guru', 'AdminApiController::guruIndex');
        $routes->get('guru/(:num)', 'AdminApiController::guruShow/$1');
        $routes->post('guru', 'AdminApiController::guruStore');
        $routes->post('guru/(:num)', 'AdminApiController::guruUpdate/$1');
        $routes->put('guru/(:num)', 'AdminApiController::guruUpdate/$1');
        $routes->delete('guru/(:num)', 'AdminApiController::guruDelete/$1');

        // Orang Tua CRUD
        $routes->get('orangtua', 'AdminApiController::orangtuaIndex');
        $routes->get('orangtua/(:num)', 'AdminApiController::orangtuaShow/$1');
        $routes->post('orangtua', 'AdminApiController::orangtuaStore');
        $routes->post('orangtua/(:num)', 'AdminApiController::orangtuaUpdate/$1');
        $routes->put('orangtua/(:num)', 'AdminApiController::orangtuaUpdate/$1');
        $routes->delete('orangtua/(:num)', 'AdminApiController::orangtuaDelete/$1');

        // Anak CRUD
        $routes->get('anak', 'AdminApiController::anakIndex');
        $routes->get('anak/(:num)', 'AdminApiController::anakShow/$1');
        $routes->post('anak', 'AdminApiController::anakStore');
        $routes->post('anak/(:num)', 'AdminApiController::anakUpdate/$1');
        $routes->put('anak/(:num)', 'AdminApiController::anakUpdate/$1');
        $routes->post('anak/(:num)/status', 'AdminApiController::anakSetStatus/$1');
        $routes->post('anak/(:num)/lanjut-tahun-kedua', 'AdminApiController::anakLanjutTahunKedua/$1');
        $routes->delete('anak/(:num)', 'AdminApiController::anakDelete/$1');

        // Kelas CRUD
        $routes->get('kelas', 'AdminApiController::kelasIndex');
        $routes->get('kelas/(:num)', 'AdminApiController::kelasShow/$1');
        $routes->post('kelas', 'AdminApiController::kelasStore');
        $routes->post('kelas/(:num)', 'AdminApiController::kelasUpdate/$1');
        $routes->put('kelas/(:num)', 'AdminApiController::kelasUpdate/$1');
        $routes->delete('kelas/(:num)', 'AdminApiController::kelasDelete/$1');

        // Laporan
        $routes->get('laporan', 'AdminApiController::laporanIndex');


        // Pengaturan Admin & Permintaan Reset Password (Opsi B)
        $routes->get('pengaturan', 'AdminApiController::pengaturanShow');
        $routes->post('pengaturan', 'AdminApiController::pengaturanUpdate');
        $routes->get('password-resets', 'AdminApiController::passwordResetsIndex');
        $routes->post('password-resets/(:num)/approve', 'AdminApiController::passwordResetApprove/$1');
        $routes->post('password-resets/(:num)/reject', 'AdminApiController::passwordResetReject/$1');

        // Modul 3 & Modul 4 – Monitoring Read-Only untuk Admin (Tanpa wewenang persetujuan/validasi/ubah kerja Guru)
        $routes->get('modul3/aspek', 'Modul3AdminApiController::aspekIndex');
        $routes->get('modul3/aspek/(:num)', 'Modul3AdminApiController::aspekShow/$1');
        $routes->get('modul3/indikator', 'Modul3AdminApiController::indikatorIndex');
        $routes->get('modul3/periode', 'Modul3AdminApiController::periodeIndex');
        $routes->get('modul3/penilaian', 'Modul3AdminApiController::penilaianIndex');
        $routes->get('modul3/penilaian/(:num)', 'Modul3AdminApiController::penilaianShow/$1');
        $routes->get('modul4/kegiatan', 'Modul3AdminApiController::kegiatanIndex');
        $routes->get('modul4/kegiatan/(:num)', 'Modul3AdminApiController::kegiatanShow/$1');

        // Blokir eksplisit rute approval/validasi/mutasi operasional Modul 3 & Modul 4 pada peran Admin (403)
        $routes->post('modul3/aspek/validasi-massal', 'Modul3AdminApiController::forbiddenOperationalWrite');
        $routes->post('modul3/aspek/(:num)', 'Modul3AdminApiController::forbiddenOperationalWrite');
        $routes->put('modul3/aspek/(:num)', 'Modul3AdminApiController::forbiddenOperationalWrite');
        $routes->post('modul3/aspek/(:num)/validasi', 'Modul3AdminApiController::forbiddenOperationalWrite');
        $routes->delete('modul3/aspek/(:num)', 'Modul3AdminApiController::forbiddenOperationalWrite');

        $routes->post('modul3/indikator', 'Modul3AdminApiController::forbiddenOperationalWrite');
        $routes->post('modul3/indikator/validasi-massal', 'Modul3AdminApiController::forbiddenOperationalWrite');
        $routes->post('modul3/indikator/(:num)', 'Modul3AdminApiController::forbiddenOperationalWrite');
        $routes->put('modul3/indikator/(:num)', 'Modul3AdminApiController::forbiddenOperationalWrite');
        $routes->patch('modul3/indikator/(:num)/status', 'Modul3AdminApiController::forbiddenOperationalWrite');
        $routes->post('modul3/indikator/(:num)/validasi', 'Modul3AdminApiController::forbiddenOperationalWrite');
        $routes->delete('modul3/indikator/(:num)', 'Modul3AdminApiController::forbiddenOperationalWrite');

        $routes->get('modul3/usulan-indikator', 'Modul3AdminApiController::forbiddenOperationalWrite');
        $routes->post('modul3/usulan-indikator/(:num)/setujui', 'Modul3AdminApiController::forbiddenOperationalWrite');
        $routes->post('modul3/usulan-indikator/(:num)/tolak', 'Modul3AdminApiController::forbiddenOperationalWrite');

        // Pengelolaan Tahun Ajaran & Semester (Periode Penilaian) oleh Admin
        $routes->post('modul3/periode', 'Modul3AdminApiController::periodeStore');
        $routes->post('modul3/periode/(:num)', 'Modul3AdminApiController::periodeUpdate/$1');
        $routes->put('modul3/periode/(:num)', 'Modul3AdminApiController::periodeUpdate/$1');
        $routes->delete('modul3/periode/(:num)', 'Modul3AdminApiController::periodeDelete/$1');

        $routes->post('modul3/penilaian', 'Modul3AdminApiController::forbiddenOperationalWrite');
        $routes->post('modul3/penilaian/(:num)', 'Modul3AdminApiController::forbiddenOperationalWrite');
        $routes->put('modul3/penilaian/(:num)', 'Modul3AdminApiController::forbiddenOperationalWrite');
        $routes->delete('modul3/penilaian/(:num)', 'Modul3AdminApiController::forbiddenOperationalWrite');

        // Modul 4 – Pengelolaan Kegiatan Pembelajaran Master oleh Admin
        $routes->get('modul4/kegiatan', 'Modul3AdminApiController::kegiatanIndex');
        $routes->post('modul4/kegiatan', 'Modul3AdminApiController::kegiatanStore');
        $routes->get('modul4/kegiatan/(:num)', 'Modul3AdminApiController::kegiatanShow/$1');
        $routes->post('modul4/kegiatan/(:num)', 'Modul3AdminApiController::kegiatanUpdate/$1');
        $routes->put('modul4/kegiatan/(:num)', 'Modul3AdminApiController::kegiatanUpdate/$1');
        $routes->patch('modul4/kegiatan/(:num)/status', 'Modul3AdminApiController::kegiatanToggleActive/$1');
        $routes->post('modul4/kegiatan/(:num)/status', 'Modul3AdminApiController::kegiatanToggleActive/$1');
        $routes->delete('modul4/kegiatan/(:num)', 'Modul3AdminApiController::kegiatanDelete/$1');

        // Modul 5 – Penugasan & Aktivasi Kegiatan per Periode/Semester oleh Admin
        $routes->get('modul5/periode/(:num)/kegiatan', 'Modul3AdminApiController::periodeKegiatanIndex/$1');
        $routes->post('modul5/periode/(:num)/kegiatan', 'Modul3AdminApiController::periodeKegiatanAssign/$1');
        $routes->post('modul5/periode/(:num)/kegiatan/assign-all', 'Modul3AdminApiController::periodeKegiatanAssignAll/$1');
        $routes->post('modul5/periode/(:num)/kegiatan/bulk', 'Modul3AdminApiController::periodeKegiatanBulk/$1');
        $routes->delete('modul5/periode/kegiatan/(:num)', 'Modul3AdminApiController::periodeKegiatanRemove/$1');
        $routes->get('modul5/konfigurasi', 'Modul5AdminApiController::konfigurasiIndex');
        $routes->get('modul5/konfigurasi/(:num)', 'Modul5AdminApiController::konfigurasiShow/$1');
        $routes->get('modul5/konfigurasi/(:num)/alternatif-nilai', 'Modul5AdminApiController::alternatifMatrix/$1');
        $routes->get('modul5/riwayat', 'Modul5AdminApiController::riwayatIndex');
        $routes->get('modul5/perhitungan/(:num)', 'Modul5AdminApiController::perhitunganShow/$1');
        $routes->get('modul5/anak/(:num)/rekomendasi', 'Modul5AdminApiController::anakRekomendasi/$1');

        $routes->post('modul5/(:any)', 'Modul5AdminApiController::forbiddenWrite');
        $routes->put('modul5/(:any)', 'Modul5AdminApiController::forbiddenWrite');
        $routes->patch('modul5/(:any)', 'Modul5AdminApiController::forbiddenWrite');
        $routes->delete('modul5/(:any)', 'Modul5AdminApiController::forbiddenWrite');
    });

    // Guru API
    $routes->group('guru', ['filter' => 'api_auth:guru'], function ($routes) {
        $routes->get('dashboard', 'GuruApiController::dashboard');
        $routes->get('kelas-saya', 'GuruApiController::kelasSaya');
        $routes->get('anak/(:num)', 'GuruApiController::anakShow/$1');

        // Tugas Anak CRUD
        $routes->get('tugas', 'GuruApiController::tugasIndex');
        $routes->get('tugas/(:num)', 'GuruApiController::tugasShow/$1');
        $routes->post('tugas', 'GuruApiController::tugasStore');
        $routes->post('tugas/(:num)', 'GuruApiController::tugasUpdate/$1');
        $routes->put('tugas/(:num)', 'GuruApiController::tugasUpdate/$1');
        $routes->delete('tugas/(:num)', 'GuruApiController::tugasDelete/$1');

        // Penilaian
        $routes->get('penilaian', 'GuruApiController::penilaianIndex');

        $routes->get('penilaian-umum', 'GuruApiController::penilaianUmum');
        $routes->post('penilaian-umum', 'GuruApiController::storePenilaianUmum');
        $routes->get('penilaian-umum/export-excel', 'GuruApiController::exportUmumExcel');
        $routes->get('penilaian-umum/export-pdf', 'GuruApiController::exportUmumPdf');

        $routes->get('penilaian-iqro', 'GuruApiController::penilaianIqro');
        $routes->post('penilaian-iqro', 'GuruApiController::storePenilaianIqro');
        $routes->get('penilaian-iqro/export-excel', 'GuruApiController::exportIqroExcel');
        $routes->get('penilaian-iqro/export-pdf', 'GuruApiController::exportIqroPdf');

        $routes->get('penilaian-abacaga', 'GuruApiController::penilaianAbacaga');
        $routes->post('penilaian-abacaga', 'GuruApiController::storePenilaianAbacaga');
        $routes->get('penilaian-abacaga/export-excel', 'GuruApiController::exportAbacagaExcel');
        $routes->get('penilaian-abacaga/export-pdf', 'GuruApiController::exportAbacagaPdf');

        $routes->get('penilaian-tambahan', 'GuruApiController::penilaianTambahan');
        $routes->post('penilaian-tambahan', 'GuruApiController::storePenilaianTambahan');
        $routes->delete('penilaian-tambahan/(:num)', 'GuruApiController::deletePenilaianTambahan/$1');
        $routes->get('penilaian-tambahan/export-excel', 'GuruApiController::exportTambahanExcel');
        $routes->get('penilaian-tambahan/export-pdf', 'GuruApiController::exportTambahanPdf');

        // Laporan Guru
        $routes->get('laporan', 'GuruApiController::laporanIndex');
        $routes->post('laporan', 'GuruApiController::laporanStore');
        $routes->delete('laporan/(:num)', 'GuruApiController::laporanDelete/$1');

        // Pengaturan Guru
        $routes->get('pengaturan', 'GuruApiController::pengaturanShow');
        $routes->post('pengaturan', 'GuruApiController::pengaturanUpdate');

        // Modul 3 – Monitoring Perkembangan Anak (Pengelolaan Langsung Aspek/Rubrik, Indikator, Periode, Penilaian 7 Aspek)
        $routes->get('modul3/referensi', 'Modul3GuruApiController::referensi');
        $routes->get('modul3/aspek', 'Modul3GuruApiController::aspekIndex');
        $routes->get('modul3/aspek/(:num)', 'Modul3GuruApiController::aspekShow/$1');
        $routes->post('modul3/aspek/(:num)', 'Modul3GuruApiController::aspekUpdate/$1');
        $routes->put('modul3/aspek/(:num)', 'Modul3GuruApiController::aspekUpdate/$1');
        $routes->delete('modul3/aspek/(:num)', 'Modul3GuruApiController::aspekDelete/$1');

        $routes->get('modul3/indikator', 'Modul3GuruApiController::indikatorIndex');
        $routes->post('modul3/indikator', 'Modul3GuruApiController::indikatorStore');
        $routes->post('modul3/indikator/(:num)', 'Modul3GuruApiController::indikatorUpdate/$1');
        $routes->put('modul3/indikator/(:num)', 'Modul3GuruApiController::indikatorUpdate/$1');
        $routes->patch('modul3/indikator/(:num)/status', 'Modul3GuruApiController::indikatorToggleStatus/$1');
        $routes->post('modul3/indikator/(:num)/status', 'Modul3GuruApiController::indikatorToggleStatus/$1');
        $routes->delete('modul3/indikator/(:num)', 'Modul3GuruApiController::indikatorDelete/$1');

        $routes->get('modul3/periode', 'Modul3GuruApiController::periodeIndex');
        $routes->post('modul3/periode', 'Modul3GuruApiController::periodeStore');
        $routes->post('modul3/periode/(:num)', 'Modul3GuruApiController::periodeUpdate/$1');
        $routes->put('modul3/periode/(:num)', 'Modul3GuruApiController::periodeUpdate/$1');
        $routes->delete('modul3/periode/(:num)', 'Modul3GuruApiController::periodeDelete/$1');

        $routes->post('modul3/aspek/(:num)/usulan-rubrik', 'Modul3GuruApiController::usulanRubrik/$1');
        $routes->get('modul3/indikator/usulan', 'Modul3GuruApiController::usulanIndikatorIndex');
        $routes->post('modul3/indikator/usulan', 'Modul3GuruApiController::usulanIndikatorStore');
        $routes->get('modul3/anak', 'Modul3GuruApiController::anakIndex');
        $routes->get('modul3/anak/(:num)/perbandingan', 'Modul3GuruApiController::perbandinganAnak/$1');
        $routes->get('modul3/penilaian', 'Modul3GuruApiController::penilaianIndex');
        $routes->get('modul3/penilaian/export-excel', 'Modul3GuruApiController::penilaianExportExcel');
        $routes->get('modul3/penilaian/export-pdf', 'Modul3GuruApiController::penilaianExportPdf');
        $routes->post('modul3/penilaian', 'Modul3GuruApiController::penilaianStore');
        $routes->get('modul3/penilaian/(:num)', 'Modul3GuruApiController::penilaianShow/$1');
        $routes->post('modul3/penilaian/(:num)', 'Modul3GuruApiController::penilaianUpdate/$1');
        $routes->put('modul3/penilaian/(:num)', 'Modul3GuruApiController::penilaianUpdate/$1');
        $routes->get('modul3/penilaian/(:num)/riwayat', 'Modul3GuruApiController::penilaianRiwayat/$1');

        // Modul 4 – Manajemen Kegiatan Pembelajaran & Monitoring SPK/SAW oleh Guru
        $routes->get('modul4/kegiatan', 'Modul4GuruApiController::index');
        $routes->post('modul4/kegiatan', 'Modul4GuruApiController::store');
        $routes->get('modul4/kegiatan/(:num)', 'Modul4GuruApiController::show/$1');
        $routes->post('modul4/kegiatan/(:num)', 'Modul4GuruApiController::update/$1');
        $routes->put('modul4/kegiatan/(:num)', 'Modul4GuruApiController::update/$1');
        $routes->patch('modul4/kegiatan/(:num)/status', 'Modul4GuruApiController::toggleActive/$1');
        $routes->post('modul4/kegiatan/(:num)/status', 'Modul4GuruApiController::toggleActive/$1');
        $routes->delete('modul4/kegiatan/(:num)', 'Modul4GuruApiController::delete/$1');
        $routes->get('modul4/spk-rekomendasi', 'Modul4GuruApiController::spkRekomendasi');

        // Modul 5 – SPK Rekomendasi Kegiatan Pembelajaran (Metode SAW) oleh Guru
        $routes->get('modul5/status', 'Modul5GuruApiController::status');
        $routes->get('modul5/periode/(:num)/kegiatan', 'Modul5GuruApiController::periodeKegiatanIndex/$1');
        $routes->post('modul5/periode/(:num)/kegiatan', 'Modul5GuruApiController::periodeKegiatanStore/$1');
        $routes->delete('modul5/periode/kegiatan/(:num)', 'Modul5GuruApiController::periodeKegiatanDelete/$1');

        $routes->get('modul5/konfigurasi', 'Modul5GuruApiController::konfigurasiIndex');
        $routes->post('modul5/konfigurasi', 'Modul5GuruApiController::konfigurasiStore');
        $routes->get('modul5/konfigurasi/(:num)', 'Modul5GuruApiController::konfigurasiShow/$1');
        $routes->post('modul5/konfigurasi/(:num)', 'Modul5GuruApiController::konfigurasiUpdate/$1');
        $routes->put('modul5/konfigurasi/(:num)', 'Modul5GuruApiController::konfigurasiUpdate/$1');
        $routes->patch('modul5/konfigurasi/(:num)', 'Modul5GuruApiController::konfigurasiUpdate/$1');
        $routes->post('modul5/konfigurasi/(:num)/validasi', 'Modul5GuruApiController::konfigurasiValidateAndActivate/$1');

        $routes->post('modul5/konfigurasi/(:num)/kriteria', 'Modul5GuruApiController::kriteriaStore/$1');
        $routes->post('modul5/kriteria/(:num)', 'Modul5GuruApiController::kriteriaUpdate/$1');
        $routes->put('modul5/kriteria/(:num)', 'Modul5GuruApiController::kriteriaUpdate/$1');
        $routes->patch('modul5/kriteria/(:num)', 'Modul5GuruApiController::kriteriaUpdate/$1');
        $routes->delete('modul5/kriteria/(:num)', 'Modul5GuruApiController::kriteriaDelete/$1');

        $routes->get('modul5/konfigurasi/(:num)/pemetaan-skor', 'Modul5GuruApiController::pemetaanIndex/$1');
        $routes->post('modul5/konfigurasi/(:num)/pemetaan-skor', 'Modul5GuruApiController::pemetaanStore/$1');
        $routes->post('modul5/pemetaan-skor/(:num)', 'Modul5GuruApiController::pemetaanUpdate/$1');
        $routes->put('modul5/pemetaan-skor/(:num)', 'Modul5GuruApiController::pemetaanUpdate/$1');
        $routes->patch('modul5/pemetaan-skor/(:num)', 'Modul5GuruApiController::pemetaanUpdate/$1');
        $routes->delete('modul5/pemetaan-skor/(:num)', 'Modul5GuruApiController::pemetaanDelete/$1');

        $routes->get('modul5/konfigurasi/(:num)/alternatif-nilai', 'Modul5GuruApiController::alternatifMatrix/$1');
        $routes->post('modul5/alternatif-nilai', 'Modul5GuruApiController::alternatifNilaiUpsert');
        $routes->put('modul5/alternatif-nilai', 'Modul5GuruApiController::alternatifNilaiUpsert');

        $routes->post('modul5/hitung', 'Modul5GuruApiController::hitungStore');
        $routes->post('modul5/hitung-ulang', 'Modul5GuruApiController::hitungUlangStore');
        $routes->post('modul5/rekomendasi/(:num)/pilih-kandidat', 'Modul5GuruApiController::pilihKandidat/$1');
        $routes->get('modul5/anak', 'Modul5GuruApiController::anakIndex');
        $routes->get('modul5/anak/(:num)/rekomendasi', 'Modul5GuruApiController::anakRekomendasi/$1');
        $routes->get('modul5/riwayat', 'Modul5GuruApiController::riwayatIndex');
        $routes->get('modul5/perhitungan/(:num)', 'Modul5GuruApiController::perhitunganShow/$1');

        // Modul 6 – Ringkasan Rekomendasi Kelas oleh Guru (Agregasi Rekomendasi Final Modul 5 per Kelas)
        $routes->get('modul6/filter-options', 'Modul6GuruApiController::filterOptions');
        $routes->get('modul6/ringkasan-kelas', 'Modul6GuruApiController::ringkasanKelas');
        $routes->get('modul6/ringkasan-kelas/detail', 'Modul6GuruApiController::detailKegiatan');
    });

    // Orang Tua API
    $routes->group('orangtua', ['filter' => 'api_auth:orangtua'], function ($routes) {
        $routes->get('dashboard', 'OrangtuaApiController::dashboard');
        $routes->get('nilai', 'OrangtuaApiController::nilaiIndex');
        $routes->get('nilai-umum', 'OrangtuaApiController::nilaiUmum');
        $routes->get('nilai-iqro', 'OrangtuaApiController::nilaiIqro');
        $routes->get('nilai-abacaga', 'OrangtuaApiController::nilaiAbacaga');
        $routes->get('laporan', 'OrangtuaApiController::laporanIndex');
        $routes->get('pengaturan', 'OrangtuaApiController::pengaturanShow');
        $routes->post('pengaturan', 'OrangtuaApiController::pengaturanUpdate');

        // Modul 3 – Monitoring Perkembangan Anak (Read-only Orang Tua untuk anak terhubung)
        $routes->get('modul3/ringkasan', 'Modul3OrangtuaApiController::ringkasan');
        $routes->get('modul3/penilaian', 'Modul3OrangtuaApiController::penilaianIndex');
        $routes->get('modul3/penilaian/(:num)', 'Modul3OrangtuaApiController::penilaianShow/$1');
        $routes->get('modul3/penilaian/(:num)/riwayat', 'Modul3OrangtuaApiController::penilaianRiwayat/$1');
        $routes->get('modul3/perbandingan', 'Modul3OrangtuaApiController::perbandingan');

        // Modul 4 – Rekomendasi & Detail Kegiatan Pembelajaran (Read-only khusus anak terhubung)
        $routes->get('modul4/rekomendasi', 'Modul4OrangtuaApiController::rekomendasi');
        $routes->get('modul4/kegiatan/(:num)', 'Modul4OrangtuaApiController::kegiatanShow/$1');

        // Modul 5 – Rekomendasi Kegiatan Anak (Read-only Orang Tua khusus anak terhubung)
        $routes->get('modul5/rekomendasi', 'Modul5OrangtuaApiController::rekomendasi');
        $routes->get('modul5/riwayat', 'Modul5OrangtuaApiController::riwayat');
        $routes->get('modul5/perhitungan/(:num)', 'Modul5OrangtuaApiController::perhitunganShow/$1');
        $routes->get('modul5/kelas', 'Modul5OrangtuaApiController::forbiddenAccess');
        $routes->get('modul5/kelas/(:any)', 'Modul5OrangtuaApiController::forbiddenAccess');
        $routes->post('modul5/(:any)', 'Modul5OrangtuaApiController::forbiddenAccess');
        $routes->put('modul5/(:any)', 'Modul5OrangtuaApiController::forbiddenAccess');
        $routes->patch('modul5/(:any)', 'Modul5OrangtuaApiController::forbiddenAccess');
        $routes->delete('modul5/(:any)', 'Modul5OrangtuaApiController::forbiddenAccess');

        // Modul 6 – Dilarang untuk Orang Tua (Khusus Guru sesuai kelas yang diampu)
        $routes->get('modul6/(:any)', 'Modul5OrangtuaApiController::forbiddenAccess');
    });
};

$routes->group('api', ['namespace' => 'App\Controllers\Api'], $registerApiRoutes);
$routes->group('public/api', ['namespace' => 'App\Controllers\Api'], $registerApiRoutes);
$routes->group('monitoring/public/api', ['namespace' => 'App\Controllers\Api'], $registerApiRoutes);

// ─── WEB ROUTES (CI4 VIEWS / FALLBACK) ────────────────────────────────────────
$routes->get('/', 'AuthController::index');
$routes->get('/login', 'AuthController::index');
$routes->post('/login', 'AuthController::login');
$routes->get('/logout', 'AuthController::logout');
$routes->post('/logout', 'AuthController::logout');

$routes->group('admin', ['filter' => 'auth:admin', 'namespace' => 'App\Controllers\Admin'], function ($routes) {
    $routes->get('/', 'DashboardController::index');
    $routes->get('dashboard', 'DashboardController::index');
    $routes->get('guru', 'GuruController::index');
    $routes->get('guru-add', 'GuruController::create');
    $routes->post('guru-add', 'GuruController::store');
    $routes->get('guru-edit', 'GuruController::edit');
    $routes->post('guru-edit', 'GuruController::update');
    $routes->get('guru-profil', 'GuruController::profil');
    $routes->get('guru-delete', 'GuruController::delete');
    $routes->get('orangtua', 'OrangtuaController::index');
    $routes->get('orangtua-add', 'OrangtuaController::create');
    $routes->post('orangtua-add', 'OrangtuaController::store');
    $routes->get('orangtua-edit', 'OrangtuaController::edit');
    $routes->post('orangtua-edit', 'OrangtuaController::update');
    $routes->get('orangtua-delete', 'OrangtuaController::delete');
    $routes->get('anak', 'AnakController::index');
    $routes->get('anak-add', 'AnakController::create');
    $routes->post('anak-add', 'AnakController::store');
    $routes->get('anak-edit', 'AnakController::edit');
    $routes->post('anak-edit', 'AnakController::update');
    $routes->get('anak-profil', 'AnakController::profil');
    $routes->get('anak-delete', 'AnakController::delete');
    $routes->get('kelas', 'KelasController::index');
    $routes->get('kelas-add', 'KelasController::create');
    $routes->post('kelas-add', 'KelasController::store');
    $routes->get('kelas-edit', 'KelasController::edit');
    $routes->post('kelas-edit', 'KelasController::update');
    $routes->get('kelas-delete', 'KelasController::delete');
    $routes->get('laporan', 'LaporanController::index');
    $routes->get('pengaturan', 'PengaturanController::index');
    $routes->post('pengaturan', 'PengaturanController::update');

});

$routes->group('guru', ['filter' => 'auth:guru', 'namespace' => 'App\Controllers\Guru'], function ($routes) {
    $routes->get('/', 'DashboardController::index');
    $routes->get('dashboard', 'DashboardController::index');
    $routes->get('kelas-guru', 'KelasController::index');
    $routes->get('tugas-anak', 'TugasController::index');
    $routes->get('tugas-add', 'TugasController::create');
    $routes->post('tugas-add', 'TugasController::store');
    $routes->get('tugas-edit', 'TugasController::edit');
    $routes->post('tugas-edit', 'TugasController::update');
    $routes->get('tugas-delete', 'TugasController::delete');
    $routes->get('penilaian', 'PenilaianController::index');
    $routes->get('penilaian-umum', 'PenilaianController::umum');
    $routes->post('penilaian-umum', 'PenilaianController::storeUmum');
    $routes->get('penilaian-umum/export-excel', 'PenilaianController::exportUmumExcel');
    $routes->get('penilaian-umum/export-pdf', 'PenilaianController::exportUmumPdf');
    $routes->get('penilaian-iqro', 'PenilaianController::iqro');
    $routes->post('penilaian-iqro', 'PenilaianController::storeIqro');
    $routes->get('penilaian-iqro/export-excel', 'PenilaianController::exportIqroExcel');
    $routes->get('penilaian-iqro/export-pdf', 'PenilaianController::exportIqroPdf');
    $routes->get('penilaian-abacaga', 'PenilaianController::abacaga');
    $routes->post('penilaian-abacaga', 'PenilaianController::storeAbacaga');
    $routes->get('penilaian-abacaga/export-excel', 'PenilaianController::exportAbacagaExcel');
    $routes->get('penilaian-abacaga/export-pdf', 'PenilaianController::exportAbacagaPdf');
    $routes->get('laporan-guru', 'LaporanController::index');
    $routes->get('laporan-add', 'LaporanController::create');
    $routes->post('laporan-add', 'LaporanController::store');
    $routes->get('laporan-delete', 'LaporanController::delete');
    $routes->get('pengaturan', 'PengaturanController::index');
    $routes->post('pengaturan', 'PengaturanController::update');
});

// ─── FRONTEND REACT SINGLE PAGE APPLICATION (SPA) FALLBACK ───────────────────
$serveReactApp = static function () {
    $indexPath = FCPATH . 'index.html';
    if (! file_exists($indexPath)) {
        $indexPath = ROOTPATH . 'public' . DIRECTORY_SEPARATOR . 'index.html';
    }
    if (file_exists($indexPath)) {
        return service('response')
            ->setStatusCode(200)
            ->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->setHeader('Pragma', 'no-cache')
            ->setContentType('text/html')
            ->setBody(file_get_contents($indexPath));
    }
    return service('response')->setStatusCode(404)->setBody('index.html not found');
};

$routes->get('/', $serveReactApp);
$routes->get('public', $serveReactApp);
$routes->get('login', $serveReactApp);
$routes->get('wajib-ganti-password', $serveReactApp);
$routes->get('monitoring', $serveReactApp);
$routes->get('monitoring/public', $serveReactApp);
$routes->get('admin/dashboard', $serveReactApp);
$routes->get('admin/(:segment)', $serveReactApp);
$routes->get('guru/dashboard', $serveReactApp);
$routes->get('guru/rekomendasi/(:segment)', $serveReactApp);
$routes->get('guru/(:segment)', $serveReactApp);
$routes->get('orangtua/dashboard', $serveReactApp);
$routes->get('orangtua/(:segment)', $serveReactApp);

