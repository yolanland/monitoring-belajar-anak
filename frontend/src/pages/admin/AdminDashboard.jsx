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
            Kelola data master guru, orang tua, anak didik, kelas, dan bank
            kegiatan pembelajaran tiap tahun ajaran PAUDQU Nurul Yaqin.
          </p>
        </div>
        <div className="d-flex gap-2 flex-wrap">
          <Link to="/admin/kegiatan" className="btn-theme btn-theme-orange">
            <i className="fas fa-puzzle-piece" />
            <span>Bank Kegiatan</span>
          </Link>
          <Link to="/admin/anak" className="btn-theme btn-theme-outline">
            <i className="fas fa-child" />
            <span>Data Anak ({stats.jumlahAnak})</span>
          </Link>
        </div>
      </div>

      {error && (
        <div className="alert alert-danger d-flex align-items-center gap-2">
          <i className="fas fa-exclamation-triangle" />
          <span>{error}</span>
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

      <div className="theme-card">
        <div className="theme-card-header">
          <h3 className="theme-card-title">
            <i className="fas fa-compass" />
            <span>Akses Cepat Manajemen Data Master</span>
          </h3>
        </div>
        <div className="info-grid-cards">
          <Link to="/admin/guru" className="info-box-item">
            <div className="info-box-label">Manajemen Pengajar</div>
            <div className="info-box-value">
              <i className="fas fa-chalkboard-teacher me-2 text-success" />
              Data Guru & Wali Kelas
            </div>
          </Link>
          <Link to="/admin/orangtua" className="info-box-item orange">
            <div className="info-box-label">Manajemen Wali Murid</div>
            <div className="info-box-value">
              <i className="fas fa-user-friends me-2" style={{ color: '#ea580c' }} />
              Data Orang Tua Siswa
            </div>
          </Link>
          <Link to="/admin/anak" className="info-box-item">
            <div className="info-box-label">Manajemen Siswa</div>
            <div className="info-box-value">
              <i className="fas fa-child me-2 text-success" />
              Data Anak & Akun Login
            </div>
          </Link>
          <Link to="/admin/kelas" className="info-box-item orange">
            <div className="info-box-label">Akademik & Rombel</div>
            <div className="info-box-value">
              <i
                className="fas fa-school me-2"
                style={{ color: '#ea580c' }}
              />
              Data Kelas & Wali
            </div>
          </Link>
          <Link to="/admin/kegiatan" className="info-box-item">
            <div className="info-box-label">Bank Pembelajaran</div>
            <div className="info-box-value">
              <i className="fas fa-puzzle-piece me-2 text-success" />
              Kelola Kegiatan & Semester
            </div>
          </Link>
        </div>
      </div>
    </Layout>
  );
}
