import React, { useEffect, useState, useCallback } from 'react';
import Layout from '../../components/Layout';
import api, { getLaporanFileUrl } from '../../services/api';

export default function AdminLaporan() {
  const [laporanList, setLaporanList] = useState([]);
  const [tahunList, setTahunList] = useState([]);
  const [tahun, setTahun] = useState('');
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');

  const fetchLaporan = useCallback(async (selectedTahun = '') => {
    setLoading(true);
    setError('');
    try {
      const res = await api.get('/admin/laporan', { tahun: selectedTahun });
      setLaporanList(
        res.laporan ||
          res.laporan_list ||
          (Array.isArray(res.data) ? res.data : [])
      );
      if (res.tahun_list || res.tahunList) {
        setTahunList(res.tahun_list || res.tahunList);
      }
    } catch (err) {
      setError(err.message || 'Gagal memuat data laporan.');
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    fetchLaporan('');
  }, [fetchLaporan]);

  const handleYearChange = (e) => {
    const val = e.target.value;
    setTahun(val);
    fetchLaporan(val);
  };

  return (
    <Layout title="Data Laporan Perkembangan">
      <div className="page-header-card">
        <div>
          <h1 className="page-header-title">
            <i className="fas fa-file-alt" />
            <span>Arsip Laporan Perkembangan Anak</span>
          </h1>
          <p className="page-header-desc">
            Pantau dan unduh dokumen laporan perkembangan anak yang diunggah oleh
            guru
          </p>
        </div>

        <div className="d-flex align-items-center gap-2">
          <span className="fw-bold small" style={{ color: '#065f46' }}>
            Filter Tahun:
          </span>
          <select
            className="form-select-theme"
            value={tahun}
            onChange={handleYearChange}
            style={{ width: '170px' }}
          >
            <option value="">Semua Tahun</option>
            {tahunList.map((t, i) => {
              const yr = typeof t === 'object' ? t.tahun : t;
              return (
                <option key={yr || i} value={yr}>
                  Tahun {yr}
                </option>
              );
            })}
          </select>
        </div>
      </div>

      {error && (
        <div className="alert alert-danger d-flex align-items-center gap-2">
          <i className="fas fa-exclamation-triangle" />
          <span>{error}</span>
        </div>
      )}

      <div className="theme-card">
        <div className="theme-card-header">
          <h3 className="theme-card-title">
            <i className="fas fa-folder-open" />
            <span>
              Daftar Laporan ({laporanList.length}){' '}
              {tahun ? `— Tahun ${tahun}` : '— Semua Tahun'}
            </span>
          </h3>
        </div>

        {loading ? (
          <div className="text-center py-5">
            <div className="spinner-border text-success mb-2" />
            <p className="text-muted mb-0">Memuat data laporan...</p>
          </div>
        ) : laporanList.length === 0 ? (
          <div className="text-center py-5 text-muted">
            <i className="fas fa-file-excel fa-3x mb-3 text-success opacity-50" />
            <h5>Tidak ada laporan ditemukan</h5>
          </div>
        ) : (
          <div className="theme-table-wrapper">
            <table className="theme-table">
              <thead>
                <tr>
                  <th>No</th>
                  <th>Tanggal Laporan</th>
                  <th>Nama Anak</th>
                  <th>Kelas</th>
                  <th>Guru Pengunggah</th>
                  <th>File Laporan</th>
                  <th className="text-center">Aksi</th>
                </tr>
              </thead>
              <tbody>
                {laporanList.map((item, idx) => {
                  const fileUrl = getLaporanFileUrl(
                    item.file_laporan,
                    item.file_url
                  );
                  return (
                    <tr key={item.id_laporan || idx}>
                      <td>{idx + 1}</td>
                      <td>
                        <span className="badge-theme badge-green">
                          <i className="fas fa-calendar-day" />{' '}
                          {item.tanggal_laporan}
                        </span>
                      </td>
                      <td className="fw-bold" style={{ color: '#065f46' }}>
                        {item.nama_anak || '-'}
                      </td>
                      <td>
                        <span className="badge-theme badge-dark-green">
                          {item.nama_kelas || '-'}
                        </span>
                      </td>
                      <td>{item.nama_guru || '-'}</td>
                      <td>
                        <small className="text-muted">{item.file_laporan}</small>
                      </td>
                      <td className="text-center">
                        <div className="d-inline-flex gap-1">
                          <a
                            href={fileUrl}
                            target="_blank"
                            rel="noreferrer"
                            className="btn-theme btn-theme-green btn-sm-action"
                          >
                            <i className="fas fa-eye" /> Lihat
                          </a>
                          <a
                            href={fileUrl}
                            download
                            className="btn-theme btn-theme-orange btn-sm-action"
                          >
                            <i className="fas fa-download" /> Unduh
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
    </Layout>
  );
}
