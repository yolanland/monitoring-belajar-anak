import React, { useEffect, useState, useCallback } from 'react';
import { Link } from 'react-router-dom';
import Layout from '../../components/Layout';
import api, { getFotoUrl } from '../../services/api';

export default function GuruKelas() {
  const [anakList, setAnakList] = useState([]);
  const [kelasList, setKelasList] = useState([]);
  const [filterKelas, setFilterKelas] = useState('');
  const [filterStatus, setFilterStatus] = useState('');
  const [statusSummary, setStatusSummary] = useState({ total: 0, aktif: 0, lulus: 0, keluar: 0 });
  const [cari, setCari] = useState('');
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');

  // Profile modal state (Read-Only)
  const [profileModal, setProfileModal] = useState(null);
  const [loadingProfile, setLoadingProfile] = useState(false);

  const fetchAnak = useCallback(async (searchQuery = '', kelasId = '', status = '') => {
    setLoading(true);
    setError('');
    try {
      const params = {};
      if (searchQuery) params.cari = searchQuery;
      if (kelasId) params.id_kelas = kelasId;
      if (status) params.status = status;

      const res = await api.get('/guru/kelas-saya', params);
      setAnakList(res.anakList || res.anak_list || []);
      setKelasList(res.kelasList || res.kelas_list || res.kelasFilter || []);
      if (res.summary) {
        setStatusSummary(res.summary);
      }
    } catch (err) {
      setError(err.message || 'Gagal memuat daftar siswa kelas.');
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    fetchAnak(cari, filterKelas, filterStatus);
  }, [fetchAnak, filterKelas, filterStatus]);

  const handleSearch = (e) => {
    e.preventDefault();
    fetchAnak(cari, filterKelas, filterStatus);
  };

  const handleFilterKelasChange = (e) => {
    setFilterKelas(e.target.value);
  };

  const handleFilterStatusChange = (status) => {
    setFilterStatus(status);
  };

  const openProfileModal = async (id_anak) => {
    setLoadingProfile(true);
    setProfileModal({ loading: true });
    try {
      const res = await api.get(`/guru/anak/${id_anak}`);
      setProfileModal({
        anak: res.anak || res.data?.anak,
        ortu: res.ortu || res.data?.ortu,
        kelas: res.kelas || res.data?.kelas,
        guru_wali: res.guru_wali || res.wali_kelas || res.data?.guru_wali,
        guru_pendamping: res.guru_pendamping || res.data?.guru_pendamping || [],
      });
    } catch (err) {
      setProfileModal(null);
      setError(err.message || 'Gagal memuat profil lengkap anak didik.');
    } finally {
      setLoadingProfile(false);
    }
  };

  return (
    <Layout title="Kelas Saya">
      {/* HEADER */}
      <div className="page-header-card">
        <div>
          <h1 className="page-header-title">
            <i className="fas fa-users" />
            <span>Daftar Anak Didik di Kelas Saya</span>
          </h1>
          <p className="page-header-desc">
            Informasi lengkap data anak didik pada rombel/kelas yang Anda ampu (mode baca / read-only).
          </p>
        </div>
        <Link to="/guru/penilaian" className="btn-theme btn-theme-orange">
          <i className="fas fa-clipboard-check" />
          <span>Ke Menu Penilaian Anak</span>
        </Link>
      </div>

      {error && (
        <div className="alert alert-danger d-flex align-items-center justify-content-between">
          <span>
            <i className="fas fa-exclamation-circle me-2" />
            {error}
          </span>
          <button
            type="button"
            className="btn-close"
            onClick={() => setError('')}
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
          <i className="fas fa-check-circle text-success" /> Siswa Aktif ({statusSummary.aktif})
        </button>
        <button
          type="button"
          className={`btn-theme ${filterStatus === 'lulus' ? 'btn-theme-green' : 'btn-theme-outline'} btn-sm-action`}
          onClick={() => handleFilterStatusChange('lulus')}
        >
          <i className="fas fa-graduation-cap text-primary" /> Siswa Lulus ({statusSummary.lulus})
        </button>
        <button
          type="button"
          className={`btn-theme ${filterStatus === 'keluar' ? 'btn-theme-green' : 'btn-theme-outline'} btn-sm-action`}
          onClick={() => handleFilterStatusChange('keluar')}
        >
          <i className="fas fa-sign-out-alt text-muted" /> Pindah/Keluar ({statusSummary.keluar})
        </button>
      </div>

      {/* CARD TABEL */}
      <div className="theme-card">
        <div className="theme-card-header">
          <h3 className="theme-card-title">
            <i className="fas fa-child" />
            <span>Data Anak Didik ({anakList.length})</span>
          </h3>

          <form className="d-flex flex-wrap align-items-center gap-2" onSubmit={handleSearch}>
            <select
              className="form-select-theme"
              aria-label="Filter Kelas"
              value={filterKelas}
              onChange={handleFilterKelasChange}
              style={{ width: '180px' }}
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
              placeholder="Cari nama, NIK, NISN, ortu..."
              value={cari}
              onChange={(e) => setCari(e.target.value)}
              style={{ width: '230px' }}
            />
            <button type="submit" className="btn-theme btn-theme-green">
              <i className="fas fa-search" />
              <span>Cari</span>
            </button>
            {(cari || filterKelas || filterStatus) && (
              <button
                type="button"
                className="btn-theme btn-theme-outline"
                onClick={() => {
                  setCari('');
                  setFilterKelas('');
                  setFilterStatus('');
                  fetchAnak('', '', '');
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
            <p className="text-muted mb-0">Memuat data anak didik...</p>
          </div>
        ) : anakList.length === 0 ? (
          <div className="text-center py-5 text-muted">
            <i className="fas fa-child fa-3x mb-3 text-success opacity-50" />
            <h5>
              {cari || filterKelas || filterStatus
                ? 'Tidak ada data anak didik yang sesuai filter'
                : 'Belum ada data anak didik di kelas ini'}
            </h5>
          </div>
        ) : (
          <div className="theme-table-wrapper">
            <table className="theme-table">
              <thead>
                <tr>
                  <th style={{ width: '50px' }}>No</th>
                  <th style={{ width: '60px' }}>Foto</th>
                  <th>Nama Anak</th>
                  <th>Jenis Kelamin</th>
                  <th>NIK</th>
                  <th>NISN</th>
                  <th>TTL</th>
                  <th>Username</th>
                  <th>Kelas</th>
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
                          border: '2px solid #10b981',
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
                      <span className="badge-theme badge-dark-green">
                        {a.nama_kelas || 'Belum ada'}
                      </span>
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
                      <button
                        type="button"
                        className="btn-theme btn-theme-green btn-sm-action"
                        onClick={() => openProfileModal(a.id_anak)}
                        title="Lihat Profil Lengkap"
                      >
                        <i className="fas fa-eye me-1" /> Detail
                      </button>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </div>

      {/* PROFILE MODAL (READ-ONLY) */}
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
                        border: '3px solid #10b981',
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
                            <strong>Nama Lengkap:</strong> {profileModal.anak.nama_anak}
                          </div>
                          <div>
                            <strong>Nama Panggilan:</strong>{' '}
                            {profileModal.anak.nama_panggilan || '-'}
                          </div>
                          <div>
                            <strong>Jenis Kelamin:</strong>{' '}
                            {profileModal.anak.jenis_kelamin || '-'}
                          </div>
                          <div>
                            <strong>Tempat, Tgl Lahir:</strong>{' '}
                            {profileModal.anak.tempat_lahir || profileModal.anak.tanggal_lahir ? (
                              <span>
                                {profileModal.anak.tempat_lahir ? `${profileModal.anak.tempat_lahir}, ` : ''}
                                {profileModal.anak.tanggal_lahir || ''}
                              </span>
                            ) : (
                              '-'
                            )}
                          </div>
                          <div>
                            <strong>Username Akun:</strong>{' '}
                            <code>{profileModal.anak.username}</code>
                          </div>
                        </div>
                      </div>
                    </div>

                    {/* Card 2: Data Akademik & Status */}
                    <div className="col-md-6">
                      <div className="info-box-item h-100">
                        <div className="info-box-label">
                          <i className="fas fa-graduation-cap me-1" /> 2. Data Akademik
                        </div>
                        <div className="mt-2 small">
                          <div>
                            <strong>Kelas:</strong>{' '}
                            {profileModal.kelas?.nama_kelas || profileModal.anak.nama_kelas || '-'}
                          </div>
                          <div>
                            <strong>Status Siswa:</strong>{' '}
                            <span className="text-capitalize fw-bold">
                              {profileModal.anak.status || 'Aktif'}
                            </span>
                          </div>
                          <div>
                            <strong>NIK / No. Induk:</strong> {profileModal.anak.nomor_induk}
                          </div>
                          <div>
                            <strong>NISN:</strong> {profileModal.anak.nisn || '-'}
                          </div>
                        </div>
                      </div>
                    </div>

                    {/* Card 3: Orang Tua / Wali */}
                    <div className="col-md-6">
                      <div className="info-box-item h-100">
                        <div className="info-box-label">
                          <i className="fas fa-users me-1" /> 3. Data Orang Tua / Wali
                        </div>
                        <div className="mt-2 small">
                          <div>
                            <strong>Nama Orang Tua:</strong>{' '}
                            {profileModal.ortu?.nama_ortu || profileModal.anak.nama_ortu || '-'}
                          </div>
                          <div>
                            <strong>Nama Ayah:</strong>{' '}
                            {profileModal.ortu?.nama_ayah || '-'}
                          </div>
                          <div>
                            <strong>Nama Ibu:</strong>{' '}
                            {profileModal.ortu?.nama_ibu || '-'}
                          </div>
                          <div>
                            <strong>No. HP / WhatsApp:</strong>{' '}
                            {profileModal.ortu?.no_hp || profileModal.anak.no_hp_ortu || '-'}
                          </div>
                        </div>
                      </div>
                    </div>

                    {/* Card 4: Wali Kelas & Pendamping */}
                    <div className="col-md-6">
                      <div className="info-box-item h-100">
                        <div className="info-box-label">
                          <i className="fas fa-chalkboard-teacher me-1" /> 4. Guru & Wali Kelas
                        </div>
                        <div className="mt-2 small">
                          <div>
                            <strong>Wali Kelas:</strong>{' '}
                            {profileModal.guru_wali?.nama || '-'}
                          </div>
                          <div>
                            <strong>Guru Pendamping:</strong>{' '}
                            {profileModal.guru_pendamping && profileModal.guru_pendamping.length > 0
                              ? profileModal.guru_pendamping.map((gp) => gp.nama).join(', ')
                              : '-'}
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                </>
              )}
            </div>

            <div className="theme-modal-footer">
              <button
                type="button"
                className="btn-theme btn-theme-outline"
                onClick={() => setProfileModal(null)}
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
