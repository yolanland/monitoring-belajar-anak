import React, { useState } from 'react';
import { useNavigate, Navigate } from 'react-router-dom';
import { useAuth } from '../context/AuthContext';
import api, { BACKEND_BASE_URL } from '../services/api';

export default function WajibGantiPasswordPage() {
  const { user, isAuthenticated, loading, setUser, logout } = useAuth();
  const navigate = useNavigate();

  const [newPassword, setNewPassword] = useState('');
  const [confirmPassword, setConfirmPassword] = useState('');
  const [showNew, setShowNew] = useState(false);
  const [showConfirm, setShowConfirm] = useState(false);
  const [submitting, setSubmitting] = useState(false);
  const [errorMsg, setErrorMsg] = useState('');

  const logoUrl = `${BACKEND_BASE_URL}/Logo%20TKA%20PAUDQU%20Nurul%20Yaqin.png`;
  const logoFallback = `${BACKEND_BASE_URL}/assets/img/Logo%20TKA%20PAUDQU%20Nurul%20Yaqin.png`;

  if (loading) {
    return (
      <div
        className="d-flex justify-content-center align-items-center vh-100"
        style={{ background: 'var(--green-bg)' }}
      >
        <div className="spinner-border text-success" role="status" />
      </div>
    );
  }

  if (!isAuthenticated || !user) {
    return <Navigate to="/login" replace />;
  }

  const getRoleTarget = (role) =>
    role === 'admin'
      ? '/admin/dashboard'
      : role === 'guru'
      ? '/guru/dashboard'
      : '/orangtua/dashboard';

  if (!user.must_change_password) {
    return <Navigate to={getRoleTarget(user.role)} replace />;
  }

  const handleSubmit = async (e) => {
    e.preventDefault();
    setErrorMsg('');

    if (newPassword.length < 8) {
      setErrorMsg('Password baru minimal harus terdiri dari 8 karakter.');
      return;
    }
    if (newPassword !== confirmPassword) {
      setErrorMsg('Konfirmasi password baru tidak sama.');
      return;
    }

    setSubmitting(true);
    try {
      const res = await api.post('/auth/force-change-password', {
        new_password: newPassword,
        confirm_password: confirmPassword,
      });

      const updatedUser = {
        ...user,
        ...(res.user || {}),
        must_change_password: false,
      };
      setUser(updatedUser);
      navigate(getRoleTarget(updatedUser.role), { replace: true });
    } catch (err) {
      setErrorMsg(err.message || 'Gagal menyimpan password baru.');
    } finally {
      setSubmitting(false);
    }
  };

  const handleLogout = async () => {
    await logout('logout', '');
    navigate('/login', { replace: true });
  };

  return (
    <div className="login-page-wrapper">
      <div className="login-brand-banner mb-3">
        <i className="fas fa-shield-alt" />
        <span>Keamanan Akun — TKA PAUDQU Nurul Yaqin</span>
      </div>

      <div className="login-single-card" style={{ maxWidth: '460px' }}>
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

        <h1 className="login-card-title" style={{ fontSize: '1.45rem' }}>
          Buat Password Baru
        </h1>
        <p className="login-card-subtitle">
          Halo <strong>{user.nama || user.username}</strong>, Anda masuk menggunakan{' '}
          <strong>password sementara</strong> dari Admin. Silakan buat password baru Anda sendiri
          (minimal 8 karakter) sebelum masuk ke dashboard.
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
          <div className="mb-3 text-start">
            <label className="form-label fw-semibold text-dark small mb-1">
              Password Baru (min. 8 karakter)
            </label>
            <div className="login-input-wrap position-relative">
              <i className="fas fa-key input-icon" />
              <input
                type={showNew ? 'text' : 'password'}
                className="login-input pe-5"
                placeholder="Masukkan password baru"
                value={newPassword}
                onChange={(e) => setNewPassword(e.target.value)}
                minLength={8}
                required
                autoFocus
              />
              <button
                type="button"
                className="btn btn-link position-absolute end-0 top-50 translate-middle-y text-muted text-decoration-none pe-3"
                onClick={() => setShowNew((prev) => !prev)}
                tabIndex="-1"
                style={{ zIndex: 5 }}
              >
                <i className={`fas ${showNew ? 'fa-eye-slash' : 'fa-eye'}`} />
              </button>
            </div>
          </div>

          <div className="mb-4 text-start">
            <label className="form-label fw-semibold text-dark small mb-1">
              Ulangi Password Baru
            </label>
            <div className="login-input-wrap position-relative">
              <i className="fas fa-lock input-icon" />
              <input
                type={showConfirm ? 'text' : 'password'}
                className="login-input pe-5"
                placeholder="Ketik ulang password baru"
                value={confirmPassword}
                onChange={(e) => setConfirmPassword(e.target.value)}
                minLength={8}
                required
              />
              <button
                type="button"
                className="btn btn-link position-absolute end-0 top-50 translate-middle-y text-muted text-decoration-none pe-3"
                onClick={() => setShowConfirm((prev) => !prev)}
                tabIndex="-1"
                style={{ zIndex: 5 }}
              >
                <i className={`fas ${showConfirm ? 'fa-eye-slash' : 'fa-eye'}`} />
              </button>
            </div>
          </div>

          <button
            type="submit"
            className="login-btn-submit"
            disabled={submitting}
          >
            {submitting ? (
              <>
                <span className="spinner-border spinner-border-sm me-2" role="status" />
                Menyimpan Password...
              </>
            ) : (
              <>
                <i className="fas fa-save me-2" />
                Simpan Password & Masuk
              </>
            )}
          </button>

          <button
            type="button"
            className="btn btn-link text-muted small mt-3 text-decoration-none"
            onClick={handleLogout}
          >
            <i className="fas fa-sign-out-alt me-1" /> Keluar / Ganti Akun
          </button>
        </form>
      </div>
    </div>
  );
}
