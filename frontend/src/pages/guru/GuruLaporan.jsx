import React, { useEffect, useState, useCallback, useMemo } from 'react';
import Layout from '../../components/Layout';
import api, { getLaporanFileUrl } from '../../services/api';
import { formatTanggalId } from '../../components/ModulHelpers';
import { sweetConfirm } from '../../utils/sweetAlert';

export default function GuruLaporan() {
  const [laporanList, setLaporanList] = useState([]);
  const [tahunList, setTahunList] = useState([]);
  const [kelasList, setKelasList] = useState([]);
  const [anakList, setAnakList] = useState([]);
  const [tahun, setTahun] = useState('');
  const [searchQuery, setSearchQuery] = useState('');
  const [loading, setLoading] = useState(true);
  const [message, setMessage] = useState({ type: '', text: '' });

  const [showUploadModal, setShowUploadModal] = useState(false);
  const [uploading, setUploading] = useState(false);
  const [formData, setFormData] = useState({
    id_kelas: '',
    id_anak: '',
    tanggal_laporan: new Date().toISOString().slice(0, 10),
    file_laporan: null,
  });

  const fetchLaporan = useCallback(async (selectedTahun = '') => {
    setLoading(true);
    try {
      const res = await api.get('/guru/laporan', { tahun: selectedTahun });
      setLaporanList(res.laporanList || res.laporan || []);
      setTahunList(res.tahunList || res.tahun_list || []);
      setKelasList(res.kelasList || res.kelas_list || []);
      setAnakList(res.anakList || res.anak_list || []);
    } catch (err) {
      setMessage({
        type: 'error',
        text: err.message || 'Gagal memuat laporan.',
      });
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    fetchLaporan('');
  }, [fetchLaporan]);

  const filteredAnakForModal = formData.id_kelas
    ? anakList.filter((a) => String(a.id_kelas) === String(formData.id_kelas))
    : anakList;

  const filteredLaporanList = useMemo(() => {
    const q = searchQuery.trim().toLowerCase();
    if (!q) return laporanList;
    return laporanList.filter(
      (item) =>
        (item.nama_anak || '').toLowerCase().includes(q) ||
        (item.nama_kelas || '').toLowerCase().includes(q) ||
        (item.tanggal_laporan || '').toLowerCase().includes(q) ||
        (item.file_laporan || '').toLowerCase().includes(q)
    );
  }, [laporanList, searchQuery]);

  const openModal = () => {
    const defaultKelas = kelasList[0]?.id_kelas || '';
    const firstAnak = anakList.find(
      (a) => String(a.id_kelas) === String(defaultKelas)
    );
    setFormData({
      id_kelas: defaultKelas,
      id_anak: firstAnak?.id_anak || '',
      tanggal_laporan: new Date().toISOString().slice(0, 10),
      file_laporan: null,
    });
    setShowUploadModal(true);
  };

  const handleUpload = async (e) => {
    e.preventDefault();
    if (!formData.file_laporan) {
      setMessage({ type: 'error', text: 'Silakan pilih file laporan.' });
      return;
    }
    setUploading(true);
    setMessage({ type: '', text: '' });

    try {
      const fd = new FormData();
      fd.append('id_kelas', formData.id_kelas);
      fd.append('id_anak', formData.id_anak);
      fd.append('tanggal_laporan', formData.tanggal_laporan);
      fd.append('file_laporan', formData.file_laporan);

      const res = await api.post('/guru/laporan', fd);
      setMessage({
        type: 'success',
        text: res.message || 'Laporan berhasil diupload.',
      });
      setShowUploadModal(false);
      fetchLaporan(tahun);
    } catch (err) {
      setMessage({
        type: 'error',
        text: err.message || 'Gagal mengupload laporan.',
      });
    } finally {
      setUploading(false);
    }
  };

  const handleDelete = async (item) => {
    const ok = await sweetConfirm({
      title: 'Hapus Laporan Perkembangan?',
      text: `Hapus laporan perkembangan "${item.nama_anak}" tanggal ${formatTanggalId(item.tanggal_laporan)}?`,
      icon: 'danger',
      confirmText: 'Ya, Hapus',
    });
    if (!ok) return;
    setMessage({ type: '', text: '' });
    try {
      const res = await api.delete(`/guru/laporan/${item.id_laporan}`);
      setMessage({
        type: 'success',
        text: res.message || 'Laporan berhasil dihapus.',
      });
      fetchLaporan(tahun);
    } catch (err) {
      setMessage({
        type: 'error',
        text: err.message || 'Gagal menghapus laporan.',
      });
    }
  };

  return (
    <Layout title="Laporan Perkembangan Anak">
      <div className="page-header-card">
        <div>
          <h1 className="page-header-title">
            <i className="fas fa-file-upload" />
            <span>Laporan Perkembangan Anak</span>
          </h1>
          <p className="page-header-desc">
            Unggah dan kelola dokumen laporan evaluasi anak didik
          </p>
        </div>

        <div className="d-flex flex-wrap align-items-center gap-2">
          <select
            className="form-select-theme"
            style={{ width: '160px' }}
            value={tahun}
            onChange={(e) => {
              setTahun(e.target.value);
              fetchLaporan(e.target.value);
            }}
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

          <button
            type="button"
            className="btn-theme btn-theme-orange"
            onClick={openModal}
          >
            <i className="fas fa-cloud-upload-alt" />
            <span>Upload Laporan Baru</span>
          </button>
        </div>
      </div>

      {message.text && (
        <div
          className={`alert ${
            message.type === 'error' ? 'alert-danger' : 'alert-success'
          } d-flex align-items-center justify-content-between`}
        >
          <span>
            <i
              className={`fas ${
                message.type === 'error'
                  ? 'fa-exclamation-circle'
                  : 'fa-check-circle'
              } me-2`}
            />
            {message.text}
          </span>
          <button
            type="button"
            className="btn-close"
            onClick={() => setMessage({ type: '', text: '' })}
          />
        </div>
      )}

      <div className="theme-card">
        <div className="theme-card-header flex-wrap gap-2">
          <h3 className="theme-card-title">
            <i className="fas fa-folder-open" />
            <span>
              Daftar Laporan Diunggah (
              {searchQuery.trim()
                ? `${filteredLaporanList.length} dari ${laporanList.length}`
                : laporanList.length}
              )
            </span>
          </h3>

          <div className="position-relative" style={{ minWidth: '260px', flex: '0 1 320px' }}>
            <i
              className="fas fa-search text-muted position-absolute top-50 translate-middle-y"
              style={{ left: '12px', pointerEvents: 'none', fontSize: '0.85rem' }}
            />
            <input
              type="text"
              className="form-control-theme"
              style={{
                paddingLeft: '34px',
                paddingRight: searchQuery ? '34px' : '12px',
              }}
              placeholder="Cari nama anak, kelas, tanggal, atau file..."
              value={searchQuery}
              onChange={(e) => setSearchQuery(e.target.value)}
            />
            {searchQuery && (
              <button
                type="button"
                className="btn btn-link text-muted position-absolute top-50 end-0 translate-middle-y py-0 px-2"
                onClick={() => setSearchQuery('')}
                aria-label="Hapus pencarian"
              >
                <i className="fas fa-times-circle" />
              </button>
            )}
          </div>
        </div>

        {loading ? (
          <div className="text-center py-5">
            <div className="spinner-border text-success mb-2" />
            <p className="text-muted mb-0">Memuat laporan...</p>
          </div>
        ) : laporanList.length === 0 ? (
          <div className="text-center py-5 text-muted">
            <i className="fas fa-file-alt fa-3x mb-3 text-success opacity-50" />
            <h5>Belum ada laporan diunggah</h5>
          </div>
        ) : filteredLaporanList.length === 0 ? (
          <div className="text-center py-5 text-muted">
            <i className="fas fa-search fa-3x mb-3 text-success opacity-50" />
            <h5>Laporan tidak ditemukan</h5>
            <p className="mb-3">
              Tidak ada laporan yang cocok dengan kata kunci &ldquo;{searchQuery}&rdquo;.
            </p>
            <button
              type="button"
              className="btn-theme btn-theme-outline btn-sm-action"
              onClick={() => setSearchQuery('')}
            >
              <i className="fas fa-undo" /> Reset Pencarian
            </button>
          </div>
        ) : (
          <div className="theme-table-wrapper">
            <table className="theme-table">
              <thead>
                <tr>
                  <th>No</th>
                  <th>Tanggal</th>
                  <th>Nama Anak</th>
                  <th>Kelas</th>
                  <th>File</th>
                  <th className="text-center">Aksi</th>
                </tr>
              </thead>
              <tbody>
                {filteredLaporanList.map((item, idx) => {
                  const fileUrl = getLaporanFileUrl(
                    item.file_laporan,
                    item.file_url
                  );
                  return (
                    <tr key={item.id_laporan}>
                      <td>{idx + 1}</td>
                      <td>
                        <span className="badge-theme badge-green">
                          {formatTanggalId(item.tanggal_laporan)}
                        </span>
                      </td>
                      <td className="fw-bold" style={{ color: '#065f46' }}>
                        {item.nama_anak}
                      </td>
                      <td>
                        <span className="badge-theme badge-dark-green">
                          {item.nama_kelas}
                        </span>
                      </td>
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
                          <button
                            type="button"
                            className="btn-theme btn-theme-danger btn-sm-action"
                            onClick={() => handleDelete(item)}
                          >
                            <i className="fas fa-trash" />
                          </button>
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

      {/* UPLOAD MODAL */}
      {showUploadModal && (
        <div
          className="theme-modal-backdrop"
          onClick={() => setShowUploadModal(false)}
        >
          <div className="theme-modal" onClick={(e) => e.stopPropagation()}>
            <div className="theme-modal-header">
              <h4>
                <i className="fas fa-cloud-upload-alt" />
                <span>Upload Laporan Perkembangan Anak</span>
              </h4>
              <button
                type="button"
                className="theme-modal-close"
                onClick={() => setShowUploadModal(false)}
              >
                <i className="fas fa-times" />
              </button>
            </div>

            <form onSubmit={handleUpload}>
              <div className="theme-modal-body">
                <div className="mb-3">
                  <label className="form-label-theme">Pilih Kelas *</label>
                  <select
                    className="form-select-theme"
                    value={formData.id_kelas}
                    onChange={(e) => {
                      const nextKelas = e.target.value;
                      const firstStudent = anakList.find(
                        (a) => String(a.id_kelas) === String(nextKelas)
                      );
                      setFormData({
                        ...formData,
                        id_kelas: nextKelas,
                        id_anak: firstStudent?.id_anak || '',
                      });
                    }}
                    required
                  >
                    <option value="">-- Pilih Kelas --</option>
                    {kelasList.map((k) => (
                      <option key={k.id_kelas} value={k.id_kelas}>
                        {k.nama_kelas}
                      </option>
                    ))}
                  </select>
                </div>

                <div className="mb-3">
                  <label className="form-label-theme">Pilih Anak Didik *</label>
                  <select
                    className="form-select-theme"
                    value={formData.id_anak}
                    onChange={(e) =>
                      setFormData({ ...formData, id_anak: e.target.value })
                    }
                    required
                  >
                    <option value="">-- Pilih Anak --</option>
                    {filteredAnakForModal.map((a) => (
                      <option key={a.id_anak} value={a.id_anak}>
                        {a.nama_anak} ({a.nama_kelas})
                      </option>
                    ))}
                  </select>
                </div>

                <div className="mb-3">
                  <label className="form-label-theme">Tanggal Laporan *</label>
                  <input
                    type="date"
                    max={new Date().toISOString().slice(0, 10)}
                    className="form-control-theme"
                    value={formData.tanggal_laporan}
                    onChange={(e) =>
                      setFormData({
                        ...formData,
                        tanggal_laporan: e.target.value,
                      })
                    }
                    required
                  />
                </div>

                <div className="mb-2">
                  <label className="form-label-theme">
                    File Laporan (PDF/DOCX/XLSX/JPG/PNG, Maks 10MB) *
                  </label>
                  <input
                    type="file"
                    accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png"
                    className="form-control-theme"
                    onChange={(e) =>
                      setFormData({
                        ...formData,
                        file_laporan: e.target.files?.[0] || null,
                      })
                    }
                    required
                  />
                </div>
              </div>

              <div className="theme-modal-footer">
                <button
                  type="button"
                  className="btn-theme btn-theme-outline"
                  onClick={() => setShowUploadModal(false)}
                >
                  Batal
                </button>
                <button
                  type="submit"
                  className="btn-theme btn-theme-orange"
                  disabled={uploading}
                >
                  <i className="fas fa-upload" />
                  <span>{uploading ? 'Mengunggah...' : 'Upload Laporan'}</span>
                </button>
              </div>
            </form>
          </div>
        </div>
      )}
    </Layout>
  );
}
