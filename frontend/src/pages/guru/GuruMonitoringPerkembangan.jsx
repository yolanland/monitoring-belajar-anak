import React, { useEffect, useState, useCallback, useMemo } from 'react';
import { Link } from 'react-router-dom';
import Layout from '../../components/Layout';
import api, { getFotoUrl, getExportUrl } from '../../services/api';
import {
  AlertMessage,
  LoadingState,
  EmptyState,
  ScoreBar,
  formatTanggalId,
  formatWaktuId,
} from '../../components/ModulHelpers';

export default function GuruMonitoringPerkembangan({
  embedded = false,
  defaultAnakId = null,
  defaultPeriodeId = '',
  onSelectAnak = null,
  onChangePeriode = null,
}) {
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);
  const [message, setMessage] = useState({ type: '', text: '' });

  // Reference & directory data
  const [aspekList, setAspekList] = useState([]);
  const [indikatorPerAspek, setIndikatorPerAspek] = useState({});
  const [periodeList, setPeriodeList] = useState([]);
  const [kelasList, setKelasList] = useState([]);
  const [anakList, setAnakList] = useState([]);

  // Selections
  const [filterKelas, setFilterKelas] = useState('');
  const [selectedAnakId, setSelectedAnakId] = useState(defaultAnakId ? String(defaultAnakId) : '');
  const [selectedPeriodeId, setSelectedPeriodeId] = useState(defaultPeriodeId ? String(defaultPeriodeId) : '');
  const [tanggalNilai, setTanggalNilai] = useState(
    new Date().toISOString().slice(0, 10)
  );
  const [catatanUmum, setCatatanUmum] = useState('');
  const [anakStatusFilter, setAnakStatusFilter] = useState('semua');
  const [anakSearch, setAnakSearch] = useState('');

  useEffect(() => {
    if (defaultAnakId) {
      setSelectedAnakId(String(defaultAnakId));
    }
  }, [defaultAnakId]);

  useEffect(() => {
    if (defaultPeriodeId) {
      setSelectedPeriodeId(String(defaultPeriodeId));
    }
  }, [defaultPeriodeId]);

  // Per-aspect inputs: { [id_aspek]: { nilai: '', indikator_ids: [], catatan_aspek: '' } }
  const [aspekInputs, setAspekInputs] = useState({});

  // History & editing state
  const [riwayatList, setRiwayatList] = useState([]);
  const [loadingRiwayat, setLoadingRiwayat] = useState(false);
  const [editingPenilaian, setEditingPenilaian] = useState(null);
  const [alasanPerubahan, setAlasanPerubahan] = useState('');
  const [exportPeriodeId, setExportPeriodeId] = useState('');

  // Modals: Detail & Log Revisi
  const [detailModal, setDetailModal] = useState(null);
  const [logModal, setLogModal] = useState(null);

  const buildBlankAspekInputs = useCallback((aspects) => {
    const map = {};
    (aspects || []).forEach((a) => {
      map[a.id_aspek] = {
        nilai: '',
        indikator_ids: [],
        catatan_aspek: '',
      };
    });
    return map;
  }, []);

  const loadInitial = useCallback(async () => {
    setLoading(true);
    try {
      const [resRef, resAnak] = await Promise.all([
        api.get('/guru/modul3/referensi'),
        api.get('/guru/modul3/anak'),
      ]);

      const aspects = resRef.aspek_list || [];
      const periods = resRef.periode_list || [];
      const students = resAnak.anak_list || [];

      setAspekList(aspects);
      setIndikatorPerAspek(resRef.indikator_per_aspek || {});
      setPeriodeList(periods);
      setKelasList(resRef.kelas_saya || resAnak.kelas_saya || []);
      setAnakList(students);
      setAspekInputs(buildBlankAspekInputs(aspects));

      if (periods.length > 0) {
        const aktif = periods.find((p) => Number(p.is_active) === 1) || periods[0];
        setSelectedPeriodeId((prev) => prev || (defaultPeriodeId ? String(defaultPeriodeId) : String(aktif.id_periode)));
      }
      if (students.length > 0) {
        setSelectedAnakId((prev) => prev || String(students[0].id_anak));
      }
    } catch (err) {
      setMessage({
        type: 'error',
        text: err.message || 'Gagal memuat referensi Monitoring Perkembangan.',
      });
    } finally {
      setLoading(false);
    }
  }, [buildBlankAspekInputs]);

  useEffect(() => {
    loadInitial();
  }, [loadInitial]);

  const loadAnakByPeriode = useCallback(async (periodeId) => {
    try {
      const params = periodeId ? { id_periode: periodeId } : {};
      const resAnak = await api.get('/guru/modul3/anak', params);
      setAnakList(resAnak.anak_list || []);
    } catch {
      // Abaikan jika gagal refresh ringan agar tidak mengganggu form
    }
  }, []);

  useEffect(() => {
    if (!loading && selectedPeriodeId) {
      loadAnakByPeriode(selectedPeriodeId);
    }
  }, [loading, selectedPeriodeId, loadAnakByPeriode]);

  const loadRiwayatAnak = useCallback(async (idAnak) => {
    if (!idAnak) {
      setRiwayatList([]);
      return;
    }
    setLoadingRiwayat(true);
    try {
      const res = await api.get('/guru/modul3/penilaian', { id_anak: idAnak });
      setRiwayatList(res.penilaian_list || []);
    } catch (err) {
      setMessage({
        type: 'error',
        text: err.message || 'Gagal memuat riwayat penilaian anak.',
      });
    } finally {
      setLoadingRiwayat(false);
    }
  }, []);

  useEffect(() => {
    if (selectedAnakId) {
      loadRiwayatAnak(selectedAnakId);
    }
  }, [selectedAnakId, loadRiwayatAnak]);

  const filteredAnakList = useMemo(
    () =>
      filterKelas
        ? anakList.filter((a) => String(a.id_kelas) === String(filterKelas))
        : anakList,
    [anakList, filterKelas]
  );

  const selectedAnak = useMemo(
    () => anakList.find((a) => String(a.id_anak) === String(selectedAnakId)),
    [anakList, selectedAnakId]
  );

  const filledAspectCount = useMemo(() => {
    return aspekList.reduce((acc, a) => {
      const val = String(aspekInputs[a.id_aspek]?.nilai ?? '').trim();
      return acc + (val !== '' ? 1 : 0);
    }, 0);
  }, [aspekList, aspekInputs]);

  const anakStatusSummary = useMemo(() => {
    let sudah = 0;
    let belum = 0;
    let sedang = 0;
    filteredAnakList.forEach((a) => {
      const isSelected = String(a.id_anak) === String(selectedAnakId);
      const isSudah = Number(a.jumlah_penilaian_modul3 || 0) > 0;
      if (isSelected) {
        sedang += 1;
      }
      if (isSudah) {
        sudah += 1;
      } else {
        belum += 1;
      }
    });
    return {
      total: filteredAnakList.length,
      sudah,
      belum,
      sedang,
    };
  }, [filteredAnakList, selectedAnakId]);

  const displayedAnakList = useMemo(() => {
    const q = anakSearch.trim().toLowerCase();
    return filteredAnakList.filter((a) => {
      const isSudah = Number(a.jumlah_penilaian_modul3 || 0) > 0;
      if (anakStatusFilter === 'belum' && isSudah) return false;
      if (anakStatusFilter === 'sudah' && !isSudah) return false;
      if (q) {
        const nama = String(a.nama_anak || '').toLowerCase();
        const kelas = String(a.nama_kelas || '').toLowerCase();
        if (!nama.includes(q) && !kelas.includes(q)) return false;
      }
      return true;
    });
  }, [filteredAnakList, anakStatusFilter, anakSearch]);

  const handleKelasChange = (newKelasId) => {
    setFilterKelas(newKelasId);
    const matching = newKelasId
      ? anakList.filter((a) => String(a.id_kelas) === String(newKelasId))
      : anakList;
    if (
      matching.length > 0 &&
      !matching.some((a) => String(a.id_anak) === String(selectedAnakId))
    ) {
      setSelectedAnakId(String(matching[0].id_anak));
      cancelEditing();
    } else if (matching.length === 0) {
      setSelectedAnakId('');
    }
  };

  const toggleIndikatorCheck = (idAspek, idIndikator) => {
    const totalInd = (indikatorPerAspek[idAspek] || []).length;
    setAspekInputs((prev) => {
      const curr = prev[idAspek] || { nilai: '', indikator_ids: [], catatan_aspek: '' };
      const exists = curr.indikator_ids.includes(idIndikator);
      const nextIds = exists
        ? curr.indikator_ids.filter((id) => id !== idIndikator)
        : [...curr.indikator_ids, idIndikator];

      let nextNilai = curr.nilai;
      if (totalInd > 0) {
        if (nextIds.length > 0) {
          const pct = Math.round((nextIds.length / totalInd) * 100);
          nextNilai = String(Math.max(1, Math.min(100, pct)));
        } else {
          nextNilai = '';
        }
      }

      return {
        ...prev,
        [idAspek]: { ...curr, indikator_ids: nextIds, nilai: nextNilai },
      };
    });
  };

  const startRevision = async (idPenilaian) => {
    setMessage({ type: '', text: '' });
    try {
      const res = await api.get(`/guru/modul3/penilaian/${idPenilaian}`);
      const p = res.penilaian;
      if (!p) return;

      const mapped = buildBlankAspekInputs(aspekList);
      (p.details || []).forEach((d) => {
        const indIds = (d.indikator_teramati || [])
          .map((i) => Number(i.id_indikator))
          .filter((n) => n > 0);
        mapped[d.id_aspek] = {
          nilai: String(d.nilai),
          indikator_ids: indIds,
          catatan_aspek: d.catatan_aspek || '',
        };
      });

      setEditingPenilaian(p);
      setSelectedAnakId(String(p.id_anak));
      setSelectedPeriodeId(String(p.id_periode));
      setTanggalNilai(p.tanggal_nilai || new Date().toISOString().slice(0, 10));
      setCatatanUmum(p.catatan_umum || '');
      setAlasanPerubahan('');
      setAspekInputs(mapped);
      window.scrollTo({ top: 0, behavior: 'smooth' });
    } catch (err) {
      setMessage({
        type: 'error',
        text: err.message || 'Gagal membuka form revisi penilaian.',
      });
    }
  };

  const cancelEditing = () => {
    setEditingPenilaian(null);
    setAlasanPerubahan('');
    setCatatanUmum('');
    setAspekInputs(buildBlankAspekInputs(aspekList));
  };

  const handleOpenDetail = async (idPenilaian) => {
    try {
      const res = await api.get(`/guru/modul3/penilaian/${idPenilaian}`);
      setDetailModal(res.penilaian || null);
    } catch (err) {
      setMessage({ type: 'error', text: err.message || 'Gagal memuat detail penilaian.' });
    }
  };

  const handleOpenLogs = async (idPenilaian) => {
    try {
      const res = await api.get(`/guru/modul3/penilaian/${idPenilaian}/riwayat`);
      setLogModal(res);
    } catch (err) {
      setMessage({ type: 'error', text: err.message || 'Gagal memuat riwayat revisi.' });
    }
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    setMessage({ type: '', text: '' });

    if (!selectedAnakId || !selectedPeriodeId || !tanggalNilai) {
      setMessage({
        type: 'error',
        text: 'Anak didik, periode penilaian, dan tanggal penilaian wajib dipilih.',
      });
      return;
    }

    if (aspekList.length !== 7) {
      setMessage({
        type: 'error',
        text: 'Tujuh aspek perkembangan wajib belum lengkap.',
      });
      return;
    }

    const aspekNilaiPayload = [];
    for (const a of aspekList) {
      const entry = aspekInputs[a.id_aspek] || {};
      const rawVal = String(entry.nilai ?? '').trim();
      if (!/^[0-9]+$/.test(rawVal)) {
        setMessage({
          type: 'error',
          text: `Skor aspek "${a.nama_aspek}" wajib berupa bilangan bulat 1–100 (tanpa desimal).`,
        });
        return;
      }
      const numVal = Number(rawVal);
      if (!Number.isInteger(numVal) || numVal < 1 || numVal > 100) {
        setMessage({
          type: 'error',
          text: `Nilai aspek "${a.nama_aspek}" harus antara 1 sampai 100.`,
        });
        return;
      }

      aspekNilaiPayload.push({
        id_aspek: a.id_aspek,
        nilai: numVal,
        indikator_ids: entry.indikator_ids || [],
        catatan_aspek: entry.catatan_aspek || '',
      });
    }

    if (editingPenilaian && !alasanPerubahan.trim()) {
      setMessage({
        type: 'error',
        text: 'Alasan revisi wajib diisi saat mengubah penilaian agar tercatat pada log riwayat.',
      });
      return;
    }

    setSaving(true);
    try {
      if (editingPenilaian) {
        const res = await api.put(`/guru/modul3/penilaian/${editingPenilaian.id_penilaian}`, {
          id_periode: Number(selectedPeriodeId),
          tanggal_nilai: tanggalNilai,
          catatan_umum: catatanUmum,
          alasan_perubahan: alasanPerubahan.trim(),
          aspek_nilai: aspekNilaiPayload,
        });
        setMessage({
          type: 'success',
          text: res.message || 'Penilaian berhasil direvisi dan riwayat perubahan tersimpan.',
        });
        cancelEditing();
      } else {
        const res = await api.post('/guru/modul3/penilaian', {
          id_anak: Number(selectedAnakId),
          id_periode: Number(selectedPeriodeId),
          tanggal_nilai: tanggalNilai,
          catatan_umum: catatanUmum,
          aspek_nilai: aspekNilaiPayload,
        });
        setMessage({
          type: 'success',
          text: res.message || 'Penilaian 7 aspek berhasil disimpan.',
        });
        setCatatanUmum('');
        setAspekInputs(buildBlankAspekInputs(aspekList));
      }
      loadRiwayatAnak(selectedAnakId);
      loadAnakByPeriode(selectedPeriodeId);
    } catch (err) {
      setMessage({
        type: 'error',
        text: err.message || 'Gagal menyimpan penilaian perkembangan anak.',
      });
    } finally {
      setSaving(false);
    }
  };

  const pageBody = (
    <>
      {/* HEADER PENILAIAN PERKEMBANGAN SPK (DISEMBUNYIKAN SEMENTARA SESUAI PERMINTAAN)
      <div className="page-header-card">
        <div>
          <h1 className="page-header-title">
            <i className="fas fa-calculator" />
            <span>Penilaian Perkembangan SPK (0–100)</span>
          </h1>
          <p className="page-header-desc">
            Observasi indikator dan input skor bilangan bulat 1–100 untuk 7 aspek perkembangan anak.
            Penilaian ini otomatis memicu perhitungan rekomendasi kegiatan pembelajaran SPK SAW.
          </p>
        </div>
        <div className="d-flex align-items-center gap-2 flex-wrap">
          {selectedAnakId && (
            <Link
              to={`/guru/rekomendasi?id_anak=${selectedAnakId}${
                selectedPeriodeId ? `&id_periode=${selectedPeriodeId}` : ''
              }`}
              className="btn-theme btn-theme-orange btn-sm-action"
              title="Lihat Rekomendasi Kegiatan SPK SAW untuk anak ini"
            >
              <i className="fas fa-magic" /> Lihat Rekomendasi SPK
            </Link>
          )}
          <Link
            to="/guru/aspek-indikator"
            className="btn-theme btn-theme-outline btn-sm-action"
          >
            <i className="fas fa-layer-group" /> Kelola Aspek & Indikator
          </Link>
          {editingPenilaian && (
            <button
              type="button"
              className="btn-theme btn-theme-outline btn-sm-action"
              onClick={cancelEditing}
            >
              <i className="fas fa-times" /> Batal Revisi
            </button>
          )}
        </div>
      </div>
      */}

      <AlertMessage message={message} onClose={() => setMessage({ type: '', text: '' })} />

      {loading ? (
        <div className="theme-card">
          <LoadingState label="Memuat data anak dan pedoman 7 aspek..." />
        </div>
      ) : anakList.length === 0 ? (
        <div className="theme-card">
          <EmptyState
            icon="fa-users-slash"
            title="Belum ada siswa pada kelas yang Anda ampu"
            desc="Pastikan Administrator telah menugaskan kelas dan siswa kepada akun guru Anda."
          />
        </div>
      ) : (
        <>
          {/* SELECTOR KELAS, ANAK, PERIODE, TANGGAL */}
          <form onSubmit={handleSubmit}>
            <div className="theme-card">
              <div className="theme-card-header">
                <h3 className="theme-card-title">
                  <i className={editingPenilaian ? 'fas fa-history' : 'fas fa-user-graduate'} />
                  <span>
                    {editingPenilaian
                      ? `Revisi Penilaian Tanggal ${formatTanggalId(editingPenilaian.tanggal_nilai)} (Versi ${editingPenilaian.versi} → ${editingPenilaian.versi + 1})`
                      : 'Formulir Penilaian 7 Aspek (SPK)'}
                  </span>
                </h3>
                {selectedAnak && (
                  <div className="d-flex align-items-center gap-2">
                    <img
                      src={selectedAnak.foto_url || getFotoUrl(selectedAnak.foto, 'anak')}
                      alt={selectedAnak.nama_anak}
                      className="rounded-circle border"
                      style={{ width: '36px', height: '36px', objectFit: 'cover' }}
                      onError={(e) => {
                        e.currentTarget.style.display = 'none';
                      }}
                    />
                    <span className="badge-theme badge-dark-green">
                      {selectedAnak.nama_kelas || 'Tanpa Kelas'}
                    </span>
                  </div>
                )}
              </div>

              {editingPenilaian && (
                <div className="alert alert-warning d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                  <div>
                    <i className="fas fa-info-circle me-2" />
                    <strong>Mode Revisi Aktif:</strong> Nilai dan indikator sebelumnya akan
                    diarsipkan otomatis ke riwayat revisi.
                  </div>
                  <button
                    type="button"
                    className="btn-theme btn-theme-outline btn-sm-action"
                    onClick={cancelEditing}
                  >
                    <i className="fas fa-times" /> Batal Revisi
                  </button>
                </div>
              )}

              <div className="row g-3 mb-3">
                <div className="col-md-4">
                  <label className="form-label-theme">Filter Kelas</label>
                  <select
                    className="form-select-theme"
                    value={filterKelas}
                    disabled={Boolean(editingPenilaian)}
                    onChange={(e) => handleKelasChange(e.target.value)}
                  >
                    <option value="">Semua Kelas Diampu</option>
                    {kelasList.map((k) => (
                      <option key={k.id_kelas} value={k.id_kelas}>
                        {k.nama_kelas}
                      </option>
                    ))}
                  </select>
                </div>

                <div className="col-md-4">
                  <label className="form-label-theme">Periode Penilaian *</label>
                  <select
                    className="form-select-theme"
                    value={selectedPeriodeId}
                    onChange={(e) => {
                      const val = e.target.value;
                      setSelectedPeriodeId(val);
                      if (onChangePeriode) onChangePeriode(val);
                    }}
                    required
                  >
                    <option value="">-- Pilih Periode --</option>
                    {periodeList.map((p) => (
                      <option key={p.id_periode} value={p.id_periode}>
                        {p.nama_periode} ({p.semester}) {Number(p.is_active) === 1 ? '• Aktif' : ''}
                      </option>
                    ))}
                  </select>
                </div>

                <div className="col-md-4">
                  <label className="form-label-theme">Tanggal Penilaian *</label>
                  <input
                    type="date"
                    className="form-control-theme"
                    value={tanggalNilai}
                    onChange={(e) => setTanggalNilai(e.target.value)}
                    required
                  />
                </div>
              </div>

              {/* PEMILIH ANAK DIDIK BERBASIS KARTU WARNA STATUS */}
              <div
                className="p-3 rounded-3 mb-4"
                style={{
                  background: '#f8fafc',
                  border: '1.5px solid #e2e8f0',
                }}
              >
                <div className="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                  <div>
                    <label className="form-label-theme mb-0 d-block">
                      <i className="fas fa-users me-1 text-success" />
                      Pilih Anak Didik *
                    </label>
                    <span className="small text-muted">
                      Klik kartu anak untuk mengisi atau melihat penilaian pada periode terpilih.
                    </span>
                  </div>

                  {/* Legenda Warna Status */}
                  <div className="d-flex flex-wrap align-items-center gap-2" style={{ fontSize: '0.78rem' }}>
                    <span
                      className="d-inline-flex align-items-center gap-1 px-2 py-1 rounded-pill fw-semibold"
                      style={{
                        background: '#fef2f2',
                        color: '#b91c1c',
                        border: '1px solid #fca5a5',
                      }}
                    >
                      <span
                        style={{
                          width: '8px',
                          height: '8px',
                          borderRadius: '50%',
                          background: '#ef4444',
                          display: 'inline-block',
                        }}
                      />
                      Belum Dinilai
                    </span>
                    <span
                      className="d-inline-flex align-items-center gap-1 px-2 py-1 rounded-pill fw-semibold"
                      style={{
                        background: '#fff7ed',
                        color: '#c2410c',
                        border: '1px solid #fb923c',
                      }}
                    >
                      <span
                        style={{
                          width: '8px',
                          height: '8px',
                          borderRadius: '50%',
                          background: '#f97316',
                          display: 'inline-block',
                        }}
                      />
                      Sedang Dinilai
                    </span>
                    <span
                      className="d-inline-flex align-items-center gap-1 px-2 py-1 rounded-pill fw-semibold"
                      style={{
                        background: '#ecfdf5',
                        color: '#047857',
                        border: '1px solid #6ee7b7',
                      }}
                    >
                      <span
                        style={{
                          width: '8px',
                          height: '8px',
                          borderRadius: '50%',
                          background: '#10b981',
                          display: 'inline-block',
                        }}
                      />
                      Sudah Dinilai
                    </span>
                  </div>
                </div>

                {/* Filter Status & Pencarian Cepat */}
                <div className="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                  <div className="d-flex flex-wrap gap-1">
                    {[
                      { key: 'semua', label: `Semua (${anakStatusSummary.total})` },
                      { key: 'belum', label: `Belum Dinilai (${anakStatusSummary.belum})` },
                      { key: 'sudah', label: `Sudah Dinilai (${anakStatusSummary.sudah})` },
                    ].map((opt) => {
                      const active = anakStatusFilter === opt.key;
                      return (
                        <button
                          key={opt.key}
                          type="button"
                          onClick={() => setAnakStatusFilter(opt.key)}
                          className="btn btn-sm"
                          style={{
                            borderRadius: '999px',
                            fontSize: '0.78rem',
                            fontWeight: 600,
                            padding: '4px 12px',
                            border: active ? '1.5px solid #0f766e' : '1px solid #cbd5e1',
                            background: active ? '#0f766e' : '#ffffff',
                            color: active ? '#ffffff' : '#475569',
                          }}
                        >
                          {opt.label}
                        </button>
                      );
                    })}
                  </div>

                  <div style={{ minWidth: '200px', maxWidth: '260px', flex: '1 1 200px' }}>
                    <input
                      type="text"
                      className="form-control-theme"
                      style={{ padding: '6px 12px', fontSize: '0.84rem' }}
                      placeholder="Cari nama anak..."
                      value={anakSearch}
                      onChange={(e) => setAnakSearch(e.target.value)}
                    />
                  </div>
                </div>

                {/* Grid Kartu Anak Didik */}
                {displayedAnakList.length === 0 ? (
                  <div className="text-center py-3 small text-muted bg-white rounded-3 border">
                    Tidak ada anak didik yang sesuai dengan filter saat ini.
                  </div>
                ) : (
                  <div
                    style={{
                      display: 'grid',
                      gridTemplateColumns: 'repeat(auto-fill, minmax(220px, 1fr))',
                      gap: '10px',
                      maxHeight: '260px',
                      overflowY: 'auto',
                      padding: '2px',
                    }}
                  >
                    {displayedAnakList.map((a) => {
                      const isSelected = String(a.id_anak) === String(selectedAnakId);
                      const jumlahNilai = Number(a.jumlah_penilaian_modul3 || 0);
                      const isSudah = jumlahNilai > 0;
                      const isLocked = Boolean(editingPenilaian) && !isSelected;

                      // Tentukan tema warna sesuai status:
                      // Sedang Dinilai = Oranye / Amber menonjol
                      // Sudah Dinilai  = Hijau Emerald
                      // Belum Dinilai  = Merah lembut / Rose
                      const cardStyle = isSelected
                        ? {
                            background: 'linear-gradient(135deg, #fff7ed 0%, #ffedd5 100%)',
                            border: '2px solid #f97316',
                            boxShadow: '0 4px 12px rgba(249, 115, 22, 0.22)',
                          }
                        : isSudah
                          ? {
                              background: '#ecfdf5',
                              border: '1.5px solid #34d399',
                              boxShadow: '0 1px 3px rgba(16, 185, 129, 0.08)',
                            }
                          : {
                              background: '#fef2f2',
                              border: '1.5px solid #fca5a5',
                              boxShadow: '0 1px 3px rgba(239, 68, 68, 0.06)',
                            };

                      const avatarBg = isSelected
                        ? '#f97316'
                        : isSudah
                          ? '#10b981'
                          : '#ef4444';

                      const badgeStyle = isSelected
                        ? { background: '#f97316', color: '#ffffff' }
                        : isSudah
                          ? { background: '#10b981', color: '#ffffff' }
                          : { background: '#fee2e2', color: '#b91c1c', border: '1px solid #fca5a5' };

                      const initials = String(a.nama_anak || '?')
                        .trim()
                        .split(/\s+/)
                        .slice(0, 2)
                        .map((w) => w[0]?.toUpperCase() || '')
                        .join('');

                      return (
                        <button
                          key={a.id_anak}
                          type="button"
                          disabled={isLocked}
                          title={
                            isLocked
                              ? 'Selesaikan atau batalkan mode revisi terlebih dahulu untuk pindah anak'
                              : `Pilih ${a.nama_anak}`
                          }
                          onClick={() => {
                            if (!editingPenilaian) {
                              setSelectedAnakId(String(a.id_anak));
                              if (onSelectAnak) {
                                onSelectAnak(a);
                              }
                            }
                          }}
                          style={{
                            ...cardStyle,
                            textAlign: 'left',
                            borderRadius: '12px',
                            padding: '10px 12px',
                            cursor: isLocked ? 'not-allowed' : 'pointer',
                            opacity: isLocked ? 0.55 : 1,
                            transition: 'all 0.16s ease',
                            display: 'flex',
                            flexDirection: 'column',
                            gap: '6px',
                            width: '100%',
                          }}
                        >
                          <div className="d-flex align-items-center justify-content-between gap-2 w-100">
                            <div className="d-flex align-items-center gap-2 min-w-0">
                              <span
                                style={{
                                  width: '32px',
                                  height: '32px',
                                  borderRadius: '50%',
                                  background: avatarBg,
                                  color: '#ffffff',
                                  fontWeight: 700,
                                  fontSize: '0.78rem',
                                  display: 'inline-flex',
                                  alignItems: 'center',
                                  justifyContent: 'center',
                                  flexShrink: 0,
                                }}
                              >
                                {initials}
                              </span>
                              <div className="min-w-0">
                                <div
                                  className="fw-bold text-dark text-truncate"
                                  style={{ fontSize: '0.88rem', lineHeight: 1.2 }}
                                >
                                  {a.nama_anak}
                                </div>
                                <div
                                  className="text-muted text-truncate"
                                  style={{ fontSize: '0.74rem' }}
                                >
                                  {a.nama_kelas || 'Tanpa Kelas'}
                                </div>
                              </div>
                            </div>
                          </div>

                          <div className="d-flex flex-wrap align-items-center justify-content-between gap-1 w-100 pt-1 border-top border-dark-subtle">
                            <span
                              className="d-inline-flex align-items-center gap-1 px-2 py-0 rounded-pill fw-semibold"
                              style={{
                                ...badgeStyle,
                                fontSize: '0.7rem',
                                lineHeight: '1.6',
                              }}
                            >
                              <i
                                className={`fas ${
                                  isSelected
                                    ? 'fa-pen'
                                    : isSudah
                                      ? 'fa-check-circle'
                                      : 'fa-clock'
                                }`}
                              />
                              {isSelected
                                ? 'Sedang Dinilai'
                                : isSudah
                                  ? 'Sudah Dinilai'
                                  : 'Belum Dinilai'}
                            </span>

                            <span style={{ fontSize: '0.7rem', color: '#475569' }}>
                              {isSelected && filledAspectCount > 0 ? (
                                <strong style={{ color: '#c2410c' }}>
                                  {filledAspectCount}/7 terisi
                                </strong>
                              ) : isSudah ? (
                                <span style={{ color: '#047857', fontWeight: 600 }}>
                                  {jumlahNilai}x
                                  {a.tanggal_nilai_terakhir
                                    ? ` • ${formatTanggalId(a.tanggal_nilai_terakhir)}`
                                    : ''}
                                </span>
                              ) : (
                                <span>Periode ini</span>
                              )}
                            </span>
                          </div>
                        </button>
                      );
                    })}
                  </div>
                )}
              </div>

              {/* 7 ASPECTS CARDS */}
              <div className="row g-3 mb-4">
                {aspekList.map((aspek) => {
                  const indList = indikatorPerAspek[aspek.id_aspek] || [];
                  const currentInput = aspekInputs[aspek.id_aspek] || {
                    nilai: '',
                    indikator_ids: [],
                    catatan_aspek: '',
                  };

                  return (
                    <div className="col-12" key={aspek.id_aspek}>
                      <div
                        className="p-3 rounded-3"
                        style={{
                          background: '#ffffff',
                          border: '1.5px solid var(--green-soft)',
                        }}
                      >
                        <div className="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
                          <div>
                            <span className="badge-theme badge-dark-green me-2">
                              Aspek {aspek.urutan}
                            </span>
                            <strong className="text-dark fs-6">{aspek.nama_aspek}</strong>
                            <p className="small text-muted mb-0 mt-1">{aspek.deskripsi}</p>
                          </div>
                        </div>

                        <div className="row g-3 align-items-start mt-1">
                          <div className="col-md-7">
                            <div className="d-flex flex-wrap justify-content-between align-items-center gap-1 mb-1">
                              <label className="form-label-theme mb-0">
                                Indikator Teramati (Centang untuk Mengisi Skor Otomatis)
                              </label>
                              {indList.length > 0 && (
                                <span className="badge bg-success-subtle text-success border border-success-subtle">
                                  {currentInput.indikator_ids.length}/{indList.length} indikator
                                  {currentInput.indikator_ids.length > 0
                                    ? ` → Skor otomatis: ${Math.max(
                                        1,
                                        Math.min(
                                          100,
                                          Math.round(
                                            (currentInput.indikator_ids.length / indList.length) *
                                              100
                                          )
                                        )
                                      )}`
                                    : ''}
                                </span>
                              )}
                            </div>
                            {indList.length === 0 ? (
                              <p className="small text-muted fst-italic mb-0">
                                Belum ada indikator aktif pada aspek ini.
                              </p>
                            ) : (
                              <div className="d-flex flex-column gap-1">
                                {indList.map((ind) => (
                                  <label
                                    key={ind.id_indikator}
                                    className="d-flex align-items-start gap-2 small p-2 rounded border bg-light"
                                    style={{ cursor: 'pointer' }}
                                  >
                                    <input
                                      type="checkbox"
                                      className="mt-1"
                                      checked={currentInput.indikator_ids.includes(
                                        ind.id_indikator
                                      )}
                                      onChange={() =>
                                        toggleIndikatorCheck(aspek.id_aspek, ind.id_indikator)
                                      }
                                    />
                                    <span>
                                      <strong className="text-dark">
                                        {ind.nama_indikator}
                                      </strong>
                                      {ind.contoh_kegiatan && (
                                        <span className="d-block text-muted">
                                          Contoh: {ind.contoh_kegiatan}
                                        </span>
                                      )}
                                    </span>
                                  </label>
                                ))}
                              </div>
                            )}
                          </div>

                          <div className="col-md-2">
                            <label className="form-label-theme">Nilai (1–100) *</label>
                            <input
                              type="number"
                              min="1"
                              max="100"
                              step="1"
                              className="form-control-theme fw-bold text-center"
                              placeholder="1 - 100"
                              value={currentInput.nilai}
                              onChange={(e) =>
                                setAspekInputs((prev) => ({
                                  ...prev,
                                  [aspek.id_aspek]: {
                                    ...prev[aspek.id_aspek],
                                    nilai: e.target.value,
                                  },
                                }))
                              }
                              required
                            />
                          </div>

                          <div className="col-md-3">
                            <label className="form-label-theme">Catatan Aspek</label>
                            <textarea
                              rows="2"
                              className="form-control-theme"
                              placeholder="Catatan khusus aspek ini..."
                              value={currentInput.catatan_aspek}
                              onChange={(e) =>
                                setAspekInputs((prev) => ({
                                  ...prev,
                                  [aspek.id_aspek]: {
                                    ...prev[aspek.id_aspek],
                                    catatan_aspek: e.target.value,
                                  },
                                }))
                              }
                            />
                          </div>
                        </div>
                      </div>
                    </div>
                  );
                })}
              </div>

              <div className="row g-3">
                <div className={editingPenilaian ? 'col-md-6' : 'col-12'}>
                  <label className="form-label-theme">Catatan Umum Perkembangan</label>
                  <textarea
                    rows="2"
                    className="form-control-theme"
                    placeholder="Ringkasan pengamatan keseluruhan untuk anak dan orang tua..."
                    value={catatanUmum}
                    onChange={(e) => setCatatanUmum(e.target.value)}
                  />
                </div>

                {editingPenilaian && (
                  <div className="col-md-6">
                    <label className="form-label-theme">Alasan Revisi / Perubahan *</label>
                    <textarea
                      rows="2"
                      className="form-control-theme"
                      placeholder="Contoh: Koreksi input nilai setelah pengamatan ulang"
                      value={alasanPerubahan}
                      onChange={(e) => setAlasanPerubahan(e.target.value)}
                      required
                    />
                  </div>
                )}
              </div>

              <div className="mt-4 d-flex justify-content-end gap-2">
                {editingPenilaian && (
                  <button
                    type="button"
                    className="btn-theme btn-theme-outline"
                    onClick={cancelEditing}
                    disabled={saving}
                  >
                    <i className="fas fa-times" /> Batal Revisi
                  </button>
                )}
                <button
                  type="submit"
                  className="btn-theme btn-theme-orange"
                  disabled={saving}
                >
                  <i className="fas fa-save" />{' '}
                  {saving
                    ? 'Menyimpan...'
                    : editingPenilaian
                    ? 'Simpan Revisi Penilaian'
                    : 'Simpan Penilaian 7 Aspek'}
                </button>
              </div>
            </div>
          </form>

          {/* RIWAYAT PENILAIAN ANAK */}
          <div className="theme-card">
            <div className="theme-card-header flex-wrap gap-2">
              <h3 className="theme-card-title">
                <i className="fas fa-history" />
                <span>
                  Riwayat Penilaian — {selectedAnak?.nama_anak || 'Pilih Anak'} ({riwayatList.length})
                </span>
              </h3>

              {selectedAnakId && (
                <div className="d-flex flex-wrap align-items-center gap-2">
                  <select
                    className="form-select-theme"
                    style={{ width: '210px' }}
                    value={exportPeriodeId}
                    onChange={(e) => setExportPeriodeId(e.target.value)}
                    title="Filter periode untuk file unduhan"
                  >
                    <option value="">Semua Periode</option>
                    {periodeList.map((p) => (
                      <option key={p.id_periode} value={p.id_periode}>
                        {p.nama_periode} ({p.semester})
                      </option>
                    ))}
                  </select>

                  <a
                    href={getExportUrl('/guru/modul3/penilaian/export-excel', {
                      id_anak: selectedAnakId,
                      id_periode: exportPeriodeId,
                    })}
                    target="_blank"
                    rel="noreferrer"
                    className="btn-theme btn-theme-green btn-sm-action"
                  >
                    <i className="fas fa-file-excel" /> Unduh Excel
                  </a>

                  <a
                    href={getExportUrl('/guru/modul3/penilaian/export-pdf', {
                      id_anak: selectedAnakId,
                      id_periode: exportPeriodeId,
                    })}
                    target="_blank"
                    rel="noreferrer"
                    className="btn-theme btn-theme-orange btn-sm-action"
                  >
                    <i className="fas fa-file-pdf" /> Unduh PDF
                  </a>
                </div>
              )}
            </div>

            {loadingRiwayat ? (
              <LoadingState label="Memuat riwayat penilaian anak..." />
            ) : riwayatList.length === 0 ? (
              <EmptyState
                icon="fa-clipboard-list"
                title="Belum ada riwayat penilaian 7 aspek"
                desc="Isi formulir di atas untuk mencatat hasil monitoring perkembangan anak."
              />
            ) : (
              <div className="theme-table-wrapper">
                <table className="theme-table">
                  <thead>
                    <tr>
                      <th>Tanggal</th>
                      <th>Periode</th>
                      <th>Versi</th>
                      <th>Ringkasan 7 Aspek</th>
                      <th>Catatan Umum</th>
                      <th>Aksi</th>
                    </tr>
                  </thead>
                  <tbody>
                    {riwayatList.map((item) => (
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
                          <span className="badge-theme badge-orange">
                            v{item.versi}
                          </span>
                          {Number(item.jumlah_revisi) > 0 && (
                            <div className="small text-muted mt-1">
                              {item.jumlah_revisi} revisi
                            </div>
                          )}
                        </td>
                        <td>
                          <div className="d-flex flex-wrap gap-1">
                            {(item.details || []).map((d) => (
                              <span
                                key={d.id_aspek}
                                className="badge bg-light text-dark border"
                              >
                                {d.nama_aspek_snapshot}:{' '}
                                <strong className="text-success">{d.nilai}</strong>
                              </span>
                            ))}
                          </div>
                        </td>
                        <td>{item.catatan_umum || '-'}</td>
                        <td className="text-nowrap">
                          <div className="d-flex gap-1">
                            <button
                              type="button"
                              className="btn-theme btn-theme-outline btn-sm-action"
                              onClick={() => handleOpenDetail(item.id_penilaian)}
                              title="Lihat Detail"
                            >
                              <i className="fas fa-eye" /> Detail
                            </button>
                            <button
                              type="button"
                              className="btn-theme btn-theme-green btn-sm-action"
                              onClick={() => startRevision(item.id_penilaian)}
                              title="Revisi Penilaian"
                            >
                              <i className="fas fa-edit" /> Revisi
                            </button>
                            <button
                              type="button"
                              className="btn-theme btn-theme-dark-green btn-sm-action"
                              onClick={() => handleOpenLogs(item.id_penilaian)}
                              title="Riwayat Revisi"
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
        </>
      )}

      {/* MODAL DETAIL 7 ASPEK */}
      {detailModal && (
        <div className="theme-modal-backdrop" onClick={() => setDetailModal(null)}>
          <div className="theme-modal" style={{ maxWidth: '820px' }} onClick={(e) => e.stopPropagation()}>
            <div className="theme-modal-header">
              <h4>
                <i className="fas fa-clipboard-check" /> Detail Penilaian 7 Aspek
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
                  <strong className="text-dark">{detailModal.nama_anak_snapshot}</strong>
                  <div className="small text-muted">
                    Kelas: {detailModal.nama_kelas_snapshot || '-'} · Periode:{' '}
                    {detailModal.nama_periode || '-'}
                  </div>
                </div>
                <div className="text-end">
                  <span className="badge-theme badge-orange me-1">v{detailModal.versi}</span>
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
                <strong>Catatan Umum:</strong> {detailModal.catatan_umum || '-'}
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

      {/* MODAL LOG REVISI */}
      {logModal && (
        <div className="theme-modal-backdrop" onClick={() => setLogModal(null)}>
          <div className="theme-modal" style={{ maxWidth: '820px' }} onClick={(e) => e.stopPropagation()}>
            <div className="theme-modal-header">
              <h4>
                <i className="fas fa-history" /> Riwayat Revisi Penilaian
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
                  {logModal.penilaian_ringkas?.nama_anak_snapshot}
                </strong>{' '}
                · Versi saat ini:{' '}
                <span className="badge-theme badge-orange">
                  v{logModal.penilaian_ringkas?.versi_saat_ini}
                </span>
              </p>

              {(logModal.logs || []).length === 0 ? (
                <EmptyState
                  icon="fa-check-circle"
                  title="Belum ada riwayat revisi"
                  desc="Penilaian ini masih berada pada versi pertama dan belum pernah direvisi."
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
                          Arsip Sebelum Revisi (Versi {log.versi_sebelumnya})
                        </span>
                        <small className="text-muted">
                          Diubah oleh <strong>{log.nama_guru_pengubah || '-'}</strong> pada{' '}
                          {formatWaktuId(log.diubah_pada)}
                        </small>
                      </div>
                      <div className="small mb-2">
                        <strong>Alasan Perubahan:</strong> {log.alasan_perubahan || '-'}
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
    </>
  );

  if (embedded) {
    return pageBody;
  }

  return (
    <Layout title="Penilaian Perkembangan SPK (0–100)">
      {pageBody}
    </Layout>
  );
}

