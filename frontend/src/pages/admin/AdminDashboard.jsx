import React, { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import Layout from '../../components/Layout';
import api from '../../services/api';
import { useAuth } from '../../context/AuthContext';

export default function AdminDashboard() {
  const { user } = useAuth();
  const [stats, setStats] = useState({
    jumlahGuru: 0,
    jumlahOrtu: 0,
    jumlahAnak: 0,
    jumlahKelas: 0,
    jumlahKegiatan: 0,
    pendingPasswordResets: 0,
  });
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');

  useEffect(() => {
    let mounted = true;
    setLoading(true);
    api
      .get('/admin/dashboard')
      .then((res) => {
        if (!mounted) return;
        setStats({
          jumlahGuru: res.jumlahGuru ?? res.data?.jumlahGuru ?? 0,
          jumlahOrtu: res.jumlahOrtu ?? res.data?.jumlahOrtu ?? 0,
          jumlahAnak: res.jumlahAnak ?? res.data?.jumlahAnak ?? 0,
          jumlahKelas: res.jumlahKelas ?? res.data?.jumlahKelas ?? 0,
          jumlahKegiatan: res.jumlahKegiatan ?? res.data?.jumlahKegiatan ?? 0,
          pendingPasswordResets:
            res.pendingPasswordResets ?? res.data?.pendingPasswordResets ?? 0,
        });
      })
      .catch((err) => {
        if (mounted) setError(err.message || 'Gagal memuat data dashboard.');
      })
      .finally(() => {
        if (mounted) setLoading(false);
      });
    return () => {
      mounted = false;
    };
  }, []);

  const cards = [
    {
      label: 'Total Guru',
      value: stats.jumlahGuru,
      icon: 'fas fa-chalkboard-teacher',
      to: '/admin/guru',
      variant: '',
      badge: 'Kelola Guru',
    },
    {
      label: 'Total Orang Tua',
      value: stats.jumlahOrtu,
      icon: 'fas fa-user-friends',
      to: '/admin/orangtua',
      variant: 'orange',
      badge: 'Kelola Orang Tua',
    },
    {
      label: 'Total Anak Didik',
      value: stats.jumlahAnak,
      icon: 'fas fa-child',
      to: '/admin/anak',
      variant: 'dark-green',
      badge: 'Kelola Anak',
    },
    {
      label: 'Total Kelas',
      value: stats.jumlahKelas,
      icon: 'fas fa-school',
      to: '/admin/kelas',
      variant: '',
      badge: 'Kelola Kelas',
    },
    {
      label: 'Kegiatan Pembelajaran',
      value: stats.jumlahKegiatan,
      icon: 'fas fa-puzzle-piece',
      to: '/admin/kegiatan',
      variant: 'orange',
      badge: 'Kelola Kegiatan',
    },
  ];

  return (
    <Layout title="Dashboard Admin">
      <div className="welcome-banner">
        <div>
          <h2>Selamat Datang, {user?.nama || 'Administrator'}! 👋</h2>
          <p>
            Kelola data guru, orang tua, anak didik, kelas, dan kegiatan
            pembelajaran TKA PAUDQU Nurul Yaqin.
          </p>
        </div>
      </div>

      {error && (
        <div className="alert alert-danger d-flex align-items-center gap-2">
          <i className="fas fa-exclamation-triangle" />
          <span>{error}</span>
        </div>
      )}

      {!loading && stats.pendingPasswordResets > 0 && (
        <div
          className="alert alert-warning d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4"
          role="alert"
        >
          <div className="d-flex align-items-center gap-2">
            <i className="fas fa-key text-warning fs-5" />
            <span>
              Ada <strong>{stats.pendingPasswordResets}</strong> permintaan reset password dari Guru
              atau Orang Tua yang menunggu verifikasi Admin.
            </span>
          </div>
          <Link
            to="/admin/pengaturan?tab=reset-password"
            className="btn btn-sm btn-warning fw-semibold"
          >
            <i className="fas fa-arrow-right me-1" /> Tinjau Sekarang
          </Link>
        </div>
      )}

      {loading ? (
        <div className="theme-card text-center py-5">
          <div className="spinner-border text-success mb-2" role="status" />
          <p className="text-muted mb-0">Memuat ringkasan data...</p>
        </div>
      ) : (
        <div className="stats-grid">
          {cards.map((card) => (
            <Link
              to={card.to}
              key={card.label}
              className={`stat-card ${card.variant}`}
            >
              <div className="stat-icon">
                <i className={card.icon} />
              </div>
              <div className="stat-info flex-grow-1">
                <h3>{card.value}</h3>
                <p>{card.label}</p>
                <div className="mt-2">
                  <span
                    className={`badge-theme ${
                      card.variant === 'orange' ? 'badge-orange' : 'badge-green'
                    }`}
                  >
                    {card.badge} <i className="fas fa-arrow-right ms-1" />
                  </span>
                </div>
              </div>
            </Link>
          ))}
        </div>
      )}
    </Layout>
  );
}
