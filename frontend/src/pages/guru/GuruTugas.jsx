import React, { useEffect, useState, useCallback } from 'react';
import Layout from '../../components/Layout';
import api from '../../services/api';
import { formatWaktuId } from '../../components/ModulHelpers';
import { sweetConfirm } from '../../utils/sweetAlert';

function isUrgentDeadline(deadlineStr, status) {
  if (!deadlineStr || status === 'selesai') return false;
  const now = new Date();
  const dl = new Date(deadlineStr);
  const diffHours = (dl - now) / (1000 * 60 * 60);
  return diffHours >= 0 && diffHours <= 48;
}

export default function GuruTugas() {
  const [tugasList, setTugasList] = useState([]);
  const [kelasList, setKelasList] = useState([]);
  const [berlangsung, setBerlangsung] = useState(0);
  const [loading, setLoading] = useState(true);
  const [message, setMessage] = useState({ type: '', text: '' });

  const [modalMode, setModalMode] = useState(null); // 'add' | 'edit'
  const [saving, setSaving] = useState(false);
  const [formData, setFormData] = useState({
    id_tugas: '',
    judul: '',
    deskripsi: '',
    id_kelas: '',
    deadline: '',
  });

  const fetchTugas = useCallback(async () => {
    setLoading(true);
    try {
      const res = await api.get('/guru/tugas');
      setTugasList(res.tugasList || res.tugas_list || []);
      setKelasList(res.kelasList || res.kelas_list || []);
      setBerlangsung(res.berlangsung ?? 0);
    } catch (err) {
      setMessage({ type: 'error', text: err.message || 'Gagal memuat tugas.' });
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    fetchTugas();
  }, [fetchTugas]);

  const getTomorrowDefault = () => {
    const d = new Date(Date.now() + 24 * 60 * 60 * 1000);
    const pad = (n) => String(n).padStart(2, '0');
    return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
  };

  const openAddModal = () => {
    setMessage({ type: '', text: '' });
    setFormData({
      id_tugas: '',
      judul: '',
      deskripsi: '',
      id_kelas: kelasList[0]?.id_kelas || '',
      deadline: getTomorrowDefault(),
    });
    setModalMode('add');
  };

  const openEditModal = (t) => {
    setMessage({ type: '', text: '' });
    const formattedDl = t.deadline
      ? t.deadline.replace(' ', 'T').slice(0, 16)
      : getTomorrowDefault();
    setFormData({
      id_tugas: t.id_tugas,
      judul: t.judul || '',
      deskripsi: t.deskripsi || '',
      id_kelas: t.id_kelas || '',
      deadline: formattedDl,
    });
    setModalMode('edit');
  };

  const handleSave = async (e) => {
    e.preventDefault();
    setSaving(true);
    setMessage({ type: '', text: '' });
    try {
      if (modalMode === 'add') {
        const res = await api.post('/guru/tugas', formData);
        setMessage({
          type: 'success',
          text: res.message || 'Tugas berhasil ditambahkan.',
        });
      } else {
        const res = await api.put(`/guru/tugas/${formData.id_tugas}`, formData);
        setMessage({
          type: 'success',
          text: res.message || 'Tugas berhasil diperbarui.',
        });
      }
      setModalMode(null);
      fetchTugas();
    } catch (err) {
      setMessage({
        type: 'error',
        text: err.message || 'Gagal menyimpan tugas.',
      });
    } finally {
      setSaving(false);
    }
  };

  const handleDelete = async (t) => {
    const ok = await sweetConfirm({
      title: 'Hapus Tugas Anak?',
      text: `Apakah Anda yakin ingin menghapus tugas "${t.judul}"?`,
      icon: 'danger',
      confirmText: 'Ya, Hapus',
    });
    if (!ok) return;
    setMessage({ type: '', text: '' });
    try {
      const res = await api.delete(`/guru/tugas/${t.id_tugas}`);
      setMessage({
        type: 'success',
        text: res.message || 'Tugas berhasil dihapus.',
      });
      fetchTugas();
    } catch (err) {
      setMessage({
        type: 'error',
        text: err.message || 'Gagal menghapus tugas.',
      });
    }
  };

  return (
    <Layout title="Tugas Anak">
      <div className="page-header-card">
        <div>
          <h1 className="page-header-title">
            <i className="fas fa-tasks" />
            <span>Manajemen Tugas Anak Didik</span>
          </h1>
          <p className="page-header-desc">
            Total {tugasList.length} tugas ({berlangsung} sedang berlangsung)
          </p>
        </div>
        <button
          type="button"
          className="btn-theme btn-theme-orange"
          onClick={openAddModal}
        >
          <i className="fas fa-plus" />
          <span>Tambah Tugas Baru</span>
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
            <i className="fas fa-clipboard-list" />
            <span>Daftar Tugas Kelas ({tugasList.length})</span>
          </h3>
        </div>

        {loading ? (
          <div className="text-center py-5">
            <div className="spinner-border text-success mb-2" />
            <p className="text-muted mb-0">Memuat daftar tugas...</p>
          </div>
        ) : tugasList.length === 0 ? (
          <div className="text-center py-5 text-muted">
            <i className="fas fa-tasks fa-3x mb-3 text-success opacity-50" />
            <h5>Belum ada tugas untuk kelas Anda</h5>
          </div>
        ) : (
          <div className="theme-table-wrapper">
            <table className="theme-table">
              <thead>
                <tr>
                  <th>No</th>
                  <th>Judul Tugas</th>
                  <th>Kelas</th>
                  <th>Deskripsi</th>
                  <th>Batas Waktu (Deadline)</th>
                  <th>Status</th>
                  <th className="text-center">Aksi</th>
                </tr>
              </thead>
              <tbody>
                {tugasList.map((t, idx) => {
                  const urgent = isUrgentDeadline(t.deadline, t.status);
                  return (
                    <tr key={t.id_tugas}>
                      <td>{idx + 1}</td>
                      <td className="fw-bold" style={{ color: '#065f46' }}>
                        {t.judul}
                      </td>
                      <td>
                        <span className="badge-theme badge-dark-green">
                          {t.nama_kelas}
                        </span>
                      </td>
                      <td style={{ maxWidth: '280px' }}>
                        {t.deskripsi || '-'}
                      </td>
                      <td>
                        <div className="fw-semibold">{formatWaktuId(t.deadline)}</div>
                        {urgent && (
                          <span className="badge-theme badge-orange mt-1">
                            <i className="fas fa-clock" /> Segera Berakhir (≤ 2
                            Hari)
                          </span>
                        )}
                      </td>
                      <td>
                        <span
                          className={`badge-theme ${
                            t.status === 'selesai'
                              ? 'badge-green'
                              : 'badge-orange'
                          }`}
                        >
                          {t.status === 'selesai' ? 'Selesai' : 'Sedang Berlangsung'}
                        </span>
                      </td>
                      <td className="text-center">
                        <div className="d-inline-flex gap-1">
                          <button
                            type="button"
                            className="btn-theme btn-theme-orange btn-sm-action"
                            onClick={() => openEditModal(t)}
                          >
                            <i className="fas fa-edit" /> Edit
                          </button>
                          <button
                            type="button"
                            className="btn-theme btn-theme-danger btn-sm-action"
                            onClick={() => handleDelete(t)}
                          >
                            <i className="fas fa-trash" />
                          </button>
                        </div>
                      </td>
                    </tr>
                  );
                })}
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
                <i className="fas fa-tasks" />
                <span>
                  {modalMode === 'add' ? 'Tambah Tugas Anak' : 'Edit Tugas Anak'}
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
                  <label className="form-label-theme">Judul Tugas *</label>
                  <input
                    type="text"
                    className="form-control-theme"
                    value={formData.judul}
                    onChange={(e) =>
                      setFormData({ ...formData, judul: e.target.value })
                    }
                    required
                  />
                </div>

                <div className="row g-3 mb-3">
                  <div className="col-md-6">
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

                  <div className="col-md-6">
                    <label className="form-label-theme">Deadline *</label>
                    <input
                      type="datetime-local"
                      className="form-control-theme"
                      value={formData.deadline}
                      onChange={(e) =>
                        setFormData({ ...formData, deadline: e.target.value })
                      }
                      required
                    />
                  </div>
                </div>

                <div className="mb-2">
                  <label className="form-label-theme">Deskripsi Tugas</label>
                  <textarea
                    rows="4"
                    className="form-control-theme"
                    placeholder="Tuliskan instruksi atau catatan tugas untuk orang tua dan anak..."
                    value={formData.deskripsi}
                    onChange={(e) =>
                      setFormData({ ...formData, deskripsi: e.target.value })
                    }
                  />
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
                  <span>{saving ? 'Menyimpan...' : 'Simpan Tugas'}</span>
                </button>
              </div>
            </form>
          </div>
        </div>
      )}
    </Layout>
  );
}
