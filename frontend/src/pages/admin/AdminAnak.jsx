import React, { useEffect, useState, useCallback, useMemo } from 'react';
import Layout from '../../components/Layout';
import api, { getFotoUrl } from '../../services/api';
import { sweetConfirm } from '../../utils/sweetAlert';

function findKelasByLetter(kelasList, letter) {
  const target = String(letter).toUpperCase();
  return (
    kelasList.find((k) => new RegExp(`\\b${target}\\b`, 'i').test(String(k.nama_kelas || ''))) ||
    kelasList.find((k) => String(k.nama_kelas || '').toUpperCase().includes(target)) ||
    null
  );
}

function computeNextAcademicYear(currentTa) {
  const m = String(currentTa || '').match(/^(\d{4})\s*\/\s*(\d{4})$/);
  if (m) {
    return `${Number(m[1]) + 1}/${Number(m[2]) + 1}`;
  }
  const y = new Date().getFullYear();
  return `${y + 1}/${y + 2}`;
}

function computeAgeInfo(tanggalLahirStr, kelasList) {
  if (!tanggalLahirStr) return null;
  const dob = new Date(`${tanggalLahirStr}T00:00:00`);
  if (Number.isNaN(dob.getTime())) return null;

  const now = new Date();
  let years = now.getFullYear() - dob.getFullYear();
  let months = now.getMonth() - dob.getMonth();
  if (now.getDate() < dob.getDate()) {
    months -= 1;
  }
  if (months < 0) {
    years -= 1;
    months += 12;
  }
  if (years < 0) return null;

  const ageLabel = months > 0 ? `${years} tahun ${months} bulan` : `${years} tahun`;

  // Aturan TKA PAUDQU Nurul Yaqin:
  // Kelas A: umur 4 sampai <5 tahun | Kelas B: umur 5 sampai 6 tahun
  if (years === 4) {
    const kelasA = findKelasByLetter(kelasList, 'A');
    return {
      years,
      months,
      ageLabel,
      suggestedLetter: 'A',
      suggestedKelas: kelasA,
      hint: `Umur ${ageLabel} → disarankan masuk Kelas A (usia 4–5 tahun).`,
    };
  }
  if (years === 5 || (years === 6 && months === 0)) {
    const kelasB = findKelasByLetter(kelasList, 'B');
    return {
      years,
      months,
      ageLabel,
      suggestedLetter: 'B',
      suggestedKelas: kelasB,
      hint: `Umur ${ageLabel} → disarankan masuk Kelas B (usia 5–6 tahun).`,
    };
  }
  if (years >= 6) {
    const kelasB = findKelasByLetter(kelasList, 'B');
    return {
      years,
      months,
      ageLabel,
      suggestedLetter: 'B',
      suggestedKelas: kelasB,
      hint: `Umur ${ageLabel} → disarankan Kelas B (sesuaikan bila ada kebijakan khusus).`,
    };
  }
  return {
    years,
    months,
    ageLabel,
    suggestedLetter: null,
    suggestedKelas: null,
    hint: `Umur ${ageLabel} (di bawah 4 tahun) — silakan pilih kelas sesuai kebijakan sekolah.`,
  };
}

export default function AdminAnak() {
  const [anakList, setAnakList] = useState([]);
  const [kelasList, setKelasList] = useState([]);
  const [ortuList, setOrtuList] = useState([]);
  const [tahunAjaranList, setTahunAjaranList] = useState([]);
  const [cari, setCari] = useState('');
  const [filterKelas, setFilterKelas] = useState('');
  const [filterStatus, setFilterStatus] = useState(''); // '' (Semua) | 'aktif' | 'lulus' | 'keluar'
  const [filterTahunAjaran, setFilterTahunAjaran] = useState('');
  const [statusSummary, setStatusSummary] = useState({ total: 0, aktif: 0, lulus: 0, keluar: 0 });
  const [loading, setLoading] = useState(true);
  const [message, setMessage] = useState({ type: '', text: '' });

  const [modalMode, setModalMode] = useState(null); // 'add' | 'edit'
  const [saving, setSaving] = useState(false);
  const [formData, setFormData] = useState({
    id_anak: '',
    nama_anak: '',
    nama_panggilan: '',
    jenis_kelamin: 'Laki-laki',
    status: 'aktif',
    tahun_ajaran_masuk: '2026/2027',
    program_tk: '1_tahun',
    nomor_induk: '',
    nisn: '',
    tempat_lahir: '',
    tanggal_lahir: '',
    username: '',
    password: '',
    new_password: '',
    confirm_password: '',
    id_kelas: '',
    id_ortu: '',
    foto_lama: '',
    foto: null,
  });

  const [profileModal, setProfileModal] = useState(null);
  const [loadingProfile, setLoadingProfile] = useState(false);

  // Modal Lanjut Tahun Ajaran Kedua (untuk Program 2 Tahun: A -> B, B -> tetap B)
  const [promoteModal, setPromoteModal] = useState(null);
  const [promoting, setPromoting] = useState(false);

  const ageInfo = useMemo(
    () => computeAgeInfo(formData.tanggal_lahir, kelasList),
    [formData.tanggal_lahir, kelasList]
  );

  const fetchAnak = useCallback(async (searchQuery = '', kelasFilter = '', statusFilter = '', tahunFilter = '') => {
    setLoading(true);
    try {
      const params = {};
      if (searchQuery) params.cari = searchQuery;
      if (kelasFilter) params.id_kelas = kelasFilter;
      if (statusFilter) params.status = statusFilter;
      if (tahunFilter) params.tahun_ajaran = tahunFilter;
      const res = await api.get('/admin/anak', params);
      setAnakList(res.anak_list || res.anak || (Array.isArray(res.data) ? res.data : []));
      if (res.kelas_list) setKelasList(res.kelas_list);
      if (res.ortu_list) setOrtuList(res.ortu_list);
      if (res.tahun_ajaran_list) setTahunAjaranList(res.tahun_ajaran_list);
      if (res.summary) setStatusSummary(res.summary);
    } catch (err) {
      setMessage({ type: 'error', text: err.message || 'Gagal memuat data anak.' });
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    fetchAnak('', '', '', '');
  }, [fetchAnak]);

  const handleSearch = (e) => {
    e.preventDefault();
    fetchAnak(cari, filterKelas, filterStatus, filterTahunAjaran);
  };

  const handleFilterKelasChange = (e) => {
    const nextKelas = e.target.value;
    setFilterKelas(nextKelas);
    fetchAnak(cari, nextKelas, filterStatus, filterTahunAjaran);
  };

  const handleFilterStatusChange = (status) => {
    setFilterStatus(status);
    fetchAnak(cari, filterKelas, status, filterTahunAjaran);
  };

  const handleFilterTahunChange = (tahun) => {
    setFilterTahunAjaran(tahun);
    fetchAnak(cari, filterKelas, filterStatus, tahun);
  };

  const handleQuickStatusChange = async (anak, nextStatus) => {
    const label = nextStatus === 'lulus' ? 'Lulus' : nextStatus === 'keluar' ? 'Pindah/Keluar' : 'Aktif';
    const ok = await sweetConfirm({
      title: 'Ubah Status Siswa?',
      text: `Ubah status siswa "${anak.nama_anak}" menjadi "${label}"?`,
      icon: 'question',
      confirmText: `Ya, Tandai ${label}`,
      confirmVariant: 'green',
    });
    if (!ok) return;

    try {
      const res = await api.post(`/admin/anak/${anak.id_anak}/status`, { status: nextStatus });
      setMessage({ type: 'success', text: res.message || 'Status siswa berhasil diperbarui.' });
      fetchAnak(cari, filterKelas, filterStatus, filterTahunAjaran);
    } catch (err) {
      setMessage({ type: 'error', text: err.message || 'Gagal mengubah status siswa.' });
    }
  };

  const openPromoteModal = (anak) => {
    setMessage({ type: '', text: '' });
    const currentTa = anak.tahun_ajaran_aktif || anak.tahun_ajaran_masuk || '2026/2027';
    const nextTa = computeNextAcademicYear(currentTa);
    const currentClassName = String(anak.nama_kelas || '');
    const isCurrentlyKelasA = /\bA\b/i.test(currentClassName) && !/\bB\b/i.test(currentClassName);
    const kelasB = findKelasByLetter(kelasList, 'B');
    const suggestedKelasId = kelasB
      ? String(kelasB.id_kelas)
      : String(anak.id_kelas || '');

    const ruleNote = isCurrentlyKelasA
      ? `Aturan sekolah: siswa Kelas A (Tahun ke-1) naik ke ${kelasB?.nama_kelas || 'Kelas B'} pada Tahun ke-2.`
      : `Aturan sekolah: siswa ${currentClassName || 'Kelas B'} (Tahun ke-1) tetap di ${kelasB?.nama_kelas || currentClassName || 'Kelas B'} pada Tahun ke-2.`;

    setPromoteModal({
      anak,
      tahun_ajaran_lama: currentTa,
      kelas_lama: currentClassName || '-',
      tahun_ajaran_baru: nextTa,
      id_kelas_baru: suggestedKelasId,
      catatan: '',
      ruleNote,
    });
  };

  const handleConfirmPromote = async (e) => {
    e.preventDefault();
    if (!promoteModal) return;
    setPromoting(true);
    setMessage({ type: '', text: '' });
    try {
      const res = await api.post(`/admin/anak/${promoteModal.anak.id_anak}/lanjut-tahun-kedua`, {
        tahun_ajaran_baru: promoteModal.tahun_ajaran_baru.trim(),
        id_kelas_baru: Number(promoteModal.id_kelas_baru),
        catatan: promoteModal.catatan.trim() || null,
      });
      setMessage({
        type: 'success',
        text: res.message || 'Siswa berhasil dilanjutkan ke Tahun Ajaran Kedua.',
      });
      setPromoteModal(null);
      fetchAnak(cari, filterKelas, filterStatus, filterTahunAjaran);
    } catch (err) {
      setMessage({
        type: 'error',
        text: err.message || 'Gagal melanjutkan siswa ke Tahun Ajaran Kedua.',
      });
    } finally {
      setPromoting(false);
    }
  };

  const openAddModal = () => {
    setMessage({ type: '', text: '' });
    const defaultTa = filterTahunAjaran || tahunAjaranList[0]?.tahun_ajaran || '2026/2027';
    setFormData({
      id_anak: '',
      nama_anak: '',
      nama_panggilan: '',
      jenis_kelamin: 'Laki-laki',
      status: 'aktif',
      tahun_ajaran_masuk: defaultTa,
      program_tk: '1_tahun',
      nomor_induk: '',
      nisn: '',
      tempat_lahir: '',
      tanggal_lahir: '',
      username: '',
      password: '',
      new_password: '',
      confirm_password: '',
      id_kelas: filterKelas || kelasList[0]?.id_kelas || '',
      id_ortu: ortuList[0]?.id_ortu || '',
      foto_lama: '',
      foto: null,
    });
    setModalMode('add');
  };

  const openEditModal = (a) => {
    setMessage({ type: '', text: '' });
    setFormData({
      id_anak: a.id_anak,
      nama_anak: a.nama_anak || '',
      nama_panggilan: a.nama_panggilan || '',
      jenis_kelamin: a.jenis_kelamin || 'Laki-laki',
      status: a.status || 'aktif',
      tahun_ajaran_masuk: a.tahun_ajaran_masuk || tahunAjaranList[0]?.tahun_ajaran || '2026/2027',
      program_tk: a.program_tk || '1_tahun',
      nomor_induk: a.nomor_induk || '',
      nisn: a.nisn || '',
      tempat_lahir: a.tempat_lahir || '',
      tanggal_lahir: a.tanggal_lahir || '',
      username: a.username || '',
      password: '',
      new_password: '',
      confirm_password: '',
      id_kelas: a.id_kelas || '',
      id_ortu: a.id_ortu || '',
      foto_lama: a.foto || '',
      foto: null,
    });
    setModalMode('edit');
  };

  const openProfileModal = async (id_anak) => {
    setLoadingProfile(true);
    setProfileModal({ loading: true });
    try {
      const res = await api.get(`/admin/anak/${id_anak}`);
      setProfileModal({
        anak: res.anak || res.data?.anak,
        ortu: res.ortu || res.data?.ortu,
        kelas: res.kelas || res.data?.kelas,
        guru_wali: res.guru_wali || res.wali_kelas || res.data?.guru_wali,
        guru_pendamping: res.guru_pendamping || res.data?.guru_pendamping || [],
      });
    } catch (err) {
      setProfileModal(null);
      setMessage({ type: 'error', text: err.message || 'Gagal memuat profil anak.' });
    } finally {
      setLoadingProfile(false);
    }
  };

  const handleSave = async (e) => {
    e.preventDefault();
    setSaving(true);
    setMessage({ type: '', text: '' });
    try {
      const fd = new FormData();
      fd.append('nama_anak', formData.nama_anak);
      fd.append('nama_panggilan', formData.nama_panggilan);
      fd.append('jenis_kelamin', formData.jenis_kelamin);
      fd.append('nomor_induk', formData.nomor_induk);
      fd.append('nisn', formData.nisn);
      fd.append('tempat_lahir', formData.tempat_lahir);
      fd.append('tanggal_lahir', formData.tanggal_lahir);
      fd.append('username', formData.username);
      fd.append('id_kelas', formData.id_kelas);
      fd.append('id_ortu', formData.id_ortu);
      fd.append('status', formData.status || 'aktif');
      fd.append('tahun_ajaran_masuk', formData.tahun_ajaran_masuk || '');
      fd.append('program_tk', formData.program_tk || '1_tahun');

      if (modalMode === 'add') {
        fd.append('password', formData.password);
      } else {
        fd.append('id_anak', formData.id_anak);
        fd.append('foto_lama', formData.foto_lama);
        if (formData.new_password) {
          fd.append('new_password', formData.new_password);
          fd.append('confirm_password', formData.confirm_password);
        }
      }

      if (formData.foto instanceof File) {
        fd.append('foto', formData.foto);
      }

      if (modalMode === 'add') {
        const res = await api.post('/admin/anak', fd);
        setMessage({
          type: 'success',
          text: res.message || 'Data anak berhasil ditambahkan.',
        });
      } else {
        const res = await api.post(`/admin/anak/${formData.id_anak}`, fd);
        setMessage({
          type: 'success',
          text: res.message || 'Data anak berhasil diperbarui.',
        });
      }

      setModalMode(null);
      fetchAnak(cari, filterKelas, filterStatus, filterTahunAjaran);
    } catch (err) {
      setMessage({
        type: 'error',
        text: err.message || 'Gagal menyimpan data anak.',
      });
    } finally {
      setSaving(false);
    }
  };

  const handleDelete = async (a) => {
    const ok = await sweetConfirm({
      title: 'Hapus Data Anak?',
      text: `Hapus data anak "${a.nama_anak}" beserta seluruh riwayat penilaian dan laporannya?`,
      icon: 'danger',
      confirmText: 'Ya, Hapus',
    });
    if (!ok) return;
    setMessage({ type: '', text: '' });
    try {
      const res = await api.delete(`/admin/anak/${a.id_anak}`);
      setMessage({
        type: 'success',
        text: res.message || 'Data anak berhasil dihapus.',
      });
      fetchAnak(cari, filterKelas, filterStatus, filterTahunAjaran);
    } catch (err) {
      setMessage({
        type: 'error',
        text: err.message || 'Gagal menghapus data anak.',
      });
    }
  };

  return (
    <Layout title="Data Anak Didik">
      <div className="page-header-card">
        <div>
          <h1 className="page-header-title">
            <i className="fas fa-child" />
            <span>Manajemen Data Anak Didik</span>
          </h1>
          <p className="page-header-desc">
            Kelola biodata siswa, NIK, NISN, kelas, orang tua, dan akun login
          </p>
        </div>
        <button
          type="button"
          className="btn-theme btn-theme-orange"
          onClick={openAddModal}
        >
          <i className="fas fa-plus" />
          <span>Tambah Anak</span>
        </button>
      </div>

      {message.text && (
        <div
          className={`alert ${
            message.type === 'error' ? 'alert-danger' : 'alert-success'
          } d-flex align-items-center justify-content-between`}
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

      {/* FILTER STATUS TABS */}
      <div className="d-flex flex-wrap gap-2 mb-3">
        <button
          type="button"
          className={`btn-theme ${filterStatus === '' ? 'btn-theme-green' : 'btn-theme-outline'} btn-sm-action`}
          onClick={() => handleFilterStatusChange('')}
        >
          <i className="fas fa-users" /> Semua Status ({statusSummary.total || anakList.length})
        </button>
        <button
          type="button"
          className={`btn-theme ${filterStatus === 'aktif' ? 'btn-theme-green' : 'btn-theme-outline'} btn-sm-action`}
          onClick={() => handleFilterStatusChange('aktif')}
        >
          <i className={`fas fa-check-circle ${filterStatus === 'aktif' ? '' : 'text-success'}`} /> Siswa Aktif ({statusSummary.aktif})
        </button>
        <button
          type="button"
          className={`btn-theme ${filterStatus === 'lulus' ? 'btn-theme-green' : 'btn-theme-outline'} btn-sm-action`}
          onClick={() => handleFilterStatusChange('lulus')}
        >
          <i className={`fas fa-graduation-cap ${filterStatus === 'lulus' ? '' : 'text-primary'}`} /> Siswa Lulus ({statusSummary.lulus})
        </button>
        <button
          type="button"
          className={`btn-theme ${filterStatus === 'keluar' ? 'btn-theme-green' : 'btn-theme-outline'} btn-sm-action`}
          onClick={() => handleFilterStatusChange('keluar')}
        >
          <i className={`fas fa-sign-out-alt ${filterStatus === 'keluar' ? '' : 'text-muted'}`} /> Pindah/Keluar ({statusSummary.keluar})
        </button>
      </div>

      {/* FILTER TAHUN AJARAN / ANGKATAN */}
      {tahunAjaranList.length > 0 && (
        <div className="d-flex flex-wrap align-items-center gap-2 mb-3">
          <span className="small fw-bold text-muted">
            <i className="fas fa-calendar-alt me-1 text-success" /> Tahun Ajaran:
          </span>
          <button
            type="button"
            className={`btn-theme ${filterTahunAjaran === '' ? 'btn-theme-orange' : 'btn-theme-outline'} btn-sm-action`}
            onClick={() => handleFilterTahunChange('')}
          >
            Semua Tahun Ajaran
          </button>
          {tahunAjaranList.map((ta) => (
            <button
              key={ta.tahun_ajaran}
              type="button"
              className={`btn-theme ${filterTahunAjaran === ta.tahun_ajaran ? 'btn-theme-orange' : 'btn-theme-outline'} btn-sm-action`}
              onClick={() => handleFilterTahunChange(ta.tahun_ajaran)}
            >
              {ta.tahun_ajaran} ({ta.jumlah_anak})
            </button>
          ))}
        </div>
      )}

      <div className="theme-card">
        <div className="theme-card-header">
          <h3 className="theme-card-title">
            <i className="fas fa-list" />
            <span>Daftar Anak Didik ({anakList.length})</span>
          </h3>

          <form className="d-flex flex-wrap align-items-center gap-2" onSubmit={handleSearch}>
            <select
              className="form-select-theme"
              aria-label="Filter Kelas"
              value={filterKelas}
              onChange={handleFilterKelasChange}
              style={{ width: '190px' }}
            >
              <option value="">Semua Kelas</option>
              {kelasList.map((k) => (
                <option key={k.id_kelas} value={k.id_kelas}>
                  {k.nama_kelas}
                </option>
              ))}
            </select>
            <input
              type="text"
              className="form-control-theme"
              placeholder="Cari nama, NIK, NISN, orang tua..."
              value={cari}
              onChange={(e) => setCari(e.target.value)}
              style={{ width: '240px' }}
            />
            <button type="submit" className="btn-theme btn-theme-green">
              <i className="fas fa-search" />
              <span>Cari</span>
            </button>
            {(cari || filterKelas || filterStatus || filterTahunAjaran) && (
              <button
                type="button"
                className="btn-theme btn-theme-outline"
                onClick={() => {
                  setCari('');
                  setFilterKelas('');
                  setFilterStatus('');
                  setFilterTahunAjaran('');
                  fetchAnak('', '', '', '');
                }}
              >
                Reset
              </button>
            )}
          </form>
        </div>

        {loading ? (
          <div className="text-center py-5">
            <div className="spinner-border text-success mb-2" />
            <p className="text-muted mb-0">Memuat data anak...</p>
          </div>
        ) : anakList.length === 0 ? (
          <div className="text-center py-5 text-muted">
            <i className="fas fa-child fa-3x mb-3 text-success opacity-50" />
            <h5>
              {cari || filterKelas || filterStatus || filterTahunAjaran
                ? 'Tidak ada data anak didik yang sesuai filter'
                : 'Belum ada data anak didik'}
            </h5>
          </div>
        ) : (
          <div className="theme-table-wrapper">
            <table className="theme-table">
              <thead>
                <tr>
                  <th>No</th>
                  <th>Foto</th>
                  <th>Nama Anak</th>
                  <th>Jenis Kelamin</th>
                  <th>NIK</th>
                  <th>NISN</th>
                  <th>TTL</th>
                  <th>Username</th>
                  <th>Kelas</th>
                  <th>Tahun Ajaran & Program</th>
                  <th>Orang Tua</th>
                  <th className="text-center">Status</th>
                  <th className="text-center">Aksi</th>
                </tr>
              </thead>
              <tbody>
                {anakList.map((a, idx) => (
                  <tr key={a.id_anak}>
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
                    <td>
                      <div className="fw-bold" style={{ color: '#065f46' }}>
                        {a.nama_anak}
                      </div>
                      {a.nama_panggilan && (
                        <small className="text-muted">({a.nama_panggilan})</small>
                      )}
                    </td>
                    <td>
                      <span
                        className={`badge-theme ${
                          String(a.jenis_kelamin).toLowerCase().includes('perempuan') ||
                          a.jenis_kelamin === 'P'
                            ? 'badge-orange'
                            : 'badge-green'
                        }`}
                      >
                        {a.jenis_kelamin || '-'}
                      </span>
                    </td>
                    <td className="fw-semibold">{a.nomor_induk}</td>
                    <td>{a.nisn || <span className="text-muted fst-italic">-</span>}</td>
                    <td>
                      {a.tempat_lahir || a.tanggal_lahir ? (
                        <small>
                          {a.tempat_lahir ? `${a.tempat_lahir}, ` : ''}
                          {a.tanggal_lahir || ''}
                        </small>
                      ) : (
                        <span className="text-muted fst-italic">-</span>
                      )}
                    </td>
                    <td>
                      <code>{a.username}</code>
                    </td>
                    <td className="fw-semibold">
                      {a.nama_kelas || (
                        <span className="text-muted fst-italic fw-normal">Belum ada</span>
                      )}
                    </td>
                    <td>
                      <div className="fw-semibold text-dark small">
                        {a.tahun_ajaran_aktif || a.tahun_ajaran_masuk || '-'}
                      </div>
                      <div className="d-flex flex-wrap gap-1 mt-1">
                        <span
                          className={`badge-theme ${
                            Number(a.tahun_ke || 1) >= 2 ? 'badge-dark-green' : 'badge-green'
                          }`}
                          style={{ fontSize: '0.68rem' }}
                        >
                          Tahun ke-{a.tahun_ke || 1}
                        </span>
                        <span
                          className={`badge-theme ${
                            a.program_tk === '2_tahun' ? 'badge-orange' : 'badge-blue'
                          }`}
                          style={{ fontSize: '0.68rem' }}
                        >
                          {a.program_tk === '2_tahun' ? '2 Tahun' : '1 Tahun'}
                        </span>
                      </div>
                    </td>
                    <td>{a.nama_ortu || '-'}</td>
                    <td className="text-center">
                      {a.status === 'lulus' ? (
                        <span className="badge bg-primary text-white px-2 py-1" style={{ fontSize: '11px', borderRadius: '6px' }}>
                          <i className="fas fa-graduation-cap me-1" /> Lulus
                        </span>
                      ) : a.status === 'keluar' ? (
                        <span className="badge bg-secondary text-white px-2 py-1" style={{ fontSize: '11px', borderRadius: '6px' }}>
                          <i className="fas fa-sign-out-alt me-1" /> Keluar
                        </span>
                      ) : (
                        <span className="badge bg-success text-white px-2 py-1" style={{ fontSize: '11px', borderRadius: '6px' }}>
                          <i className="fas fa-check-circle me-1" /> Aktif
                        </span>
                      )}
                    </td>
                    <td className="text-center">
                      <div className="d-inline-flex gap-1 flex-wrap justify-content-center">
                        <button
                          type="button"
                          className="btn-theme btn-theme-green btn-sm-action"
                          onClick={() => openProfileModal(a.id_anak)}
                          title="Lihat Detail Profil"
                        >
                          <i className="fas fa-eye" />
                        </button>
                        <button
                          type="button"
                          className="btn-theme btn-theme-orange btn-sm-action"
                          onClick={() => openEditModal(a)}
                          title="Edit Data"
                        >
                          <i className="fas fa-edit" />
                        </button>

                        {/* Tombol Lanjut Tahun Ke-2 (Khusus Siswa Aktif Program 2 Tahun yang masih Tahun ke-1) */}
                        {(a.status || 'aktif') === 'aktif' &&
                          a.program_tk === '2_tahun' &&
                          Number(a.tahun_ke || 1) < 2 && (
                            <button
                              type="button"
                              className="btn btn-sm btn-outline-warning py-0 px-2 fw-semibold"
                              style={{ fontSize: '11px', color: '#c2410c', borderColor: '#fb923c' }}
                              onClick={() => openPromoteModal(a)}
                              title="Lanjutkan siswa ke Tahun Ajaran Kedua (Kelas A → B, atau Kelas B → tetap B)"
                            >
                              <i className="fas fa-level-up-alt me-1" /> Lanjut Thn 2
                            </button>
                          )}

                        {/* Quick Toggle Status */}
                        {(a.status || 'aktif') === 'aktif' ? (
                          <button
                            type="button"
                            className="btn btn-sm btn-outline-primary py-0 px-2"
                            style={{ fontSize: '11px' }}
                            onClick={() => handleQuickStatusChange(a, 'lulus')}
                            title="Tandai Siswa Sudah Lulus"
                          >
                            <i className="fas fa-graduation-cap me-1" /> Luluskan
                          </button>
                        ) : (
                          <button
                            type="button"
                            className="btn btn-sm btn-outline-success py-0 px-2"
                            style={{ fontSize: '11px' }}
                            onClick={() => handleQuickStatusChange(a, 'aktif')}
                            title="Aktifkan Kembali Siswa Ini"
                          >
                            <i className="fas fa-undo me-1" /> Aktifkan
                          </button>
                        )}

                        <button
                          type="button"
                          className="btn-theme btn-theme-danger btn-sm-action"
                          onClick={() => handleDelete(a)}
                          title="Hapus"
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

      {/* ADD / EDIT MODAL */}
      {modalMode && (
        <div className="theme-modal-backdrop" onClick={() => setModalMode(null)}>
          <div className="theme-modal" onClick={(e) => e.stopPropagation()}>
            <div className="theme-modal-header">
              <h4>
                <i className="fas fa-child" />
                <span>
                  {modalMode === 'add'
                    ? 'Tambah Data Anak Didik'
                    : 'Edit Data Anak Didik'}
                </span>
              </h4>
              <button
                type="button"
                className="theme-modal-close"
                onClick={() => setModalMode(null)}
              >
                <i className="fas fa-times" />
              </button>
            </div>

            <form onSubmit={handleSave}>
              <div className="theme-modal-body">
                <div className="row g-3">
                  <div className="col-md-6">
                    <label className="form-label-theme">Nama Lengkap Anak *</label>
                    <input
                      type="text"
                      className="form-control-theme"
                      value={formData.nama_anak}
                      onChange={(e) =>
                        setFormData({ ...formData, nama_anak: e.target.value })
                      }
                      required
                    />
                  </div>
                  <div className="col-md-6">
                    <label className="form-label-theme">Nama Panggilan</label>
                    <input
                      type="text"
                      className="form-control-theme"
                      value={formData.nama_panggilan}
                      onChange={(e) =>
                        setFormData({
                          ...formData,
                          nama_panggilan: e.target.value,
                        })
                      }
                    />
                  </div>
                  <div className="col-md-6">
                    <label className="form-label-theme">NIK (Nomor Induk Kependudukan) *</label>
                    <input
                      type="text"
                      className="form-control-theme"
                      placeholder="Masukkan NIK anak"
                      value={formData.nomor_induk}
                      onChange={(e) =>
                        setFormData({
                          ...formData,
                          nomor_induk: e.target.value,
                        })
                      }
                      required
                    />
                  </div>
                  <div className="col-md-6">
                    <label className="form-label-theme">NISN (Nomor Induk Siswa Nasional)</label>
                    <input
                      type="text"
                      className="form-control-theme"
                      placeholder="Masukkan NISN anak (jika ada)"
                      value={formData.nisn}
                      onChange={(e) =>
                        setFormData({
                          ...formData,
                          nisn: e.target.value,
                        })
                      }
                    />
                  </div>
                  <div className="col-md-4">
                    <label className="form-label-theme">Jenis Kelamin *</label>
                    <select
                      className="form-select-theme"
                      value={formData.jenis_kelamin}
                      onChange={(e) =>
                        setFormData({
                          ...formData,
                          jenis_kelamin: e.target.value,
                        })
                      }
                    >
                      <option value="Laki-laki">Laki-laki</option>
                      <option value="Perempuan">Perempuan</option>
                    </select>
                  </div>
                  <div className="col-md-4">
                    <label className="form-label-theme">Tempat Lahir</label>
                    <input
                      type="text"
                      className="form-control-theme"
                      placeholder="Contoh: Jakarta"
                      value={formData.tempat_lahir}
                      onChange={(e) =>
                        setFormData({
                          ...formData,
                          tempat_lahir: e.target.value,
                        })
                      }
                    />
                  </div>
                  <div className="col-md-4">
                    <label className="form-label-theme">Tanggal Lahir</label>
                    <input
                      type="date"
                      className="form-control-theme"
                      value={formData.tanggal_lahir}
                      onChange={(e) => {
                        const nextDob = e.target.value;
                        const info = computeAgeInfo(nextDob, kelasList);
                        setFormData((prev) => ({
                          ...prev,
                          tanggal_lahir: nextDob,
                          id_kelas:
                            modalMode === 'add' && info?.suggestedKelas
                              ? String(info.suggestedKelas.id_kelas)
                              : prev.id_kelas,
                        }));
                      }}
                    />
                    {ageInfo && (
                      <div className="form-text small text-success fw-semibold mt-1">
                        <i className="fas fa-info-circle me-1" />
                        {ageInfo.hint}
                      </div>
                    )}
                  </div>

                  <div className="col-md-4">
                    <label className="form-label-theme">Kelas *</label>
                    <select
                      className="form-select-theme"
                      value={formData.id_kelas}
                      onChange={(e) =>
                        setFormData({ ...formData, id_kelas: e.target.value })
                      }
                      required
                    >
                      <option value="">-- Pilih Kelas --</option>
                      {kelasList.map((k) => (
                        <option key={k.id_kelas} value={k.id_kelas}>
                          {k.nama_kelas}
                        </option>
                      ))}
                    </select>
                  </div>

                  <div className="col-md-4">
                    <label className="form-label-theme">Orang Tua / Wali *</label>
                    <select
                      className="form-select-theme"
                      value={formData.id_ortu}
                      onChange={(e) =>
                        setFormData({ ...formData, id_ortu: e.target.value })
                      }
                      required
                    >
                      <option value="">-- Pilih Orang Tua --</option>
                      {ortuList.map((ot) => (
                        <option key={ot.id_ortu} value={ot.id_ortu}>
                          {ot.nama_ortu}
                        </option>
                      ))}
                    </select>
                  </div>

                  <div className="col-md-4">
                    <label className="form-label-theme">Status Siswa *</label>
                    <select
                      className="form-select-theme"
                      value={formData.status || 'aktif'}
                      onChange={(e) =>
                        setFormData({ ...formData, status: e.target.value })
                      }
                      required
                    >
                      <option value="aktif">Aktif (Sedang Bersekolah)</option>
                      <option value="lulus">Lulus (Tamat PAUD)</option>
                      <option value="keluar">Pindah / Keluar</option>
                    </select>
                  </div>

                  <div className="col-md-6">
                    <label className="form-label-theme">Tahun Ajaran Masuk *</label>
                    <input
                      type="text"
                      list="tahun-ajaran-options"
                      className="form-control-theme"
                      placeholder="Contoh: 2026/2027"
                      value={formData.tahun_ajaran_masuk || ''}
                      onChange={(e) =>
                        setFormData({ ...formData, tahun_ajaran_masuk: e.target.value })
                      }
                      required
                    />
                    <datalist id="tahun-ajaran-options">
                      {tahunAjaranList.map((ta) => (
                        <option key={ta.tahun_ajaran} value={ta.tahun_ajaran} />
                      ))}
                      <option value="2025/2026" />
                      <option value="2026/2027" />
                      <option value="2027/2028" />
                    </datalist>
                  </div>

                  <div className="col-md-6">
                    <label className="form-label-theme">Program TK *</label>
                    <select
                      className="form-select-theme"
                      value={formData.program_tk || '1_tahun'}
                      onChange={(e) =>
                        setFormData({ ...formData, program_tk: e.target.value })
                      }
                      required
                    >
                      <option value="1_tahun">Program 1 Tahun (2 Semester)</option>
                      <option value="2_tahun">Program 2 Tahun (4 Semester)</option>
                    </select>
                  </div>

                  <div className="col-md-6">
                    <label className="form-label-theme">
                      Username *
                    </label>
                    <input
                      type="text"
                      className="form-control-theme"
                      placeholder="Username akun login"
                      value={formData.username}
                      onChange={(e) =>
                        setFormData({ ...formData, username: e.target.value })
                      }
                      required
                    />
                  </div>

                  {modalMode === 'add' ? (
                    <div className="col-md-6">
                      <label className="form-label-theme">Password *</label>
                      <input
                        type="password"
                        className="form-control-theme"
                        value={formData.password}
                        onChange={(e) =>
                          setFormData({ ...formData, password: e.target.value })
                        }
                        required
                      />
                    </div>
                  ) : (
                    <>
                      <div className="col-md-6">
                        <label className="form-label-theme">
                          Password Baru (Opsional)
                        </label>
                        <input
                          type="password"
                          className="form-control-theme"
                          placeholder="Min. 6 karakter jika diubah"
                          value={formData.new_password}
                          onChange={(e) =>
                            setFormData({
                              ...formData,
                              new_password: e.target.value,
                            })
                          }
                        />
                      </div>
                      <div className="col-md-6">
                        <label className="form-label-theme">
                          Konfirmasi Password Baru
                        </label>
                        <input
                          type="password"
                          className="form-control-theme"
                          placeholder="Ulangi password baru"
                          value={formData.confirm_password}
                          onChange={(e) =>
                            setFormData({
                              ...formData,
                              confirm_password: e.target.value,
                            })
                          }
                        />
                      </div>
                    </>
                  )}

                  <div className="col-md-12">
                    <label className="form-label-theme">
                      Foto Anak (JPG/PNG, Maks 2MB)
                    </label>
                    <input
                      type="file"
                      accept=".jpg,.jpeg,.png"
                      className="form-control-theme"
                      onChange={(e) =>
                        setFormData({
                          ...formData,
                          foto: e.target.files?.[0] || null,
                        })
                      }
                    />
                  </div>
                </div>
              </div>

              <div className="theme-modal-footer">
                <button
                  type="button"
                  className="btn-theme btn-theme-outline"
                  onClick={() => setModalMode(null)}
                >
                  Batal
                </button>
                <button
                  type="submit"
                  className="btn-theme btn-theme-orange"
                  disabled={saving}
                >
                  <i className="fas fa-save" />
                  <span>{saving ? 'Menyimpan...' : 'Simpan Data'}</span>
                </button>
              </div>
            </form>
          </div>
        </div>
      )}

      {/* PROFILE MODAL (4 CARDS: Pribadi, Akademik, Orang Tua, Wali Kelas) */}
      {profileModal && (
        <div
          className="theme-modal-backdrop"
          onClick={() => setProfileModal(null)}
        >
          <div className="theme-modal" onClick={(e) => e.stopPropagation()}>
            <div className="theme-modal-header">
              <h4>
                <i className="fas fa-id-card" />
                <span>Profil Lengkap Anak Didik</span>
              </h4>
              <button
                type="button"
                className="theme-modal-close"
                onClick={() => setProfileModal(null)}
              >
                <i className="fas fa-times" />
              </button>
            </div>

            <div className="theme-modal-body">
              {loadingProfile || !profileModal.anak ? (
                <div className="text-center py-4">
                  <div className="spinner-border text-success" />
                </div>
              ) : (
                <>
                  <div
                    className="d-flex align-items-center gap-3 mb-4 p-3 rounded-3"
                    style={{ background: '#ecfdf5', border: '1px solid #d1fae5' }}
                  >
                    <img
                      src={
                        profileModal.anak.foto_url ||
                        getFotoUrl(profileModal.anak.foto, 'anak')
                      }
                      alt={profileModal.anak.nama_anak}
                      style={{
                        width: '78px',
                        height: '78px',
                        borderRadius: '50%',
                        objectFit: 'cover',
                        border: '3px solid #f97316',
                      }}
                    />
                    <div>
                      <h4 className="mb-1 fw-bold" style={{ color: '#065f46' }}>
                        {profileModal.anak.nama_anak}
                      </h4>
                      <span className="badge-theme badge-orange me-2">
                        NIK: {profileModal.anak.nomor_induk}
                      </span>
                      {profileModal.anak.nisn && (
                        <span className="badge-theme badge-dark-green me-2">
                          NISN: {profileModal.anak.nisn}
                        </span>
                      )}
                      <span className="badge-theme badge-green">
                        {profileModal.anak.nama_kelas || 'Belum ada kelas'}
                      </span>
                    </div>
                  </div>

                  <div className="row g-3">
                    {/* Card 1: Data Pribadi */}
                    <div className="col-md-6">
                      <div className="info-box-item h-100">
                        <div className="info-box-label">
                          <i className="fas fa-user me-1" /> 1. Data Pribadi
                        </div>
                        <div className="mt-2 small">
                          <div>
                            <strong>Nama:</strong> {profileModal.anak.nama_anak}
                          </div>
                          <div>
                            <strong>Panggilan:</strong>{' '}
                            {profileModal.anak.nama_panggilan || '-'}
                          </div>
                          <div>
                            <strong>Jenis Kelamin:</strong>{' '}
                            {profileModal.anak.jenis_kelamin || '-'}
                          </div>
                          <div>
                            <strong>Tempat, Tanggal Lahir:</strong>{' '}
                            {profileModal.anak.tempat_lahir || profileModal.anak.tanggal_lahir ? (
                              <span>
                                {profileModal.anak.tempat_lahir ? `${profileModal.anak.tempat_lahir}, ` : ''}
                                {profileModal.anak.tanggal_lahir || ''}
                              </span>
                            ) : (
                              '-'
                            )}
                          </div>
                        </div>
                      </div>
                    </div>

                    {/* Card 2: Data Akademik */}
                    <div className="col-md-6">
                      <div className="info-box-item orange h-100">
                        <div className="info-box-label">
                          <i className="fas fa-graduation-cap me-1" /> 2. Data Akademik
                        </div>
                        <div className="mt-2 small">
                          <div>
                            <strong>NIK:</strong>{' '}
                            {profileModal.anak.nomor_induk}
                          </div>
                          <div>
                            <strong>NISN:</strong>{' '}
                            {profileModal.anak.nisn || '-'}
                          </div>
                          <div>
                            <strong>Kelas:</strong>{' '}
                            {profileModal.anak.nama_kelas || '-'}
                          </div>
                          <div>
                            <strong>Program TK:</strong>{' '}
                            {profileModal.anak.program_tk === '2_tahun'
                              ? 'Program 2 Tahun (4 Semester)'
                              : 'Program 1 Tahun (2 Semester)'}
                          </div>
                          <div>
                            <strong>Tahun Ajaran Aktif:</strong>{' '}
                            {profileModal.anak.tahun_ajaran_aktif || profileModal.anak.tahun_ajaran_masuk || '-'}{' '}
                            (Tahun ke-{profileModal.anak.tahun_ke || 1})
                          </div>
                          <div>
                            <strong>Username:</strong>{' '}
                            <code>{profileModal.anak.username}</code>
                          </div>
                        </div>
                      </div>
                    </div>

                    {/* Card 3: Data Orang Tua */}
                    <div className="col-md-6">
                      <div className="info-box-item orange h-100">
                        <div className="info-box-label">
                          <i className="fas fa-user-friends me-1" /> 3. Orang Tua / Wali
                        </div>
                        <div className="mt-2 small">
                          <div>
                            <strong>Nama Ayah:</strong>{' '}
                            {profileModal.ortu?.nama_ayah || '-'}
                          </div>
                          <div>
                            <strong>Nama Ibu:</strong>{' '}
                            {profileModal.ortu?.nama_ibu || '-'}
                          </div>
                          <div>
                            <strong>No. HP / WA:</strong>{' '}
                            {profileModal.ortu?.no_hp || '-'}
                          </div>
                          <div>
                            <strong>Alamat:</strong>{' '}
                            {profileModal.ortu?.alamat || '-'}
                          </div>
                        </div>
                      </div>
                    </div>

                    {/* Card 4: Wali Kelas & Guru Pendamping (Tanpa NIK & Username Guru) */}
                    <div className="col-md-6">
                      <div className="info-box-item h-100">
                        <div className="info-box-label">
                          <i className="fas fa-chalkboard-teacher me-1" /> 4. Guru Pengajar di Kelas
                        </div>
                        <div className="mt-2 small">
                          <div className="mb-2 pb-2 border-bottom">
                            <span className="badge-theme badge-dark-green mb-1">
                              <i className="fas fa-user-tie me-1" /> Wali Kelas
                            </span>
                            <div>
                              <strong>Nama:</strong> {profileModal.guru_wali?.nama || 'Belum ditetapkan'}
                            </div>
                            <div>
                              <strong>No. HP / WA:</strong> {profileModal.guru_wali?.no_hp || '-'}
                            </div>
                          </div>

                          <div>
                            <span className="badge-theme badge-orange mb-1">
                              <i className="fas fa-chalkboard-teacher me-1" /> Guru Pendamping
                            </span>
                            {Array.isArray(profileModal.guru_pendamping) && profileModal.guru_pendamping.length > 0 ? (
                              <div className="mt-1 d-flex flex-column gap-1">
                                {profileModal.guru_pendamping.map((gp) => (
                                  <div key={gp.id_guru} className="p-2 rounded-2" style={{ background: '#f8fafc', border: '1px solid #e2e8f0' }}>
                                    <div><strong>Nama:</strong> {gp.nama}</div>
                                    <div><strong>No. HP / WA:</strong> {gp.no_hp || '-'}</div>
                                  </div>
                                ))}
                              </div>
                            ) : (
                              <div className="text-muted fst-italic mt-1">
                                Tidak ada guru pendamping (Hanya Wali Kelas)
                              </div>
                            )}
                          </div>
                        </div>
                      </div>
                    </div>

                    {/* Card 5: Riwayat Tahun Ajaran & Kelas */}
                    <div className="col-12">
                      <div className="info-box-item">
                        <div className="info-box-label">
                          <i className="fas fa-history me-1" /> 5. Riwayat Tahun Ajaran & Kelas
                        </div>
                        {Array.isArray(profileModal.riwayat_tahun_ajaran) &&
                        profileModal.riwayat_tahun_ajaran.length > 0 ? (
                          <div className="d-flex flex-column gap-2 mt-2">
                            {profileModal.riwayat_tahun_ajaran.map((rt) => (
                              <div
                                key={rt.id_riwayat}
                                className="d-flex flex-wrap align-items-center justify-content-between gap-2 p-2 rounded-2 bg-white border small"
                              >
                                <div className="d-flex flex-wrap align-items-center gap-2">
                                  <span className="badge-theme badge-dark-green">
                                    Tahun ke-{rt.tahun_ke}
                                  </span>
                                  <strong className="text-dark">{rt.tahun_ajaran}</strong>
                                  <span className="text-muted">•</span>
                                  <span className="fw-semibold text-success">{rt.nama_kelas}</span>
                                </div>
                                <div className="d-flex align-items-center gap-2">
                                  {rt.catatan && (
                                    <span className="text-muted fst-italic">{rt.catatan}</span>
                                  )}
                                  <span
                                    className={`badge-theme ${
                                      rt.status === 'aktif' ? 'badge-green' : 'badge-blue'
                                    }`}
                                  >
                                    {rt.status === 'aktif' ? 'Berjalan' : 'Selesai'}
                                  </span>
                                </div>
                              </div>
                            ))}
                          </div>
                        ) : (
                          <div className="small text-muted fst-italic mt-2">
                            Belum ada catatan riwayat tahun ajaran.
                          </div>
                        )}
                      </div>
                    </div>
                  </div>
                </>
              )}
            </div>

            <div className="theme-modal-footer">
              <button
                type="button"
                className="btn-theme btn-theme-dark-green"
                onClick={() => setProfileModal(null)}
              >
                Tutup
              </button>
            </div>
          </div>
        </div>
      )}

      {/* MODAL LANJUT TAHUN AJARAN KEDUA (PROGRAM 2 TAHUN) */}
      {promoteModal && (
        <div
          className="theme-modal-backdrop"
          onClick={() => setPromoteModal(null)}
        >
          <div
            className="theme-modal"
            style={{ maxWidth: '520px' }}
            onClick={(e) => e.stopPropagation()}
          >
            <div className="theme-modal-header">
              <h4>
                <i className="fas fa-level-up-alt" />
                <span>Lanjut ke Tahun Ajaran Kedua</span>
              </h4>
              <button
                type="button"
                className="theme-modal-close"
                onClick={() => setPromoteModal(null)}
              >
                <i className="fas fa-times" />
              </button>
            </div>
            <form onSubmit={handleConfirmPromote}>
              <div className="theme-modal-body">
                <div
                  className="p-3 rounded-3 mb-3 small"
                  style={{ background: '#ecfdf5', border: '1px solid #a7f3d0' }}
                >
                  <div className="fw-bold text-dark fs-6 mb-1">
                    {promoteModal.anak.nama_anak}
                  </div>
                  <div className="text-muted">
                    Tahun ke-1 saat ini: <strong>{promoteModal.tahun_ajaran_lama}</strong> —{' '}
                    <strong>{promoteModal.kelas_lama}</strong>
                  </div>
                </div>

                <div className="alert alert-warning small py-2 px-3 mb-3">
                  <i className="fas fa-info-circle me-1" />
                  {promoteModal.ruleNote}
                </div>

                <div className="row g-3">
                  <div className="col-md-6">
                    <label className="form-label-theme">Tahun Ajaran Kedua *</label>
                    <input
                      type="text"
                      list="tahun-ajaran-options"
                      className="form-control-theme"
                      placeholder="Contoh: 2027/2028"
                      value={promoteModal.tahun_ajaran_baru}
                      onChange={(e) =>
                        setPromoteModal((p) => ({ ...p, tahun_ajaran_baru: e.target.value }))
                      }
                      required
                    />
                  </div>
                  <div className="col-md-6">
                    <label className="form-label-theme">Kelas Tahun Kedua *</label>
                    <select
                      className="form-select-theme"
                      value={promoteModal.id_kelas_baru}
                      onChange={(e) =>
                        setPromoteModal((p) => ({ ...p, id_kelas_baru: e.target.value }))
                      }
                      required
                    >
                      <option value="">-- Pilih Kelas --</option>
                      {kelasList.map((k) => (
                        <option key={k.id_kelas} value={k.id_kelas}>
                          {k.nama_kelas}
                        </option>
                      ))}
                    </select>
                  </div>
                  <div className="col-12">
                    <label className="form-label-theme">Catatan (Opsional)</label>
                    <input
                      type="text"
                      className="form-control-theme"
                      placeholder="Kosongkan untuk catatan otomatis sistem"
                      value={promoteModal.catatan}
                      onChange={(e) =>
                        setPromoteModal((p) => ({ ...p, catatan: e.target.value }))
                      }
                    />
                  </div>
                </div>
              </div>
              <div className="theme-modal-footer">
                <button
                  type="button"
                  className="btn-theme btn-theme-outline"
                  onClick={() => setPromoteModal(null)}
                >
                  Batal
                </button>
                <button
                  type="submit"
                  className="btn-theme btn-theme-orange"
                  disabled={promoting}
                >
                  <i className="fas fa-check-circle" />
                  <span>{promoting ? 'Memproses...' : 'Simpan Tahun Kedua'}</span>
                </button>
              </div>
            </form>
          </div>
        </div>
      )}
    </Layout>
  );
}
