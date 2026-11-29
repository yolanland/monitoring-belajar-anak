import React, { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import Layout from '../../components/Layout';
import api from '../../services/api';
import { useAuth } from '../../context/AuthContext';

export default function OrangtuaDashboard() {
  const { user } = useAuth();
  const [data, setData] = useState({
    anak: null,
    orangtua: null,
    totalTugas: 0,
    tugas_berlangsung: 0,
    tugas_mendekati: 0,
    tugasList: [],
  });
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');

  useEffect(() => {
    let mounted = true;
    setLoading(true);
    api
      .get('/orangtua/dashboard')
      .then((res) => {
        if (!mounted) return;
        setData({
          anak: res.anak || res.data?.anak || null,
          orangtua: res.orangtua || res.data?.orangtua || null,
          totalTugas: res.totalTugas ?? res.data?.totalTugas ?? 0,
          tugas_berlangsung: res.tugas_berlangsung ?? res.data?.tugas_berlangsung ?? 0,
          tugas_mendekati: res.tugas_mendekati ?? res.data?.tugas_mendekati ?? 0,
          tugasList: res.tugasList || res.tugas || res.data?.tugasList || [],
        });
      })
      .catch((err) => {
        if (mounted) setError(err.message || 'Gagal memuat dashboard orang tua.');
      })
      .finally(() => {
        if (mounted) setLoading(false);
      });

    return () => {
      mounted = false;
    };
  }, []);

  const anak = data.anak || user || {};

  return (
    <Layout title="Dashboard Orang Tua">
      {/* Welcome Banner */}
      <div className="welcome-banner">
        <div>
          <h2>
            Selamat Datang, {data.orangtua?.nama_ortu || user?.nama || 'Orang Tua / Wali'}! 👋
          </h2>
          <p>
            Pantau perkembangan dan penugasan ananda{' '}
            <strong className="text-warning">
              {anak.nama_anak || anak.username || 'Anak'}
            </strong>{' '}
            {anak.nama_kelas ? `di ${anak.nama_kelas}` : ''} secara mudah dan real-time.
          </p>
        </div>
        <div className="d-flex gap-2 flex-wrap">
          <Link to="/orangtua/nilai-anak" className="btn-theme btn-theme-orange">
            <i className="fas fa-clipboard-check me-2" />
            Lihat Nilai Anak
          </Link>
          <Link to="/orangtua/rekomendasi" className="btn-theme btn-theme-outline">
            <i className="fas fa-puzzle-piece me-2" />
            Rekomendasi Kegiatan
          </Link>
          <Link to="/orangtua/laporan-anak" className="btn-theme btn-theme-outline">
            <i className="fas fa-file-alt me-2" />
            Laporan Perkembangan
          </Link>
        </div>
      </div>

      {error && (
        <div className="alert alert-danger d-flex align-items-center gap-2 mb-4">
          <i className="fas fa-exclamation-circle" />
          <span>{error}</span>
        </div>
      )}

      {loading ? (
        <div className="text-center py-5">
          <div className="spinner-border text-success" role="status">
            <span className="visually-hidden">Loading...</span>
          </div>
          <p className="mt-2 text-muted">Memuat data dashboard...</p>
        </div>
      ) : (
        <>
          {/* Stat Cards Grid */}
          <div className="stats-grid">
            <div className="stat-card">
              <div className="stat-icon">
                <i className="fas fa-tasks" />
              </div>
              <div className="stat-info flex-grow-1">
                <h3>{data.totalTugas}</h3>
                <p>Total Tugas Aktif</p>
                <div className="mt-2">
                  <span className="badge-theme badge-green">
                    <i className="fas fa-check-circle" /> Belum lewat deadline
                  </span>
                </div>
              </div>
            </div>

            <div className="stat-card orange">
              <div className="stat-icon">
                <i className="fas fa-spinner fa-spin" />
              </div>
              <div className="stat-info flex-grow-1">
                <h3>{data.tugas_berlangsung}</h3>
                <p>Sedang Berlangsung</p>
                <div className="mt-2">
                  <span className="badge-theme badge-orange">
                    <i className="fas fa-clock" /> Perlu diselesaikan
                  </span>
                </div>
              </div>
            </div>

            <div className="stat-card dark-green">
              <div className="stat-icon">
                <i className="fas fa-hourglass-half" />
              </div>
              <div className="stat-info flex-grow-1">
                <h3>{data.tugas_mendekati}</h3>
                <p>Mendekati Deadline</p>
                <div className="mt-2">
                  <span className="badge-theme badge-danger">
                    <i className="fas fa-fire" /> Sisa waktu ≤ 2 hari
                  </span>
                </div>
              </div>
            </div>
          </div>

          {/* Info Card: Data Ananda */}
          <div className="theme-card mb-4" style={{ borderLeft: '6px solid var(--green-light)' }}>
            <div className="theme-card-header">
              <h3 className="theme-card-title">
                <i className="fas fa-child" />
                <span>Informasi Ananda Terdaftar</span>
              </h3>
              <Link to="/orangtua/pengaturan" className="btn-theme btn-theme-outline btn-sm-action">
                <i className="fas fa-cog me-1" />
                Pengaturan Akun
              </Link>
            </div>
            <div className="theme-card-body">
              <div className="row g-4 align-items-center">
                <div className="col-auto text-center">
                  <img
                    src={anak.foto_url || api.getFotoUrl(anak.foto, 'anak')}
                    alt={anak.nama_anak}
                    style={{
                      width: '110px',
                      height: '110px',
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
                <div className="col">
                  <div className="row g-3">
                    <div className="col-md-4 col-sm-6">
                      <small className="text-muted d-block fw-semibold">Nama Lengkap</small>
                      <strong className="fs-6 text-dark">{anak.nama_anak || '-'}</strong>
                    </div>
                    <div className="col-md-4 col-sm-6">
                      <small className="text-muted d-block fw-semibold">Nama Panggilan</small>
                      <strong className="fs-6 text-dark">{anak.nama_panggilan || '-'}</strong>
                    </div>
                    <div className="col-md-4 col-sm-6">
                      <small className="text-muted d-block fw-semibold">Kelas</small>
                      <span className="badge-theme badge-green">
                        <i className="fas fa-school" /> {anak.nama_kelas || '-'}
                      </span>
                    </div>
                    <div className="col-md-4 col-sm-6">
                      <small className="text-muted d-block fw-semibold">NIK</small>
                      <strong className="fs-6 text-dark">{anak.nomor_induk || '-'}</strong>
                    </div>
                    {anak.nisn && (
                      <div className="col-md-4 col-sm-6">
                        <small className="text-muted d-block fw-semibold">NISN</small>
                        <strong className="fs-6 text-dark">{anak.nisn}</strong>
                      </div>
                    )}
                    <div className="col-md-4 col-sm-6">
                      <small className="text-muted d-block fw-semibold">Jenis Kelamin</small>
                      <span className="badge-theme badge-orange">
                        <i className={anak.jenis_kelamin?.toLowerCase() === 'perempuan' ? 'fas fa-venus' : 'fas fa-mars'} />{' '}
                        {anak.jenis_kelamin || '-'}
                      </span>
                    </div>
                    {(anak.tempat_lahir || anak.tanggal_lahir) && (
                      <div className="col-md-4 col-sm-6">
                        <small className="text-muted d-block fw-semibold">Tempat, Tanggal Lahir</small>
                        <span className="fs-6 text-dark">
                          {anak.tempat_lahir ? `${anak.tempat_lahir}, ` : ''}{anak.tanggal_lahir || ''}
                        </span>
                      </div>
                    )}
                    <div className="col-md-4 col-sm-6">
                      <small className="text-muted d-block fw-semibold">Username</small>
                      <code className="text-dark bg-light px-2 py-1 rounded fw-bold">{anak.username || '-'}</code>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>

          {/* Tugas Aktif Section */}
          <div className="theme-card">
            <div className="theme-card-header">
              <h3 className="theme-card-title">
                <i className="fas fa-list-check" />
                <span>Daftar Tugas Aktif (Belum Melewati Batas Waktu)</span>
              </h3>
              <span className="badge-theme badge-green">
                <i className="fas fa-tasks" /> {data.tugasList.length} Tugas
              </span>
            </div>
            <div className="theme-card-body">
              {data.tugasList.length === 0 ? (
                <div className="text-center py-5 text-muted">
                  <i className="fas fa-clipboard-check fs-1 text-success opacity-50 mb-3" />
                  <h5 className="fw-bold text-dark">Tidak ada tugas aktif saat ini</h5>
                  <p className="mb-0">
                    Semua penugasan kelas telah selesai atau belum ada tugas baru dari guru.
                  </p>
                </div>
              ) : (
                <div className="row g-3">
                  {data.tugasList.map((t) => {
                    const deadline = new Date(t.deadline);
                    const now = new Date();
                    const diffDays = Math.ceil((deadline - now) / (1000 * 60 * 60 * 24));
                    const isUrgent = diffDays <= 2 && diffDays >= 0;

                    return (
                      <div className="col-md-6 col-12" key={t.id_tugas}>
                        <div
                          className="p-3 rounded-3 h-100 d-flex flex-column"
                          style={{
                            background: isUrgent ? 'var(--orange-soft)' : 'var(--white)',
                            border: `2px solid ${isUrgent ? 'var(--orange-primary)' : 'var(--green-soft)'}`,
                            boxShadow: isUrgent ? '0 4px 14px rgba(249, 115, 22, 0.18)' : 'var(--shadow-sm)',
                          }}
                        >
                          <div className="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <h5 className="mb-0 fw-bold text-dark">{t.judul}</h5>
                            {isUrgent ? (
                              <span className="badge-theme badge-danger">
                                <i className="fas fa-fire me-1" /> Segera
                              </span>
                            ) : (
                              <span className="badge-theme badge-green">
                                <i className="fas fa-check" /> Aktif
                              </span>
                            )}
                          </div>
                          <p className="text-muted small mb-3 flex-grow-1">
                            {t.deskripsi || 'Tidak ada deskripsi detail tugas.'}
                          </p>
                          <div className="border-top pt-2 mt-auto d-flex justify-content-between align-items-center flex-wrap gap-2 text-muted small">
                            <span>
                              <i className="fas fa-chalkboard-teacher me-1 text-success" />
                              Guru: <strong>{t.nama_guru || 'Guru Pengampu'}</strong>
                            </span>
                            <span>
                              <i className="fas fa-clock me-1 text-danger" />
                              Deadline: <strong>{t.deadline ? new Date(t.deadline).toLocaleString('id-ID', { dateStyle: 'medium', timeStyle: 'short' }) : '-'}</strong>
                            </span>
                          </div>
                        </div>
                      </div>
                    );
                  })}
                </div>
              )}
            </div>
          </div>
        </>
      )}
    </Layout>
  );
}

