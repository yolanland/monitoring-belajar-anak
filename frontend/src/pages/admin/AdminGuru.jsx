import React, { useEffect, useState, useCallback } from 'react';
import Layout from '../../components/Layout';
import api, { getFotoUrl } from '../../services/api';

export default function AdminGuru() {
  const [gurus, setGurus] = useState([]);
  const [cari, setCari] = useState('');
  const [loading, setLoading] = useState(true);
  const [message, setMessage] = useState({ type: '', text: '' });

  const [modalMode, setModalMode] = useState(null); // 'add' | 'edit'
  const [saving, setSaving] = useState(false);
  const [formData, setFormData] = useState({
    id_guru: '',
    nama: '',
    username: '',
    nik: '',
    tempat_lahir: '',
    tanggal_lahir: '',
    jenis_kelamin: 'Laki-laki',
    no_hp: '',
    password: '',
    new_password: '',
    confirm_password: '',
    foto_lama: '',
    foto: null,
  });

  const [profileModal, setProfileModal] = useState(null);
  const [loadingProfile, setLoadingProfile] = useState(false);

  const fetchGurus = useCallback(async (searchQuery = '') => {
    setLoading(true);
    try {
      const res = await api.get('/admin/guru', { cari: searchQuery });
      const list = res.gurus || (Array.isArray(res.data) ? res.data : []);
      setGurus(list);
    } catch (err) {
      setMessage({ type: 'error', text: err.message || 'Gagal memuat data guru.' });
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    fetchGurus('');
  }, [fetchGurus]);

  const handleSearch = (e) => {
    e.preventDefault();
    fetchGurus(cari);
  };

  const openAddModal = () => {
    setMessage({ type: '', text: '' });
    setFormData({
      id_guru: '',
      nama: '',
      username: '',
      nik: '',
      tempat_lahir: '',
      tanggal_lahir: '',
      jenis_kelamin: 'Laki-laki',
      no_hp: '',
      password: '',
      new_password: '',
      confirm_password: '',
      foto_lama: '',
      foto: null,
    });
    setModalMode('add');
  };

  const openEditModal = (g) => {
    setMessage({ type: '', text: '' });
    setFormData({
      id_guru: g.id_guru,
      nama: g.nama || '',
      username: g.username || '',
      nik: g.nik || '',
      tempat_lahir: g.tempat_lahir || '',
      tanggal_lahir: g.tanggal_lahir || '',
      jenis_kelamin: g.jenis_kelamin || 'Laki-laki',
      no_hp: g.no_hp || '',
      password: '',
      new_password: '',
      confirm_password: '',
      foto_lama: g.foto || '',
      foto: null,
    });
    setModalMode('edit');
  };

  const openProfileModal = async (id_guru) => {
    setLoadingProfile(true);
    setProfileModal({ loading: true });
    try {
      const res = await api.get(`/admin/guru/${id_guru}`);
      setProfileModal({
        guru: res.guru || res.data?.guru,
        kelas_diajar: res.kelas_diajar || res.data?.kelas_diajar || [],
        jumlah_kelas: res.jumlah_kelas ?? res.data?.jumlah_kelas ?? 0,
        kelas_diajar_text:
          res.kelas_diajar_text || res.data?.kelas_diajar_text || 'Belum ada kelas',
      });
    } catch (err) {
      setProfileModal(null);
      setMessage({ type: 'error', text: err.message || 'Gagal memuat profil guru.' });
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
      fd.append('nama', formData.nama);
      fd.append('username', formData.username);
      fd.append('nik', formData.nik);
      fd.append('tempat_lahir', formData.tempat_lahir);
      fd.append('tanggal_lahir', formData.tanggal_lahir);
      fd.append('jenis_kelamin', formData.jenis_kelamin);
      fd.append('no_hp', formData.no_hp);

      if (modalMode === 'add') {
        fd.append('password', formData.password);
      } else {
        fd.append('id_guru', formData.id_guru);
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
        const res = await api.post('/admin/guru', fd);
        setMessage({ type: 'success', text: res.message || 'Guru berhasil ditambahkan.' });
      } else {
        const res = await api.post(`/admin/guru/${formData.id_guru}`, fd);
        setMessage({ type: 'success', text: res.message || 'Data guru berhasil diperbarui.' });
      }

      setModalMode(null);
      fetchGurus(cari);
    } catch (err) {
      setMessage({ type: 'error', text: err.message || 'Gagal menyimpan data guru.' });
    } finally {
      setSaving(false);
    }
  };

  const handleDelete = async (g) => {
    if (!window.confirm(`Hapus data guru "${g.nama}"?`)) return;
    setMessage({ type: '', text: '' });
    try {
      const res = await api.delete(`/admin/guru/${g.id_guru}`);
      setMessage({ type: 'success', text: res.message || 'Guru berhasil dihapus.' });
      fetchGurus(cari);
    } catch (err) {
      setMessage({ type: 'error', text: err.message || 'Gagal menghapus guru.' });
    }
  };

  return (
    <Layout title="Data Guru">
      <div className="page-header-card">
        <div>
          <h1 className="page-header-title">
            <i className="fas fa-chalkboard-teacher" />
            <span>Manajemen Data Guru</span>
          </h1>
          <p className="page-header-desc">
            Kelola akun pengajar, data kontak WhatsApp, foto profil, dan penugasan kelas guru
          </p>
        </div>
        <button
          type="button"
          className="btn-theme btn-theme-orange"
          onClick={openAddModal}
        >
          <i className="fas fa-plus" />
          <span>Tambah Guru</span>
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

      <div className="theme-card">
        <div className="theme-card-header">
          <h3 className="theme-card-title">
            <i className="fas fa-list" />
            <span>Daftar Guru ({gurus.length})</span>
          </h3>

          <form className="d-flex gap-2" onSubmit={handleSearch}>
            <input
              type="text"
              className="form-control-theme"
              placeholder="Cari nama, username, atau no HP..."
              value={cari}
              onChange={(e) => setCari(e.target.value)}
              style={{ minWidth: '240px' }}
            />
            <button type="submit" className="btn-theme btn-theme-green">
              <i className="fas fa-search" />
              <span>Cari</span>
            </button>
            {cari && (
              <button
                type="button"
                className="btn-theme btn-theme-outline"
                onClick={() => {
                  setCari('');
                  fetchGurus('');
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
            <p className="text-muted mb-0">Memuat data guru...</p>
          </div>
        ) : gurus.length === 0 ? (
          <div className="text-center py-5 text-muted">
            <i className="fas fa-user-slash fa-3x mb-3 text-success opacity-50" />
            <h5>Belum ada data guru</h5>
            <p className="mb-0">Silakan tambahkan data guru baru melalui tombol di atas.</p>
          </div>
        ) : (
          <div className="theme-table-wrapper">
            <table className="theme-table">
              <thead>
                <tr>
                  <th style={{ width: '50px' }}>No</th>
                  <th style={{ width: '70px' }}>Foto</th>
                  <th>Nama Guru</th>
                  <th>NIK</th>
                  <th>Username</th>
                  <th>Jenis Kelamin</th>
                  <th>TTL</th>
                  <th>No. HP / WhatsApp</th>
                  <th>Kelas yang Diampu</th>
                  <th className="text-center" style={{ width: '200px' }}>Aksi</th>
                </tr>
              </thead>
              <tbody>
                {gurus.map((g, idx) => (
                  <tr key={g.id_guru}>
                    <td>{idx + 1}</td>
                    <td>
                      <img
                        src={g.foto_url || getFotoUrl(g.foto, 'guru')}
                        alt={g.nama}
                        style={{
                          width: '42px',
                          height: '42px',
                          borderRadius: '50%',
                          objectFit: 'cover',
                          border: '2px solid #10b981',
                        }}
                      />
                    </td>
                    <td className="fw-bold" style={{ color: '#065f46' }}>
                      {g.nama}
                    </td>
                    <td>{g.nik || <span className="text-muted fst-italic">-</span>}</td>
                    <td>
                      <span className="badge-theme badge-green">
                        {g.username}
                      </span>
                    </td>
                    <td>
                      <span
                        className={`badge-theme ${
                          String(g.jenis_kelamin).toLowerCase().includes('perempuan')
                            ? 'badge-orange'
                            : 'badge-green'
                        }`}
                      >
                        {g.jenis_kelamin || '-'}
                      </span>
                    </td>
                    <td>
                      {g.tempat_lahir || g.tanggal_lahir ? (
                        <small>
                          {g.tempat_lahir ? `${g.tempat_lahir}, ` : ''}
                          {g.tanggal_lahir || ''}
                        </small>
                      ) : (
                        <span className="text-muted fst-italic">-</span>
                      )}
                    </td>
                    <td>
                      {g.no_hp ? (
                        <span>
                          <i className="fab fa-whatsapp text-success me-1" />
                          {g.no_hp}
                        </span>
                      ) : (
                        <span className="text-muted fst-italic">-</span>
                      )}
                    </td>
                    <td>
                      {Array.isArray(g.kelas_list) && g.kelas_list.length > 0 ? (
                        <div className="d-flex flex-wrap gap-1">
                          {g.kelas_list.map((k) => (
                            <span
                              key={k.id_kelas}
                              className={`badge-theme ${
                                Number(k.is_wali) === 1
                                  ? 'badge-dark-green'
                                  : 'badge-orange'
                              }`}
                            >
                              <i
                                className={`fas ${
                                  Number(k.is_wali) === 1
                                    ? 'fa-user-tie'
                                    : 'fa-chalkboard-teacher'
                                } me-1`}
                              />
                              {k.nama_kelas}
                              <small className="ms-1 opacity-75">
                                ({Number(k.is_wali) === 1 ? 'Wali' : 'Pendamping'})
                              </small>
                            </span>
                          ))}
                        </div>
                      ) : (
                        <span className="text-muted fst-italic">
                          Belum ada kelas
                        </span>
                      )}
                    </td>
                    <td className="text-center">
                      <div className="d-inline-flex gap-1">
                        <button
                          type="button"
                          className="btn-theme btn-theme-green btn-sm-action"
                          onClick={() => openProfileModal(g.id_guru)}
                          title="Lihat Profil"
                        >
                          <i className="fas fa-eye" /> Profil
                        </button>
                        <button
                          type="button"
                          className="btn-theme btn-theme-orange btn-sm-action"
                          onClick={() => openEditModal(g)}
                          title="Edit Guru"
                        >
                          <i className="fas fa-edit" /> Edit
                        </button>
                        <button
                          type="button"
                          className="btn-theme btn-theme-danger btn-sm-action"
                          onClick={() => handleDelete(g)}
                          title="Hapus Guru"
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
                <i className="fas fa-chalkboard-teacher" />
                <span>
                  {modalMode === 'add' ? 'Tambah Guru Baru' : 'Edit Data Guru'}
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
                    <label className="form-label-theme">Nama Lengkap *</label>
                    <input
                      type="text"
                      className="form-control-theme"
                      placeholder="Masukkan nama lengkap guru"
                      value={formData.nama}
                      onChange={(e) =>
                        setFormData({ ...formData, nama: e.target.value })
                      }
                      required
                    />
                  </div>
                  <div className="col-md-6">
                    <label className="form-label-theme">NIK (Nomor Induk Kependudukan)</label>
                    <input
                      type="text"
                      className="form-control-theme"
                      placeholder="Contoh: 3201..."
                      value={formData.nik}
                      onChange={(e) =>
                        setFormData({ ...formData, nik: e.target.value })
                      }
                    />
                  </div>
                  <div className="col-md-4">
                    <label className="form-label-theme">Jenis Kelamin</label>
                    <select
                      className="form-select-theme"
                      value={formData.jenis_kelamin}
                      onChange={(e) =>
                        setFormData({ ...formData, jenis_kelamin: e.target.value })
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
                        setFormData({ ...formData, tempat_lahir: e.target.value })
                      }
                    />
                  </div>
                  <div className="col-md-4">
                    <label className="form-label-theme">Tanggal Lahir</label>
                    <input
                      type="date"
                      className="form-control-theme"
                      value={formData.tanggal_lahir}
                      onChange={(e) =>
                        setFormData({ ...formData, tanggal_lahir: e.target.value })
                      }
                    />
                  </div>
                  <div className="col-md-6">
                    <label className="form-label-theme">Username *</label>
                    <input
                      type="text"
                      className="form-control-theme"
                      placeholder="Username untuk login"
                      value={formData.username}
                      onChange={(e) =>
                        setFormData({ ...formData, username: e.target.value })
                      }
                      required
                    />
                  </div>
                  <div className="col-md-6">
                    <label className="form-label-theme">No. HP / WhatsApp</label>
                    <input
                      type="text"
                      className="form-control-theme"
                      placeholder="Contoh: 08123456789"
                      value={formData.no_hp}
                      onChange={(e) =>
                        setFormData({ ...formData, no_hp: e.target.value })
                      }
                    />
                  </div>

                  {modalMode === 'add' ? (
                    <div className="col-md-12">
                      <label className="form-label-theme">Password *</label>
                      <input
                        type="password"
                        className="form-control-theme"
                        placeholder="Minimal 6 karakter"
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
                          placeholder="Kosongkan jika tidak diubah"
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
                      Foto Profil (JPG/PNG, Maks 2MB)
                    </label>
                    <input
                      type="file"
                      accept=".jpg,.jpeg,.png,.gif"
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

      {/* PROFILE MODAL */}
      {profileModal && (
        <div
          className="theme-modal-backdrop"
          onClick={() => setProfileModal(null)}
        >
          <div className="theme-modal" onClick={(e) => e.stopPropagation()}>
            <div className="theme-modal-header">
              <h4>
                <i className="fas fa-id-badge" />
                <span>Profil Lengkap Guru</span>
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
              {loadingProfile || !profileModal.guru ? (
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
                        profileModal.guru.foto_url ||
                        getFotoUrl(profileModal.guru.foto, 'guru')
                      }
                      alt={profileModal.guru.nama}
                      style={{
                        width: '76px',
                        height: '76px',
                        borderRadius: '50%',
                        objectFit: 'cover',
                        border: '3px solid #f97316',
                      }}
                    />
                    <div>
                      <h4 className="mb-1 fw-bold" style={{ color: '#065f46' }}>
                        {profileModal.guru.nama}
                      </h4>
                      <span className="badge-theme badge-green">
                        {profileModal.guru.username}
                      </span>
                    </div>
                  </div>

                  <div className="info-grid-cards">
                    <div className="info-box-item">
                      <div className="info-box-label">Username</div>
                      <div className="info-box-value">
                        {profileModal.guru.username}
                      </div>
                    </div>
                    <div className="info-box-item">
                      <div className="info-box-label">NIK</div>
                      <div className="info-box-value">
                        {profileModal.guru.nik || <span className="text-muted fst-italic">-</span>}
                      </div>
                    </div>
                    <div className="info-box-item">
                      <div className="info-box-label">Jenis Kelamin</div>
                      <div className="info-box-value">
                        {profileModal.guru.jenis_kelamin || <span className="text-muted fst-italic">-</span>}
                      </div>
                    </div>
                    <div className="info-box-item">
                      <div className="info-box-label">Tempat, Tanggal Lahir</div>
                      <div className="info-box-value">
                        {profileModal.guru.tempat_lahir || profileModal.guru.tanggal_lahir ? (
                          <span>
                            {profileModal.guru.tempat_lahir ? `${profileModal.guru.tempat_lahir}, ` : ''}
                            {profileModal.guru.tanggal_lahir || ''}
                          </span>
                        ) : (
                          <span className="text-muted fst-italic">-</span>
                        )}
                      </div>
                    </div>
                    <div className="info-box-item">
                      <div className="info-box-label">No. HP / WhatsApp</div>
                      <div className="info-box-value">
                        {profileModal.guru.no_hp ? (
                          <span>
                            <i className="fab fa-whatsapp text-success me-1" />
                            {profileModal.guru.no_hp}
                          </span>
                        ) : (
                          <span className="text-muted fst-italic">-</span>
                        )}
                      </div>
                    </div>
                    <div className="info-box-item orange">
                      <div className="info-box-label">Jumlah Kelas Diajar</div>
                      <div className="info-box-value">
                        {profileModal.jumlah_kelas} Kelas
                      </div>
                    </div>
                    <div className="info-box-item orange">
                      <div className="info-box-label">Daftar Kelas Diajar</div>
                      <div className="info-box-value">
                        {profileModal.kelas_diajar_text}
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
    </Layout>
  );
}
