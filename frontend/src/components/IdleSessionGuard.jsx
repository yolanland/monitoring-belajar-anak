import React, { useEffect, useRef, useState, useCallback } from 'react';
import { useNavigate } from 'react-router-dom';
import { useAuth } from '../context/AuthContext';
import api from '../services/api';

const WARNING_SECONDS = 60;
const ACTIVITY_THROTTLE_MS = 10000;
const STORAGE_KEY = 'last_activity_ts';

/**
 * IdleSessionGuard
 *
 * Memantau aktivitas pengguna (mouse, keyboard, klik, scroll, sentuh layar) dengan sinkronisasi antar-tab:
 * - Batas idle: 30 menit (sesuai `idleTimeoutMinutes` dari AuthContext/server).
 * - Pada 60 detik terakhir sebelum habis, menampilkan modal peringatan hitung mundur.
 * - Jika pengguna klik "Lanjutkan Sesi", memperbarui sesi ke server (`POST /api/auth/ping`).
 * - Jika waktu habis tanpa interaksi, otomatis logout dan mengarahkan ke halaman Login.
 */
export default function IdleSessionGuard() {
  const { isAuthenticated, idleTimeoutMinutes, logout } = useAuth();
  const navigate = useNavigate();

  const [showWarning, setShowWarning] = useState(false);
  const [secondsLeft, setSecondsLeft] = useState(WARNING_SECONDS);
  const [extending, setExtending] = useState(false);

  const lastWriteRef = useRef(0);
  const loggingOutRef = useRef(false);
  const showWarningRef = useRef(false);

  useEffect(() => {
    showWarningRef.current = showWarning;
  }, [showWarning]);

  const idleLimitMs = Math.max(1, Number(idleTimeoutMinutes || 30)) * 60 * 1000;

  const getLastActivity = useCallback(() => {
    const raw = Number(localStorage.getItem(STORAGE_KEY) || 0);
    if (!Number.isFinite(raw) || raw <= 0) {
      const now = Date.now();
      localStorage.setItem(STORAGE_KEY, String(now));
      return now;
    }
    return raw;
  }, []);

  const markActivity = useCallback((force = false) => {
    // Saat modal peringatan sudah muncul, hanya tombol "Lanjutkan Sesi" yang mereset timer
    if (!force && showWarningRef.current) return;
    const now = Date.now();
    if (!force && now - lastWriteRef.current < ACTIVITY_THROTTLE_MS) {
      return;
    }
    lastWriteRef.current = now;
    try {
      localStorage.setItem(STORAGE_KEY, String(now));
    } catch {
      // ignore
    }
  }, []);

  const triggerIdleLogout = useCallback(async () => {
    if (loggingOutRef.current) return;
    loggingOutRef.current = true;
    setShowWarning(false);

    const mins = Number(idleTimeoutMinutes || 30);
    await logout(
      'idle_timeout',
      `Sesi Anda telah berakhir karena tidak ada aktivitas selama ${mins} menit. Silakan login kembali.`
    );
    navigate('/login?reason=idle', { replace: true });
    loggingOutRef.current = false;
  }, [idleTimeoutMinutes, logout, navigate]);

  const handleExtendSession = async () => {
    setExtending(true);
    try {
      await api.post('/auth/ping');
      markActivity(true);
      setShowWarning(false);
      setSecondsLeft(WARNING_SECONDS);
    } catch {
      // Jika server sudah menolak sesi (401), AuthContext akan menangani logout otomatis
    } finally {
      setExtending(false);
    }
  };

  const handleLogoutNow = async () => {
    setShowWarning(false);
    await logout('logout', '');
    navigate('/login', { replace: true });
  };

  useEffect(() => {
    if (!isAuthenticated) {
      setShowWarning(false);
      loggingOutRef.current = false;
      return undefined;
    }

    // Inisialisasi timestamp aktivitas saat mulai autentikasi
    if (!localStorage.getItem(STORAGE_KEY)) {
      markActivity(true);
    }

    const events = ['mousedown', 'keydown', 'touchstart', 'scroll', 'mousemove'];
    const onUserActivity = () => markActivity(false);

    events.forEach((evt) =>
      window.addEventListener(evt, onUserActivity, { passive: true })
    );

    // Cek sisa waktu idle tiap 1 detik
    const timer = window.setInterval(() => {
      if (loggingOutRef.current) return;

      const lastTs = getLastActivity();
      const elapsed = Date.now() - lastTs;
      const remainingMs = idleLimitMs - elapsed;

      if (remainingMs <= 0) {
        triggerIdleLogout();
        return;
      }

      if (remainingMs <= WARNING_SECONDS * 1000) {
        setSecondsLeft(Math.max(1, Math.ceil(remainingMs / 1000)));
        if (!showWarningRef.current) {
          setShowWarning(true);
        }
      } else if (showWarningRef.current) {
        // Tab lain baru saja aktif / memperpanjang sesi
        setShowWarning(false);
      }
    }, 1000);

    return () => {
      events.forEach((evt) => window.removeEventListener(evt, onUserActivity));
      window.clearInterval(timer);
    };
  }, [isAuthenticated, idleLimitMs, getLastActivity, markActivity, triggerIdleLogout]);

  if (!isAuthenticated || !showWarning) {
    return null;
  }

  return (
    <div className="theme-modal-backdrop" style={{ zIndex: 2050 }}>
      <div
        className="theme-modal"
        style={{ maxWidth: '460px', width: '94%' }}
        onClick={(e) => e.stopPropagation()}
      >
        <div className="theme-modal-header">
          <h4>
            <i className="fas fa-clock text-warning" /> Sesi Hampir Berakhir
          </h4>
        </div>

        <div className="theme-modal-body text-center py-4">
          <div
            className="mx-auto mb-3 rounded-circle d-flex align-items-center justify-content-center"
            style={{
              width: '72px',
              height: '72px',
              background: '#fef3c7',
              color: '#b45309',
              fontSize: '1.75rem',
              fontWeight: 800,
            }}
          >
            {secondsLeft}s
          </div>
          <h5 className="fw-bold text-dark mb-2">Apakah Anda masih menggunakan sistem?</h5>
          <p className="text-muted small mb-0">
            Tidak ada aktivitas terdeteksi menjelang batas <strong>{idleTimeoutMinutes} menit</strong>.
            Demi keamanan data akun dan anak didik, Anda akan keluar otomatis dalam{' '}
            <strong className="text-danger">{secondsLeft} detik</strong>.
          </p>
        </div>

        <div className="theme-modal-footer d-flex justify-content-end gap-2">
          <button
            type="button"
            className="btn-theme btn-theme-outline"
            onClick={handleLogoutNow}
            disabled={extending}
          >
            <i className="fas fa-sign-out-alt" /> Keluar Sekarang
          </button>
          <button
            type="button"
            className="btn-theme btn-theme-green"
            onClick={handleExtendSession}
            disabled={extending}
          >
            <i className="fas fa-check-circle" />{' '}
            {extending ? 'Memperpanjang...' : 'Lanjutkan Sesi'}
          </button>
        </div>
      </div>
    </div>
  );
}
