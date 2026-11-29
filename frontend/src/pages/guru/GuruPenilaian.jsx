import React, { useEffect, useState, useCallback } from 'react';
import { useSearchParams, useLocation, Link } from 'react-router-dom';
import Layout from '../../components/Layout';
import api, { getFotoUrl, getExportUrl } from '../../services/api';
import GuruMonitoringPerkembangan from './GuruMonitoringPerkembangan';

const OPSI_UMUM = [
  { value: 'BSB', label: 'BSB — Berkembang Sangat Baik' },
  { value: 'BSH', label: 'BSH — Berkembang Sesuai Harapan' },
  { value: 'MM', label: 'MM — Mulai Muncul' },
  { value: 'BM', label: 'BM — Belum Muncul' },
];

const BULAN_LIST = [
  { value: 1, label: 'Januari' },
  { value: 2, label: 'Februari' },
  { value: 3, label: 'Maret' },
  { value: 4, label: 'April' },
  { value: 5, label: 'Mei' },
  { value: 6, label: 'Juni' },
  { value: 7, label: 'Juli' },
  { value: 8, label: 'Agustus' },
  { value: 9, label: 'September' },
  { value: 10, label: 'Oktober' },
  { value: 11, label: 'November' },
  { value: 12, label: 'Desember' },
];

const TUJUH_ASPEK_UMUM = [
  { key: 'agama_moral', label: '1. Nilai Agama & Moral', icon: 'fas fa-praying-hands' },
  { key: 'motorik_kasar', label: '2. Fisik Motorik Kasar', icon: 'fas fa-running' },
  { key: 'motorik_halus', label: '3. Fisik Motorik Halus', icon: 'fas fa-hand-sparkles' },
  { key: 'kognitif', label: '4. Perkembangan Kognitif', icon: 'fas fa-brain' },
  { key: 'bahasa', label: '5. Perkembangan Bahasa', icon: 'fas fa-comments' },
  { key: 'sosem', label: '6. Sosial Emosional', icon: 'fas fa-heart' },
  { key: 'seni', label: '7. Perkembangan Seni', icon: 'fas fa-palette' },
];

export default function GuruPenilaian({ defaultType = '' }) {
  const [searchParams, setSearchParams] = useSearchParams();
  const location = useLocation();

  // Determine assessment type from URL or prop
  const derivedType =
    searchParams.get('type') ||
    (location.pathname.includes('penilaian-umum')
      ? 'umum'
      : location.pathname.includes('penilaian-iqro')
      ? 'iqro'
      : location.pathname.includes('penilaian-abacaga')
      ? 'abacaga'
      : location.pathname.includes('monitoring-anak')
      ? 'spk'
      : defaultType);

  const selectedIdAnak = searchParams.get('id_anak') || '';
  const selectedIdKelas = searchParams.get('id_kelas') || '';
  const filterKelas = searchParams.get('kelas') || '';
  const [activeDirectoryTab, setActiveDirectoryTab] = useState('semua');

  // Directory State
  const [kelasList, setKelasList] = useState([]);
  const [anakList, setAnakList] = useState([]);
  const [totalPenilaian, setTotalPenilaian] = useState(0);
  const [loadingDir, setLoadingDir] = useState(false);

  // Student Detail Assessment State
  const [detailAnak, setDetailAnak] = useState(null);
  const [riwayat, setRiwayat] = useState([]);
  const [sudahHariIni, setSudahHariIni] = useState(false);
  const [loadingDetail, setLoadingDetail] = useState(false);
  const [saving, setSaving] = useState(false);
  const [message, setMessage] = useState({ type: '', text: '' });

  // Export filter
  const now = new Date();
  const [exportBulan, setExportBulan] = useState(now.getMonth() + 1);
  const [exportTahun, setExportTahun] = useState(now.getFullYear());

  // Form states
  const todayStr = now.toISOString().slice(0, 10);
  const [umumForm, setUmumForm] = useState({
    tanggal_nilai: todayStr,
    agama_moral: 'BSH',
    motorik_kasar: 'BSH',
    motorik_halus: 'BSH',
    kognitif: 'BSH',
    bahasa: 'BSH',
    sosem: 'BSH',
    seni: 'BSH',
    deskripsi: '',
    catatan: '',
  });

  const [iqroAbacagaForm, setIqroAbacagaForm] = useState({
    tanggal_nilai: todayStr,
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
      setTotalPenilaian(res.totalPenilaian ?? 0);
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
        type === 'umum'
          ? '/guru/penilaian-umum'
          : type === 'iqro'
          ? '/guru/penilaian-iqro'
          : '/guru/penilaian-abacaga';

      try {
        const res = await api.get(endpoint, { id_anak, id_kelas });
        setDetailAnak(res.anak || res.data?.anak || null);
        setRiwayat(res.data_riwayat || res.riwayat || []);
        setSudahHariIni(Boolean(res.sudahAdaHariIni || res.sudahHariIni));
      } catch (err) {
        setMessage({
          type: 'error',
          text: err.message || 'Gagal memuat data penilaian siswa.',
        });
      } finally {
        setLoadingDetail(false);
      }
    },
    []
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
      derivedType === 'umum'
        ? '/guru/penilaian-umum'
        : derivedType === 'iqro'
        ? '/guru/penilaian-iqro'
        : '/guru/penilaian-abacaga';

    const payload =
      derivedType === 'umum'
        ? {
            id_anak: Number(selectedIdAnak),
            id_kelas: Number(selectedIdKelas || detailAnak?.id_kelas || 0),
            ...umumForm,
            // Maintain backward compatibility with legacy columns:
            motorik: umumForm.motorik_kasar || umumForm.motorik_halus,
            sosial: umumForm.sosem,
            kepribadian_emosi: umumForm.sosem,
          }
        : {
            id_anak: Number(selectedIdAnak),
            id_kelas: Number(selectedIdKelas || detailAnak?.id_kelas || 0),
            ...iqroAbacagaForm,
          };

    try {
      const res = await api.post(endpoint, payload);
      setMessage({
        type: 'success',
        text: res.message || 'Penilaian berhasil disimpan.',
      });
      if (derivedType === 'umum') {
        setUmumForm((prev) => ({ ...prev, deskripsi: '', catatan: '' }));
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

  // =========================================================================
  // VIEW MODE 2: STUDENT DETAIL ASSESSMENT (IQRO, ABACAGA, UMUM, SPK)
  // =========================================================================
  if (derivedType && selectedIdAnak) {
    const typeTitle =
      derivedType === 'umum'
        ? 'Penilaian Perkembangan'
        : derivedType === 'iqro'
        ? 'Penilaian Pembelajaran IQRO'
        : derivedType === 'abacaga'
        ? 'Penilaian Membaca ABACAGA'
        : 'Penilaian SPK (Metode SAW)';

    const exportBase =
      derivedType === 'umum'
        ? '/guru/penilaian-umum'
        : derivedType === 'iqro'
        ? '/guru/penilaian-iqro'
        : '/guru/penilaian-abacaga';

    const excelUrl = getExportUrl(`${exportBase}/export-excel`, {
      id_anak: selectedIdAnak,
      bulan: exportBulan,
      tahun: exportTahun,
    });
    const pdfUrl = getExportUrl(`${exportBase}/export-pdf`, {
      id_anak: selectedIdAnak,
      bulan: exportBulan,
      tahun: exportTahun,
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
                  derivedType === 'umum'
                    ? 'fas fa-star'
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
              to={`/guru/rekomendasi?id_anak=${selectedIdAnak}`}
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
                onClick={() =>
                  setSearchParams({
                    type: 'iqro',
                    id_anak: selectedIdAnak,
                    id_kelas: selectedIdKelas,
                  })
                }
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
                onClick={() =>
                  setSearchParams({
                    type: 'abacaga',
                    id_anak: selectedIdAnak,
                    id_kelas: selectedIdKelas,
                  })
                }
              >
                <i className="fas fa-font" /> Tab 2: Penilaian ABACAGA
              </button>

              <button
                type="button"
                className={`btn-theme ${
                  derivedType === 'umum'
                    ? 'btn-theme-green'
                    : 'btn-theme-outline'
                } btn-sm-action`}
                onClick={() =>
                  setSearchParams({
                    type: 'umum',
                    id_anak: selectedIdAnak,
                    id_kelas: selectedIdKelas,
                  })
                }
              >
                <i className="fas fa-star" /> Tab 3: Penilaian Perkembangan
              </button>

              <button
                type="button"
                className={`btn-theme ${
                  derivedType === 'spk'
                    ? 'btn-theme-orange'
                    : 'btn-theme-outline'
                } btn-sm-action`}
                onClick={() =>
                  setSearchParams({
                    type: 'spk',
                    id_anak: selectedIdAnak,
                    id_kelas: selectedIdKelas,
                  })
                }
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
                {derivedType === 'umum' ? (
                  /* TAB 3: 7 ASPEK KUALITATIF (BM, MM, BSH, BSB) */
                  <div className="row g-3">
                    <div className="col-12">
                      <div className="p-3 rounded-3 border bg-light small mb-2 text-dark">
                        <i className="fas fa-info-circle text-success me-1" />
                        <strong>Panduan Penilaian Kualitatif 7 Aspek:</strong> Penilaian observasi berkala
                        menggunakan skala pencapaian PAUD: <strong>BSB</strong> (Berkembang Sangat Baik),{' '}
                        <strong>BSH</strong> (Berkembang Sesuai Harapan), <strong>MM</strong> (Mulai Muncul), dan{' '}
                        <strong>BM</strong> (Belum Muncul). Nilai ini digunakan untuk pelaporan perkembangan rapor anak.
                      </div>
                    </div>

                    <div className="col-md-4">
                      <label className="form-label-theme">Tanggal Penilaian *</label>
                      <input
                        type="date"
                        className="form-control-theme"
                        value={umumForm.tanggal_nilai}
                        onChange={(e) =>
                          setUmumForm({ ...umumForm, tanggal_nilai: e.target.value })
                        }
                        required
                      />
                    </div>

                    <div className="col-12">
                      <div className="row g-3">
                        {TUJUH_ASPEK_UMUM.map((aspect) => (
                          <div className="col-md-6 col-lg-4" key={aspect.key}>
                            <label className="form-label-theme">
                              <i className={`${aspect.icon} me-1 text-success`} />
                              {aspect.label} *
                            </label>
                            <select
                              className="form-select-theme"
                              value={umumForm[aspect.key]}
                              onChange={(e) =>
                                setUmumForm({
                                  ...umumForm,
                                  [aspect.key]: e.target.value,
                                })
                              }
                            >
                              {OPSI_UMUM.map((op) => (
                                <option key={op.value} value={op.value}>
                                  {op.label}
                                </option>
                              ))}
                            </select>
                          </div>
                        ))}
                      </div>
                    </div>

                    <div className="col-md-6">
                      <label className="form-label-theme">
                        Deskripsi Capaian Perkembangan
                      </label>
                      <textarea
                        rows="3"
                        className="form-control-theme"
                        placeholder="Uraian singkat capaian dan perilaku menonjol ananda..."
                        value={umumForm.deskripsi}
                        onChange={(e) =>
                          setUmumForm({ ...umumForm, deskripsi: e.target.value })
                        }
                      />
                    </div>

                    <div className="col-md-6">
                      <label className="form-label-theme">
                        Catatan Guru & Rekomendasi untuk Orang Tua
                      </label>
                      <textarea
                        rows="3"
                        className="form-control-theme"
                        placeholder="Saran tindak lanjut atau motivasi untuk ananda..."
                        value={umumForm.catatan}
                        onChange={(e) =>
                          setUmumForm({ ...umumForm, catatan: e.target.value })
                        }
                      />
                    </div>
                  </div>
                ) : (
                  /* TAB 1 & TAB 2: IQRO / ABACAGA */
                  <div className="row g-3">
                    <div className="col-md-3">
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

                    <div className="col-md-3">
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

                    <div className="col-md-3">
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

                    <div className="col-md-3">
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

            {/* EXPORT & HISTORY TABLE CARD */}
            <div className="theme-card">
              <div className="theme-card-header">
                <h3 className="theme-card-title">
                  <i className="fas fa-history" />
                  <span>Riwayat Penilaian ({riwayat.length})</span>
                </h3>

                <div className="d-flex flex-wrap align-items-center gap-2">
                  <select
                    className="form-select-theme"
                    style={{ width: '140px' }}
                    value={exportBulan}
                    onChange={(e) => setExportBulan(Number(e.target.value))}
                  >
                    {BULAN_LIST.map((b) => (
                      <option key={b.value} value={b.value}>
                        {b.label}
                      </option>
                    ))}
                  </select>

                  <input
                    type="number"
                    className="form-control-theme"
                    style={{ width: '100px' }}
                    value={exportTahun}
                    onChange={(e) => setExportTahun(Number(e.target.value))}
                  />

                  <a
                    href={excelUrl}
                    target="_blank"
                    rel="noreferrer"
                    className="btn-theme btn-theme-green"
                  >
                    <i className="fas fa-file-excel" /> Export Excel
                  </a>

                  <a
                    href={pdfUrl}
                    target="_blank"
                    rel="noreferrer"
                    className="btn-theme btn-theme-orange"
                  >
                    <i className="fas fa-file-pdf" /> Export PDF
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
              ) : derivedType === 'umum' ? (
                <div className="theme-table-wrapper">
                  <table className="theme-table">
                    <thead>
                      <tr>
                        <th>Tanggal</th>
                        <th>Agama</th>
                        <th>Mot. Kasar</th>
                        <th>Mot. Halus</th>
                        <th>Kognitif</th>
                        <th>Bahasa</th>
                        <th>Sosem</th>
                        <th>Seni</th>
                        <th>Deskripsi</th>
                        <th>Catatan</th>
                      </tr>
                    </thead>
                    <tbody>
                      {riwayat.map((r, i) => (
                        <tr key={r.id_penilaian_umum || r.id_nilai || i}>
                          <td className="fw-bold">{r.tanggal_nilai}</td>
                          <td>
                            <span className={`nilai-pill nilai-${r.agama_moral}`}>
                              {r.agama_moral || '-'}
                            </span>
                          </td>
                          <td>
                            <span className={`nilai-pill nilai-${r.motorik_kasar || r.motorik}`}>
                              {r.motorik_kasar || r.motorik || '-'}
                            </span>
                          </td>
                          <td>
                            <span className={`nilai-pill nilai-${r.motorik_halus || r.motorik}`}>
                              {r.motorik_halus || r.motorik || '-'}
                            </span>
                          </td>
                          <td>
                            <span className={`nilai-pill nilai-${r.kognitif}`}>
                              {r.kognitif || '-'}
                            </span>
                          </td>
                          <td>
                            <span className={`nilai-pill nilai-${r.bahasa}`}>
                              {r.bahasa || '-'}
                            </span>
                          </td>
                          <td>
                            <span className={`nilai-pill nilai-${r.sosem || r.sosial}`}>
                              {r.sosem || r.sosial || '-'}
                            </span>
                          </td>
                          <td>
                            <span className={`nilai-pill nilai-${r.seni}`}>
                              {r.seni || '-'}
                            </span>
                          </td>
                          <td style={{ maxWidth: '200px' }}>{r.deskripsi || '-'}</td>
                          <td style={{ maxWidth: '200px' }}>{r.catatan_guru || '-'}</td>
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
                          <td className="fw-bold">{r.tanggal_nilai}</td>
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
            <strong>Penilaian ABACAGA</strong>, <strong>Penilaian Perkembangan</strong>, dan{' '}
            <strong>Penilaian SPK</strong> untuk rekomendasi kegiatan pembelajaran.
          </p>
        </div>

        <div className="d-flex align-items-center gap-2">
          <span className="fw-bold small" style={{ color: '#065f46' }}>
            Filter Kelas:
          </span>
          <select
            className="form-select-theme"
            style={{ width: '190px' }}
            value={filterKelas}
            onChange={(e) => {
              const val = e.target.value;
              setSearchParams(val ? { kelas: val } : {});
            }}
          >
            <option value="">Semua Kelas</option>
            {kelasList.map((k) => (
              <option key={k.id_kelas} value={k.id_kelas}>
                {k.nama_kelas}
              </option>
            ))}
          </select>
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
                activeDirectoryTab === 'umum' ? 'btn-theme-green' : 'btn-theme-outline'
              } btn-sm-action`}
              onClick={() => setActiveDirectoryTab('umum')}
            >
              <i className="fas fa-star" /> Penilaian Perkembangan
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
                          activeDirectoryTab === 'umum') && (
                          <button
                            type="button"
                            className="btn-theme btn-theme-green btn-sm-action"
                            title="Buka Penilaian Perkembangan 7 Aspek"
                            onClick={() => openAssessment('umum', a)}
                          >
                            <i className="fas fa-star" /> Penilaian Perkembangan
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
