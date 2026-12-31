import React, { useEffect, useState } from 'react';
import Layout from '../../components/Layout';
import api from '../../services/api';
import { useAuth } from '../../context/AuthContext';

export default function OrangtuaPengaturan() {
  const { user, refreshUser } = useAuth();
  const [anakData, setAnakData] = useState({
    nama_anak: user?.nama_anak || user?.nama || '',
    nama_panggilan: user?.nama_panggilan || '',
    username: user?.username || '',
    nama_kelas: user?.nama_kelas || '',
    nama_ortu: '',
    no_hp: user?.no_hp || '',
    foto: user?.foto || '',
    foto_url: user?.foto_url || '',
  });

  const [fotoFile, setFotoFile] = useState(null);
  const [fotoPreview, setFotoPreview] = useState('');
  const [passwords, setPasswords] = useState({ old: '', new: '' });

  const [loadingFoto, setLoadingFoto] = useState(false);
  const [loadingAkun, setLoadingAkun] = useState(false);
  const [loadingPass, setLoadingPass] = useState(false);
  const [message, setMessage] = useState({ type: '', text: '' });

  useEffect(() => {
    api
      .get('/orangtua/pengaturan')
      .then((res) => {
        const a = res.anak || res.user || res.data || {};
        const ortu = res.orangtua || {};
        setAnakData({
          nama_anak: a.nama_anak || a.nama || '',
          nama_panggilan: a.nama_panggilan || '',
          username: a.username || '',
          nama_kelas: a.nama_kelas || '',
          nama_ortu: ortu.nama_ortu || a.nama_ortu || '',
          no_hp: ortu.no_hp || a.no_hp || '',
          foto: a.foto || '',
          foto_url: a.foto_url || '',
        });
      })
      .catch(() => {});
  }, []);

  const handleFotoChange = (e) => {
    const file = e.target.files[0];
    if (file) {
      setFotoFile(file);
      setFotoPreview(URL.createObjectURL(file));
    }
  };

  const handleUpdateFoto = async (e) => {
    e.preventDefault();
    if (!fotoFile) {
      setMessage({ type: 'error', text: 'Silakan pilih berkas foto terlebih dahulu.' });
      return;
    }
    setLoadingFoto(true);
    setMessage({ type: '', text: '' });
    try {
      const fd = new FormData();
      fd.append('aksi', 'foto');
      fd.append('foto', fotoFile);
      const res = await api.post('/orangtua/pengaturan', fd);
      setMessage({
        type: 'success',
        text: res.message || 'Foto profil ananda berhasil diperbarui!',
      });
      if (res.foto_url || res.foto) {
        setAnakData((prev) => ({
          ...prev,
          foto: res.foto || prev.foto,
          foto_url: res.foto_url || prev.foto_url,
        }));
      }
      setFotoFile(null);
      await refreshUser();
    } catch (err) {
      setMessage({ type: 'error', text: err.message || 'Gagal mengubah foto profil.' });
    } finally {
      setLoadingFoto(false);
    }
  };

  const handleUpdateAkun = async (e) => {
    e.preventDefault();
    setLoadingAkun(true);
    setMessage({ type: '', text: '' });
    try {
      const res = await api.post('/orangtua/pengaturan', {
        aksi: 'akun',
        username: anakData.username,
        nama: anakData.nama_anak,
        nama_panggilan: anakData.nama_panggilan,
        no_hp: anakData.no_hp,
      });
      setMessage({
        type: 'success',
        text: res.message || 'Data akun ananda berhasil diperbarui!',
      });
      await refreshUser();
    } catch (err) {
      setMessage({ type: 'error', text: err.message || 'Gagal memperbarui data akun.' });
    } finally {
      setLoadingAkun(false);
    }
  };

  const handleUpdatePassword = async (e) => {
    e.preventDefault();
    if (!passwords.old || !passwords.new) {
      setMessage({ type: 'error', text: 'Password lama dan password baru wajib diisi.' });
      return;
    }
    if (passwords.new.length < 6) {
      setMessage({ type: 'error', text: 'Password baru minimal 6 karakter.' });
      return;
    }
    setLoadingPass(true);
    setMessage({ type: '', text: '' });
    try {
      const res = await api.post('/orangtua/pengaturan', {
        aksi: 'password',
        old: passwords.old,
        new: passwords.new,
      });
      setMessage({
        type: 'success',
        text: res.message || 'Password berhasil diganti!',
      });
      setPasswords({ old: '', new: '' });
    } catch (err) {
      setMessage({ type: 'error', text: err.message || 'Gagal mengganti password.' });
    } finally {
      setLoadingPass(false);
    }
  };

  const currentAvatar =
    fotoPreview ||
    anakData.foto_url ||
    api.getFotoUrl(anakData.foto, 'anak');

  return (
    <Layout title="Pengaturan Akun Orang Tua">
      <div className="welcome-banner">
        <div>
          <h2>Pengaturan Profil & Akun ⚙️</h2>
          <p>
            Kelola foto ananda, username login orang tua/wali, serta keamanan kata sandi akun Anda.
          </p>
        </div>
      </div>

      {message.text && (
        <div
          className={`alert ${
            message.type === 'success' ? 'alert-success' : 'alert-danger'
          } d-flex align-items-center gap-2 mb-4`}
        >
          <i
            className={`fas ${
              message.type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'
            }`}
          />
          <span>{message.text}</span>
        </div>
      )}

      <div className="row g-4">
        {/* Card 1: Foto Ananda */}
        <div className="col-lg-4 col-md-5">
          <div className="theme-card h-100">
            <div className="theme-card-header">
              <h3 className="theme-card-title">
                <i className="fas fa-camera text-success" />
                <span>Foto Profil Ananda</span>
              </h3>
            </div>
            <div className="theme-card-body text-center">
              <div className="mb-3 position-relative d-inline-block">
                <img
                  src={currentAvatar}
                  alt={anakData.nama_anak}
                  style={{
                    width: '130px',
                    height: '130px',
                    borderRadius: '50%',
                    objectFit: 'cover',
                    border: '4px solid var(--green-light)',
                    boxShadow: '0 8px 20px rgba(16, 185, 129, 0.28)',
                  }}
                  onError={(e) => {
                    e.currentTarget.src = api.getFotoUrl('default-avatar.jpg');
                  }}
                />
              </div>

              <h5 className="fw-bold text-dark mb-1">{anakData.nama_anak || 'Ananda'}</h5>
              <p className="text-muted small mb-3">
                {anakData.nama_kelas ? `Kelas ${anakData.nama_kelas}` : 'TKA PAUDQU Nurul Yaqin'}
              </p>

              <form onSubmit={handleUpdateFoto}>
                <div className="mb-3 text-start">
                  <label htmlFor="fotoInput" className="form-label-theme">
                    Pilih Foto Baru (JPG/PNG, Maks. 2MB)
                  </label>
                  <input
                    type="file"
                    id="fotoInput"
                    accept="image/jpeg,image/png,image/jpg"
                    className="form-control-theme"
                    onChange={handleFotoChange}
                  />
                </div>
                <button
                  type="submit"
                  className="btn-theme btn-theme-orange w-100"
                  disabled={loadingFoto || !fotoFile}
                >
                  {loadingFoto ? (
                    <>
                      <span className="spinner-border spinner-border-sm me-2" role="status" />
                      Mengunggah...
                    </>
                  ) : (
                    <>
                      <i className="fas fa-upload me-2" />
                      Simpan Foto Baru
                    </>
                  )}
                </button>
              </form>
            </div>
          </div>
        </div>

        {/* Card 2 & 3: Info Akun & Ganti Password */}
        <div className="col-lg-8 col-md-7">
          <div className="d-flex flex-column gap-4">
            {/* Card 2: Informasi Akun */}
            <div className="theme-card">
              <div className="theme-card-header">
                <h3 className="theme-card-title">
                  <i className="fas fa-user-edit text-success" />
                  <span>Informasi Akun Ananda</span>
                </h3>
              </div>
              <div className="theme-card-body">
                <form onSubmit={handleUpdateAkun}>
                  <div className="row g-3">
                    <div className="col-md-6">
                      <label htmlFor="namaAnak" className="form-label-theme">
                        Nama Lengkap Anak
                      </label>
                      <input
                        type="text"
                        id="namaAnak"
                        className="form-control-theme"
                        value={anakData.nama_anak}
                        onChange={(e) =>
                          setAnakData({ ...anakData, nama_anak: e.target.value })
                        }
                        required
                      />
                    </div>
                    <div className="col-md-6">
                      <label htmlFor="namaPanggilan" className="form-label-theme">
                        Nama Panggilan
                      </label>
                      <input
                        type="text"
                        id="namaPanggilan"
                        className="form-control-theme"
                        value={anakData.nama_panggilan}
                        onChange={(e) =>
                          setAnakData({ ...anakData, nama_panggilan: e.target.value })
                        }
                      />
                    </div>
                    <div className="col-md-6">
                      <label htmlFor="usernameAnak" className="form-label-theme">
                        Username
                      </label>
                      <input
                        type="text"
                        id="usernameAnak"
                        className="form-control-theme"
                        value={anakData.username}
                        onChange={(e) =>
                          setAnakData({ ...anakData, username: e.target.value })
                        }
                        required
                      />
                    </div>
                    <div className="col-md-6">
                      <label htmlFor="noHpOrtu" className="form-label-theme">
                        Nomor Telepon / HP
                      </label>
                      <input
                        type="tel"
                        id="noHpOrtu"
                        className="form-control-theme"
                        placeholder="Contoh: 081234567890"
                        value={anakData.no_hp}
                        onChange={(e) =>
                          setAnakData({ ...anakData, no_hp: e.target.value })
                        }
                      />
                    </div>
                    <div className="col-12">
                      <label className="form-label-theme">Orang Tua / Wali Terdaftar</label>
                      <input
                        type="text"
                        className="form-control-theme bg-light"
                        value={anakData.nama_ortu || '-'}
                        readOnly
                        disabled
                      />
                    </div>
                  </div>

                  <div className="mt-4 text-end">
                    <button
                      type="submit"
                      className="btn-theme btn-theme-orange"
                      disabled={loadingAkun}
                    >
                      {loadingAkun ? (
                        <>
                          <span className="spinner-border spinner-border-sm me-2" role="status" />
                          Menyimpan...
                        </>
                      ) : (
                        <>
                          <i className="fas fa-save me-2" />
                          Simpan Perubahan Akun
                        </>
                      )}
                    </button>
                  </div>
                </form>
              </div>
            </div>

            {/* Card 3: Ganti Password */}
            <div className="theme-card">
              <div className="theme-card-header">
                <h3 className="theme-card-title">
                  <i className="fas fa-lock text-warning" />
                  <span>Keamanan & Ganti Password</span>
                </h3>
              </div>
              <div className="theme-card-body">
                <form onSubmit={handleUpdatePassword}>
                  <div className="row g-3">
                    <div className="col-md-6">
                      <label htmlFor="oldPass" className="form-label-theme">
                        Password Lama
                      </label>
                      <input
                        type="password"
                        id="oldPass"
                        className="form-control-theme"
                        placeholder="Ketik password saat ini"
                        value={passwords.old}
                        onChange={(e) =>
                          setPasswords({ ...passwords, old: e.target.value })
                        }
                        required
                      />
                    </div>
                    <div className="col-md-6">
                      <label htmlFor="newPass" className="form-label-theme">
                        Password Baru (Min. 6 Karakter)
                      </label>
                      <input
                        type="password"
                        id="newPass"
                        className="form-control-theme"
                        placeholder="Ketik password baru"
                        value={passwords.new}
                        onChange={(e) =>
                          setPasswords({ ...passwords, new: e.target.value })
                        }
                        required
                      />
                    </div>
                  </div>

                  <div className="mt-4 text-end">
                    <button
                      type="submit"
                      className="btn-theme btn-theme-orange"
                      disabled={loadingPass || !passwords.old || !passwords.new}
                    >
                      {loadingPass ? (
                        <>
                          <span className="spinner-border spinner-border-sm me-2" role="status" />
                          Memproses...
                        </>
                      ) : (
                        <>
                          <i className="fas fa-key me-2" />
                          Ubah Password
                        </>
                      )}
                    </button>
                  </div>
                </form>
              </div>
            </div>
          </div>
        </div>
      </div>
    </Layout>
  );
}

