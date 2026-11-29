import React, { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import Layout from '../../components/Layout';
import api from '../../services/api';
import { useAuth } from '../../context/AuthContext';

export default function GuruDashboard() {
  const { user } = useAuth();
  const [stats, setStats] = useState({
    totalKelas: 0,
    totalAnak: 0,
    totalTugas: 0,
    totalPenilaian: 0,
    totalLaporan: 0,
    kelasList: [],
  });
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');

  useEffect(() => {
    let mounted = true;
    setLoading(true);
    api
      .get('/guru/dashboard')
      .then((res) => {
        if (!mounted) return;
        setStats({
          totalKelas: res.totalKelas ?? res.data?.totalKelas ?? 0,
          totalAnak: res.totalAnak ?? res.data?.totalAnak ?? 0,
          totalTugas: res.totalTugas ?? res.data?.totalTugas ?? 0,
          totalPenilaian: res.totalPenilaian ?? res.data?.totalPenilaian ?? 0,
          totalLaporan: res.totalLaporan ?? res.data?.totalLaporan ?? 0,
          kelasList: res.kelasList || res.data?.kelasList || [],
        });
      })
      .catch((err) => {
        if (mounted) setError(err.message || 'Gagal memuat dashboard guru.');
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
      label: 'Kelas Saya',
      value: stats.totalKelas,
      icon: 'fas fa-school',
      to: '/guru/kelas-guru',
      variant: '',
      badge: 'Lihat Kelas',
    },
    {
      label: 'Total Anak Didik',
      value: stats.totalAnak,
      icon: 'fas fa-child',
      to: '/guru/kelas-guru',
      variant: 'orange',
      badge: 'Daftar Anak',
    },
    {
      label: 'Tugas Anak',
      value: stats.totalTugas,
      icon: 'fas fa-tasks',
      to: '/guru/tugas-anak',
      variant: 'dark-green',
      badge: 'Kelola Tugas',
    },
    {
      label: 'Total Penilaian',
      value: stats.totalPenilaian,
      icon: 'fas fa-clipboard-check',
      to: '/guru/penilaian',
      variant: 'orange',
      badge: 'Input Nilai',
    },
    {
      label: 'Laporan Diunggah',
      value: stats.totalLaporan,
      icon: 'fas fa-file-upload',
      to: '/guru/laporan-guru',
      variant: '',
      badge: 'Kelola Laporan',
    },
  ];

  return (
    <Layout title="Dashboard Guru">
      <div className="welcome-banner">
        <div>
          <h2>Selamat Datang, {user?.nama || 'Guru'}! 🌟</h2>
          <p>
            Pantau dan input perkembangan nilai Umum, IQRO, ABACAGA, serta
            tugas dan laporan anak didik Anda.
          </p>
        </div>
        <div className="d-flex gap-2 flex-wrap">
          <Link to="/guru/penilaian" className="btn-theme btn-theme-orange">
            <i className="fas fa-plus-circle" />
            <span>Input Penilaian</span>
          </Link>
          <Link to="/guru/tugas-anak" className="btn-theme btn-theme-outline">
            <i className="fas fa-tasks" />
            <span>Buat Tugas</span>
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
          <div className="spinner-border text-success mb-2" />
          <p className="text-muted mb-0">Memuat data dashboard...</p>
        </div>
      ) : (
        <>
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
                        card.variant === 'orange'
                          ? 'badge-orange'
                          : 'badge-green'
                      }`}
                    >
                      {card.badge} <i className="fas fa-arrow-right ms-1" />
                    </span>
                  </div>
                </div>
              </Link>
            ))}
          </div>

          <div className="theme-card">
            <div className="theme-card-header">
              <h3 className="theme-card-title">
                <i className="fas fa-chalkboard" />
                <span>Kelas yang Anda Ajar ({stats.kelasList.length})</span>
              </h3>
            </div>

            {stats.kelasList.length === 0 ? (
              <p className="text-muted mb-0">
                Anda belum ditugaskan ke kelas mana pun oleh Admin.
              </p>
            ) : (
              <div className="info-grid-cards">
                {stats.kelasList.map((k) => (
                  <Link
                    key={k.id_kelas}
                    to={`/guru/penilaian?kelas=${k.id_kelas}`}
                    className="info-box-item"
                  >
                    <div className="info-box-label">Kelas Aktif</div>
                    <div className="info-box-value d-flex align-items-center justify-content-between">
                      <span>
                        <i className="fas fa-school me-2 text-success" />
                        {k.nama_kelas}
                      </span>
                      <span className="badge-theme badge-orange">Nilai</span>
                    </div>
                  </Link>
                ))}
              </div>
            )}
          </div>
        </>
      )}
    </Layout>
  );
}
