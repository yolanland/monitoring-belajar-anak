import React, { useEffect, useState, useRef } from 'react';
import Layout from '../../components/Layout';
import api, { getFotoUrl } from '../../services/api';
import { useAuth } from '../../context/AuthContext';

export default function GuruPengaturan() {
  const { user, refreshUser } = useAuth();
  const [guruData, setGuruData] = useState({
    nama: user?.nama || '',
    username: user?.username || '',
    no_hp: user?.no_hp || '',
    foto: user?.foto || '',
    foto_url: user?.foto_url || '',
  });
  const [fotoFile, setFotoFile] = useState(null);
  const fotoInputRef = useRef(null);
  const [passwords, setPasswords] = useState({ old: '', new: '' });
  const [loading, setLoading] = useState(false);
  const [message, setMessage] = useState({ type: '', text: '' });

  useEffect(() => {
    api
      .get('/guru/pengaturan')
      .then((res) => {
        const g = res.guru || res.user || res.data || {};
        setGuruData({
          nama: g.nama || '',
          username: g.username || '',
          no_hp: g.no_hp || g.email || '',
          foto: g.foto || '',
          foto_url: g.foto_url || '',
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
      const res = await api.post('/guru/pengaturan', fd);
      setMessage({
        type: 'success',
        text: res.message || 'Foto profil berhasil diperbarui.',
      });
      if (res.foto_url || res.foto) {
        setGuruData((prev) => ({
          ...prev,
          foto: res.foto || prev.foto,
          foto_url: res.foto_url || prev.foto_url,
        }));
      }
      setFotoFile(null);
      if (fotoInputRef.current) fotoInputRef.current.value = '';
      await refreshUser();
    } catch (err) {
      setMessage({
        type: 'error',
        text: err.message || 'Gagal memperbarui foto.',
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
      const res = await api.post('/guru/pengaturan', {
        aksi: 'akun',
        nama: guruData.nama,
        username: guruData.username,
        no_hp: guruData.no_hp,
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
      const res = await api.post('/guru/pengaturan', {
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
    <Layout title="Pengaturan Akun Guru">
      <div className="page-header-card">
        <div>
          <h1 className="page-header-title">
            <i className="fas fa-user-cog" />
            <span>Pengaturan Akun Guru</span>
          </h1>
          <p className="page-header-desc">
            Kelola foto profil, informasi akun pengajar, dan keamanan password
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
        {/* Card 1: Foto Profil */}
        <div className="col-lg-4">
          <div className="theme-card h-100">
            <div className="theme-card-header">
              <h3 className="theme-card-title">
                <i className="fas fa-camera" />
                <span>Foto Profil</span>
              </h3>
            </div>
            <form onSubmit={handleUpdateFoto} className="text-center">
              <img
                src={guruData.foto_url || getFotoUrl(guruData.foto, 'guru')}
                alt="Foto Guru"
                style={{
                  width: '120px',
                  height: '120px',
                  borderRadius: '50%',
                  objectFit: 'cover',
                  border: '4px solid #f97316',
                  marginBottom: '16px',
                }}
              />
              <div className="mb-3 text-start">
                <label className="form-label-theme">
                  Upload Foto Baru (JPG/PNG)
                </label>
                <input
                  ref={fotoInputRef}
                  type="file"
                  accept=".jpg,.jpeg,.png"
                  className="form-control-theme"
                  onChange={(e) => setFotoFile(e.target.files?.[0] || null)}
                />
              </div>
              <button
                type="submit"
                className="btn-theme btn-theme-orange w-100"
                disabled={loading || !fotoFile}
              >
                <i className="fas fa-upload" />
                <span>Perbarui Foto</span>
              </button>
            </form>
          </div>
        </div>

        {/* Card 2: Informasi Akun */}
        <div className="col-lg-4">
          <div className="theme-card h-100">
            <div className="theme-card-header">
              <h3 className="theme-card-title">
                <i className="fas fa-id-card" />
                <span>Informasi Akun</span>
              </h3>
            </div>
            <form onSubmit={handleUpdateAkun}>
              <div className="mb-3">
                <label className="form-label-theme">Nama Lengkap *</label>
                <input
                  type="text"
                  className="form-control-theme"
                  value={guruData.nama}
                  onChange={(e) =>
                    setGuruData({ ...guruData, nama: e.target.value })
                  }
                  required
                />
              </div>
              <div className="mb-3">
                <label className="form-label-theme">Username *</label>
                <input
                  type="text"
                  className="form-control-theme"
                  value={guruData.username}
                  onChange={(e) =>
                    setGuruData({ ...guruData, username: e.target.value })
                  }
                  required
                />
              </div>
              <div className="mb-3">
                <label className="form-label-theme">No. HP / WhatsApp</label>
                <input
                  type="text"
                  className="form-control-theme"
                  placeholder="Contoh: 08123456789"
                  value={guruData.no_hp}
                  onChange={(e) =>
                    setGuruData({ ...guruData, no_hp: e.target.value })
                  }
                />
              </div>
              <button
                type="submit"
                className="btn-theme btn-theme-green w-100"
                disabled={loading}
              >
                <i className="fas fa-save" />
                <span>Simpan Informasi</span>
              </button>
            </form>
          </div>
        </div>

        {/* Card 3: Ganti Password */}
        <div className="col-lg-4">
          <div className="theme-card h-100">
            <div className="theme-card-header">
              <h3 className="theme-card-title">
                <i className="fas fa-key" />
                <span>Ganti Password</span>
              </h3>
            </div>
            <form onSubmit={handleUpdatePassword}>
              <div className="mb-3">
                <label className="form-label-theme">Password Lama *</label>
                <input
                  type="password"
                  className="form-control-theme"
                  value={passwords.old}
                  onChange={(e) =>
                    setPasswords({ ...passwords, old: e.target.value })
                  }
                  required
                />
              </div>
              <div className="mb-3">
                <label className="form-label-theme">
                  Password Baru (Min. 6 Karakter) *
                </label>
                <input
                  type="password"
                  className="form-control-theme"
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
                <span>Ubah Password</span>
              </button>
            </form>
          </div>
        </div>
      </div>
    </Layout>
  );
}
