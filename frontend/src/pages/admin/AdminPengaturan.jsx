import React, { useEffect, useState } from 'react';
import Layout from '../../components/Layout';
import api, { getFotoUrl, BACKEND_BASE_URL } from '../../services/api';
import { useAuth } from '../../context/AuthContext';

export default function AdminPengaturan() {
  const { user, refreshUser } = useAuth();
  const [adminData, setAdminData] = useState({
    nama: user?.nama || '',
    username: user?.username || '',
    email: user?.email || '',
    foto: user?.foto || '',
    foto_url: user?.foto_url || '',
  });
  const [fotoFile, setFotoFile] = useState(null);

  const [passwords, setPasswords] = useState({ old: '', new: '' });
  const [loading, setLoading] = useState(false);
  const [message, setMessage] = useState({ type: '', text: '' });

  useEffect(() => {
    api
      .get('/admin/pengaturan')
      .then((res) => {
        const u = res.admin || res.user || res.data || {};
        setAdminData({
          nama: u.nama || '',
          username: u.username || '',
          email: u.email || '',
          foto: u.foto || '',
          foto_url: u.foto_url || '',
        });
      })
      .catch(() => {});
  }, []);

  const handleUpdateFoto = async (e) => {
    e.preventDefault();
    if (!fotoFile) {
      setMessage({ type: 'error', text: 'Pilih file foto terlebih dahulu.' });
      return;
    }
    setLoading(true);
    setMessage({ type: '', text: '' });
    try {
      const fd = new FormData();
      fd.append('aksi', 'foto');
      fd.append('foto', fotoFile);
      const res = await api.post('/admin/pengaturan', fd);
      setMessage({
        type: 'success',
        text: res.message || 'Foto profil berhasil diperbarui.',
      });
      if (res.foto_url || res.foto) {
        setAdminData((prev) => ({
          ...prev,
          foto: res.foto || prev.foto,
          foto_url: res.foto_url || prev.foto_url,
        }));
      }
      setFotoFile(null);
      await refreshUser();
    } catch (err) {
      setMessage({
        type: 'error',
        text: err.message || 'Gagal memperbarui foto profil.',
      });
    } finally {
      setLoading(false);
    }
  };

  const handleUpdateAkun = async (e) => {
    e.preventDefault();
    setLoading(true);
    setMessage({ type: '', text: '' });
    try {
      const res = await api.post('/admin/pengaturan', {
        aksi: 'akun',
        nama: adminData.nama,
        username: adminData.username,
        email: adminData.email,
      });
      setMessage({
        type: 'success',
        text: res.message || 'Informasi akun berhasil diperbarui.',
      });
      await refreshUser();
    } catch (err) {
      setMessage({
        type: 'error',
        text: err.message || 'Gagal memperbarui akun.',
      });
    } finally {
      setLoading(false);
    }
  };

  const handleUpdatePassword = async (e) => {
    e.preventDefault();
    setLoading(true);
    setMessage({ type: '', text: '' });
    try {
      const res = await api.post('/admin/pengaturan', {
        aksi: 'password',
        old: passwords.old,
        new: passwords.new,
      });
      setMessage({
        type: 'success',
        text: res.message || 'Password berhasil diubah.',
      });
      setPasswords({ old: '', new: '' });
    } catch (err) {
      setMessage({
        type: 'error',
        text: err.message || 'Gagal mengubah password.',
      });
    } finally {
      setLoading(false);
    }
  };

  return (
    <Layout title="Pengaturan Sistem & Akun">
      <div className="page-header-card">
        <div>
          <h1 className="page-header-title">
            <i className="fas fa-cog" />
            <span>Pengaturan Sistem & Administrator</span>
          </h1>
          <p className="page-header-desc">
            Kelola template foto halaman login, foto profil, informasi akun, dan kata sandi
          </p>
        </div>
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

      <div className="row g-4">
        {/* Card 1: Foto Profil Admin */}
        <div className="col-lg-6">
          <div className="theme-card h-100">
            <div className="theme-card-header">
              <h3 className="theme-card-title">
                <i className="fas fa-user-circle" />
                <span>Foto Profil Admin</span>
              </h3>
            </div>
            <p className="small text-muted mb-3">
              Foto avatar akun Administrator untuk navigasi sidebar dan topbar.
            </p>
            <form onSubmit={handleUpdateFoto} className="text-center">
              <img
                src={
                  adminData.foto_url || getFotoUrl(adminData.foto, 'admin')
                }
                alt="Admin Avatar"
                style={{
                  width: '130px',
                  height: '130px',
                  borderRadius: '50%',
                  objectFit: 'cover',
                  border: '4px solid #10b981',
                  marginBottom: '16px',
                  boxShadow: '0 8px 16px rgba(6, 95, 70, 0.15)',
                }}
              />
              <div className="mb-3 text-start">
                <label className="form-label-theme">Pilih Foto Profil Baru</label>
                <input
                  type="file"
                  accept=".jpg,.jpeg,.png,.gif"
                  className="form-control-theme"
                  onChange={(e) => setFotoFile(e.target.files?.[0] || null)}
                />
              </div>
              <button
                type="submit"
                className="btn-theme btn-theme-green w-100"
                disabled={loading}
              >
                <i className="fas fa-upload" />
                <span>Simpan Foto Profil</span>
              </button>
            </form>
          </div>
        </div>

        {/* Card 3: Informasi Akun */}
        <div className="col-lg-6">
          <div className="theme-card h-100">
            <div className="theme-card-header">
              <h3 className="theme-card-title">
                <i className="fas fa-user-edit" />
                <span>Informasi Akun</span>
              </h3>
            </div>
            <form onSubmit={handleUpdateAkun}>
              <div className="mb-3">
                <label className="form-label-theme">Nama Lengkap</label>
                <input
                  type="text"
                  className="form-control-theme"
                  value={adminData.nama}
                  onChange={(e) =>
                    setAdminData({ ...adminData, nama: e.target.value })
                  }
                  required
                />
              </div>
              <div className="mb-3">
                <label className="form-label-theme">Username</label>
                <input
                  type="text"
                  className="form-control-theme"
                  value={adminData.username}
                  onChange={(e) =>
                    setAdminData({ ...adminData, username: e.target.value })
                  }
                  required
                />
              </div>
              <div className="mb-3">
                <label className="form-label-theme">Email</label>
                <input
                  type="email"
                  className="form-control-theme"
                  value={adminData.email}
                  onChange={(e) =>
                    setAdminData({ ...adminData, email: e.target.value })
                  }
                />
              </div>
              <button
                type="submit"
                className="btn-theme btn-theme-green w-100"
                disabled={loading}
              >
                <i className="fas fa-save" />
                <span>Simpan Perubahan</span>
              </button>
            </form>
          </div>
        </div>

        {/* Card 4: Ganti Password */}
        <div className="col-lg-6">
          <div className="theme-card h-100">
            <div className="theme-card-header">
              <h3 className="theme-card-title">
                <i className="fas fa-key" />
                <span>Ganti Password</span>
              </h3>
            </div>
            <form onSubmit={handleUpdatePassword}>
              <div className="mb-3">
                <label className="form-label-theme">Password Lama</label>
                <input
                  type="password"
                  className="form-control-theme"
                  placeholder="Masukkan password saat ini"
                  value={passwords.old}
                  onChange={(e) =>
                    setPasswords({ ...passwords, old: e.target.value })
                  }
                  required
                />
              </div>
              <div className="mb-3">
                <label className="form-label-theme">Password Baru</label>
                <input
                  type="password"
                  className="form-control-theme"
                  placeholder="Masukkan password baru"
                  value={passwords.new}
                  onChange={(e) =>
                    setPasswords({ ...passwords, new: e.target.value })
                  }
                  required
                />
              </div>
              <button
                type="submit"
                className="btn-theme btn-theme-orange w-100"
                disabled={loading}
              >
                <i className="fas fa-lock" />
                <span>Update Password</span>
              </button>
            </form>
          </div>
        </div>
      </div>
    </Layout>
  );
}
