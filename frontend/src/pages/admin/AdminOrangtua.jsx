import React, { useEffect, useState, useCallback } from 'react';
import Layout from '../../components/Layout';
import api from '../../services/api';
import { sweetConfirm } from '../../utils/sweetAlert';

export default function AdminOrangtua() {
  const [orangtua, setOrangtua] = useState([]);
  const [cari, setCari] = useState('');
  const [loading, setLoading] = useState(true);
  const [message, setMessage] = useState({ type: '', text: '' });

  const [modalMode, setModalMode] = useState(null); // 'add' | 'edit'
  const [saving, setSaving] = useState(false);
  const [linkedAnak, setLinkedAnak] = useState([]);
  const [formData, setFormData] = useState({
    id_ortu: '',
    nama_ayah: '',
    nama_ibu: '',
    no_hp: '',
    alamat: '',
  });

  const fetchOrangtua = useCallback(async (searchQuery = '') => {
    setLoading(true);
    try {
      const res = await api.get('/admin/orangtua', { cari: searchQuery });
      const list = res.orangtua || (Array.isArray(res.data) ? res.data : []);
      setOrangtua(list);
    } catch (err) {
      setMessage({ type: 'error', text: err.message || 'Gagal memuat data orang tua.' });
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    fetchOrangtua('');
  }, [fetchOrangtua]);

  const handleSearch = (e) => {
    e.preventDefault();
    fetchOrangtua(cari);
  };

  const openAddModal = () => {
    setMessage({ type: '', text: '' });
    setLinkedAnak([]);
    setFormData({
      id_ortu: '',
      nama_ayah: '',
      nama_ibu: '',
      no_hp: '',
      alamat: '',
    });
    setModalMode('add');
  };

  const openEditModal = async (ot) => {
    setMessage({ type: '', text: '' });
    setFormData({
      id_ortu: ot.id_ortu,
      nama_ayah: ot.nama_ayah || '',
      nama_ibu: ot.nama_ibu || '',
      no_hp: ot.no_hp || '',
      alamat: ot.alamat || '',
    });
    setLinkedAnak([]);
    setModalMode('edit');

    try {
      const res = await api.get(`/admin/orangtua/${ot.id_ortu}`);
      const anakList =
        res.anak_list || res.anakList || res.data?.anak_list || [];
      setLinkedAnak(anakList);
    } catch {
      // Ignore child list fetch error
    }
  };

  const handleSave = async (e) => {
    e.preventDefault();
    if (!formData.nama_ayah.trim() && !formData.nama_ibu.trim()) {
      setMessage({
        type: 'error',
        text: 'Setidaknya salah satu dari Nama Ayah atau Nama Ibu wajib diisi.',
      });
      return;
    }

    setSaving(true);
    setMessage({ type: '', text: '' });
    try {
      if (modalMode === 'add') {
        const res = await api.post('/admin/orangtua', formData);
        setMessage({
          type: 'success',
          text: res.message || 'Data orang tua berhasil ditambahkan.',
        });
      } else {
        const res = await api.put(`/admin/orangtua/${formData.id_ortu}`, formData);
        setMessage({
          type: 'success',
          text: res.message || 'Data orang tua berhasil diperbarui.',
        });
      }
      setModalMode(null);
      fetchOrangtua(cari);
    } catch (err) {
      setMessage({
        type: 'error',
        text: err.message || 'Gagal menyimpan data orang tua.',
      });
    } finally {
      setSaving(false);
    }
  };

  const handleDelete = async (ot) => {
    const parentLabel = ot.nama_ayah && ot.nama_ibu
      ? `${ot.nama_ayah} & ${ot.nama_ibu}`
      : ot.nama_ayah || ot.nama_ibu || ot.nama_ortu;

    const ok = await sweetConfirm({
      title: 'Hapus Data Orang Tua?',
      text: `Hapus data orang tua "${parentLabel}"? Seluruh data anak yang terhubung juga akan ikut terhapus.`,
      icon: 'danger',
      confirmText: 'Ya, Hapus',
    });
    if (!ok) return;

    setMessage({ type: '', text: '' });
    try {
      const res = await api.delete(`/admin/orangtua/${ot.id_ortu}`);
      setMessage({
        type: 'success',
        text: res.message || 'Data orang tua berhasil dihapus.',
      });
      fetchOrangtua(cari);
    } catch (err) {
      setMessage({
        type: 'error',
        text: err.message || 'Gagal menghapus data orang tua.',
      });
    }
  };

  return (
    <Layout title="Data Orang Tua">
      <div className="page-header-card">
        <div>
          <h1 className="page-header-title">
            <i className="fas fa-user-friends" />
            <span>Manajemen Data Orang Tua</span>
          </h1>
          <p className="page-header-desc">
            Kelola data wali murid (Nama Ayah & Nama Ibu), kontak WhatsApp, domisili, dan anak yang terhubung
          </p>
        </div>
        <button
          type="button"
          className="btn-theme btn-theme-orange"
          onClick={openAddModal}
        >
          <i className="fas fa-plus" />
          <span>Tambah Orang Tua</span>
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
            <span>Daftar Orang Tua ({orangtua.length})</span>
          </h3>

          <form className="d-flex gap-2" onSubmit={handleSearch}>
            <input
              type="text"
              className="form-control-theme"
              placeholder="Cari nama ayah, ibu, no HP, alamat..."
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
                  fetchOrangtua('');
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
            <p className="text-muted mb-0">Memuat data orang tua...</p>
          </div>
        ) : orangtua.length === 0 ? (
          <div className="text-center py-5 text-muted">
            <i className="fas fa-user-friends fa-3x mb-3 text-success opacity-50" />
            <h5>Belum ada data orang tua</h5>
            <p className="mb-0">Silakan tambahkan data orang tua melalui tombol di atas.</p>
          </div>
        ) : (
          <div className="theme-table-wrapper">
            <table className="theme-table">
              <thead>
                <tr>
                  <th style={{ width: '50px' }}>No</th>
                  <th>Nama Ayah</th>
                  <th>Nama Ibu</th>
                  <th>No. HP / WhatsApp</th>
                  <th>Alamat</th>
                  <th className="text-center" style={{ width: '130px' }}>Jumlah Anak</th>
                  <th className="text-center" style={{ width: '180px' }}>Aksi</th>
                </tr>
              </thead>
              <tbody>
                {orangtua.map((ot, idx) => (
                  <tr key={ot.id_ortu}>
                    <td>{idx + 1}</td>
                    <td>
                      <div className="fw-bold" style={{ color: '#065f46' }}>
                        {ot.nama_ayah || <span className="text-muted fst-italic">-</span>}
                      </div>
                    </td>
                    <td>
                      <div className="fw-bold" style={{ color: '#ea580c' }}>
                        {ot.nama_ibu || <span className="text-muted fst-italic">-</span>}
                      </div>
                    </td>
                    <td>
                      {ot.no_hp ? (
                        <span>
                          <i className="fab fa-whatsapp text-success me-1" />
                          {ot.no_hp}
                        </span>
                      ) : (
                        <span className="text-muted fst-italic">-</span>
                      )}
                    </td>
                    <td>{ot.alamat || <span className="text-muted fst-italic">-</span>}</td>
                    <td className="text-center">
                      <span className="badge-theme badge-orange">
                        <i className="fas fa-child me-1" /> {ot.jumlah_anak ?? 0} Anak
                      </span>
                    </td>
                    <td className="text-center">
                      <div className="d-inline-flex gap-1">
                        <button
                          type="button"
                          className="btn-theme btn-theme-orange btn-sm-action"
                          onClick={() => openEditModal(ot)}
                          title="Edit Orang Tua"
                        >
                          <i className="fas fa-edit" /> Edit
                        </button>
                        <button
                          type="button"
                          className="btn-theme btn-theme-danger btn-sm-action"
                          onClick={() => handleDelete(ot)}
                          title="Hapus Orang Tua"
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
                <i className="fas fa-user-friends" />
                <span>
                  {modalMode === 'add'
                    ? 'Tambah Data Orang Tua'
                    : 'Edit Data Orang Tua'}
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
                    <label className="form-label-theme">
                      <i className="fas fa-male me-1 text-success" /> Nama Ayah
                    </label>
                    <input
                      type="text"
                      className="form-control-theme"
                      placeholder="Masukkan nama ayah siswa"
                      value={formData.nama_ayah}
                      onChange={(e) =>
                        setFormData({ ...formData, nama_ayah: e.target.value })
                      }
                    />
                  </div>
                  <div className="col-md-6">
                    <label className="form-label-theme">
                      <i className="fas fa-female me-1" style={{ color: '#ea580c' }} /> Nama Ibu
                    </label>
                    <input
                      type="text"
                      className="form-control-theme"
                      placeholder="Masukkan nama ibu siswa"
                      value={formData.nama_ibu}
                      onChange={(e) =>
                        setFormData({ ...formData, nama_ibu: e.target.value })
                      }
                    />
                  </div>
                  <div className="col-md-12">
                    <small className="text-muted fst-italic">
                      * Minimal salah satu nama (Ayah atau Ibu) wajib diisi.
                    </small>
                  </div>
                  <div className="col-md-12">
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
                  <div className="col-md-12">
                    <label className="form-label-theme">Alamat Tempat Tinggal</label>
                    <textarea
                      rows="3"
                      className="form-control-theme"
                      placeholder="Masukkan alamat domisili lengkap"
                      value={formData.alamat}
                      onChange={(e) =>
                        setFormData({ ...formData, alamat: e.target.value })
                      }
                    />
                  </div>
                </div>

                {modalMode === 'edit' && linkedAnak.length > 0 && (
                  <div className="mt-4 pt-3 border-top">
                    <h6 className="fw-bold mb-2" style={{ color: '#065f46' }}>
                      <i className="fas fa-child me-2" style={{ color: '#ea580c' }} />
                      Daftar Anak Terdaftar ({linkedAnak.length})
                    </h6>
                    <div className="d-flex flex-wrap gap-2">
                      {linkedAnak.map((a) => (
                        <span
                          key={a.id_anak}
                          className="badge-theme badge-green"
                        >
                          {a.nama_anak} ({a.nama_kelas || 'Belum ada kelas'})
                        </span>
                      ))}
                    </div>
                  </div>
                )}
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
    </Layout>
  );
}
