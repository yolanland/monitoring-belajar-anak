import React, { useEffect, useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { useAuth } from '../context/AuthContext';
import api, { BACKEND_BASE_URL } from '../services/api';

export default function LoginPage() {
  const { login } = useAuth();
  const navigate = useNavigate();

  const [username, setUsername] = useState('');
  const [password, setPassword] = useState('');
  const [showPassword, setShowPassword] = useState(false);
  const [loading, setLoading] = useState(false);
  const [errorMsg, setErrorMsg] = useState('');

  // Nama aplikasi
  const [appName, setAppName] = useState('Monitoring Anak TKA PAUDQU Nurul Yaqin');
  const logoUrl = `${BACKEND_BASE_URL}/Logo%20TKA%20PAUDQU%20Nurul%20Yaqin.png`;
  const logoFallback = `${BACKEND_BASE_URL}/assets/img/Logo%20TKA%20PAUDQU%20Nurul%20Yaqin.png`;

  useEffect(() => {
    api
      .get('/auth/app-info')
      .then((res) => {
        if (res.app_name) setAppName(res.app_name);
      })
      .catch(() => { });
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

    if (!username.trim() || !password) {
      setErrorMsg('Username dan password wajib diisi.');
      return;
    }

    setLoading(true);
    try {
      // Login satu pintu: backend mendeteksi role secara otomatis (Admin, Guru, atau Orang Tua) via username & password
      const res = await login({
        username: username.trim(),
        nama: username.trim(),
        password: password,
      });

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
          'Gagal terhubung ke server API. Pastikan Apache/XAMPP aktif dan muat ulang halaman.';
      } else if (
        msg.toLowerCase().includes('password') ||
        msg.toLowerCase().includes('tidak ditemukan') ||
        msg.toLowerCase().includes('salah')
      ) {
        msg = 'Username atau password salah. Silakan periksa kembali akun Anda.';
      }
      setErrorMsg(msg);
    } finally {
      setLoading(false);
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
        {/* Logo Sekolah PAUDQU Nurul Yaqin (Permanen & Tanpa Bingkai) */}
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
          Silakan masukkan username dan password akun Anda untuk masuk ke sistem monitoring.
        </p>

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
          {/* Input Username */}
          <div className="mb-3 text-start">
            <label className="form-label fw-semibold text-dark small mb-1">
              Username
            </label>
            <div className="login-input-wrap">
              <i className="fas fa-user input-icon" />
              <input
                type="text"
                className="login-input"
                placeholder="Masukkan username Anda"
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
        </form>
      </div>
    </div>
  );
}
