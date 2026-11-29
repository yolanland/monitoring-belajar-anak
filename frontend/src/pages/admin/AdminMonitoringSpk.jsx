import React, { useState, useEffect, useCallback, useMemo } from 'react';
import { useParams, useSearchParams } from 'react-router-dom';
import Layout from '../../components/Layout';
import api from '../../services/api';
import {
  AlertMessage,
  LoadingState,
  EmptyState,
  KesulitanBadge,
  StatusAktifBadge,
  formatTanggalId,
  formatWaktuId,
} from '../../components/ModulHelpers';
import {
  StatusPerhitunganBadge,
  StatusKonfigurasiBadge,
  PemicuLabel,
} from '../../components/modul5/SpkStatusBadges';
import SpkDetailSawModal from '../../components/modul5/SpkDetailSawModal';

const TABS = [
  { key: 'dashboard', label: 'Dashboard Monitoring SPK', icon: 'fas fa-chart-pie' },
  { key: 'konfigurasi', label: 'Konfigurasi SAW', icon: 'fas fa-sliders-h' },
  { key: 'alternatif', label: 'Alternatif Kegiatan', icon: 'fas fa-cubes' },
  { key: 'riwayat', label: 'Riwayat Perhitungan', icon: 'fas fa-history' },
];

export default function AdminMonitoringSpk() {
  const { tab } = useParams();
  const [searchParams, setSearchParams] = useSearchParams();
  const initialTabKey = tab || searchParams.get('tab');
  const [activeTab, setActiveTabState] = useState(
    TABS.some((t) => t.key === initialTabKey) ? initialTabKey : 'dashboard'
  );

  const setActiveTab = (nextKey) => {
    setActiveTabState(nextKey);
    setSearchParams(nextKey === 'dashboard' ? {} : { tab: nextKey }, { replace: true });
  };

  const [loading, setLoading] = useState(true);
  const [message, setMessage] = useState(null);

  // Master & Reference Read-Only Data
  const [aspekList, setAspekList] = useState([]);
  const [periodeList, setPeriodeList] = useState([]);
  const [kelasList, setKelasList] = useState([]);
  const [masterKegiatan, setMasterKegiatan] = useState([]);
  const [configs, setConfigs] = useState([]);

  // Selected Global Scope
  const [selectedPeriodeId, setSelectedPeriodeId] = useState('');
  const [selectedConfigId, setSelectedConfigId] = useState('');

  // Scoped Read-Only Data
  const [configDetail, setConfigDetail] = useState(null);
  const [loadingConfigDetail, setLoadingConfigDetail] = useState(false);
  const [semesterKegiatan, setSemesterKegiatan] = useState([]);
  const [alternatifMatrix, setAlternatifMatrix] = useState([]);
  const [loadingScoped, setLoadingScoped] = useState(false);

  // Riwayat Tab & Filters
  const [riwayatList, setRiwayatList] = useState([]);
  const [loadingRiwayat, setLoadingRiwayat] = useState(false);
  const [filterRiwayatPeriode, setFilterRiwayatPeriode] = useState('');
  const [filterRiwayatKelas, setFilterRiwayatKelas] = useState('');
  const [filterRiwayatStatus, setFilterRiwayatStatus] = useState('');
  const [filterRiwayatOnlyLatest, setFilterRiwayatOnlyLatest] = useState(false);
  const [filterRiwayatQ, setFilterRiwayatQ] = useState('');

  // Filters for Config Pemetaan & Alternatif tabs
  const [filterPemetaanAspek, setFilterPemetaanAspek] = useState('');
  const [filterPemetaanTingkat, setFilterPemetaanTingkat] = useState('');
  const [filterAltAspek, setFilterAltAspek] = useState('');
  const [filterAltKelengkapan, setFilterAltKelengkapan] = useState('');
  const [altSubView, setAltSubView] = useState('matrix'); // 'matrix' | 'semester'

  // Detail SAW Modal (Read-Only)
  const [detailSaw, setDetailSaw] = useState(null);
  const [loadingDetailSaw, setLoadingDetailSaw] = useState(false);

  const loadBootstrap = useCallback(async () => {
    setLoading(true);
    setMessage(null);
    try {
      const [resAspek, resPeriode, resKelas, resKeg, resConfigs] = await Promise.all([
        api.get('/admin/modul3/aspek'),
        api.get('/admin/modul3/periode'),
        api.get('/admin/kelas').catch(() => ({ kelas: [] })),
        api.get('/admin/modul4/kegiatan').catch(() => ({ kegiatan: [] })),
        api.get('/admin/modul5/konfigurasi'),
      ]);

      const periodes = resPeriode.periode || [];
      const cfgList = resConfigs.konfigurasi || [];

      setAspekList(resAspek.aspek || []);
      setPeriodeList(periodes);
      setKelasList(resKelas.kelas || resKelas.data || []);
      setMasterKegiatan(resKeg.kegiatan || []);
      setConfigs(cfgList);

      if (periodes.length > 0 && !selectedPeriodeId) {
        const aktifPeriode =
          periodes.find((p) => Number(p.is_active) === 1 || p.status === 'aktif') || periodes[0];
        setSelectedPeriodeId(String(aktifPeriode.id_periode));
      }

      if (cfgList.length > 0 && !selectedConfigId) {
        const aktifCfg =
          cfgList.find((c) => Number(c.is_active) === 1 && c.status_validasi === 'tervalidasi') ||
          cfgList[0];
        setSelectedConfigId(String(aktifCfg.id_konfigurasi));
      }
    } catch (err) {
      setMessage({
        type: 'error',
        text: err.message || 'Gagal memuat data monitoring SPK SAW.',
      });
    } finally {
      setLoading(false);
    }
  }, [selectedPeriodeId, selectedConfigId]);

  useEffect(() => {
    loadBootstrap();
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, []);

  const loadConfigDetail = useCallback(async () => {
    if (!selectedConfigId) {
      setConfigDetail(null);
      return;
    }
    setLoadingConfigDetail(true);
    try {
      const res = await api.get(`/admin/modul5/konfigurasi/${selectedConfigId}`);
      setConfigDetail(res.konfigurasi || null);
    } catch (err) {
      setMessage({
        type: 'error',
        text: err.message || 'Gagal memuat detail konfigurasi SAW.',
      });
    } finally {
      setLoadingConfigDetail(false);
    }
  }, [selectedConfigId]);

  useEffect(() => {
    loadConfigDetail();
  }, [loadConfigDetail]);

  const loadScopedAltData = useCallback(async () => {
    if (!selectedPeriodeId && !selectedConfigId) return;
    setLoadingScoped(true);
    try {
      const promises = [];
      if (selectedPeriodeId) {
        promises.push(
          api
            .get(`/admin/modul5/periode/${selectedPeriodeId}/kegiatan`)
            .then((r) => setSemesterKegiatan(r.kegiatan || []))
            .catch(() => setSemesterKegiatan([]))
        );
      } else {
        setSemesterKegiatan([]);
      }

      if (selectedConfigId) {
        promises.push(
          api
            .get(`/admin/modul5/konfigurasi/${selectedConfigId}/alternatif-nilai`, {
              id_periode: selectedPeriodeId || undefined,
            })
            .then((r) => setAlternatifMatrix(r.alternatif_matrix || []))
            .catch(() => setAlternatifMatrix([]))
        );
      } else {
        setAlternatifMatrix([]);
      }

      await Promise.all(promises);
    } finally {
      setLoadingScoped(false);
    }
  }, [selectedPeriodeId, selectedConfigId]);

  useEffect(() => {
    loadScopedAltData();
  }, [loadScopedAltData]);

  const loadRiwayat = useCallback(async () => {
    setLoadingRiwayat(true);
    try {
      const res = await api.get('/admin/modul5/riwayat', {
        id_periode: filterRiwayatPeriode || undefined,
        id_kelas: filterRiwayatKelas || undefined,
        status_perhitungan: filterRiwayatStatus || undefined,
        only_latest: filterRiwayatOnlyLatest ? 1 : undefined,
      });
      setRiwayatList(res.riwayat || []);
    } catch (err) {
      setMessage({
        type: 'error',
        text: err.message || 'Gagal memuat riwayat perhitungan SPK SAW.',
      });
    } finally {
      setLoadingRiwayat(false);
    }
  }, [filterRiwayatPeriode, filterRiwayatKelas, filterRiwayatStatus, filterRiwayatOnlyLatest]);

  useEffect(() => {
    loadRiwayat();
  }, [loadRiwayat]);

  const handleOpenDetailSaw = async (idPerhitungan) => {
    setLoadingDetailSaw(true);
    try {
      const res = await api.get(`/admin/modul5/perhitungan/${idPerhitungan}`);
      setDetailSaw(res.perhitungan || null);
    } catch (err) {
      setMessage({
        type: 'error',
        text: err.message || 'Gagal membuka detail perhitungan SAW.',
      });
    } finally {
      setLoadingDetailSaw(false);
    }
  };

  // --- COMPUTED METRICS ---
  const activeValidatedConfig = useMemo(() => {
    const forPeriode = configs.find(
      (c) =>
        c.status_validasi === 'tervalidasi' &&
        Number(c.is_active) === 1 &&
        String(c.id_periode || '') === String(selectedPeriodeId || '')
    );
    if (forPeriode) return forPeriode;
    return (
      configs.find(
        (c) => c.status_validasi === 'tervalidasi' && Number(c.is_active) === 1 && !c.id_periode
      ) ||
      configs.find((c) => c.status_validasi === 'tervalidasi' && Number(c.is_active) === 1) ||
      null
    );
  }, [configs, selectedPeriodeId]);

  const inspectedConfig = useMemo(
    () => configDetail || configs.find((c) => String(c.id_konfigurasi) === String(selectedConfigId)) || null,
    [configDetail, configs, selectedConfigId]
  );

  const dashboardMetrics = useMemo(() => {
    const activeCfg = activeValidatedConfig;
    const activeCriteria = (activeCfg?.kriteria || []).filter((k) => Number(k.is_active) === 1);
    const totalBobotAktif = Number(activeCfg?.total_bobot_aktif || 0);

    const totalKegiatanTerdaftar = masterKegiatan.length;
    const totalKegiatanAktif = masterKegiatan.filter((k) => Number(k.is_active ?? 1) === 1).length;
    const totalDitugaskanSemester = semesterKegiatan.length;
    const totalAktifSemester = semesterKegiatan.filter((k) => Number(k.aktif_semester) === 1).length;

    const altLengkap = alternatifMatrix.filter((row) => Boolean(row.lengkap)).length;
    const altBelumLengkap = alternatifMatrix.length - altLengkap;

    // Hitung kesiapan tiap 7 aspek
    const activeAspek = aspekList.filter((a) => Number(a.is_active ?? 1) === 1);
    const aspekReadiness = activeAspek.map((aspek) => {
      const rows = alternatifMatrix.filter((r) => Number(r.id_aspek) === Number(aspek.id_aspek));
      const lengkapRows = rows.filter((r) => Boolean(r.lengkap));
      return {
        id_aspek: aspek.id_aspek,
        nama_aspek: aspek.nama_aspek,
        kode_aspek: aspek.kode_aspek,
        total_alternatif: rows.length,
        lengkap_alternatif: lengkapRows.length,
        belum_lengkap: rows.length - lengkapRows.length,
      };
    });
    const aspekTanpaAlternatif = aspekReadiness.filter((a) => a.total_alternatif === 0).length;

    // Perhitungan & rekomendasi pada periode terpilih (atau keseluruhan jika kosong)
    const riwayatScope = selectedPeriodeId
      ? riwayatList.filter((r) => String(r.id_periode) === String(selectedPeriodeId))
      : riwayatList;
    const latestRunsScope = riwayatScope.filter((r) => Number(r.is_latest) === 1);

    let totalRekomendasiTersedia = 0;
    let totalSeriPerluKonfirmasi = 0;
    let totalBelumTersedia = 0;
    latestRunsScope.forEach((r) => {
      const sum = r.ringkasan_aspek || {};
      totalRekomendasiTersedia += Number(sum.direkomendasikan || 0);
      totalSeriPerluKonfirmasi += Number(sum.seri_perlu_konfirmasi || 0);
      totalBelumTersedia += Number(sum.belum_tersedia || 0);
    });

    return {
      activeCfg,
      activeCriteriaCount: activeCriteria.length,
      totalBobotAktif,
      totalKegiatanTerdaftar,
      totalKegiatanAktif,
      totalDitugaskanSemester,
      totalAktifSemester,
      altLengkap,
      altBelumLengkap,
      totalPerhitungan: riwayatScope.length,
      totalLatestRuns: latestRunsScope.length,
      totalRekomendasiTersedia,
      totalSeriPerluKonfirmasi,
      totalBelumTersedia,
      aspekReadiness,
      aspekTanpaAlternatif,
    };
  }, [activeValidatedConfig, masterKegiatan, semesterKegiatan, alternatifMatrix, aspekList, riwayatList, selectedPeriodeId]);

  const filteredPemetaan = useMemo(() => {
    const list = inspectedConfig?.pemetaan_skor || [];
    return list.filter((p) => {
      if (filterPemetaanAspek && String(p.id_aspek) !== String(filterPemetaanAspek)) return false;
      if (filterPemetaanTingkat && p.tingkat_kesulitan !== filterPemetaanTingkat) return false;
      return true;
    });
  }, [inspectedConfig, filterPemetaanAspek, filterPemetaanTingkat]);

  const filteredAltMatrix = useMemo(() => {
    return alternatifMatrix.filter((row) => {
      if (filterAltAspek && String(row.id_aspek) !== String(filterAltAspek)) return false;
      if (filterAltKelengkapan === 'lengkap' && !row.lengkap) return false;
      if (filterAltKelengkapan === 'belum_lengkap' && Boolean(row.lengkap)) return false;
      return true;
    });
  }, [alternatifMatrix, filterAltAspek, filterAltKelengkapan]);

  const filteredRiwayatRows = useMemo(() => {
    const q = filterRiwayatQ.trim().toLowerCase();
    if (!q) return riwayatList;
    return riwayatList.filter((r) => {
      const hay = `${r.kode_perhitungan || ''} ${r.nama_anak_snapshot || ''} ${r.nama_kelas_snapshot || ''} ${r.nama_guru_snapshot || ''}`.toLowerCase();
      return hay.includes(q);
    });
  }, [riwayatList, filterRiwayatQ]);

  const selectedPeriodeObj = useMemo(
    () => periodeList.find((p) => String(p.id_periode) === String(selectedPeriodeId)) || null,
    [periodeList, selectedPeriodeId]
  );

  return (
    <Layout title="Monitoring SPK SAW">
      <div className="page-header-card">
        <div>
          <h1 className="page-header-title">
            <i className="fas fa-balance-scale" />
            <span>Monitoring SPK Rekomendasi Kegiatan (SAW)</span>
          </h1>
          <p className="page-header-desc">
            Pemantauan menyeluruh kesiapan konfigurasi SAW, alternatif kegiatan pembelajaran, dan riwayat perhitungan
            rekomendasi anak secara <strong>Read-Only</strong>.
          </p>
        </div>
        <div className="d-flex flex-wrap gap-2 align-items-center">
          <span className="badge-theme badge-dark-green">
            <i className="fas fa-lock" /> Mode Monitoring (Read-Only)
          </span>
          <select
            className="form-select-theme"
            style={{ minWidth: '235px' }}
            aria-label="Filter Periode Monitoring"
            value={selectedPeriodeId}
            onChange={(e) => setSelectedPeriodeId(e.target.value)}
          >
            <option value="">Semua Periode</option>
            {periodeList.map((p) => (
              <option key={p.id_periode} value={p.id_periode}>
                {p.nama_periode} ({p.semester}){Number(p.is_active) === 1 ? ' • Aktif' : ''}
              </option>
            ))}
          </select>
          <select
            className="form-select-theme"
            style={{ width: '210px' }}
            aria-label="Pilih Versi Konfigurasi"
            value={selectedConfigId}
            onChange={(e) => setSelectedConfigId(e.target.value)}
          >
            <option value="">-- Versi Konfigurasi --</option>
            {configs.map((c) => (
              <option key={c.id_konfigurasi} value={c.id_konfigurasi}>
                {c.kode_versi} — {Number(c.is_active) === 1 && c.status_validasi === 'tervalidasi' ? 'Aktif' : c.status_validasi}
              </option>
            ))}
          </select>
        </div>
      </div>

      <AlertMessage message={message} onClose={() => setMessage(null)} />

      {/* NAVIGASI TAB */}
      <div className="d-flex flex-wrap gap-2 mb-4">
        {TABS.map((t) => (
          <button
            key={t.key}
            type="button"
            className={
              activeTab === t.key
                ? 'btn-theme btn-theme-green'
                : 'btn-theme btn-theme-outline'
            }
            onClick={() => setActiveTab(t.key)}
          >
            <i className={t.icon} /> {t.label}
          </button>
        ))}
      </div>

      {loading ? (
        <LoadingState label="Memuat data monitoring SPK SAW..." />
      ) : (
        <>
          {/* ======================== TAB A: DASHBOARD MONITORING SPK ======================== */}
          {activeTab === 'dashboard' && (
            <div className="d-flex flex-column gap-4">
              {/* STATUS KONFIGURASI SAW AKTIF */}
              <div className="theme-card">
                <div className="theme-card-header">
                  <h3 className="theme-card-title">
                    <i className="fas fa-shield-alt" />
                    <span>Status Konfigurasi SPK SAW Aktif</span>
                  </h3>
                  {dashboardMetrics.activeCfg ? (
                    <StatusKonfigurasiBadge
                      status={dashboardMetrics.activeCfg.status_validasi}
                      isActive={dashboardMetrics.activeCfg.is_active}
                    />
                  ) : (
                    <span className="badge-theme badge-danger">
                      <i className="fas fa-exclamation-triangle" /> Belum Ada Konfigurasi Aktif
                    </span>
                  )}
                </div>
                <div className="theme-card-body">
                  {dashboardMetrics.activeCfg ? (
                    <div className="row g-3 align-items-center">
                      <div className="col-md-5">
                        <div className="small text-muted">Versi Konfigurasi Digunakan</div>
                        <div className="fw-bold text-dark fs-5">
                          {dashboardMetrics.activeCfg.kode_versi} — {dashboardMetrics.activeCfg.nama_konfigurasi}
                        </div>
                        <div className="small text-muted mt-1">
                          Periode cakupan:{' '}
                          <strong className="text-dark">
                            {dashboardMetrics.activeCfg.nama_periode || 'Berlaku Lintas Semester (Global)'}
                          </strong>
                        </div>
                      </div>
                      <div className="col-md-3">
                        <div className="small text-muted">Kriteria Aktif</div>
                        <div className="fw-bold text-dark fs-5">
                          {dashboardMetrics.activeCriteriaCount} Kriteria
                        </div>
                        <div className="small text-muted">Benefit & Cost SAW</div>
                      </div>
                      <div className="col-md-4">
                        <div className="d-flex justify-content-between small mb-1">
                          <span className="text-muted">Total Bobot Aktif</span>
                          <strong
                            className={
                              dashboardMetrics.activeCfg.bobot_valid ? 'text-success' : 'text-danger'
                            }
                          >
                            {dashboardMetrics.totalBobotAktif.toFixed(2)}% / 100.00%
                          </strong>
                        </div>
                        <div className="progress" style={{ height: '10px' }}>
                          <div
                            className={`progress-bar ${
                              dashboardMetrics.activeCfg.bobot_valid ? 'bg-success' : 'bg-warning'
                            }`}
                            style={{ width: `${Math.min(100, dashboardMetrics.totalBobotAktif)}%` }}
                          />
                        </div>
                      </div>
                    </div>
                  ) : (
                    <div className="alert alert-warning mb-0 small">
                      Belum ada versi konfigurasi SAW yang tervalidasi dan diaktifkan oleh Guru. Guru perlu
                      melengkapi bobot 100% dan mengaktifkan konfigurasi agar perhitungan SAW dapat berjalan.
                    </div>
                  )}
                </div>
              </div>

              {/* KPI METRICS GRID */}
              <div className="stats-grid">
                <div className="stat-card">
                  <div className="stat-icon">
                    <i className="fas fa-book-open text-primary" />
                  </div>
                  <div className="stat-info flex-grow-1">
                    <h3>{dashboardMetrics.totalKegiatanTerdaftar}</h3>
                    <p>Kegiatan Terdaftar ({dashboardMetrics.totalKegiatanAktif} aktif)</p>
                  </div>
                </div>

                <div className="stat-card dark-green">
                  <div className="stat-icon">
                    <i className="fas fa-calendar-check" />
                  </div>
                  <div className="stat-info flex-grow-1">
                    <h3>{dashboardMetrics.totalDitugaskanSemester}</h3>
                    <p>Ditugaskan ke Semester ({dashboardMetrics.totalAktifSemester} aktif)</p>
                  </div>
                </div>

                <div className="stat-card orange">
                  <div className="stat-icon">
                    <i className="fas fa-tasks" />
                  </div>
                  <div className="stat-info flex-grow-1">
                    <h3>
                      {dashboardMetrics.altLengkap} / {alternatifMatrix.length}
                    </h3>
                    <p>Alternatif Lengkap ({dashboardMetrics.altBelumLengkap} belum lengkap)</p>
                  </div>
                </div>

                <div className="stat-card">
                  <div className="stat-icon">
                    <i className="fas fa-calculator text-success" />
                  </div>
                  <div className="stat-info flex-grow-1">
                    <h3>{dashboardMetrics.totalPerhitungan}</h3>
                    <p>
                      Total Perhitungan SAW ({dashboardMetrics.totalRekomendasiTersedia} aspek terekomendasi)
                    </p>
                  </div>
                </div>
              </div>

              {/* BARIS KPI TAMBAHAN: OUTPUT REKOMENDASI & GAP ASPEK */}
              <div className="row g-3">
                <div className="col-md-4">
                  <div className="p-3 rounded-3 border bg-white h-100">
                    <div className="small text-muted fw-semibold mb-1">Aspek Aktif Tanpa Alternatif</div>
                    <div className="d-flex align-items-center justify-content-between">
                      <span
                        className={`fs-3 fw-bold ${
                          dashboardMetrics.aspekTanpaAlternatif > 0 ? 'text-danger' : 'text-success'
                        }`}
                      >
                        {dashboardMetrics.aspekTanpaAlternatif} dari {dashboardMetrics.aspekReadiness.length} Aspek
                      </span>
                      <span
                        className={`badge-theme ${
                          dashboardMetrics.aspekTanpaAlternatif > 0 ? 'badge-danger' : 'badge-green'
                        }`}
                      >
                        {dashboardMetrics.aspekTanpaAlternatif > 0 ? 'Perlu Perhatian Guru' : 'Semua Aspek Terisi'}
                      </span>
                    </div>
                  </div>
                </div>

                <div className="col-md-4">
                  <div className="p-3 rounded-3 border bg-white h-100">
                    <div className="small text-muted fw-semibold mb-1">
                      Output Aspek (Snapshot Terbaru Anak)
                    </div>
                    <div className="d-flex flex-wrap gap-2 mt-1">
                      <span className="badge-theme badge-green">
                        {dashboardMetrics.totalRekomendasiTersedia} Terekomendasi
                      </span>
                      <span className="badge-theme badge-orange">
                        {dashboardMetrics.totalSeriPerluKonfirmasi} Seri Menunggu Konfirmasi
                      </span>
                      <span className="badge-theme badge-danger">
                        {dashboardMetrics.totalBelumTersedia} Belum Tersedia
                      </span>
                    </div>
                  </div>
                </div>

                <div className="col-md-4">
                  <div className="p-3 rounded-3 border bg-white h-100">
                    <div className="small text-muted fw-semibold mb-1">Cakupan Semester Monitoring</div>
                    <div className="fw-bold text-dark">
                      {selectedPeriodeObj
                        ? `${selectedPeriodeObj.nama_periode} (${selectedPeriodeObj.semester})`
                        : 'Semua Periode Tersimpan'}
                    </div>
                    <div className="small text-muted">
                      {dashboardMetrics.totalLatestRuns} anak memiliki snapshot perhitungan terbaru
                    </div>
                  </div>
                </div>
              </div>

              {/* TABEL KESIAPAN ALTERNATIF PER 7 ASPEK */}
              <div className="theme-card">
                <div className="theme-card-header">
                  <h3 className="theme-card-title">
                    <i className="fas fa-layer-group" />
                    <span>Kesiapan Alternatif Kegiatan pada 7 Aspek Perkembangan</span>
                  </h3>
                  <button
                    type="button"
                    className="btn-theme btn-theme-outline btn-sm-action"
                    onClick={() => setActiveTab('alternatif')}
                  >
                    <i className="fas fa-cubes" /> Buka Monitoring Alternatif
                  </button>
                </div>
                <div className="theme-card-body">
                  {loadingScoped ? (
                    <LoadingState label="Menghitung kesiapan alternatif per aspek..." />
                  ) : dashboardMetrics.aspekReadiness.length === 0 ? (
                    <EmptyState
                      icon="fa-layer-group"
                      title="Belum ada data aspek perkembangan"
                      desc="Data master 7 aspek belum ditemukan."
                    />
                  ) : (
                    <div className="theme-table-wrapper">
                      <table className="theme-table">
                        <thead>
                          <tr>
                            <th>Kode</th>
                            <th>Aspek Perkembangan</th>
                            <th className="text-center">Kandidat di Semester</th>
                            <th className="text-center">Nilai Kriteria Lengkap</th>
                            <th className="text-center">Nilai Belum Lengkap</th>
                            <th className="text-center">Status Kesiapan</th>
                          </tr>
                        </thead>
                        <tbody>
                          {dashboardMetrics.aspekReadiness.map((row) => (
                            <tr key={row.id_aspek}>
                              <td className="fw-semibold text-muted">{row.kode_aspek}</td>
                              <td className="fw-bold text-dark">{row.nama_aspek}</td>
                              <td className="text-center fw-bold">{row.total_alternatif}</td>
                              <td className="text-center text-success fw-bold">{row.lengkap_alternatif}</td>
                              <td className="text-center text-warning fw-bold">{row.belum_lengkap}</td>
                              <td className="text-center">
                                {row.total_alternatif === 0 ? (
                                  <span className="badge-theme badge-danger">Belum Ada Alternatif</span>
                                ) : row.lengkap_alternatif > 0 ? (
                                  <span className="badge-theme badge-green">Siap Digunakan SAW</span>
                                ) : (
                                  <span className="badge-theme badge-orange">Nilai Belum Lengkap</span>
                                )}
                              </td>
                            </tr>
                          ))}
                        </tbody>
                      </table>
                    </div>
                  )}
                </div>
              </div>

              {/* CUPLIKAN RIWAYAT PERHITUNGAN TERBARU */}
              <div className="theme-card">
                <div className="theme-card-header">
                  <h3 className="theme-card-title">
                    <i className="fas fa-history" />
                    <span>Aktivitas Perhitungan SAW Terbaru</span>
                  </h3>
                  <button
                    type="button"
                    className="btn-theme btn-theme-outline btn-sm-action"
                    onClick={() => setActiveTab('riwayat')}
                  >
                    <i className="fas fa-list" /> Lihat Semua Riwayat
                  </button>
                </div>
                <div className="theme-card-body">
                  {riwayatList.length === 0 ? (
                    <EmptyState
                      icon="fa-history"
                      title="Belum ada riwayat perhitungan SAW"
                      desc="Riwayat perhitungan SAW yang dijalankan Guru akan tercatat di sini."
                    />
                  ) : (
                    <div className="theme-table-wrapper">
                      <table className="theme-table">
                        <thead>
                          <tr>
                            <th>Waktu & Kode</th>
                            <th>Anak & Kelas</th>
                            <th>Semester</th>
                            <th>Status</th>
                            <th className="text-center">Rekomendasi</th>
                            <th className="text-end">Detail</th>
                          </tr>
                        </thead>
                        <tbody>
                          {riwayatList.slice(0, 5).map((r) => (
                            <tr key={r.id_perhitungan}>
                              <td>
                                <div className="fw-bold text-dark">{r.kode_perhitungan}</div>
                                <div className="small text-muted">{formatWaktuId(r.dihitung_pada)}</div>
                              </td>
                              <td>
                                <div className="fw-semibold text-dark">{r.nama_anak_snapshot}</div>
                                <div className="small text-muted">{r.nama_kelas_snapshot || '-'}</div>
                              </td>
                              <td>
                                <div className="small fw-semibold">{r.nama_periode_snapshot}</div>
                                <div className="small text-muted text-capitalize">{r.semester_snapshot}</div>
                              </td>
                              <td>
                                <StatusPerhitunganBadge status={r.status_perhitungan} />
                              </td>
                              <td className="text-center">
                                <span className="badge-theme badge-green">
                                  {Number(r.ringkasan_aspek?.direkomendasikan || 0)} Aspek
                                </span>
                              </td>
                              <td className="text-end">
                                <button
                                  type="button"
                                  className="btn-theme btn-theme-outline btn-sm-action"
                                  disabled={loadingDetailSaw}
                                  onClick={() => handleOpenDetailSaw(r.id_perhitungan)}
                                >
                                  <i className="fas fa-eye" /> Detail
                                </button>
                              </td>
                            </tr>
                          ))}
                        </tbody>
                      </table>
                    </div>
                  )}
                </div>
              </div>
            </div>
          )}

          {/* ======================== TAB B: MONITORING KONFIGURASI SAW ======================== */}
          {activeTab === 'konfigurasi' && (
            <div className="d-flex flex-column gap-4">
              {/* RIWAYAT VERSI KONFIGURASI */}
              <div className="theme-card">
                <div className="theme-card-header">
                  <h3 className="theme-card-title">
                    <i className="fas fa-code-branch" />
                    <span>Riwayat Versi Konfigurasi SAW ({configs.length})</span>
                  </h3>
                  <span className="badge-theme badge-blue">
                    <i className="fas fa-eye" /> Inspeksi Read-Only
                  </span>
                </div>
                <div className="theme-card-body">
                  <p className="text-muted small mb-3">
                    Admin memantau seluruh versi konfigurasi SAW yang dikelola oleh Guru. Klik salah satu kartu versi di
                    bawah untuk melihat rincian kriteria, bobot, sumber nilai, dan aturan pemetaan skor.
                  </p>
                  {configs.length === 0 ? (
                    <EmptyState
                      icon="fa-sliders-h"
                      title="Belum ada konfigurasi SAW"
                      desc="Guru belum membuat versi konfigurasi kriteria SAW."
                    />
                  ) : (
                    <div className="row g-3">
                      {configs.map((cfg) => {
                        const isSelected = String(cfg.id_konfigurasi) === String(selectedConfigId);
                        return (
                          <div className="col-md-6 col-lg-4" key={cfg.id_konfigurasi}>
                            <div
                              role="button"
                              tabIndex={0}
                              onClick={() => setSelectedConfigId(String(cfg.id_konfigurasi))}
                              onKeyDown={(e) => {
                                if (e.key === 'Enter' || e.key === ' ') {
                                  setSelectedConfigId(String(cfg.id_konfigurasi));
                                }
                              }}
                              className="p-3 rounded-3 h-100 d-flex flex-column justify-content-between"
                              style={{
                                cursor: 'pointer',
                                border: isSelected ? '2px solid var(--green-dark)' : '1.5px solid #e2e8f0',
                                background: isSelected ? 'var(--green-bg)' : '#ffffff',
                              }}
                            >
                              <div>
                                <div className="d-flex justify-content-between align-items-start gap-2 mb-2">
                                  <span className="fw-bold text-dark">{cfg.kode_versi}</span>
                                  <StatusKonfigurasiBadge
                                    status={cfg.status_validasi}
                                    isActive={cfg.is_active}
                                  />
                                </div>
                                <div className="fw-semibold text-dark mb-1">{cfg.nama_konfigurasi}</div>
                                <div className="small text-muted mb-2">
                                  {(cfg.kriteria || []).filter((k) => Number(k.is_active) === 1).length} kriteria aktif
                                  {' • '}
                                  Bobot:{' '}
                                  <strong className={cfg.bobot_valid ? 'text-success' : 'text-danger'}>
                                    {Number(cfg.total_bobot_aktif || 0).toFixed(2)}%
                                  </strong>
                                </div>
                              </div>
                              <div className="pt-2 border-top d-flex flex-wrap gap-1 align-items-center small text-muted">
                                {cfg.terkunci_riwayat ? (
                                  <span className="badge-theme badge-blue">
                                    <i className="fas fa-lock" /> Terpakai di Riwayat
                                  </span>
                                ) : (
                                  <span className="badge-theme badge-light border">Belum Terpakai Riwayat</span>
                                )}
                                {cfg.nama_guru_validator && (
                                  <span className="ms-auto">Validator: {cfg.nama_guru_validator}</span>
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

              {/* DETAIL KRITERIA VERSI TERPILIH */}
              {inspectedConfig && (
                <div className="theme-card">
                  <div className="theme-card-header">
                    <div>
                      <h3 className="theme-card-title">
                        <i className="fas fa-list-ol" />
                        <span>
                          Kriteria & Bobot SAW: {inspectedConfig.kode_versi} ({inspectedConfig.nama_konfigurasi})
                        </span>
                      </h3>
                      {inspectedConfig.catatan_validasi && (
                        <small className="text-muted">{inspectedConfig.catatan_validasi}</small>
                      )}
                    </div>
                    <StatusKonfigurasiBadge
                      status={inspectedConfig.status_validasi}
                      isActive={inspectedConfig.is_active}
                    />
                  </div>
                  <div className="theme-card-body">
                    {loadingConfigDetail ? (
                      <LoadingState label="Memuat kriteria dan aturan pemetaan skor..." />
                    ) : (
                      <>
                        <div
                          className="p-3 rounded-3 border mb-3"
                          style={{
                            background: inspectedConfig.bobot_valid ? '#ecfdf5' : '#fef2f2',
                            borderColor: inspectedConfig.bobot_valid ? '#10b981' : '#ef4444',
                          }}
                        >
                          <div className="d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <div className="fw-bold text-dark">
                              Total Bobot Kriteria Aktif:{' '}
                              <span className={inspectedConfig.bobot_valid ? 'text-success' : 'text-danger'}>
                                {Number(inspectedConfig.total_bobot_aktif || 0).toFixed(2)}% / 100.00%
                              </span>
                            </div>
                            <span
                              className={`badge-theme ${
                                inspectedConfig.bobot_valid ? 'badge-green' : 'badge-danger'
                              }`}
                            >
                              {inspectedConfig.bobot_valid ? 'Total Bobot Valid (100%)' : 'Bobot Belum 100%'}
                            </span>
                          </div>
                        </div>

                        <div className="theme-table-wrapper mb-4">
                          <table className="theme-table">
                            <thead>
                              <tr>
                                <th>Urutan</th>
                                <th>Kode & Nama Kriteria</th>
                                <th>Jenis (Benefit / Cost)</th>
                                <th>Sumber Nilai Kriteria</th>
                                <th className="text-center">Skala</th>
                                <th className="text-end">Bobot (%)</th>
                                <th className="text-center">Status</th>
                              </tr>
                            </thead>
                            <tbody>
                              {(inspectedConfig.kriteria || []).map((k) => (
                                <tr key={k.id_kriteria}>
                                  <td>{k.urutan}</td>
                                  <td>
                                    <div className="fw-bold text-dark">
                                      {k.kode_kriteria} — {k.nama_kriteria}
                                    </div>
                                    {k.panduan_penilaian && (
                                      <div className="small text-muted">{k.panduan_penilaian}</div>
                                    )}
                                  </td>
                                  <td>
                                    <span
                                      className={`badge-theme ${
                                        k.jenis_kriteria === 'cost' ? 'badge-orange' : 'badge-green'
                                      }`}
                                    >
                                      {k.jenis_kriteria === 'cost'
                                        ? 'Cost (Lebih kecil lebih baik)'
                                        : 'Benefit (Lebih besar lebih baik)'}
                                    </span>
                                  </td>
                                  <td>
                                    {k.sumber_nilai === 'pemetaan_skor_anak' ? (
                                      <span className="badge-theme badge-blue">
                                        Otomatis dari Pemetaan Skor Anak
                                      </span>
                                    ) : (
                                      <span className="badge-theme badge-dark-green">
                                        Nilai Alternatif oleh Guru
                                      </span>
                                    )}
                                  </td>
                                  <td className="text-center">
                                    {Number(k.skala_min)} – {Number(k.skala_max)}
                                  </td>
                                  <td className="text-end fw-bold">{Number(k.bobot_persen).toFixed(2)}%</td>
                                  <td className="text-center">
                                    <StatusAktifBadge active={k.is_active} />
                                  </td>
                                </tr>
                              ))}
                            </tbody>
                          </table>
                        </div>

                        {/* ATURAN PEMETAAN SKOR */}
                        <div className="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                          <h6 className="fw-bold text-dark mb-0">
                            <i className="fas fa-project-diagram me-1 text-success" /> Aturan Pemetaan Skor Anak (1–100)
                            ke Skala Kesesuaian (1–5)
                          </h6>
                          <div className="d-flex flex-wrap gap-2">
                            <select
                              className="form-select-theme"
                              style={{ width: '185px' }}
                              value={filterPemetaanAspek}
                              onChange={(e) => setFilterPemetaanAspek(e.target.value)}
                            >
                              <option value="">Semua Aspek</option>
                              {aspekList.map((a) => (
                                <option key={a.id_aspek} value={a.id_aspek}>
                                  {a.nama_aspek}
                                </option>
                              ))}
                            </select>
                            <select
                              className="form-select-theme"
                              style={{ width: '155px' }}
                              value={filterPemetaanTingkat}
                              onChange={(e) => setFilterPemetaanTingkat(e.target.value)}
                            >
                              <option value="">Semua Kesulitan</option>
                              <option value="mudah">Mudah</option>
                              <option value="sedang">Sedang</option>
                              <option value="sulit">Sulit</option>
                            </select>
                          </div>
                        </div>

                        {filteredPemetaan.length === 0 ? (
                          <EmptyState
                            icon="fa-project-diagram"
                            title="Belum ada aturan pemetaan skor pada filter ini"
                            desc="Aturan pemetaan skor akan tampil sesuai konfigurasi versi yang dipilih."
                          />
                        ) : (
                          <div className="theme-table-wrapper">
                            <table className="theme-table">
                              <thead>
                                <tr>
                                  <th>Aspek Perkembangan</th>
                                  <th>Tingkat Kesulitan</th>
                                  <th className="text-center">Rentang Skor Anak</th>
                                  <th className="text-center">Skala Kesesuaian</th>
                                  <th>Label & Dasar Pedagogis</th>
                                  <th className="text-center">Status</th>
                                </tr>
                              </thead>
                              <tbody>
                                {filteredPemetaan.map((pm) => (
                                  <tr key={pm.id_pemetaan}>
                                    <td className="fw-bold text-dark">{pm.nama_aspek}</td>
                                    <td>
                                      <KesulitanBadge tingkat={pm.tingkat_kesulitan} />
                                    </td>
                                    <td className="text-center fw-bold">
                                      {pm.skor_min} – {pm.skor_max}
                                    </td>
                                    <td className="text-center">
                                      <span className="badge-theme badge-green">
                                        {Number(pm.nilai_kesesuaian)}
                                      </span>
                                    </td>
                                    <td>
                                      <div className="fw-semibold text-dark">{pm.label_kategori}</div>
                                      {pm.dasar_pedagogis && (
                                        <div className="small text-muted">{pm.dasar_pedagogis}</div>
                                      )}
                                    </td>
                                    <td className="text-center">
                                      <StatusAktifBadge active={pm.is_active} />
                                    </td>
                                  </tr>
                                ))}
                              </tbody>
                            </table>
                          </div>
                        )}
                      </>
                    )}
                  </div>
                </div>
              )}
            </div>
          )}

          {/* ======================== TAB C: MONITORING ALTERNATIF KEGIATAN ======================== */}
          {activeTab === 'alternatif' && (
            <div className="d-flex flex-column gap-4">
              <div className="theme-card">
                <div className="theme-card-header">
                  <h3 className="theme-card-title">
                    <i className="fas fa-cubes" />
                    <span>Monitoring Alternatif Kegiatan Pembelajaran & Penilaian Kriteria SAW</span>
                  </h3>
                  <div className="d-flex flex-wrap gap-2">
                    <button
                      type="button"
                      className={
                        altSubView === 'matrix'
                          ? 'btn-theme btn-theme-dark-green btn-sm-action'
                          : 'btn-theme btn-theme-outline btn-sm-action'
                      }
                      onClick={() => setAltSubView('matrix')}
                    >
                      <i className="fas fa-table" /> Matriks Nilai Kriteria ({alternatifMatrix.length})
                    </button>
                    <button
                      type="button"
                      className={
                        altSubView === 'semester'
                          ? 'btn-theme btn-theme-dark-green btn-sm-action'
                          : 'btn-theme btn-theme-outline btn-sm-action'
                      }
                      onClick={() => setAltSubView('semester')}
                    >
                      <i className="fas fa-calendar-check" /> Penugasan Semester ({semesterKegiatan.length})
                    </button>
                  </div>
                </div>
                <div className="theme-card-body">
                  {altSubView === 'matrix' ? (
                    <>
                      <div className="row g-2 mb-3 align-items-center">
                        <div className="col-md-4">
                          <select
                            className="form-select-theme"
                            value={filterAltAspek}
                            onChange={(e) => setFilterAltAspek(e.target.value)}
                          >
                            <option value="">Semua 7 Aspek Perkembangan</option>
                            {aspekList.map((a) => (
                              <option key={a.id_aspek} value={a.id_aspek}>
                                {a.nama_aspek}
                              </option>
                            ))}
                          </select>
                        </div>
                        <div className="col-md-4">
                          <select
                            className="form-select-theme"
                            value={filterAltKelengkapan}
                            onChange={(e) => setFilterAltKelengkapan(e.target.value)}
                          >
                            <option value="">Semua Status Kelengkapan</option>
                            <option value="lengkap">Nilai Kriteria Lengkap</option>
                            <option value="belum_lengkap">Nilai Belum Lengkap</option>
                          </select>
                        </div>
                        <div className="col-md-4 d-flex justify-content-md-end gap-2">
                          <span className="badge-theme badge-green">
                            Lengkap: {alternatifMatrix.filter((r) => Boolean(r.lengkap)).length}
                          </span>
                          <span className="badge-theme badge-orange">
                            Belum Lengkap: {alternatifMatrix.filter((r) => !r.lengkap).length}
                          </span>
                        </div>
                      </div>

                      {loadingScoped ? (
                        <LoadingState label="Memuat matriks alternatif kegiatan..." />
                      ) : filteredAltMatrix.length === 0 ? (
                        <EmptyState
                          icon="fa-cubes"
                          title="Belum ada alternatif kegiatan pada filter ini"
                          desc="Pastikan Guru sudah menugaskan kegiatan Modul 4 ke semester yang dipilih."
                        />
                      ) : (
                        <div className="d-flex flex-column gap-3">
                          {filteredAltMatrix.map((row) => (
                            <div
                              key={`${row.id_kegiatan}-${row.id_aspek}`}
                              className="p-3 rounded-3 border"
                              style={{
                                background: row.lengkap ? '#ffffff' : '#fffbeb',
                                borderColor: row.lengkap ? '#e2e8f0' : '#f59e0b',
                              }}
                            >
                              <div className="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2 pb-2 border-bottom">
                                <div>
                                  <div className="d-flex flex-wrap align-items-center gap-2">
                                    <span className="fw-bold text-dark fs-6">{row.nama_kegiatan}</span>
                                    <KesulitanBadge tingkat={row.tingkat_kesulitan} />
                                    <span className="badge-theme badge-blue">{row.nama_aspek}</span>
                                  </div>
                                  <div className="small text-muted mt-1">
                                    <strong>Indikator Terkait:</strong>{' '}
                                    {(row.indikator_terkait || []).length > 0
                                      ? row.indikator_terkait.map((ind) => ind.nama_indikator).join('; ')
                                      : 'Belum ditautkan indikator spesifik pada Modul 4.'}
                                  </div>
                                </div>
                                <div>
                                  {row.lengkap ? (
                                    <span className="badge-theme badge-green">
                                      <i className="fas fa-check-circle" /> Nilai Lengkap
                                    </span>
                                  ) : (
                                    <span className="badge-theme badge-orange">
                                      <i className="fas fa-exclamation-triangle" /> Kurang:{' '}
                                      {(row.kriteria_kurang || []).join(', ')}
                                    </span>
                                  )}
                                </div>
                              </div>

                              <div className="row g-2">
                                {(row.nilai_kriteria || []).map((nk) => (
                                  <div className="col-md-4" key={nk.id_kriteria}>
                                    <div className="p-2 rounded border bg-light h-100">
                                      <div className="small text-muted fw-semibold">
                                        {nk.kode_kriteria} — {nk.nama_kriteria} ({nk.jenis_kriteria})
                                      </div>
                                      <div className="fw-bold text-dark mt-1">
                                        {nk.nilai !== null && nk.nilai !== undefined
                                          ? `${Number(nk.nilai)} / ${Number(nk.skala_max)}`
                                          : 'Belum dinilai Guru'}
                                      </div>
                                      {nk.catatan_penilaian && (
                                        <div className="small text-muted mt-1">{nk.catatan_penilaian}</div>
                                      )}
                                    </div>
                                  </div>
                                ))}
                              </div>
                            </div>
                          ))}
                        </div>
                      )}
                    </>
                  ) : loadingScoped ? (
                    <LoadingState label="Memuat daftar penugasan kegiatan semester..." />
                  ) : semesterKegiatan.length === 0 ? (
                    <EmptyState
                      icon="fa-calendar-times"
                      title="Belum ada kegiatan yang ditugaskan pada semester terpilih"
                      desc="Guru menugaskan kegiatan dari katalog Modul 4 ke semester aktif melalui halaman Rekomendasi SPK Guru."
                    />
                  ) : (
                    <div className="theme-table-wrapper">
                      <table className="theme-table">
                        <thead>
                          <tr>
                            <th>Nama Kegiatan Pembelajaran</th>
                            <th>Tingkat Kesulitan</th>
                            <th>Catatan Penggunaan Semester</th>
                            <th className="text-center">Status di Semester</th>
                          </tr>
                        </thead>
                        <tbody>
                          {semesterKegiatan.map((k) => (
                            <tr key={k.id_relasi || k.id_kegiatan}>
                              <td className="fw-bold text-dark">{k.nama_kegiatan}</td>
                              <td>
                                <KesulitanBadge tingkat={k.tingkat_kesulitan} />
                              </td>
                              <td className="small text-muted">{k.catatan_semester || '-'}</td>
                              <td className="text-center">
                                {Number(k.aktif_semester) === 1 ? (
                                  <span className="badge-theme badge-green">Aktif di Semester</span>
                                ) : (
                                  <span className="badge-theme badge-danger">Nonaktif Sementara</span>
                                )}
                              </td>
                            </tr>
                          ))}
                        </tbody>
                      </table>
                    </div>
                  )}
                </div>
              </div>
            </div>
          )}

          {/* ======================== TAB D: MONITORING RIWAYAT PERHITUNGAN ======================== */}
          {activeTab === 'riwayat' && (
            <div className="theme-card">
              <div className="theme-card-header">
                <h3 className="theme-card-title">
                  <i className="fas fa-history" />
                  <span>Monitoring Riwayat Perhitungan Rekomendasi SAW ({filteredRiwayatRows.length})</span>
                </h3>
                <span className="badge-theme badge-dark-green">
                  <i className="fas fa-lock" /> Arsip Read-Only
                </span>
              </div>
              <div className="theme-card-body">
                {/* FILTER RIWAYAT */}
                <div className="row g-2 mb-3 align-items-end">
                  <div className="col-md-3">
                    <label className="form-label small fw-semibold text-muted mb-1">Semester</label>
                    <select
                      className="form-select-theme"
                      value={filterRiwayatPeriode}
                      onChange={(e) => setFilterRiwayatPeriode(e.target.value)}
                    >
                      <option value="">Semua Semester</option>
                      {periodeList.map((p) => (
                        <option key={p.id_periode} value={p.id_periode}>
                          {p.nama_periode} ({p.semester})
                        </option>
                      ))}
                    </select>
                  </div>
                  <div className="col-md-2">
                    <label className="form-label small fw-semibold text-muted mb-1">Kelas</label>
                    <select
                      className="form-select-theme"
                      value={filterRiwayatKelas}
                      onChange={(e) => setFilterRiwayatKelas(e.target.value)}
                    >
                      <option value="">Semua Kelas</option>
                      {kelasList.map((kl) => (
                        <option key={kl.id_kelas} value={kl.id_kelas}>
                          {kl.nama_kelas}
                        </option>
                      ))}
                    </select>
                  </div>
                  <div className="col-md-2">
                    <label className="form-label small fw-semibold text-muted mb-1">Status</label>
                    <select
                      className="form-select-theme"
                      value={filterRiwayatStatus}
                      onChange={(e) => setFilterRiwayatStatus(e.target.value)}
                    >
                      <option value="">Semua Status</option>
                      <option value="selesai">Selesai (Tersedia)</option>
                      <option value="sebagian">Sebagian / Seri</option>
                      <option value="terkendala">Terkendala</option>
                    </select>
                  </div>
                  <div className="col-md-3">
                    <label className="form-label small fw-semibold text-muted mb-1">Cari Anak / Guru / Kode</label>
                    <input
                      type="text"
                      className="form-control-theme"
                      placeholder="Ketik nama anak, guru, kode..."
                      value={filterRiwayatQ}
                      onChange={(e) => setFilterRiwayatQ(e.target.value)}
                    />
                  </div>
                  <div className="col-md-2">
                    <div className="form-check mt-2">
                      <input
                        id="adminOnlyLatestCheck"
                        type="checkbox"
                        className="form-check-input"
                        checked={filterRiwayatOnlyLatest}
                        onChange={(e) => setFilterRiwayatOnlyLatest(e.target.checked)}
                      />
                      <label htmlFor="adminOnlyLatestCheck" className="form-check-label small fw-semibold">
                        Hanya Terbaru
                      </label>
                    </div>
                  </div>
                </div>

                {loadingRiwayat ? (
                  <LoadingState label="Memuat riwayat perhitungan SAW..." />
                ) : filteredRiwayatRows.length === 0 ? (
                  <EmptyState
                    icon="fa-history"
                    title="Belum ada riwayat perhitungan SAW pada filter ini"
                    desc="Riwayat snapshot perhitungan oleh Guru akan ditampilkan di sini."
                  />
                ) : (
                  <div className="theme-table-wrapper">
                    <table className="theme-table">
                      <thead>
                        <tr>
                          <th>Waktu & Kode Hitung</th>
                          <th>Semester & Tanggal Nilai</th>
                          <th>Kelas & Anak</th>
                          <th>Guru Penilai</th>
                          <th>Konfigurasi SAW</th>
                          <th>Status</th>
                          <th className="text-center">Aspek Terekomendasi</th>
                          <th className="text-end">Aksi</th>
                        </tr>
                      </thead>
                      <tbody>
                        {filteredRiwayatRows.map((row) => {
                          const sum = row.ringkasan_aspek || {};
                          const jmlRek = Number(sum.direkomendasikan || 0);
                          const jmlSeri = Number(sum.seri_perlu_konfirmasi || 0);
                          const jmlBelum = Number(sum.belum_tersedia || 0);
                          return (
                            <tr key={row.id_perhitungan}>
                              <td>
                                <div className="fw-bold text-dark">{row.kode_perhitungan}</div>
                                <div className="small text-muted">{formatWaktuId(row.dihitung_pada)}</div>
                                <div className="small text-muted">
                                  <PemicuLabel pemicu={row.pemicu} />
                                </div>
                                {Number(row.is_latest) === 1 && (
                                  <span className="badge-theme badge-green mt-1">Terbaru</span>
                                )}
                              </td>
                              <td>
                                <div className="fw-semibold text-dark">{row.nama_periode_snapshot}</div>
                                <div className="small text-muted text-capitalize">{row.semester_snapshot}</div>
                                <div className="small text-muted">
                                  Nilai: {formatTanggalId(row.tanggal_nilai)} (v{row.versi_penilaian || 1})
                                </div>
                              </td>
                              <td>
                                <div className="fw-bold text-dark">{row.nama_anak_snapshot}</div>
                                <div className="small text-muted">{row.nama_kelas_snapshot || 'Tanpa Kelas'}</div>
                              </td>
                              <td className="small fw-semibold text-dark">{row.nama_guru_snapshot || '-'}</td>
                              <td>
                                <div className="fw-semibold">{row.kode_versi_konfigurasi || '-'}</div>
                                {row.nama_konfigurasi_snapshot && (
                                  <div className="small text-muted">{row.nama_konfigurasi_snapshot}</div>
                                )}
                              </td>
                              <td>
                                <StatusPerhitunganBadge status={row.status_perhitungan} />
                              </td>
                              <td className="text-center">
                                <div className="d-flex flex-wrap justify-content-center gap-1">
                                  <span className="badge-theme badge-green">{jmlRek} / 7</span>
                                  {jmlSeri > 0 && (
                                    <span className="badge-theme badge-orange">{jmlSeri} Seri</span>
                                  )}
                                  {jmlBelum > 0 && (
                                    <span className="badge-theme badge-danger">{jmlBelum} Belum</span>
                                  )}
                                </div>
                              </td>
                              <td className="text-end">
                                <button
                                  type="button"
                                  className="btn-theme btn-theme-outline btn-sm-action"
                                  disabled={loadingDetailSaw}
                                  onClick={() => handleOpenDetailSaw(row.id_perhitungan)}
                                >
                                  <i className="fas fa-eye" /> Lihat Detail
                                </button>
                              </td>
                            </tr>
                          );
                        })}
                      </tbody>
                    </table>
                  </div>
                )}
              </div>
            </div>
          )}
        </>
      )}

      {/* MODAL DETAIL PERHITUNGAN SAW (READ-ONLY) */}
      {detailSaw && (
        <SpkDetailSawModal perhitungan={detailSaw} onClose={() => setDetailSaw(null)} />
      )}
    </Layout>
  );
}
