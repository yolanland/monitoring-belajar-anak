import React, { useState, useEffect, useCallback, useMemo } from 'react';
import { Link, useParams, useNavigate, useSearchParams } from 'react-router-dom';
import Layout from '../../components/Layout';
import api from '../../services/api';
import {
  AlertMessage,
  LoadingState,
  EmptyState,
  KesulitanBadge,
  ScoreBar,
  formatTanggalId,
  formatWaktuId,
} from '../../components/ModulHelpers';
import {
  formatPreferensi,
  formatKodeVersi,
  StatusPenilaianBadge,
  StatusPerhitunganBadge,
  StatusAspekBadge,
  PemicuLabel,
} from '../../components/modul5/SpkStatusBadges';
import SpkDetailSawModal from '../../components/modul5/SpkDetailSawModal';
import SpkRiwayatTab from '../../components/modul5/SpkRiwayatTab';
import SpkKonfigurasiTab from '../../components/modul5/SpkKonfigurasiTab';
import SpkAlternatifPemetaanTab from '../../components/modul5/SpkAlternatifPemetaanTab';
import SpkKesiapanTab from '../../components/modul5/SpkKesiapanTab';

const VALID_TABS = new Set([
  'dashboard',
  'riwayat',
  'konfigurasi',
  'alternatif-pemetaan',
  'kesiapan',
]);

export default function GuruRekomendasi() {
  const { tab: routeTab } = useParams();
  const navigate = useNavigate();
  const [searchParams] = useSearchParams();
  const queryAnakId = searchParams.get('id_anak') || '';
  const queryPeriodeId = searchParams.get('id_periode') || '';

  const [activeTab, setActiveTab] = useState(
    routeTab && VALID_TABS.has(routeTab) ? routeTab : 'dashboard'
  );

  useEffect(() => {
    if (routeTab && VALID_TABS.has(routeTab)) {
      setActiveTab(routeTab);
    } else if (!routeTab) {
      setActiveTab('dashboard');
    }
  }, [routeTab]);

  const handleTabChange = (nextTab) => {
    setActiveTab(nextTab);
    if (nextTab === 'dashboard') {
      navigate('/guru/rekomendasi', { replace: true });
    } else {
      navigate(`/guru/rekomendasi/${nextTab}`, { replace: true });
    }
  };

  // Master context
  const [periodeList, setPeriodeList] = useState([]);
  const [aspekList, setAspekList] = useState([]);
  const [selectedPeriodeId, setSelectedPeriodeId] = useState(queryPeriodeId);
  const [selectedKelasId, setSelectedKelasId] = useState('');
  const [selectedAnakId, setSelectedAnakId] = useState(queryAnakId);

  // Status & lists
  const [statusData, setStatusData] = useState(null);
  const [kelasList, setKelasList] = useState([]);
  const [anakList, setAnakList] = useState([]);
  const [perhitungan, setPerhitungan] = useState(null);

  // Loading & feedback
  const [loadingInit, setLoadingInit] = useState(true);
  const [loadingRek, setLoadingRek] = useState(false);
  const [calculating, setCalculating] = useState(false);
  const [error, setError] = useState('');
  const [success, setSuccess] = useState('');

  // Tie-break form state per id_rekomendasi
  const [tieChoices, setTieChoices] = useState({});
  const [tieSubmittingId, setTieSubmittingId] = useState(null);

  // Modal Detail SAW state
  const [detailModalData, setDetailModalData] = useState(null);
  const [detailModalAspekId, setDetailModalAspekId] = useState(null);

  const loadMasterData = useCallback(async () => {
    setLoadingInit(true);
    setError('');
    try {
      const [resPeriode, resAspek] = await Promise.all([
        api.get('/guru/modul3/periode', { only_active: 0 }),
        api.get('/guru/modul3/aspek'),
      ]);
      const pList = resPeriode.periode || [];
      setPeriodeList(pList);
      setAspekList(resAspek.aspek || []);

      if (pList.length > 0) {
        const aktif = pList.find((p) => Number(p.is_active) === 1) || pList[0];
        setSelectedPeriodeId((prev) => queryPeriodeId || prev || String(aktif.id_periode));
      }
    } catch (err) {
      setError(err.message || 'Gagal memuat periode penilaian dan aspek perkembangan.');
    } finally {
      setLoadingInit(false);
    }
  }, [queryPeriodeId]);

  useEffect(() => {
    loadMasterData();
  }, [loadMasterData]);

  const loadStatusAndStudents = useCallback(async () => {
    if (!selectedPeriodeId) return;
    try {
      const statusParams = { id_periode: selectedPeriodeId };
      const anakParams = { id_periode: selectedPeriodeId };
      if (selectedKelasId) anakParams.id_kelas = selectedKelasId;

      const [resStatus, resAnak] = await Promise.all([
        api.get('/guru/modul5/status', statusParams),
        api.get('/guru/modul5/anak', anakParams),
      ]);

      setStatusData(resStatus);
      setKelasList(resAnak.kelas_diampu || resStatus.kelas_diampu || []);

      const listAnak = resAnak.anak_list || [];
      setAnakList(listAnak);
      setSelectedAnakId((prev) => {
        if (queryAnakId && listAnak.some((a) => String(a.id_anak) === String(queryAnakId))) {
          return queryAnakId;
        }
        if (prev && listAnak.some((a) => String(a.id_anak) === String(prev))) {
          return prev;
        }
        return listAnak.length > 0 ? String(listAnak[0].id_anak) : '';
      });
    } catch (err) {
      setError(err.message || 'Gagal memuat status kesiapan SAW dan daftar anak.');
    }
  }, [selectedPeriodeId, selectedKelasId, queryAnakId]);

  useEffect(() => {
    loadStatusAndStudents();
  }, [loadStatusAndStudents]);

  const loadRekomendasiAnak = useCallback(async () => {
    if (!selectedAnakId || !selectedPeriodeId) {
      setPerhitungan(null);
      return;
    }
    setLoadingRek(true);
    try {
      const res = await api.get(`/guru/modul5/anak/${selectedAnakId}/rekomendasi`, {
        id_periode: selectedPeriodeId,
      });
      setPerhitungan(res.perhitungan || null);
    } catch (err) {
      setPerhitungan(null);
      if (err.status !== 404) {
        setError(err.message || 'Gagal memuat rekomendasi kegiatan anak.');
      }
    } finally {
      setLoadingRek(false);
    }
  }, [selectedAnakId, selectedPeriodeId]);

  useEffect(() => {
    loadRekomendasiAnak();
  }, [loadRekomendasiAnak]);

  const selectedPeriode = useMemo(
    () => periodeList.find((p) => String(p.id_periode) === String(selectedPeriodeId)) || null,
    [periodeList, selectedPeriodeId]
  );

  const selectedAnak = useMemo(
    () => anakList.find((a) => String(a.id_anak) === String(selectedAnakId)) || null,
    [anakList, selectedAnakId]
  );

  const hasilAspek = useMemo(() => perhitungan?.hasil_aspek || [], [perhitungan]);

  const tiedAspects = useMemo(
    () => hasilAspek.filter((h) => h.status_aspek === 'seri_perlu_konfirmasi'),
    [hasilAspek]
  );

  // Inisialisasi pilihan radio kandidat seri pertama kali muncul
  useEffect(() => {
    if (tiedAspects.length === 0) return;
    setTieChoices((prev) => {
      const next = { ...prev };
      let changed = false;
      tiedAspects.forEach((h) => {
        if (!next[h.id_rekomendasi]) {
          const candidates = h.tie_kandidat || [];
          next[h.id_rekomendasi] = {
            id_kegiatan: candidates[0]?.id_kegiatan ? String(candidates[0].id_kegiatan) : '',
            catatan: '',
          };
          changed = true;
        }
      });
      return changed ? next : prev;
    });
  }, [tiedAspects]);

  const handleRunSaw = async (isRecalc = false) => {
    if (!selectedAnakId || !selectedPeriodeId) return;
    if (isRecalc) {
      const ok = window.confirm(
        `Hitung ulang rekomendasi SAW untuk "${selectedAnak?.nama_anak || 'anak ini'}" pada semester ${
          selectedPeriode?.nama_periode || ''
        }?\n\nRiwayat perhitungan sebelumnya tetap tersimpan kronologis dan hasil terbaru akan ditambahkan sebagai versi snapshot baru.`
      );
      if (!ok) return;
    }

    setCalculating(true);
    setError('');
    setSuccess('');
    try {
      const endpoint = isRecalc ? '/guru/modul5/hitung-ulang' : '/guru/modul5/hitung';
      const res = await api.post(endpoint, {
        id_anak: Number(selectedAnakId),
        id_periode: Number(selectedPeriodeId),
      });
      if (res.perhitungan) {
        setPerhitungan(res.perhitungan);
      }
      setSuccess(res.message || 'Perhitungan SAW berhasil dijalankan dan snapshot tersimpan.');
      await loadStatusAndStudents();
    } catch (err) {
      setError(
        err.message ||
          'Perhitungan SAW belum dapat dijalankan. Periksa kesiapan penilaian 7 aspek, konfigurasi SAW aktif, dan nilai alternatif.'
      );
    } finally {
      setCalculating(false);
    }
  };

  const handleTieSubmit = async (aspekItem) => {
    const choice = tieChoices[aspekItem.id_rekomendasi] || {};
    if (!choice.id_kegiatan) {
      setError('Pilih satu kegiatan kandidat terlebih dahulu untuk menyelesaikan hasil seri.');
      return;
    }

    setTieSubmittingId(aspekItem.id_rekomendasi);
    setError('');
    setSuccess('');
    try {
      const res = await api.post(
        `/guru/modul5/rekomendasi/${aspekItem.id_rekomendasi}/pilih-kandidat`,
        {
          id_kegiatan: Number(choice.id_kegiatan),
          catatan: (choice.catatan || '').trim() || null,
        }
      );
      if (res.perhitungan) {
        setPerhitungan(res.perhitungan);
      } else {
        await loadRekomendasiAnak();
      }
      setSuccess(
        res.message ||
          `Konfirmasi Guru untuk aspek ${aspekItem.nama_aspek_snapshot} berhasil disimpan.`
      );
      await loadStatusAndStudents();
    } catch (err) {
      setError(err.message || 'Gagal menyimpan konfirmasi kandidat seri.');
    } finally {
      setTieSubmittingId(null);
    }
  };

  const handleOpenDetailModal = (calcData, aspectId = null) => {
    setDetailModalData(calcData);
    setDetailModalAspekId(aspectId);
  };

  const konfigAktif = statusData?.konfigurasi_aktif_valid || null;
  const konfigSiap = Boolean(statusData?.konfigurasi_siap);
  const altTotal = Number(statusData?.jumlah_alternatif_total || 0);
  const altSiap = Number(statusData?.jumlah_alternatif_siap || 0);
  const childReady = selectedAnak?.status_penilaian === 'lengkap_7_aspek';

  // Susun daftar 7 aspek agar selalu tampil mandiri baik sebelum maupun sesudah perhitungan
  const renderedAspectCards = useMemo(() => {
    if (hasilAspek.length > 0) {
      return hasilAspek;
    }
    return aspekList.map((a) => ({
      id_aspek: a.id_aspek,
      kode_aspek_snapshot: a.kode_aspek,
      nama_aspek_snapshot: a.nama_aspek,
      urutan_aspek: a.urutan,
      skor_perkembangan_anak: null,
      status_aspek: 'belum_dihitung',
      alasan_rekomendasi:
        'Belum ada perhitungan SAW untuk anak dan semester ini. Klik tombol Hitung Rekomendasi SAW di atas bila seluruh syarat kesiapan sudah terpenuhi.',
    }));
  }, [hasilAspek, aspekList]);

  return (
    <Layout title="Rekomendasi SPK">
      {/* HEADER MODUL 5 SPK SAW (SESUAI DESAIN SEMESTER 3) */}
      <div className="page-header-card">
        <div>
          <h1 className="page-header-title">
            <i className="fas fa-magic" />
            <span>Rekomendasi SPK Kegiatan Pembelajaran</span>
          </h1>
          <p className="page-header-desc">
            Sistem Pendukung Keputusan berbasis metode <strong>Simple Additive Weighting (SAW)</strong> untuk
            menentukan 1 kegiatan pembelajaran terbaik per aspek di 7 aspek perkembangan anak secara objektif,
            transparan, dan terdokumentasi.
          </p>
        </div>
        <div className="d-flex align-items-center gap-2 flex-wrap">
          <button
            type="button"
            className="btn-theme btn-theme-outline btn-sm-action"
            onClick={() => {
              loadStatusAndStudents();
              loadRekomendasiAnak();
            }}
          >
            <i className="fas fa-sync-alt" /> Muat Ulang Data
          </button>
        </div>
      </div>

      {/* NAVIGASI TAB HALAMAN MODUL 5 GURU */}
      <div className="d-flex flex-wrap gap-2 mb-4">
        <button
          type="button"
          className={`btn-theme ${
            activeTab === 'dashboard' ? 'btn-theme-green' : 'btn-theme-outline'
          } btn-sm-action`}
          onClick={() => handleTabChange('dashboard')}
        >
          <i className="fas fa-th-large" /> Dashboard & Rekomendasi 7 Aspek
          {tiedAspects.length > 0 && (
            <span className="badge bg-warning text-dark ms-1">{tiedAspects.length} Seri</span>
          )}
        </button>
        <button
          type="button"
          className={`btn-theme ${
            activeTab === 'riwayat' ? 'btn-theme-green' : 'btn-theme-outline'
          } btn-sm-action`}
          onClick={() => handleTabChange('riwayat')}
        >
          <i className="fas fa-history" /> Riwayat & Perbandingan
        </button>
        <button
          type="button"
          className={`btn-theme ${
            activeTab === 'konfigurasi' ? 'btn-theme-green' : 'btn-theme-outline'
          } btn-sm-action`}
          onClick={() => handleTabChange('konfigurasi')}
        >
          <i className="fas fa-sliders-h" /> Konfigurasi Kriteria SAW
        </button>
        {/* Sub menu disembunyikan sementara sesuai permintaan
        <button
          type="button"
          className={`btn-theme ${
            activeTab === 'alternatif-pemetaan' ? 'btn-theme-green' : 'btn-theme-outline'
          } btn-sm-action`}
          onClick={() => handleTabChange('alternatif-pemetaan')}
        >
          <i className="fas fa-project-diagram" /> Alternatif & Pemetaan Skor
        </button>
        <button
          type="button"
          className={`btn-theme ${
            activeTab === 'kesiapan' ? 'btn-theme-green' : 'btn-theme-outline'
          } btn-sm-action`}
          onClick={() => handleTabChange('kesiapan')}
        >
          <i className="fas fa-clipboard-check" /> Status Kesiapan SAW
        </button>
        */}
      </div>

      <AlertMessage message={error ? { type: 'error', text: error } : null} onClose={() => setError('')} />
      <AlertMessage message={success ? { type: 'success', text: success } : null} onClose={() => setSuccess('')} />

      {loadingInit ? (
        <LoadingState message="Memuat modul SPK Rekomendasi Kegiatan..." />
      ) : (
        <>
          {/* ==================== TAB 1: DASHBOARD & REKOMENDASI 7 ASPEK ==================== */}
          {activeTab === 'dashboard' && (
            <div className="d-flex flex-column gap-4">
              {/* HALAMAN 1: FILTER ANAK, KELAS, SEMESTER & TOMBOL HITUNG */}
              <div className="theme-card">
                <div className="theme-card-header">
                  <div className="theme-card-title">
                    <i className="fas fa-user-graduate" /> Pemilihan Semester, Kelas & Anak (Kelas Diampu)
                  </div>
                  {selectedAnak && <StatusPenilaianBadge status={selectedAnak.status_penilaian} />}
                </div>

                <div className="row g-3 align-items-end">
                  <div className="col-md-4">
                    <label className="form-label fw-semibold small text-muted mb-1">Semester / Periode</label>
                    <select
                      className="form-select-theme"
                      aria-label="Pilih Periode SPK"
                      value={selectedPeriodeId}
                      onChange={(e) => setSelectedPeriodeId(e.target.value)}
                    >
                      {periodeList.length === 0 && <option value="">Belum ada periode penilaian</option>}
                      {periodeList.map((p) => (
                        <option key={p.id_periode} value={p.id_periode}>
                          {p.nama_periode} ({p.tahun_ajaran}) {Number(p.is_active) === 1 ? '• Aktif' : ''}
                        </option>
                      ))}
                    </select>
                  </div>

                  <div className="col-md-4">
                    <label className="form-label fw-semibold small text-muted mb-1">Kelas Diampu</label>
                    <select
                      className="form-select-theme"
                      value={selectedKelasId}
                      onChange={(e) => setSelectedKelasId(e.target.value)}
                    >
                      <option value="">Semua Kelas Anda ({kelasList.length})</option>
                      {kelasList.map((k) => (
                        <option key={k.id_kelas} value={k.id_kelas}>
                          {k.nama_kelas}
                        </option>
                      ))}
                    </select>
                  </div>

                  <div className="col-md-4">
                    <label className="form-label fw-semibold small text-muted mb-1">Pilih Anak</label>
                    <select
                      className="form-select-theme"
                      aria-label="Pilih Anak SPK"
                      value={selectedAnakId}
                      onChange={(e) => setSelectedAnakId(e.target.value)}
                      disabled={anakList.length === 0}
                    >
                      {anakList.length === 0 && <option value="">Tidak ada anak di kelas Anda</option>}
                      {anakList.map((a) => (
                        <option key={a.id_anak} value={a.id_anak}>
                          {a.nama_anak} ({a.nama_kelas || 'Tanpa Kelas'}) —{' '}
                          {a.status_penilaian === 'lengkap_7_aspek'
                            ? '7/7 Aspek Siap'
                            : a.status_penilaian === 'belum_lengkap'
                              ? `${a.jumlah_aspek_terisi || 0}/7 Aspek`
                              : 'Belum Dinilai'}
                        </option>
                      ))}
                    </select>
                  </div>
                </div>

                {/* 4 KARTU STATUS KESIAPAN SPK */}
                <div className="stats-grid mt-4 mb-0">
                  <div className="stat-card">
                    <div className="stat-icon">
                      <i className="fas fa-clipboard-check" />
                    </div>
                    <div className="stat-info flex-grow-1">
                      <h3 style={{ fontSize: '1.15rem' }}>
                        {selectedAnak
                          ? `${selectedAnak.jumlah_aspek_terisi || 0} / 7 Aspek`
                          : 'Belum Dipilih'}
                      </h3>
                      <p>Kesiapan Penilaian Anak</p>
                      <div className="small text-muted">
                        {selectedAnak?.tanggal_penilaian_terakhir
                          ? `Terakhir: ${formatTanggalId(selectedAnak.tanggal_penilaian_terakhir)}`
                          : 'Belum ada penilaian Modul 3'}
                      </div>
                    </div>
                  </div>

                  <div className="stat-card dark-green">
                    <div className="stat-icon">
                      <i className="fas fa-sliders-h" />
                    </div>
                    <div className="stat-info flex-grow-1">
                      <h3 style={{ fontSize: '1.15rem' }}>
                        {konfigAktif
                          ? formatKodeVersi(konfigAktif.kode_versi)
                          : 'Belum Valid/Aktif'}
                      </h3>
                      <p>Konfigurasi SAW Aktif</p>
                      <div className="small text-muted">
                        {konfigSiap
                          ? 'Tervalidasi & Siap Digunakan'
                          : statusData?.pesan_kesiapan || 'Periksa tab Konfigurasi SAW'}
                      </div>
                    </div>
                  </div>

                  <div className="stat-card orange">
                    <div className="stat-icon">
                      <i className="fas fa-cubes" />
                    </div>
                    <div className="stat-info flex-grow-1">
                      <h3 style={{ fontSize: '1.15rem' }}>
                        {altSiap} / {altTotal} Siap
                      </h3>
                      <p>Kelengkapan Alternatif</p>
                      <div className="small text-muted">
                        {statusData?.jumlah_kegiatan_semester || 0} kegiatan aktif di semester ini
                      </div>
                    </div>
                  </div>

                  <div className="stat-card">
                    <div className="stat-icon">
                      <i className="fas fa-calculator" />
                    </div>
                    <div className="stat-info flex-grow-1">
                      <div className="mb-1">
                        {perhitungan ? (
                          <StatusPerhitunganBadge status={perhitungan.status_perhitungan} />
                        ) : (
                          <StatusPerhitunganBadge status="belum_dihitung" />
                        )}
                      </div>
                      <p>Perhitungan Terakhir</p>
                      <div className="small text-muted">
                        {perhitungan
                          ? `${perhitungan.kode_perhitungan} • ${formatWaktuId(perhitungan.dihitung_pada)}`
                          : 'Belum pernah dihitung'}
                      </div>
                    </div>
                  </div>
                </div>

                {/* BAR AKSI HITUNG SAW */}
                <div className="d-flex flex-wrap justify-content-between align-items-center gap-3 mt-4 pt-3 border-top">
                  <div className="small text-muted">
                    {!konfigSiap || !childReady || altSiap === 0 ? (
                      <span className="text-danger fw-semibold">
                        <i className="fas fa-exclamation-triangle me-1" />
                        Perhatian:{' '}
                        {!childReady
                          ? 'Anak terpilih belum memiliki penilaian 7 aspek lengkap di Modul 3.'
                          : !konfigSiap
                            ? statusData?.pesan_kesiapan || 'Konfigurasi SAW aktif belum tervalidasi.'
                            : 'Belum ada alternatif kegiatan semester yang lengkap nilai kriterianya.'}{' '}
                        <button
                          type="button"
                          className="btn btn-link btn-sm p-0 align-baseline fw-bold"
                          onClick={() => handleTabChange('kesiapan')}
                        >
                          Lihat Daftar Kesiapan
                        </button>
                      </span>
                    ) : (
                      <span>
                        <i className="fas fa-check-circle text-success me-1" />
                        Prasyarat siap. Perhitungan SAW menghasilkan 1 rekomendasi terbaik pada tiap aspek yang
                        memenuhi syarat.
                      </span>
                    )}
                  </div>

                  <div className="d-flex flex-wrap gap-2">
                    {perhitungan && (
                      <button
                        type="button"
                        className="btn-theme btn-theme-outline"
                        onClick={() => handleOpenDetailModal(perhitungan, null)}
                      >
                        <i className="fas fa-table" /> Lihat Matriks Detail SAW
                      </button>
                    )}

                    {!perhitungan ? (
                      <button
                        type="button"
                        className="btn-theme btn-theme-green"
                        disabled={calculating || !selectedAnakId || !selectedPeriodeId}
                        onClick={() => handleRunSaw(false)}
                      >
                        <i className="fas fa-play" />{' '}
                        {calculating ? 'Menghitung SAW...' : 'Hitung Rekomendasi SAW'}
                      </button>
                    ) : (
                      <button
                        type="button"
                        className="btn-theme btn-theme-orange"
                        disabled={calculating || !selectedAnakId || !selectedPeriodeId}
                        onClick={() => handleRunSaw(true)}
                      >
                        <i className="fas fa-redo" />{' '}
                        {calculating ? 'Menghitung Ulang...' : 'Hitung Ulang SAW'}
                      </button>
                    )}
                  </div>
                </div>
              </div>

              {/* HALAMAN 4: PANEL KONFIRMASI HASIL SERI (JIKA ADA ASPEK SERI) */}
              {tiedAspects.length > 0 && (
                <div
                  className="theme-card"
                  style={{ borderLeft: '6px solid var(--orange-primary)', background: '#fff7ed' }}
                >
                  <div className="theme-card-header">
                    <div className="theme-card-title text-dark">
                      <i className="fas fa-balance-scale text-warning" /> Konfirmasi Guru Diperlukan: Terdapat{' '}
                      {tiedAspects.length} Aspek dengan Nilai Preferensi SAW Seri
                    </div>
                    <span className="badge-theme badge-orange">Perlu Pilihan Guru</span>
                  </div>
                  <p className="small text-dark mb-3">
                    Beberapa kegiatan alternatif memperoleh nilai preferensi (<code>Vi</code>) tertinggi yang sama persis.
                    Silakan pilih <strong>1 kegiatan paling sesuai</strong> beserta catatan opsional. Sistem tidak akan
                    mengubah nilai preferensi asli hasil perhitungan SAW dan tidak menghapus kandidat pembandingnya.
                  </p>

                  <div className="d-flex flex-column gap-3">
                    {tiedAspects.map((item) => {
                      const currentChoice = tieChoices[item.id_rekomendasi] || {
                        id_kegiatan: '',
                        catatan: '',
                      };
                      return (
                        <div
                          key={`tie-${item.id_rekomendasi}`}
                          className="p-3 rounded-3 border bg-white"
                        >
                          <div className="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                            <div className="fw-bold text-dark">
                              Aspek {item.nama_aspek_snapshot} (Skor Anak: {item.skor_perkembangan_anak}/100)
                            </div>
                            <button
                              type="button"
                              className="btn-theme btn-theme-outline btn-sm-action"
                              onClick={() => handleOpenDetailModal(perhitungan, item.id_aspek)}
                            >
                              <i className="fas fa-calculator" /> Bandingkan Angka SAW
                            </button>
                          </div>

                          <div className="row g-2 mb-3">
                            {(item.tie_kandidat || []).map((cand) => {
                              const checked = String(currentChoice.id_kegiatan) === String(cand.id_kegiatan);
                              return (
                                <div className="col-md-6" key={cand.id_kegiatan}>
                                  <label
                                    className="d-block p-3 rounded-3 border h-100"
                                    style={{
                                      cursor: 'pointer',
                                      background: checked ? 'var(--green-bg)' : '#f8fafc',
                                      borderColor: checked ? 'var(--green-light)' : '#e2e8f0',
                                    }}
                                  >
                                    <div className="d-flex align-items-start gap-2">
                                      <input
                                        type="radio"
                                        name={`tie-${item.id_rekomendasi}`}
                                        value={cand.id_kegiatan}
                                        checked={checked}
                                        onChange={(e) =>
                                          setTieChoices((prev) => ({
                                            ...prev,
                                            [item.id_rekomendasi]: {
                                              ...currentChoice,
                                              id_kegiatan: e.target.value,
                                            },
                                          }))
                                        }
                                        className="mt-1"
                                      />
                                      <div className="w-100">
                                        <div className="d-flex justify-content-between align-items-center gap-2">
                                          <span className="fw-bold text-dark">{cand.nama_kegiatan}</span>
                                          <span className="badge-theme badge-green">
                                            Vi = {formatPreferensi(cand.nilai_preferensi)}
                                          </span>
                                        </div>
                                        <div className="mt-1">
                                          <KesulitanBadge tingkat={cand.tingkat_kesulitan} />
                                        </div>
                                      </div>
                                    </div>
                                  </label>
                                </div>
                              );
                            })}
                          </div>

                          <div className="row g-2 align-items-end">
                            <div className="col-md-8">
                              <label className="form-label small fw-semibold text-muted mb-1">
                                Catatan Pertimbangan Guru (Opsional)
                              </label>
                              <input
                                type="text"
                                className="form-control-theme"
                                placeholder="Contoh: Dipilih karena alat peraga sudah tersedia di kelas minggu ini"
                                value={currentChoice.catatan}
                                onChange={(e) =>
                                  setTieChoices((prev) => ({
                                    ...prev,
                                    [item.id_rekomendasi]: {
                                      ...currentChoice,
                                      catatan: e.target.value,
                                    },
                                  }))
                                }
                              />
                            </div>
                            <div className="col-md-4">
                              <button
                                type="button"
                                className="btn-theme btn-theme-green w-100"
                                disabled={tieSubmittingId === item.id_rekomendasi}
                                onClick={() => handleTieSubmit(item)}
                              >
                                <i className="fas fa-check-circle" />{' '}
                                {tieSubmittingId === item.id_rekomendasi
                                  ? 'Menyimpan...'
                                  : 'Konfirmasi Pilihan Kegiatan'}
                              </button>
                            </div>
                          </div>
                        </div>
                      );
                    })}
                  </div>
                </div>
              )}

              {/* HALAMAN 2: HASIL REKOMENDASI 7 ASPEK PERKEMBANGAN */}
              <div className="theme-card">
                <div className="theme-card-header">
                  <div>
                    <div className="theme-card-title">
                      <i className="fas fa-layer-group" /> Rekomendasi Kegiatan Pembelajaran pada 7 Aspek
                      Perkembangan
                    </div>
                    {perhitungan && (
                      <div className="small text-muted mt-1">
                        Snapshot: <strong>{perhitungan.kode_perhitungan}</strong> • Penilaian tanggal{' '}
                        <strong>{formatTanggalId(perhitungan.tanggal_nilai)}</strong> (Versi{' '}
                        {perhitungan.versi_penilaian || 1}) • Konfigurasi{' '}
                        <strong>{perhitungan.kode_versi_konfigurasi}</strong> •{' '}
                        <PemicuLabel pemicu={perhitungan.pemicu} />
                      </div>
                    )}
                  </div>
                  {selectedAnak && (
                    <span className="badge-theme badge-dark-green">
                      {selectedAnak.nama_anak} ({selectedAnak.nama_kelas || 'Tanpa Kelas'})
                    </span>
                  )}
                </div>

                {loadingRek ? (
                  <LoadingState message="Memuat hasil rekomendasi 7 aspek..." />
                ) : !selectedAnak ? (
                  <EmptyState
                    icon="fas fa-users"
                    title="Belum ada anak pada kelas yang Anda ampu"
                    description="Pastikan akun Guru Anda sudah ditugaskan ke kelas aktif dan terdapat data anak."
                  />
                ) : (
                  <div className="row g-3">
                    {renderedAspectCards.map((aspek) => {
                      const hasWinner =
                        aspek.status_aspek === 'direkomendasikan' && Boolean(aspek.nama_kegiatan_snapshot);
                      const isTie = aspek.status_aspek === 'seri_perlu_konfirmasi';
                      return (
                        <div className="col-lg-6" key={aspek.id_rekomendasi || aspek.id_aspek}>
                          <div
                            className="p-3 rounded-3 border h-100 d-flex flex-column justify-content-between"
                            style={{
                              background: hasWinner
                                ? '#ffffff'
                                : isTie
                                  ? '#fff7ed'
                                  : '#f8fafc',
                              borderColor: hasWinner
                                ? 'var(--green-soft)'
                                : isTie
                                  ? 'var(--orange-primary)'
                                  : '#e2e8f0',
                              borderWidth: '1.5px',
                            }}
                          >
                            <div>
                              {/* HEADER ASPEK + SKOR */}
                              <div className="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <div>
                                  <div className="fw-bold text-dark fs-6">
                                    {aspek.nama_aspek_snapshot}
                                  </div>
                                  <div className="small text-muted">
                                    {perhitungan?.tanggal_nilai
                                      ? `Penilaian: ${formatTanggalId(perhitungan.tanggal_nilai)}`
                                      : 'Menunggu perhitungan SAW'}
                                  </div>
                                </div>
                                {aspek.status_aspek === 'belum_dihitung' ? (
                                  <span className="badge-theme badge-blue">Belum Dihitung</span>
                                ) : (
                                  <StatusAspekBadge status={aspek.status_aspek} />
                                )}
                              </div>

                              {aspek.skor_perkembangan_anak !== null && (
                                <div className="mb-3">
                                  <div className="d-flex justify-content-between small fw-semibold mb-1">
                                    <span>Skor Perkembangan Anak</span>
                                    <span>{aspek.skor_perkembangan_anak} / 100</span>
                                  </div>
                                  <ScoreBar nilai={aspek.skor_perkembangan_anak} />
                                </div>
                              )}

                              {/* KONTEN REKOMENDASI ATAU ALASAN BELUM TERSEDIA */}
                              {hasWinner ? (
                                <div className="p-3 rounded-3 bg-light border mb-3">
                                  <div className="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                                    <div className="fw-bold text-dark fs-6">
                                      <i className="fas fa-award text-success me-1" />
                                      {aspek.nama_kegiatan_snapshot}
                                    </div>
                                    <div className="d-flex flex-wrap gap-1 align-items-center">
                                      <KesulitanBadge tingkat={aspek.tingkat_kesulitan_snapshot} />
                                      <span className="badge-theme badge-green">
                                        Vi = {formatPreferensi(aspek.nilai_preferensi)}
                                      </span>
                                    </div>
                                  </div>

                                  {aspek.deskripsi_kegiatan_snapshot && (
                                    <p className="small text-dark mb-2">
                                      {aspek.deskripsi_kegiatan_snapshot}
                                    </p>
                                  )}

                                  <div className="d-flex flex-column gap-1 small text-muted">
                                    {aspek.tujuan_pembelajaran && (
                                      <div>
                                        <strong className="text-dark">Tujuan:</strong>{' '}
                                        {aspek.tujuan_pembelajaran}
                                      </div>
                                    )}
                                    {aspek.alat_bahan && (
                                      <div>
                                        <strong className="text-dark">Alat & Bahan:</strong>{' '}
                                        {aspek.alat_bahan}
                                      </div>
                                    )}
                                    {aspek.langkah_pelaksanaan && (
                                      <div>
                                        <strong className="text-dark">Langkah Pelaksanaan:</strong>{' '}
                                        {aspek.langkah_pelaksanaan}
                                      </div>
                                    )}
                                    {aspek.hasil_diharapkan && (
                                      <div>
                                        <strong className="text-dark">Hasil Diharapkan:</strong>{' '}
                                        {aspek.hasil_diharapkan}
                                      </div>
                                    )}
                                    {aspek.alasan_rekomendasi && (
                                      <div className="mt-1 text-dark">
                                        <i className="fas fa-info-circle text-success me-1" />
                                        {aspek.alasan_rekomendasi}
                                      </div>
                                    )}
                                    {aspek.catatan_konfirmasi_guru && (
                                      <div className="mt-1 p-2 rounded bg-white border small text-dark">
                                        <strong>Catatan Pilihan Guru:</strong> {aspek.catatan_konfirmasi_guru}
                                      </div>
                                    )}
                                  </div>
                                </div>
                              ) : isTie ? (
                                <div className="alert alert-warning small mb-3">
                                  <i className="fas fa-balance-scale me-1" />
                                  {aspek.alasan_rekomendasi ||
                                    'Terdapat kandidat dengan nilai preferensi tertinggi yang sama. Pilih satu kandidat pada panel Konfirmasi Hasil Seri di atas.'}
                                </div>
                              ) : (
                                <div className="alert alert-light border small text-muted mb-3">
                                  <i className="fas fa-info-circle me-1" />
                                  {aspek.alasan_rekomendasi ||
                                    'Rekomendasi belum tersedia untuk aspek ini karena data alternatif atau pemetaan belum lengkap.'}
                                </div>
                              )}
                            </div>

                            {/* FOOTER TOMBOL DETAIL SAW */}
                            <div className="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-2 border-top">
                              {perhitungan ? (
                                <button
                                  type="button"
                                  className="btn-theme btn-theme-outline btn-sm-action"
                                  onClick={() => handleOpenDetailModal(perhitungan, aspek.id_aspek)}
                                >
                                  <i className="fas fa-calculator" /> Detail Perhitungan SAW
                                </button>
                              ) : (
                                <Link
                                  to="/guru/monitoring-perkembangan"
                                  className="btn-theme btn-theme-outline btn-sm-action"
                                >
                                  <i className="fas fa-clipboard-check" /> Cek Penilaian Modul 3
                                </Link>
                              )}
                              {perhitungan && (
                                <span className="small text-muted">
                                  {aspek.jumlah_alternatif_dievaluasi || 0} alternatif dievaluasi
                                </span>
                              )}
                            </div>
                          </div>
                        </div>
                      );
                    })}
                  </div>
                )}
              </div>
            </div>
          )}

          {/* ==================== TAB 2: RIWAYAT & PERBANDINGAN ==================== */}
          {activeTab === 'riwayat' && (
            <SpkRiwayatTab
              periodeList={periodeList}
              kelasList={kelasList}
              initialPeriodeId={selectedPeriodeId}
              initialKelasId={selectedKelasId}
              initialAnakId={selectedAnakId}
              onOpenDetailModal={handleOpenDetailModal}
            />
          )}

          {/* ==================== TAB 3: KONFIGURASI KRITERIA & BOBOT SAW ==================== */}
          {activeTab === 'konfigurasi' && (
            <SpkKonfigurasiTab
              periodeList={periodeList}
              onConfigChanged={loadStatusAndStudents}
              onNavigateTab={handleTabChange}
            />
          )}

          {/* ==================== TAB 4: ALTERNATIF & PEMETAAN SKOR ==================== */}
          {activeTab === 'alternatif-pemetaan' && (
            <SpkAlternatifPemetaanTab
              periodeList={periodeList}
              aspekList={aspekList}
              initialPeriodeId={selectedPeriodeId}
              onDataChanged={loadStatusAndStudents}
              onNavigateTab={handleTabChange}
            />
          )}

          {/* ==================== TAB 5: STATUS KESIAPAN SAW ==================== */}
          {activeTab === 'kesiapan' && (
            <SpkKesiapanTab
              statusData={statusData}
              selectedAnak={selectedAnak}
              selectedPeriode={selectedPeriode}
              onRefresh={loadStatusAndStudents}
              onNavigateTab={handleTabChange}
            />
          )}
        </>
      )}

      {/* HALAMAN 3: MODAL DETAIL PERHITUNGAN SAW */}
      {detailModalData && (
        <SpkDetailSawModal
          perhitungan={detailModalData}
          initialAspectId={detailModalAspekId}
          onClose={() => {
            setDetailModalData(null);
            setDetailModalAspekId(null);
          }}
        />
      )}
    </Layout>
  );
}
