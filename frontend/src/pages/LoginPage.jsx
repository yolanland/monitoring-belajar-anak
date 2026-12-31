import React, { useEffect, useState } from 'react';
import { useNavigate, useSearchParams } from 'react-router-dom';
import { useAuth } from '../context/AuthContext';
import api, { BACKEND_BASE_URL } from '../services/api';

export default function LoginPage() {
  const { login, user, isAuthenticated, sessionNotice, clearSessionNotice } = useAuth();
  const navigate = useNavigate();
  const [searchParams] = useSearchParams();

  const [username, setUsername] = useState('');
  const [password, setPassword] = useState('');
  const [showPassword, setShowPassword] = useState(false);
  const [loading, setLoading] = useState(false);
  const [errorMsg, setErrorMsg] = useState('');

  // Modal Lupa Password (Opsi B — Admin-Assisted Reset)
  const [showForgotModal, setShowForgotModal] = useState(false);
  const [forgotForm, setForgotForm] = useState({
    username_atau_nama: '',
    no_hp: '',
    catatan: '',
  });
  const [forgotLoading, setForgotLoading] = useState(false);
  const [forgotFeedback, setForgotFeedback] = useState({ type: '', text: '' });

  // Nama aplikasi
  const [appName, setAppName] = useState('Monitoring Anak TKA PAUDQU Nurul Yaqin');
  const logoUrl = `${BACKEND_BASE_URL}/Logo%20TKA%20PAUDQU%20Nurul%20Yaqin.png`;
  const logoFallback = `${BACKEND_BASE_URL}/assets/img/Logo%20TKA%20PAUDQU%20Nurul%20Yaqin.png`;

  const idleReasonNotice =
    searchParams.get('reason') === 'idle'
      ? 'Sesi Anda telah berakhir karena tidak ada aktivitas selama 30 menit. Silakan login kembali.'
      : '';
  const activeNotice = sessionNotice || idleReasonNotice;

  useEffect(() => {
    if (isAuthenticated && user) {
      if (user.must_change_password) {
        navigate('/wajib-ganti-password', { replace: true });
      } else if (user.role === 'admin') {
        navigate('/admin/dashboard', { replace: true });
      } else if (user.role === 'guru') {
        navigate('/guru/dashboard', { replace: true });
      } else {
        navigate('/orangtua/dashboard', { replace: true });
      }
    }
  }, [isAuthenticated, user, navigate]);

  useEffect(() => {
    api
      .get('/auth/app-info')
      .then((res) => {
        if (res.app_name) setAppName(res.app_name);
      })
      .catch(() => {});
  }, []);

  const redirectByRole = (role) => {
    if (role === 'admin') {
      navigate('/admin/dashboard', { replace: true });
    } else if (role === 'guru') {
      navigate('/guru/dashboard', { replace: true });
    } else {
      navigate('/orangtua/dashboard', { replace: true });
    }
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    setErrorMsg('');
    clearSessionNotice();

    if (!username.trim() || !password) {
      setErrorMsg('Username/nomor telepon dan password wajib diisi.');
      return;
    }

    setLoading(true);
    try {
      const res = await login({
        username: username.trim(),
        nama: username.trim(),
        password: password,
      });

      if (res.user?.must_change_password) {
        navigate('/wajib-ganti-password', { replace: true });
        return;
      }

      const userRole = res.user?.role || 'orangtua';
      redirectByRole(userRole);
    } catch (err) {
      let msg = err.message || 'Gagal masuk.';
      if (
        msg.includes("Can't find a route") ||
        msg.includes('404') ||
        msg.includes('Failed to fetch')
      ) {
        msg =
          'Tidak dapat terhubung ke server. Periksa koneksi internet Anda atau coba lagi beberapa saat.';
      } else if (
        msg.toLowerCase().includes('password') ||
        msg.toLowerCase().includes('tidak ditemukan') ||
        msg.toLowerCase().includes('salah')
      ) {
        msg = 'Username/nomor telepon atau password salah. Silakan periksa kembali akun Anda.';
      }
      setErrorMsg(msg);
    } finally {
      setLoading(false);
    }
  };

  const openForgotModal = () => {
    setForgotFeedback({ type: '', text: '' });
    setForgotForm({
      username_atau_nama: username.trim(),
      no_hp: '',
      catatan: '',
    });
    setShowForgotModal(true);
  };

  const handleForgotSubmit = async (e) => {
    e.preventDefault();
    setForgotFeedback({ type: '', text: '' });

    if (!forgotForm.username_atau_nama.trim() || !forgotForm.no_hp.trim()) {
      setForgotFeedback({
        type: 'error',
        text: 'Username/nama akun dan nomor HP wajib diisi.',
      });
      return;
    }

    setForgotLoading(true);
    try {
      const res = await api.post('/auth/forgot-password', {
        username_atau_nama: forgotForm.username_atau_nama.trim(),
        no_hp: forgotForm.no_hp.trim(),
        catatan: forgotForm.catatan.trim(),
      });
      setForgotFeedback({
        type: 'success',
        text:
          res.message ||
          'Permintaan reset password telah dikirim ke Admin sekolah.',
      });
      setForgotForm((prev) => ({
        ...prev,
        no_hp: '',
        catatan: '',
      }));
    } catch (err) {
      setForgotFeedback({
        type: 'error',
        text: err.message || 'Gagal mengirim permintaan reset password.',
      });
    } finally {
      setForgotLoading(false);
    }
  };

  return (
    <div className="login-page-wrapper">
      {/* Banner Identitas Sekolah */}
      <div className="login-brand-banner mb-3">
        <i className="fas fa-graduation-cap" />
        <span>{appName}</span>
      </div>

      {/* Card Form Login Tunggal (Single Card) */}
      <div className="login-single-card">
        {/* Logo Sekolah PAUDQU Nurul Yaqin */}
        <div className="login-logo-container">
          <img
            src={logoUrl}
            alt="Logo TKA PAUDQU Nurul Yaqin"
            className="login-logo-img"
            onError={(e) => {
              e.currentTarget.onerror = null;
              e.currentTarget.src = logoFallback;
            }}
          />
        </div>

        <h1 className="login-card-title">Selamat Datang</h1>
        <p className="login-card-subtitle">
          Silakan masukkan username atau nomor telepon beserta password akun Anda untuk masuk ke sistem monitoring.
        </p>

        {activeNotice && (
          <div
            className="alert alert-warning d-flex align-items-start gap-2 w-100 py-2 px-3 mb-3 text-start"
            style={{ borderRadius: '12px', fontSize: '0.88rem' }}
          >
            <i className="fas fa-clock text-warning mt-1 flex-shrink-0" />
            <span>{activeNotice}</span>
          </div>
        )}

        {errorMsg && (
          <div
            className="alert alert-danger d-flex align-items-center gap-2 w-100 py-2 px-3 mb-3 text-start"
            style={{ borderRadius: '12px', fontSize: '0.9rem' }}
          >
            <i className="fas fa-exclamation-circle text-danger flex-shrink-0" />
            <span>{errorMsg}</span>
          </div>
        )}

        <form className="w-100" onSubmit={handleSubmit}>
          {/* Input Username atau Nomor Telepon */}
          <div className="mb-3 text-start">
            <label className="form-label fw-semibold text-dark small mb-1">
              Username atau Nomor Telepon
            </label>
            <div className="login-input-wrap">
              <i className="fas fa-user input-icon" />
              <input
                type="text"
                className="login-input"
                placeholder="Masukkan username atau nomor HP Anda"
                value={username}
                onChange={(e) => setUsername(e.target.value)}
                autoFocus
                required
              />
            </div>
          </div>

          {/* Input Password dengan Toggle Show/Hide */}
          <div className="mb-4 text-start">
            <label className="form-label fw-semibold text-dark small mb-1">
              Password
            </label>
            <div className="login-input-wrap position-relative">
              <i className="fas fa-lock input-icon" />
              <input
                type={showPassword ? 'text' : 'password'}
                className="login-input pe-5"
                placeholder="Masukkan password Anda"
                value={password}
                onChange={(e) => setPassword(e.target.value)}
                required
              />
              <button
                type="button"
                className="btn btn-link position-absolute end-0 top-50 translate-middle-y text-muted text-decoration-none pe-3"
                onClick={() => setShowPassword(!showPassword)}
                tabIndex="-1"
                aria-label="Toggle password"
                style={{ zIndex: 5 }}
              >
                <i className={`fas ${showPassword ? 'fa-eye-slash' : 'fa-eye'}`} />
              </button>
            </div>
          </div>

          {/* Tombol Masuk (Orange CTA Button) */}
          <button
            type="submit"
            className="login-btn-submit"
            disabled={loading}
          >
            {loading ? (
              <>
                <span className="spinner-border spinner-border-sm me-2" role="status" />
                Memverifikasi...
              </>
            ) : (
              <>
                <i className="fas fa-sign-in-alt me-2" />
                Masuk
              </>
            )}
          </button>

          {/* Tautan Lupa Password */}
          <div className="text-center mt-3">
            <button
              type="button"
              className="btn btn-link text-success fw-semibold small text-decoration-none p-0"
              onClick={openForgotModal}
            >
              <i className="fas fa-key me-1" /> Lupa Password?
            </button>
          </div>
        </form>
      </div>

      {/* MODAL AJUKAN RESET PASSWORD KE ADMIN */}
      {showForgotModal && (
        <div
          className="theme-modal-backdrop"
          onClick={() => setShowForgotModal(false)}
        >
          <div
            className="theme-modal"
            style={{ maxWidth: '480px', width: '94%' }}
            onClick={(e) => e.stopPropagation()}
          >
            <div className="theme-modal-header">
              <h4>
                <i className="fas fa-key" /> Ajukan Reset Password ke Admin
              </h4>
              <button
                type="button"
                className="theme-modal-close"
                aria-label="Tutup modal lupa password"
                onClick={() => setShowForgotModal(false)}
              >
                <i className="fas fa-times" />
              </button>
            </div>

            <form onSubmit={handleForgotSubmit}>
              <div className="theme-modal-body text-start">
                <p className="small text-muted mb-3">
                  Isi data di bawah ini untuk mengajukan reset password kepada{' '}
                  <strong>Admin TKA PAUDQU Nurul Yaqin</strong>. Setelah disetujui, Admin akan
                  memberikan password sementara dan Anda diminta membuat password baru saat login.
                </p>

                {forgotFeedback.text && (
                  <div
                    className={`alert ${
                      forgotFeedback.type === 'error' ? 'alert-danger' : 'alert-success'
                    } small py-2 px-3 mb-3`}
                  >
                    <i
                      className={`fas ${
                        forgotFeedback.type === 'error'
                          ? 'fa-exclamation-circle'
                          : 'fa-check-circle'
                      } me-2`}
                    />
                    {forgotFeedback.text}
                  </div>
                )}

                <div className="mb-3">
                  <label className="form-label-theme">
                    Username atau Nama Lengkap *
                  </label>
                  <input
                    type="text"
                    className="form-control-theme"
                    placeholder="Contoh: username akun, nama guru, atau nama anak"
                    value={forgotForm.username_atau_nama}
                    onChange={(e) =>
                      setForgotForm((prev) => ({
                        ...prev,
                        username_atau_nama: e.target.value,
                      }))
                    }
                    required
                  />
                </div>

                <div className="mb-3">
                  <label className="form-label-theme">
                    Nomor HP / WhatsApp Aktif *
                  </label>
                  <input
                    type="tel"
                    className="form-control-theme"
                    placeholder="Contoh: 081234567890"
                    value={forgotForm.no_hp}
                    onChange={(e) =>
                      setForgotForm((prev) => ({ ...prev, no_hp: e.target.value }))
                    }
                    required
                  />
                  <div className="form-text small">
                    Digunakan oleh Admin untuk memverifikasi identitas dan mengirimkan password sementara.
                  </div>
                </div>

                <div className="mb-1">
                  <label className="form-label-theme">Catatan Singkat (Opsional)</label>
                  <input
                    type="text"
                    className="form-control-theme"
                    placeholder="Contoh: Lupa password setelah ganti HP"
                    value={forgotForm.catatan}
                    onChange={(e) =>
                      setForgotForm((prev) => ({ ...prev, catatan: e.target.value }))
                    }
                  />
                </div>
              </div>

              <div className="theme-modal-footer d-flex justify-content-end gap-2">
                <button
                  type="button"
                  className="btn-theme btn-theme-outline"
                  onClick={() => setShowForgotModal(false)}
                >
                  Tutup
                </button>
                <button
                  type="submit"
                  className="btn-theme btn-theme-green"
                  disabled={forgotLoading}
                >
                  <i className="fas fa-paper-plane" />{' '}
                  {forgotLoading ? 'Mengirim...' : 'Kirim Permintaan'}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}
    </div>
  );
}
