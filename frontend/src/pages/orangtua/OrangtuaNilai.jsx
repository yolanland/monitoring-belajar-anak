import React, { useEffect, useState, useCallback } from 'react';
import { Link, useSearchParams } from 'react-router-dom';
import Layout from '../../components/Layout';
import api from '../../services/api';
import {
  ScoreBar,
  LoadingState,
  EmptyState,
  formatTanggalId,
  formatWaktuId,
} from '../../components/ModulHelpers';

export default function OrangtuaNilai() {
  const [searchParams, setSearchParams] = useSearchParams();
  const initialTab = searchParams.get('tab') || 'ringkasan';
  const [activeTab, setActiveTab] = useState(initialTab);

  // Data states (Legacy & IQRO / ABACAGA tetap dipertahankan)
  const [summary, setSummary] = useState(null);
  const [nilaiUmum, setNilaiUmum] = useState([]);
  const [nilaiIqro, setNilaiIqro] = useState({ riwayat: [], jilid_terakhir: 'Belum ada' });
  const [nilaiAbacaga, setNilaiAbacaga] = useState({ riwayat: [], jilid_terakhir: 'Belum ada', huruf_per_jilid: {} });

  // Modul 3 states (Penilaian 7 Aspek)
  const [modul3Ringkasan, setModul3Ringkasan] = useState(null);
  const [modul3Penilaian, setModul3Penilaian] = useState([]);
  const [periodeList, setPeriodeList] = useState([]);
  const [filterPeriode, setFilterPeriode] = useState('');
  const [showArsipLama, setShowArsipLama] = useState(false);

  // Modul 3 Modals
  const [detailModal, setDetailModal] = useState(null);
  const [logModal, setLogModal] = useState(null);
  const [modalLoading, setModalLoading] = useState(false);

  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');

  const changeTab = (tab) => {
    setActiveTab(tab);
    setSearchParams({ tab });
  };

  useEffect(() => {
    let mounted = true;
    setLoading(true);

    Promise.all([
      api.get('/orangtua/nilai').catch(() => ({})),
      api.get('/orangtua/nilai-umum').catch(() => ({})),
      api.get('/orangtua/nilai-iqro').catch(() => ({})),
      api.get('/orangtua/nilai-abacaga').catch(() => ({})),
      api.get('/orangtua/modul3/ringkasan').catch(() => ({})),
      api.get('/orangtua/modul3/penilaian').catch(() => ({})),
    ])
      .then(([resSummary, resUmum, resIqro, resAbacaga, resM3Ring, resM3List]) => {
        if (!mounted) return;
        setSummary(resSummary.data || resSummary || null);
        setNilaiUmum(resUmum.riwayat || resUmum.penilaian || resUmum.data?.riwayat || []);
        setNilaiIqro({
          riwayat: resIqro.riwayat || resIqro.penilaian || resIqro.data?.riwayat || [],
          jilid_terakhir: resIqro.jilid_terakhir || resIqro.data?.jilid_terakhir || 'Belum ada',
        });
        setNilaiAbacaga({
          riwayat: resAbacaga.riwayat || resAbacaga.penilaian || resAbacaga.data?.riwayat || [],
          jilid_terakhir: resAbacaga.jilid_terakhir || resAbacaga.data?.jilid_terakhir || 'Belum ada',
          huruf_per_jilid: resAbacaga.huruf_per_jilid || resAbacaga.data?.huruf_per_jilid || {},
        });
        setModul3Ringkasan(resM3Ring || null);
        setPeriodeList(resM3Ring.periode_list || []);
        setModul3Penilaian(resM3List.penilaian_list || []);
      })
      .catch((err) => {
        if (mounted) setError(err.message || 'Gagal memuat rekap nilai ananda.');
      })
      .finally(() => {
        if (mounted) setLoading(false);
      });

    return () => {
      mounted = false;
    };
  }, []);

  const loadModul3ByPeriode = useCallback(async (idPeriode) => {
    setFilterPeriode(idPeriode);
    try {
      const res = await api.get('/orangtua/modul3/penilaian', {
        id_periode: idPeriode || undefined,
      });
      setModul3Penilaian(res.penilaian_list || []);
    } catch (err) {
      setError(err.message || 'Gagal memfilter penilaian 7 aspek.');
    }
  }, []);

  const openModul3Detail = async (idPenilaian) => {
    setModalLoading(true);
    try {
      const res = await api.get(`/orangtua/modul3/penilaian/${idPenilaian}`);
      setDetailModal(res.penilaian || null);
    } catch (err) {
      setError(err.message || 'Gagal memuat detail penilaian 7 aspek.');
    } finally {
      setModalLoading(false);
    }
  };

  const openModul3Logs = async (idPenilaian) => {
    setModalLoading(true);
    try {
      const res = await api.get(`/orangtua/modul3/penilaian/${idPenilaian}/riwayat`);
      setLogModal(res || null);
    } catch (err) {
      setError(err.message || 'Gagal memuat riwayat revisi penilaian.');
    } finally {
      setModalLoading(false);
    }
  };

  const anak = modul3Ringkasan?.anak || summary?.anak || {};
  const totalModul3 = modul3Ringkasan?.total_penilaian_modul3 ?? modul3Penilaian.length ?? 0;
  const totalUmumCombined = totalModul3 > 0 ? totalModul3 : summary?.total_umum ?? 0;
  const terakhirModul3 = modul3Ringkasan?.penilaian_terbaru?.tanggal_nilai
    ? formatTanggalId(modul3Ringkasan.penilaian_terbaru.tanggal_nilai)
    : summary?.terakhir_umum || '-';

  const getAspectBadge = (score) => {
    switch (score) {
      case 'BSB':
        return <span className="nilai-pill nilai-BSB" title="Berkembang Sangat Baik">BSB</span>;
      case 'BSH':
        return <span className="nilai-pill nilai-BSH" title="Berkembang Sesuai Harapan">BSH</span>;
      case 'MM':
        return <span className="nilai-pill nilai-MM" title="Mulai Muncul">MM</span>;
      case 'BM':
        return <span className="nilai-pill nilai-BM" title="Belum Muncul">BM</span>;
      default:
        return <span>{score || '-'}</span>;
    }
  };

  return (
    <Layout title="Nilai & Perkembangan Anak">
      {/* Header Banner */}
      <div className="welcome-banner">
        <div>
          <h2>Rekap Hasil Penilaian Ananda 📈</h2>
          <p>
            Melihat catatan perkembangan harian <strong>{anak.nama_anak || 'Ananda'}</strong> untuk
            aspek Umum, Membaca Al-Qur'an (IQRO), dan Belajar Membaca (ABACAGA).
          </p>
        </div>
      </div>

      {error && (
        <div className="alert alert-danger d-flex align-items-center gap-2 mb-4">
          <i className="fas fa-exclamation-circle" />
          <span>{error}</span>
        </div>
      )}

      {/* Tab Navigation */}
      <div className="d-flex gap-2 mb-4 flex-wrap">
        <button
          type="button"
          onClick={() => changeTab('ringkasan')}
          className={activeTab === 'ringkasan' ? 'btn-theme btn-theme-orange' : 'btn-theme btn-theme-outline'}
        >
          <i className="fas fa-th-large me-2" />
          Ringkasan & Info
        </button>
        <button
          type="button"
          onClick={() => changeTab('umum')}
          className={activeTab === 'umum' ? 'btn-theme btn-theme-orange' : 'btn-theme btn-theme-outline'}
        >
          <i className="fas fa-seedling me-2" />
          Penilaian Umum ({nilaiUmum.length})
        </button>
        <button
          type="button"
          onClick={() => changeTab('iqro')}
          className={activeTab === 'iqro' ? 'btn-theme btn-theme-orange' : 'btn-theme btn-theme-outline'}
        >
          <i className="fas fa-book-quran me-2" />
          IQRO ({nilaiIqro.riwayat.length})
        </button>
        <button
          type="button"
          onClick={() => changeTab('abacaga')}
          className={activeTab === 'abacaga' ? 'btn-theme btn-theme-orange' : 'btn-theme btn-theme-outline'}
        >
          <i className="fas fa-font me-2" />
          ABACAGA ({nilaiAbacaga.riwayat.length})
        </button>
      </div>

      {loading ? (
        <div className="text-center py-5">
          <div className="spinner-border text-success" role="status">
            <span className="visually-hidden">Loading...</span>
          </div>
          <p className="mt-2 text-muted">Memuat data penilaian...</p>
        </div>
      ) : (
        <>
          {/* TAB 1: RINGKASAN */}
          {activeTab === 'ringkasan' && (
            <div>
              <div className="stats-grid mb-4">
                <div className="stat-card cursor-pointer" onClick={() => changeTab('umum')}>
                  <div className="stat-icon">
                    <i className="fas fa-child" />
                  </div>
                  <div className="stat-info flex-grow-1">
                    <h3>{totalUmumCombined}</h3>
                    <p>Penilaian Umum (7 Aspek)</p>
                    <div className="mt-2">
                      <span className="badge-theme badge-green">
                        <i className="fas fa-calendar-check" /> Terakhir: {terakhirModul3}
                      </span>
                    </div>
                  </div>
                </div>

                <div className="stat-card orange cursor-pointer" onClick={() => changeTab('iqro')}>
                  <div className="stat-icon">
                    <i className="fas fa-book-open" />
                  </div>
                  <div className="stat-info flex-grow-1">
                    <h3>{summary?.total_iqro ?? 0}</h3>
                    <p>Penilaian IQRO</p>
                    <div className="mt-2">
                      <span className="badge-theme badge-orange">
                        <i className="fas fa-bookmark" /> Jilid: {nilaiIqro.jilid_terakhir}
                      </span>
                    </div>
                  </div>
                </div>

                <div className="stat-card dark-green cursor-pointer" onClick={() => changeTab('abacaga')}>
                  <div className="stat-icon">
                    <i className="fas fa-spell-check" />
                  </div>
                  <div className="stat-info flex-grow-1">
                    <h3>{summary?.total_abacaga ?? 0}</h3>
                    <p>Penilaian ABACAGA</p>
                    <div className="mt-2">
                      <span className="badge-theme badge-green">
                        <i className="fas fa-font" /> Jilid: {nilaiAbacaga.jilid_terakhir}
                      </span>
                    </div>
                  </div>
                </div>

                <div className="stat-card">
                  <div className="stat-icon">
                    <i className="fas fa-award" />
                  </div>
                  <div className="stat-info flex-grow-1">
                    <h3>{summary?.total_semua ?? 0}</h3>
                    <p>Total Penilaian</p>
                    <div className="mt-2">
                      <span className="badge-theme badge-green">
                        <i className="fas fa-check-double" /> Semua Kategori
                      </span>
                    </div>
                  </div>
                </div>
              </div>

              {/* Tips Orang Tua Card */}
              <div className="theme-card">
                <div className="theme-card-header">
                  <h3 className="theme-card-title">
                    <i className="fas fa-lightbulb text-warning" />
                    <span>Panduan & Tips Pendampingan Anak</span>
                  </h3>
                </div>
                <div className="theme-card-body">
                  <div className="row g-3">
                    <div className="col-md-4">
                      <div className="p-3 bg-light rounded-3 h-100 border-start border-4 border-success">
                        <h6 className="fw-bold text-success">
                          <i className="fas fa-heart me-1" /> Apresiasi Usaha Anak
                        </h6>
                        <p className="small text-muted mb-0">
                          Berikan pujian tulus saat anak menunjukkan kemajuan belajar, sekecil apa pun langkahnya.
                        </p>
                      </div>
                    </div>
                    <div className="col-md-4">
                      <div className="p-3 bg-light rounded-3 h-100 border-start border-4 border-warning">
                        <h6 className="fw-bold text-warning">
                          <i className="fas fa-clock me-1" /> Rutinitas Belajar Menyenangkan
                        </h6>
                        <p className="small text-muted mb-0">
                          Luangkan 10-15 menit setiap hari untuk mengulang huruf hijaiyah dan membaca bersama dalam suasana santai.
                        </p>
                      </div>
                    </div>
                    <div className="col-md-4">
                      <div className="p-3 bg-light rounded-3 h-100 border-start border-4 border-primary">
                        <h6 className="fw-bold text-primary">
                          <i className="fas fa-comments me-1" /> Komunikasi dengan Guru
                        </h6>
                        <p className="small text-muted mb-0">
                          Diskusikan catatan perkembangan yang ditulis guru agar stimulasi di rumah selaras dengan materi sekolah.
                        </p>
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              {modul3Ringkasan?.penilaian_terbaru?.details?.length > 0 && (
                <div className="theme-card mt-4">
                  <div className="theme-card-header">
                    <div>
                      <h3 className="theme-card-title">
                        <i className="fas fa-seedling" />
                        <span>Ringkasan 7 Aspek Perkembangan Terbaru</span>
                      </h3>
                      <small className="text-muted">
                        Periode: {modul3Ringkasan.penilaian_terbaru.nama_periode || '-'} ·{' '}
                        {formatTanggalId(modul3Ringkasan.penilaian_terbaru.tanggal_nilai)} (v
                        {modul3Ringkasan.penilaian_terbaru.versi || 1})
                      </small>
                    </div>
                    <Link
                      to="/orangtua/rekomendasi"
                      className="btn-theme btn-theme-orange btn-sm-action"
                    >
                      <i className="fas fa-puzzle-piece" /> Lihat Rekomendasi Kegiatan
                    </Link>
                  </div>
                  <div className="theme-card-body">
                    <div className="row g-3">
                      {modul3Ringkasan.penilaian_terbaru.details.map((d) => (
                        <div className="col-md-6" key={d.id_detail || d.id_aspek}>
                          <div className="p-2 rounded border bg-light h-100">
                            <div className="fw-bold small text-dark mb-1">
                              {d.nama_aspek_snapshot}
                            </div>
                            <ScoreBar nilai={d.nilai} />
                          </div>
                        </div>
                      ))}
                    </div>
                  </div>
                </div>
              )}
            </div>
          )}

          {/* TAB 2: PENILAIAN UMUM (7 ASPEK MODUL 3 + ARSIP LAMA) */}
          {activeTab === 'umum' && (
            <div className="d-flex flex-column gap-4">
              <div className="theme-card">
                <div className="theme-card-header">
                  <div>
                    <h3 className="theme-card-title">
                      <i className="fas fa-seedling" />
                      <span>Riwayat Penilaian Perkembangan 7 Aspek</span>
                    </h3>
                    <small className="text-muted">
                      Hasil observasi & penilaian perkembangan 7 aspek ananda oleh Guru pembimbing (skor 1-100).
                    </small>
                  </div>
                  <div className="d-flex flex-wrap gap-2 align-items-center">
                    <select
                      className="form-select-theme"
                      style={{ width: '215px' }}
                      value={filterPeriode}
                      onChange={(e) => loadModul3ByPeriode(e.target.value)}
                    >
                      <option value="">Semua Periode</option>
                      {periodeList.map((p) => (
                        <option key={p.id_periode} value={p.id_periode}>
                          {p.nama_periode} ({p.semester})
                        </option>
                      ))}
                    </select>
                    <span className="badge-theme badge-green">
                      <i className="fas fa-clipboard-list" /> {modul3Penilaian.length} Penilaian
                    </span>
                  </div>
                </div>
                <div className="theme-card-body">
                  {modul3Penilaian.length === 0 ? (
                    <EmptyState
                      icon="fa-seedling"
                      title="Belum ada penilaian 7 aspek"
                      desc="Guru pembimbing belum menginput penilaian perkembangan 7 aspek untuk periode ini."
                    />
                  ) : (
                    <div className="theme-table-wrapper">
                      <table className="theme-table">
                        <thead>
                          <tr>
                            <th>Tanggal</th>
                            <th>Periode</th>
                            <th>Guru Penilai</th>
                            <th>Ringkasan 7 Aspek</th>
                            <th>Versi</th>
                            <th>Aksi</th>
                          </tr>
                        </thead>
                        <tbody>
                          {modul3Penilaian.map((item) => (
                            <tr key={item.id_penilaian}>
                              <td className="fw-semibold text-nowrap">
                                {formatTanggalId(item.tanggal_nilai)}
                              </td>
                              <td>
                                <span className="badge-theme badge-green">
                                  {item.nama_periode || '-'}
                                </span>
                              </td>
                              <td>
                                <span className="fw-medium text-dark">
                                  {item.nama_guru_penilai || '-'}
                                </span>
                              </td>
                              <td>
                                <div className="d-flex flex-wrap gap-1">
                                  {(item.details || []).map((d) => (
                                    <span
                                      key={d.id_detail || d.id_aspek}
                                      className="badge bg-light text-dark border"
                                    >
                                      {d.nama_aspek_snapshot}:{' '}
                                      <strong className="text-success">{d.nilai}</strong>
                                    </span>
                                  ))}
                                </div>
                              </td>
                              <td>
                                <span className="badge-theme badge-orange">
                                  v{item.versi || 1}
                                </span>
                                {Number(item.jumlah_revisi) > 0 && (
                                  <div className="small text-muted mt-1">
                                    {item.jumlah_revisi} revisi
                                  </div>
                                )}
                              </td>
                              <td className="text-nowrap">
                                <div className="d-flex gap-1">
                                  <button
                                    type="button"
                                    className="btn-theme btn-theme-outline btn-sm-action"
                                    disabled={modalLoading}
                                    onClick={() => openModul3Detail(item.id_penilaian)}
                                  >
                                    <i className="fas fa-eye" /> Detail
                                  </button>
                                  <button
                                    type="button"
                                    className="btn-theme btn-theme-dark-green btn-sm-action"
                                    disabled={modalLoading}
                                    onClick={() => openModul3Logs(item.id_penilaian)}
                                  >
                                    <i className="fas fa-history" /> Log
                                  </button>
                                </div>
                              </td>
                            </tr>
                          ))}
                        </tbody>
                      </table>
                    </div>
                  )}
                </div>
              </div>

              {nilaiUmum.length > 0 && (
                <div className="theme-card">
                  <div className="theme-card-header">
                    <div>
                      <h3 className="theme-card-title">
                        <i className="fas fa-archive" />
                        <span>Arsip Penilaian Umum Sebelumnya ({nilaiUmum.length})</span>
                      </h3>
                      <small className="text-muted">
                        Catatan penilaian umum format sebelumnya tetap tersimpan sebagai arsip.
                      </small>
                    </div>
                    <button
                      type="button"
                      className="btn-theme btn-theme-outline btn-sm-action"
                      onClick={() => setShowArsipLama((v) => !v)}
                    >
                      <i className={`fas ${showArsipLama ? 'fa-chevron-up' : 'fa-chevron-down'}`} />{' '}
                      {showArsipLama ? 'Sembunyikan Arsip' : 'Lihat Arsip Lama'}
                    </button>
                  </div>
                  {showArsipLama && (
                    <div className="theme-card-body">
                      <div className="d-flex gap-3 align-items-center mb-3 flex-wrap p-3 rounded-3" style={{ background: 'var(--green-bg)', border: '1px solid var(--green-soft)' }}>
                        <small className="fw-bold text-dark">Keterangan Skala Arsip:</small>
                        <small><span className="nilai-pill nilai-BSB me-1">BSB</span> Berkembang Sangat Baik</small>
                        <small><span className="nilai-pill nilai-BSH me-1">BSH</span> Berkembang Sesuai Harapan</small>
                        <small><span className="nilai-pill nilai-MM me-1">MM</span> Mulai Muncul</small>
                        <small><span className="nilai-pill nilai-BM me-1">BM</span> Belum Muncul</small>
                      </div>
                      <div className="theme-table-wrapper">
                        <table className="theme-table">
                          <thead>
                            <tr>
                              <th>Tanggal</th>
                              <th>Guru Pengampu</th>
                              <th>Motorik</th>
                              <th>Kognitif</th>
                              <th>Sosial</th>
                              <th>Agama & Moral</th>
                              <th>Emosi</th>
                              <th>Bahasa</th>
                              <th>Catatan & Deskripsi</th>
                            </tr>
                          </thead>
                          <tbody>
                            {nilaiUmum.map((item) => (
                              <tr key={item.id_penilaian_umum || item.id_penilaian}>
                                <td className="fw-semibold text-nowrap">
                                  {item.tanggal_nilai ? new Date(item.tanggal_nilai).toLocaleDateString('id-ID', { dateStyle: 'medium' }) : '-'}
                                </td>
                                <td>
                                  <span className="fw-medium text-dark">{item.nama_guru || '-'}</span>
                                </td>
                                <td>{getAspectBadge(item.motorik)}</td>
                                <td>{getAspectBadge(item.kognitif)}</td>
                                <td>{getAspectBadge(item.sosial)}</td>
                                <td>{getAspectBadge(item.agama_moral)}</td>
                                <td>{getAspectBadge(item.kepribadian_emosi)}</td>
                                <td>{getAspectBadge(item.bahasa)}</td>
                                <td>
                                  <div className="small text-dark fw-medium">{item.deskripsi || '-'}</div>
                                  {item.catatan_guru && (
                                    <div className="small text-muted fst-italic mt-1">"{item.catatan_guru}"</div>
                                  )}
                                </td>
                              </tr>
                            ))}
                          </tbody>
                        </table>
                      </div>
                    </div>
                  )}
                </div>
              )}
            </div>
          )}

          {/* TAB 3: PENILAIAN IQRO */}
          {activeTab === 'iqro' && (
            <div className="theme-card">
              <div className="theme-card-header">
                <div>
                  <h3 className="theme-card-title">
                    <i className="fas fa-book-quran" />
                    <span>Perkembangan Membaca IQRO</span>
                  </h3>
                  <small className="text-muted mt-1 d-block">
                    Jilid Terakhir (Lancar): <strong className="text-success">Jilid {nilaiIqro.jilid_terakhir}</strong>
                  </small>
                </div>
                <span className="badge-theme badge-orange">
                  <i className="fas fa-book-open" /> {nilaiIqro.riwayat.length} Catatan
                </span>
              </div>
              <div className="theme-card-body">
                {/* IQRO Jilid Progress Indicators */}
                <div className="mb-4 p-3 rounded-3" style={{ background: 'var(--green-bg)', border: '1px solid var(--green-soft)' }}>
                  <div className="d-flex justify-content-between mb-2">
                    <span className="small fw-bold text-dark">
                      <i className="fas fa-chart-line text-success me-1" /> Kemajuan Jilid IQRO (1 s/d 6)
                    </span>
                    <span className="badge-theme badge-green">Pencapaian: Jilid {nilaiIqro.jilid_terakhir}</span>
                  </div>
                  <div className="d-flex gap-2 flex-wrap">
                    {[1, 2, 3, 4, 5, 6].map((j) => {
                      const isPassed = parseInt(nilaiIqro.jilid_terakhir, 10) >= j;
                      return (
                        <div
                          key={j}
                          className="flex-fill text-center py-2 px-3 rounded-2 fw-bold small"
                          style={{
                            background: isPassed ? 'linear-gradient(135deg, var(--green-dark), var(--green-mid))' : 'var(--white)',
                            color: isPassed ? 'var(--white)' : 'var(--text-muted)',
                            border: `2px solid ${isPassed ? 'var(--green-dark)' : 'var(--green-soft)'}`,
                            boxShadow: isPassed ? '0 2px 8px rgba(6, 95, 70, 0.2)' : 'none',
                          }}
                        >
                          <i className={`fas ${isPassed ? 'fa-check-circle' : 'fa-circle-notch'} me-1`} /> Jilid {j}
                        </div>
                      );
                    })}
                  </div>
                </div>

                {nilaiIqro.riwayat.length === 0 ? (
                  <div className="text-center py-5 text-muted">
                    <i className="fas fa-book-open fs-1 text-success opacity-50 mb-3" />
                    <h5 className="fw-bold text-dark">Belum ada riwayat bacaan IQRO</h5>
                    <p className="mb-0">Hasil simakan bacaan IQRO ananda akan dicatat oleh guru pembimbing di sini.</p>
                  </div>
                ) : (
                  <div className="theme-table-wrapper">
                    <table className="theme-table">
                      <thead>
                        <tr>
                          <th>Tanggal</th>
                          <th>Guru Pembimbing</th>
                          <th>Jilid</th>
                          <th>Halaman</th>
                          <th>Hasil Evaluasi</th>
                          <th>Catatan & Materi Bacaan</th>
                        </tr>
                      </thead>
                      <tbody>
                        {nilaiIqro.riwayat.map((item) => (
                          <tr key={item.id_penilaian_iqro || item.id_iqro}>
                            <td className="fw-semibold text-nowrap">
                              {item.tanggal_nilai ? new Date(item.tanggal_nilai).toLocaleDateString('id-ID', { dateStyle: 'medium' }) : '-'}
                            </td>
                            <td>
                              <span className="fw-medium text-dark">{item.nama_guru || '-'}</span>
                            </td>
                            <td>
                              <span className="badge-theme badge-green">Jilid {item.jilid}</span>
                            </td>
                            <td className="fw-bold text-dark">Halaman {item.halaman}</td>
                            <td>
                              <span className={`nilai-pill ${item.nilai === 'LANCAR' ? 'nilai-LANCAR' : 'nilai-ULANGI'}`}>
                                {item.nilai}
                              </span>
                            </td>
                            <td>
                              <div className="small text-dark fw-medium">{item.deskripsi || '-'}</div>
                              {item.catatan_guru && (
                                <div className="small text-muted fst-italic mt-1">"{item.catatan_guru}"</div>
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
          )}

          {/* TAB 4: PENILAIAN ABACAGA */}
          {activeTab === 'abacaga' && (
            <div className="theme-card">
              <div className="theme-card-header">
                <div>
                  <h3 className="theme-card-title">
                    <i className="fas fa-font" />
                    <span>Perkembangan Belajar Membaca ABACAGA</span>
                  </h3>
                  <small className="text-muted mt-1 d-block">
                    Jilid Terakhir (Lancar): <strong className="text-warning">Jilid {nilaiAbacaga.jilid_terakhir}</strong>
                  </small>
                </div>
                <span className="badge-theme badge-green">
                  <i className="fas fa-spell-check" /> {nilaiAbacaga.riwayat.length} Catatan
                </span>
              </div>
              <div className="theme-card-body">
                {/* ABACAGA Progress Indicators */}
                <div className="mb-4 p-3 rounded-3" style={{ background: 'var(--green-bg)', border: '1px solid var(--green-soft)' }}>
                  <div className="d-flex justify-content-between mb-2">
                    <span className="small fw-bold text-dark">
                      <i className="fas fa-book-reader text-warning me-1" /> Tingkat Membaca ABACAGA (Jilid 1 s/d 5)
                    </span>
                    <span className="badge-theme badge-orange">Pencapaian: Jilid {nilaiAbacaga.jilid_terakhir}</span>
                  </div>
                  <div className="d-flex gap-2 flex-wrap">
                    {[1, 2, 3, 4, 5].map((j) => {
                      const isPassed = parseInt(nilaiAbacaga.jilid_terakhir, 10) >= j;
                      return (
                        <div
                          key={j}
                          className="flex-fill text-center py-2 px-3 rounded-2 fw-bold small"
                          style={{
                            background: isPassed ? 'linear-gradient(135deg, var(--orange-primary), var(--orange-hover))' : 'var(--white)',
                            color: isPassed ? 'var(--white)' : 'var(--text-muted)',
                            border: `2px solid ${isPassed ? 'var(--orange-primary)' : 'var(--green-soft)'}`,
                            boxShadow: isPassed ? '0 2px 8px rgba(249, 115, 22, 0.25)' : 'none',
                          }}
                        >
                          <i className={`fas ${isPassed ? 'fa-check-circle' : 'fa-circle-notch'} me-1`} /> Jilid {j}
                        </div>
                      );
                    })}
                  </div>
                </div>

                {nilaiAbacaga.riwayat.length === 0 ? (
                  <div className="text-center py-5 text-muted">
                    <i className="fas fa-font fs-1 text-warning opacity-50 mb-3" />
                    <h5 className="fw-bold text-dark">Belum ada riwayat bacaan ABACAGA</h5>
                    <p className="mb-0">Hasil latihan membaca ABACAGA ananda akan dicatat oleh guru pembimbing di sini.</p>
                  </div>
                ) : (
                  <div className="theme-table-wrapper">
                    <table className="theme-table">
                      <thead>
                        <tr>
                          <th>Tanggal</th>
                          <th>Guru Pembimbing</th>
                          <th>Jilid</th>
                          <th>Halaman</th>
                          <th>Hasil Evaluasi</th>
                          <th>Catatan & Materi Bacaan</th>
                        </tr>
                      </thead>
                      <tbody>
                        {nilaiAbacaga.riwayat.map((item) => (
                          <tr key={item.id_penilaian_abacaga || item.id_abacaga}>
                            <td className="fw-semibold text-nowrap">
                              {item.tanggal_nilai ? new Date(item.tanggal_nilai).toLocaleDateString('id-ID', { dateStyle: 'medium' }) : '-'}
                            </td>
                            <td>
                              <span className="fw-medium text-dark">{item.nama_guru || '-'}</span>
                            </td>
                            <td>
                              <span className="badge-theme badge-orange">Jilid {item.jilid}</span>
                            </td>
                            <td className="fw-bold text-dark">Halaman {item.halaman}</td>
                            <td>
                              <span className={`nilai-pill ${item.nilai === 'LANCAR' ? 'nilai-LANCAR' : 'nilai-ULANGI'}`}>
                                {item.nilai}
                              </span>
                            </td>
                            <td>
                              <div className="small text-dark fw-medium">{item.deskripsi || '-'}</div>
                              {item.catatan_guru && (
                                <div className="small text-muted fst-italic mt-1">"{item.catatan_guru}"</div>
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
          )}
        </>
      )}

      {/* MODAL DETAIL PENILAIAN 7 ASPEK */}
      {detailModal && (
        <div className="theme-modal-backdrop" onClick={() => setDetailModal(null)}>
          <div
            className="theme-modal"
            style={{ maxWidth: '820px' }}
            onClick={(e) => e.stopPropagation()}
          >
            <div className="theme-modal-header">
              <h4>
                <i className="fas fa-clipboard-check" /> Detail Penilaian 7 Aspek Ananda
              </h4>
              <button
                type="button"
                className="theme-modal-close"
                onClick={() => setDetailModal(null)}
              >
                <i className="fas fa-times" />
              </button>
            </div>
            <div className="theme-modal-body">
              <div className="d-flex justify-content-between flex-wrap gap-2 mb-3 p-3 rounded-3 bg-light border">
                <div>
                  <strong className="text-dark">
                    {detailModal.nama_anak_snapshot || anak.nama_anak || '-'}
                  </strong>
                  <div className="small text-muted">
                    Kelas: {detailModal.nama_kelas_snapshot || anak.nama_kelas || '-'} · Guru:{' '}
                    {detailModal.nama_guru_penilai || '-'}
                  </div>
                </div>
                <div className="text-end">
                  <span className="badge-theme badge-orange me-1">
                    v{detailModal.versi || 1}
                  </span>
                  <span className="badge-theme badge-green">
                    {formatTanggalId(detailModal.tanggal_nilai)}
                  </span>
                </div>
              </div>

              <div className="row g-2 mb-3">
                {(detailModal.details || []).map((d) => (
                  <div className="col-md-6" key={d.id_detail || d.id_aspek}>
                    <div className="p-2 rounded border h-100">
                      <div className="fw-bold text-dark small mb-1">
                        {d.nama_aspek_snapshot}
                      </div>
                      <ScoreBar nilai={d.nilai} />
                      {d.indikator_teramati?.length > 0 && (
                        <ul className="small text-muted mb-1 mt-2 ps-3">
                          {d.indikator_teramati.map((ind) => (
                            <li key={ind.id_indikator}>{ind.nama_indikator}</li>
                          ))}
                        </ul>
                      )}
                      {d.catatan_aspek && (
                        <div className="small fst-italic text-dark mt-1">
                          "{d.catatan_aspek}"
                        </div>
                      )}
                    </div>
                  </div>
                ))}
              </div>

              <div className="p-2 rounded bg-light border small">
                <strong>Catatan Umum Guru:</strong> {detailModal.catatan_umum || '-'}
              </div>
            </div>
            <div className="theme-modal-footer">
              <button
                type="button"
                className="btn-theme btn-theme-outline"
                onClick={() => setDetailModal(null)}
              >
                Tutup
              </button>
            </div>
          </div>
        </div>
      )}

      {/* MODAL RIWAYAT REVISI PENILAIAN */}
      {logModal && (
        <div className="theme-modal-backdrop" onClick={() => setLogModal(null)}>
          <div
            className="theme-modal"
            style={{ maxWidth: '800px' }}
            onClick={(e) => e.stopPropagation()}
          >
            <div className="theme-modal-header">
              <h4>
                <i className="fas fa-history" /> Riwayat Pembaruan Penilaian
              </h4>
              <button
                type="button"
                className="theme-modal-close"
                onClick={() => setLogModal(null)}
              >
                <i className="fas fa-times" />
              </button>
            </div>
            <div className="theme-modal-body">
              <p className="small text-muted mb-3">
                Siswa:{' '}
                <strong className="text-dark">
                  {logModal.penilaian_ringkas?.nama_anak_snapshot || anak.nama_anak || '-'}
                </strong>{' '}
                · Versi saat ini:{' '}
                <span className="badge-theme badge-orange">
                  v{logModal.penilaian_ringkas?.versi_saat_ini || 1}
                </span>
              </p>

              {(logModal.logs || []).length === 0 ? (
                <EmptyState
                  icon="fa-check-circle"
                  title="Belum ada pembaruan nilai"
                  desc="Penilaian ini masih berada pada versi awal dan belum mengalami revisi."
                />
              ) : (
                <div className="d-flex flex-column gap-3">
                  {logModal.logs.map((log) => (
                    <div
                      key={log.id_log}
                      className="p-3 rounded-3 border"
                      style={{ background: '#f8fafc' }}
                    >
                      <div className="d-flex justify-content-between flex-wrap gap-2 mb-2">
                        <span className="badge-theme badge-dark-green">
                          Snapshot Versi {log.versi_sebelumnya}
                        </span>
                        <small className="text-muted">
                          Diperbarui oleh <strong>{log.nama_guru_pengubah || '-'}</strong> pada{' '}
                          {formatWaktuId(log.diubah_pada)}
                        </small>
                      </div>
                      <div className="small mb-2">
                        <strong>Alasan Pembaruan:</strong> {log.alasan_perubahan || '-'}
                      </div>
                      <div className="d-flex flex-wrap gap-1">
                        {(log.snapshot_aspek || []).map((sa) => (
                          <span
                            key={sa.id_aspek}
                            className="badge bg-white text-dark border"
                          >
                            {sa.nama_aspek_snapshot}: <strong>{sa.nilai}</strong>
                          </span>
                        ))}
                      </div>
                    </div>
                  ))}
                </div>
              )}
            </div>
            <div className="theme-modal-footer">
              <button
                type="button"
                className="btn-theme btn-theme-outline"
                onClick={() => setLogModal(null)}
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

