import React, { createContext, useContext, useState, useEffect, useCallback } from 'react';
import api from '../services/api';

const AuthContext = createContext(null);
const DEFAULT_IDLE_MINUTES = 30;

export function AuthProvider({ children }) {
  const [user, setUser] = useState(() => {
    try {
      const saved = localStorage.getItem('user');
      return saved ? JSON.parse(saved) : null;
    } catch {
      return null;
    }
  });
  const [token, setToken] = useState(() => localStorage.getItem('token') || '');
  const [loading, setLoading] = useState(true);
  const [idleTimeoutMinutes, setIdleTimeoutMinutes] = useState(DEFAULT_IDLE_MINUTES);
  const [sessionNotice, setSessionNotice] = useState('');

  const saveSession = useCallback((nextToken, nextUser) => {
    if (nextToken) {
      localStorage.setItem('token', nextToken);
      localStorage.setItem('last_activity_ts', String(Date.now()));
      setToken(nextToken);
    }
    if (nextUser) {
      localStorage.setItem('user', JSON.stringify(nextUser));
      setUser(nextUser);
    }
  }, []);

  const clearSession = useCallback((notice = '') => {
    localStorage.removeItem('token');
    localStorage.removeItem('user');
    localStorage.removeItem('last_activity_ts');
    try {
      localStorage.setItem('auth_logout_sync', String(Date.now()));
    } catch {
      // ignore
    }
    setToken('');
    setUser(null);
    if (notice) {
      setSessionNotice(notice);
    }
  }, []);

  const refreshUser = useCallback(async () => {
    const activeToken = localStorage.getItem('token');
    if (!activeToken) {
      setLoading(false);
      return null;
    }
    try {
      const res = await api.get('/auth/me');
      const freshUser = res.user || res.data || null;
      if (res.idle_timeout_minutes) {
        setIdleTimeoutMinutes(Number(res.idle_timeout_minutes) || DEFAULT_IDLE_MINUTES);
      }
      if (freshUser) {
        localStorage.setItem('user', JSON.stringify(freshUser));
        setUser(freshUser);
      }
      return freshUser;
    } catch (err) {
      if (err.status === 401) {
        clearSession(
          err.message ||
            'Sesi Anda telah berakhir. Silakan login kembali.'
        );
      }
      return null;
    } finally {
      setLoading(false);
    }
  }, [clearSession]);

  useEffect(() => {
    refreshUser();
  }, [refreshUser]);

  // Dengarkan event sesi berakhir / wajib ganti password dari api.js & sinkronisasi antar-tab
  useEffect(() => {
    const handleSessionExpired = (event) => {
      const msg =
        event?.detail?.message ||
        'Sesi Anda telah berakhir karena tidak ada aktivitas. Silakan login kembali.';
      clearSession(msg);
    };

    const handleMustChange = () => {
      setUser((prev) => {
        if (!prev) return prev;
        const next = { ...prev, must_change_password: true };
        localStorage.setItem('user', JSON.stringify(next));
        return next;
      });
    };

    const handleStorageSync = (e) => {
      if (e.key === 'auth_logout_sync' || (e.key === 'token' && !e.newValue)) {
        setToken('');
        setUser(null);
      } else if (e.key === 'user' && e.newValue) {
        try {
          setUser(JSON.parse(e.newValue));
        } catch {
          // ignore
        }
      }
    };

    window.addEventListener('auth:session-expired', handleSessionExpired);
    window.addEventListener('auth:must-change-password', handleMustChange);
    window.addEventListener('storage', handleStorageSync);
    return () => {
      window.removeEventListener('auth:session-expired', handleSessionExpired);
      window.removeEventListener('auth:must-change-password', handleMustChange);
      window.removeEventListener('storage', handleStorageSync);
    };
  }, [clearSession]);

  const login = async (credentials) => {
    setSessionNotice('');
    const res = await api.post('/auth/login', credentials);
    if (res.session_meta?.idle_timeout_minutes) {
      setIdleTimeoutMinutes(Number(res.session_meta.idle_timeout_minutes) || DEFAULT_IDLE_MINUTES);
    }
    saveSession(res.token, res.user);
    return res;
  };

  const logout = useCallback(
    async (reason = 'logout', noticeMessage = '') => {
      try {
        await api.post('/auth/logout', { reason });
      } catch {
        // Ignore logout network error
      }
      clearSession(noticeMessage);
    },
    [clearSession]
  );

  return (
    <AuthContext.Provider
      value={{
        user,
        token,
        loading,
        idleTimeoutMinutes,
        sessionNotice,
        clearSessionNotice: () => setSessionNotice(''),
        isAuthenticated: Boolean(token && user),
        login,
        logout,
        refreshUser,
        setUser: (u) => saveSession(token, u),
      }}
    >
      {children}
    </AuthContext.Provider>
  );
}

export function useAuth() {
  const ctx = useContext(AuthContext);
  if (!ctx) {
    throw new Error('useAuth harus digunakan di dalam AuthProvider');
  }
  return ctx;
}
