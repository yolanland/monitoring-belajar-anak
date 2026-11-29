import React from 'react';
import { Link } from 'react-router-dom';
import { StatusPenilaianBadge, StatusKonfigurasiBadge } from './SpkStatusBadges';

export default function SpkKesiapanTab({
  statusData,
  selectedAnak,
  selectedPeriode,
  onRefresh,
  onNavigateTab,
}) {
  const activeKonfig = statusData?.konfigurasi_aktif_valid || null;
  const jumlahAspek = Number(statusData?.jumlah_aspek_aktif || 0);
  const jumlahKegiatanSemester = Number(statusData?.jumlah_kegiatan_semester || 0);
  const jumlahAltTotal = Number(statusData?.jumlah_alternatif_total || 0);
  const jumlahAltSiap = Number(statusData?.jumlah_alternatif_siap || 0);
  const konfigSiap = Boolean(statusData?.konfigurasi_siap);
  const anakLengkap = selectedAnak?.status_penilaian === 'lengkap_7_aspek';

  const checks = [
    {
      key: 'aspek',
      title: '1. Tujuh Aspek Perkembangan Aktif',
      ok: jumlahAspek >= 7,
      detail:
        jumlahAspek >= 7
          ? `${jumlahAspek} aspek wajib aktif tersedia sebagai domain perhitungan SAW mandiri.`
          : `Saat ini baru ${jumlahAspek} dari 7 aspek wajib yang aktif. Lengkapi aspek pada Modul 3.`,
      action: (
        <Link to="/guru/aspek-indikator" className="btn-theme btn-theme-outline btn-sm-action">
          <i className="fas fa-external-link-alt" /> Cek Aspek & Indikator
        </Link>
      ),
    },
    {
      key: 'konfig',
      title: '2. Konfigurasi SAW Aktif & Tervalidasi',
      ok: Boolean(activeKonfig) && activeKonfig.status_validasi === 'tervalidasi',
      detail: activeKonfig
        ? `Versi aktif: ${activeKonfig.kode_versi} — ${activeKonfig.nama_konfigurasi}.`
        : 'Belum ada konfigurasi SAW yang divalidasi dan diaktifkan (masih draft atau belum tersedia).',
      action: (
        <button
          type="button"
          className="btn-theme btn-theme-outline btn-sm-action"
          onClick={() => onNavigateTab('konfigurasi')}
        >
          <i className="fas fa-sliders-h" /> Kelola Konfigurasi SAW
        </button>
      ),
    },
    {
      key: 'bobot',
      title: '3. Total Bobot Kriteria Tepat 100.00%',
      ok: Boolean(activeKonfig?.bobot_valid),
      detail: activeKonfig
        ? `Total bobot kriteria aktif pada ${activeKonfig.kode_versi}: ${Number(
            activeKonfig.total_bobot_aktif || 0
          ).toFixed(2)}%.`
        : 'Perlu memilih, melengkapi, dan memvalidasi versi konfigurasi SAW hingga total bobot tepat 100%.',
      action: (
        <button
          type="button"
          className="btn-theme btn-theme-outline btn-sm-action"
          onClick={() => onNavigateTab('konfigurasi')}
        >
          <i className="fas fa-balance-scale" /> Atur Kriteria & Bobot
        </button>
      ),
    },
    {
      key: 'pemetaan',
      title: '4. Pemetaan Skor Anak (1–100 → Skala 1–5) Lengkap',
      ok: konfigSiap,
      detail: konfigSiap
        ? 'Seluruh syarat pemetaan skor 1–100 ke skala 1–5 dan konfigurasi siap dipakai mesin SAW.'
        : statusData?.pesan_kesiapan ||
          'Pemetaan skor perkembangan (mudah, sedang, sulit) pada konfigurasi aktif masih perlu dilengkapi.',
      action: (
        <button
          type="button"
          className="btn-theme btn-theme-outline btn-sm-action"
          onClick={() => onNavigateTab('alternatif-pemetaan')}
        >
          <i className="fas fa-project-diagram" /> Cek Pemetaan Skor
        </button>
      ),
    },
    {
      key: 'kegiatan_semester',
      title: '5. Daftar Kegiatan Pembelajaran Semester Terpilih',
      ok: jumlahKegiatanSemester > 0,
      detail:
        jumlahKegiatanSemester > 0
          ? `${jumlahKegiatanSemester} kegiatan aktif ditugaskan pada semester ${
              selectedPeriode?.nama_periode || 'aktif'
            }.`
          : `Belum ada kegiatan pembelajaran yang ditugaskan untuk semester ${
              selectedPeriode?.nama_periode || 'terpilih'
            }.`,
      action: (
        <div className="d-flex flex-wrap gap-2">
          <button
            type="button"
            className="btn-theme btn-theme-outline btn-sm-action"
            onClick={() => onNavigateTab('alternatif-pemetaan')}
          >
            <i className="fas fa-calendar-check" /> Tugaskan Kegiatan Semester
          </button>
          <Link to="/guru/kegiatan" className="btn-theme btn-theme-outline btn-sm-action">
            <i className="fas fa-cubes" /> Master Kegiatan Modul 4
          </Link>
        </div>
      ),
    },
    {
      key: 'alternatif_nilai',
      title: '6. Kelengkapan Nilai Alternatif per Kriteria SAW',
      ok: jumlahAltTotal > 0 && jumlahAltSiap > 0 && jumlahAltSiap === jumlahAltTotal,
      detail:
        jumlahAltTotal > 0
          ? `${jumlahAltSiap} dari ${jumlahAltTotal} pasangan kegiatan–aspek pada semester ini telah memiliki nilai kriteria lengkap.`
          : 'Belum ada pasangan kegiatan–aspek pada semester ini untuk dinilai kriterianya.',
      action: (
        <button
          type="button"
          className="btn-theme btn-theme-outline btn-sm-action"
          onClick={() => onNavigateTab('alternatif-pemetaan')}
        >
          <i className="fas fa-table" /> Isi Nilai Alternatif
        </button>
      ),
    },
    {
      key: 'penilaian_anak',
      title: '7. Kelengkapan Penilaian 7 Aspek Anak Terpilih',
      ok: Boolean(selectedAnak) && anakLengkap,
      detail: selectedAnak
        ? `Anak terpilih: ${selectedAnak.nama_anak} — ${
            anakLengkap
              ? 'Penilaian 7 aspek lengkap dan siap dihitung.'
              : `Baru ${selectedAnak.jumlah_aspek_terisi || 0} dari 7 aspek terisi.`
          }`
        : 'Pilih anak pada Dashboard SPK Guru untuk memeriksa kelengkapan penilaian 7 aspek.',
      action: (
        <Link to="/guru/monitoring-perkembangan" className="btn-theme btn-theme-outline btn-sm-action">
          <i className="fas fa-clipboard-check" /> Buka Penilaian Modul 3
        </Link>
      ),
    },
  ];

  const okCount = checks.filter((c) => c.ok).length;

  return (
    <div className="d-flex flex-column gap-4">
      <div className="theme-card">
        <div className="theme-card-header">
          <div className="theme-card-title">
            <i className="fas fa-clipboard-list" /> Diagnostik Kesiapan Perhitungan Metode SAW
          </div>
          <div className="d-flex align-items-center gap-2">
            <span className={`badge-theme ${okCount === checks.length ? 'badge-green' : 'badge-orange'}`}>
              {okCount} / {checks.length} Syarat Terpenuhi
            </span>
            <button type="button" className="btn-theme btn-theme-outline btn-sm-action" onClick={onRefresh}>
              <i className="fas fa-sync-alt" /> Periksa Ulang
            </button>
          </div>
        </div>

        <p className="text-muted small mb-3">
          Mesin SAW bersifat jujur dan tervalidasi penuh: rekomendasi tidak akan ditampilkan apabila prasyarat data belum
          lengkap. Gunakan daftar periksa di bawah ini untuk memastikan seluruh data Modul 3, Modul 4, dan Modul 5 siap.
        </p>

        <div className="row g-3 mb-4">
          <div className="col-md-6">
            <div className="p-3 rounded-3 border bg-light h-100">
              <div className="small text-muted fw-semibold mb-1">Status Konfigurasi Aktif Saat Ini</div>
              {activeKonfig ? (
                <div className="d-flex flex-column gap-1">
                  <div className="fw-bold text-dark">
                    {activeKonfig.kode_versi} — {activeKonfig.nama_konfigurasi}
                  </div>
                  <div>
                    <StatusKonfigurasiBadge
                      status={activeKonfig.status_validasi}
                      isActive={activeKonfig.is_active}
                    />
                  </div>
                </div>
              ) : (
                <div className="text-danger fw-semibold">
                  Belum ada konfigurasi tervalidasi yang aktif.
                </div>
              )}
            </div>
          </div>
          <div className="col-md-6">
            <div className="p-3 rounded-3 border bg-light h-100">
              <div className="small text-muted fw-semibold mb-1">Status Anak Terpilih (Dashboard SPK)</div>
              {selectedAnak ? (
                <div className="d-flex flex-column gap-1">
                  <div className="fw-bold text-dark">
                    {selectedAnak.nama_anak} ({selectedAnak.nama_kelas || 'Tanpa Kelas'})
                  </div>
                  <div>
                    <StatusPenilaianBadge status={selectedAnak.status_penilaian} />
                  </div>
                </div>
              ) : (
                <div className="text-muted">Belum ada anak dipilih dari Dashboard SPK Guru.</div>
              )}
            </div>
          </div>
        </div>

        <div className="d-flex flex-column gap-3">
          {checks.map((item) => (
            <div
              key={item.key}
              className="p-3 rounded-3 border d-flex flex-wrap justify-content-between align-items-center gap-3"
              style={{
                background: item.ok ? '#f0fdf4' : '#fffbeb',
                borderColor: item.ok ? '#86efac' : '#fcd34d',
              }}
            >
              <div style={{ flex: 1, minWidth: '250px' }}>
                <div className="fw-bold text-dark d-flex align-items-center gap-2">
                  <i
                    className={`fas ${
                      item.ok ? 'fa-check-circle text-success' : 'fa-exclamation-triangle text-warning'
                    }`}
                  />
                  {item.title}
                </div>
                <div className="small text-muted mt-1">{item.detail}</div>
              </div>
              <div>{item.action}</div>
            </div>
          ))}
        </div>
      </div>
    </div>
  );
}
