import React, { useEffect, useState, useCallback } from 'react';
import Layout from '../../components/Layout';
import api from '../../services/api';

export default function AdminKelas() {
  const [kelasList, setKelasList] = useState([]);
  const [guruList, setGuruList] = useState([]);
  const [cari, setCari] = useState('');
  const [loading, setLoading] = useState(true);
  const [message, setMessage] = useState({ type: '', text: '' });

  const [modalMode, setModalMode] = useState(null); // 'add' | 'edit'
  const [saving, setSaving] = useState(false);
  const [formData, setFormData] = useState({
    id_kelas: '',
    nama_kelas: '',
    id_wali_kelas: '',
    guru_pendamping: [], // id_guru array for additional teachers
  });

  const fetchKelas = useCallback(async (searchQuery = '') => {
    setLoading(true);
    try {
      const res = await api.get('/admin/kelas', { cari: searchQuery });
      setKelasList(
        res.kelas_list || res.kelas || (Array.isArray(res.data) ? res.data : [])
      );
      if (res.guru_list || res.guruList) {
        setGuruList(res.guru_list || res.guruList);
      }
    } catch (err) {
      setMessage({ type: 'error', text: err.message || 'Gagal memuat data kelas.' });
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    fetchKelas('');
  }, [fetchKelas]);

  const handleSearch = (e) => {
    e.preventDefault();
    fetchKelas(cari);
  };

  const openAddModal = () => {
    setMessage({ type: '', text: '' });
    const defaultWali = guruList[0]?.id_guru ? Number(guruList[0].id_guru) : '';
    setFormData({
      id_kelas: '',
      nama_kelas: '',
      id_wali_kelas: defaultWali,
      guru_pendamping: [],
    });
    setModalMode('add');
  };

  const openEditModal = async (k) => {
    setMessage({ type: '', text: '' });
    const waliId = k.id_wali_kelas ? Number(k.id_wali_kelas) : '';
    const initialPendamping = Array.isArray(k.guru_lainnya)
      ? k.guru_lainnya.map((g) => Number(g.id_guru))
      : [];

    setFormData({
      id_kelas: k.id_kelas,
      nama_kelas: k.nama_kelas || '',
      id_wali_kelas: waliId,
      guru_pendamping: initialPendamping,
    });
    setModalMode('edit');

    try {
      const res = await api.get(`/admin/kelas/${k.id_kelas}`);
      const selected =
        res.selected_guru || res.selectedGuru || res.guru_ids || [];
      if (selected.length > 0) {
        const pendampingOnly = selected
          .map(Number)
          .filter((id) => id !== waliId);
        setFormData((prev) => ({
          ...prev,
          guru_pendamping: pendampingOnly,
        }));
      }
    } catch {
      // Ignore error
    }
  };

  const togglePendampingSelection = (id_guru) => {
    const numId = Number(id_guru);
    setFormData((prev) => {
      const exists = prev.guru_pendamping.includes(numId);
      const next = exists
        ? prev.guru_pendamping.filter((id) => id !== numId)
        : [...prev.guru_pendamping, numId];
      return { ...prev, guru_pendamping: next };
    });
  };

  const handleSave = async (e) => {
    e.preventDefault();
    setSaving(true);
    setMessage({ type: '', text: '' });

    const waliId = Number(formData.id_wali_kelas);
    const mergedGuruIds = Array.from(
      new Set([waliId, ...formData.guru_pendamping.map(Number)])
    ).filter((id) => id > 0);

    const payload = {
      id_kelas: formData.id_kelas,
      nama_kelas: formData.nama_kelas,
      wali_kelas: waliId,
      id_wali_kelas: waliId,
      guru: mergedGuruIds,
      guru_ids: mergedGuruIds,
    };

    try {
      if (modalMode === 'add') {
        const res = await api.post('/admin/kelas', payload);
        setMessage({
          type: 'success',
          text: res.message || 'Kelas berhasil ditambahkan.',
        });
      } else {
        const res = await api.put(`/admin/kelas/${formData.id_kelas}`, payload);
        setMessage({
          type: 'success',
          text: res.message || 'Data kelas berhasil diperbarui.',
        });
      }
      setModalMode(null);
      fetchKelas(cari);
    } catch (err) {
      setMessage({
        type: 'error',
        text: err.message || 'Gagal menyimpan data kelas.',
      });
    } finally {
      setSaving(false);
    }
  };

  const handleDelete = async (k) => {
    if (!window.confirm(`Hapus kelas "${k.nama_kelas}"? Siswa di kelas ini akan dialihkan menjadi tanpa kelas.`)) return;
    setMessage({ type: '', text: '' });
    try {
      const res = await api.delete(`/admin/kelas/${k.id_kelas}`);
      setMessage({
        type: 'success',
        text: res.message || 'Kelas berhasil dihapus.',
      });
      fetchKelas(cari);
    } catch (err) {
      setMessage({
        type: 'error',
        text: err.message || 'Gagal menghapus kelas.',
      });
    }
  };

  // Guru selain yang dipilih menjadi wali kelas untuk opsi guru pendamping opsional
  const guruPendampingOptions = guruList.filter(
    (g) => Number(g.id_guru) !== Number(formData.id_wali_kelas)
  );

  return (
    <Layout title="Data Kelas">
      <div className="page-header-card">
        <div>
          <h1 className="page-header-title">
            <i className="fas fa-school" />
            <span>Manajemen Data Kelas</span>
          </h1>
          <p className="page-header-desc">
            Kelola rombongan belajar, penunjukan wali kelas, dan guru pendamping (opsional)
          </p>
        </div>
        <button
          type="button"
          className="btn-theme btn-theme-orange"
          onClick={openAddModal}
        >
          <i className="fas fa-plus" />
          <span>Tambah Kelas</span>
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
            <span>Daftar Kelas ({kelasList.length})</span>
          </h3>

          <form className="d-flex gap-2" onSubmit={handleSearch}>
            <input
              type="text"
              className="form-control-theme"
              placeholder="Cari nama kelas atau wali..."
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
                  fetchKelas('');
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
            <p className="text-muted mb-0">Memuat data kelas...</p>
          </div>
        ) : kelasList.length === 0 ? (
          <div className="text-center py-5 text-muted">
            <i className="fas fa-school fa-3x mb-3 text-success opacity-50" />
            <h5>Belum ada data kelas</h5>
            <p className="mb-0">Silakan tambahkan data kelas baru melalui tombol di atas.</p>
          </div>
        ) : (
          <div className="theme-table-wrapper">
            <table className="theme-table">
              <thead>
                <tr>
                  <th style={{ width: '60px' }}>No</th>
                  <th>Nama Kelas</th>
                  <th>Wali Kelas</th>
                  <th>Guru Pendamping Lainnya (Opsional)</th>
                  <th className="text-center" style={{ width: '130px' }}>Jumlah Siswa</th>
                  <th className="text-center" style={{ width: '180px' }}>Aksi</th>
                </tr>
              </thead>
              <tbody>
                {kelasList.map((k, idx) => (
                  <tr key={k.id_kelas}>
                    <td>{idx + 1}</td>
                    <td>
                      <span className="badge-theme badge-dark-green fs-6">
                        {k.nama_kelas}
                      </span>
                    </td>
                    <td>
                      <div className="fw-bold" style={{ color: '#065f46' }}>
                        <i className="fas fa-user-tie me-1 text-success" />
                        {k.nama_wali_kelas || k.nama_wali || '-'}
                      </div>
                    </td>
                    <td>
                      {Array.isArray(k.guru_lainnya) &&
                      k.guru_lainnya.length > 0 ? (
                        <div className="d-flex flex-wrap gap-1">
                          {k.guru_lainnya.map((gl, i) => (
                            <span
                              key={gl.id_guru || i}
                              className="badge-theme badge-orange"
                            >
                              <i className="fas fa-chalkboard-teacher me-1" />
                              {gl.nama}
                            </span>
                          ))}
                        </div>
                      ) : (
                        <span className="text-muted fst-italic">
                          Tidak ada (Hanya Wali Kelas)
                        </span>
                      )}
                    </td>
                    <td className="text-center">
                      <span className="badge-theme badge-green">
                        <i className="fas fa-users me-1" />
                        {k.jumlah_anak ?? 0} Anak
                      </span>
                    </td>
                    <td className="text-center">
                      <div className="d-inline-flex gap-1">
                        <button
                          type="button"
                          className="btn-theme btn-theme-orange btn-sm-action"
                          onClick={() => openEditModal(k)}
                          title="Edit Kelas"
                        >
                          <i className="fas fa-edit" /> Edit
                        </button>
                        <button
                          type="button"
                          className="btn-theme btn-theme-danger btn-sm-action"
                          onClick={() => handleDelete(k)}
                          title="Hapus Kelas"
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
                <i className="fas fa-school" />
                <span>
                  {modalMode === 'add' ? 'Tambah Kelas Baru' : 'Edit Data Kelas'}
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
                <div className="mb-3">
                  <label className="form-label-theme">Nama Kelas *</label>
                  <input
                    type="text"
                    className="form-control-theme"
                    placeholder="Contoh: Kelas A1 / Raudhah"
                    value={formData.nama_kelas}
                    onChange={(e) =>
                      setFormData({ ...formData, nama_kelas: e.target.value })
                    }
                    required
                  />
                </div>

                <div className="mb-3">
                  <label className="form-label-theme">Wali Kelas *</label>
                  <select
                    className="form-select-theme"
                    value={formData.id_wali_kelas}
                    onChange={(e) => {
                      const val = Number(e.target.value);
                      setFormData((prev) => ({
                        ...prev,
                        id_wali_kelas: val,
                        // Jika wali kelas terpilih sebelumnya ada di pendamping, keluarkan
                        guru_pendamping: prev.guru_pendamping.filter(
                          (id) => id !== val
                        ),
                      }));
                    }}
                    required
                  >
                    <option value="">-- Pilih Wali Kelas --</option>
                    {guruList.map((g) => (
                      <option key={g.id_guru} value={g.id_guru}>
                        {g.nama}
                      </option>
                    ))}
                  </select>
                </div>

                <div className="mb-2">
                  <div className="d-flex justify-content-between align-items-center mb-1">
                    <label className="form-label-theme mb-0">
                      Guru Pendamping Lainnya <span className="badge-theme badge-orange ms-1">Opsional</span>
                    </label>
                  </div>
                  <p className="small text-muted mb-2">
                    Centang guru pendamping jika kelas ini memiliki guru tambahan. Jika hanya 1 guru (sebagai wali kelas saja), bagian ini boleh dibiarkan kosong.
                  </p>

                  {guruPendampingOptions.length === 0 ? (
                    <div className="p-3 rounded-3 bg-light text-muted small fst-italic">
                      Tidak ada guru lain yang tersedia untuk dipilih sebagai pendamping.
                    </div>
                  ) : (
                    <div
                      className="p-3 rounded-3"
                      style={{
                        background: '#ecfdf5',
                        border: '1px solid #d1fae5',
                        maxHeight: '200px',
                        overflowY: 'auto',
                      }}
                    >
                      <div className="row g-2">
                        {guruPendampingOptions.map((g) => {
                          const checked = formData.guru_pendamping.includes(
                            Number(g.id_guru)
                          );
                          return (
                            <div className="col-md-6" key={g.id_guru}>
                              <label className="d-flex align-items-center gap-2 p-2 rounded bg-white border cursor-pointer">
                                <input
                                  type="checkbox"
                                  checked={checked}
                                  onChange={() =>
                                    togglePendampingSelection(g.id_guru)
                                  }
                                />
                                <span className="small fw-semibold">
                                  {g.nama}
                                </span>
                              </label>
                            </div>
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
                  <span>{saving ? 'Menyimpan...' : 'Simpan Kelas'}</span>
                </button>
              </div>
            </form>
          </div>
        </div>
      )}
    </Layout>
  );
}
