import React, { useState, useEffect, useCallback, useMemo } from 'react';
import { Link } from 'react-router-dom';
import Layout from '../../components/Layout';
import api from '../../services/api';
import {
  AlertMessage,
  LoadingState,
  EmptyState,
  KesulitanBadge,
} from '../../components/ModulHelpers';
import { formatPreferensi } from '../../components/modul5/SpkStatusBadges';
import RingkasanKegiatanDetailModal from '../../components/modul6/RingkasanKegiatanDetailModal';

const ASPEK_ICONS = {
  kognitif: 'fa-brain',
  motorik_halus: 'fa-hand-sparkles',
  motorik_kasar: 'fa-running',
  bahasa: 'fa-comments',
  sosial_emosional: 'fa-heart',
  seni: 'fa-palette',
  keagamaan_moral: 'fa-mosque',
};

export default function GuruRingkasanKelas() {
  // Filter options dari backend
  const [kelasDiampu, setKelasDiampu] = useState([]);
  const [tahunAjaranList, setTahunAjaranList] = useState([]);
  const [semesterList, setSemesterList] = useState(['Ganjil', 'Genap']);
  const [semesterByTahun, setSemesterByTahun] = useState({});

  // Selected filter values
  const [selectedTahunAjaran, setSelectedTahunAjaran] = useState('');
  const [selectedSemester, setSelectedSemester] = useState('');
  const [selectedKelasId, setSelectedKelasId] = useState('');
  const [selectedAspekId, setSelectedAspekId] = useState('all');
  const [searchQuery, setSearchQuery] = useState('');

  // Ringkasan payload dari backend Modul 6
  const [ringkasan, setRingkasan] = useState(null);

  // Loading & error states
  const [loadingInit, setLoadingInit] = useState(true);
  const [loadingData, setLoadingData] = useState(false);
  const [error, setError] = useState('');

  // Detail modal state
  const [detailModalItem, setDetailModalItem] = useState(null);

  const loadFilterOptions = useCallback(async () => {
    setLoadingInit(true);
    setError('');
    try {
      const res = await api.get('/guru/modul6/filter-options');
      const kelas = res.kelas_diampu || [];
      const taList = res.tahun_ajaran_list || [];
      const semList = res.semester_list || ['Ganjil', 'Genap'];
      const semMap = res.semester_by_tahun || {};
      const def = res.default_selection || {};

      setKelasDiampu(kelas);
      setTahunAjaranList(taList);
      setSemesterList(semList);
      setSemesterByTahun(semMap);

      setSelectedKelasId((prev) => {
        if (prev && kelas.some((k) => String(k.id_kelas) === String(prev))) {
          return prev;
        }
        return def.id_kelas ? String(def.id_kelas) : kelas[0] ? String(kelas[0].id_kelas) : '';
      });

      setSelectedTahunAjaran((prev) => prev || def.tahun_ajaran || taList[0] || '');
      setSelectedSemester((prev) => prev || def.semester || semList[0] || 'Ganjil');
    } catch (err) {
      setError(err.message || 'Gagal memuat opsi filter kelas dan periode pembelajaran.');
    } finally {
      setLoadingInit(false);
    }
  }, []);

  useEffect(() => {
    loadFilterOptions();
  }, [loadFilterOptions]);

  const loadRingkasanKelas = useCallback(async () => {
    if (!selectedKelasId) {
      setRingkasan(null);
      return;
    }
    setLoadingData(true);
    setError('');
    try {
      const params = {
        id_kelas: selectedKelasId,
      };
      if (selectedTahunAjaran) params.tahun_ajaran = selectedTahunAjaran;
      if (selectedSemester) params.semester = selectedSemester;

      const res = await api.get('/guru/modul6/ringkasan-kelas', params);
      setRingkasan(res);
      if (Array.isArray(res.kelas_diampu)) {
        setKelasDiampu(res.kelas_diampu);
      }
    } catch (err) {
      setRingkasan(null);
      setError(err.message || 'Gagal memuat ringkasan rekomendasi kelas.');
    } finally {
      setLoadingData(false);
    }
  }, [selectedKelasId, selectedTahunAjaran, selectedSemester]);

  useEffect(() => {
    if (!loadingInit && selectedKelasId) {
      loadRingkasanKelas();
    }
  }, [loadingInit, selectedKelasId, loadRingkasanKelas]);

  const handleTahunAjaranChange = (nextTa) => {
    setSelectedTahunAjaran(nextTa);
    const availableSems = semesterByTahun[nextTa] || [];
    if (availableSems.length > 0 && !availableSems.includes(selectedSemester)) {
      setSelectedSemester(availableSems[0]);
    }
  };

  const statistik = ringkasan?.statistik || {
    total_anak_kelas: 0,
    anak_punya_rekomendasi_final: 0,
    anak_belum_dihitung_spk: 0,
    total_rekomendasi_final: 0,
    total_kegiatan_muncul: 0,
    jumlah_seri_belum_konfirmasi: 0,
    jumlah_belum_tersedia: 0,
    anak_menunggu_konfirmasi: 0,
    anak_belum_tersedia: 0,
  };

  const rawAspekList = useMemo(() => ringkasan?.ringkasan_aspek || [], [ringkasan]);
  const periodeInfo = ringkasan?.periode || null;
  const kelasInfo = ringkasan?.kelas || null;

  // Pencarian instan berdasarkan nama kegiatan, tingkat kesulitan, aspek, DAN nama anak
  const filteredAspekList = useMemo(() => {
    const q = searchQuery.trim().toLowerCase();

    return rawAspekList
      .filter((asp) => selectedAspekId === 'all' || String(asp.id_aspek) === String(selectedAspekId))
      .map((asp) => {
        if (!q) {
          return {
            ...asp,
            filtered_kegiatan: asp.kegiatan_list || [],
          };
        }

        const filteredKegiatan = (asp.kegiatan_list || [])
          .map((keg) => {
            const kegMatch =
              (keg.nama_kegiatan || '').toLowerCase().includes(q) ||
              (keg.tingkat_kesulitan || '').toLowerCase().includes(q) ||
              (keg.deskripsi_kegiatan || '').toLowerCase().includes(q) ||
              (asp.nama_aspek || '').toLowerCase().includes(q);

            const matchedAnak = (keg.daftar_anak || []).filter(
              (a) =>
                (a.nama_anak || '').toLowerCase().includes(q) ||
                (a.nama_panggilan || '').toLowerCase().includes(q) ||
                (a.nomor_induk || '').toLowerCase().includes(q)
            );

            if (!kegMatch && matchedAnak.length === 0) {
              return null;
            }

            return {
              ...keg,
              matched_anak_names: matchedAnak.map((a) => a.nama_anak),
            };
          })
          .filter(Boolean);

        return {
          ...asp,
          filtered_kegiatan: filteredKegiatan,
        };
      });
  }, [rawAspekList, selectedAspekId, searchQuery]);

  const totalKegiatanFiltered = useMemo(
    () => filteredAspekList.reduce((acc, a) => acc + (a.filtered_kegiatan?.length || 0), 0),
    [filteredAspekList]
  );

  const visibleAspekCards = useMemo(() => {
    if (!searchQuery.trim()) return filteredAspekList;
    return filteredAspekList.filter((a) => (a.filtered_kegiatan?.length || 0) > 0);
  }, [filteredAspekList, searchQuery]);

  const nonFinalTotal =
    Number(statistik.jumlah_seri_belum_konfirmasi || 0) +
    Number(statistik.jumlah_belum_tersedia || 0);

  return (
    <Layout title="Ringkasan Rekomendasi Kelas">
      {/* HEADER MODUL 6 */}
      <div className="page-header-card">
        <div>
          <h1 className="page-header-title">
            <i className="fas fa-chart-pie" />
            <span>Ringkasan Rekomendasi Kelas</span>
          </h1>
          <p className="page-header-desc">
            Rekapitulasi hasil rekomendasi kegiatan pembelajaran kelas
          </p>
        </div>
      </div>

      <AlertMessage
        message={error ? { type: 'error', text: error } : null}
        onClose={() => setError('')}
      />

      {loadingInit ? (
        <LoadingState label="Memuat data kelas dan periode pembelajaran..." />
      ) : kelasDiampu.length === 0 ? (
        <div className="theme-card">
          <EmptyState
            icon="fa-school"
            title="Belum Ada Kelas yang Diampu"
            desc="Akun Guru Anda belum ditugaskan ke kelas mana pun. Silakan hubungi Admin untuk penetapan kelas agar dapat melihat Ringkasan Rekomendasi Kelas."
          />
        </div>
      ) : (
        <div className="d-flex flex-column gap-4">
          {/* FILTER PERIODE (TAHUN AJARAN & SEMESTER), KELAS, DAN PENCARIAN */}
          <div className="theme-card">
            <div className="theme-card-header">
              <div className="theme-card-title">
                <i className="fas fa-filter" /> Filter Periode, Kelas Diampu & Pencarian
              </div>
              {periodeInfo && (
                <span className={`badge-theme ${periodeInfo.ditemukan ? 'badge-green' : 'badge-orange'}`}>
                  <i className={`fas ${periodeInfo.ditemukan ? 'fa-check-circle' : 'fa-info-circle'}`} />{' '}
                  {periodeInfo.nama_periode ||
                    `${selectedTahunAjaran || '-'} • Semester ${selectedSemester || '-'}`}
                </span>
              )}
            </div>

            <div className="row g-3 align-items-end">
              <div className="col-md-3 col-sm-6">
                <label className="form-label fw-semibold small text-muted mb-1">
                  Tahun Ajaran
                </label>
                <select
                  className="form-select-theme"
                  value={selectedTahunAjaran}
                  onChange={(e) => handleTahunAjaranChange(e.target.value)}
                >
                  {tahunAjaranList.length === 0 && <option value="">Belum ada periode</option>}
                  {tahunAjaranList.map((ta) => (
                    <option key={ta} value={ta}>
                      {ta}
                    </option>
                  ))}
                </select>
              </div>

              <div className="col-md-2 col-sm-6">
                <label className="form-label fw-semibold small text-muted mb-1">Semester</label>
                <select
                  className="form-select-theme"
                  value={selectedSemester}
                  onChange={(e) => setSelectedSemester(e.target.value)}
                >
                  {semesterList.map((sem) => (
                    <option key={sem} value={sem}>
                      {sem}
                    </option>
                  ))}
                </select>
              </div>

              <div className="col-md-3 col-sm-6">
                <label className="form-label fw-semibold small text-muted mb-1">
                  Kelas Diampu
                </label>
                <select
                  className="form-select-theme"
                  value={selectedKelasId}
                  onChange={(e) => setSelectedKelasId(e.target.value)}
                >
                  {kelasDiampu.map((k) => (
                    <option key={k.id_kelas} value={k.id_kelas}>
                      {k.nama_kelas} ({k.jumlah_anak} Anak)
                    </option>
                  ))}
                </select>
              </div>

              <div className="col-md-4 col-sm-6">
                <label className="form-label fw-semibold small text-muted mb-1">
                  Cari Kegiatan atau Nama Anak
                </label>
                <div className="position-relative">
                  <input
                    type="text"
                    className="form-control-theme"
                    style={{ paddingRight: searchQuery ? '36px' : undefined }}
                    placeholder="Ketik nama kegiatan atau nama anak..."
                    value={searchQuery}
                    onChange={(e) => setSearchQuery(e.target.value)}
                  />
                  {searchQuery && (
                    <button
                      type="button"
                      className="btn btn-link text-muted position-absolute top-50 end-0 translate-middle-y py-0 px-2"
                      onClick={() => setSearchQuery('')}
                      aria-label="Hapus pencarian"
                    >
                      <i className="fas fa-times-circle" />
                    </button>
                  )}
                </div>
              </div>
            </div>

            {/* FILTER CEPAT 7 ASPEK PERKEMBANGAN */}
            {rawAspekList.length > 0 && (
              <div className="mt-3 pt-3 border-top">
                <div className="small text-muted fw-semibold mb-2">
                  Filter Aspek Perkembangan:
                </div>
                <div className="d-flex flex-wrap gap-2">
                  <button
                    type="button"
                    className={`btn-theme btn-sm-action ${
                      selectedAspekId === 'all' ? 'btn-theme-green' : 'btn-theme-outline'
                    }`}
                    onClick={() => setSelectedAspekId('all')}
                  >
                    <i className="fas fa-th-large" /> Semua 7 Aspek
                  </button>
                  {rawAspekList.map((asp) => (
                    <button
                      key={asp.id_aspek}
                      type="button"
                      className={`btn-theme btn-sm-action ${
                        String(selectedAspekId) === String(asp.id_aspek)
                          ? 'btn-theme-green'
                          : 'btn-theme-outline'
                      }`}
                      onClick={() => setSelectedAspekId(String(asp.id_aspek))}
                    >
                      <i
                        className={`fas ${ASPEK_ICONS[asp.kode_aspek] || 'fa-layer-group'}`}
                      />{' '}
                      {asp.nama_aspek}
                      <span className="badge bg-light text-dark ms-1 border">
                        {asp.total_kegiatan}
                      </span>
                    </button>
                  ))}
                </div>
              </div>
            )}
          </div>

          {loadingData ? (
            <LoadingState label="Menghitung ringkasan rekomendasi final kelas..." />
          ) : (
            <>
              {/* KARTU STATISTIK RINGKAS */}
              <div className="row g-3">
                <div className="col-md-3 col-sm-6">
                  <div className="theme-card h-100 py-3">
                    <div className="d-flex align-items-center justify-content-between">
                      <div>
                        <div className="small text-muted fw-semibold">Total Anak di Kelas</div>
                        <div className="fs-3 fw-bold text-dark mt-1">
                          {statistik.total_anak_kelas}
                        </div>
                        <div className="small text-muted">
                          {kelasInfo?.nama_kelas || 'Kelas terpilih'}
                        </div>
                      </div>
                      <div
                        className="rounded-circle d-flex align-items-center justify-content-center"
                        style={{
                          width: '46px',
                          height: '46px',
                          background: 'var(--green-bg)',
                          color: 'var(--green-dark)',
                        }}
                      >
                        <i className="fas fa-users fs-5" />
                      </div>
                    </div>
                  </div>
                </div>

                <div className="col-md-3 col-sm-6">
                  <div className="theme-card h-100 py-3">
                    <div className="d-flex align-items-center justify-content-between">
                      <div>
                        <div className="small text-muted fw-semibold">
                          Anak Punya Rekomendasi Final
                        </div>
                        <div className="fs-3 fw-bold text-success mt-1">
                          {statistik.anak_punya_rekomendasi_final}
                        </div>
                        <div className="small text-muted">
                          Dari {statistik.total_anak_kelas} anak di kelas
                        </div>
                      </div>
                      <div
                        className="rounded-circle d-flex align-items-center justify-content-center"
                        style={{
                          width: '46px',
                          height: '46px',
                          background: '#dcfce7',
                          color: '#15803d',
                        }}
                      >
                        <i className="fas fa-user-check fs-5" />
                      </div>
                    </div>
                  </div>
                </div>

                <div className="col-md-3 col-sm-6">
                  <div className="theme-card h-100 py-3">
                    <div className="d-flex align-items-center justify-content-between">
                      <div>
                        <div className="small text-muted fw-semibold">
                          Total Rekomendasi Final
                        </div>
                        <div className="fs-3 fw-bold text-dark mt-1">
                          {statistik.total_rekomendasi_final}
                        </div>
                        <div className="small text-muted">
                          {statistik.total_kegiatan_muncul} variasi kegiatan di 7 aspek
                        </div>
                      </div>
                      <div
                        className="rounded-circle d-flex align-items-center justify-content-center"
                        style={{
                          width: '46px',
                          height: '46px',
                          background: '#fff7ed',
                          color: 'var(--orange-primary)',
                        }}
                      >
                        <i className="fas fa-puzzle-piece fs-5" />
                      </div>
                    </div>
                  </div>
                </div>

                <div className="col-md-3 col-sm-6">
                  <div className="theme-card h-100 py-3">
                    <div className="d-flex align-items-center justify-content-between">
                      <div>
                        <div className="small text-muted fw-semibold">
                          Menunggu Dilengkapi
                        </div>
                        <div className="fs-3 fw-bold text-warning mt-1">
                          {nonFinalTotal}
                        </div>
                        <div className="small text-muted">
                          {statistik.anak_belum_dihitung_spk} anak belum ada rekomendasi
                        </div>
                      </div>
                      <div
                        className="rounded-circle d-flex align-items-center justify-content-center"
                        style={{
                          width: '46px',
                          height: '46px',
                          background: '#fef3c7',
                          color: '#b45309',
                        }}
                      >
                        <i className="fas fa-hourglass-half fs-5" />
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              {/* CATATAN INFORMASI DATA BELUM LENGKAP */}
              {(nonFinalTotal > 0 || statistik.anak_belum_dihitung_spk > 0) && (
                <div
                  className="alert alert-warning d-flex flex-wrap align-items-center justify-content-between gap-2 mb-0"
                  role="alert"
                >
                  <div className="small">
                    <i className="fas fa-info-circle me-2" />
                    <strong>Informasi:</strong>{' '}
                    {statistik.jumlah_seri_belum_konfirmasi > 0 && (
                      <span>
                        Masih ada <strong>{statistik.jumlah_seri_belum_konfirmasi}</strong> pilihan
                        kegiatan yang menunggu ditentukan oleh Guru{' '}
                      </span>
                    )}
                    {statistik.jumlah_belum_tersedia > 0 && (
                      <span>
                        {statistik.jumlah_seri_belum_konfirmasi > 0 ? 'dan ' : 'Masih ada '}
                        <strong>{statistik.jumlah_belum_tersedia}</strong> aspek yang belum memiliki
                        pilihan kegiatan{' '}
                      </span>
                    )}
                    {statistik.anak_belum_dihitung_spk > 0 && (
                      <span>
                        {nonFinalTotal > 0 ? 'serta ' : 'Masih ada '}
                        <strong>{statistik.anak_belum_dihitung_spk}</strong> anak yang belum
                        mendapatkan rekomendasi kegiatan pada semester ini.{' '}
                      </span>
                    )}
                    Data yang belum lengkap tersebut belum dimasukkan ke dalam hitungan ringkasan
                    kelas.
                  </div>
                  <Link to="/guru/rekomendasi" className="btn btn-sm btn-warning fw-semibold">
                    Lengkapi Rekomendasi
                  </Link>
                </div>
              )}

              {/* KONDISI PERIODE TIDAK DITEMUKAN ATAU BELUM ADA REKOMENDASI FINAL */}
              {!periodeInfo?.ditemukan ? (
                <div className="theme-card">
                  <EmptyState
                    icon="fa-calendar-times"
                    title="Periode Pembelajaran Tidak Ditemukan"
                    desc={`Belum ada data periode penilaian untuk Tahun Ajaran ${selectedTahunAjaran} Semester ${selectedSemester}. Silakan pilih kombinasi Tahun Ajaran dan Semester lain yang tersedia.`}
                  />
                </div>
              ) : statistik.total_rekomendasi_final === 0 ? (
                <div className="theme-card">
                  <EmptyState
                    icon="fa-clipboard-list"
                    title="Belum Ada Rekomendasi Final pada Kelas Ini"
                    desc={`Belum ditemukan hasil rekomendasi SPK SAW untuk ${
                      kelasInfo?.nama_kelas || 'kelas terpilih'
                    } pada Tahun Ajaran ${periodeInfo.tahun_ajaran} Semester ${
                      periodeInfo.semester
                    }. Silakan lakukan penilaian 7 aspek dan perhitungan/konfirmasi SPK terlebih dahulu.`}
                    action={
                      <Link to="/guru/rekomendasi" className="btn-theme btn-theme-green">
                        <i className="fas fa-magic" /> Buka Rekomendasi SPK
                      </Link>
                    }
                  />
                </div>
              ) : searchQuery.trim() !== '' && totalKegiatanFiltered === 0 ? (
                <div className="theme-card">
                  <EmptyState
                    icon="fa-search"
                    title="Hasil Pencarian Tidak Ditemukan"
                    desc={`Tidak ditemukan kegiatan maupun nama anak yang cocok dengan kata kunci "${searchQuery}".`}
                    action={
                      <button
                        type="button"
                        className="btn-theme btn-theme-outline"
                        onClick={() => setSearchQuery('')}
                      >
                        <i className="fas fa-undo" /> Reset Pencarian
                      </button>
                    }
                  />
                </div>
              ) : (
                /* DAFTAR PENGELOMPOKAN 7 ASPEK PERKEMBANGAN */
                <div className="d-flex flex-column gap-4">
                  {searchQuery.trim() !== '' && (
                    <div className="small text-muted">
                      Menampilkan <strong>{totalKegiatanFiltered}</strong> kegiatan yang cocok dengan
                      pencarian <strong>&ldquo;{searchQuery}&rdquo;</strong> pada{' '}
                      <strong>{visibleAspekCards.length}</strong> aspek perkembangan.
                    </div>
                  )}

                  {visibleAspekCards.map((aspek) => {
                    const items = aspek.filtered_kegiatan || [];
                    const maxAnakInAspek = items.length > 0 ? items[0].jumlah_anak : 0;

                    return (
                      <div key={aspek.id_aspek} className="theme-card">
                        <div className="theme-card-header flex-wrap gap-2">
                          <div className="d-flex align-items-center gap-2">
                            <span
                              className="d-inline-flex align-items-center justify-content-center rounded-circle fw-bold text-white"
                              style={{
                                width: '30px',
                                height: '30px',
                                fontSize: '0.85rem',
                                background: 'var(--green-dark)',
                                flexShrink: 0,
                              }}
                            >
                              {aspek.urutan_aspek}
                            </span>
                            <div>
                              <div className="theme-card-title mb-0">
                                <i
                                  className={`fas ${
                                    ASPEK_ICONS[aspek.kode_aspek] || 'fa-layer-group'
                                  }`}
                                />{' '}
                                {aspek.nama_aspek}
                              </div>
                            </div>
                          </div>

                          <div className="d-flex flex-wrap align-items-center gap-2">
                            <span className="badge-theme badge-green">
                              <i className="fas fa-user-check" /> {aspek.total_anak_final} Anak Final
                            </span>
                            <span className="badge-theme badge-orange">
                              <i className="fas fa-list-ol" /> {items.length} Kegiatan
                            </span>
                            {aspek.jumlah_belum_dikonfirmasi > 0 && (
                              <span
                                className="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-1"
                                title="Tidak dimasukkan ke jumlah rekomendasi final"
                              >
                                <i className="fas fa-clock me-1" />
                                {aspek.jumlah_belum_dikonfirmasi} Menunggu Konfirmasi
                              </span>
                            )}
                          </div>
                        </div>

                        {items.length === 0 ? (
                          <div className="text-center py-4 text-muted small bg-light rounded-3">
                            <i className="fas fa-info-circle me-1" />
                            Belum ada rekomendasi final pada aspek{' '}
                            <strong>{aspek.nama_aspek}</strong> untuk kelas dan periode ini.
                          </div>
                        ) : (
                          <div className="table-responsive">
                            <table className="theme-table mb-0">
                              <thead>
                                <tr>
                                  <th style={{ width: '58px' }} className="text-center">
                                    Urutan
                                  </th>
                                  <th>Kegiatan Pembelajaran</th>
                                  <th style={{ width: '120px' }}>Kesulitan</th>
                                  <th style={{ width: '210px' }}>Jumlah Anak</th>
                                  <th style={{ width: '130px' }} className="text-center">
                                    Rata-rata SAW
                                  </th>
                                  <th style={{ width: '120px' }} className="text-center">
                                    Aksi
                                  </th>
                                </tr>
                              </thead>
                              <tbody>
                                {items.map((keg, idx) => {
                                  const isTop =
                                    idx === 0 &&
                                    keg.jumlah_anak === maxAnakInAspek &&
                                    keg.jumlah_anak > 0;
                                  const barPct =
                                    statistik.total_anak_kelas > 0
                                      ? Math.min(
                                          100,
                                          Math.round(
                                            (keg.jumlah_anak / statistik.total_anak_kelas) * 100
                                          )
                                        )
                                      : 0;

                                  return (
                                    <tr key={`${aspek.id_aspek}-${keg.id_kegiatan}`}>
                                      <td className="text-center">
                                        <span
                                          className={`badge rounded-pill px-2 py-1 ${
                                            isTop
                                              ? 'bg-success text-white'
                                              : 'bg-light text-dark border'
                                          }`}
                                        >
                                          {keg.urutan_peringkat || idx + 1}
                                        </span>
                                      </td>
                                      <td>
                                        <div className="fw-bold text-dark d-flex align-items-center gap-2 flex-wrap">
                                          <span>{keg.nama_kegiatan}</span>
                                          {isTop && items.length > 1 && (
                                            <span className="badge bg-success-subtle text-success border border-success-subtle">
                                              <i className="fas fa-star me-1" /> Terbanyak
                                            </span>
                                          )}
                                        </div>
                                        {keg.deskripsi_kegiatan && (
                                          <div className="small text-muted mt-1">
                                            {keg.deskripsi_kegiatan}
                                          </div>
                                        )}
                                        {keg.matched_anak_names &&
                                          keg.matched_anak_names.length > 0 && (
                                            <div className="mt-1">
                                              <span className="badge bg-success-subtle text-success border border-success-subtle">
                                                <i className="fas fa-child me-1" />
                                                Cocok dengan anak:{' '}
                                                {keg.matched_anak_names.join(', ')}
                                              </span>
                                            </div>
                                          )}
                                      </td>
                                      <td>
                                        <KesulitanBadge tingkat={keg.tingkat_kesulitan} />
                                      </td>
                                      <td>
                                        <div className="d-flex align-items-center justify-content-between mb-1">
                                          <span className="fw-bold text-success">
                                            {keg.jumlah_anak} Anak
                                          </span>
                                          <span className="small text-muted">
                                            {keg.persentase_kelas}% kelas
                                          </span>
                                        </div>
                                        <div
                                          className="rounded-pill overflow-hidden"
                                          style={{ height: '7px', background: '#e2e8f0' }}
                                        >
                                          <div
                                            style={{
                                              width: `${barPct}%`,
                                              height: '100%',
                                              background: isTop
                                                ? 'var(--green-light)'
                                                : 'var(--orange-primary)',
                                              transition: 'width 0.3s ease',
                                            }}
                                          />
                                        </div>
                                      </td>
                                      <td className="text-center">
                                        <div className="fw-bold text-dark">
                                          {formatPreferensi(keg.rata_rata_preferensi)}
                                        </div>
                                        {keg.rata_rata_skor_anak !== null &&
                                          keg.rata_rata_skor_anak !== undefined && (
                                            <div className="small text-muted">
                                              Rata-rata skor: {keg.rata_rata_skor_anak}
                                            </div>
                                          )}
                                      </td>
                                      <td className="text-center">
                                        <button
                                          type="button"
                                          className="btn-theme btn-theme-green btn-sm-action"
                                          onClick={() => setDetailModalItem(keg)}
                                        >
                                          <i className="fas fa-users" /> Detail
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
                    );
                  })}
                </div>
              )}
            </>
          )}
        </div>
      )}

      {/* MODAL DETAIL NAMA ANAK PER KEGIATAN */}
      <RingkasanKegiatanDetailModal
        isOpen={Boolean(detailModalItem)}
        kegiatanItem={detailModalItem}
        kelasInfo={kelasInfo}
        periodeInfo={periodeInfo}
        highlightQuery={searchQuery}
        onClose={() => setDetailModalItem(null)}
      />
    </Layout>
  );
}
