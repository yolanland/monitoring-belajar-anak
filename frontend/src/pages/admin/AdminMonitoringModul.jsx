import React, { useEffect, useState, useCallback } from 'react';
import Layout from '../../components/Layout';
import api from '../../services/api';
import {
  AlertMessage,
  LoadingState,
  EmptyState,
  KesulitanBadge,
  StatusAktifBadge,
  ScoreBar,
  formatTanggalId,
  formatWaktuId,
} from '../../components/ModulHelpers';

export default function AdminMonitoringModul() {
  const [activeTab, setActiveTab] = useState('penilaian');
  const [loading, setLoading] = useState(true);
  const [message, setMessage] = useState({ type: '', text: '' });

  // Reference & data states (read-only)
  const [aspekList, setAspekList] = useState([]);
  const [readiness, setReadiness] = useState({});
  const [indikatorList, setIndikatorList] = useState([]);
  const [periodeList, setPeriodeList] = useState([]);
  const [kelasList, setKelasList] = useState([]);
  const [penilaianList, setPenilaianList] = useState([]);
  const [kegiatanList, setKegiatanList] = useState([]);

  // Read-only filters
  const [filterKelas, setFilterKelas] = useState('');
  const [filterPeriode, setFilterPeriode] = useState('');
  const [filterAspekIndikator, setFilterAspekIndikator] = useState('');
  const [filterKegiatanAspek, setFilterKegiatanAspek] = useState('');
  const [filterKegiatanTingkat, setFilterKegiatanTingkat] = useState('');
  const [filterKegiatanQ, setFilterKegiatanQ] = useState('');

  // Read-only modals
  const [penilaianModal, setPenilaianModal] = useState(null);
  const [kegiatanModal, setKegiatanModal] = useState(null);
  const [aspekModal, setAspekModal] = useState(null);

  const loadStaticReferensi = useCallback(async () => {
    const [resAspek, resPeriode, resKelas] = await Promise.all([
      api.get('/admin/modul3/aspek'),
      api.get('/admin/modul3/periode'),
      api.get('/admin/kelas').catch(() => ({ kelas: [] })),
    ]);

    setAspekList(resAspek.aspek || []);
    setReadiness(resAspek.readiness || {});
    setPeriodeList(resPeriode.periode || []);
    setKelasList(resKelas.kelas || resKelas.data || []);
  }, []);

  const loadPenilaian = useCallback(async () => {
    const res = await api.get('/admin/modul3/penilaian', {
      id_kelas: filterKelas || undefined,
      id_periode: filterPeriode || undefined,
    });
    setPenilaianList(res.penilaian || []);
  }, [filterKelas, filterPeriode]);

  const loadIndikator = useCallback(async () => {
    const res = await api.get('/admin/modul3/indikator', {
      id_aspek: filterAspekIndikator || undefined,
      include_inactive: 1,
    });
    setIndikatorList(res.indikator || []);
  }, [filterAspekIndikator]);

  const loadKegiatan = useCallback(async () => {
    const res = await api.get('/admin/modul4/kegiatan', {
      id_aspek: filterKegiatanAspek || undefined,
      tingkat_kesulitan: filterKegiatanTingkat || undefined,
      q: filterKegiatanQ.trim() || undefined,
    });
    setKegiatanList(res.kegiatan || []);
  }, [filterKegiatanAspek, filterKegiatanTingkat, filterKegiatanQ]);

  const loadAll = useCallback(async () => {
    setLoading(true);
    setMessage({ type: '', text: '' });
    try {
      await Promise.all([
        loadStaticReferensi(),
        loadPenilaian(),
        loadIndikator(),
        loadKegiatan(),
      ]);
    } catch (err) {
      setMessage({
        type: 'error',
        text: err.message || 'Gagal memuat data monitoring Modul 3 & Modul 4.',
      });
    } finally {
      setLoading(false);
    }
  }, [loadStaticReferensi, loadPenilaian, loadIndikator, loadKegiatan]);

  useEffect(() => {
    loadAll();
  }, [loadAll]);

  const openPenilaianDetail = async (idPenilaian) => {
    try {
      const res = await api.get(`/admin/modul3/penilaian/${idPenilaian}`);
      setPenilaianModal(res.penilaian || null);
    } catch (err) {
      setMessage({
        type: 'error',
        text: err.message || 'Gagal memuat detail penilaian.',
      });
    }
  };

  const openKegiatanDetail = async (idKegiatan) => {
    try {
      const res = await api.get(`/admin/modul4/kegiatan/${idKegiatan}`);
      setKegiatanModal(res.kegiatan || null);
    } catch (err) {
      setMessage({
        type: 'error',
        text: err.message || 'Gagal memuat detail kegiatan.',
      });
    }
  };

  return (
    <Layout title="Monitoring Modul 3 & 4">
      <div className="page-header-card">
        <div>
          <h1 className="page-header-title">
            <i className="fas fa-eye" />
            <span>Monitoring Perkembangan & Kegiatan</span>
          </h1>
          <p className="page-header-desc">
            Pemantauan read-only atas data penilaian 7 aspek (Modul 3) dan bank
            kegiatan pembelajaran (Modul 4) yang dikelola oleh Guru.
          </p>
        </div>
        <div className="d-flex align-items-center gap-2 flex-wrap">
          <span className="badge-theme badge-dark-green">
            <i className="fas fa-lock" /> Mode Monitoring (Read-Only)
          </span>
          <button
            type="button"
            className="btn-theme btn-theme-outline btn-sm-action"
            onClick={loadAll}
          >
            <i className="fas fa-sync-alt" /> Muat Ulang
          </button>
        </div>
      </div>

      <div className="alert alert-warning d-flex align-items-start gap-2 mb-4">
        <i className="fas fa-info-circle mt-1" />
        <div className="small">
          <strong>Informasi Hak Akses:</strong> Admin berperan memantau
          pelaksanaan Modul 3 & Modul 4 secara <em>read-only</em>. Seluruh
          pengelolaan indikator, rubrik, periode, penilaian, dan kegiatan
          pembelajaran dikelola penuh oleh Guru.
        </div>
      </div>

      <AlertMessage
        message={message}
        onClose={() => setMessage({ type: '', text: '' })}
      />

      {/* Ringkasan Statistik */}
      <div className="stats-grid mb-4">
        <div className="stat-card">
          <div className="stat-icon">
            <i className="fas fa-clipboard-list" />
          </div>
          <div className="stat-info flex-grow-1">
            <h3>{penilaianList.length}</h3>
            <p>Penilaian 7 Aspek</p>
          </div>
        </div>
        <div className="stat-card dark-green">
          <div className="stat-icon">
            <i className="fas fa-layer-group" />
          </div>
          <div className="stat-info flex-grow-1">
            <h3>{aspekList.length}</h3>
            <p>Aspek Wajib</p>
          </div>
        </div>
        <div className="stat-card orange">
          <div className="stat-icon">
            <i className="fas fa-list-check" />
          </div>
          <div className="stat-info flex-grow-1">
            <h3>{indikatorList.length}</h3>
            <p>Total Indikator</p>
          </div>
        </div>
        <div className="stat-card">
          <div className="stat-icon">
            <i className="fas fa-shapes" />
          </div>
          <div className="stat-info flex-grow-1">
            <h3>{kegiatanList.length}</h3>
            <p>Kegiatan Modul 4</p>
          </div>
        </div>
      </div>

      {/* Tabs */}
      <div className="d-flex flex-wrap gap-2 mb-4">
        <button
          type="button"
          className={`btn-theme ${
            activeTab === 'penilaian' ? 'btn-theme-green' : 'btn-theme-outline'
          }`}
          onClick={() => setActiveTab('penilaian')}
        >
          <i className="fas fa-clipboard-check" /> Riwayat Penilaian (
          {penilaianList.length})
        </button>
        <button
          type="button"
          className={`btn-theme ${
            activeTab === 'aspek' ? 'btn-theme-green' : 'btn-theme-outline'
          }`}
          onClick={() => setActiveTab('aspek')}
        >
          <i className="fas fa-layer-group" /> 7 Aspek & Rubrik (
          {aspekList.length})
        </button>
        <button
          type="button"
          className={`btn-theme ${
            activeTab === 'indikator' ? 'btn-theme-green' : 'btn-theme-outline'
          }`}
          onClick={() => setActiveTab('indikator')}
        >
          <i className="fas fa-tasks" /> Indikator ({indikatorList.length})
        </button>
        <button
          type="button"
          className={`btn-theme ${
            activeTab === 'periode' ? 'btn-theme-green' : 'btn-theme-outline'
          }`}
          onClick={() => setActiveTab('periode')}
        >
          <i className="fas fa-calendar-alt" /> Periode ({periodeList.length})
        </button>
        <button
          type="button"
          className={`btn-theme ${
            activeTab === 'kegiatan' ? 'btn-theme-green' : 'btn-theme-outline'
          }`}
          onClick={() => setActiveTab('kegiatan')}
        >
          <i className="fas fa-puzzle-piece" /> Kegiatan Modul 4 (
          {kegiatanList.length})
        </button>
      </div>

      {loading ? (
        <LoadingState label="Memuat data monitoring..." />
      ) : (
        <>
          {/* TAB 1: PENILAIAN 7 ASPEK */}
          {activeTab === 'penilaian' && (
            <div className="theme-card">
              <div className="theme-card-header">
                <h3 className="theme-card-title">
                  <i className="fas fa-clipboard-check" />
                  <span>Hasil Penilaian Perkembangan Anak (Read-Only)</span>
                </h3>
                <div className="d-flex flex-wrap gap-2">
                  <select
                    className="form-select-theme"
                    style={{ width: '175px' }}
                    value={filterKelas}
                    onChange={(e) => setFilterKelas(e.target.value)}
                  >
                    <option value="">Semua Kelas</option>
                    {kelasList.map((k) => (
                      <option key={k.id_kelas} value={k.id_kelas}>
                        {k.nama_kelas}
                      </option>
                    ))}
                  </select>
                  <select
                    className="form-select-theme"
                    style={{ width: '210px' }}
                    value={filterPeriode}
                    onChange={(e) => setFilterPeriode(e.target.value)}
                  >
                    <option value="">Semua Periode</option>
                    {periodeList.map((p) => (
                      <option key={p.id_periode} value={p.id_periode}>
                        {p.nama_periode} ({p.semester})
                      </option>
                    ))}
                  </select>
                </div>
              </div>

              <div className="theme-card-body">
                {penilaianList.length === 0 ? (
                  <EmptyState
                    icon="fa-clipboard"
                    title="Belum ada data penilaian Modul 3"
                    desc="Penilaian 7 aspek yang diinput Guru akan tampil otomatis di halaman monitoring ini."
                  />
                ) : (
                  <div className="theme-table-wrapper">
                    <table className="theme-table">
                      <thead>
                        <tr>
                          <th>Tanggal</th>
                          <th>Nama Anak</th>
                          <th>Kelas</th>
                          <th>Periode</th>
                          <th>Guru Penilai</th>
                          <th>Versi</th>
                          <th>Aksi</th>
                        </tr>
                      </thead>
                      <tbody>
                        {penilaianList.map((row) => (
                          <tr key={row.id_penilaian}>
                            <td className="text-nowrap fw-semibold">
                              {formatTanggalId(row.tanggal_nilai)}
                            </td>
                            <td className="fw-bold text-dark">
                              {row.nama_anak_snapshot || '-'}
                            </td>
                            <td>{row.nama_kelas_snapshot || '-'}</td>
                            <td>
                              <span className="badge-theme badge-green">
                                {row.nama_periode || '-'}
                              </span>
                            </td>
                            <td>{row.nama_guru_penilai || '-'}</td>
                            <td>
                              <span className="badge-theme badge-orange">
                                v{row.versi}
                              </span>
                              {Number(row.jumlah_revisi) > 0 && (
                                <div className="small text-muted">
                                  {row.jumlah_revisi} revisi
                                </div>
                              )}
                            </td>
                            <td>
                              <button
                                type="button"
                                className="btn-theme btn-theme-outline btn-sm-action"
                                onClick={() =>
                                  openPenilaianDetail(row.id_penilaian)
                                }
                              >
                                <i className="fas fa-eye" /> Lihat Detail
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
          )}

          {/* TAB 2: 7 ASPEK & RUBRIK */}
          {activeTab === 'aspek' && (
            <div className="theme-card">
              <div className="theme-card-header">
                <h3 className="theme-card-title">
                  <i className="fas fa-layer-group" />
                  <span>Master 7 Aspek Perkembangan & Rubrik</span>
                </h3>
                {readiness?.siap_penilaian !== undefined && (
                  <span
                    className={`badge-theme ${
                      readiness.siap_penilaian ? 'badge-green' : 'badge-orange'
                    }`}
                  >
                    <i className="fas fa-check-circle" />{' '}
                    {readiness.aspek_wajib_siap ?? aspekList.length}/7 Aspek Siap
                  </span>
                )}
              </div>
              <div className="theme-card-body">
                {aspekList.length === 0 ? (
                  <EmptyState
                    icon="fa-layer-group"
                    title="Data aspek tidak ditemukan"
                  />
                ) : (
                  <div className="theme-table-wrapper">
                    <table className="theme-table">
                      <thead>
                        <tr>
                          <th>Urutan</th>
                          <th>Kode</th>
                          <th>Nama Aspek</th>
                          <th>Pedoman Penilaian</th>
                          <th>Status</th>
                          <th>Detail</th>
                        </tr>
                      </thead>
                      <tbody>
                        {aspekList.map((a) => (
                          <tr key={a.id_aspek}>
                            <td className="fw-bold">{a.urutan}</td>
                            <td>
                              <span className="badge-theme badge-dark-green">
                                {a.kode_aspek}
                              </span>
                            </td>
                            <td>
                              <div className="fw-bold text-dark">
                                {a.nama_aspek}
                              </div>
                              {Number(a.is_wajib) === 1 && (
                                <span className="small text-muted">
                                  Aspek Wajib
                                </span>
                              )}
                            </td>
                            <td className="small">
                              {a.pedoman_penilaian || a.deskripsi || '-'}
                            </td>
                            <td>
                              <StatusAktifBadge active={a.is_active} />
                            </td>
                            <td>
                              <button
                                type="button"
                                className="btn-theme btn-theme-outline btn-sm-action"
                                onClick={() => setAspekModal(a)}
                              >
                                <i className="fas fa-book-open" /> Rubrik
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
          )}

          {/* TAB 3: INDIKATOR */}
          {activeTab === 'indikator' && (
            <div className="theme-card">
              <div className="theme-card-header">
                <h3 className="theme-card-title">
                  <i className="fas fa-tasks" />
                  <span>Daftar Indikator Perkembangan (Read-Only)</span>
                </h3>
                <select
                  className="form-select-theme"
                  style={{ width: '240px' }}
                  value={filterAspekIndikator}
                  onChange={(e) => setFilterAspekIndikator(e.target.value)}
                >
                  <option value="">Semua 7 Aspek</option>
                  {aspekList.map((a) => (
                    <option key={a.id_aspek} value={a.id_aspek}>
                      {a.urutan}. {a.nama_aspek}
                    </option>
                  ))}
                </select>
              </div>
              <div className="theme-card-body">
                {indikatorList.length === 0 ? (
                  <EmptyState
                    icon="fa-list"
                    title="Belum ada indikator pada filter ini"
                  />
                ) : (
                  <div className="theme-table-wrapper">
                    <table className="theme-table">
                      <thead>
                        <tr>
                          <th>Kode</th>
                          <th>Aspek</th>
                          <th>Nama Indikator</th>
                          <th>Deskripsi</th>
                          <th>Status</th>
                        </tr>
                      </thead>
                      <tbody>
                        {indikatorList.map((ind) => (
                          <tr key={ind.id_indikator}>
                            <td>
                              <span className="badge-theme badge-dark-green">
                                {ind.kode_indikator || '-'}
                              </span>
                            </td>
                            <td className="small fw-semibold">
                              {ind.nama_aspek || '-'}
                            </td>
                            <td className="fw-bold text-dark">
                              {ind.nama_indikator}
                            </td>
                            <td className="small text-muted">
                              {ind.deskripsi_indikator || '-'}
                            </td>
                            <td>
                              <StatusAktifBadge active={ind.is_active} />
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

          {/* TAB 4: PERIODE PENILAIAN */}
          {activeTab === 'periode' && (
            <div className="theme-card">
              <div className="theme-card-header">
                <h3 className="theme-card-title">
                  <i className="fas fa-calendar-alt" />
                  <span>Periode Penilaian (Read-Only)</span>
                </h3>
              </div>
              <div className="theme-card-body">
                {periodeList.length === 0 ? (
                  <EmptyState
                    icon="fa-calendar-times"
                    title="Belum ada periode penilaian"
                  />
                ) : (
                  <div className="theme-table-wrapper">
                    <table className="theme-table">
                      <thead>
                        <tr>
                          <th>Nama Periode</th>
                          <th>Tahun Ajaran</th>
                          <th>Semester</th>
                          <th>Rentang Tanggal</th>
                          <th>Status</th>
                        </tr>
                      </thead>
                      <tbody>
                        {periodeList.map((p) => (
                          <tr key={p.id_periode}>
                            <td className="fw-bold text-dark">
                              {p.nama_periode}
                            </td>
                            <td>{p.tahun_ajaran || '-'}</td>
                            <td>
                              <span className="badge-theme badge-orange">
                                {p.semester || '-'}
                              </span>
                            </td>
                            <td className="text-nowrap small">
                              {formatTanggalId(p.tanggal_mulai)} s/d{' '}
                              {formatTanggalId(p.tanggal_selesai)}
                            </td>
                            <td>
                              <StatusAktifBadge active={p.is_active} />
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

          {/* TAB 5: KEGIATAN MODUL 4 */}
          {activeTab === 'kegiatan' && (
            <div className="theme-card">
              <div className="theme-card-header">
                <h3 className="theme-card-title">
                  <i className="fas fa-puzzle-piece" />
                  <span>Bank Kegiatan Pembelajaran Modul 4 (Read-Only)</span>
                </h3>
                <div className="d-flex flex-wrap gap-2">
                  <input
                    type="text"
                    className="form-control-theme"
                    style={{ width: '190px' }}
                    placeholder="Cari nama kegiatan..."
                    value={filterKegiatanQ}
                    onChange={(e) => setFilterKegiatanQ(e.target.value)}
                  />
                  <select
                    className="form-select-theme"
                    style={{ width: '190px' }}
                    value={filterKegiatanAspek}
                    onChange={(e) => setFilterKegiatanAspek(e.target.value)}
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
                    style={{ width: '150px' }}
                    value={filterKegiatanTingkat}
                    onChange={(e) => setFilterKegiatanTingkat(e.target.value)}
                  >
                    <option value="">Semua Tingkat</option>
                    <option value="mudah">Mudah</option>
                    <option value="sedang">Sedang</option>
                    <option value="sulit">Sulit</option>
                  </select>
                </div>
              </div>
              <div className="theme-card-body">
                {kegiatanList.length === 0 ? (
                  <EmptyState
                    icon="fa-puzzle-piece"
                    title="Belum ada kegiatan pembelajaran"
                  />
                ) : (
                  <div className="theme-table-wrapper">
                    <table className="theme-table">
                      <thead>
                        <tr>
                          <th>Nama Kegiatan</th>
                          <th>Aspek Terkait</th>
                          <th>Tingkat</th>
                          <th>Status</th>
                          <th>Aksi</th>
                        </tr>
                      </thead>
                      <tbody>
                        {kegiatanList.map((k) => (
                          <tr key={k.id_kegiatan}>
                            <td>
                              <div className="fw-bold text-dark">
                                {k.nama_kegiatan}
                              </div>
                              <div className="small text-muted">
                                {k.tujuan_pembelajaran ||
                                  k.deskripsi_kegiatan ||
                                  '-'}
                              </div>
                            </td>
                            <td>
                              <div className="d-flex flex-wrap gap-1">
                                {(k.aspek || []).map((a) => (
                                  <span
                                    key={a.id_aspek}
                                    className="badge bg-light text-dark border"
                                  >
                                    {a.nama_aspek}
                                  </span>
                                ))}
                              </div>
                            </td>
                            <td>
                              <KesulitanBadge tingkat={k.tingkat_kesulitan} />
                            </td>
                            <td>
                              <StatusAktifBadge active={k.is_active} />
                            </td>
                            <td>
                              <button
                                type="button"
                                className="btn-theme btn-theme-outline btn-sm-action"
                                onClick={() =>
                                  openKegiatanDetail(k.id_kegiatan)
                                }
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
          )}
        </>
      )}

      {/* MODAL DETAIL PENILAIAN (READ-ONLY) */}
      {penilaianModal && (
        <div
          className="theme-modal-backdrop"
          onClick={() => setPenilaianModal(null)}
        >
          <div
            className="theme-modal"
            style={{ maxWidth: '840px' }}
            onClick={(e) => e.stopPropagation()}
          >
            <div className="theme-modal-header">
              <h4>
                <i className="fas fa-clipboard-check" /> Detail Penilaian (Read-Only)
              </h4>
              <button
                type="button"
                className="theme-modal-close"
                onClick={() => setPenilaianModal(null)}
              >
                <i className="fas fa-times" />
              </button>
            </div>
            <div className="theme-modal-body">
              <div className="p-3 rounded-3 bg-light border mb-3 d-flex justify-content-between flex-wrap gap-2">
                <div>
                  <strong className="text-dark">
                    {penilaianModal.nama_anak_snapshot || '-'}
                  </strong>
                  <div className="small text-muted">
                    Kelas: {penilaianModal.nama_kelas_snapshot || '-'} · Guru:{' '}
                    {penilaianModal.nama_guru_penilai || '-'}
                  </div>
                </div>
                <div className="text-end">
                  <span className="badge-theme badge-orange me-1">
                    v{penilaianModal.versi}
                  </span>
                  <span className="badge-theme badge-green">
                    {formatTanggalId(penilaianModal.tanggal_nilai)}
                  </span>
                </div>
              </div>

              <div className="row g-2 mb-3">
                {(penilaianModal.details || []).map((d) => (
                  <div className="col-md-6" key={d.id_detail || d.id_aspek}>
                    <div className="p-2 rounded border h-100">
                      <div className="fw-bold small text-dark mb-1">
                        {d.nama_aspek_snapshot}
                      </div>
                      <ScoreBar nilai={d.nilai} />
                      {d.indikator_teramati?.length > 0 && (
                        <ul className="small text-muted mt-2 mb-1 ps-3">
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

              <div className="p-2 rounded bg-light border small mb-3">
                <strong>Catatan Umum:</strong>{' '}
                {penilaianModal.catatan_umum || '-'}
              </div>

              {(penilaianModal.logs || []).length > 0 && (
                <div>
                  <h6 className="fw-bold text-dark mb-2">
                    <i className="fas fa-history me-1 text-success" /> Riwayat
                    Revisi ({penilaianModal.logs.length})
                  </h6>
                  <div className="d-flex flex-column gap-2">
                    {penilaianModal.logs.map((log) => (
                      <div
                        key={log.id_log}
                        className="p-2 rounded border bg-light small"
                      >
                        <div className="d-flex justify-content-between">
                          <span className="badge-theme badge-dark-green">
                            Versi {log.versi_sebelumnya}
                          </span>
                          <span className="text-muted">
                            {log.nama_guru_pengubah || '-'} ·{' '}
                            {formatWaktuId(log.diubah_pada)}
                          </span>
                        </div>
                        <div className="mt-1">
                          <strong>Alasan:</strong>{' '}
                          {log.alasan_perubahan || '-'}
                        </div>
                      </div>
                    ))}
                  </div>
                </div>
              )}
            </div>
            <div className="theme-modal-footer">
              <button
                type="button"
                className="btn-theme btn-theme-outline"
                onClick={() => setPenilaianModal(null)}
              >
                Tutup
              </button>
            </div>
          </div>
        </div>
      )}

      {/* MODAL RUBRIK ASPEK (READ-ONLY) */}
      {aspekModal && (
        <div
          className="theme-modal-backdrop"
          onClick={() => setAspekModal(null)}
        >
          <div className="theme-modal" onClick={(e) => e.stopPropagation()}>
            <div className="theme-modal-header">
              <h4>
                <i className="fas fa-book-open" /> Rubrik {aspekModal.nama_aspek}
              </h4>
              <button
                type="button"
                className="theme-modal-close"
                onClick={() => setAspekModal(null)}
              >
                <i className="fas fa-times" />
              </button>
            </div>
            <div className="theme-modal-body">
              <p className="small text-muted mb-2">
                {aspekModal.deskripsi || '-'}
              </p>
              <div className="p-2 rounded bg-light border small mb-3">
                <strong>Pedoman:</strong>{' '}
                {aspekModal.pedoman_penilaian || '-'}
              </div>
              {aspekModal.rubrik && typeof aspekModal.rubrik === 'object' ? (
                <div className="d-flex flex-column gap-2">
                  {Object.entries(aspekModal.rubrik).map(([k, v]) => (
                    <div key={k} className="p-2 rounded border small">
                      <strong className="text-capitalize">
                        {k.replace(/_/g, ' ')}:
                      </strong>{' '}
                      {String(v || '-')}
                    </div>
                  ))}
                </div>
              ) : (
                <p className="small text-muted mb-0">
                  Belum ada detail rubrik tertulis.
                </p>
              )}
            </div>
            <div className="theme-modal-footer">
              <button
                type="button"
                className="btn-theme btn-theme-outline"
                onClick={() => setAspekModal(null)}
              >
                Tutup
              </button>
            </div>
          </div>
        </div>
      )}

      {/* MODAL DETAIL KEGIATAN (READ-ONLY) */}
      {kegiatanModal && (
        <div
          className="theme-modal-backdrop"
          onClick={() => setKegiatanModal(null)}
        >
          <div
            className="theme-modal"
            style={{ maxWidth: '760px' }}
            onClick={(e) => e.stopPropagation()}
          >
            <div className="theme-modal-header">
              <h4>
                <i className="fas fa-puzzle-piece" />{' '}
                {kegiatanModal.nama_kegiatan}
              </h4>
              <button
                type="button"
                className="theme-modal-close"
                onClick={() => setKegiatanModal(null)}
              >
                <i className="fas fa-times" />
              </button>
            </div>
            <div className="theme-modal-body">
              <div className="d-flex flex-wrap gap-2 mb-3">
                <KesulitanBadge tingkat={kegiatanModal.tingkat_kesulitan} />
                <StatusAktifBadge active={kegiatanModal.is_active} />
                {(kegiatanModal.aspek || []).map((a) => (
                  <span key={a.id_aspek} className="badge-theme badge-dark-green">
                    {a.nama_aspek}
                  </span>
                ))}
              </div>
              <div className="small d-flex flex-column gap-2">
                <div>
                  <strong>Deskripsi:</strong>{' '}
                  {kegiatanModal.deskripsi_kegiatan || '-'}
                </div>
                <div>
                  <strong>Tujuan Pembelajaran:</strong>{' '}
                  {kegiatanModal.tujuan_pembelajaran || '-'}
                </div>
                <div>
                  <strong>Indikator yang Dilatih:</strong>{' '}
                  {kegiatanModal.indikator_dilatih || '-'}
                </div>
                <div>
                  <strong>Alat & Bahan:</strong>{' '}
                  {kegiatanModal.alat_bahan || '-'}
                </div>
                <div>
                  <strong>Langkah Pelaksanaan:</strong>{' '}
                  <div className="mt-1 p-2 rounded bg-light border white-space-pre-line">
                    {kegiatanModal.langkah_pelaksanaan || '-'}
                  </div>
                </div>
                <div>
                  <strong>Hasil yang Diharapkan:</strong>{' '}
                  {kegiatanModal.hasil_diharapkan || '-'}
                </div>
              </div>
            </div>
            <div className="theme-modal-footer">
              <button
                type="button"
                className="btn-theme btn-theme-outline"
                onClick={() => setKegiatanModal(null)}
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

