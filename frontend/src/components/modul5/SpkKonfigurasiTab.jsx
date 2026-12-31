import React, { useState, useEffect, useCallback, useMemo } from 'react';
import api from '../../services/api';
import { AlertMessage, LoadingState, EmptyState, formatWaktuId } from '../ModulHelpers';
import { StatusKonfigurasiBadge } from './SpkStatusBadges';
import { sweetConfirm } from '../../utils/sweetAlert';

const INITIAL_CRITERIA_FORM = {
  kode_kriteria: '',
  nama_kriteria: '',
  jenis_kriteria: 'benefit',
  bobot_persen: '',
  sumber_nilai: 'manual_alternatif',
  skala_min: '1',
  skala_max: '5',
  panduan_penilaian: '',
  urutan: '1',
  is_active: 1,
};

export default function SpkKonfigurasiTab({
  periodeList = [],
  apiPrefix = '/guru/modul5',
  readOnly = false,
  onConfigChanged,
  onNavigateTab,
}) {
  const [configs, setConfigs] = useState([]);
  const [selectedId, setSelectedId] = useState('');
  const [loading, setLoading] = useState(true);
  const [submitting, setSubmitting] = useState(false);
  const [error, setError] = useState('');
  const [success, setSuccess] = useState('');

  // Modal buat / salin konfigurasi baru
  const [showNewModal, setShowNewModal] = useState(false);
  const [newForm, setNewForm] = useState({
    kode_versi: '',
    nama_konfigurasi: '',
    id_periode: '',
    clone_from_id: '',
    catatan_validasi: '',
  });

  // Form edit metadata konfigurasi
  const [editingMeta, setEditingMeta] = useState(false);
  const [metaForm, setMetaForm] = useState({
    nama_konfigurasi: '',
    id_periode: '',
    catatan_validasi: '',
  });

  // Modal tambah / edit kriteria
  const [showKriteriaModal, setShowKriteriaModal] = useState(false);
  const [editingKriteriaId, setEditingKriteriaId] = useState(null);
  const [kriteriaForm, setKriteriaForm] = useState(INITIAL_CRITERIA_FORM);

  // Form konfirmasi validasi & aktivasi
  const [validasiCatatan, setValidasiCatatan] = useState('');

  const loadConfigs = useCallback(
    async (preferId = null) => {
      setLoading(true);
      setError('');
      try {
        const res = await api.get(`${apiPrefix}/konfigurasi`);
        const list = res.konfigurasi || [];
        setConfigs(list);

        if (list.length > 0) {
          const targetId = preferId
            ? String(preferId)
            : selectedId && list.some((c) => String(c.id_konfigurasi) === String(selectedId))
              ? String(selectedId)
              : String(
                  (list.find((c) => Number(c.is_active) === 1 && c.status_validasi === 'tervalidasi') ||
                    list[0]
                  ).id_konfigurasi
                );
          setSelectedId(targetId);
        } else {
          setSelectedId('');
        }
      } catch (err) {
        setError(err.message || 'Gagal memuat daftar versi konfigurasi SAW.');
      } finally {
        setLoading(false);
      }
    },
    [selectedId]
  );

  useEffect(() => {
    loadConfigs();
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, []);

  const activeConfig = useMemo(
    () => configs.find((c) => String(c.id_konfigurasi) === String(selectedId)) || null,
    [configs, selectedId]
  );

  useEffect(() => {
    if (activeConfig) {
      setMetaForm({
        nama_konfigurasi: activeConfig.nama_konfigurasi || '',
        id_periode: activeConfig.id_periode ? String(activeConfig.id_periode) : '',
        catatan_validasi: activeConfig.catatan_validasi || '',
      });
      setValidasiCatatan(activeConfig.catatan_validasi || '');
      setEditingMeta(false);
    }
  }, [activeConfig]);

  const notifyParent = async () => {
    if (onConfigChanged) await onConfigChanged();
  };

  const openCreateModal = (cloneSource = null) => {
    const suffix = new Date().toISOString().slice(0, 10).replace(/-/g, '');
    setNewForm({
      kode_versi: cloneSource ? `${cloneSource.kode_versi}-REV` : `V-${suffix}`,
      nama_konfigurasi: cloneSource
        ? `Salinan ${cloneSource.nama_konfigurasi}`
        : 'Konfigurasi Kriteria & Bobot SAW Baru',
      id_periode: cloneSource?.id_periode ? String(cloneSource.id_periode) : '',
      clone_from_id: cloneSource ? String(cloneSource.id_konfigurasi) : '',
      catatan_validasi: '',
    });
    setShowNewModal(true);
  };

  const handleCreateConfig = async (e) => {
    e.preventDefault();
    setSubmitting(true);
    setError('');
    setSuccess('');
    try {
      const payload = {
        kode_versi: newForm.kode_versi.trim(),
        nama_konfigurasi: newForm.nama_konfigurasi.trim(),
        id_periode: newForm.id_periode ? Number(newForm.id_periode) : null,
        clone_from_id: newForm.clone_from_id ? Number(newForm.clone_from_id) : null,
        catatan_validasi: newForm.catatan_validasi.trim() || null,
      };
      const res = await api.post('/guru/modul5/konfigurasi', payload);
      const createdId = res.konfigurasi?.id_konfigurasi || null;
      setShowNewModal(false);
      setSuccess(res.message || 'Versi konfigurasi SAW baru berhasil dibuat sebagai draft.');
      await loadConfigs(createdId);
      await notifyParent();
    } catch (err) {
      setError(err.message || 'Gagal membuat versi konfigurasi baru.');
    } finally {
      setSubmitting(false);
    }
  };

  const handleUpdateMeta = async (e) => {
    e.preventDefault();
    if (!activeConfig) return;
    setSubmitting(true);
    setError('');
    setSuccess('');
    try {
      const res = await api.put(`/guru/modul5/konfigurasi/${activeConfig.id_konfigurasi}`, {
        nama_konfigurasi: metaForm.nama_konfigurasi.trim(),
        id_periode: metaForm.id_periode ? Number(metaForm.id_periode) : null,
        catatan_validasi: metaForm.catatan_validasi.trim() || null,
      });
      setEditingMeta(false);
      setSuccess(res.message || 'Metadata konfigurasi SAW berhasil diperbarui.');
      await loadConfigs(activeConfig.id_konfigurasi);
      await notifyParent();
    } catch (err) {
      setError(err.message || 'Gagal memperbarui metadata konfigurasi.');
    } finally {
      setSubmitting(false);
    }
  };

  const openKriteriaModal = (kriteria = null) => {
    if (!activeConfig) return;
    if (kriteria) {
      setEditingKriteriaId(kriteria.id_kriteria);
      setKriteriaForm({
        kode_kriteria: kriteria.kode_kriteria || '',
        nama_kriteria: kriteria.nama_kriteria || '',
        jenis_kriteria: kriteria.jenis_kriteria || 'benefit',
        bobot_persen: String(kriteria.bobot_persen ?? ''),
        sumber_nilai: kriteria.sumber_nilai || 'manual_alternatif',
        skala_min: String(kriteria.skala_min ?? '1'),
        skala_max: String(kriteria.skala_max ?? '5'),
        panduan_penilaian: kriteria.panduan_penilaian || '',
        urutan: String(kriteria.urutan ?? '1'),
        is_active: Number(kriteria.is_active) === 1 ? 1 : 0,
      });
    } else {
      const existingList = activeConfig.kriteria || [];
      setEditingKriteriaId(null);
      setKriteriaForm({
        ...INITIAL_CRITERIA_FORM,
        kode_kriteria: `C${existingList.length + 1}`,
        urutan: String(existingList.length + 1),
      });
    }
    setShowKriteriaModal(true);
  };

  const handleSaveKriteria = async (e) => {
    e.preventDefault();
    if (!activeConfig) return;
    setSubmitting(true);
    setError('');
    setSuccess('');
    try {
      const payload = {
        kode_kriteria: kriteriaForm.kode_kriteria.trim(),
        nama_kriteria: kriteriaForm.nama_kriteria.trim(),
        jenis_kriteria: kriteriaForm.jenis_kriteria,
        bobot_persen: Number(kriteriaForm.bobot_persen),
        sumber_nilai: kriteriaForm.sumber_nilai,
        skala_min: Number(kriteriaForm.skala_min),
        skala_max: Number(kriteriaForm.skala_max),
        panduan_penilaian: kriteriaForm.panduan_penilaian.trim() || null,
        urutan: Number(kriteriaForm.urutan) || 1,
        is_active: Number(kriteriaForm.is_active) === 1 ? 1 : 0,
      };
      if (editingKriteriaId) {
        const res = await api.put(`/guru/modul5/kriteria/${editingKriteriaId}`, payload);
        setSuccess(res.message || 'Kriteria SAW berhasil diperbarui.');
      } else {
        const res = await api.post(
          `/guru/modul5/konfigurasi/${activeConfig.id_konfigurasi}/kriteria`,
          payload
        );
        setSuccess(res.message || 'Kriteria SAW baru berhasil ditambahkan.');
      }
      setShowKriteriaModal(false);
      await loadConfigs(activeConfig.id_konfigurasi);
      await notifyParent();
    } catch (err) {
      setError(err.message || 'Gagal menyimpan kriteria SAW.');
    } finally {
      setSubmitting(false);
    }
  };

  const handleDeleteKriteria = async (kriteria) => {
    const ok = await sweetConfirm({
      title: 'Hapus Kriteria SAW?',
      text: `Hapus kriteria "${kriteria.nama_kriteria}" (${kriteria.kode_kriteria})?`,
      icon: 'danger',
      confirmText: 'Ya, Hapus',
    });
    if (!ok) return;
    setSubmitting(true);
    setError('');
    setSuccess('');
    try {
      const res = await api.delete(`/guru/modul5/kriteria/${kriteria.id_kriteria}`);
      setSuccess(res.message || 'Kriteria SAW berhasil dihapus.');
      await loadConfigs(activeConfig?.id_konfigurasi);
      await notifyParent();
    } catch (err) {
      setError(err.message || 'Gagal menghapus kriteria SAW.');
    } finally {
      setSubmitting(false);
    }
  };

  const handleValidateAndActivate = async () => {
    if (!activeConfig) return;
    const ok = await sweetConfirm({
      title: 'Validasi & Aktifkan Konfigurasi?',
      text: `Validasi dan aktifkan versi "${activeConfig.kode_versi} — ${activeConfig.nama_konfigurasi}" untuk perhitungan SAW?\n\nVersi tervalidasi sebelumnya (jika ada) akan otomatis dinonaktifkan secara aman tanpa menghapus riwayat.`,
      icon: 'question',
      confirmText: 'Ya, Validasi & Aktifkan',
      confirmVariant: 'green',
    });
    if (!ok) return;
    setSubmitting(true);
    setError('');
    setSuccess('');
    try {
      const res = await api.post(`/guru/modul5/konfigurasi/${activeConfig.id_konfigurasi}/validasi`, {
        catatan_validasi: validasiCatatan.trim() || null,
      });
      setSuccess(res.message || 'Konfigurasi SAW berhasil divalidasi dan diaktifkan.');
      await loadConfigs(activeConfig.id_konfigurasi);
      await notifyParent();
    } catch (err) {
      setError(err.message || 'Konfigurasi belum memenuhi syarat validasi SAW.');
    } finally {
      setSubmitting(false);
    }
  };

  const totalBobot = Number(activeConfig?.total_bobot_aktif || 0);
  const isBobotPas = Boolean(activeConfig?.bobot_valid);
  const isTerkunci = readOnly || Boolean(activeConfig?.terkunci_riwayat);
  const isDraft = activeConfig?.status_validasi === 'draft';
  const isValidatedActive =
    readOnly ||
    (activeConfig?.status_validasi === 'tervalidasi' && Number(activeConfig?.is_active) === 1);

  return (
    <div className="d-flex flex-column gap-4">
      <AlertMessage message={error ? { type: 'error', text: error } : null} onClose={() => setError('')} />
      <AlertMessage message={success ? { type: 'success', text: success } : null} onClose={() => setSuccess('')} />

      {/* PILIH & KELOLA VERSI KONFIGURASI (DISEMBUNYIKAN SEMENTARA SESUAI PERMINTAAN)
      <div className="theme-card">
        <div className="theme-card-header">
          <div className="theme-card-title">
            <i className="fas fa-sliders-h" /> Versi Konfigurasi Kriteria & Bobot SAW
          </div>
          <div className="d-flex flex-wrap gap-2">
            {activeConfig && (
              <button
                type="button"
                className="btn-theme btn-theme-outline btn-sm-action"
                onClick={() => openCreateModal(activeConfig)}
                disabled={submitting}
              >
                <i className="fas fa-copy" /> Salin ke Versi Baru
              </button>
            )}
            <button
              type="button"
              className="btn-theme btn-theme-green btn-sm-action"
              onClick={() => openCreateModal(null)}
              disabled={submitting}
            >
              <i className="fas fa-plus-circle" /> Buat Versi Draft Baru
            </button>
          </div>
        </div>

        <p className="text-muted small mb-3">
          Guru mengatur kriteria, jenis (Benefit/Cost), skala, dan bobot SAW. Perubahan hanya dapat dilakukan pada
          konfigurasi yang belum dipakai pada riwayat perhitungan. Konfigurasi berstatus <strong>Draft</strong> belum
          dapat menghitung SAW sebelum total bobot tepat <strong>100%</strong> dan <strong>Divalidasi & Diaktifkan</strong>.
        </p>

        {loading ? (
          <LoadingState message="Memuat daftar versi konfigurasi SAW..." />
        ) : configs.length === 0 ? (
          <EmptyState
            icon="fas fa-sliders-h"
            title="Belum ada konfigurasi SAW"
            description="Buat versi konfigurasi SAW draft baru untuk mulai menyusun kriteria dan bobot."
          />
        ) : (
          <div className="row g-3">
            {configs.map((cfg) => {
              const selected = String(cfg.id_konfigurasi) === String(selectedId);
              const activeFlag = cfg.status_validasi === 'tervalidasi' && Number(cfg.is_active) === 1;
              return (
                <div className="col-md-6 col-lg-4" key={cfg.id_konfigurasi}>
                  <div
                    role="button"
                    tabIndex={0}
                    onClick={() => setSelectedId(String(cfg.id_konfigurasi))}
                    onKeyDown={(e) => {
                      if (e.key === 'Enter' || e.key === ' ') setSelectedId(String(cfg.id_konfigurasi));
                    }}
                    className="p-3 rounded-3 h-100 d-flex flex-column justify-content-between"
                    style={{
                      cursor: 'pointer',
                      border: selected
                        ? '2px solid var(--green-dark)'
                        : activeFlag
                          ? '1.5px solid var(--green-light)'
                          : '1.5px solid #e2e8f0',
                      background: selected ? 'var(--green-bg)' : '#ffffff',
                      transition: 'var(--transition)',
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
                        {(cfg.kriteria || []).filter((k) => Number(k.is_active) === 1).length} kriteria aktif •
                        Total bobot:{' '}
                        <strong className={cfg.bobot_valid ? 'text-success' : 'text-danger'}>
                          {Number(cfg.total_bobot_aktif || 0).toFixed(2)}%
                        </strong>
                      </div>
                    </div>
                    <div className="d-flex flex-wrap gap-1 align-items-center pt-2 border-top small">
                      {cfg.terkunci_riwayat ? (
                        <span className="badge-theme badge-blue">
                          <i className="fas fa-lock" />{' '}
                          {cfg.jumlah_perhitungan
                            ? `Terkunci Riwayat (${cfg.jumlah_perhitungan})`
                            : 'Terkunci Riwayat'}
                        </span>
                      ) : (
                        <span className="badge-theme badge-dark-green">
                          <i className="fas fa-edit" /> Dapat Diedit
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
      */}

      {/* DETAIL & EDITOR KONFIGURASI TERPILIH */}
      {loading ? (
        <div className="theme-card">
          <LoadingState label="Memuat konfigurasi kriteria & bobot SAW..." />
        </div>
      ) : !activeConfig ? (
        <div className="theme-card">
          <EmptyState
            icon="fa-sliders-h"
            title="Konfigurasi kriteria SAW belum tersedia"
            desc="Belum ada konfigurasi kriteria dan bobot SAW yang aktif pada sistem."
          />
        </div>
      ) : (
        <div className="theme-card">
          {/* HEADER DETAIL VERSI & PERINGATAN TERKUNCI (DISEMBUNYIKAN SEMENTARA SESUAI PERMINTAAN)
          <div className="theme-card-header">
            <div>
              <div className="theme-card-title">
                <i className="fas fa-balance-scale" /> Detail Versi: {activeConfig.kode_versi} —{' '}
                {activeConfig.nama_konfigurasi}
              </div>
              <div className="small text-muted mt-1">
                Terakhir diperbarui: {formatWaktuId(activeConfig.updated_at)}
                {activeConfig.divalidasi_pada && ` • Divalidasi pada: ${formatWaktuId(activeConfig.divalidasi_pada)}`}
              </div>
            </div>
            <div className="d-flex align-items-center gap-2 flex-wrap">
              <StatusKonfigurasiBadge
                status={activeConfig.status_validasi}
                isActive={activeConfig.is_active}
              />
              {!isTerkunci && !editingMeta && (
                <button
                  type="button"
                  className="btn-theme btn-theme-outline btn-sm-action"
                  onClick={() => setEditingMeta(true)}
                >
                  <i className="fas fa-pen" /> Edit Info Versi
                </button>
              )}
            </div>
          </div>

          {isTerkunci && (
            <div className="alert alert-info d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
              <div>
                <i className="fas fa-lock me-2" />
                <strong>Versi Terkunci Demi Integritas Riwayat:</strong> Versi konfigurasi ini sudah dipakai pada
                {activeConfig.jumlah_perhitungan ? (
                  <>
                    {' '}
                    <strong>{activeConfig.jumlah_perhitungan}</strong>
                  </>
                ) : null}{' '}
                riwayat perhitungan SAW sehingga kriteria, bobot, dan pemetaannya tidak dapat diubah. Untuk
                menyesuaikan bobot/kriteria, buat salinan ke versi baru.
              </div>
              <button
                type="button"
                className="btn-theme btn-theme-outline btn-sm-action"
                onClick={() => openCreateModal(activeConfig)}
              >
                <i className="fas fa-copy" /> Salin ke Versi Baru
              </button>
            </div>
          )}

          {isDraft && (
            <div className="alert alert-warning mb-3">
              <i className="fas fa-info-circle me-2" />
              <strong>Status Draft:</strong> Versi konfigurasi ini belum divalidasi dan belum aktif, sehingga belum dapat
              digunakan untuk menghitung rekomendasi SAW sebelum seluruh syarat kesiapan terpenuhi lalu divalidasi.
            </div>
          )}
          */}

          {editingMeta && !isTerkunci && (
            <form onSubmit={handleUpdateMeta} className="p-3 rounded-3 border bg-light mb-3">
              <div className="row g-3">
                <div className="col-md-6">
                  <label className="form-label fw-semibold small">Nama Konfigurasi</label>
                  <input
                    type="text"
                    className="form-control-theme"
                    value={metaForm.nama_konfigurasi}
                    onChange={(e) => setMetaForm((p) => ({ ...p, nama_konfigurasi: e.target.value }))}
                    required
                  />
                </div>
                <div className="col-md-6">
                  <label className="form-label fw-semibold small">Semester Acuan (Opsional)</label>
                  <select
                    className="form-select-theme"
                    value={metaForm.id_periode}
                    onChange={(e) => setMetaForm((p) => ({ ...p, id_periode: e.target.value }))}
                  >
                    <option value="">Berlaku Lintas Semester</option>
                    {periodeList.map((p) => (
                      <option key={p.id_periode} value={p.id_periode}>
                        {p.nama_periode} ({p.tahun_ajaran})
                      </option>
                    ))}
                  </select>
                </div>
                <div className="col-12">
                  <label className="form-label fw-semibold small">Catatan Konfigurasi / Dasar Pedagogis</label>
                  <textarea
                    rows={2}
                    className="form-control-theme"
                    value={metaForm.catatan_validasi}
                    onChange={(e) => setMetaForm((p) => ({ ...p, catatan_validasi: e.target.value }))}
                  />
                </div>
              </div>
              <div className="d-flex justify-content-end gap-2 mt-3">
                <button
                  type="button"
                  className="btn-theme btn-theme-outline btn-sm-action"
                  onClick={() => setEditingMeta(false)}
                >
                  Batal
                </button>
                <button type="submit" className="btn-theme btn-theme-green btn-sm-action" disabled={submitting}>
                  <i className="fas fa-save" /> Simpan Perubahan
                </button>
              </div>
            </form>
          )}

          {/* INDIKATOR TOTAL BOBOT 100% */}
          <div
            className="p-3 rounded-3 border mb-3"
            style={{
              background: isBobotPas ? '#ecfdf5' : '#fef2f2',
              borderColor: isBobotPas ? '#10b981' : '#ef4444',
            }}
          >
            <div className="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
              <div className="fw-bold text-dark">
                Total Bobot Kriteria Aktif:{' '}
                <span className={isBobotPas ? 'text-success' : 'text-danger'}>
                  {totalBobot.toFixed(2)}% / 100.00%
                </span>
              </div>
              {isBobotPas ? (
                <span className="badge-theme badge-green">
                  <i className="fas fa-check" /> Total Bobot Tepat 100%
                </span>
              ) : (
                <span className="badge-theme badge-danger">
                  <i className="fas fa-exclamation-triangle" /> Total Bobot Harus Tepat 100%
                </span>
              )}
            </div>
            <div className="progress" style={{ height: '10px' }}>
              <div
                className={`progress-bar ${isBobotPas ? 'bg-success' : totalBobot > 100 ? 'bg-danger' : 'bg-warning'}`}
                style={{ width: `${Math.min(100, Math.max(0, totalBobot))}%` }}
              />
            </div>
            {!isBobotPas && (
              <div className="small text-danger fw-semibold mt-2">
                Selisih bobot saat ini: {(100 - totalBobot).toFixed(2)}%. Konfigurasi tidak dapat divalidasi dan
                diaktifkan sebelum total bobot kriteria aktif tepat 100.00%.
              </div>
            )}
          </div>

          {/* DAFTAR KRITERIA */}
          <div className="d-flex justify-content-between align-items-center mb-2">
            <h6 className="fw-bold text-dark mb-0">Daftar Kriteria Penilaian SAW</h6>
            {!isTerkunci && (
              <button
                type="button"
                className="btn-theme btn-theme-green btn-sm-action"
                onClick={() => openKriteriaModal(null)}
                disabled={submitting}
              >
                <i className="fas fa-plus" /> Tambah Kriteria
              </button>
            )}
          </div>

          {(activeConfig.kriteria || []).length === 0 ? (
            <EmptyState
              icon="fa-list-ol"
              title="Belum ada kriteria pada konfigurasi ini"
              desc="Tambahkan kriteria SAW (Benefit atau Cost) dengan total bobot aktif 100%."
            />
          ) : (
            <div className="theme-table-wrapper mb-4">
              <table className="theme-table">
                <thead>
                  <tr>
                    <th>Urutan</th>
                    <th>Kode & Nama Kriteria</th>
                    <th>Jenis</th>
                    <th>Sumber Nilai</th>
                    <th className="text-center">Skala</th>
                    <th className="text-end">Bobot (%)</th>
                    <th className="text-center">Status</th>
                    {!isTerkunci && <th className="text-end">Aksi</th>}
                  </tr>
                </thead>
                <tbody>
                  {(activeConfig.kriteria || []).map((k) => (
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
                          {k.jenis_kriteria === 'cost' ? 'Cost (Lebih kecil lebih baik)' : 'Benefit (Lebih besar lebih baik)'}
                        </span>
                      </td>
                      <td>
                        {k.sumber_nilai === 'pemetaan_skor_anak' ? (
                          <span className="badge-theme badge-blue">Otomatis dari Pemetaan Skor Anak</span>
                        ) : (
                          <span className="badge-theme badge-dark-green">Nilai Alternatif oleh Guru</span>
                        )}
                      </td>
                      <td className="text-center">
                        {Number(k.skala_min)} – {Number(k.skala_max)}
                      </td>
                      <td className="text-end fw-bold">{Number(k.bobot_persen).toFixed(2)}%</td>
                      <td className="text-center">
                        {Number(k.is_active) === 1 ? (
                          <span className="badge-theme badge-green">Aktif</span>
                        ) : (
                          <span className="badge-theme badge-danger">Nonaktif</span>
                        )}
                      </td>
                      {!isTerkunci && (
                        <td className="text-end">
                          <div className="d-inline-flex gap-1">
                            <button
                              type="button"
                              className="btn-theme btn-theme-outline btn-sm-action"
                              onClick={() => openKriteriaModal(k)}
                              title="Edit kriteria"
                            >
                              <i className="fas fa-edit" />
                            </button>
                            <button
                              type="button"
                              className="btn btn-sm btn-outline-danger"
                              onClick={() => handleDeleteKriteria(k)}
                              title="Hapus kriteria"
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

          {/* PANEL VALIDASI & AKTIVASI KONFIGURASI */}
          <div className="p-3 rounded-3 border" style={{ background: '#f8fafc' }}>
            <div className="d-flex flex-wrap justify-content-between align-items-start gap-3">
              <div style={{ flex: 1, minWidth: '260px' }}>
                <div className="fw-bold text-dark mb-1">
                  <i className="fas fa-check-double text-success me-1" /> Kelayakan Validasi & Aktivasi Versi
                </div>
                {activeConfig.siap_divalidasi ? (
                  <div className="small text-success fw-semibold">
                    Seluruh syarat konfigurasi SAW terpenuhi (kriteria aktif ada, total bobot 100%, pemetaan skor
                    1–100 lengkap di 7 aspek).
                  </div>
                ) : (
                  <div className="small text-danger">
                    <div className="fw-semibold mb-1">Belum siap divalidasi & diaktifkan karena:</div>
                    <ul className="mb-1 ps-3">
                      {(activeConfig.alasan_belum_siap || []).map((alasan, idx) => (
                        <li key={idx}>{alasan}</li>
                      ))}
                    </ul>
                  </div>
                )}
              </div>

              {!isValidatedActive && (
                <div style={{ minWidth: '280px', maxWidth: '420px', width: '100%' }}>
                  <label className="form-label fw-semibold small mb-1">
                    Catatan Pengesahan Konfigurasi (Opsional)
                  </label>
                  <input
                    type="text"
                    className="form-control-theme mb-2"
                    placeholder="Contoh: Disahkan Guru untuk Semester Ganjil"
                    value={validasiCatatan}
                    onChange={(e) => setValidasiCatatan(e.target.value)}
                  />
                  <button
                    type="button"
                    className="btn-theme btn-theme-green w-100"
                    disabled={submitting || !activeConfig.siap_divalidasi}
                    onClick={handleValidateAndActivate}
                  >
                    <i className="fas fa-shield-alt" /> Validasi & Aktifkan Versi Ini
                  </button>
                </div>
              )}
            </div>
          </div>
        </div>
      )}

      {/* MODAL BUAT / SALIN KONFIGURASI */}
      {showNewModal && (
        <div className="theme-modal-backdrop" onClick={() => setShowNewModal(false)}>
          <div className="theme-modal" style={{ maxWidth: '580px' }} onClick={(e) => e.stopPropagation()}>
            <div className="theme-modal-header">
              <h4>
                <i className="fas fa-plus-circle" />{' '}
                {newForm.clone_from_id ? 'Salin ke Versi Konfigurasi SAW Baru' : 'Buat Versi Konfigurasi SAW Draft'}
              </h4>
              <button
                type="button"
                className="theme-modal-close"
                onClick={() => setShowNewModal(false)}
              >
                <i className="fas fa-times" />
              </button>
            </div>
            <form onSubmit={handleCreateConfig}>
              <div className="theme-modal-body d-flex flex-column gap-3">
                <div>
                  <label className="form-label fw-semibold small">Kode Versi</label>
                  <input
                    type="text"
                    className="form-control-theme"
                    placeholder="Contoh: V2-GANJIL"
                    value={newForm.kode_versi}
                    onChange={(e) => setNewForm((p) => ({ ...p, kode_versi: e.target.value }))}
                    required
                  />
                </div>
                <div>
                  <label className="form-label fw-semibold small">Nama Konfigurasi</label>
                  <input
                    type="text"
                    className="form-control-theme"
                    value={newForm.nama_konfigurasi}
                    onChange={(e) => setNewForm((p) => ({ ...p, nama_konfigurasi: e.target.value }))}
                    required
                  />
                </div>
                <div>
                  <label className="form-label fw-semibold small">Salin Kriteria & Pemetaan dari Versi</label>
                  <select
                    className="form-select-theme"
                    value={newForm.clone_from_id}
                    onChange={(e) => setNewForm((p) => ({ ...p, clone_from_id: e.target.value }))}
                  >
                    <option value="">Mulai Kosong (Tanpa Salin)</option>
                    {configs.map((c) => (
                      <option key={c.id_konfigurasi} value={c.id_konfigurasi}>
                        {c.kode_versi} — {c.nama_konfigurasi}
                      </option>
                    ))}
                  </select>
                </div>
                <div>
                  <label className="form-label fw-semibold small">Semester Acuan (Opsional)</label>
                  <select
                    className="form-select-theme"
                    value={newForm.id_periode}
                    onChange={(e) => setNewForm((p) => ({ ...p, id_periode: e.target.value }))}
                  >
                    <option value="">Lintas Semester</option>
                    {periodeList.map((p) => (
                      <option key={p.id_periode} value={p.id_periode}>
                        {p.nama_periode} ({p.tahun_ajaran})
                      </option>
                    ))}
                  </select>
                </div>
                <div>
                  <label className="form-label fw-semibold small">Catatan Awal</label>
                  <textarea
                    rows={2}
                    className="form-control-theme"
                    value={newForm.catatan_validasi}
                    onChange={(e) => setNewForm((p) => ({ ...p, catatan_validasi: e.target.value }))}
                  />
                </div>
              </div>
              <div className="theme-modal-footer">
                <button
                  type="button"
                  className="btn-theme btn-theme-outline"
                  onClick={() => setShowNewModal(false)}
                >
                  Batal
                </button>
                <button type="submit" className="btn-theme btn-theme-green" disabled={submitting}>
                  <i className="fas fa-save" /> {submitting ? 'Menyimpan...' : 'Buat Versi Draft'}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}

      {/* MODAL TAMBAH / EDIT KRITERIA */}
      {showKriteriaModal && (
        <div className="theme-modal-backdrop" onClick={() => setShowKriteriaModal(false)}>
          <div className="theme-modal" style={{ maxWidth: '640px' }} onClick={(e) => e.stopPropagation()}>
            <div className="theme-modal-header">
              <h4>
                <i className="fas fa-list-check" />{' '}
                {editingKriteriaId ? 'Edit Kriteria SAW' : 'Tambah Kriteria SAW'}
              </h4>
              <button
                type="button"
                className="theme-modal-close"
                onClick={() => setShowKriteriaModal(false)}
              >
                <i className="fas fa-times" />
              </button>
            </div>
            <form onSubmit={handleSaveKriteria}>
              <div className="theme-modal-body">
                <div className="row g-3">
                  <div className="col-md-4">
                    <label className="form-label fw-semibold small">Kode Kriteria</label>
                    <input
                      type="text"
                      className="form-control-theme"
                      value={kriteriaForm.kode_kriteria}
                      onChange={(e) => setKriteriaForm((p) => ({ ...p, kode_kriteria: e.target.value }))}
                      required
                    />
                  </div>
                  <div className="col-md-8">
                    <label className="form-label fw-semibold small">Nama Kriteria</label>
                    <input
                      type="text"
                      className="form-control-theme"
                      value={kriteriaForm.nama_kriteria}
                      onChange={(e) => setKriteriaForm((p) => ({ ...p, nama_kriteria: e.target.value }))}
                      required
                    />
                  </div>
                  <div className="col-md-4">
                    <label className="form-label fw-semibold small">Jenis Kriteria</label>
                    <select
                      className="form-select-theme"
                      value={kriteriaForm.jenis_kriteria}
                      onChange={(e) => setKriteriaForm((p) => ({ ...p, jenis_kriteria: e.target.value }))}
                    >
                      <option value="benefit">Benefit (Lebih besar lebih baik)</option>
                      <option value="cost">Cost (Lebih kecil lebih baik)</option>
                    </select>
                  </div>
                  <div className="col-md-4">
                    <label className="form-label fw-semibold small">Bobot (%)</label>
                    <input
                      type="number"
                      step="0.01"
                      min="0.01"
                      max="100"
                      className="form-control-theme"
                      value={kriteriaForm.bobot_persen}
                      onChange={(e) => setKriteriaForm((p) => ({ ...p, bobot_persen: e.target.value }))}
                      required
                    />
                  </div>
                  <div className="col-md-4">
                    <label className="form-label fw-semibold small">Urutan Tampil</label>
                    <input
                      type="number"
                      min="1"
                      className="form-control-theme"
                      value={kriteriaForm.urutan}
                      onChange={(e) => setKriteriaForm((p) => ({ ...p, urutan: e.target.value }))}
                      required
                    />
                  </div>
                  <div className="col-md-6">
                    <label className="form-label fw-semibold small">Sumber Nilai Kriteria</label>
                    <select
                      className="form-select-theme"
                      value={kriteriaForm.sumber_nilai}
                      onChange={(e) => setKriteriaForm((p) => ({ ...p, sumber_nilai: e.target.value }))}
                    >
                      <option value="manual_alternatif">Nilai Alternatif oleh Guru</option>
                      <option value="pemetaan_skor_anak">Otomatis dari Pemetaan Skor Anak</option>
                    </select>
                  </div>
                  <div className="col-md-3">
                    <label className="form-label fw-semibold small">Skala Min</label>
                    <input
                      type="number"
                      step="0.01"
                      min="0.01"
                      className="form-control-theme"
                      value={kriteriaForm.skala_min}
                      onChange={(e) => setKriteriaForm((p) => ({ ...p, skala_min: e.target.value }))}
                      required
                    />
                  </div>
                  <div className="col-md-3">
                    <label className="form-label fw-semibold small">Skala Maks</label>
                    <input
                      type="number"
                      step="0.01"
                      min="0.02"
                      className="form-control-theme"
                      value={kriteriaForm.skala_max}
                      onChange={(e) => setKriteriaForm((p) => ({ ...p, skala_max: e.target.value }))}
                      required
                    />
                  </div>
                  <div className="col-12">
                    <label className="form-label fw-semibold small">Panduan Penilaian Guru</label>
                    <textarea
                      rows={2}
                      className="form-control-theme"
                      placeholder="Jelaskan arti nilai skala min hingga skala maks untuk kriteria ini..."
                      value={kriteriaForm.panduan_penilaian}
                      onChange={(e) => setKriteriaForm((p) => ({ ...p, panduan_penilaian: e.target.value }))}
                    />
                  </div>
                  <div className="col-12">
                    <label className="d-inline-flex align-items-center gap-2 small fw-semibold" style={{ cursor: 'pointer' }}>
                      <input
                        type="checkbox"
                        checked={Number(kriteriaForm.is_active) === 1}
                        onChange={(e) =>
                          setKriteriaForm((p) => ({ ...p, is_active: e.target.checked ? 1 : 0 }))
                        }
                      />
                      Kriteria Aktif (diikutsertakan dalam perhitungan total bobot 100%)
                    </label>
                  </div>
                </div>
              </div>
              <div className="theme-modal-footer">
                <button
                  type="button"
                  className="btn-theme btn-theme-outline"
                  onClick={() => setShowKriteriaModal(false)}
                >
                  Batal
                </button>
                <button type="submit" className="btn-theme btn-theme-green" disabled={submitting}>
                  <i className="fas fa-save" /> {submitting ? 'Menyimpan...' : 'Simpan Kriteria'}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}
    </div>
  );
}
