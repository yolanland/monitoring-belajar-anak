import React, { useState, useEffect, useMemo } from 'react';
import { Link } from 'react-router-dom';
import api from '../../services/api';
import {
  KesulitanBadge,
  ScoreBar,
  formatWaktuId,
} from '../ModulHelpers';
import { formatPreferensi } from '../modul5/SpkStatusBadges';

export default function RingkasanKegiatanDetailModal({
  isOpen,
  kegiatanItem,
  kelasInfo,
  periodeInfo,
  highlightQuery = '',
  onClose,
}) {
  const [detailData, setDetailData] = useState(null);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState('');
  const [showPanduan, setShowPanduan] = useState(false);
  const [childSearch, setChildSearch] = useState('');

  useEffect(() => {
    if (!isOpen || !kegiatanItem) {
      setDetailData(null);
      setError('');
      setShowPanduan(false);
      setChildSearch('');
      return;
    }

    let cancelled = false;
    setDetailData(kegiatanItem);
    setError('');

    if (kelasInfo?.id_kelas && kegiatanItem.id_aspek && kegiatanItem.id_kegiatan) {
      setLoading(true);
      const params = {
        id_kelas: kelasInfo.id_kelas,
        id_aspek: kegiatanItem.id_aspek,
        id_kegiatan: kegiatanItem.id_kegiatan,
      };
      if (periodeInfo?.tahun_ajaran) params.tahun_ajaran = periodeInfo.tahun_ajaran;
      if (periodeInfo?.semester) params.semester = periodeInfo.semester;
      if (periodeInfo?.id_periode) params.id_periode = periodeInfo.id_periode;

      api
        .get('/guru/modul6/ringkasan-kelas/detail', params)
        .then((res) => {
          if (!cancelled && res.kegiatan) {
            setDetailData(res.kegiatan);
          }
        })
        .catch((err) => {
          if (!cancelled) {
            setError(err.message || 'Gagal memuat ulang detail kegiatan.');
          }
        })
        .finally(() => {
          if (!cancelled) setLoading(false);
        });
    }

    return () => {
      cancelled = true;
    };
  }, [isOpen, kegiatanItem, kelasInfo, periodeInfo]);

  const activeItem = detailData || kegiatanItem;
  const rawAnakList = useMemo(() => activeItem?.daftar_anak || [], [activeItem]);

  const filteredAnakList = useMemo(() => {
    const q = childSearch.trim().toLowerCase();
    if (!q) return rawAnakList;
    return rawAnakList.filter(
      (a) =>
        (a.nama_anak || '').toLowerCase().includes(q) ||
        (a.nama_panggilan || '').toLowerCase().includes(q) ||
        (a.nomor_induk || '').toLowerCase().includes(q)
    );
  }, [rawAnakList, childSearch]);

  if (!isOpen || !activeItem) return null;

  const highlightLower = highlightQuery.trim().toLowerCase();
  const hasPanduan = Boolean(
    activeItem.tujuan_pembelajaran ||
      activeItem.alat_bahan ||
      activeItem.langkah_pelaksanaan ||
      activeItem.hasil_diharapkan
  );

  return (
    <div className="theme-modal-backdrop" onClick={onClose}>
      <div
        className="theme-modal"
        style={{ maxWidth: '920px', width: '96%' }}
        onClick={(e) => e.stopPropagation()}
      >
        <div className="theme-modal-header">
          <h4>
            <i className="fas fa-users" /> Detail Anak Penerima Rekomendasi Kegiatan
          </h4>
          <button
            type="button"
            className="theme-modal-close"
            aria-label="Tutup modal detail kegiatan"
            onClick={onClose}
          >
            <i className="fas fa-times" />
          </button>
        </div>

        <div className="theme-modal-body" style={{ maxHeight: '78vh', overflowY: 'auto' }}>
          {/* RINGKASAN KEGIATAN & KONTEKS */}
          <div
            className="p-3 rounded-3 border mb-3"
            style={{ background: 'var(--green-bg)', borderColor: 'var(--green-soft)' }}
          >
            <div className="d-flex flex-wrap justify-content-between align-items-start gap-2">
              <div>
                <div className="d-flex flex-wrap align-items-center gap-2 mb-1">
                  <span className="badge-theme badge-green">
                    <i className="fas fa-layer-group" /> {activeItem.nama_aspek || 'Aspek Perkembangan'}
                  </span>
                  <KesulitanBadge tingkat={activeItem.tingkat_kesulitan} />
                </div>
                <h5 className="fw-bold text-dark mb-1 mt-1">{activeItem.nama_kegiatan}</h5>
                {activeItem.deskripsi_kegiatan && (
                  <p className="small text-muted mb-0">{activeItem.deskripsi_kegiatan}</p>
                )}
              </div>
              <div className="text-md-end">
                <div
                  className="px-3 py-2 rounded-3 bg-white border text-center"
                  style={{ minWidth: '130px' }}
                >
                  <div className="fs-4 fw-bold text-success lh-1">
                    {activeItem.jumlah_anak ?? rawAnakList.length}
                  </div>
                  <div className="small text-muted fw-semibold mt-1">Anak Direkomendasikan</div>
                </div>
              </div>
            </div>

            <div className="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3 pt-2 border-top small text-muted">
              <div className="d-flex flex-wrap gap-3">
                <span>
                  <i className="fas fa-school text-success me-1" />
                  Kelas: <strong className="text-dark">{kelasInfo?.nama_kelas || '-'}</strong>
                </span>
                <span>
                  <i className="fas fa-calendar-alt text-success me-1" />
                  Tahun Ajaran: <strong className="text-dark">{periodeInfo?.tahun_ajaran || '-'}</strong>
                </span>
                <span>
                  <i className="fas fa-book-reader text-success me-1" />
                  Semester: <strong className="text-dark">{periodeInfo?.semester || '-'}</strong>
                </span>
                {activeItem.rata_rata_preferensi !== null &&
                  activeItem.rata_rata_preferensi !== undefined && (
                    <span>
                      <i className="fas fa-chart-line text-success me-1" />
                      Rata-rata Preferensi SAW:{' '}
                      <strong className="text-dark">
                        {formatPreferensi(activeItem.rata_rata_preferensi)}
                      </strong>
                    </span>
                  )}
              </div>

              {hasPanduan && (
                <button
                  type="button"
                  className="btn btn-sm btn-outline-success py-1 px-2"
                  onClick={() => setShowPanduan((prev) => !prev)}
                >
                  <i className={`fas ${showPanduan ? 'fa-chevron-up' : 'fa-book-open'} me-1`} />
                  {showPanduan ? 'Sembunyikan Panduan' : 'Lihat Panduan Kegiatan'}
                </button>
              )}
            </div>

            {showPanduan && hasPanduan && (
              <div className="mt-3 p-3 rounded-3 bg-white border small">
                <div className="row g-3">
                  {activeItem.tujuan_pembelajaran && (
                    <div className="col-md-6">
                      <div className="fw-bold text-dark mb-1">Tujuan Pembelajaran</div>
                      <div className="text-muted">{activeItem.tujuan_pembelajaran}</div>
                    </div>
                  )}
                  {activeItem.alat_bahan && (
                    <div className="col-md-6">
                      <div className="fw-bold text-dark mb-1">Alat & Bahan</div>
                      <div className="text-muted">{activeItem.alat_bahan}</div>
                    </div>
                  )}
                  {activeItem.langkah_pelaksanaan && (
                    <div className="col-md-6">
                      <div className="fw-bold text-dark mb-1">Langkah Pelaksanaan</div>
                      <div className="text-muted" style={{ whiteSpace: 'pre-line' }}>
                        {activeItem.langkah_pelaksanaan}
                      </div>
                    </div>
                  )}
                  {activeItem.hasil_diharapkan && (
                    <div className="col-md-6">
                      <div className="fw-bold text-dark mb-1">Hasil yang Diharapkan</div>
                      <div className="text-muted">{activeItem.hasil_diharapkan}</div>
                    </div>
                  )}
                </div>
              </div>
            )}
          </div>

          {error && (
            <div className="alert alert-warning small py-2 mb-3">
              <i className="fas fa-exclamation-triangle me-1" /> {error}
            </div>
          )}

          {/* PENCARIAN ANAK DI DALAM MODAL */}
          <div className="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div className="fw-bold text-dark">
              Daftar Nama Anak ({filteredAnakList.length}
              {childSearch.trim() ? ` dari ${rawAnakList.length}` : ''} Anak)
              {loading && (
                <span className="ms-2 small text-muted fw-normal">
                  <span className="spinner-border spinner-border-sm me-1" />
                  Menyinkronkan...
                </span>
              )}
            </div>
            {rawAnakList.length > 3 && (
              <div style={{ minWidth: '240px' }}>
                <input
                  type="text"
                  className="form-control-theme py-1"
                  placeholder="Filter nama anak..."
                  value={childSearch}
                  onChange={(e) => setChildSearch(e.target.value)}
                />
              </div>
            )}
          </div>

          {filteredAnakList.length === 0 ? (
            <div className="text-center py-4 text-muted small">
              Tidak ada nama anak yang cocok dengan pencarian.
            </div>
          ) : (
            <div className="table-responsive">
              <table className="theme-table mb-0">
                <thead>
                  <tr>
                    <th style={{ width: '48px' }}>No</th>
                    <th>Nama Anak</th>
                    <th style={{ width: '165px' }}>Skor Aspek</th>
                    <th style={{ width: '125px' }}>Preferensi SAW</th>
                    <th>Alasan Rekomendasi</th>
                    <th style={{ width: '110px' }} className="text-center">
                      Aksi
                    </th>
                  </tr>
                </thead>
                <tbody>
                  {filteredAnakList.map((anak, idx) => {
                    const isHighlighted =
                      highlightLower !== '' &&
                      ((anak.nama_anak || '').toLowerCase().includes(highlightLower) ||
                        (anak.nama_panggilan || '').toLowerCase().includes(highlightLower) ||
                        (anak.nomor_induk || '').toLowerCase().includes(highlightLower));

                    return (
                      <tr
                        key={anak.id_anak}
                        style={
                          isHighlighted
                            ? { backgroundColor: '#ecfdf5' }
                            : undefined
                        }
                      >
                        <td className="fw-semibold text-muted">{idx + 1}</td>
                        <td>
                          <div className="fw-bold text-dark d-flex align-items-center gap-2 flex-wrap">
                            <span>{anak.nama_anak}</span>
                            {isHighlighted && (
                              <span className="badge bg-success-subtle text-success border border-success-subtle">
                                Cocok Pencarian
                              </span>
                            )}
                          </div>
                          <div className="small text-muted">
                            {anak.nomor_induk ? `NIK: ${anak.nomor_induk}` : ''}
                            {anak.nomor_induk && anak.nama_panggilan ? ' • ' : ''}
                            {anak.nama_panggilan ? `Panggilan: ${anak.nama_panggilan}` : ''}
                          </div>
                          {anak.dihitung_pada && (
                            <div className="text-muted" style={{ fontSize: '0.75rem' }}>
                              Final SPK: {formatWaktuId(anak.dihitung_pada)}
                            </div>
                          )}
                        </td>
                        <td>
                          <ScoreBar nilai={anak.skor_perkembangan_anak} />
                        </td>
                        <td>
                          <span className="badge-theme badge-green">
                            {formatPreferensi(anak.nilai_preferensi)}
                          </span>
                        </td>
                        <td className="small text-muted">
                          {anak.alasan_rekomendasi || '-'}
                        </td>
                        <td className="text-center">
                          <Link
                            to={`/guru/rekomendasi?id_anak=${anak.id_anak}${
                              periodeInfo?.id_periode ? `&id_periode=${periodeInfo.id_periode}` : ''
                            }`}
                            className="btn-theme btn-theme-outline btn-sm-action"
                            onClick={onClose}
                            title="Lihat hasil rekomendasi SPK lengkap anak"
                          >
                            <i className="fas fa-external-link-alt" /> SPK
                          </Link>
                        </td>
                      </tr>
                    );
                  })}
                </tbody>
              </table>
            </div>
          )}
        </div>

        <div className="theme-modal-footer">
          <button type="button" className="btn-theme btn-theme-outline" onClick={onClose}>
            Tutup
          </button>
        </div>
      </div>
    </div>
  );
}
