import React, { useEffect, useState, useCallback, useMemo } from 'react';
import { useParams, useSearchParams } from 'react-router-dom';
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
  formatAngkaSaw,
  StatusPerhitunganBadge,
  StatusAspekBadge,
} from '../../components/modul5/SpkStatusBadges';

const FALLBACK_SEVEN_ASPEK = [
  { id_aspek: 1, kode_aspek: 'KOG', nama_aspek: 'Kognitif' },
  { id_aspek: 2, kode_aspek: 'MOT_HALUS', nama_aspek: 'Motorik Halus' },
  { id_aspek: 3, kode_aspek: 'MOT_KASAR', nama_aspek: 'Motorik Kasar' },
  { id_aspek: 4, kode_aspek: 'BAHASA', nama_aspek: 'Bahasa' },
  { id_aspek: 5, kode_aspek: 'SOSEM', nama_aspek: 'Sosial-Emosional' },
  { id_aspek: 6, kode_aspek: 'SENI', nama_aspek: 'Seni' },
  { id_aspek: 7, kode_aspek: 'AGAMA_MORAL', nama_aspek: 'Keagamaan dan Moral' },
];

export default function OrangtuaRekomendasi() {
  const { tab } = useParams();
  const [searchParams, setSearchParams] = useSearchParams();
  const initialTabKey = tab || searchParams.get('tab');
  const [activeTab, setActiveTabState] = useState(
    initialTabKey === 'riwayat' ? 'riwayat' : 'rekomendasi'
  );

  const setActiveTab = (nextTab) => {
    setActiveTabState(nextTab);
    setSearchParams(nextTab === 'riwayat' ? { tab: 'riwayat' } : {}, { replace: true });
  };

  const [loading, setLoading] = useState(true);
  const [message, setMessage] = useState(null);

  const [anak, setAnak] = useState(null);
  const [aspekList, setAspekList] = useState([]);
  const [periodeList, setPeriodeList] = useState([]);
  const [selectedPeriode, setSelectedPeriode] = useState('');

  // Modul 3 & Modul 4 read-only assessment / reference summaries
  const [ringkasanPenilaian, setRingkasanPenilaian] = useState(null);
  const [referensiKegiatan, setReferensiKegiatan] = useState([]);

  // Modul 5 SPK SAW read-only states
  const [hasilSpk, setHasilSpk] = useState(null);
  const [rekomendasiList, setRekomendasiList] = useState([]);
  const [riwayatList, setRiwayatList] = useState([]);
  const [loadingRiwayat, setLoadingRiwayat] = useState(false);

  // Filters for home stimulation catalog
  const [filterAspek, setFilterAspek] = useState('');
  const [filterTingkat, setFilterTingkat] = useState('');

  // Modals (strictly read-only & privacy-safe)
  const [panduanModal, setPanduanModal] = useState(null);
  const [sawDetailModal, setSawDetailModal] = useState(null);
  const [snapshotModal, setSnapshotModal] = useState(null);
  const [loadingModal, setLoadingModal] = useState(false);

  // Comparison of 2 snapshots for the same connected child
  const [compareOldId, setCompareOldId] = useState('');
  const [compareNewId, setCompareNewId] = useState('');
  const [compareLoading, setCompareLoading] = useState(false);
  const [compareError, setCompareError] = useState('');
  const [compareResult, setCompareResult] = useState(null);

  const loadData = useCallback(async () => {
    setLoading(true);
    setMessage(null);
    try {
      const params = selectedPeriode ? { id_periode: selectedPeriode } : {};
      const [resMod5, resMod4, resRing, resRiw] = await Promise.all([
        api.get('/orangtua/modul5/rekomendasi', params),
        api
          .get('/orangtua/modul4/rekomendasi', params)
          .catch(() => ({ ringkasan_penilaian_anak: null, referensi_kegiatan_aktif: [] })),
        api
          .get('/orangtua/modul3/ringkasan')
          .catch(() => ({ aspek_list: [], periode_list: [] })),
        api
          .get('/orangtua/modul5/riwayat', params)
          .catch(() => ({ riwayat: [] })),
      ]);

      setAnak(resMod5.anak || resMod4.anak || null);
      setHasilSpk(resMod5.hasil_spk || null);
      setRekomendasiList(resMod5.rekomendasi || []);
      setRiwayatList(resRiw.riwayat || []);

      setRingkasanPenilaian(resMod4.ringkasan_penilaian_anak || null);
      setReferensiKegiatan(resMod4.referensi_kegiatan_aktif || []);

      const mergedPeriode =
        (resMod5.periode_list && resMod5.periode_list.length > 0
          ? resMod5.periode_list
          : resRing.periode_list) || [];
      setPeriodeList(mergedPeriode);

      const loadedAspek =
        resRing.aspek_list && resRing.aspek_list.length > 0
          ? resRing.aspek_list
          : FALLBACK_SEVEN_ASPEK;
      setAspekList(loadedAspek);
    } catch (err) {
      setMessage({
        type: 'error',
        text: err.message || 'Gagal memuat rekomendasi kegiatan pembelajaran ananda.',
      });
    } finally {
      setLoading(false);
    }
  }, [selectedPeriode]);

  useEffect(() => {
    loadData();
  }, [loadData]);

  // Reload riwayat specifically if needed
  const loadRiwayat = useCallback(async () => {
    setLoadingRiwayat(true);
    try {
      const res = await api.get('/orangtua/modul5/riwayat', {
        id_periode: selectedPeriode || undefined,
      });
      setRiwayatList(res.riwayat || []);
    } catch (err) {
      setMessage({
        type: 'error',
        text: err.message || 'Gagal memuat riwayat rekomendasi anak.',
      });
    } finally {
      setLoadingRiwayat(false);
    }
  }, [selectedPeriode]);

  // Auto-select two most recent snapshots for comparison if available
  const sortedChronologicalRiwayat = useMemo(() => {
    return [...riwayatList].sort(
      (a, b) => new Date(a.dihitung_pada || 0) - new Date(b.dihitung_pada || 0)
    );
  }, [riwayatList]);

  useEffect(() => {
    if (sortedChronologicalRiwayat.length >= 2) {
      setCompareOldId(
        String(sortedChronologicalRiwayat[sortedChronologicalRiwayat.length - 2].id_perhitungan)
      );
      setCompareNewId(
        String(sortedChronologicalRiwayat[sortedChronologicalRiwayat.length - 1].id_perhitungan)
      );
    } else {
      setCompareOldId('');
      setCompareNewId('');
      setCompareResult(null);
    }
  }, [sortedChronologicalRiwayat]);

  const handleOpenPanduanFromCatalog = async (idKegiatan) => {
    setLoadingModal(true);
    try {
      const res = await api.get(`/orangtua/modul4/kegiatan/${idKegiatan}`);
      setPanduanModal(res.kegiatan || null);
    } catch (err) {
      setMessage({
        type: 'error',
        text: err.message || 'Gagal membuka panduan kegiatan pembelajaran.',
      });
    } finally {
      setLoadingModal(false);
    }
  };

  const handleOpenPanduanFromSpkItem = (aspekItem) => {
    setPanduanModal({
      nama_kegiatan: aspekItem.nama_kegiatan,
      tingkat_kesulitan: aspekItem.tingkat_kesulitan,
      deskripsi_kegiatan: aspekItem.deskripsi_kegiatan,
      tujuan_pembelajaran: aspekItem.tujuan_pembelajaran,
      alat_bahan: aspekItem.alat_bahan,
      langkah_pelaksanaan: aspekItem.langkah_pelaksanaan,
      hasil_diharapkan: aspekItem.hasil_diharapkan,
      aspek: [{ id_aspek: aspekItem.id_aspek, nama_aspek: aspekItem.nama_aspek }],
      alasan_rekomendasi: aspekItem.alasan_rekomendasi,
    });
  };

  const handleOpenSnapshotDetail = async (idPerhitungan) => {
    setLoadingModal(true);
    try {
      const res = await api.get(`/orangtua/modul5/perhitungan/${idPerhitungan}`);
      setSnapshotModal(res.hasil_spk || null);
    } catch (err) {
      setMessage({
        type: 'error',
        text: err.message || 'Gagal memuat detail riwayat rekomendasi anak.',
      });
    } finally {
      setLoadingModal(false);
    }
  };

  const handleCompareSnapshots = async () => {
    if (!compareOldId || !compareNewId || compareOldId === compareNewId) {
      setCompareError('Pilih dua tanggal riwayat yang berbeda untuk melihat perubahannya.');
      return;
    }
    setCompareLoading(true);
    setCompareError('');
    try {
      const [resOld, resNew] = await Promise.all([
        api.get(`/orangtua/modul5/perhitungan/${compareOldId}`),
        api.get(`/orangtua/modul5/perhitungan/${compareNewId}`),
      ]);
      setCompareResult({
        oldRun: resOld.hasil_spk || null,
        newRun: resNew.hasil_spk || null,
      });
    } catch (err) {
      setCompareError(err.message || 'Gagal membandingkan riwayat rekomendasi.');
    } finally {
      setCompareLoading(false);
    }
  };

  // Merge all 7 developmental aspects with SAW recommendation items and Modul 3 assessment scores
  const sevenAspectCards = useMemo(() => {
    const aspekBase = aspekList.length > 0 ? aspekList : FALLBACK_SEVEN_ASPEK;
    const scoreMap = new Map();
    (ringkasanPenilaian?.detail_aspek || []).forEach((d) => {
      scoreMap.set(Number(d.id_aspek), d);
    });

    const spkMap = new Map();
    rekomendasiList.forEach((r) => {
      spkMap.set(Number(r.id_aspek), r);
    });

    return aspekBase.map((a) => {
      const idAspek = Number(a.id_aspek);
      const spkItem = spkMap.get(idAspek) || null;
      const skorItem = scoreMap.get(idAspek) || null;
      const skor =
        spkItem?.skor_perkembangan_anak !== undefined && spkItem?.skor_perkembangan_anak !== null
          ? Number(spkItem.skor_perkembangan_anak)
          : skorItem?.nilai !== undefined && skorItem?.nilai !== null
            ? Number(skorItem.nilai)
            : null;

      return {
        id_aspek: idAspek,
        kode_aspek: spkItem?.kode_aspek || a.kode_aspek || '',
        nama_aspek: spkItem?.nama_aspek || a.nama_aspek || '',
        skor,
        status_aspek: spkItem?.status_aspek || 'belum_tersedia',
        spkItem,
      };
    });
  }, [aspekList, ringkasanPenilaian, rekomendasiList]);

  const dashboardSummary = useMemo(() => {
    const assessedCount = sevenAspectCards.filter((a) => a.skor !== null).length;
    const lengkap7Aspek = assessedCount >= 7;
    const recommendedCount = rekomendasiList.filter(
      (r) => r.status_aspek === 'direkomendasikan'
    ).length;
    const seriCount = rekomendasiList.filter(
      (r) => r.status_aspek === 'seri_perlu_konfirmasi'
    ).length;
    const belumCount = 7 - recommendedCount - seriCount;

    const semesterText = hasilSpk?.nama_periode
      ? `${hasilSpk.nama_periode} (${hasilSpk.semester})`
      : ringkasanPenilaian?.nama_periode || 'Periode Aktif';

    const latestDate = hasilSpk?.tanggal_penilaian || ringkasanPenilaian?.tanggal_nilai || null;

    return {
      assessedCount,
      lengkap7Aspek,
      recommendedCount,
      seriCount,
      belumCount: Math.max(0, belumCount),
      semesterText,
      latestDate,
    };
  }, [sevenAspectCards, rekomendasiList, hasilSpk, ringkasanPenilaian]);

  const filteredKegiatan = useMemo(() => {
    return referensiKegiatan.filter((k) => {
      if (filterTingkat && k.tingkat_kesulitan !== filterTingkat) return false;
      if (filterAspek) {
        const match = (k.aspek || []).some((a) => String(a.id_aspek) === String(filterAspek));
        if (!match) return false;
      }
      return true;
    });
  }, [referensiKegiatan, filterTingkat, filterAspek]);

  const comparisonRows = useMemo(() => {
    if (!compareResult?.oldRun || !compareResult?.newRun) return [];
    const oldMap = new Map();
    const newMap = new Map();
    (compareResult.oldRun.rekomendasi_per_aspek || []).forEach((x) =>
      oldMap.set(Number(x.id_aspek), x)
    );
    (compareResult.newRun.rekomendasi_per_aspek || []).forEach((x) =>
      newMap.set(Number(x.id_aspek), x)
    );

    const base = aspekList.length > 0 ? aspekList : FALLBACK_SEVEN_ASPEK;
    return base.map((a) => {
      const id = Number(a.id_aspek);
      const o = oldMap.get(id) || null;
      const n = newMap.get(id) || null;
      const oScore = o ? Number(o.skor_perkembangan_anak) : null;
      const nScore = n ? Number(n.skor_perkembangan_anak) : null;
      const delta = oScore !== null && nScore !== null ? nScore - oScore : null;
      return {
        id_aspek: id,
        nama_aspek: a.nama_aspek,
        oldItem: o,
        newItem: n,
        oScore,
        nScore,
        delta,
      };
    });
  }, [compareResult, aspekList]);

  return (
    <Layout title="Rekomendasi Kegiatan Anak">
      {/* HEADER HALAMAN */}
      <div className="page-header-card">
        <div>
          <h1 className="page-header-title">
            <i className="fas fa-puzzle-piece" />
            <span>Rekomendasi Kegiatan Pembelajaran Anak</span>
          </h1>
          <p className="page-header-desc">
            Panduan kegiatan stimulasi belajar sesuai perkembangan ananda{' '}
            <strong className="text-dark">{anak?.nama_anak || ''}</strong>
            {anak?.nama_kelas ? ` (${anak.nama_kelas})` : ''} pada TKA PAUDQU Nurul Yaqin.
          </p>
        </div>

        <div className="d-flex flex-wrap gap-2 align-items-center">
          <span className="badge-theme badge-green">
            <i className="fas fa-user-shield" /> Khusus Anak Sendiri
          </span>
          <select
            className="form-select-theme"
            style={{ minWidth: '235px' }}
            aria-label="Pilih Semester Rekomendasi"
            value={selectedPeriode}
            onChange={(e) => setSelectedPeriode(e.target.value)}
          >
            <option value="">Periode Aktif Otomatis</option>
            {periodeList.map((p) => (
              <option key={p.id_periode} value={p.id_periode}>
                {p.nama_periode} ({p.semester})
              </option>
            ))}
          </select>
        </div>
      </div>

      <AlertMessage message={message} onClose={() => setMessage(null)} />

      {/* TAB NAVIGASI ORANG TUA */}
      <div className="d-flex flex-wrap gap-2 mb-4">
        <button
          type="button"
          className={
            activeTab === 'rekomendasi'
              ? 'btn-theme btn-theme-green'
              : 'btn-theme btn-theme-outline'
          }
          onClick={() => setActiveTab('rekomendasi')}
        >
          <i className="fas fa-star" /> Rekomendasi 7 Aspek & Panduan Rumah
        </button>
        <button
          type="button"
          className={
            activeTab === 'riwayat'
              ? 'btn-theme btn-theme-green'
              : 'btn-theme btn-theme-outline'
          }
          onClick={() => {
            setActiveTab('riwayat');
            loadRiwayat();
          }}
        >
          <i className="fas fa-history" /> Riwayat Rekomendasi Anak ({riwayatList.length})
        </button>
      </div>

      {loading ? (
        <LoadingState label="Memuat rekomendasi pembelajaran ananda..." />
      ) : (
        <>
          {/* ======================== TAB 1: DASHBOARD + 7 ASPEK + PANDUAN RUMAH ======================== */}
          {activeTab === 'rekomendasi' && (
            <>
              {/* A. DASHBOARD REKOMENDASI ANAK */}
              <div className="stats-grid mb-4">
                <div className="stat-card">
                  <div className="stat-icon">
                    <i className="fas fa-child text-primary" />
                  </div>
                  <div className="stat-info flex-grow-1">
                    <h3 className="fs-5">{anak?.nama_anak || '-'}</h3>
                    <p>Kelas: {anak?.nama_kelas || 'Belum tergabung kelas'}</p>
                  </div>
                </div>

                <div className="stat-card dark-green">
                  <div className="stat-icon">
                    <i className="fas fa-calendar-alt" />
                  </div>
                  <div className="stat-info flex-grow-1">
                    <h3 className="fs-6 mb-1">{dashboardSummary.semesterText}</h3>
                    <p>
                      Penilaian terakhir:{' '}
                      {dashboardSummary.latestDate
                        ? formatTanggalId(dashboardSummary.latestDate)
                        : 'Belum dinilai'}
                    </p>
                  </div>
                </div>

                <div className="stat-card orange">
                  <div className="stat-icon">
                    <i className="fas fa-clipboard-check" />
                  </div>
                  <div className="stat-info flex-grow-1">
                    <h3>{dashboardSummary.lengkap7Aspek ? '7 / 7' : `${dashboardSummary.assessedCount} / 7`}</h3>
                    <p>
                      {dashboardSummary.lengkap7Aspek
                        ? 'Penilaian 7 Aspek Lengkap'
                        : `${dashboardSummary.assessedCount} dari 7 Aspek Dinilai`}
                    </p>
                    {hasilSpk && (
                      <div className="mt-2">
                        <StatusPerhitunganBadge status={hasilSpk.status_perhitungan} />
                      </div>
                    )}
                  </div>
                </div>

                <div className="stat-card">
                  <div className="stat-icon">
                    <i className="fas fa-magic text-success" />
                  </div>
                  <div className="stat-info flex-grow-1">
                    <h3>{dashboardSummary.recommendedCount} / 7</h3>
                    <p>Aspek Memiliki Rekomendasi Kegiatan</p>
                  </div>
                </div>
              </div>

              {/* RINGKASAN STATUS PERHITUNGAN & CATATAN PENDAMPINGAN */}
              <div className="theme-card mb-4">
                <div className="theme-card-header">
                  <h3 className="theme-card-title">
                    <i className="fas fa-heart" />
                    <span>Ringkasan Rekomendasi Perkembangan Ananda</span>
                  </h3>
                  {hasilSpk ? (
                    <StatusPerhitunganBadge status={hasilSpk.status_perhitungan} />
                  ) : (
                    <span className="badge-theme badge-orange">
                      <i className="fas fa-clock" /> Menunggu Rekomendasi Guru
                    </span>
                  )}
                </div>
                <div className="theme-card-body">
                  {hasilSpk ? (
                    <div className="d-flex flex-wrap justify-content-between align-items-center gap-3">
                      <div className="small text-muted">
                        Rekomendasi dihitung pada{' '}
                        <strong className="text-dark">{formatWaktuId(hasilSpk.dihitung_pada)}</strong>{' '}
                        berdasarkan penilaian tanggal{' '}
                        <strong className="text-dark">
                          {formatTanggalId(hasilSpk.tanggal_penilaian)}
                        </strong>{' '}
                        (Penilaian ke-{hasilSpk.versi_penilaian || 1}).
                        {hasilSpk.ringkasan_catatan && (
                          <div className="mt-1 text-dark">{hasilSpk.ringkasan_catatan}</div>
                        )}
                      </div>
                      <div className="d-flex flex-wrap gap-2">
                        <span className="badge-theme badge-green">
                          {dashboardSummary.recommendedCount} Tersedia
                        </span>
                        {dashboardSummary.seriCount > 0 && (
                          <span className="badge-theme badge-orange">
                            {dashboardSummary.seriCount} Menunggu Konfirmasi Guru
                          </span>
                        )}
                        {dashboardSummary.belumCount > 0 && (
                          <span className="badge-theme badge-light border">
                            {dashboardSummary.belumCount} Belum Tersedia
                          </span>
                        )}
                      </div>
                    </div>
                  ) : (
                    <div className="alert alert-info mb-0 small">
                      <i className="fas fa-info-circle me-2" />
                      Belum ada hasil perhitungan rekomendasi kegiatan pada periode ini. Setelah Guru
                      melengkapi penilaian 7 aspek dan menghitung rekomendasi SAW, hasilnya akan otomatis
                      tampil di bawah ini.
                    </div>
                  )}
                </div>
              </div>

              {/* B & C. REKOMENDASI TUJUH ASPEK PERKEMBANGAN & PANDUAN KEGIATAN DI RUMAH */}
              <div className="theme-card mb-4">
                <div className="theme-card-header">
                  <div>
                    <h3 className="theme-card-title">
                      <i className="fas fa-layer-group" />
                      <span>Rekomendasi & Panduan Kegiatan pada 7 Aspek Perkembangan</span>
                    </h3>
                    <small className="text-muted">
                      Setiap aspek menampilkan capaian skor ananda, kegiatan terbaik yang direkomendasikan,
                      serta langkah pendampingan yang dapat Orang Tua praktikkan di rumah.
                    </small>
                  </div>
                </div>
                <div className="theme-card-body">
                  <div className="d-flex flex-column gap-4">
                    {sevenAspectCards.map((card, index) => {
                      const spk = card.spkItem;
                      const isConfirmed = card.status_aspek === 'direkomendasikan' && spk;
                      const isWaitingGuru = card.status_aspek === 'seri_perlu_konfirmasi';

                      return (
                        <div
                          key={card.id_aspek}
                          className="p-3 p-md-4 rounded-3 border"
                          style={{
                            background: isConfirmed
                              ? '#ffffff'
                              : isWaitingGuru
                                ? '#fffbeb'
                                : '#f8fafc',
                            borderColor: isConfirmed
                              ? '#bbf7d0'
                              : isWaitingGuru
                                ? '#fde68a'
                                : '#e2e8f0',
                          }}
                        >
                          {/* Header Aspek */}
                          <div className="d-flex flex-wrap justify-content-between align-items-start gap-2 pb-3 mb-3 border-bottom">
                            <div>
                              <div className="d-flex flex-wrap align-items-center gap-2 mb-1">
                                <span className="badge-theme badge-dark-green">Aspek #{index + 1}</span>
                                <h5 className="fw-bold text-dark mb-0">{card.nama_aspek}</h5>
                              </div>
                              <div className="small text-muted">
                                Tanggal penilaian:{' '}
                                <strong>
                                  {dashboardSummary.latestDate
                                    ? formatTanggalId(dashboardSummary.latestDate)
                                    : '-'}
                                </strong>
                              </div>
                            </div>

                            <div className="d-flex flex-column align-items-md-end gap-2" style={{ minWidth: '210px' }}>
                              {isConfirmed ? (
                                <span className="badge-theme badge-green">
                                  <i className="fas fa-check-circle" /> Rekomendasi Tersedia
                                </span>
                              ) : isWaitingGuru ? (
                                <span className="badge-theme badge-orange">
                                  <i className="fas fa-hourglass-half" /> Sedang Dikonfirmasi Guru
                                </span>
                              ) : (
                                <span className="badge-theme badge-light border text-muted">
                                  <i className="fas fa-info-circle" /> Belum Tersedia
                                </span>
                              )}

                              <div className="w-100">
                                <div className="small text-muted mb-1">Skor Perkembangan Ananda:</div>
                                <ScoreBar nilai={card.skor} />
                              </div>
                            </div>
                          </div>

                          {/* Konten Berdasarkan Status */}
                          {isConfirmed ? (
                            <div className="d-flex flex-column gap-3">
                              <div className="p-3 rounded-3" style={{ background: 'var(--green-bg)' }}>
                                <div className="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                                  <div>
                                    <div className="small text-success fw-bold text-uppercase">
                                      Kegiatan Terbaik yang Direkomendasikan
                                    </div>
                                    <h5 className="fw-bold text-dark mb-0 mt-1">{spk.nama_kegiatan}</h5>
                                  </div>
                                  <div className="d-flex flex-wrap gap-2 align-items-center">
                                    {spk.tingkat_kesulitan && (
                                      <KesulitanBadge tingkat={spk.tingkat_kesulitan} />
                                    )}
                                    {spk.nilai_preferensi !== null && spk.nilai_preferensi !== undefined && (
                                      <span className="badge-theme badge-blue">
                                        Skor Kesesuaian: {formatPreferensi(spk.nilai_preferensi)}
                                      </span>
                                    )}
                                  </div>
                                </div>
                                {spk.alasan_rekomendasi && (
                                  <p className="small text-dark mb-0 mt-2">
                                    <i className="fas fa-lightbulb text-warning me-1" />
                                    <strong>Mengapa kegiatan ini sesuai:</strong> {spk.alasan_rekomendasi}
                                  </p>
                                )}
                              </div>

                              {/* PANDUAN KEGIATAN DI RUMAH (LANGSUNG DARI BACKEND) */}
                              <div className="row g-3 small">
                                <div className="col-md-6">
                                  <div className="p-3 rounded-3 border bg-white h-100">
                                    <div className="fw-bold text-dark mb-1">
                                      <i className="fas fa-align-left text-success me-1" /> Deskripsi Kegiatan
                                    </div>
                                    <p className="text-muted mb-2">{spk.deskripsi_kegiatan || '-'}</p>

                                    <div className="fw-bold text-dark mb-1">
                                      <i className="fas fa-bullseye text-success me-1" /> Tujuan Pembelajaran
                                    </div>
                                    <p className="text-muted mb-0">{spk.tujuan_pembelajaran || '-'}</p>
                                  </div>
                                </div>

                                <div className="col-md-6">
                                  <div className="p-3 rounded-3 border bg-white h-100">
                                    <div className="fw-bold text-dark mb-1">
                                      <i className="fas fa-box-open text-success me-1" /> Alat & Bahan di Rumah
                                    </div>
                                    <p className="text-muted mb-2">{spk.alat_bahan || '-'}</p>

                                    <div className="fw-bold text-dark mb-1">
                                      <i className="fas fa-award text-success me-1" /> Hasil yang Diharapkan
                                    </div>
                                    <p className="text-muted mb-0">{spk.hasil_diharapkan || '-'}</p>
                                  </div>
                                </div>

                                <div className="col-12">
                                  <div className="p-3 rounded-3 border bg-white">
                                    <div className="fw-bold text-dark mb-1">
                                      <i className="fas fa-shoe-prints text-success me-1" /> Langkah
                                      Pelaksanaan Pendampingan di Rumah
                                    </div>
                                    <div
                                      className="text-muted"
                                      style={{ whiteSpace: 'pre-line', lineHeight: 1.55 }}
                                    >
                                      {spk.langkah_pelaksanaan || '-'}
                                    </div>
                                  </div>
                                </div>
                              </div>

                              {/* TOMBOL DETAIL PANDUAN & RINGKASAN SAW AMAN */}
                              <div className="d-flex flex-wrap gap-2">
                                <button
                                  type="button"
                                  className="btn-theme btn-theme-green btn-sm-action"
                                  onClick={() => handleOpenPanduanFromSpkItem(spk)}
                                >
                                  <i className="fas fa-book-open" /> Lihat Panduan Lengkap
                                </button>
                                <button
                                  type="button"
                                  className="btn-theme btn-theme-outline btn-sm-action"
                                  onClick={() => setSawDetailModal(spk)}
                                >
                                  <i className="fas fa-calculator" /> Lihat Ringkasan Penentuan SAW
                                </button>
                              </div>
                            </div>
                          ) : isWaitingGuru ? (
                            <div className="alert alert-warning d-flex align-items-start gap-2 mb-0 small">
                              <i className="fas fa-hourglass-half mt-1" />
                              <div>
                                <strong>Sedang Menunggu Konfirmasi Guru:</strong>{' '}
                                {spk?.alasan_rekomendasi ||
                                  'Rekomendasi kegiatan untuk aspek ini sedang dalam tahap konfirmasi oleh Guru.'}
                              </div>
                            </div>
                          ) : (
                            <div className="alert alert-light border d-flex align-items-start gap-2 mb-0 small text-muted">
                              <i className="fas fa-info-circle mt-1 text-secondary" />
                              <div>
                                {spk?.alasan_rekomendasi ||
                                  'Rekomendasi kegiatan untuk aspek ini belum tersedia. Guru akan melengkapi kegiatan pembelajaran yang sesuai.'}
                              </div>
                            </div>
                          )}
                        </div>
                      );
                    })}
                  </div>
                </div>
              </div>

              {/* KATALOG REFERENSI KEGIATAN STIMULASI AKTIF */}
              <div className="theme-card">
                <div className="theme-card-header">
                  <div>
                    <h3 className="theme-card-title">
                      <i className="fas fa-shapes" />
                      <span>Referensi Kegiatan Stimulasi Tambahan di Rumah</span>
                    </h3>
                    <small className="text-muted">
                      Kumpulan kegiatan belajar aktif dari sekolah sebagai ide stimulasi tambahan bersama
                      ananda di rumah.
                    </small>
                  </div>
                  <div className="d-flex flex-wrap gap-2">
                    <select
                      className="form-select-theme"
                      style={{ width: '185px' }}
                      value={filterAspek}
                      onChange={(e) => setFilterAspek(e.target.value)}
                    >
                      <option value="">Semua 7 Aspek</option>
                      {aspekList.map((a) => (
                        <option key={a.id_aspek} value={a.id_aspek}>
                          {a.nama_aspek}
                        </option>
                      ))}
                    </select>
                    <select
                      className="form-select-theme"
                      style={{ width: '150px' }}
                      value={filterTingkat}
                      onChange={(e) => setFilterTingkat(e.target.value)}
                    >
                      <option value="">Semua Tingkat</option>
                      <option value="mudah">Mudah</option>
                      <option value="sedang">Sedang</option>
                      <option value="sulit">Sulit</option>
                    </select>
                  </div>
                </div>
                <div className="theme-card-body">
                  {filteredKegiatan.length === 0 ? (
                    <EmptyState
                      icon="fa-puzzle-piece"
                      title="Belum ada referensi kegiatan aktif"
                      desc="Kegiatan stimulasi tambahan dari Guru akan tampil di sini."
                    />
                  ) : (
                    <div className="row g-3">
                      {filteredKegiatan.map((k) => (
                        <div className="col-md-6" key={k.id_kegiatan}>
                          <div className="p-3 rounded-3 border h-100 d-flex flex-column justify-content-between bg-white">
                            <div>
                              <div className="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <h6 className="fw-bold text-dark mb-0">{k.nama_kegiatan}</h6>
                                <KesulitanBadge tingkat={k.tingkat_kesulitan} />
                              </div>
                              <p className="small text-muted mb-2">
                                {k.deskripsi_kegiatan || k.tujuan_pembelajaran || '-'}
                              </p>
                              <div className="d-flex flex-wrap gap-1 mb-3">
                                {(k.aspek || []).map((a) => (
                                  <span
                                    key={a.id_aspek}
                                    className="badge bg-light text-dark border"
                                  >
                                    {a.nama_aspek}
                                  </span>
                                ))}
                              </div>
                            </div>
                            <button
                              type="button"
                              className="btn-theme btn-theme-outline btn-sm-action align-self-start"
                              disabled={loadingModal}
                              onClick={() => handleOpenPanduanFromCatalog(k.id_kegiatan)}
                            >
                              <i className="fas fa-book-open" /> Lihat Panduan Kegiatan
                            </button>
                          </div>
                        </div>
                      ))}
                    </div>
                  )}
                </div>
              </div>
            </>
          )}

          {/* ======================== TAB 2: D. RIWAYAT REKOMENDASI ANAK ======================== */}
          {activeTab === 'riwayat' && (
            <div className="d-flex flex-column gap-4">
              <div className="theme-card">
                <div className="theme-card-header">
                  <div>
                    <h3 className="theme-card-title">
                      <i className="fas fa-history" />
                      <span>Riwayat Rekomendasi Kegiatan Ananda ({riwayatList.length})</span>
                    </h3>
                    <small className="text-muted">
                      Catatan rekomendasi kegiatan belajar ananda berdasarkan setiap tanggal penilaian yang
                      telah dicatat.
                    </small>
                  </div>
                  <span className="badge-theme badge-green">
                    <i className="fas fa-child" /> {anak?.nama_anak || ''}
                  </span>
                </div>
                <div className="theme-card-body">
                  {loadingRiwayat ? (
                    <LoadingState label="Memuat riwayat rekomendasi ananda..." />
                  ) : riwayatList.length === 0 ? (
                    <EmptyState
                      icon="fa-history"
                      title="Belum ada riwayat rekomendasi"
                      desc="Riwayat rekomendasi kegiatan ananda akan tersimpan di sini setelah Guru menghitung rekomendasi SAW."
                    />
                  ) : (
                    <div className="theme-table-wrapper">
                      <table className="theme-table">
                        <thead>
                          <tr>
                            <th>Semester & Tanggal Penilaian</th>
                            <th>Waktu Dihitung</th>
                            <th>Status Rekomendasi</th>
                            <th className="text-center">Ringkasan 7 Aspek</th>
                            <th className="text-end">Aksi</th>
                          </tr>
                        </thead>
                        <tbody>
                          {riwayatList.map((row) => {
                            const sum = row.ringkasan_aspek || {};
                            const jmlRek = Number(sum.direkomendasikan || 0);
                            const jmlSeri = Number(sum.seri_perlu_konfirmasi || 0);
                            const jmlBelum = Number(sum.belum_tersedia || 0);
                            return (
                              <tr key={row.id_perhitungan}>
                                <td>
                                  <div className="fw-bold text-dark">
                                    {row.nama_periode_snapshot} ({row.semester_snapshot})
                                  </div>
                                  <div className="small text-muted">
                                    Penilaian: {formatTanggalId(row.tanggal_nilai)} (Penilaian ke-
                                    {row.versi_penilaian || 1})
                                  </div>
                                  {Number(row.is_latest) === 1 && (
                                    <span className="badge-theme badge-green mt-1">Terbaru</span>
                                  )}
                                </td>
                                <td className="small text-muted">{formatWaktuId(row.dihitung_pada)}</td>
                                <td>
                                  <StatusPerhitunganBadge status={row.status_perhitungan} />
                                </td>
                                <td className="text-center">
                                  <div className="d-flex flex-wrap justify-content-center gap-1">
                                    <span className="badge-theme badge-green">{jmlRek} Tersedia</span>
                                    {jmlSeri > 0 && (
                                      <span className="badge-theme badge-orange">
                                        {jmlSeri} Menunggu Guru
                                      </span>
                                    )}
                                    {jmlBelum > 0 && (
                                      <span className="badge-theme badge-light border text-muted">
                                        {jmlBelum} Belum Tersedia
                                      </span>
                                    )}
                                  </div>
                                </td>
                                <td className="text-end">
                                  <button
                                    type="button"
                                    className="btn-theme btn-theme-outline btn-sm-action"
                                    disabled={loadingModal}
                                    onClick={() => handleOpenSnapshotDetail(row.id_perhitungan)}
                                  >
                                    <i className="fas fa-eye" /> Lihat Ringkasan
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

              {/* PERBANDINGAN ANTAR TANGGAL PENILAIAN (JIKA >= 2 SNAPSHOT) */}
              <div className="theme-card">
                <div className="theme-card-header">
                  <div>
                    <h3 className="theme-card-title">
                      <i className="fas fa-exchange-alt" />
                      <span>Perbandingan Perkembangan Rekomendasi Anak</span>
                    </h3>
                    <small className="text-muted">
                      Bandingkan perubahan skor dan kegiatan yang direkomendasikan antar dua tanggal penilaian
                      ananda.
                    </small>
                  </div>
                </div>
                <div className="theme-card-body">
                  {sortedChronologicalRiwayat.length < 2 ? (
                    <div className="alert alert-light border small mb-0 text-muted">
                      <i className="fas fa-info-circle me-2" />
                      Perbandingan tersedia apabila sudah terdapat minimal 2 riwayat rekomendasi untuk ananda.
                    </div>
                  ) : (
                    <>
                      <div className="row g-3 align-items-end mb-3">
                        <div className="col-md-4">
                          <label className="form-label small fw-semibold text-muted mb-1">
                            Riwayat Pertama (Pembanding Awal)
                          </label>
                          <select
                            className="form-select-theme"
                            value={compareOldId}
                            onChange={(e) => setCompareOldId(e.target.value)}
                          >
                            {sortedChronologicalRiwayat.map((r) => (
                              <option key={r.id_perhitungan} value={r.id_perhitungan}>
                                {formatTanggalId(r.tanggal_nilai)} (Penilaian ke-{r.versi_penilaian || 1}) —{' '}
                                {r.nama_periode_snapshot}
                              </option>
                            ))}
                          </select>
                        </div>
                        <div className="col-md-4">
                          <label className="form-label small fw-semibold text-muted mb-1">
                            Riwayat Kedua (Terbaru)
                          </label>
                          <select
                            className="form-select-theme"
                            value={compareNewId}
                            onChange={(e) => setCompareNewId(e.target.value)}
                          >
                            {sortedChronologicalRiwayat.map((r) => (
                              <option key={r.id_perhitungan} value={r.id_perhitungan}>
                                {formatTanggalId(r.tanggal_nilai)} (Penilaian ke-{r.versi_penilaian || 1}) —{' '}
                                {r.nama_periode_snapshot}
                              </option>
                            ))}
                          </select>
                        </div>
                        <div className="col-md-4">
                          <button
                            type="button"
                            className="btn-theme btn-theme-green w-100"
                            disabled={compareLoading}
                            onClick={handleCompareSnapshots}
                          >
                            <i className="fas fa-balance-scale" />{' '}
                            {compareLoading ? 'Membandingkan...' : 'Bandingkan 2 Riwayat'}
                          </button>
                        </div>
                      </div>

                      {compareError && (
                        <AlertMessage
                          message={{ type: 'error', text: compareError }}
                          onClose={() => setCompareError('')}
                        />
                      )}

                      {comparisonRows.length > 0 && (
                        <div className="theme-table-wrapper">
                          <table className="theme-table">
                            <thead>
                              <tr>
                                <th>Aspek Perkembangan</th>
                                <th className="text-center">Perubahan Skor</th>
                                <th>Rekomendasi Sebelumnya</th>
                                <th>Rekomendasi Terbaru</th>
                              </tr>
                            </thead>
                            <tbody>
                              {comparisonRows.map((row) => (
                                <tr key={row.id_aspek}>
                                  <td className="fw-bold text-dark">{row.nama_aspek}</td>
                                  <td className="text-center">
                                    {row.oScore !== null && row.nScore !== null ? (
                                      <div>
                                        <span className="fw-semibold">
                                          {row.oScore} &rarr; {row.nScore}
                                        </span>
                                        {row.delta !== 0 && (
                                          <span
                                            className={`badge-theme ms-2 ${
                                              row.delta > 0 ? 'badge-green' : 'badge-orange'
                                            }`}
                                          >
                                            {row.delta > 0 ? `+${row.delta}` : row.delta}
                                          </span>
                                        )}
                                      </div>
                                    ) : (
                                      '-'
                                    )}
                                  </td>
                                  <td className="small">
                                    {row.oldItem?.status_aspek === 'direkomendasikan' ? (
                                      <>
                                        <div className="fw-semibold text-dark">
                                          {row.oldItem.nama_kegiatan}
                                        </div>
                                        <div className="text-muted">
                                          Skor kesesuaian: {formatPreferensi(row.oldItem.nilai_preferensi)}
                                        </div>
                                      </>
                                    ) : (
                                      <StatusAspekBadge status={row.oldItem?.status_aspek} />
                                    )}
                                  </td>
                                  <td className="small">
                                    {row.newItem?.status_aspek === 'direkomendasikan' ? (
                                      <>
                                        <div className="fw-semibold text-success">
                                          {row.newItem.nama_kegiatan}
                                        </div>
                                        <div className="text-muted">
                                          Skor kesesuaian: {formatPreferensi(row.newItem.nilai_preferensi)}
                                        </div>
                                      </>
                                    ) : (
                                      <StatusAspekBadge status={row.newItem?.status_aspek} />
                                    )}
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
            </div>
          )}
        </>
      )}

      {/* ======================== MODAL 1: PANDUAN LENGKAP KEGIATAN DI RUMAH ======================== */}
      {panduanModal && (
        <div className="theme-modal-backdrop" onClick={() => setPanduanModal(null)}>
          <div
            className="theme-modal"
            style={{ maxWidth: '760px', width: '95%' }}
            onClick={(e) => e.stopPropagation()}
          >
            <div className="theme-modal-header">
              <h4>
                <i className="fas fa-book-open" /> Panduan Kegiatan di Rumah: {panduanModal.nama_kegiatan}
              </h4>
              <button
                type="button"
                className="theme-modal-close"
                aria-label="Tutup modal panduan kegiatan"
                onClick={() => setPanduanModal(null)}
              >
                <i className="fas fa-times" />
              </button>
            </div>
            <div className="theme-modal-body" style={{ maxHeight: '75vh', overflowY: 'auto' }}>
              <div className="d-flex flex-wrap gap-2 mb-3">
                {panduanModal.tingkat_kesulitan && (
                  <KesulitanBadge tingkat={panduanModal.tingkat_kesulitan} />
                )}
                {(panduanModal.aspek || []).map((a) => (
                  <span key={a.id_aspek} className="badge-theme badge-green">
                    {a.nama_aspek}
                  </span>
                ))}
              </div>

              {panduanModal.alasan_rekomendasi && (
                <div className="alert alert-success small mb-3">
                  <strong>Mengapa sesuai untuk ananda:</strong> {panduanModal.alasan_rekomendasi}
                </div>
              )}

              <div className="small d-flex flex-column gap-3">
                <div>
                  <strong>Deskripsi Kegiatan:</strong>
                  <div className="text-muted mt-1">{panduanModal.deskripsi_kegiatan || '-'}</div>
                </div>
                <div>
                  <strong>Tujuan Pembelajaran:</strong>
                  <div className="text-muted mt-1">{panduanModal.tujuan_pembelajaran || '-'}</div>
                </div>
                {(panduanModal.indikator || []).length > 0 && (
                  <div>
                    <strong>Indikator Perkembangan yang Dilatih:</strong>
                    <ul className="mb-1 mt-1 ps-3 text-muted">
                      {panduanModal.indikator.map((ind) => (
                        <li key={ind.id_indikator}>{ind.nama_indikator}</li>
                      ))}
                    </ul>
                  </div>
                )}
                <div>
                  <strong>Alat & Bahan yang Disiapkan di Rumah:</strong>
                  <div className="text-muted mt-1">{panduanModal.alat_bahan || '-'}</div>
                </div>
                <div>
                  <strong>Langkah Pelaksanaan:</strong>
                  <div
                    className="mt-1 p-3 rounded bg-light border text-dark"
                    style={{ whiteSpace: 'pre-line', lineHeight: 1.55 }}
                  >
                    {panduanModal.langkah_pelaksanaan || '-'}
                  </div>
                </div>
                <div>
                  <strong>Hasil yang Diharapkan:</strong>
                  <div className="text-muted mt-1">{panduanModal.hasil_diharapkan || '-'}</div>
                </div>
              </div>
            </div>
            <div className="theme-modal-footer">
              <button
                type="button"
                className="btn-theme btn-theme-outline"
                onClick={() => setPanduanModal(null)}
              >
                Tutup
              </button>
            </div>
          </div>
        </div>
      )}

      {/* ======================== MODAL 2: E. DETAIL PERHITUNGAN SAW AMAN & MUDAH DIPAHAMI ======================== */}
      {sawDetailModal && (
        <div className="theme-modal-backdrop" onClick={() => setSawDetailModal(null)}>
          <div
            className="theme-modal"
            style={{ maxWidth: '780px', width: '95%' }}
            onClick={(e) => e.stopPropagation()}
          >
            <div className="theme-modal-header">
              <h4>
                <i className="fas fa-calculator" /> Ringkasan Penentuan Kegiatan —{' '}
                {sawDetailModal.nama_aspek}
              </h4>
              <button
                type="button"
                className="theme-modal-close"
                aria-label="Tutup modal ringkasan SAW"
                onClick={() => setSawDetailModal(null)}
              >
                <i className="fas fa-times" />
              </button>
            </div>
            <div className="theme-modal-body" style={{ maxHeight: '75vh', overflowY: 'auto' }}>
              <div className="p-3 rounded-3 border mb-3" style={{ background: 'var(--green-bg)' }}>
                <div className="d-flex flex-wrap justify-content-between align-items-start gap-2">
                  <div>
                    <div className="small text-success fw-bold">Kegiatan Terpilih untuk Ananda</div>
                    <h5 className="fw-bold text-dark mb-1">{sawDetailModal.nama_kegiatan}</h5>
                    <div className="small text-muted">
                      Skor Perkembangan Aspek Ini:{' '}
                      <strong className="text-dark">
                        {sawDetailModal.skor_perkembangan_anak} / 100
                      </strong>
                    </div>
                  </div>
                  <div className="text-md-end">
                    <div className="small text-muted">Skor Kesesuaian Akhir</div>
                    <div className="fs-4 fw-bold text-success">
                      {formatPreferensi(sawDetailModal.nilai_preferensi)}
                    </div>
                  </div>
                </div>
                {sawDetailModal.alasan_rekomendasi && (
                  <div className="small text-dark mt-2 pt-2 border-top">
                    {sawDetailModal.alasan_rekomendasi}
                  </div>
                )}
              </div>

              <div className="alert alert-light border small text-muted mb-3">
                <i className="fas fa-info-circle text-success me-2" />
                Kegiatan di atas dipilih menggunakan metode{' '}
                <strong>Simple Additive Weighting (SAW)</strong> dengan menghitung kesesuaian
                terhadap capaian perkembangan ananda serta bobot kriteria pendidikannya.
              </div>

              {(sawDetailModal.rincian_perhitungan || []).length > 0 ? (
                <div className="theme-table-wrapper">
                  <table className="theme-table">
                    <thead>
                      <tr>
                        <th>Kriteria Penilaian</th>
                        <th className="text-center">Bobot</th>
                        <th className="text-center">Nilai Awal</th>
                        <th className="text-center">Normalisasi</th>
                        <th className="text-end">Kontribusi Skor</th>
                      </tr>
                    </thead>
                    <tbody>
                      {sawDetailModal.rincian_perhitungan.map((rk, i) => (
                        <tr key={`${rk.nama_kriteria}-${i}`}>
                          <td>
                            <div className="fw-bold text-dark">{rk.nama_kriteria}</div>
                            <div className="small text-muted">
                              {rk.jenis_kriteria === 'cost'
                                ? 'Kriteria efisiensi (nilai lebih ringan lebih sesuai)'
                                : 'Kriteria pendukung (nilai lebih tinggi lebih sesuai)'}
                            </div>
                          </td>
                          <td className="text-center fw-semibold">
                            {Number(rk.bobot_persen || 0).toFixed(0)}%
                          </td>
                          <td className="text-center">{formatAngkaSaw(rk.nilai_awal)}</td>
                          <td className="text-center">{formatAngkaSaw(rk.nilai_normalisasi)}</td>
                          <td className="text-end fw-bold text-success">
                            {formatAngkaSaw(rk.kontribusi_bobot)}
                          </td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                </div>
              ) : (
                <div className="small text-muted">
                  Ringkasan angka bobot terinci belum tercatat untuk riwayat lama ini.
                </div>
              )}
            </div>
            <div className="theme-modal-footer">
              <button
                type="button"
                className="btn-theme btn-theme-outline"
                onClick={() => setSawDetailModal(null)}
              >
                Tutup
              </button>
            </div>
          </div>
        </div>
      )}

      {/* ======================== MODAL 3: RINGKASAN SNAPSHOT RIWAYAT ======================== */}
      {snapshotModal && (
        <div className="theme-modal-backdrop" onClick={() => setSnapshotModal(null)}>
          <div
            className="theme-modal"
            style={{ maxWidth: '820px', width: '95%' }}
            onClick={(e) => e.stopPropagation()}
          >
            <div className="theme-modal-header">
              <h4>
                <i className="fas fa-history" /> Ringkasan Rekomendasi —{' '}
                {formatTanggalId(snapshotModal.tanggal_penilaian)}
              </h4>
              <button
                type="button"
                className="theme-modal-close"
                aria-label="Tutup modal ringkasan riwayat"
                onClick={() => setSnapshotModal(null)}
              >
                <i className="fas fa-times" />
              </button>
            </div>
            <div className="theme-modal-body" style={{ maxHeight: '75vh', overflowY: 'auto' }}>
              <div className="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 pb-2 border-bottom small">
                <div>
                  <strong>Semester:</strong> {snapshotModal.nama_periode} ({snapshotModal.semester})
                  {' • '}
                  <strong>Penilaian ke-{snapshotModal.versi_penilaian || 1}</strong>
                </div>
                <StatusPerhitunganBadge status={snapshotModal.status_perhitungan} />
              </div>

              <div className="d-flex flex-column gap-2">
                {(snapshotModal.rekomendasi_per_aspek || []).map((item) => (
                  <div
                    key={item.id_aspek}
                    className="p-3 rounded-3 border bg-light d-flex flex-wrap justify-content-between align-items-start gap-2"
                  >
                    <div>
                      <div className="fw-bold text-dark">
                        {item.nama_aspek} (Skor Anak: {item.skor_perkembangan_anak})
                      </div>
                      {item.status_aspek === 'direkomendasikan' ? (
                        <>
                          <div className="text-success fw-semibold small mt-1">
                            Kegiatan: {item.nama_kegiatan}
                          </div>
                          {item.alasan_rekomendasi && (
                            <div className="small text-muted">{item.alasan_rekomendasi}</div>
                          )}
                        </>
                      ) : (
                        <div className="small text-muted mt-1">{item.alasan_rekomendasi}</div>
                      )}
                    </div>
                    <div className="d-flex flex-column align-items-end gap-1">
                      <StatusAspekBadge status={item.status_aspek} />
                      {item.status_aspek === 'direkomendasikan' && (
                        <button
                          type="button"
                          className="btn-theme btn-theme-outline btn-sm-action mt-1"
                          onClick={() => setSawDetailModal(item)}
                        >
                          <i className="fas fa-calculator" /> Lihat Penentuan SAW
                        </button>
                      )}
                    </div>
                  </div>
                ))}
              </div>
            </div>
            <div className="theme-modal-footer">
              <button
                type="button"
                className="btn-theme btn-theme-outline"
                onClick={() => setSnapshotModal(null)}
              >
                Tutup
              </button>
            </div>
          </div>
        </div>
      )}
    </Layout>
  );
}
