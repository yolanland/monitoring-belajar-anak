import React, { useEffect, useState } from 'react';
import Layout from '../../components/Layout';
import api from '../../services/api';

export default function OrangtuaLaporan() {
  const [laporanList, setLaporanList] = useState([]);
  const [tahunList, setTahunList] = useState([]);
  const [selectedTahun, setSelectedTahun] = useState('');
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');

  const fetchLaporan = (tahun = '') => {
    setLoading(true);
    api
      .get('/orangtua/laporan', { tahun })
      .then((res) => {
        setLaporanList(res.laporanList || res.laporan || res.data?.laporanList || []);
        setTahunList(res.tahunList || res.tahun_list || res.data?.tahunList || []);
      })
      .catch((err) => {
        setError(err.message || 'Gagal memuat dokumen laporan.');
      })
      .finally(() => {
        setLoading(false);
      });
  };

  useEffect(() => {
    fetchLaporan(selectedTahun);
  }, [selectedTahun]);

  return (
    <Layout title="Laporan Perkembangan Anak">
      <div className="welcome-banner">
        <div>
          <h2>Dokumen Laporan Perkembangan 📄</h2>
          <p>
            Unduh dan periksa rekap hasil belajar berkala atau laporan resmi yang telah diunggah oleh guru pengajar.
          </p>
        </div>
      </div>

      {error && (
        <div className="alert alert-danger d-flex align-items-center gap-2 mb-4">
          <i className="fas fa-exclamation-circle" />
          <span>{error}</span>
        </div>
      )}

      {/* Filter Card */}
      <div className="theme-card mb-4">
        <div className="theme-card-body py-2">
          <div className="d-flex align-items-center justify-content-between flex-wrap gap-3">
            <div className="d-flex align-items-center gap-2">
              <label htmlFor="filterTahun" className="fw-semibold small text-dark text-nowrap mb-0">
                <i className="fas fa-filter text-success me-1" /> Filter Tahun:
              </label>
              <select
                id="filterTahun"
                className="form-select-theme"
                style={{ width: '180px' }}
                value={selectedTahun}
                onChange={(e) => setSelectedTahun(e.target.value)}
              >
                <option value="">Semua Tahun</option>
                {tahunList.map((t) => {
                  const val = t.tahun || t;
                  return (
                    <option key={val} value={val}>
                      Tahun {val}
                    </option>
                  );
                })}
              </select>
            </div>

            <span className="badge-theme badge-green">
              <i className="fas fa-file-alt" /> {laporanList.length} Dokumen Laporan
            </span>
          </div>
        </div>
      </div>

      {/* Table Card */}
      <div className="theme-card">
        <div className="theme-card-header">
          <h3 className="theme-card-title">
            <i className="fas fa-folder-open" />
            <span>Daftar Berkas Laporan Hasil Belajar</span>
          </h3>
        </div>
        <div className="theme-card-body p-0">
          {loading ? (
            <div className="text-center py-5">
              <div className="spinner-border text-success" role="status">
                <span className="visually-hidden">Loading...</span>
              </div>
              <p className="mt-2 text-muted">Memuat file laporan...</p>
            </div>
          ) : laporanList.length === 0 ? (
            <div className="text-center py-5 text-muted">
              <i className="fas fa-folder-open fs-1 text-secondary opacity-50 mb-3" />
              <h5 className="fw-bold text-dark">Belum ada dokumen laporan</h5>
              <p className="mb-0">
                Laporan evaluasi berkala ananda akan muncul di sini setelah diunggah oleh guru pengajar.
              </p>
            </div>
          ) : (
            <div className="theme-table-wrapper">
              <table className="theme-table mb-0">
                <thead>
                  <tr>
                    <th style={{ width: '60px' }}>No</th>
                    <th>Tanggal Laporan</th>
                    <th>Guru Pengajar</th>
                    <th>Nama Berkas</th>
                    <th className="text-end" style={{ width: '190px' }}>
                      Aksi Unduh / Lihat
                    </th>
                  </tr>
                </thead>
                <tbody>
                  {laporanList.map((item, idx) => {
                    const fileUrl = item.file_url || api.getLaporanFileUrl(item.file_laporan);
                    return (
                      <tr key={item.id_laporan}>
                        <td className="text-muted fw-bold">{idx + 1}</td>
                        <td className="fw-semibold text-dark">
                          {item.tanggal_laporan
                            ? new Date(item.tanggal_laporan).toLocaleDateString('id-ID', {
                                dateStyle: 'long',
                              })
                            : '-'}
                        </td>
                        <td>
                          <span className="d-inline-flex align-items-center gap-1 fw-medium text-dark">
                            <i className="fas fa-chalkboard-teacher text-success" />
                            {item.nama_guru || '-'}
                          </span>
                        </td>
                        <td>
                          <span className="text-break font-monospace small bg-light px-2 py-1 rounded">
                            <i
                              className={`fas ${
                                /\.pdf$/i.test(item.file_laporan || '')
                                  ? 'fa-file-pdf text-danger'
                                  : /\.(xlsx?|csv)$/i.test(item.file_laporan || '')
                                    ? 'fa-file-excel text-success'
                                    : /\.(docx?)$/i.test(item.file_laporan || '')
                                      ? 'fa-file-word text-primary'
                                      : /\.(png|jpe?g|webp)$/i.test(item.file_laporan || '')
                                        ? 'fa-file-image text-warning'
                                        : 'fa-file-alt text-secondary'
                              } me-1`}
                            />
                            {item.file_laporan}
                          </span>
                        </td>
                        <td className="text-end">
                          <div className="d-inline-flex gap-2">
                            <a
                              href={fileUrl}
                              target="_blank"
                              rel="noopener noreferrer"
                              className="btn-theme btn-theme-outline btn-sm-action"
                              title="Lihat Berkas"
                            >
                              <i className="fas fa-eye" />
                              <span className="d-none d-sm-inline ms-1">Lihat</span>
                            </a>
                            <a
                              href={fileUrl}
                              download
                              target="_blank"
                              rel="noopener noreferrer"
                              className="btn-theme btn-theme-orange btn-sm-action"
                              title="Unduh Berkas"
                            >
                              <i className="fas fa-download" />
                              <span className="d-none d-sm-inline ms-1">Unduh</span>
                            </a>
                          </div>
                        </td>
                      </tr>
                    );
                  })}
                </tbody>
              </table>
            </div>
          )}
        </div>
      </div>
    </Layout>
  );
}

