import React, { useEffect, useState, useCallback } from 'react';
import Layout from '../../components/Layout';
import api from '../../services/api';
import {
  AlertMessage,
  LoadingState,
  EmptyState,
  KesulitanBadge,
  StatusAktifBadge,
} from '../../components/ModulHelpers';

const DEFAULT_7_ASPEK = [
  { id_aspek: 1, nama_aspek: 'Kognitif', kode_aspek: 'kognitif' },
  { id_aspek: 2, nama_aspek: 'Motorik Halus', kode_aspek: 'motorik_halus' },
  { id_aspek: 3, nama_aspek: 'Motorik Kasar', kode_aspek: 'motorik_kasar' },
  { id_aspek: 4, nama_aspek: 'Bahasa', kode_aspek: 'bahasa' },
  { id_aspek: 5, nama_aspek: 'Sosial-Emosional', kode_aspek: 'sosial_emosional' },
  { id_aspek: 6, nama_aspek: 'Seni', kode_aspek: 'seni' },
  { id_aspek: 7, nama_aspek: 'Keagamaan dan Moral', kode_aspek: 'keagamaan_moral' },
];

export default function AdminKegiatan() {
  const [activeTab, setActiveTab] = useState('master'); // 'master' | 'semester'
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);
  const [message, setMessage] = useState({ type: '', text: '' });

  // Data states
  const [kegiatanList, setKegiatanList] = useState([]);
  const [aspekList, setAspekList] = useState(DEFAULT_7_ASPEK);
  const [indikatorList, setIndikatorList] = useState([]);
  const [periodeList, setPeriodeList] = useState([]);

  // Filter states Tab 1 (Master)
  const [filterAspek, setFilterAspek] = useState('');
  const [filterKesulitan, setFilterKesulitan] = useState('');
  const [filterStatus, setFilterStatus] = useState('');
  const [searchQ, setSearchQ] = useState('');

  // States Tab 2 (Semester)
  const [selectedPeriodeId, setSelectedPeriodeId] = useState('');
  const [semesterActivities, setSemesterActivities] = useState([]);
  const [loadingSemester, setLoadingSemester] = useState(false);
  const [assignForm, setAssignForm] = useState({ id_kegiatan: '', catatan_semester: '' });

  // Modals: Add/Edit & Detail
  const [formModal, setFormModal] = useState(null);
  const [detailModal, setDetailModal] = useState(null);

  // Load master catalog & references
  const loadMasterData = useCallback(async () => {
    setLoading(true);
    try {
      const [resKeg, resAspek, resInd, resPeriode] = await Promise.all([
        api.get('/admin/modul4/kegiatan', {
          id_aspek: filterAspek || undefined,
          tingkat_kesulitan: filterKesulitan || undefined,
          only_active: filterStatus === '' ? undefined : filterStatus,
          q: searchQ.trim() || undefined,
        }),
        api.get('/admin/modul3/aspek', { only_active: 1 }),
        api.get('/admin/modul3/indikator', { include_inactive: 0 }),
        api.get('/admin/modul3/periode', { only_active: 0 }),
      ]);

      setKegiatanList(resKeg.kegiatan || []);
      const loadedAspek =
        (resAspek.aspek && resAspek.aspek.length > 0)
          ? resAspek.aspek
          : (resKeg.meta?.aspek_tersedia && resKeg.meta.aspek_tersedia.length > 0)
          ? resKeg.meta.aspek_tersedia
          : DEFAULT_7_ASPEK;
      setAspekList(loadedAspek);
      setIndikatorList(resInd.indikator || []);
      const pList = resPeriode.periode || [];
      setPeriodeList(pList);
      if (pList.length > 0 && !selectedPeriodeId) {
        const aktif = pList.find((p) => Number(p.is_active) === 1) || pList[0];
        setSelectedPeriodeId(String(aktif.id_periode));
      }
    } catch (err) {
      setMessage({
        type: 'error',
        text: err.message || 'Gagal memuat katalog kegiatan pembelajaran.',
      });
    } finally {
      setLoading(false);
    }
  }, [filterAspek, filterKesulitan, filterStatus, searchQ, selectedPeriodeId]);

  useEffect(() => {
    loadMasterData();
  }, [loadMasterData]);

  // Load semester activities
  const loadSemesterActivities = useCallback(async () => {
    if (!selectedPeriodeId) return;
    setLoadingSemester(true);
    try {
      const res = await api.get(`/admin/modul5/periode/${selectedPeriodeId}/kegiatan`);
      setSemesterActivities(res.kegiatan || []);
    } catch (err) {
      setMessage({
        type: 'error',
        text: err.message || 'Gagal memuat daftar kegiatan semester.',
      });
    } finally {
      setLoadingSemester(false);
    }
  }, [selectedPeriodeId]);

  useEffect(() => {
    if (activeTab === 'semester' && selectedPeriodeId) {
      loadSemesterActivities();
    }
  }, [activeTab, selectedPeriodeId, loadSemesterActivities]);

  // Open Create Modal
  const openAddModal = () => {
    setMessage({ type: '', text: '' });
    setFormModal({
      mode: 'add',
      id_kegiatan: null,
      nama_kegiatan: '',
      tingkat_kesulitan: 'sedang',
      deskripsi_kegiatan: '',
      tujuan_pembelajaran: '',
      indikator_dilatih: '',
      alat_bahan: '',
      langkah_pelaksanaan: '',
      hasil_diharapkan: '',
      is_active: 1,
      aspek_ids: [],
      indikator_ids: [],
    });
  };

  // Open Edit Modal
  const openEditModal = (k) => {
    setMessage({ type: '', text: '' });
    setFormModal({
      mode: 'edit',
      id_kegiatan: k.id_kegiatan,
      nama_kegiatan: k.nama_kegiatan || '',
      tingkat_kesulitan: k.tingkat_kesulitan || 'sedang',
      deskripsi_kegiatan: k.deskripsi_kegiatan || '',
      tujuan_pembelajaran: k.tujuan_pembelajaran || '',
      indikator_dilatih: k.indikator_dilatih || '',
      alat_bahan: k.alat_bahan || '',
      langkah_pelaksanaan: k.langkah_pelaksanaan || '',
      hasil_diharapkan: k.hasil_diharapkan || '',
      is_active: Number(k.is_active ?? 1),
      aspek_ids: (k.aspek_ids || []).map(Number),
      indikator_ids: (k.indikator_ids || []).map(Number),
    });
  };

  const toggleAspek = (idAspek) => {
    if (!formModal) return;
    const targetId = Number(idAspek);
    const current = (formModal.aspek_ids || []).map(Number);
    const next = current.includes(targetId)
      ? current.filter((x) => x !== targetId)
      : [...current, targetId];
    setFormModal((prev) => ({ ...prev, aspek_ids: next }));
  };

  const toggleIndikator = (idInd) => {
    if (!formModal) return;
    const current = formModal.indikator_ids || [];
    const next = current.includes(idInd)
      ? current.filter((x) => x !== idInd)
      : [...current, idInd];
    setFormModal((prev) => ({ ...prev, indikator_ids: next }));
  };

  // Handle Save Kegiatan Master
  const handleSaveKegiatan = async (e) => {
    e.preventDefault();
    if (!formModal) return;

    if (!formModal.nama_kegiatan.trim()) {
      setMessage({ type: 'error', text: 'Nama kegiatan pembelajaran wajib diisi.' });
      return;
    }
    if ((formModal.aspek_ids || []).length === 0) {
      setMessage({ type: 'error', text: 'Minimal satu aspek perkembangan wajib dipilih.' });
      return;
    }

    setSaving(true);
    setMessage({ type: '', text: '' });
    try {
      const payload = {
        nama_kegiatan: formModal.nama_kegiatan.trim(),
        tingkat_kesulitan: formModal.tingkat_kesulitan,
        deskripsi_kegiatan: formModal.deskripsi_kegiatan.trim() || null,
        tujuan_pembelajaran: formModal.tujuan_pembelajaran.trim() || null,
        indikator_dilatih: formModal.indikator_dilatih.trim() || null,
        alat_bahan: formModal.alat_bahan.trim() || null,
        langkah_pelaksanaan: formModal.langkah_pelaksanaan.trim() || null,
        hasil_diharapkan: formModal.hasil_diharapkan.trim() || null,
        is_active: Number(formModal.is_active),
        aspek_ids: formModal.aspek_ids,
        indikator_ids: formModal.indikator_ids,
      };

      if (formModal.mode === 'add') {
        const res = await api.post('/admin/modul4/kegiatan', payload);
        setMessage({
          type: 'success',
          text: res.message || 'Kegiatan pembelajaran berhasil ditambahkan.',
        });
      } else {
        const res = await api.put(`/admin/modul4/kegiatan/${formModal.id_kegiatan}`, payload);
        setMessage({
          type: 'success',
          text: res.message || 'Kegiatan pembelajaran berhasil diperbarui.',
        });
      }

      setFormModal(null);
      loadMasterData();
    } catch (err) {
      setMessage({
        type: 'error',
        text: err.message || 'Gagal menyimpan kegiatan pembelajaran.',
      });
    } finally {
      setSaving(false);
    }
  };

  // Handle Toggle Active Master Kegiatan
  const handleToggleActiveMaster = async (keg) => {
    setSaving(true);
    try {
      const nextActive = Number(keg.is_active) === 1 ? 0 : 1;
      const res = await api.post(`/admin/modul4/kegiatan/${keg.id_kegiatan}/status`, {
        is_active: nextActive,
      });
      setMessage({
        type: 'success',
        text: res.message || `Kegiatan "${keg.nama_kegiatan}" berhasil ${nextActive === 1 ? 'diaktifkan' : 'dinonaktifkan'}.`,
      });
      loadMasterData();
    } catch (err) {
      setMessage({
        type: 'error',
        text: err.message || 'Gagal mengubah status kegiatan.',
      });
    } finally {
      setSaving(false);
    }
  };

  // Handle Delete Safe
  const handleDeleteKegiatan = async (keg) => {
    if (!window.confirm(`Yakin ingin menghapus kegiatan "${keg.nama_kegiatan}"?`)) {
      return;
    }
    setSaving(true);
    try {
      const res = await api.delete(`/admin/modul4/kegiatan/${keg.id_kegiatan}`);
      setMessage({
        type: 'success',
        text: res.message || 'Kegiatan pembelajaran berhasil dihapus.',
      });
      loadMasterData();
    } catch (err) {
      setMessage({
        type: 'error',
        text: err.message || 'Gagal menghapus kegiatan.',
      });
    } finally {
      setSaving(false);
    }
  };

  // Handle Assign to Semester
  const handleAssignToSemester = async (e) => {
    e.preventDefault();
    if (!selectedPeriodeId || !assignForm.id_kegiatan) return;
    setSaving(true);
    setMessage({ type: '', text: '' });
    try {
      const res = await api.post(`/admin/modul5/periode/${selectedPeriodeId}/kegiatan`, {
        id_kegiatan: Number(assignForm.id_kegiatan),
        is_active: 1,
        catatan_semester: assignForm.catatan_semester.trim() || null,
      });
      setAssignForm({ id_kegiatan: '', catatan_semester: '' });
      setMessage({
        type: 'success',
        text: res.message || 'Kegiatan berhasil ditugaskan ke semester terpilih.',
      });
      loadSemesterActivities();
    } catch (err) {
      setMessage({
        type: 'error',
        text: err.message || 'Gagal menugaskan kegiatan ke semester.',
      });
    } finally {
      setSaving(false);
    }
  };

  // Handle Toggle Active in Semester
  const handleToggleSemesterActivity = async (row) => {
    setSaving(true);
    try {
      const nextActive = Number(row.aktif_semester) === 1 ? 0 : 1;
      const res = await api.post(`/admin/modul5/periode/${selectedPeriodeId}/kegiatan`, {
        id_kegiatan: Number(row.id_kegiatan),
        is_active: nextActive,
        catatan_semester: row.catatan_semester || null,
      });
      setMessage({
        type: 'success',
        text: res.message || `Kegiatan "${row.nama_kegiatan}" kini ${nextActive === 1 ? 'aktif' : 'dinonaktifkan'} pada semester ini.`,
      });
      loadSemesterActivities();
    } catch (err) {
      setMessage({
        type: 'error',
        text: err.message || 'Gagal memperbarui status kegiatan semester.',
      });
    } finally {
      setSaving(false);
    }
  };

  // Handle Remove from Semester
  const handleRemoveFromSemester = async (row) => {
    if (!window.confirm(`Hapus penugasan kegiatan "${row.nama_kegiatan}" dari semester ini?`)) {
      return;
    }
    setSaving(true);
    try {
      const res = await api.delete(`/admin/modul5/periode/kegiatan/${row.id_relasi}`);
      setMessage({
        type: 'success',
        text: res.message || 'Kegiatan berhasil dihapus dari semester ini.',
      });
      loadSemesterActivities();
    } catch (err) {
      setMessage({
        type: 'error',
        text: err.message || 'Gagal menghapus penugasan kegiatan.',
      });
    } finally {
      setSaving(false);
    }
  };

  // Handle Assign All Master Activities to Semester
  const handleAssignAllToSemester = async () => {
    if (!selectedPeriodeId) return;
    const confirm = window.confirm(
      'Tugaskan dan aktifkan SELURUH kegiatan master aktif di katalog ke semester ini sekaligus?'
    );
    if (!confirm) return;

    setSaving(true);
    setMessage({ type: '', text: '' });
    try {
      const res = await api.post(`/admin/modul5/periode/${selectedPeriodeId}/kegiatan/assign-all`);
      setMessage({
        type: 'success',
        text: res.message || 'Seluruh kegiatan master berhasil ditugaskan ke semester ini.',
      });
      loadSemesterActivities();
    } catch (err) {
      setMessage({
        type: 'error',
        text: err.message || 'Gagal menugaskan seluruh kegiatan ke semester.',
      });
    } finally {
      setSaving(false);
    }
  };

  return (
    <Layout title="Kelola Kegiatan Pembelajaran">
      {/* HEADER */}
      <div className="page-header-card">
        <div>
          <h1 className="page-header-title">
            <i className="fas fa-puzzle-piece" />
            <span>Kelola Kegiatan Pembelajaran</span>
          </h1>
          <p className="page-header-desc">
            Manajemen katalog master kegiatan pembelajaran pada 7 aspek perkembangan anak, penentuan tingkat kesulitan,
            serta aktivasi kegiatan untuk tiap tahun ajaran/semester.
          </p>
        </div>
        <div className="d-flex align-items-center gap-2 flex-wrap">
          <button
            type="button"
            className="btn-theme btn-theme-orange"
            onClick={openAddModal}
          >
            <i className="fas fa-plus" /> Tambah Kegiatan Master
          </button>
        </div>
      </div>

      <AlertMessage message={message.text ? message : null} onClose={() => setMessage({ type: '', text: '' })} />

      {/* NAVIGASI TAB */}
      <div className="d-flex flex-wrap gap-2 mb-4">
        <button
          type="button"
          className={`btn-theme ${activeTab === 'master' ? 'btn-theme-green' : 'btn-theme-outline'} btn-sm-action`}
          onClick={() => setActiveTab('master')}
        >
          <i className="fas fa-database" /> Katalog Master Kegiatan ({kegiatanList.length})
        </button>
        <button
          type="button"
          className={`btn-theme ${activeTab === 'semester' ? 'btn-theme-green' : 'btn-theme-outline'} btn-sm-action`}
          onClick={() => setActiveTab('semester')}
        >
          <i className="fas fa-calendar-alt" /> Aktivasi per Semester / Tahun Ajaran
        </button>
      </div>

      {/* ========================================================================= */}
      {/* TAB 1: KATALOG MASTER KEGIATAN */}
      {/* ========================================================================= */}
      {activeTab === 'master' && (
        <div className="theme-card">
          <div className="theme-card-header">
            <div className="theme-card-title">
              <i className="fas fa-list-ul" /> Daftar Master Kegiatan Pembelajaran
            </div>
            <span className="badge-theme badge-dark-green">
              {kegiatanList.length} Kegiatan Terdaftar
            </span>
          </div>

          {/* FILTER */}
          <div className="row g-2 mb-3">
            <div className="col-md-4">
              <input
                type="text"
                className="form-control-theme"
                placeholder="Cari nama kegiatan atau tujuan..."
                value={searchQ}
                onChange={(e) => setSearchQ(e.target.value)}
              />
            </div>
            <div className="col-md-3">
              <select
                className="form-select-theme"
                value={filterAspek}
                onChange={(e) => setFilterAspek(e.target.value)}
              >
                <option value="">Semua Aspek (7 Aspek)</option>
                {(aspekList && aspekList.length > 0 ? aspekList : DEFAULT_7_ASPEK).map((a) => (
                  <option key={a.id_aspek} value={a.id_aspek}>
                    {a.nama_aspek}
                  </option>
                ))}
              </select>
            </div>
            <div className="col-md-3">
              <select
                className="form-select-theme"
                value={filterKesulitan}
                onChange={(e) => setFilterKesulitan(e.target.value)}
              >
                <option value="">Semua Tingkat Kesulitan</option>
                <option value="mudah">Mudah</option>
                <option value="sedang">Sedang</option>
                <option value="sulit">Sulit</option>
              </select>
            </div>
            <div className="col-md-2">
              <select
                className="form-select-theme"
                value={filterStatus}
                onChange={(e) => setFilterStatus(e.target.value)}
              >
                <option value="">Semua Status</option>
                <option value="1">Aktif</option>
                <option value="0">Nonaktif</option>
              </select>
            </div>
          </div>

          {loading ? (
            <LoadingState message="Memuat katalog kegiatan..." />
          ) : kegiatanList.length === 0 ? (
            <EmptyState
              icon="fas fa-puzzle-piece"
              title="Belum ada kegiatan pembelajaran"
              description="Klik tombol Tambah Kegiatan Master di atas untuk mulai membuat kegiatan pembelajaran."
            />
          ) : (
            <div className="theme-table-wrapper">
              <table className="theme-table">
                <thead>
                  <tr>
                    <th>No</th>
                    <th>Nama Kegiatan</th>
                    <th>Aspek Sasaran</th>
                    <th>Tingkat Kesulitan</th>
                    <th>Status Master</th>
                    <th className="text-end">Aksi</th>
                  </tr>
                </thead>
                <tbody>
                  {kegiatanList.map((k, idx) => (
                    <tr key={k.id_kegiatan}>
                      <td className="text-muted small text-center" style={{ width: '40px' }}>
                        {idx + 1}
                      </td>
                      <td>
                        <div className="fw-bold text-dark">{k.nama_kegiatan}</div>
                        {k.deskripsi_kegiatan && (
                          <div className="small text-muted text-truncate" style={{ maxWidth: '280px' }}>
                            {k.deskripsi_kegiatan}
                          </div>
                        )}
                      </td>
                      <td>
                        <div className="d-flex flex-wrap gap-1">
                          {(k.aspek_terkait || []).map((asp) => (
                            <span key={asp.id_aspek} className="badge-theme badge-blue" style={{ fontSize: '0.72rem' }}>
                              {asp.nama_aspek}
                            </span>
                          ))}
                        </div>
                      </td>
                      <td>
                        <KesulitanBadge tingkat={k.tingkat_kesulitan} />
                      </td>
                      <td>
                        <div className="d-flex align-items-center gap-2">
                          <StatusAktifBadge isActive={Number(k.is_active) === 1} />
                          <button
                            type="button"
                            className="btn btn-sm p-0 text-muted"
                            title={Number(k.is_active) === 1 ? 'Klik untuk nonaktifkan' : 'Klik untuk aktifkan'}
                            onClick={() => handleToggleActiveMaster(k)}
                            disabled={saving}
                          >
                            <i className={`fas ${Number(k.is_active) === 1 ? 'fa-toggle-on text-success' : 'fa-toggle-off text-secondary'} fs-5`} />
                          </button>
                        </div>
                      </td>
                      <td className="text-end">
                        <div className="d-inline-flex gap-1">
                          <button
                            type="button"
                            className="btn-theme btn-theme-outline btn-sm-action"
                            title="Lihat Detail Panduan"
                            onClick={() => setDetailModal(k)}
                          >
                            <i className="fas fa-eye" />
                          </button>
                          <button
                            type="button"
                            className="btn-theme btn-theme-green btn-sm-action"
                            title="Edit Kegiatan"
                            onClick={() => openEditModal(k)}
                          >
                            <i className="fas fa-edit" />
                          </button>
                          <button
                            type="button"
                            className="btn btn-sm btn-outline-danger"
                            title="Hapus Kegiatan"
                            onClick={() => handleDeleteKegiatan(k)}
                            disabled={saving}
                          >
                            <i className="fas fa-trash-alt" />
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

      {/* ========================================================================= */}
      {/* TAB 2: AKTIVASI PER TAHUN AJARAN / SEMESTER */}
      {/* ========================================================================= */}
      {activeTab === 'semester' && (
        <div className="d-flex flex-column gap-3">
          <div className="theme-card">
            <div className="theme-card-header">
              <div className="theme-card-title">
                <i className="fas fa-calendar-check" /> Penugasan & Aktivasi Kegiatan per Semester
              </div>
              <div className="d-flex align-items-center gap-2 flex-wrap">
                <span className="badge-theme badge-blue">
                  {semesterActivities.filter((r) => Number(r.aktif_semester) === 1).length} / {semesterActivities.length} Kegiatan Aktif
                </span>
                <button
                  type="button"
                  className="btn-theme btn-theme-orange btn-sm-action"
                  onClick={handleAssignAllToSemester}
                  disabled={saving || !selectedPeriodeId}
                  title="Tugaskan seluruh master kegiatan yang ada ke semester ini sekaligus"
                >
                  <i className="fas fa-bolt me-1" /> Tugaskan Semua Master ke Semester Ini
                </button>
              </div>
            </div>

            <p className="text-muted small mb-3">
              Admin menentukan kegiatan pembelajaran apa saja yang berlaku pada tahun ajaran / semester tertentu.
              Hanya kegiatan yang <strong>berstatus aktif di semester ini</strong> yang akan dinilai oleh metode SAW
              untuk menghasilkan rekomendasi kegiatan bagi anak.
            </p>

            {/* PILIH PERIODE */}
            <div className="row g-3 align-items-end mb-4 p-3 rounded-3 border bg-light">
              <div className="col-md-6">
                <label className="form-label fw-semibold small text-muted mb-1">
                  Pilih Tahun Ajaran / Semester
                </label>
                <select
                  className="form-select-theme"
                  value={selectedPeriodeId}
                  onChange={(e) => setSelectedPeriodeId(e.target.value)}
                >
                  {periodeList.map((p) => (
                    <option key={p.id_periode} value={p.id_periode}>
                      {p.nama_periode} ({p.tahun_ajaran}) {Number(p.is_active) === 1 ? '• Semester Aktif' : ''}
                    </option>
                  ))}
                </select>
              </div>

              {/* TUGASKAN KEGIATAN BARU KE SEMESTER INI */}
              <div className="col-md-6">
                <form onSubmit={handleAssignToSemester} className="row g-2 align-items-end">
                  <div className="col-8">
                    <label className="form-label fw-semibold small text-muted mb-1">
                      Tugaskan Kegiatan Master ke Semester Ini
                    </label>
                    <select
                      className="form-select-theme"
                      value={assignForm.id_kegiatan}
                      onChange={(e) => setAssignForm((p) => ({ ...p, id_kegiatan: e.target.value }))}
                      required
                    >
                      <option value="">-- Pilih dari Katalog Master --</option>
                      {kegiatanList.map((km) => (
                        <option key={km.id_kegiatan} value={km.id_kegiatan}>
                          {km.nama_kegiatan} ({km.tingkat_kesulitan})
                        </option>
                      ))}
                    </select>
                  </div>
                  <div className="col-4">
                    <button
                      type="submit"
                      className="btn-theme btn-theme-green w-100"
                      disabled={saving || !assignForm.id_kegiatan}
                    >
                      <i className="fas fa-plus" /> Tugaskan
                    </button>
                  </div>
                </form>
              </div>
            </div>

            {/* TABEL KEGIATAN SEMESTER */}
            {loadingSemester ? (
              <LoadingState message="Memuat kegiatan semester..." />
            ) : semesterActivities.length === 0 ? (
              <EmptyState
                icon="fas fa-calendar-times"
                title="Belum ada kegiatan yang ditugaskan di semester ini"
                description="Pilih kegiatan master di atas lalu klik tombol Tugaskan agar kegiatan aktif pada semester ini."
              />
            ) : (
              <div className="theme-table-wrapper">
                <table className="theme-table">
                  <thead>
                    <tr>
                      <th>Nama Kegiatan</th>
                      <th>Tingkat Kesulitan</th>
                      <th>Catatan Semester</th>
                      <th className="text-center">Aktivasi Semester</th>
                      <th className="text-end">Aksi</th>
                    </tr>
                  </thead>
                  <tbody>
                    {semesterActivities.map((row) => (
                      <tr key={row.id_relasi}>
                        <td className="fw-bold text-dark">{row.nama_kegiatan}</td>
                        <td>
                          <KesulitanBadge tingkat={row.tingkat_kesulitan} />
                        </td>
                        <td className="small text-muted">{row.catatan_semester || '-'}</td>
                        <td className="text-center">
                          <button
                            type="button"
                            className={`btn-theme ${Number(row.aktif_semester) === 1 ? 'btn-theme-green' : 'btn-theme-outline'} btn-sm-action`}
                            onClick={() => handleToggleSemesterActivity(row)}
                            disabled={saving}
                            title="Klik untuk ubah status aktif di semester ini"
                          >
                            <i className={`fas ${Number(row.aktif_semester) === 1 ? 'fa-check-circle' : 'fa-times-circle'} me-1`} />
                            {Number(row.aktif_semester) === 1 ? 'Aktif di Semester' : 'Nonaktif di Semester'}
                          </button>
                        </td>
                        <td className="text-end">
                          <button
                            type="button"
                            className="btn btn-sm btn-outline-danger"
                            title="Hapus dari semester ini"
                            onClick={() => handleRemoveFromSemester(row)}
                            disabled={saving}
                          >
                            <i className="fas fa-trash-alt" />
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

      {/* ========================================================================= */}
      {/* MODAL FORM TAMBAH / EDIT KEGIATAN MASTER */}
      {/* ========================================================================= */}
      {formModal && (
        <div className="theme-modal-backdrop" onClick={() => setFormModal(null)}>
          <div
            className="theme-modal"
            style={{ maxWidth: '850px', width: '95%' }}
            onClick={(e) => e.stopPropagation()}
          >
            <div className="theme-modal-header">
              <h4>
                <i className={formModal.mode === 'add' ? 'fas fa-plus-circle' : 'fas fa-edit'} />{' '}
                {formModal.mode === 'add' ? 'Tambah Kegiatan Master Baru' : 'Edit Kegiatan Master'}
              </h4>
              <button
                type="button"
                className="theme-modal-close"
                onClick={() => setFormModal(null)}
              >
                <i className="fas fa-times" />
              </button>
            </div>

            <form onSubmit={handleSaveKegiatan}>
              <div className="theme-modal-body" style={{ maxHeight: '76vh', overflowY: 'auto' }}>
                <div className="row g-3">
                  {/* Nama Kegiatan */}
                  <div className="col-md-8">
                    <label className="form-label-theme">Nama Kegiatan Pembelajaran *</label>
                    <input
                      type="text"
                      className="form-control-theme"
                      placeholder="Contoh: Meremas Clay dan Membuat Bentuk Sederhana"
                      value={formModal.nama_kegiatan}
                      onChange={(e) => setFormModal((p) => ({ ...p, nama_kegiatan: e.target.value }))}
                      required
                    />
                  </div>

                  {/* Tingkat Kesulitan */}
                  <div className="col-md-4">
                    <label className="form-label-theme">Tingkat Kesulitan *</label>
                    <select
                      className="form-select-theme"
                      value={formModal.tingkat_kesulitan}
                      onChange={(e) => setFormModal((p) => ({ ...p, tingkat_kesulitan: e.target.value }))}
                      required
                    >
                      <option value="mudah">Mudah (Stimulasi Dasar)</option>
                      <option value="sedang">Sedang (Penguatan Bertahap)</option>
                      <option value="sulit">Sulit (Tantangan / Pengayaan)</option>
                    </select>
                  </div>

                  {/* Aspek Sasaran */}
                  <div className="col-12">
                    <label className="form-label-theme">
                      Aspek Perkembangan Sasaran (Pilih Minimal 1 dari 7 Aspek Standar PAUD) *
                    </label>
                    <div className="row g-2 p-2 rounded border bg-light">
                      {(aspekList && aspekList.length > 0 ? aspekList : DEFAULT_7_ASPEK).map((asp) => {
                        const aspId = Number(asp.id_aspek);
                        const checked = (formModal.aspek_ids || []).map(Number).includes(aspId);
                        return (
                          <div className="col-md-4 col-sm-6" key={asp.id_aspek}>
                            <label
                              className="d-flex align-items-center gap-2 p-2 rounded border h-100"
                              style={{
                                cursor: 'pointer',
                                background: checked ? '#ecfdf5' : '#ffffff',
                                borderColor: checked ? 'var(--green-light)' : '#cbd5e1',
                                transition: 'all 0.15s ease',
                              }}
                            >
                              <input
                                type="checkbox"
                                className="form-check-input mt-0"
                                checked={checked}
                                onChange={() => toggleAspek(asp.id_aspek)}
                              />
                              <span className={`small ${checked ? 'fw-bold text-success' : 'text-dark'}`}>
                                {asp.nama_aspek}
                              </span>
                            </label>
                          </div>
                        );
                      })}
                    </div>
                    {(formModal.aspek_ids || []).length === 0 && (
                      <span className="small text-danger mt-1 d-block">
                        <i className="fas fa-exclamation-circle me-1" /> Wajib memilih minimal satu aspek perkembangan sasaran.
                      </span>
                    )}
                  </div>

                  {/* Deskripsi Kegiatan */}
                  <div className="col-12">
                    <label className="form-label-theme">Deskripsi Ringkas Kegiatan</label>
                    <textarea
                      rows={2}
                      className="form-control-theme"
                      placeholder="Jelaskan ringkasan bentuk kegiatan pembelajaran ini..."
                      value={formModal.deskripsi_kegiatan}
                      onChange={(e) => setFormModal((p) => ({ ...p, deskripsi_kegiatan: e.target.value }))}
                    />
                  </div>

                  {/* Tujuan Stimulasi & Hasil Diharapkan */}
                  <div className="col-md-6">
                    <label className="form-label-theme">Tujuan Pembelajaran / Stimulasi</label>
                    <textarea
                      rows={2}
                      className="form-control-theme"
                      placeholder="Contoh: Melatih kekuatan otot jari tangan dan koordinasi bilateral..."
                      value={formModal.tujuan_pembelajaran}
                      onChange={(e) => setFormModal((p) => ({ ...p, tujuan_pembelajaran: e.target.value }))}
                    />
                  </div>
                  <div className="col-md-6">
                    <label className="form-label-theme">Hasil yang Diharapkan</label>
                    <textarea
                      rows={2}
                      className="form-control-theme"
                      placeholder="Contoh: Anak mampu meremas dan membuat bentuk bola sederhana..."
                      value={formModal.hasil_diharapkan}
                      onChange={(e) => setFormModal((p) => ({ ...p, hasil_diharapkan: e.target.value }))}
                    />
                  </div>

                  {/* Alat & Bahan serta Langkah Pelaksanaan */}
                  <div className="col-md-6">
                    <label className="form-label-theme">Alat &amp; Bahan yang Diperlukan</label>
                    <textarea
                      rows={3}
                      className="form-control-theme"
                      placeholder="Contoh: Clay ramah anak, alas bermain, cetakan bentuk..."
                      value={formModal.alat_bahan}
                      onChange={(e) => setFormModal((p) => ({ ...p, alat_bahan: e.target.value }))}
                    />
                  </div>
                  <div className="col-md-6">
                    <label className="form-label-theme">Langkah Pelaksanaan (Panduan Main)</label>
                    <textarea
                      rows={3}
                      className="form-control-theme"
                      placeholder="Contoh: 1. Guru membagikan clay; 2. Contohkan cara meremas; 3. Anak mencoba mandiri..."
                      value={formModal.langkah_pelaksanaan}
                      onChange={(e) => setFormModal((p) => ({ ...p, langkah_pelaksanaan: e.target.value }))}
                    />
                  </div>

                  {/* Indikator Terkait */}
                  {indikatorList.length > 0 && (
                    <div className="col-12">
                      <label className="form-label-theme">Tautkan ke Indikator Pengamatan (Opsional)</label>
                      <div className="d-flex flex-wrap gap-2 p-2 rounded border bg-light" style={{ maxHeight: '120px', overflowY: 'auto' }}>
                        {indikatorList.map((ind) => {
                          const checked = (formModal.indikator_ids || []).includes(ind.id_indikator);
                          return (
                            <label
                              key={ind.id_indikator}
                              className="d-flex align-items-center gap-1 small p-1 bg-white border rounded"
                              style={{ cursor: 'pointer' }}
                            >
                              <input
                                type="checkbox"
                                checked={checked}
                                onChange={() => toggleIndikator(ind.id_indikator)}
                              />
                              <span className="text-dark">{ind.nama_indikator}</span>
                            </label>
                          );
                        })}
                      </div>
                    </div>
                  )}
                </div>
              </div>

              <div className="theme-modal-footer">
                <button
                  type="button"
                  className="btn-theme btn-theme-outline"
                  onClick={() => setFormModal(null)}
                >
                  Batal
                </button>
                <button
                  type="submit"
                  className="btn-theme btn-theme-green"
                  disabled={saving}
                >
                  <i className="fas fa-save" /> {saving ? 'Menyimpan...' : 'Simpan Kegiatan'}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}

      {/* ========================================================================= */}
      {/* MODAL PREVIEW DETAIL KEGIATAN */}
      {/* ========================================================================= */}
      {detailModal && (
        <div className="theme-modal-backdrop" onClick={() => setDetailModal(null)}>
          <div
            className="theme-modal"
            style={{ maxWidth: '680px', width: '92%' }}
            onClick={(e) => e.stopPropagation()}
          >
            <div className="theme-modal-header">
              <h4>
                <i className="fas fa-info-circle" /> Detail Kegiatan Pembelajaran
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
              <div className="d-flex justify-content-between align-items-start gap-2 mb-3">
                <div>
                  <h4 className="fw-bold text-dark mb-1">{detailModal.nama_kegiatan}</h4>
                  <div className="d-flex flex-wrap gap-1">
                    {(detailModal.aspek_terkait || []).map((asp) => (
                      <span key={asp.id_aspek} className="badge-theme badge-blue">
                        {asp.nama_aspek}
                      </span>
                    ))}
                  </div>
                </div>
                <KesulitanBadge tingkat={detailModal.tingkat_kesulitan} />
              </div>

              {detailModal.deskripsi_kegiatan && (
                <div className="mb-3 p-3 rounded border bg-light">
                  <div className="small fw-bold text-muted mb-1">Deskripsi Kegiatan</div>
                  <div className="text-dark small">{detailModal.deskripsi_kegiatan}</div>
                </div>
              )}

              <div className="row g-2 mb-3">
                <div className="col-md-6">
                  <div className="p-3 rounded border h-100">
                    <div className="small fw-bold text-success mb-1">Tujuan Pembelajaran</div>
                    <div className="small text-dark">{detailModal.tujuan_pembelajaran || '-'}</div>
                  </div>
                </div>
                <div className="col-md-6">
                  <div className="p-3 rounded border h-100">
                    <div className="small fw-bold text-success mb-1">Hasil yang Diharapkan</div>
                    <div className="small text-dark">{detailModal.hasil_diharapkan || '-'}</div>
                  </div>
                </div>
              </div>

              <div className="mb-3">
                <div className="small fw-bold text-muted mb-1">Alat &amp; Bahan</div>
                <div className="p-2 rounded border bg-light small text-dark">
                  {detailModal.alat_bahan || 'Tidak memerlukan alat/bahan khusus.'}
                </div>
              </div>

              <div className="mb-3">
                <div className="small fw-bold text-muted mb-1">Langkah Pelaksanaan (Panduan Main)</div>
                <div className="p-3 rounded border bg-light small text-dark" style={{ whiteSpace: 'pre-line' }}>
                  {detailModal.langkah_pelaksanaan || '-'}
                </div>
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
    </Layout>
  );
}

