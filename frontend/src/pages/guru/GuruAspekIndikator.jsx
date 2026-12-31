import React, { useEffect, useState, useCallback } from 'react';
import Layout from '../../components/Layout';
import api from '../../services/api';
import { sweetConfirm } from '../../utils/sweetAlert';
import {
  AlertMessage,
  LoadingState,
  EmptyState,
  StatusAktifBadge,
  formatTanggalId,
} from '../../components/ModulHelpers';

const DEFAULT_RUBRIK_KEYS = [
  { key: 'mulai_berkembang', label: 'Mulai Berkembang (MB)' },
  { key: 'berkembang_sesuai_harapan', label: 'Berkembang Sesuai Harapan (BSH)' },
  { key: 'berkembang_sangat_baik', label: 'Berkembang Sangat Baik (BSB)' },
];

export default function GuruAspekIndikator() {
  const [activeTab, setActiveTab] = useState('aspek');
  const [message, setMessage] = useState({ type: '', text: '' });
  const [loading, setLoading] = useState(true);

  // Data states
  const [aspekList, setAspekList] = useState([]);
  const [indikatorList, setIndikatorList] = useState([]);
  const [periodeList, setPeriodeList] = useState([]);

  // Filter states for Indikator
  const [filterAspekId, setFilterAspekId] = useState('');
  const [showInactiveIndikator, setShowInactiveIndikator] = useState(true);

  // Modal: Edit Aspek / Rubrik
  const [aspekModal, setAspekModal] = useState(null);
  const [aspekSaving, setAspekSaving] = useState(false);

  // Modal: Indikator Add / Edit
  const [indikatorModal, setIndikatorModal] = useState(null);
  const [indikatorSaving, setIndikatorSaving] = useState(false);

  // Modal: Periode Add / Edit
  const [periodeModal, setPeriodeModal] = useState(null);
  const [periodeSaving, setPeriodeSaving] = useState(false);

  const loadAllData = useCallback(async () => {
    setLoading(true);
    try {
      const [resAspek, resInd, resPer] = await Promise.all([
        api.get('/guru/modul3/aspek'),
        api.get('/guru/modul3/indikator', {
          id_aspek: filterAspekId || undefined,
          include_inactive: showInactiveIndikator ? 1 : 0,
        }),
        api.get('/guru/modul3/periode'),
      ]);
      setAspekList(resAspek.aspek || []);
      setIndikatorList(resInd.indikator || []);
      setPeriodeList(resPer.periode || []);
    } catch (err) {
      setMessage({
        type: 'error',
        text: err.message || 'Gagal memuat data aspek, indikator, dan periode.',
      });
    } finally {
      setLoading(false);
    }
  }, [filterAspekId, showInactiveIndikator]);

  useEffect(() => {
    loadAllData();
  }, [loadAllData]);

  // ── ASPEK & RUBRIK HANDLERS ────────────────────────────────────────────────
  const openEditAspek = async (aspek) => {
    setMessage({ type: '', text: '' });
    const rawRubrik =
      aspek.rubrik && typeof aspek.rubrik === 'object' ? { ...aspek.rubrik } : {};
    DEFAULT_RUBRIK_KEYS.forEach(({ key }) => {
      if (!(key in rawRubrik)) rawRubrik[key] = '';
    });
    setAspekModal({
      id_aspek: aspek.id_aspek,
      kode_aspek: aspek.kode_aspek,
      nama_aspek: aspek.nama_aspek || '',
      deskripsi: aspek.deskripsi || '',
      pedoman_penilaian: aspek.pedoman_penilaian || '',
      rubrik: rawRubrik,
      catatan_perubahan: '',
      is_wajib: Number(aspek.is_wajib) === 1,
    });
  };

  const handleSaveAspek = async (e) => {
    e.preventDefault();
    if (!aspekModal) return;
    if (!aspekModal.nama_aspek.trim()) {
      setMessage({ type: 'error', text: 'Nama aspek wajib diisi.' });
      return;
    }
    setAspekSaving(true);
    setMessage({ type: '', text: '' });

    const cleanedRubrik = {};
    Object.entries(aspekModal.rubrik || {}).forEach(([k, v]) => {
      if (String(v || '').trim() !== '') {
        cleanedRubrik[k] = String(v).trim();
      }
    });

    try {
      const res = await api.put(`/guru/modul3/aspek/${aspekModal.id_aspek}`, {
        nama_aspek: aspekModal.nama_aspek.trim(),
        deskripsi: aspekModal.deskripsi,
        pedoman_penilaian: aspekModal.pedoman_penilaian,
        rubrik: cleanedRubrik,
        catatan_perubahan: aspekModal.catatan_perubahan,
      });
      setMessage({
        type: 'success',
        text: res.message || 'Deskripsi & rubrik aspek berhasil diperbarui.',
      });
      setAspekModal(null);
      loadAllData();
    } catch (err) {
      setMessage({
        type: 'error',
        text: err.message || 'Gagal menyimpan perubahan aspek.',
      });
    } finally {
      setAspekSaving(false);
    }
  };

  // ── INDIKATOR HANDLERS ─────────────────────────────────────────────────────
  const openAddIndikator = () => {
    setMessage({ type: '', text: '' });
    setIndikatorModal({
      mode: 'add',
      id_indikator: null,
      id_aspek: filterAspekId || (aspekList[0]?.id_aspek ? String(aspekList[0].id_aspek) : ''),
      nama_indikator: '',
      contoh_kegiatan: '',
      kriteria_rubrik: '',
      urutan: 1,
      is_active: 1,
    });
  };

  const openEditIndikator = (ind) => {
    setMessage({ type: '', text: '' });
    setIndikatorModal({
      mode: 'edit',
      id_indikator: ind.id_indikator,
      id_aspek: String(ind.id_aspek),
      nama_indikator: ind.nama_indikator || '',
      contoh_kegiatan: ind.contoh_kegiatan || '',
      kriteria_rubrik: ind.kriteria_rubrik || '',
      urutan: Number(ind.urutan || 1),
      is_active: Number(ind.is_active ?? 1),
    });
  };

  const handleSaveIndikator = async (e) => {
    e.preventDefault();
    if (!indikatorModal) return;
    if (!indikatorModal.id_aspek || !indikatorModal.nama_indikator.trim()) {
      setMessage({ type: 'error', text: 'Aspek perkembangan dan nama indikator wajib diisi.' });
      return;
    }

    setIndikatorSaving(true);
    setMessage({ type: '', text: '' });

    const payload = {
      id_aspek: Number(indikatorModal.id_aspek),
      nama_indikator: indikatorModal.nama_indikator.trim(),
      contoh_kegiatan: indikatorModal.contoh_kegiatan,
      kriteria_rubrik: indikatorModal.kriteria_rubrik,
      urutan: Number(indikatorModal.urutan) || 1,
      is_active: Number(indikatorModal.is_active) ? 1 : 0,
    };

    try {
      const res =
        indikatorModal.mode === 'add'
          ? await api.post('/guru/modul3/indikator', payload)
          : await api.put(`/guru/modul3/indikator/${indikatorModal.id_indikator}`, payload);

      setMessage({
        type: 'success',
        text: res.message || 'Indikator perkembangan berhasil disimpan.',
      });
      setIndikatorModal(null);
      loadAllData();
    } catch (err) {
      setMessage({
        type: 'error',
        text: err.message || 'Gagal menyimpan indikator.',
      });
    } finally {
      setIndikatorSaving(false);
    }
  };

  const handleToggleIndikator = async (ind) => {
    const nextActive = Number(ind.is_active) === 1 ? 0 : 1;
    setMessage({ type: '', text: '' });
    try {
      const res = await api.patch(`/guru/modul3/indikator/${ind.id_indikator}/status`, {
        is_active: nextActive,
      });
      setMessage({
        type: 'success',
        text: res.message || `Indikator berhasil ${nextActive ? 'diaktifkan' : 'dinonaktifkan'}.`,
      });
      loadAllData();
    } catch (err) {
      setMessage({
        type: 'error',
        text: err.message || 'Gagal mengubah status indikator.',
      });
    }
  };

  const handleDeleteIndikator = async (ind) => {
    const ok = await sweetConfirm({
      title: 'Hapus Indikator?',
      text: `Hapus indikator "${ind.nama_indikator}"?`,
      icon: 'danger',
      confirmText: 'Ya, Hapus',
    });
    if (!ok) return;
    setMessage({ type: '', text: '' });
    try {
      const res = await api.delete(`/guru/modul3/indikator/${ind.id_indikator}`);
      setMessage({
        type: 'success',
        text: res.message || 'Indikator berhasil dihapus.',
      });
      loadAllData();
    } catch (err) {
      setMessage({
        type: 'error',
        text: err.message || 'Indikator tidak dapat dihapus.',
      });
    }
  };

  // ── PERIODE HANDLERS ───────────────────────────────────────────────────────
  const openAddPeriode = () => {
    const today = new Date().toISOString().slice(0, 10);
    setMessage({ type: '', text: '' });
    setPeriodeModal({
      mode: 'add',
      id_periode: null,
      nama_periode: '',
      tahun_ajaran: '2026/2027',
      semester: 'Ganjil',
      jenis_periode: 'Bulanan',
      tanggal_mulai: today,
      tanggal_selesai: today,
      keterangan: '',
      is_active: 1,
    });
  };

  const openEditPeriode = (p) => {
    setMessage({ type: '', text: '' });
    setPeriodeModal({
      mode: 'edit',
      id_periode: p.id_periode,
      nama_periode: p.nama_periode || '',
      tahun_ajaran: p.tahun_ajaran || '2026/2027',
      semester: p.semester || 'Ganjil',
      jenis_periode: p.jenis_periode || 'Bulanan',
      tanggal_mulai: p.tanggal_mulai || '',
      tanggal_selesai: p.tanggal_selesai || '',
      keterangan: p.keterangan || '',
      is_active: Number(p.is_active ?? 1),
    });
  };

  const handleSavePeriode = async (e) => {
    e.preventDefault();
    if (!periodeModal) return;
    if (!periodeModal.nama_periode.trim() || !periodeModal.tahun_ajaran.trim()) {
      setMessage({ type: 'error', text: 'Nama periode dan tahun ajaran wajib diisi.' });
      return;
    }
    if (periodeModal.tanggal_mulai > periodeModal.tanggal_selesai) {
      setMessage({ type: 'error', text: 'Tanggal mulai tidak boleh melebihi tanggal selesai.' });
      return;
    }

    setPeriodeSaving(true);
    setMessage({ type: '', text: '' });

    const payload = {
      nama_periode: periodeModal.nama_periode.trim(),
      tahun_ajaran: periodeModal.tahun_ajaran.trim(),
      semester: periodeModal.semester,
      jenis_periode: periodeModal.jenis_periode,
      tanggal_mulai: periodeModal.tanggal_mulai,
      tanggal_selesai: periodeModal.tanggal_selesai,
      keterangan: periodeModal.keterangan,
      is_active: Number(periodeModal.is_active) ? 1 : 0,
    };

    try {
      const res =
        periodeModal.mode === 'add'
          ? await api.post('/guru/modul3/periode', payload)
          : await api.put(`/guru/modul3/periode/${periodeModal.id_periode}`, payload);
      setMessage({
        type: 'success',
        text: res.message || 'Periode penilaian berhasil disimpan.',
      });
      setPeriodeModal(null);
      loadAllData();
    } catch (err) {
      setMessage({
        type: 'error',
        text: err.message || 'Gagal menyimpan periode penilaian.',
      });
    } finally {
      setPeriodeSaving(false);
    }
  };

  const handleDeletePeriode = async (p) => {
    const ok = await sweetConfirm({
      title: 'Hapus Periode?',
      text: `Hapus periode "${p.nama_periode}"?`,
      icon: 'danger',
      confirmText: 'Ya, Hapus',
    });
    if (!ok) return;
    setMessage({ type: '', text: '' });
    try {
      const res = await api.delete(`/guru/modul3/periode/${p.id_periode}`);
      setMessage({
        type: 'success',
        text: res.message || 'Periode penilaian berhasil dihapus.',
      });
      loadAllData();
    } catch (err) {
      setMessage({
        type: 'error',
        text: err.message || 'Periode penilaian tidak dapat dihapus.',
      });
    }
  };

  return (
    <Layout title="Manajemen Aspek, Indikator & Periode">
      <div className="page-header-card">
        <div>
          <h1 className="page-header-title">
            <i className="fas fa-layer-group" />
            <span>Manajemen Aspek, Indikator &amp; Periode Penilaian</span>
          </h1>
          <p className="page-header-desc">
            Kelola deskripsi serta rubrik 7 aspek perkembangan wajib, indikator pengamatan, dan
            periode penilaian secara langsung.
          </p>
        </div>
        <span className="badge-theme badge-green">
          <i className="fas fa-shield-alt" /> 7 Aspek Wajib Terlindungi
        </span>
      </div>

      <AlertMessage message={message} onClose={() => setMessage({ type: '', text: '' })} />

      {/* Tab Navigation */}
      <div className="d-flex gap-2 mb-4 flex-wrap">
        <button
          type="button"
          className={activeTab === 'aspek' ? 'btn-theme btn-theme-orange' : 'btn-theme btn-theme-outline'}
          onClick={() => setActiveTab('aspek')}
        >
          <i className="fas fa-cubes" /> 7 Aspek &amp; Rubrik ({aspekList.length})
        </button>
        <button
          type="button"
          className={activeTab === 'indikator' ? 'btn-theme btn-theme-orange' : 'btn-theme btn-theme-outline'}
          onClick={() => setActiveTab('indikator')}
        >
          <i className="fas fa-tasks" /> Indikator Perkembangan ({indikatorList.length})
        </button>
        <button
          type="button"
          className={activeTab === 'periode' ? 'btn-theme btn-theme-orange' : 'btn-theme btn-theme-outline'}
          onClick={() => setActiveTab('periode')}
        >
          <i className="fas fa-calendar-alt" /> Periode Penilaian ({periodeList.length})
        </button>
      </div>

      {loading ? (
        <div className="theme-card">
          <LoadingState label="Memuat aspek, indikator, dan periode..." />
        </div>
      ) : (
        <>
          {/* TAB 1: ASPEK & RUBRIK */}
          {activeTab === 'aspek' && (
            <div className="theme-card">
              <div className="theme-card-header">
                <h3 className="theme-card-title">
                  <i className="fas fa-cubes" />
                  <span>Tujuh Aspek Perkembangan Utama</span>
                </h3>
                <small className="text-muted">
                  Ketujuh aspek wajib selalu aktif dan terlindungi dari penghapusan.
                </small>
              </div>

              {aspekList.length === 0 ? (
                <EmptyState
                  icon="fa-cubes"
                  title="Data aspek perkembangan belum tersedia"
                  desc="Hubungi administrator sistem apabila 7 aspek wajib belum terisi."
                />
              ) : (
                <div className="row g-3">
                  {aspekList.map((a) => (
                    <div className="col-md-6" key={a.id_aspek}>
                      <div
                        className="p-3 rounded-3 h-100 d-flex flex-column justify-content-between"
                        style={{
                          background: 'var(--green-bg)',
                          border: '1px solid var(--green-soft)',
                        }}
                      >
                        <div>
                          <div className="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <div>
                              <span className="badge-theme badge-dark-green me-2">
                                #{a.urutan}
                              </span>
                              <strong className="text-dark fs-6">{a.nama_aspek}</strong>
                              <div className="small text-muted mt-1">
                                Kode: <code>{a.kode_aspek}</code> ·{' '}
                                <strong>{a.jumlah_indikator_aktif ?? 0}</strong> indikator aktif
                              </div>
                            </div>
                            {Number(a.is_wajib) === 1 && (
                              <span className="badge-theme badge-green" title="Aspek inti tidak dapat dihapus atau dinonaktifkan">
                                <i className="fas fa-lock" /> Aspek Wajib
                              </span>
                            )}
                          </div>

                          <p className="small text-body mb-2">
                            <strong>Deskripsi:</strong> {a.deskripsi || '-'}
                          </p>
                          <p className="small text-muted mb-2">
                            <strong>Pedoman Penilaian:</strong> {a.pedoman_penilaian || '-'}
                          </p>

                          {a.rubrik && Object.keys(a.rubrik).length > 0 && (
                            <div className="bg-white rounded-2 p-2 border mb-3">
                              <div className="small fw-bold text-success mb-1">
                                Ringkasan Rubrik Observasi:
                              </div>
                              {Object.entries(a.rubrik).map(([k, val]) => (
                                <div key={k} className="small text-dark mb-1">
                                  <span className="fw-semibold text-capitalize">
                                    {k.replace(/_/g, ' ')}:
                                  </span>{' '}
                                  {String(val)}
                                </div>
                              ))}
                            </div>
                          )}
                        </div>

                        <div className="d-flex justify-content-end pt-2 border-top">
                          <button
                            type="button"
                            className="btn-theme btn-theme-green btn-sm-action"
                            onClick={() => openEditAspek(a)}
                          >
                            <i className="fas fa-edit" /> Ubah Deskripsi &amp; Rubrik
                          </button>
                        </div>
                      </div>
                    </div>
                  ))}
                </div>
              )}
            </div>
          )}

          {/* TAB 2: INDIKATOR PERKEMBANGAN */}
          {activeTab === 'indikator' && (
            <div className="theme-card">
              <div className="theme-card-header">
                <h3 className="theme-card-title">
                  <i className="fas fa-tasks" />
                  <span>Daftar Indikator Pengamatan</span>
                </h3>
                <div className="d-flex flex-wrap align-items-center gap-2">
                  <select
                    className="form-select-theme"
                    style={{ width: '210px' }}
                    value={filterAspekId}
                    onChange={(e) => setFilterAspekId(e.target.value)}
                  >
                    <option value="">Semua Aspek (7 Aspek)</option>
                    {aspekList.map((a) => (
                      <option key={a.id_aspek} value={a.id_aspek}>
                        {a.urutan}. {a.nama_aspek}
                      </option>
                    ))}
                  </select>
                  <label className="d-flex align-items-center gap-1 small fw-semibold text-dark px-2">
                    <input
                      type="checkbox"
                      checked={showInactiveIndikator}
                      onChange={(e) => setShowInactiveIndikator(e.target.checked)}
                    />
                    Tampilkan Nonaktif
                  </label>
                  <button
                    type="button"
                    className="btn-theme btn-theme-orange"
                    onClick={openAddIndikator}
                  >
                    <i className="fas fa-plus" /> Tambah Indikator
                  </button>
                </div>
              </div>

              {indikatorList.length === 0 ? (
                <EmptyState
                  icon="fa-tasks"
                  title="Belum ada indikator ditemukan"
                  desc="Tambahkan indikator pengamatan untuk aspek perkembangan yang dipilih."
                  action={
                    <button
                      type="button"
                      className="btn-theme btn-theme-orange"
                      onClick={openAddIndikator}
                    >
                      <i className="fas fa-plus" /> Tambah Indikator Pertama
                    </button>
                  }
                />
              ) : (
                <div className="theme-table-wrapper">
                  <table className="theme-table">
                    <thead>
                      <tr>
                        <th>Aspek</th>
                        <th>Nama Indikator</th>
                        <th>Contoh Kegiatan &amp; Kriteria</th>
                        <th>Status</th>
                        <th>Aksi</th>
                      </tr>
                    </thead>
                    <tbody>
                      {indikatorList.map((ind) => (
                        <tr key={ind.id_indikator}>
                          <td className="text-nowrap">
                            <span className="badge-theme badge-dark-green">
                              {ind.nama_aspek}
                            </span>
                          </td>
                          <td>
                            <div className="fw-bold text-dark">{ind.nama_indikator}</div>
                            <small className="text-muted">Urutan #{ind.urutan}</small>
                          </td>
                          <td>
                            <div className="small text-dark">
                              {ind.contoh_kegiatan || <span className="text-muted">-</span>}
                            </div>
                            {ind.kriteria_rubrik && (
                              <div className="small text-muted fst-italic mt-1">
                                Rubrik: {ind.kriteria_rubrik}
                              </div>
                            )}
                          </td>
                          <td>
                            <StatusAktifBadge active={ind.is_active} />
                            {ind.digunakan && (
                              <div className="small text-warning fw-semibold mt-1">
                                <i className="fas fa-link me-1" />
                                Dipakai: {(ind.alasan_terpakai || []).join(', ')}
                              </div>
                            )}
                          </td>
                          <td className="text-nowrap">
                            <div className="d-flex gap-1 flex-wrap">
                              <button
                                type="button"
                                className="btn-theme btn-theme-outline btn-sm-action"
                                onClick={() => openEditIndikator(ind)}
                                title="Ubah Indikator"
                              >
                                <i className="fas fa-edit" />
                              </button>
                              <button
                                type="button"
                                className={`btn-theme btn-sm-action ${
                                  Number(ind.is_active) === 1
                                    ? 'btn-theme-orange'
                                    : 'btn-theme-green'
                                }`}
                                onClick={() => handleToggleIndikator(ind)}
                                title={
                                  Number(ind.is_active) === 1
                                    ? 'Nonaktifkan Indikator'
                                    : 'Aktifkan Indikator'
                                }
                              >
                                <i
                                  className={`fas ${
                                    Number(ind.is_active) === 1
                                      ? 'fa-toggle-on'
                                      : 'fa-toggle-off'
                                  }`}
                                />{' '}
                                {Number(ind.is_active) === 1 ? 'Nonaktifkan' : 'Aktifkan'}
                              </button>
                              <button
                                type="button"
                                className="btn-theme btn-theme-danger btn-sm-action"
                                disabled={ind.bisa_dihapus === false}
                                title={
                                  ind.bisa_dihapus === false
                                    ? 'Indikator sedang digunakan dan tidak boleh dihapus'
                                    : 'Hapus Indikator'
                                }
                                onClick={() => handleDeleteIndikator(ind)}
                              >
                                <i className="fas fa-trash" />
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
          )}

          {/* TAB 3: PERIODE PENILAIAN */}
          {activeTab === 'periode' && (
            <div className="theme-card">
              <div className="theme-card-header">
                <h3 className="theme-card-title">
                  <i className="fas fa-calendar-alt" />
                  <span>Periode Penilaian</span>
                </h3>
                <button
                  type="button"
                  className="btn-theme btn-theme-orange"
                  onClick={openAddPeriode}
                >
                  <i className="fas fa-plus" /> Tambah Periode
                </button>
              </div>

              {periodeList.length === 0 ? (
                <EmptyState
                  icon="fa-calendar-times"
                  title="Belum ada periode penilaian"
                  desc="Buat periode penilaian baru agar pencatatan perkembangan anak tersusun per semester atau bulan."
                />
              ) : (
                <div className="theme-table-wrapper">
                  <table className="theme-table">
                    <thead>
                      <tr>
                        <th>Nama Periode</th>
                        <th>Tahun Ajaran &amp; Semester</th>
                        <th>Jenis</th>
                        <th>Rentang Tanggal</th>
                        <th>Penggunaan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                      </tr>
                    </thead>
                    <tbody>
                      {periodeList.map((p) => (
                        <tr key={p.id_periode}>
                          <td>
                            <div className="fw-bold text-dark">{p.nama_periode}</div>
                            {p.keterangan && (
                              <small className="text-muted">{p.keterangan}</small>
                            )}
                          </td>
                          <td>
                            {p.tahun_ajaran} · <strong>{p.semester}</strong>
                          </td>
                          <td>{p.jenis_periode}</td>
                          <td className="text-nowrap">
                            {formatTanggalId(p.tanggal_mulai)} s/d{' '}
                            {formatTanggalId(p.tanggal_selesai)}
                          </td>
                          <td>
                            <span className="badge-theme badge-green">
                              {p.jumlah_penilaian ?? 0} penilaian
                            </span>
                          </td>
                          <td>
                            <StatusAktifBadge active={p.is_active} />
                          </td>
                          <td className="text-nowrap">
                            <div className="d-flex gap-1">
                              <button
                                type="button"
                                className="btn-theme btn-theme-outline btn-sm-action"
                                onClick={() => openEditPeriode(p)}
                              >
                                <i className="fas fa-edit" />
                              </button>
                              <button
                                type="button"
                                className="btn-theme btn-theme-danger btn-sm-action"
                                disabled={p.bisa_dihapus === false}
                                title={
                                  p.bisa_dihapus === false
                                    ? 'Periode sudah dipakai di riwayat penilaian'
                                    : 'Hapus Periode'
                                }
                                onClick={() => handleDeletePeriode(p)}
                              >
                                <i className="fas fa-trash" />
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
          )}
        </>
      )}

      {/* MODAL EDIT ASPEK & RUBRIK */}
      {aspekModal && (
        <div className="theme-modal-backdrop" onClick={() => setAspekModal(null)}>
          <div className="theme-modal" onClick={(e) => e.stopPropagation()}>
            <div className="theme-modal-header">
              <h4>
                <i className="fas fa-edit" /> Kelola Aspek &amp; Rubrik
              </h4>
              <button
                type="button"
                className="theme-modal-close"
                onClick={() => setAspekModal(null)}
              >
                <i className="fas fa-times" />
              </button>
            </div>
            <form onSubmit={handleSaveAspek}>
              <div className="theme-modal-body">
                <div className="mb-3">
                  <label className="form-label-theme">Nama Aspek Perkembangan *</label>
                  <input
                    type="text"
                    className="form-control-theme"
                    value={aspekModal.nama_aspek}
                    onChange={(e) =>
                      setAspekModal({ ...aspekModal, nama_aspek: e.target.value })
                    }
                    required
                  />
                </div>
                <div className="mb-3">
                  <label className="form-label-theme">Deskripsi Aspek</label>
                  <textarea
                    rows="2"
                    className="form-control-theme"
                    value={aspekModal.deskripsi}
                    onChange={(e) =>
                      setAspekModal({ ...aspekModal, deskripsi: e.target.value })
                    }
                  />
                </div>
                <div className="mb-3">
                  <label className="form-label-theme">Pedoman Penilaian Guru</label>
                  <textarea
                    rows="2"
                    className="form-control-theme"
                    value={aspekModal.pedoman_penilaian}
                    onChange={(e) =>
                      setAspekModal({
                        ...aspekModal,
                        pedoman_penilaian: e.target.value,
                      })
                    }
                  />
                </div>
                <div className="mb-3">
                  <label className="form-label-theme">Kriteria Rubrik per Tingkat Capaian</label>
                  {Object.keys(aspekModal.rubrik || {}).map((k) => {
                    const matched = DEFAULT_RUBRIK_KEYS.find((d) => d.key === k);
                    return (
                      <div key={k} className="mb-2">
                        <small className="fw-semibold text-muted d-block mb-1">
                          {matched ? matched.label : k.replace(/_/g, ' ')}
                        </small>
                        <input
                          type="text"
                          className="form-control-theme"
                          value={aspekModal.rubrik[k] || ''}
                          onChange={(e) =>
                            setAspekModal({
                              ...aspekModal,
                              rubrik: {
                                ...aspekModal.rubrik,
                                [k]: e.target.value,
                              },
                            })
                          }
                        />
                      </div>
                    );
                  })}
                </div>
                <div>
                  <label className="form-label-theme">Catatan Perubahan (Opsional)</label>
                  <input
                    type="text"
                    className="form-control-theme"
                    placeholder="Contoh: Penyesuaian contoh observasi semester genap"
                    value={aspekModal.catatan_perubahan}
                    onChange={(e) =>
                      setAspekModal({
                        ...aspekModal,
                        catatan_perubahan: e.target.value,
                      })
                    }
                  />
                </div>
              </div>
              <div className="theme-modal-footer">
                <button
                  type="button"
                  className="btn-theme btn-theme-outline"
                  onClick={() => setAspekModal(null)}
                >
                  Batal
                </button>
                <button
                  type="submit"
                  className="btn-theme btn-theme-orange"
                  disabled={aspekSaving}
                >
                  <i className="fas fa-save" />{' '}
                  {aspekSaving ? 'Menyimpan...' : 'Simpan Perubahan'}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}

      {/* MODAL ADD / EDIT INDIKATOR */}
      {indikatorModal && (
        <div className="theme-modal-backdrop" onClick={() => setIndikatorModal(null)}>
          <div className="theme-modal" onClick={(e) => e.stopPropagation()}>
            <div className="theme-modal-header">
              <h4>
                <i className="fas fa-tasks" />{' '}
                {indikatorModal.mode === 'add' ? 'Tambah Indikator Baru' : 'Ubah Indikator'}
              </h4>
              <button
                type="button"
                className="theme-modal-close"
                onClick={() => setIndikatorModal(null)}
              >
                <i className="fas fa-times" />
              </button>
            </div>
            <form onSubmit={handleSaveIndikator}>
              <div className="theme-modal-body">
                <div className="row g-3">
                  <div className="col-md-8">
                    <label className="form-label-theme">Aspek Perkembangan *</label>
                    <select
                      className="form-select-theme"
                      value={indikatorModal.id_aspek}
                      onChange={(e) =>
                        setIndikatorModal({ ...indikatorModal, id_aspek: e.target.value })
                      }
                      required
                    >
                      <option value="">-- Pilih Aspek --</option>
                      {aspekList.map((a) => (
                        <option key={a.id_aspek} value={a.id_aspek}>
                          {a.urutan}. {a.nama_aspek}
                        </option>
                      ))}
                    </select>
                  </div>
                  <div className="col-md-4">
                    <label className="form-label-theme">Urutan</label>
                    <input
                      type="number"
                      min="1"
                      className="form-control-theme"
                      value={indikatorModal.urutan}
                      onChange={(e) =>
                        setIndikatorModal({ ...indikatorModal, urutan: e.target.value })
                      }
                    />
                  </div>
                  <div className="col-12">
                    <label className="form-label-theme">Nama Indikator Pengamatan *</label>
                    <input
                      type="text"
                      className="form-control-theme"
                      placeholder="Contoh: Mampu mengelompokkan benda berdasarkan warna dan bentuk"
                      value={indikatorModal.nama_indikator}
                      onChange={(e) =>
                        setIndikatorModal({
                          ...indikatorModal,
                          nama_indikator: e.target.value,
                        })
                      }
                      required
                    />
                  </div>
                  <div className="col-12">
                    <label className="form-label-theme">Contoh Kegiatan Pengamatan</label>
                    <textarea
                      rows="2"
                      className="form-control-theme"
                      value={indikatorModal.contoh_kegiatan}
                      onChange={(e) =>
                        setIndikatorModal({
                          ...indikatorModal,
                          contoh_kegiatan: e.target.value,
                        })
                      }
                    />
                  </div>
                  <div className="col-12">
                    <label className="form-label-theme">Kriteria Rubrik Indikator</label>
                    <textarea
                      rows="2"
                      className="form-control-theme"
                      value={indikatorModal.kriteria_rubrik}
                      onChange={(e) =>
                        setIndikatorModal({
                          ...indikatorModal,
                          kriteria_rubrik: e.target.value,
                        })
                      }
                    />
                  </div>
                  <div className="col-12">
                    <label className="d-flex align-items-center gap-2 fw-semibold">
                      <input
                        type="checkbox"
                        checked={Number(indikatorModal.is_active) === 1}
                        onChange={(e) =>
                          setIndikatorModal({
                            ...indikatorModal,
                            is_active: e.target.checked ? 1 : 0,
                          })
                        }
                      />
                      Indikator Aktif &amp; Siap Dipilih Saat Penilaian
                    </label>
                  </div>
                </div>
              </div>
              <div className="theme-modal-footer">
                <button
                  type="button"
                  className="btn-theme btn-theme-outline"
                  onClick={() => setIndikatorModal(null)}
                >
                  Batal
                </button>
                <button
                  type="submit"
                  className="btn-theme btn-theme-orange"
                  disabled={indikatorSaving}
                >
                  <i className="fas fa-save" />{' '}
                  {indikatorSaving ? 'Menyimpan...' : 'Simpan Indikator'}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}

      {/* MODAL ADD / EDIT PERIODE */}
      {periodeModal && (
        <div className="theme-modal-backdrop" onClick={() => setPeriodeModal(null)}>
          <div className="theme-modal" onClick={(e) => e.stopPropagation()}>
            <div className="theme-modal-header">
              <h4>
                <i className="fas fa-calendar-alt" />{' '}
                {periodeModal.mode === 'add' ? 'Tambah Periode Penilaian' : 'Ubah Periode Penilaian'}
              </h4>
              <button
                type="button"
                className="theme-modal-close"
                onClick={() => setPeriodeModal(null)}
              >
                <i className="fas fa-times" />
              </button>
            </div>
            <form onSubmit={handleSavePeriode}>
              <div className="theme-modal-body">
                <div className="row g-3">
                  <div className="col-md-8">
                    <label className="form-label-theme">Nama Periode *</label>
                    <input
                      type="text"
                      className="form-control-theme"
                      placeholder="Contoh: Triwulan 1 2026/2027"
                      value={periodeModal.nama_periode}
                      onChange={(e) =>
                        setPeriodeModal({ ...periodeModal, nama_periode: e.target.value })
                      }
                      required
                    />
                  </div>
                  <div className="col-md-4">
                    <label className="form-label-theme">Tahun Ajaran *</label>
                    <input
                      type="text"
                      className="form-control-theme"
                      value={periodeModal.tahun_ajaran}
                      onChange={(e) =>
                        setPeriodeModal({ ...periodeModal, tahun_ajaran: e.target.value })
                      }
                      required
                    />
                  </div>
                  <div className="col-md-6">
                    <label className="form-label-theme">Semester *</label>
                    <select
                      className="form-select-theme"
                      value={periodeModal.semester}
                      onChange={(e) =>
                        setPeriodeModal({ ...periodeModal, semester: e.target.value })
                      }
                    >
                      <option value="Ganjil">Ganjil</option>
                      <option value="Genap">Genap</option>
                    </select>
                  </div>
                  <div className="col-md-6">
                    <label className="form-label-theme">Jenis Periode *</label>
                    <select
                      className="form-select-theme"
                      value={periodeModal.jenis_periode}
                      onChange={(e) =>
                        setPeriodeModal({ ...periodeModal, jenis_periode: e.target.value })
                      }
                    >
                      <option value="Mingguan">Mingguan</option>
                      <option value="Bulanan">Bulanan</option>
                      <option value="Triwulan">Triwulan</option>
                      <option value="Semester">Semester</option>
                    </select>
                  </div>
                  <div className="col-md-6">
                    <label className="form-label-theme">Tanggal Mulai *</label>
                    <input
                      type="date"
                      className="form-control-theme"
                      value={periodeModal.tanggal_mulai}
                      onChange={(e) =>
                        setPeriodeModal({ ...periodeModal, tanggal_mulai: e.target.value })
                      }
                      required
                    />
                  </div>
                  <div className="col-md-6">
                    <label className="form-label-theme">Tanggal Selesai *</label>
                    <input
                      type="date"
                      className="form-control-theme"
                      value={periodeModal.tanggal_selesai}
                      onChange={(e) =>
                        setPeriodeModal({ ...periodeModal, tanggal_selesai: e.target.value })
                      }
                      required
                    />
                  </div>
                  <div className="col-12">
                    <label className="form-label-theme">Keterangan</label>
                    <input
                      type="text"
                      className="form-control-theme"
                      value={periodeModal.keterangan}
                      onChange={(e) =>
                        setPeriodeModal({ ...periodeModal, keterangan: e.target.value })
                      }
                    />
                  </div>
                  <div className="col-12">
                    <label className="d-flex align-items-center gap-2 fw-semibold">
                      <input
                        type="checkbox"
                        checked={Number(periodeModal.is_active) === 1}
                        onChange={(e) =>
                          setPeriodeModal({
                            ...periodeModal,
                            is_active: e.target.checked ? 1 : 0,
                          })
                        }
                      />
                      Periode Aktif
                    </label>
                  </div>
                </div>
              </div>
              <div className="theme-modal-footer">
                <button
                  type="button"
                  className="btn-theme btn-theme-outline"
                  onClick={() => setPeriodeModal(null)}
                >
                  Batal
                </button>
                <button
                  type="submit"
                  className="btn-theme btn-theme-orange"
                  disabled={periodeSaving}
                >
                  <i className="fas fa-save" />{' '}
                  {periodeSaving ? 'Menyimpan...' : 'Simpan Periode'}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}
    </Layout>
  );
}

