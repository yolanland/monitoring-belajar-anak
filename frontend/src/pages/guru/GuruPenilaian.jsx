import React, { useEffect, useState, useCallback } from 'react';
import { useSearchParams, useLocation, Link } from 'react-router-dom';
import Layout from '../../components/Layout';
import api, { getFotoUrl, getExportUrl } from '../../services/api';
import GuruMonitoringPerkembangan from './GuruMonitoringPerkembangan';
import { sweetConfirm } from '../../utils/sweetAlert';

export default function GuruPenilaian({ defaultType = '' }) {
  const [searchParams, setSearchParams] = useSearchParams();
  const location = useLocation();

  // Determine assessment type from URL or prop
  const rawType =
    searchParams.get('type') ||
    (location.pathname.includes('penilaian-iqro')
      ? 'iqro'
      : location.pathname.includes('penilaian-abacaga')
      ? 'abacaga'
      : location.pathname.includes('penilaian-tambahan')
      ? 'tambahan'
      : location.pathname.includes('monitoring-anak')
      ? 'spk'
      : defaultType);
  const derivedType = rawType === 'umum' ? 'tambahan' : rawType;

  const selectedIdAnak = searchParams.get('id_anak') || '';
  const selectedIdKelas = searchParams.get('id_kelas') || '';
  const selectedIdPeriode = searchParams.get('id_periode') || '';
  const filterKelas = searchParams.get('kelas') || '';
  const [activeDirectoryTab, setActiveDirectoryTab] = useState('semua');

  // Directory State
  const [kelasList, setKelasList] = useState([]);
  const [anakList, setAnakList] = useState([]);
  const [loadingDir, setLoadingDir] = useState(false);

  // Student Detail Assessment State
  const [detailAnak, setDetailAnak] = useState(null);
  const [riwayat, setRiwayat] = useState([]);
  const [sudahHariIni, setSudahHariIni] = useState(false);
  const [loadingDetail, setLoadingDetail] = useState(false);
  const [saving, setSaving] = useState(false);
  const [message, setMessage] = useState({ type: '', text: '' });

  // Export filter (diseragamkan dengan Penilaian SPK berbasis Periode)
  const now = new Date();
  const [exportPeriodeId, setExportPeriodeId] = useState('');

  // Form states
  const todayStr = now.toISOString().slice(0, 10);
  const [tambahanAspekList, setTambahanAspekList] = useState([]);
  const [periodeList, setPeriodeList] = useState([]);
  const [tambahanForm, setTambahanForm] = useState({
    tanggal_nilai: todayStr,
    id_periode: selectedIdPeriode || '',
    id_aspek: '',
    nama_penilaian: '',
    nilai: '',
    catatan_guru: '',
  });

  const [iqroAbacagaForm, setIqroAbacagaForm] = useState({
    tanggal_nilai: todayStr,
    id_periode: selectedIdPeriode || '',
    jilid: '1',
    halaman: '1',
    nilai: 'LANCAR',
    deskripsi: '',
    catatan: '',
  });

  const fetchDirectory = useCallback(async (kelasParam = '') => {
    setLoadingDir(true);
    try {
      const res = await api.get('/guru/penilaian', { kelas: kelasParam });
      setKelasList(res.kelasList || res.kelas_list || []);
      setAnakList(res.anakList || res.anak_list || []);
    } catch (err) {
      setMessage({
        type: 'error',
        text: err.message || 'Gagal memuat daftar siswa penilaian.',
      });
    } finally {
      setLoadingDir(false);
    }
  }, []);

  const fetchStudentAssessment = useCallback(
    async (type, id_anak, id_kelas) => {
      if (!type || !id_anak) return;
      if (type === 'spk') {
        // SPK is handled by GuruMonitoringPerkembangan embedded, tapi tetap muat profil anak agar nama & kelas tampil
        try {
          const resAnak = await api.get(`/guru/anak/${id_anak}`);
          const anak = resAnak.anak || resAnak.data?.anak || null;
          const kelas = resAnak.kelas || resAnak.data?.kelas || null;
          if (anak) {
            setDetailAnak({
              ...anak,
              nama_kelas: kelas?.nama_kelas || anak.nama_kelas || '',
            });
          }
        } catch (e) {
          // Abaikan jika gagal memuat profil tambahan
        }
        return;
      }
      setLoadingDetail(true);
      setMessage({ type: '', text: '' });
      const endpoint =
        type === 'tambahan'
          ? '/guru/penilaian-tambahan'
          : type === 'iqro'
          ? '/guru/penilaian-iqro'
          : '/guru/penilaian-abacaga';

      try {
        const res = await api.get(endpoint, { id_anak, id_kelas });
        setDetailAnak(res.anak || res.data?.anak || null);
        setRiwayat(res.data_riwayat || res.riwayat || []);
        setSudahHariIni(Boolean(res.sudahAdaHariIni || res.sudahHariIni));

        const periodeRows = res.periode_list || res.data?.periode_list || [];
        if (periodeRows.length > 0) {
          setPeriodeList(periodeRows);
          const defaultPid =
            selectedIdPeriode ||
            (periodeRows.find((p) => Number(p.is_active) === 1)?.id_periode
              ? String(periodeRows.find((p) => Number(p.is_active) === 1).id_periode)
              : String(periodeRows[0].id_periode));

          setIqroAbacagaForm((prev) => ({
            ...prev,
            id_periode: selectedIdPeriode || prev.id_periode || defaultPid,
          }));
          setTambahanForm((prev) => ({
            ...prev,
            id_periode: selectedIdPeriode || prev.id_periode || defaultPid,
          }));
        }

        if (type === 'tambahan') {
          const aspekRows = res.aspek_list || res.data?.aspek_list || [];
          setTambahanAspekList(aspekRows);
          setTambahanForm((prev) => ({
            ...prev,
            id_aspek: prev.id_aspek || (aspekRows[0] ? String(aspekRows[0].id_aspek) : ''),
          }));
        }
      } catch (err) {
        setMessage({
          type: 'error',
          text: err.message || 'Gagal memuat data penilaian siswa.',
        });
      } finally {
        setLoadingDetail(false);
      }
    },
    [selectedIdPeriode]
  );

  useEffect(() => {
    if (derivedType && selectedIdAnak) {
      fetchStudentAssessment(derivedType, selectedIdAnak, selectedIdKelas);
    } else {
      fetchDirectory(filterKelas);
    }
  }, [
    derivedType,
    selectedIdAnak,
    selectedIdKelas,
    filterKelas,
    fetchDirectory,
    fetchStudentAssessment,
  ]);

  const openAssessment = (type, anak) => {
    setMessage({ type: '', text: '' });
    if (anak) {
      setDetailAnak(anak);
    }
    setSearchParams({
      type,
      id_anak: anak.id_anak,
      id_kelas: anak.id_kelas,
    });
  };

  const backToDirectory = () => {
    setMessage({ type: '', text: '' });
    setSearchParams(filterKelas ? { kelas: filterKelas } : {});
  };

  const handleSubmitAssessment = async (e) => {
    e.preventDefault();
    setSaving(true);
    setMessage({ type: '', text: '' });

    const endpoint =
      derivedType === 'tambahan'
        ? '/guru/penilaian-tambahan'
        : derivedType === 'iqro'
        ? '/guru/penilaian-iqro'
        : '/guru/penilaian-abacaga';

    const payload =
      derivedType === 'tambahan'
        ? {
            id_anak: Number(selectedIdAnak),
            id_kelas: Number(selectedIdKelas || detailAnak?.id_kelas || 0),
            id_periode: tambahanForm.id_periode ? Number(tambahanForm.id_periode) : null,
            id_aspek: Number(tambahanForm.id_aspek),
            tanggal_nilai: tambahanForm.tanggal_nilai,
            nama_penilaian: tambahanForm.nama_penilaian.trim(),
            nilai: Number(tambahanForm.nilai),
            catatan_guru: tambahanForm.catatan_guru.trim(),
          }
        : {
            id_anak: Number(selectedIdAnak),
            id_kelas: Number(selectedIdKelas || detailAnak?.id_kelas || 0),
            id_periode: iqroAbacagaForm.id_periode ? Number(iqroAbacagaForm.id_periode) : null,
            ...iqroAbacagaForm,
          };

    try {
      const res = await api.post(endpoint, payload);
      setMessage({
        type: 'success',
        text: res.message || 'Penilaian berhasil disimpan.',
      });
      if (derivedType === 'tambahan') {
        setTambahanForm((prev) => ({
          ...prev,
          nama_penilaian: '',
          nilai: '',
          catatan_guru: '',
        }));
      } else {
        setIqroAbacagaForm((prev) => ({ ...prev, deskripsi: '', catatan: '' }));
      }
      fetchStudentAssessment(derivedType, selectedIdAnak, selectedIdKelas);
    } catch (err) {
      setMessage({
        type: 'error',
        text: err.message || 'Gagal menyimpan penilaian.',
      });
    } finally {
      setSaving(false);
    }
  };

  const handleDeleteTambahan = async (item) => {
    const ok = await sweetConfirm({
      title: 'Hapus Penilaian Tambahan?',
      text: `Hapus penilaian tambahan "${item.nama_penilaian}" (nilai ${item.nilai})?`,
      icon: 'danger',
      confirmText: 'Ya, Hapus',
    });
    if (!ok) return;
    setMessage({ type: '', text: '' });
    try {
      const res = await api.delete(
        `/guru/penilaian-tambahan/${item.id_penilaian_tambahan}`
      );
      setMessage({
        type: 'success',
        text: res.message || 'Penilaian tambahan berhasil dihapus.',
      });
      fetchStudentAssessment('tambahan', selectedIdAnak, selectedIdKelas);
    } catch (err) {
      setMessage({
        type: 'error',
        text: err.message || 'Gagal menghapus penilaian tambahan.',
      });
    }
  };

  // =========================================================================
  // VIEW MODE 2: STUDENT DETAIL ASSESSMENT (IQRO, ABACAGA, UMUM, SPK)
  // =========================================================================
  if (derivedType && selectedIdAnak) {
    const typeTitle =
      derivedType === 'tambahan'
        ? 'Penilaian Tambahan'
        : derivedType === 'iqro'
        ? 'Penilaian Pembelajaran IQRO'
        : derivedType === 'abacaga'
        ? 'Penilaian Membaca ABACAGA'
        : 'Penilaian SPK (Metode SAW)';

    const exportBase =
      derivedType === 'tambahan'
        ? '/guru/penilaian-tambahan'
        : derivedType === 'iqro'
        ? '/guru/penilaian-iqro'
        : '/guru/penilaian-abacaga';

    const activePeriodeForNav =
      selectedIdPeriode ||
      (derivedType === 'tambahan'
        ? tambahanForm.id_periode
        : iqroAbacagaForm.id_periode) ||
      '';

    const switchTab = (nextType) => {
      const nextParams = {
        type: nextType,
        id_anak: selectedIdAnak,
        id_kelas: selectedIdKelas,
      };
      if (activePeriodeForNav) {
        nextParams.id_periode = String(activePeriodeForNav);
      }
      setSearchParams(nextParams);
    };

    const excelUrl = getExportUrl(`${exportBase}/export-excel`, {
      id_anak: selectedIdAnak,
      id_periode: exportPeriodeId,
    });
    const pdfUrl = getExportUrl(`${exportBase}/export-pdf`, {
      id_anak: selectedIdAnak,
      id_periode: exportPeriodeId,
    });

    const currentAnak =
      detailAnak || (anakList || []).find((a) => String(a.id_anak) === String(selectedIdAnak));

    return (
      <Layout title={`Penilaian Anak — ${typeTitle}`}>
        {/* STUDENT INFO & NAVIGATION CARD */}
        <div className="page-header-card">
          <div>
            <h1 className="page-header-title">
              <i
                className={
                  derivedType === 'tambahan'
                    ? 'fas fa-plus-circle'
                    : derivedType === 'iqro'
                    ? 'fas fa-book-quran'
                    : derivedType === 'abacaga'
                    ? 'fas fa-font'
                    : 'fas fa-calculator'
                }
              />
              <span>{typeTitle}</span>
            </h1>
            <p className="page-header-desc">
              Siswa:{' '}
              <strong style={{ color: '#065f46' }}>
                {currentAnak?.nama_anak || 'Memuat data siswa...'}
              </strong>{' '}
              {currentAnak?.nama_kelas && (
                <>
                  — Kelas:{' '}
                  <span className="badge-theme badge-dark-green">
                    {currentAnak.nama_kelas}
                  </span>
                </>
              )}
            </p>
          </div>

          <div className="d-flex flex-wrap align-items-center gap-2">
            <Link
              to={`/guru/rekomendasi?id_anak=${selectedIdAnak}${activePeriodeForNav ? `&id_periode=${activePeriodeForNav}` : ''}`}
              className="btn-theme btn-theme-orange btn-sm-action"
              title="Lihat Rekomendasi Kegiatan Pembelajaran SPK SAW untuk anak ini"
            >
              <i className="fas fa-magic" /> Rekomendasi SPK
            </Link>
            <button
              type="button"
              className="btn-theme btn-theme-dark-green btn-sm-action"
              onClick={backToDirectory}
            >
              <i className="fas fa-arrow-left" /> Kembali ke Daftar
            </button>
          </div>
        </div>

        {/* 4-TAB UNIFIED ASSESSMENT NAVIGATOR */}
        <div className="theme-card mb-4" style={{ padding: '0.75rem 1rem' }}>
          <div className="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <span className="fw-bold small text-muted">Pilih Tab Penilaian:</span>
            <div className="d-flex flex-wrap gap-2">
              <button
                type="button"
                className={`btn-theme ${
                  derivedType === 'iqro'
                    ? 'btn-theme-green'
                    : 'btn-theme-outline'
                } btn-sm-action`}
                onClick={() => switchTab('iqro')}
              >
                <i className="fas fa-book-quran" /> Tab 1: Penilaian IQRO
              </button>

              <button
                type="button"
                className={`btn-theme ${
                  derivedType === 'abacaga'
                    ? 'btn-theme-green'
                    : 'btn-theme-outline'
                } btn-sm-action`}
                onClick={() => switchTab('abacaga')}
              >
                <i className="fas fa-font" /> Tab 2: Penilaian ABACAGA
              </button>

              <button
                type="button"
                className={`btn-theme ${
                  derivedType === 'tambahan'
                    ? 'btn-theme-green'
                    : 'btn-theme-outline'
                } btn-sm-action`}
                onClick={() => switchTab('tambahan')}
              >
                <i className="fas fa-plus-circle" /> Tab 3: Penilaian Tambahan
              </button>

              <button
                type="button"
                className={`btn-theme ${
                  derivedType === 'spk'
                    ? 'btn-theme-orange'
                    : 'btn-theme-outline'
                } btn-sm-action`}
                onClick={() => switchTab('spk')}
              >
                <i className="fas fa-calculator" /> Tab 4: Penilaian SPK
              </button>
            </div>
          </div>
        </div>

        {message.text && (
          <div
            className={`alert ${
              message.type === 'error' ? 'alert-danger' : 'alert-success'
            } d-flex align-items-center justify-content-between mb-4`}
          >
            <span>
              <i
                className={`fas ${
                  message.type === 'error'
                    ? 'fa-exclamation-circle'
                    : 'fa-check-circle'
                } me-2`}
              />
              {message.text}
            </span>
            <button
              type="button"
              className="btn-close"
              onClick={() => setMessage({ type: '', text: '' })}
            />
          </div>
        )}

        {/* TAB 4: SPK (0–100 & AUTO-SAW) EMBEDDED */}
        {derivedType === 'spk' ? (
          <GuruMonitoringPerkembangan
            embedded={true}
            defaultAnakId={selectedIdAnak}
            defaultPeriodeId={selectedIdPeriode}
            onChangePeriode={(pid) => {
              const nextParams = {
                type: 'spk',
                id_anak: selectedIdAnak,
              };
              if (selectedIdKelas) nextParams.id_kelas = selectedIdKelas;
              if (pid) nextParams.id_periode = String(pid);
              setSearchParams(nextParams, { replace: true });
            }}
            onSelectAnak={(anakObj) => {
              if (!anakObj?.id_anak) return;
              const nextParams = {
                type: 'spk',
                id_anak: String(anakObj.id_anak),
              };
              if (anakObj.id_kelas) {
                nextParams.id_kelas = String(anakObj.id_kelas);
              }
              if (selectedIdPeriode) {
                nextParams.id_periode = selectedIdPeriode;
              }
              setSearchParams(nextParams, { replace: true });
            }}
          />
        ) : (
          /* TAB 1, 2, 3: IQRO / ABACAGA / 7 ASPEK UMUM */
          <>
            {/* INPUT FORM CARD */}
            <div className="theme-card">
              <div className="theme-card-header">
                <h3 className="theme-card-title">
                  <i className="fas fa-pen-to-square" />
                  <span>Formulir Input {typeTitle}</span>
                </h3>
                {sudahHariIni && (
                  <span className="badge-theme badge-orange">
                    <i className="fas fa-info-circle" /> Penilaian hari ini sudah
                    tercatat
                  </span>
                )}
              </div>

              <form onSubmit={handleSubmitAssessment}>
                {derivedType === 'tambahan' ? (
                  /* TAB 3: PENILAIAN TAMBAHAN (OPSIONAL, MASUK SUMMARY & PENGAYAAN SPK) */
                  <div className="row g-3">
                    <div className="col-12">
                      <div className="p-3 rounded-3 border bg-light small mb-1 text-dark">
                        <i className="fas fa-info-circle text-success me-1" />
                        <strong>Penilaian Tambahan (Opsional):</strong> Guru dapat mencatat penilaian
                        tambahan khusus per anak (seperti <em>Hafalan Surat Pendek</em>,{' '}
                        <em>Kedisiplinan</em>, atau <em>Kemandirian</em>) beserta skor <strong>1–100</strong>{' '}
                        dan aspek perkembangannya. Nilai ini akan otomatis memperkaya skor aspek terkait pada{' '}
                        <strong>perhitungan Rekomendasi SPK SAW</strong>.
                      </div>
                    </div>

                    <div className="col-md-3">
                      <label className="form-label-theme">Tanggal Penilaian *</label>
                      <input
                        type="date"
                        className="form-control-theme"
                        value={tambahanForm.tanggal_nilai}
                        onChange={(e) =>
                          setTambahanForm({ ...tambahanForm, tanggal_nilai: e.target.value })
                        }
                        required
                      />
                    </div>

                    <div className="col-md-3">
                      <label className="form-label-theme">Periode Penilaian *</label>
                      <select
                        className="form-select-theme"
                        value={tambahanForm.id_periode}
                        onChange={(e) => {
                          const val = e.target.value;
                          setTambahanForm({ ...tambahanForm, id_periode: val });
                          setIqroAbacagaForm((prev) => ({ ...prev, id_periode: val }));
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

                    <div className="col-md-6">
                      <label className="form-label-theme">Aspek Perkembangan Terkait *</label>
                      <select
                        className="form-select-theme"
                        value={tambahanForm.id_aspek}
                        onChange={(e) =>
                          setTambahanForm({ ...tambahanForm, id_aspek: e.target.value })
                        }
                        required
                      >
                        <option value="">-- Pilih 1 dari 7 Aspek --</option>
                        {tambahanAspekList.map((asp) => (
                          <option key={asp.id_aspek} value={asp.id_aspek}>
                            {asp.urutan}. {asp.nama_aspek}
                          </option>
                        ))}
                      </select>
                    </div>

                    <div className="col-md-8">
                      <label className="form-label-theme">Nama Penilaian / Kegiatan Tambahan *</label>
                      <input
                        type="text"
                        className="form-control-theme"
                        placeholder="Contoh: Hafalan Surat Pendek, Kedisiplinan, Kemandirian..."
                        value={tambahanForm.nama_penilaian}
                        onChange={(e) =>
                          setTambahanForm({ ...tambahanForm, nama_penilaian: e.target.value })
                        }
                        required
                      />
                    </div>

                    <div className="col-md-4">
                      <label className="form-label-theme">Nilai (1–100) *</label>
                      <input
                        type="number"
                        min="1"
                        max="100"
                        step="1"
                        className="form-control-theme fw-bold"
                        placeholder="1 - 100"
                        value={tambahanForm.nilai}
                        onChange={(e) =>
                          setTambahanForm({ ...tambahanForm, nilai: e.target.value })
                        }
                        required
                      />
                    </div>

                    <div className="col-12">
                      <label className="form-label-theme">Catatan Guru</label>
                      <textarea
                        rows="3"
                        className="form-control-theme"
                        placeholder="Tuliskan catatan pengamatan atau masukan guru untuk penilaian tambahan ini..."
                        value={tambahanForm.catatan_guru}
                        onChange={(e) =>
                          setTambahanForm({ ...tambahanForm, catatan_guru: e.target.value })
                        }
                      />
                    </div>
                  </div>
                ) : (
                  /* TAB 1 & TAB 2: IQRO / ABACAGA */
                  <div className="row g-3">
                    <div className="col-12">
                      <div className="p-2 px-3 rounded-3 border bg-light small text-dark">
                        <i className="fas fa-info-circle text-success me-1" />
                        <strong>Integrasi SPK:</strong> Hasil evaluasi{' '}
                        <span className="badge bg-success-subtle text-success border border-success-subtle">
                          LANCAR = 100
                        </span>{' '}
                        dan{' '}
                        <span className="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                          ULANGI = 0
                        </span>{' '}
                        otomatis digabungkan ke aspek{' '}
                        <strong>
                          {derivedType === 'iqro' ? 'Keagamaan dan Moral' : 'Bahasa'}
                        </strong>{' '}
                        pada perhitungan SPK SAW. <em>Jilid</em> dan <em>Halaman</em> disimpan sebagai
                        catatan progres untuk Guru dan Orang Tua.
                      </div>
                    </div>
                    <div className="col-md-4">
                      <label className="form-label-theme">Periode Penilaian *</label>
                      <select
                        className="form-select-theme"
                        value={iqroAbacagaForm.id_periode}
                        onChange={(e) => {
                          const val = e.target.value;
                          setIqroAbacagaForm({
                            ...iqroAbacagaForm,
                            id_periode: val,
                          });
                          setTambahanForm((prev) => ({ ...prev, id_periode: val }));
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
                        value={iqroAbacagaForm.tanggal_nilai}
                        onChange={(e) =>
                          setIqroAbacagaForm({
                            ...iqroAbacagaForm,
                            tanggal_nilai: e.target.value,
                          })
                        }
                        required
                      />
                    </div>

                    <div className="col-md-4">
                      <label className="form-label-theme">Hasil Evaluasi *</label>
                      <select
                        className="form-select-theme"
                        value={iqroAbacagaForm.nilai}
                        onChange={(e) =>
                          setIqroAbacagaForm({
                            ...iqroAbacagaForm,
                            nilai: e.target.value,
                          })
                        }
                      >
                        <option value="LANCAR">LANCAR</option>
                        <option value="ULANGI">ULANGI</option>
                      </select>
                    </div>

                    <div className="col-md-6">
                      <label className="form-label-theme">Jilid (1 - 6) *</label>
                      <select
                        className="form-select-theme"
                        value={iqroAbacagaForm.jilid}
                        onChange={(e) =>
                          setIqroAbacagaForm({
                            ...iqroAbacagaForm,
                            jilid: e.target.value,
                          })
                        }
                      >
                        {[1, 2, 3, 4, 5, 6].map((j) => (
                          <option key={j} value={j}>
                            Jilid {j}
                          </option>
                        ))}
                      </select>
                    </div>

                    <div className="col-md-6">
                      <label className="form-label-theme">Halaman *</label>
                      <input
                        type="text"
                        className="form-control-theme"
                        placeholder="Contoh: 12"
                        value={iqroAbacagaForm.halaman}
                        onChange={(e) =>
                          setIqroAbacagaForm({
                            ...iqroAbacagaForm,
                            halaman: e.target.value,
                          })
                        }
                        required
                      />
                    </div>

                    <div className="col-md-6">
                      <label className="form-label-theme">
                        Deskripsi Pembelajaran
                      </label>
                      <textarea
                        rows="3"
                        className="form-control-theme"
                        placeholder="Catatan kelancaran bacaan / pengenalan huruf..."
                        value={iqroAbacagaForm.deskripsi}
                        onChange={(e) =>
                          setIqroAbacagaForm({
                            ...iqroAbacagaForm,
                            deskripsi: e.target.value,
                          })
                        }
                      />
                    </div>

                    <div className="col-md-6">
                      <label className="form-label-theme">Catatan Guru</label>
                      <textarea
                        rows="3"
                        className="form-control-theme"
                        placeholder="Pesan latihan di rumah untuk orang tua..."
                        value={iqroAbacagaForm.catatan}
                        onChange={(e) =>
                          setIqroAbacagaForm({
                            ...iqroAbacagaForm,
                            catatan: e.target.value,
                          })
                        }
                      />
                    </div>
                  </div>
                )}

                <div className="mt-4 d-flex justify-content-end">
                  <button
                    type="submit"
                    className="btn-theme btn-theme-orange"
                    disabled={saving}
                  >
                    <i className="fas fa-save" />
                    <span>
                      {saving ? 'Menyimpan Nilai...' : 'Simpan Penilaian'}
                    </span>
                  </button>
                </div>
              </form>
            </div>

            {/* EXPORT & HISTORY TABLE CARD (DISERAGAMKAN DENGAN PENILAIAN SPK) */}
            <div className="theme-card">
              <div className="theme-card-header flex-wrap gap-2">
                <h3 className="theme-card-title">
                  <i className="fas fa-history" />
                  <span>Riwayat Penilaian ({riwayat.length})</span>
                </h3>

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
                    href={excelUrl}
                    target="_blank"
                    rel="noreferrer"
                    className="btn-theme btn-theme-green btn-sm-action"
                  >
                    <i className="fas fa-file-excel" /> Unduh Excel
                  </a>

                  <a
                    href={pdfUrl}
                    target="_blank"
                    rel="noreferrer"
                    className="btn-theme btn-theme-orange btn-sm-action"
                  >
                    <i className="fas fa-file-pdf" /> Unduh PDF
                  </a>
                </div>
              </div>

              {loadingDetail ? (
                <div className="text-center py-4">
                  <div className="spinner-border text-success" />
                </div>
              ) : riwayat.length === 0 ? (
                <div className="text-center py-5 text-muted">
                  <i className="fas fa-folder-open fa-3x mb-2 text-success opacity-50" />
                  <p className="mb-0">Belum ada riwayat penilaian untuk siswa ini.</p>
                </div>
              ) : derivedType === 'tambahan' ? (
                <div className="theme-table-wrapper">
                  <table className="theme-table">
                    <thead>
                      <tr>
                        <th>Tanggal</th>
                        <th>Periode</th>
                        <th>Nama Penilaian</th>
                        <th>Aspek Perkembangan</th>
                        <th className="text-center">Nilai (1–100)</th>
                        <th>Catatan Guru</th>
                        <th className="text-center" style={{ width: '90px' }}>Aksi</th>
                      </tr>
                    </thead>
                    <tbody>
                      {riwayat.map((r, i) => (
                        <tr key={r.id_penilaian_tambahan || i}>
                          <td className="fw-bold text-nowrap">{r.tanggal_nilai}</td>
                          <td className="small text-muted">{r.nama_periode || '-'}</td>
                          <td className="fw-bold text-dark">{r.nama_penilaian}</td>
                          <td>
                            <span className="badge-theme badge-dark-green">
                              {r.nama_aspek || '-'}
                            </span>
                          </td>
                          <td className="text-center">
                            <span className="badge-theme badge-green">{r.nilai}</span>
                          </td>
                          <td style={{ maxWidth: '260px' }}>{r.catatan_guru || '-'}</td>
                          <td className="text-center">
                            <button
                              type="button"
                              className="btn-theme btn-theme-danger btn-sm-action"
                              title="Hapus penilaian tambahan"
                              onClick={() => handleDeleteTambahan(r)}
                            >
                              <i className="fas fa-trash" />
                            </button>
                          </td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                </div>
              ) : (
                <div className="theme-table-wrapper">
                  <table className="theme-table">
                    <thead>
                      <tr>
                        <th>Tanggal</th>
                        <th>Periode</th>
                        <th>Jilid</th>
                        <th>Halaman</th>
                        <th>Nilai</th>
                        <th>Deskripsi</th>
                        <th>Catatan Guru</th>
                      </tr>
                    </thead>
                    <tbody>
                      {riwayat.map((r, i) => (
                        <tr key={i}>
                          <td className="fw-bold text-nowrap">{r.tanggal_nilai}</td>
                          <td className="small text-muted">{r.nama_periode || '-'}</td>
                          <td>
                            <span className="badge-theme badge-dark-green">
                              Jilid {r.jilid}
                            </span>
                          </td>
                          <td className="fw-bold">{r.halaman}</td>
                          <td>
                            <span className={`nilai-pill nilai-${r.nilai}`}>
                              {r.nilai}
                            </span>
                          </td>
                          <td>{r.deskripsi || '-'}</td>
                          <td>{r.catatan_guru || '-'}</td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                </div>
              )}
            </div>
          </>
        )}
      </Layout>
    );
  }

  // =========================================================================
  // VIEW MODE 1: DIRECTORY / DIRECTORY TABLE
  // =========================================================================
  return (
    <Layout title="Penilaian Anak">
      <div className="page-header-card">
        <div>
          <h1 className="page-header-title">
            <i className="fas fa-clipboard-check" />
            <span>Penilaian Anak</span>
          </h1>
          <p className="page-header-desc">
            Pusat pengelolaan 4 jenis penilaian: <strong>Penilaian IQRO</strong>,{' '}
            <strong>Penilaian ABACAGA</strong>, <strong>Penilaian Tambahan</strong>, dan{' '}
            <strong>Penilaian SPK</strong> untuk rekomendasi kegiatan pembelajaran.
          </p>
        </div>
      </div>

      <div className="theme-card">
        <div className="theme-card-header flex-wrap gap-2">
          <h3 className="theme-card-title">
            <i className="fas fa-user-graduate" />
            <span>Daftar Anak Didik ({anakList.length})</span>
          </h3>

          <div className="d-flex flex-wrap gap-1">
            <button
              type="button"
              className={`btn-theme ${
                activeDirectoryTab === 'semua' ? 'btn-theme-green' : 'btn-theme-outline'
              } btn-sm-action`}
              onClick={() => setActiveDirectoryTab('semua')}
            >
              Semua Jenis
            </button>
            <button
              type="button"
              className={`btn-theme ${
                activeDirectoryTab === 'iqro' ? 'btn-theme-green' : 'btn-theme-outline'
              } btn-sm-action`}
              onClick={() => setActiveDirectoryTab('iqro')}
            >
              <i className="fas fa-book-quran" /> IQRO
            </button>
            <button
              type="button"
              className={`btn-theme ${
                activeDirectoryTab === 'abacaga' ? 'btn-theme-green' : 'btn-theme-outline'
              } btn-sm-action`}
              onClick={() => setActiveDirectoryTab('abacaga')}
            >
              <i className="fas fa-font" /> ABACAGA
            </button>
            <button
              type="button"
              className={`btn-theme ${
                activeDirectoryTab === 'tambahan' ? 'btn-theme-green' : 'btn-theme-outline'
              } btn-sm-action`}
              onClick={() => setActiveDirectoryTab('tambahan')}
            >
              <i className="fas fa-plus-circle" /> Penilaian Tambahan
            </button>
            <button
              type="button"
              className={`btn-theme ${
                activeDirectoryTab === 'spk' ? 'btn-theme-orange' : 'btn-theme-outline'
              } btn-sm-action`}
              onClick={() => setActiveDirectoryTab('spk')}
            >
              <i className="fas fa-calculator" /> Penilaian SPK
            </button>
          </div>
        </div>

        {loadingDir ? (
          <div className="text-center py-5">
            <div className="spinner-border text-success mb-2" />
            <p className="text-muted mb-0">Memuat daftar siswa...</p>
          </div>
        ) : anakList.length === 0 ? (
          <div className="text-center py-5 text-muted">
            <i className="fas fa-child fa-3x mb-3 text-success opacity-50" />
            <h5>Tidak ada siswa pada kelas ini</h5>
          </div>
        ) : (
          <div className="theme-table-wrapper">
            <table className="theme-table">
              <thead>
                <tr>
                  <th style={{ width: '50px' }}>No</th>
                  <th style={{ width: '60px' }}>Foto</th>
                  <th>Nama Anak</th>
                  <th>Kelas</th>
                  <th className="text-center">Aksi Pilihan Penilaian</th>
                </tr>
              </thead>
              <tbody>
                {anakList.map((a, idx) => (
                  <tr key={`${a.id_anak}-${a.id_kelas}`}>
                    <td>{idx + 1}</td>
                    <td>
                      <img
                        src={a.foto_url || getFotoUrl(a.foto, 'anak')}
                        alt={a.nama_anak}
                        style={{
                          width: '42px',
                          height: '42px',
                          borderRadius: '50%',
                          objectFit: 'cover',
                          border: '2px solid #f97316',
                        }}
                      />
                    </td>
                    <td className="fw-bold" style={{ color: '#065f46' }}>
                      {a.nama_anak}
                    </td>
                    <td>
                      <span className="badge-theme badge-dark-green">
                        {a.nama_kelas}
                      </span>
                    </td>
                    <td className="text-center">
                      <div className="d-inline-flex flex-wrap gap-2 justify-content-center">
                        {(activeDirectoryTab === 'semua' ||
                          activeDirectoryTab === 'iqro') && (
                          <button
                            type="button"
                            className="btn-theme btn-theme-outline btn-sm-action"
                            style={{ borderColor: '#0d9488', color: '#0f766e' }}
                            title="Buka Penilaian Iqro"
                            onClick={() => openAssessment('iqro', a)}
                          >
                            <i className="fas fa-book-quran" /> IQRO
                          </button>
                        )}

                        {(activeDirectoryTab === 'semua' ||
                          activeDirectoryTab === 'abacaga') && (
                          <button
                            type="button"
                            className="btn-theme btn-theme-outline btn-sm-action"
                            style={{ borderColor: '#0284c7', color: '#0369a1' }}
                            title="Buka Penilaian Membaca Abacaga"
                            onClick={() => openAssessment('abacaga', a)}
                          >
                            <i className="fas fa-font" /> ABACAGA
                          </button>
                        )}

                        {(activeDirectoryTab === 'semua' ||
                          activeDirectoryTab === 'tambahan') && (
                          <button
                            type="button"
                            className="btn-theme btn-theme-green btn-sm-action"
                            title="Buka Penilaian Tambahan Anak (Opsional)"
                            onClick={() => openAssessment('tambahan', a)}
                          >
                            <i className="fas fa-plus-circle" /> Penilaian Tambahan
                          </button>
                        )}

                        {(activeDirectoryTab === 'semua' ||
                          activeDirectoryTab === 'spk') && (
                          <button
                            type="button"
                            className="btn-theme btn-theme-orange btn-sm-action"
                            title="Buka Penilaian SPK & Rekomendasi SAW"
                            onClick={() => openAssessment('spk', a)}
                          >
                            <i className="fas fa-calculator" /> Penilaian SPK
                          </button>
                        )}
                      </div>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </div>
    </Layout>
  );
}
