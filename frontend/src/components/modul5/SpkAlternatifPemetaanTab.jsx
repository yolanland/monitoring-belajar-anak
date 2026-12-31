import React, { useState, useEffect, useCallback, useMemo } from 'react';
import api from '../../services/api';
import { sweetConfirm } from '../../utils/sweetAlert';
import { AlertMessage, LoadingState, EmptyState, KesulitanBadge } from '../ModulHelpers';
import { StatusKonfigurasiBadge } from './SpkStatusBadges';

const INITIAL_MAP_FORM = {
  id_aspek: '',
  tingkat_kesulitan: 'mudah',
  skor_min: '1',
  skor_max: '49',
  nilai_kesesuaian: '5',
  label_kategori: '',
  dasar_pedagogis: '',
  is_active: 1,
};

export default function SpkAlternatifPemetaanTab({
  periodeList = [],
  aspekList = [],
  initialPeriodeId = '',
  onDataChanged,
  onNavigateTab,
}) {
  const [subTab, setSubTab] = useState('nilai-alternatif');
  const [selectedPeriodeId, setSelectedPeriodeId] = useState(
    initialPeriodeId ? String(initialPeriodeId) : ''
  );
  const [configs, setConfigs] = useState([]);
  const [selectedConfigId, setSelectedConfigId] = useState('');
  const [selectedAspekId, setSelectedAspekId] = useState('');

  const [error, setError] = useState('');
  const [success, setSuccess] = useState('');
  const [saving, setSaving] = useState(false);

  // Sub-section 1: Kegiatan per Semester
  const [semesterActivities, setSemesterActivities] = useState([]);
  const [masterCatalog, setMasterCatalog] = useState([]);
  const [loadingSemesterKeg, setLoadingSemesterKeg] = useState(false);
  const [assignForm, setAssignForm] = useState({
    id_kegiatan: '',
    catatan_semester: '',
  });

  // Sub-section 2: Nilai Alternatif per Kriteria SAW
  const [matrixRows, setMatrixRows] = useState([]);
  const [matrixStats, setMatrixStats] = useState({ lengkap_count: 0, belum_lengkap_count: 0 });
  const [loadingMatrix, setLoadingMatrix] = useState(false);
  const [draftValues, setDraftValues] = useState({});

  // Sub-section 3: Pemetaan Skor 1-100 -> 1-5
  const [pemetaanList, setPemetaanList] = useState([]);
  const [loadingPemetaan, setLoadingPemetaan] = useState(false);
  const [filterKesulitan, setFilterKesulitan] = useState('');
  const [showMapModal, setShowMapModal] = useState(false);
  const [editingMapId, setEditingMapId] = useState(null);
  const [mapForm, setMapForm] = useState(INITIAL_MAP_FORM);

  useEffect(() => {
    if (!selectedPeriodeId && periodeList.length > 0) {
      const aktif = periodeList.find((p) => Number(p.is_active) === 1) || periodeList[0];
      setSelectedPeriodeId(String(aktif.id_periode));
    }
  }, [periodeList, selectedPeriodeId]);

  const loadConfigs = useCallback(async () => {
    try {
      const res = await api.get('/guru/modul5/konfigurasi');
      const list = res.konfigurasi || [];
      setConfigs(list);
      if (list.length > 0 && !selectedConfigId) {
        const aktif =
          list.find((c) => Number(c.is_active) === 1 && c.status_validasi === 'tervalidasi') || list[0];
        setSelectedConfigId(String(aktif.id_konfigurasi));
      }
    } catch (err) {
      setError(err.message || 'Gagal memuat daftar konfigurasi SAW.');
    }
  }, [selectedConfigId]);

  const loadMasterCatalog = useCallback(async () => {
    try {
      const res = await api.get('/guru/modul4/kegiatan', { only_active: 1 });
      setMasterCatalog(res.kegiatan || []);
    } catch (err) {
      setError(err.message || 'Gagal memuat katalog kegiatan Modul 4.');
    }
  }, []);

  useEffect(() => {
    loadConfigs();
    loadMasterCatalog();
  }, [loadConfigs, loadMasterCatalog]);

  const activeConfig = useMemo(
    () => configs.find((c) => String(c.id_konfigurasi) === String(selectedConfigId)) || null,
    [configs, selectedConfigId]
  );

  const loadSemesterActivities = useCallback(async () => {
    if (!selectedPeriodeId) return;
    setLoadingSemesterKeg(true);
    try {
      const res = await api.get(`/guru/modul5/periode/${selectedPeriodeId}/kegiatan`);
      setSemesterActivities(res.kegiatan || []);
    } catch (err) {
      setError(err.message || 'Gagal memuat daftar kegiatan semester.');
    } finally {
      setLoadingSemesterKeg(false);
    }
  }, [selectedPeriodeId]);

  const loadMatrix = useCallback(async () => {
    if (!selectedConfigId) return;
    setLoadingMatrix(true);
    try {
      const params = {};
      if (selectedPeriodeId) params.id_periode = selectedPeriodeId;
      if (selectedAspekId) params.id_aspek = selectedAspekId;
      const res = await api.get(`/guru/modul5/konfigurasi/${selectedConfigId}/alternatif-nilai`, params);
      const rows = res.alternatif_matrix || [];
      setMatrixRows(rows);
      setMatrixStats({
        lengkap_count: Number(res.lengkap_count || 0),
        belum_lengkap_count: Number(res.belum_lengkap_count || 0),
      });

      const initialDraft = {};
      rows.forEach((row) => {
        const key = `${row.id_kegiatan}:${row.id_aspek}`;
        initialDraft[key] = {};
        (row.nilai_kriteria || []).forEach((nk) => {
          initialDraft[key][nk.id_kriteria] = {
            nilai: nk.nilai !== null && nk.nilai !== undefined ? String(nk.nilai) : '',
            catatan_penilaian: nk.catatan_penilaian || '',
          };
        });
      });
      setDraftValues(initialDraft);
    } catch (err) {
      setError(err.message || 'Gagal memuat matriks nilai alternatif kegiatan.');
    } finally {
      setLoadingMatrix(false);
    }
  }, [selectedConfigId, selectedPeriodeId, selectedAspekId]);

  const loadPemetaan = useCallback(async () => {
    if (!selectedConfigId) return;
    setLoadingPemetaan(true);
    try {
      const params = {};
      if (selectedAspekId) params.id_aspek = selectedAspekId;
      const res = await api.get(`/guru/modul5/konfigurasi/${selectedConfigId}/pemetaan-skor`, params);
      setPemetaanList(res.pemetaan_skor || []);
    } catch (err) {
      setError(err.message || 'Gagal memuat aturan pemetaan skor.');
    } finally {
      setLoadingPemetaan(false);
    }
  }, [selectedConfigId, selectedAspekId]);

  useEffect(() => {
    loadSemesterActivities();
  }, [loadSemesterActivities]);

  useEffect(() => {
    loadMatrix();
    loadPemetaan();
  }, [loadMatrix, loadPemetaan]);

  const notifyParent = async () => {
    await loadConfigs();
    if (onDataChanged) await onDataChanged();
  };

  // --- HANDLERS SUBTAB 1: KEGIATAN SEMESTER ---
  const handleAssignActivity = async (e) => {
    e.preventDefault();
    if (!selectedPeriodeId || !assignForm.id_kegiatan) return;
    setSaving(true);
    setError('');
    setSuccess('');
    try {
      const res = await api.post(`/guru/modul5/periode/${selectedPeriodeId}/kegiatan`, {
        id_kegiatan: Number(assignForm.id_kegiatan),
        is_active: 1,
        catatan_semester: assignForm.catatan_semester.trim() || null,
      });
      setAssignForm({ id_kegiatan: '', catatan_semester: '' });
      setSuccess(res.message || 'Kegiatan master berhasil ditugaskan ke semester aktif tanpa duplikasi.');
      await Promise.all([loadSemesterActivities(), loadMatrix()]);
      await notifyParent();
    } catch (err) {
      setError(err.message || 'Gagal menugaskan kegiatan ke semester.');
    } finally {
      setSaving(false);
    }
  };

  const handleToggleSemesterActivity = async (row) => {
    setSaving(true);
    setError('');
    setSuccess('');
    try {
      const nextActive = Number(row.aktif_semester) === 1 ? 0 : 1;
      const res = await api.post(`/guru/modul5/periode/${selectedPeriodeId}/kegiatan`, {
        id_kegiatan: Number(row.id_kegiatan),
        is_active: nextActive,
        catatan_semester: row.catatan_semester || null,
      });
      setSuccess(
        res.message ||
          `Kegiatan "${row.nama_kegiatan}" kini ${nextActive === 1 ? 'aktif' : 'dinonaktifkan'} pada semester ini.`
      );
      await Promise.all([loadSemesterActivities(), loadMatrix()]);
      await notifyParent();
    } catch (err) {
      setError(err.message || 'Gagal mengubah status keaktifan kegiatan semester.');
    } finally {
      setSaving(false);
    }
  };

  const handleRemoveSemesterActivity = async (row) => {
    const ok = await sweetConfirm({
      title: 'Lepas Kegiatan dari Semester?',
      text: `Lepaskan "${row.nama_kegiatan}" dari semester ini? Data arsip kegiatan tidak akan terhapus.`,
      icon: 'warning',
      confirmText: 'Ya, Lepaskan',
    });
    if (!ok) return;
    setSaving(true);
    setError('');
    setSuccess('');
    try {
      const res = await api.delete(`/guru/modul5/periode/kegiatan/${row.id_relasi}`);
      setSuccess(res.message || 'Kegiatan berhasil dilepaskan dari semester.');
      await Promise.all([loadSemesterActivities(), loadMatrix()]);
      await notifyParent();
    } catch (err) {
      setError(err.message || 'Gagal melepaskan kegiatan dari semester.');
    } finally {
      setSaving(false);
    }
  };

  // --- HANDLERS SUBTAB 2: NILAI ALTERNATIF ---
  const handleNilaiChange = (rowKey, idKriteria, field, val) => {
    setDraftValues((prev) => ({
      ...prev,
      [rowKey]: {
        ...(prev[rowKey] || {}),
        [idKriteria]: {
          ...(prev[rowKey]?.[idKriteria] || { nilai: '', catatan_penilaian: '' }),
          [field]: val,
        },
      },
    }));
  };

  const handleSaveRowNilai = async (row) => {
    const rowKey = `${row.id_kegiatan}:${row.id_aspek}`;
    const valuesForRow = draftValues[rowKey] || {};
    const payloadItems = [];

    for (const nk of row.nilai_kriteria || []) {
      const rawVal = valuesForRow[nk.id_kriteria]?.nilai ?? '';
      if (rawVal === '') continue;
      const numVal = Number(rawVal);
      if (!Number.isFinite(numVal) || numVal < nk.skala_min || numVal > nk.skala_max) {
        setError(
          `Nilai "${nk.nama_kriteria}" untuk "${row.nama_kegiatan}" harus berada pada skala ${nk.skala_min}–${nk.skala_max}.`
        );
        return;
      }
      payloadItems.push({
        id_kriteria: nk.id_kriteria,
        nilai: numVal,
        catatan_penilaian: (valuesForRow[nk.id_kriteria]?.catatan_penilaian || '').trim() || null,
      });
    }

    if (payloadItems.length === 0) {
      setError('Isi minimal satu nilai kriteria sebelum menyimpan.');
      return;
    }

    setSaving(true);
    setError('');
    setSuccess('');
    try {
      const res = await api.post('/guru/modul5/alternatif-nilai', {
        id_kegiatan: Number(row.id_kegiatan),
        id_aspek: Number(row.id_aspek),
        nilai_kriteria: payloadItems,
      });
      setSuccess(res.message || `Nilai alternatif untuk "${row.nama_kegiatan}" (${row.nama_aspek}) berhasil disimpan.`);
      await loadMatrix();
      await notifyParent();
    } catch (err) {
      setError(err.message || 'Gagal menyimpan nilai alternatif kriteria.');
    } finally {
      setSaving(false);
    }
  };

  // --- HANDLERS SUBTAB 3: PEMETAAN SKOR 1-100 -> 1-5 ---
  const openMapModal = (item = null) => {
    if (item) {
      setEditingMapId(item.id_pemetaan);
      setMapForm({
        id_aspek: String(item.id_aspek),
        tingkat_kesulitan: item.tingkat_kesulitan,
        skor_min: String(item.skor_min),
        skor_max: String(item.skor_max),
        nilai_kesesuaian: String(item.nilai_kesesuaian),
        label_kategori: item.label_kategori || '',
        dasar_pedagogis: item.dasar_pedagogis || '',
        is_active: Number(item.is_active) === 1 ? 1 : 0,
      });
    } else {
      setEditingMapId(null);
      setMapForm({
        ...INITIAL_MAP_FORM,
        id_aspek: selectedAspekId || (aspekList[0] ? String(aspekList[0].id_aspek) : ''),
        tingkat_kesulitan: filterKesulitan || 'mudah',
      });
    }
    setShowMapModal(true);
  };

  const handleSavePemetaan = async (e) => {
    e.preventDefault();
    if (!selectedConfigId) return;
    setSaving(true);
    setError('');
    setSuccess('');
    try {
      const payload = {
        id_aspek: Number(mapForm.id_aspek),
        tingkat_kesulitan: mapForm.tingkat_kesulitan,
        skor_min: Number(mapForm.skor_min),
        skor_max: Number(mapForm.skor_max),
        nilai_kesesuaian: Number(mapForm.nilai_kesesuaian),
        label_kategori: mapForm.label_kategori.trim(),
        dasar_pedagogis: mapForm.dasar_pedagogis.trim() || null,
        is_active: Number(mapForm.is_active) === 1 ? 1 : 0,
      };
      if (editingMapId) {
        const res = await api.put(`/guru/modul5/pemetaan-skor/${editingMapId}`, payload);
        setSuccess(res.message || 'Aturan pemetaan skor berhasil diperbarui.');
      } else {
        const res = await api.post(
          `/guru/modul5/konfigurasi/${selectedConfigId}/pemetaan-skor`,
          payload
        );
        setSuccess(res.message || 'Aturan pemetaan skor baru berhasil ditambahkan.');
      }
      setShowMapModal(false);
      await loadPemetaan();
      await notifyParent();
    } catch (err) {
      setError(err.message || 'Gagal menyimpan aturan pemetaan skor.');
    } finally {
      setSaving(false);
    }
  };

  const handleDeletePemetaan = async (item) => {
    const ok = await sweetConfirm({
      title: 'Hapus Aturan Pemetaan?',
      text: `Hapus aturan pemetaan "${item.nama_aspek}" (${item.tingkat_kesulitan}, skor ${item.skor_min}–${item.skor_max})?`,
      icon: 'danger',
      confirmText: 'Ya, Hapus',
    });
    if (!ok) return;
    setSaving(true);
    setError('');
    setSuccess('');
    try {
      const res = await api.delete(`/guru/modul5/pemetaan-skor/${item.id_pemetaan}`);
      setSuccess(res.message || 'Aturan pemetaan skor berhasil dihapus.');
      await loadPemetaan();
      await notifyParent();
    } catch (err) {
      setError(err.message || 'Gagal menghapus aturan pemetaan skor.');
    } finally {
      setSaving(false);
    }
  };

  const filteredPemetaan = useMemo(() => {
    return pemetaanList.filter((item) => {
      if (filterKesulitan && item.tingkat_kesulitan !== filterKesulitan) return false;
      return true;
    });
  }, [pemetaanList, filterKesulitan]);

  const isConfigLocked = Boolean(activeConfig?.terkunci_riwayat);

  return (
    <div className="d-flex flex-column gap-4">
      <AlertMessage message={error ? { type: 'error', text: error } : null} onClose={() => setError('')} />
      <AlertMessage message={success ? { type: 'success', text: success } : null} onClose={() => setSuccess('')} />

      {/* FILTER KONTEKS BERSAMA */}
      <div className="theme-card">
        <div className="theme-card-header">
          <div className="theme-card-title">
            <i className="fas fa-tools" /> Pengelolaan Kegiatan Semester, Nilai Alternatif & Pemetaan Skor SAW
          </div>
          {activeConfig && (
            <StatusKonfigurasiBadge
              status={activeConfig.status_validasi}
              isActive={activeConfig.is_active}
            />
          )}
        </div>

        <div className="row g-3 align-items-end">
          <div className="col-md-4">
            <label className="form-label fw-semibold small text-muted mb-1">Semester / Periode</label>
            <select
              className="form-select-theme"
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
            <label className="form-label fw-semibold small text-muted mb-1">Versi Konfigurasi SAW</label>
            <select
              className="form-select-theme"
              value={selectedConfigId}
              onChange={(e) => setSelectedConfigId(e.target.value)}
            >
              {configs.length === 0 && <option value="">Belum ada konfigurasi</option>}
              {configs.map((c) => (
                <option key={c.id_konfigurasi} value={c.id_konfigurasi}>
                  {c.kode_versi} — {c.nama_konfigurasi} (
                  {c.status_validasi === 'tervalidasi' && Number(c.is_active) === 1
                    ? 'Aktif'
                    : c.status_validasi}
                  )
                </option>
              ))}
            </select>
          </div>
          <div className="col-md-4">
            <label className="form-label fw-semibold small text-muted mb-1">Filter Aspek Perkembangan</label>
            <select
              className="form-select-theme"
              value={selectedAspekId}
              onChange={(e) => setSelectedAspekId(e.target.value)}
            >
              <option value="">Semua 7 Aspek Perkembangan</option>
              {aspekList.map((a) => (
                <option key={a.id_aspek} value={a.id_aspek}>
                  {a.nama_aspek}
                </option>
              ))}
            </select>
          </div>
        </div>

        {/* SUB-NAVIGASI */}
        <div className="d-flex flex-wrap gap-2 mt-4 pt-3 border-top">
          <button
            type="button"
            className={subTab === 'kegiatan-semester' ? 'btn-theme btn-theme-dark-green btn-sm-action' : 'btn-theme btn-theme-outline btn-sm-action'}
            onClick={() => setSubTab('kegiatan-semester')}
          >
            <i className="fas fa-calendar-check" /> 1. Kegiatan per Semester ({semesterActivities.length})
          </button>
          <button
            type="button"
            className={subTab === 'nilai-alternatif' ? 'btn-theme btn-theme-dark-green btn-sm-action' : 'btn-theme btn-theme-outline btn-sm-action'}
            onClick={() => setSubTab('nilai-alternatif')}
          >
            <i className="fas fa-table" /> 2. Nilai Alternatif per Kriteria ({matrixStats.lengkap_count}/
            {matrixRows.length} Lengkap)
          </button>
          <button
            type="button"
            className={subTab === 'pemetaan-skor' ? 'btn-theme btn-theme-dark-green btn-sm-action' : 'btn-theme btn-theme-outline btn-sm-action'}
            onClick={() => setSubTab('pemetaan-skor')}
          >
            <i className="fas fa-project-diagram" /> 3. Pemetaan Skor Anak 1–100 ke Skala 1–5 (
            {pemetaanList.length})
          </button>
        </div>
      </div>

      {/* PANEL 1: KEGIATAN PER SEMESTER */}
      {subTab === 'kegiatan-semester' && (
        <div className="theme-card">
          <div className="theme-card-header">
            <div className="theme-card-title">
              <i className="fas fa-cubes" /> Penugasan Kegiatan Master Modul 4 ke Semester
            </div>
            <span className="badge-theme badge-blue">Tanpa Duplikasi Master Kegiatan</span>
          </div>

          <p className="text-muted small mb-3">
            Kegiatan yang dibuat pada Modul 4 tersimpan sebagai master katalog dan dapat ditugaskan ulang ke berbagai
            semester. Hanya kegiatan yang ditugaskan dan aktif pada semester terpilih yang akan menjadi kandidat
            alternatif perhitungan SAW.
          </p>

          <form onSubmit={handleAssignActivity} className="p-3 rounded-3 border bg-light mb-4">
            <div className="row g-3 align-items-end">
              <div className="col-md-5">
                <label className="form-label fw-semibold small">Pilih Kegiatan dari Master Modul 4</label>
                <select
                  className="form-select-theme"
                  value={assignForm.id_kegiatan}
                  onChange={(e) => setAssignForm((p) => ({ ...p, id_kegiatan: e.target.value }))}
                  required
                >
                  <option value="">-- Pilih kegiatan pembelajaran --</option>
                  {masterCatalog.map((k) => (
                    <option key={k.id_kegiatan} value={k.id_kegiatan}>
                      {k.nama_kegiatan} ({k.tingkat_kesulitan})
                    </option>
                  ))}
                </select>
              </div>
              <div className="col-md-5">
                <label className="form-label fw-semibold small">Catatan Penggunaan Semester (Opsional)</label>
                <input
                  type="text"
                  className="form-control-theme"
                  placeholder="Contoh: Diprioritaskan untuk tema minggu ke-3"
                  value={assignForm.catatan_semester}
                  onChange={(e) => setAssignForm((p) => ({ ...p, catatan_semester: e.target.value }))}
                />
              </div>
              <div className="col-md-2">
                <button
                  type="submit"
                  className="btn-theme btn-theme-green w-100"
                  disabled={saving || !selectedPeriodeId || !assignForm.id_kegiatan}
                >
                  <i className="fas fa-plus" /> Tugaskan
                </button>
              </div>
            </div>
          </form>

          {loadingSemesterKeg ? (
            <LoadingState message="Memuat daftar kegiatan semester..." />
          ) : semesterActivities.length === 0 ? (
            <EmptyState
              icon="fas fa-calendar-times"
              title="Belum ada kegiatan yang ditugaskan di semester ini"
              description="Pilih kegiatan dari katalog master di atas agar tersedia sebagai kandidat alternatif SAW."
            />
          ) : (
            <div className="theme-table-wrapper">
              <table className="theme-table">
                <thead>
                  <tr>
                    <th>Nama Kegiatan</th>
                    <th>Tingkat Kesulitan</th>
                    <th>Catatan Semester</th>
                    <th className="text-center">Status Semester</th>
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
                        {Number(row.aktif_semester) === 1 ? (
                          <span className="badge-theme badge-green">Aktif di Semester</span>
                        ) : (
                          <span className="badge-theme badge-danger">Nonaktif Sementara</span>
                        )}
                      </td>
                      <td className="text-end">
                        <div className="d-inline-flex gap-1">
                          <button
                            type="button"
                            className="btn-theme btn-theme-outline btn-sm-action"
                            onClick={() => handleToggleSemesterActivity(row)}
                            disabled={saving}
                          >
                            {Number(row.aktif_semester) === 1 ? 'Nonaktifkan' : 'Aktifkan'}
                          </button>
                          <button
                            type="button"
                            className="btn btn-sm btn-outline-danger"
                            onClick={() => handleRemoveSemesterActivity(row)}
                            disabled={saving}
                            title="Lepaskan dari semester"
                          >
                            <i className="fas fa-unlink" />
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

      {/* PANEL 2: NILAI ALTERNATIF PER KRITERIA SAW */}
      {subTab === 'nilai-alternatif' && (
        <div className="theme-card">
          <div className="theme-card-header">
            <div className="theme-card-title">
              <i className="fas fa-star-half-alt" /> Matriks Nilai Alternatif Kegiatan per Kriteria SAW
            </div>
            <div className="d-flex gap-2">
              <span className="badge-theme badge-green">Lengkap: {matrixStats.lengkap_count}</span>
              {matrixStats.belum_lengkap_count > 0 && (
                <span className="badge-theme badge-orange">
                  Belum Lengkap: {matrixStats.belum_lengkap_count}
                </span>
              )}
            </div>
          </div>

          <p className="text-muted small mb-3">
            Setiap kegiatan aktif pada semester terpilih dinilai terhadap kriteria manual SAW (misalnya manfaat
            perkembangan, kemudahan pelaksanaan, efisiensi waktu/alat). Kriteria kesesuaian skor anak dihitung otomatis
            dari pemetaan skor 1–100. Indikator terkait dari Modul 4 ditampilkan sebagai acuan penilaian Guru.
          </p>

          {loadingMatrix ? (
            <LoadingState message="Memuat matriks nilai alternatif..." />
          ) : matrixRows.length === 0 ? (
            <EmptyState
              icon="fas fa-tasks"
              title="Belum ada alternatif kegiatan aktif pada semester/aspek ini"
              description="Tugaskan kegiatan Modul 4 ke semester ini pada tab Kegiatan per Semester terlebih dahulu."
              action={
                <button
                  type="button"
                  className="btn-theme btn-theme-green btn-sm-action"
                  onClick={() => setSubTab('kegiatan-semester')}
                >
                  <i className="fas fa-calendar-plus" /> Tugaskan Kegiatan ke Semester
                </button>
              }
            />
          ) : (
            <div className="d-flex flex-column gap-3">
              {matrixRows.map((row) => {
                const rowKey = `${row.id_kegiatan}:${row.id_aspek}`;
                const rowDraft = draftValues[rowKey] || {};
                return (
                  <div
                    key={rowKey}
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
                          <strong>Indikator Perkembangan Terkait:</strong>{' '}
                          {(row.indikator_terkait || []).length > 0
                            ? row.indikator_terkait.map((ind) => ind.nama_indikator).join('; ')
                            : 'Belum ada indikator khusus yang ditautkan pada Modul 4.'}
                        </div>
                      </div>
                      <div className="d-flex align-items-center gap-2">
                        {row.lengkap ? (
                          <span className="badge-theme badge-green">
                            <i className="fas fa-check-circle" /> Nilai Kriteria Lengkap
                          </span>
                        ) : (
                          <span className="badge-theme badge-orange">
                            <i className="fas fa-exclamation-triangle" /> Belum Lengkap (
                            {(row.kriteria_kurang || []).join(', ')})
                          </span>
                        )}
                      </div>
                    </div>

                    <div className="row g-3 align-items-end">
                      {(row.nilai_kriteria || []).map((nk) => {
                        const cell = rowDraft[nk.id_kriteria] || { nilai: '', catatan_penilaian: '' };
                        return (
                          <div className="col-md-4" key={nk.id_kriteria}>
                            <label className="form-label fw-semibold small mb-1">
                              {nk.kode_kriteria} — {nk.nama_kriteria}{' '}
                              <span className="text-muted">
                                ({nk.jenis_kriteria}, skala {nk.skala_min}–{nk.skala_max})
                              </span>
                            </label>
                            <input
                              type="number"
                              step="0.01"
                              min={nk.skala_min}
                              max={nk.skala_max}
                              className="form-control-theme mb-1"
                              placeholder={`Isi ${nk.skala_min}–${nk.skala_max}`}
                              value={cell.nilai}
                              onChange={(e) =>
                                handleNilaiChange(rowKey, nk.id_kriteria, 'nilai', e.target.value)
                              }
                            />
                            <input
                              type="text"
                              className="form-control-theme"
                              style={{ fontSize: '0.8rem', padding: '6px 10px' }}
                              placeholder="Catatan penilaian (opsional)"
                              value={cell.catatan_penilaian}
                              onChange={(e) =>
                                handleNilaiChange(
                                  rowKey,
                                  nk.id_kriteria,
                                  'catatan_penilaian',
                                  e.target.value
                                )
                              }
                            />
                          </div>
                        );
                      })}
                    </div>

                    <div className="d-flex justify-content-end mt-3">
                      <button
                        type="button"
                        className="btn-theme btn-theme-green btn-sm-action"
                        disabled={saving || (row.nilai_kriteria || []).length === 0}
                        onClick={() => handleSaveRowNilai(row)}
                      >
                        <i className="fas fa-save" /> Simpan Nilai Alternatif
                      </button>
                    </div>
                  </div>
                );
              })}
            </div>
          )}
        </div>
      )}

      {/* PANEL 3: PEMETAAN SKOR ANAK 1-100 -> SKALA 1-5 */}
      {subTab === 'pemetaan-skor' && (
        <div className="theme-card">
          <div className="theme-card-header">
            <div className="theme-card-title">
              <i className="fas fa-sliders-h" /> Pemetaan Skor Perkembangan Anak (1–100) ke Skala Kesesuaian (1–5)
            </div>
            {!isConfigLocked && (
              <button
                type="button"
                className="btn-theme btn-theme-green btn-sm-action"
                onClick={() => openMapModal(null)}
                disabled={saving || !selectedConfigId}
              >
                <i className="fas fa-plus" /> Tambah Aturan Pemetaan
              </button>
            )}
          </div>

          {isConfigLocked && (
            <div className="alert alert-info d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
              <div>
                <i className="fas fa-lock me-2" />
                Versi konfigurasi <strong>{activeConfig?.kode_versi}</strong> sudah dipakai pada riwayat perhitungan SAW
                sehingga aturan pemetaan skor terkunci. Salin ke versi baru melalui tab Konfigurasi Kriteria SAW untuk
                mengubah aturan pemetaan.
              </div>
              {onNavigateTab && (
                <button
                  type="button"
                  className="btn-theme btn-theme-outline btn-sm-action"
                  onClick={() => onNavigateTab('konfigurasi')}
                >
                  Buka Konfigurasi SAW
                </button>
              )}
            </div>
          )}

          <div className="row g-3 align-items-end mb-3">
            <div className="col-md-4">
              <label className="form-label fw-semibold small text-muted mb-1">Filter Tingkat Kesulitan</label>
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
            <div className="col-md-8 small text-muted">
              Sistem mencegah rentang skor yang bertabrakan pada aspek dan tingkat kesulitan yang sama agar konversi skor
              1–100 ke skala 1–5 bersifat konsisten.
            </div>
          </div>

          {loadingPemetaan ? (
            <LoadingState message="Memuat tabel aturan pemetaan skor..." />
          ) : filteredPemetaan.length === 0 ? (
            <EmptyState
              icon="fas fa-project-diagram"
              title="Belum ada aturan pemetaan skor"
              description="Tambahkan aturan konversi skor 1–100 ke skala 1–5 per aspek dan tingkat kesulitan kegiatan."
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
                    <th>Label Kategori & Dasar Pedagogis</th>
                    <th className="text-center">Status</th>
                    {!isConfigLocked && <th className="text-end">Aksi</th>}
                  </tr>
                </thead>
                <tbody>
                  {filteredPemetaan.map((item) => (
                    <tr key={item.id_pemetaan}>
                      <td className="fw-bold text-dark">{item.nama_aspek}</td>
                      <td>
                        <KesulitanBadge tingkat={item.tingkat_kesulitan} />
                      </td>
                      <td className="text-center fw-bold">
                        {item.skor_min} – {item.skor_max}
                      </td>
                      <td className="text-center">
                        <span className="badge-theme badge-green fs-6">{Number(item.nilai_kesesuaian)}</span>
                      </td>
                      <td>
                        <div className="fw-semibold text-dark">{item.label_kategori}</div>
                        {item.dasar_pedagogis && (
                          <div className="small text-muted">{item.dasar_pedagogis}</div>
                        )}
                      </td>
                      <td className="text-center">
                        {Number(item.is_active) === 1 ? (
                          <span className="badge-theme badge-green">Aktif</span>
                        ) : (
                          <span className="badge-theme badge-danger">Nonaktif</span>
                        )}
                      </td>
                      {!isConfigLocked && (
                        <td className="text-end">
                          <div className="d-inline-flex gap-1">
                            <button
                              type="button"
                              className="btn-theme btn-theme-outline btn-sm-action"
                              onClick={() => openMapModal(item)}
                            >
                              <i className="fas fa-edit" />
                            </button>
                            <button
                              type="button"
                              className="btn btn-sm btn-outline-danger"
                              onClick={() => handleDeletePemetaan(item)}
                            >
                              <i className="fas fa-trash" />
                            </button>
                          </div>
                        </td>
                      )}
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}
        </div>
      )}

      {/* MODAL TAMBAH / EDIT ATURAN PEMETAAN SKOR */}
      {showMapModal && (
        <div className="theme-modal-backdrop" onClick={() => setShowMapModal(false)}>
          <div className="theme-modal" style={{ maxWidth: '620px' }} onClick={(e) => e.stopPropagation()}>
            <div className="theme-modal-header">
              <h4>
                <i className="fas fa-sliders-h" />{' '}
                {editingMapId ? 'Edit Aturan Pemetaan Skor' : 'Tambah Aturan Pemetaan Skor'}
              </h4>
              <button
                type="button"
                className="theme-modal-close"
                onClick={() => setShowMapModal(false)}
              >
                <i className="fas fa-times" />
              </button>
            </div>
            <form onSubmit={handleSavePemetaan}>
              <div className="theme-modal-body">
                <div className="row g-3">
                  <div className="col-md-6">
                    <label className="form-label fw-semibold small">Aspek Perkembangan</label>
                    <select
                      className="form-select-theme"
                      value={mapForm.id_aspek}
                      onChange={(e) => setMapForm((p) => ({ ...p, id_aspek: e.target.value }))}
                      required
                    >
                      {aspekList.map((a) => (
                        <option key={a.id_aspek} value={a.id_aspek}>
                          {a.nama_aspek}
                        </option>
                      ))}
                    </select>
                  </div>
                  <div className="col-md-6">
                    <label className="form-label fw-semibold small">Tingkat Kesulitan Kegiatan</label>
                    <select
                      className="form-select-theme"
                      value={mapForm.tingkat_kesulitan}
                      onChange={(e) =>
                        setMapForm((p) => ({ ...p, tingkat_kesulitan: e.target.value }))
                      }
                    >
                      <option value="mudah">Mudah</option>
                      <option value="sedang">Sedang</option>
                      <option value="sulit">Sulit</option>
                    </select>
                  </div>
                  <div className="col-md-4">
                    <label className="form-label fw-semibold small">Skor Min (1–100)</label>
                    <input
                      type="number"
                      min="1"
                      max="100"
                      className="form-control-theme"
                      value={mapForm.skor_min}
                      onChange={(e) => setMapForm((p) => ({ ...p, skor_min: e.target.value }))}
                      required
                    />
                  </div>
                  <div className="col-md-4">
                    <label className="form-label fw-semibold small">Skor Maks (1–100)</label>
                    <input
                      type="number"
                      min="1"
                      max="100"
                      className="form-control-theme"
                      value={mapForm.skor_max}
                      onChange={(e) => setMapForm((p) => ({ ...p, skor_max: e.target.value }))}
                      required
                    />
                  </div>
                  <div className="col-md-4">
                    <label className="form-label fw-semibold small">Nilai Kesesuaian (1–5)</label>
                    <input
                      type="number"
                      step="0.5"
                      min="1"
                      max="5"
                      className="form-control-theme"
                      value={mapForm.nilai_kesesuaian}
                      onChange={(e) =>
                        setMapForm((p) => ({ ...p, nilai_kesesuaian: e.target.value }))
                      }
                      required
                    />
                  </div>
                  <div className="col-12">
                    <label className="form-label fw-semibold small">Label Kategori</label>
                    <input
                      type="text"
                      className="form-control-theme"
                      placeholder="Contoh: Sangat Tepat untuk Stimulus Dasar"
                      value={mapForm.label_kategori}
                      onChange={(e) => setMapForm((p) => ({ ...p, label_kategori: e.target.value }))}
                      required
                    />
                  </div>
                  <div className="col-12">
                    <label className="form-label fw-semibold small">Dasar Pedagogis</label>
                    <textarea
                      rows={2}
                      className="form-control-theme"
                      placeholder="Penjelasan mengapa skor perkembangan ini sesuai dengan tingkat kesulitan kegiatan tersebut..."
                      value={mapForm.dasar_pedagogis}
                      onChange={(e) => setMapForm((p) => ({ ...p, dasar_pedagogis: e.target.value }))}
                    />
                  </div>
                  <div className="col-12">
                    <label className="d-inline-flex align-items-center gap-2 small fw-semibold" style={{ cursor: 'pointer' }}>
                      <input
                        type="checkbox"
                        checked={Number(mapForm.is_active) === 1}
                        onChange={(e) =>
                          setMapForm((p) => ({ ...p, is_active: e.target.checked ? 1 : 0 }))
                        }
                      />
                      Aturan Pemetaan Aktif
                    </label>
                  </div>
                </div>
              </div>
              <div className="theme-modal-footer">
                <button
                  type="button"
                  className="btn-theme btn-theme-outline"
                  onClick={() => setShowMapModal(false)}
                >
                  Batal
                </button>
                <button type="submit" className="btn-theme btn-theme-green" disabled={saving}>
                  <i className="fas fa-save" /> {saving ? 'Menyimpan...' : 'Simpan Aturan'}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}
    </div>
  );
}
