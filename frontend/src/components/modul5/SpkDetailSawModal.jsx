import React, { useState, useEffect } from 'react';
import { formatTanggalId, formatWaktuId, KesulitanBadge } from '../ModulHelpers';
import {
  formatPreferensi,
  formatAngkaSaw,
  formatKodeVersi,
  StatusAspekBadge,
  PemicuLabel,
} from './SpkStatusBadges';

export default function SpkDetailSawModal({ perhitungan, initialAspectId = null, onClose }) {
  const hasilAspek = perhitungan?.hasil_aspek || [];
  const kriteriaList = perhitungan?.kriteria_bobot || [];
  const [selectedAspekId, setSelectedAspekId] = useState(
    initialAspectId ? Number(initialAspectId) : hasilAspek[0]?.id_aspek || null
  );

  useEffect(() => {
    if (initialAspectId) {
      setSelectedAspekId(Number(initialAspectId));
    } else if (hasilAspek.length > 0 && !selectedAspekId) {
      setSelectedAspekId(hasilAspek[0].id_aspek);
    }
  }, [initialAspectId, hasilAspek, selectedAspekId]);

  if (!perhitungan) return null;

  const activeAspek =
    hasilAspek.find((a) => Number(a.id_aspek) === Number(selectedAspekId)) || hasilAspek[0] || null;
  const kandidatRows = activeAspek?.kandidat_alternatif || [];

  return (
    <div className="theme-modal-backdrop" onClick={onClose}>
      <div
        className="theme-modal"
        style={{ maxWidth: '1040px', width: '96%' }}
        onClick={(e) => e.stopPropagation()}
      >
        <div className="theme-modal-header">
          <h4>
            <i className="fas fa-calculator" /> Detail Perhitungan Metode SAW
          </h4>
          <button
            type="button"
            className="theme-modal-close"
            aria-label="Tutup modal detail SAW"
            onClick={onClose}
          >
            <i className="fas fa-times" />
          </button>
        </div>

        <div className="theme-modal-body" style={{ maxHeight: '78vh', overflowY: 'auto' }}>
          {/* RINGKASAN ANAK & SNAPSHOT */}
          <div className="row g-3 mb-3">
            <div className="col-md-6">
              <div className="p-3 rounded-3 border" style={{ background: '#f8fafc' }}>
                <div className="small text-muted fw-semibold mb-1">Identitas Perhitungan</div>
                <div className="fw-bold text-dark fs-6">
                  {perhitungan.nama_anak_snapshot || '-'}
                </div>
                <div className="small text-muted mt-1">
                  Kelas: <strong className="text-dark">{perhitungan.nama_kelas_snapshot || '-'}</strong> |{' '}
                  Semester: <strong className="text-dark">{perhitungan.nama_periode_snapshot || '-'}</strong>
                </div>
                <div className="small text-muted mt-1">
                  Tanggal Penilaian:{' '}
                  <strong className="text-dark">{formatTanggalId(perhitungan.tanggal_nilai)}</strong>{' '}
                  (Versi {perhitungan.versi_penilaian || 1})
                </div>
              </div>
            </div>
            <div className="col-md-6">
              <div className="p-3 rounded-3 border" style={{ background: '#f8fafc' }}>
                <div className="small text-muted fw-semibold mb-1">Info Konfigurasi & Waktu Hitung</div>
                <div className="small text-dark">
                  Versi Konfigurasi: <strong>{formatKodeVersi(perhitungan.kode_versi_konfigurasi)}</strong>
                  {perhitungan.nama_konfigurasi ? ` — ${perhitungan.nama_konfigurasi}` : ''}
                </div>
                <div className="small text-muted mt-1">
                  Waktu Hitung: <strong className="text-dark">{formatWaktuId(perhitungan.dihitung_pada)}</strong>
                </div>
                <div className="small text-muted mt-1">
                  Pemicu: <strong className="text-dark"><PemicuLabel pemicu={perhitungan.pemicu} /></strong>
                </div>
              </div>
            </div>
          </div>

          {/* PENJELASAN RUMUS SAW */}
          <div
            className="p-3 rounded-3 border mb-3"
            style={{ background: 'var(--green-bg)', borderColor: 'var(--green-soft)' }}
          >
            <div className="fw-bold text-dark small mb-2">
              <i className="fas fa-book-open text-success me-2" />
              Panduan Singkat Pembacaan Rumus SAW (Simple Additive Weighting)
            </div>
            <div className="row g-2 small text-dark">
              <div className="col-md-4">
                <strong>1. Normalisasi Benefit:</strong> Nilai awal / nilai tertinggi (
                <code>Xij / max</code>). Semakin tinggi nilai alternatif, semakin baik.
              </div>
              <div className="col-md-4">
                <strong>2. Normalisasi Cost:</strong> Nilai terendah / nilai awal (
                <code>min / Xij</code>). Semakin rendah nilai awal, semakin baik.
              </div>
              <div className="col-md-4">
                <strong>3. Nilai Preferensi (Vi):</strong> Jumlah <code>(Bobot × Rij)</code>. Nilai{' '}
                <strong>Vi tertinggi</strong> menjadi kandidat terbaik pada aspek tersebut.
              </div>
            </div>
          </div>

          {/* TABEL BOBOT KRITERIA SNAPSHOT */}
          {kriteriaList.length > 0 && (
            <div className="mb-3">
              <div className="small fw-bold text-muted mb-2">
                Kriteria & Bobot yang Digunakan
              </div>
              <div className="d-flex flex-wrap gap-2">
                {kriteriaList.map((kr) => (
                  <div
                    key={kr.kode_kriteria}
                    className="px-3 py-2 rounded-3 border bg-white small"
                  >
                    <span className="fw-bold text-dark">{kr.kode_kriteria}</span> — {kr.nama_kriteria}{' '}
                    <span
                      className={`badge-theme ms-1 ${
                        kr.jenis_kriteria === 'cost' ? 'badge-orange' : 'badge-green'
                      }`}
                    >
                      {kr.jenis_kriteria === 'cost' ? 'Cost' : 'Benefit'} {Number(kr.bobot_persen)}%
                    </span>
                  </div>
                ))}
              </div>
            </div>
          )}

          {/* PILIHAN ASPEK PERKEMBANGAN */}
          {hasilAspek.length > 0 && (
            <div className="mb-3">
              <div className="small fw-bold text-muted mb-2">
                Pilih Aspek Perkembangan untuk Melihat Matriks Kandidat
              </div>
              <div className="d-flex flex-wrap gap-2">
                {hasilAspek.map((aspek) => {
                  const isCurrent = Number(aspek.id_aspek) === Number(activeAspek?.id_aspek);
                  return (
                    <button
                      key={aspek.id_aspek}
                      type="button"
                      className={`btn-theme ${isCurrent ? 'btn-theme-dark-green' : 'btn-theme-outline'}`}
                      style={{ padding: '6px 12px', fontSize: '0.82rem' }}
                      onClick={() => setSelectedAspekId(aspek.id_aspek)}
                    >
                      <span>{aspek.nama_aspek_snapshot}</span>
                      <span className="ms-1 opacity-75">({aspek.skor_perkembangan_anak})</span>
                    </button>
                  );
                })}
              </div>
            </div>
          )}

          {/* DETAIL ASPEK AKTIF & MATRIKS ALTERNATIF */}
          {activeAspek ? (
            <div className="border rounded-3 p-3 bg-white">
              <div className="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <div>
                  <h5 className="fw-bold text-dark mb-1">
                    Aspek {activeAspek.nama_aspek_snapshot} (Skor Anak:{' '}
                    {activeAspek.skor_perkembangan_anak}/100)
                  </h5>
                  <div className="small text-muted">
                    {activeAspek.alasan_rekomendasi || 'Evaluasi kandidat kegiatan untuk aspek ini.'}
                  </div>
                </div>
                <StatusAspekBadge status={activeAspek.status_aspek} />
              </div>

              {kandidatRows.length === 0 ? (
                <div className="alert alert-warning mb-0 small">
                  <i className="fas fa-info-circle me-2" />
                  Tidak ada kandidat kegiatan aktif yang terhubung ke aspek dan semester ini pada saat perhitungan dilakukan.
                </div>
              ) : (
                <div className="theme-table-wrapper">
                  <table className="theme-table">
                    <thead>
                      <tr>
                        <th>Urutan</th>
                        <th>Alternatif Kegiatan</th>
                        <th>Kesulitan</th>
                        <th>Kelengkapan</th>
                        {kriteriaList.map((kr) => (
                          <th key={`x-${kr.kode_kriteria}`} style={{ minWidth: '95px' }} title={`${kr.kode_kriteria}: ${kr.nama_kriteria}`}>
                            <div>{kr.kode_kriteria} (X<sub>ij</sub>)</div>
                            <div className="small fw-normal text-muted" style={{ fontSize: '0.72rem' }}>{kr.nama_kriteria}</div>
                          </th>
                        ))}
                        {kriteriaList.map((kr) => (
                          <th key={`r-${kr.kode_kriteria}`} style={{ minWidth: '105px' }} title={`${kr.kode_kriteria}: ${kr.nama_kriteria}`}>
                            <div>{kr.kode_kriteria} (R<sub>ij</sub> &amp; W×R)</div>
                            <div className="small fw-normal text-muted" style={{ fontSize: '0.72rem' }}>w = {Number(kr.bobot_persen)}%</div>
                          </th>
                        ))}
                        <th>Preferensi (Vi)</th>
                        <th>Keterangan</th>
                      </tr>
                    </thead>
                    <tbody>
                      {kandidatRows.map((cand, idx) => {
                        const isPicked = Number(cand.is_terpilih) === 1;
                        const isIncomplete = cand.status_kelengkapan !== 'lengkap';
                        return (
                          <tr
                            key={`${cand.id_kegiatan}-${idx}`}
                            style={{
                              background: isPicked
                                ? '#ecfdf5'
                                : isIncomplete
                                ? '#fff7ed'
                                : undefined,
                            }}
                          >
                            <td className="fw-bold text-center">
                              {cand.peringkat_aspek ? `#${cand.peringkat_aspek}` : '-'}
                            </td>
                            <td>
                              <div className="fw-semibold text-dark">
                                {cand.nama_kegiatan_snapshot}
                              </div>
                            </td>
                            <td>
                              <KesulitanBadge tingkat={cand.tingkat_kesulitan_snapshot} />
                            </td>
                            <td>
                              {isIncomplete ? (
                                <span className="badge-theme badge-orange">
                                  Tidak Lengkap ({(cand.kriteria_kurang || []).join(', ') || '-'})
                                </span>
                              ) : (
                                <span className="badge-theme badge-green">Lengkap</span>
                              )}
                            </td>
                            {kriteriaList.map((kr) => (
                              <td key={`vx-${cand.id_kegiatan}-${kr.kode_kriteria}`} className="text-center">
                                {formatAngkaSaw(cand.nilai_awal?.[kr.kode_kriteria])}
                              </td>
                            ))}
                            {kriteriaList.map((kr) => {
                              const rVal = cand.nilai_normalisasi?.[kr.kode_kriteria];
                              const kVal = cand.kontribusi_bobot?.[kr.kode_kriteria];
                              return (
                                <td key={`vr-${cand.id_kegiatan}-${kr.kode_kriteria}`}>
                                  <div className="small fw-semibold text-dark">
                                    R = {formatAngkaSaw(rVal)}
                                  </div>
                                  <div className="small text-muted">
                                    W×R = {formatAngkaSaw(kVal)}
                                  </div>
                                </td>
                              );
                            })}
                            <td className="fw-bold text-dark">
                              {cand.nilai_preferensi !== null
                                ? formatPreferensi(cand.nilai_preferensi)
                                : '-'}
                            </td>
                            <td>
                              {isPicked ? (
                                <span className="badge-theme badge-green">
                                  <i className="fas fa-award" /> Kegiatan Terpilih
                                </span>
                              ) : isIncomplete ? (
                                <span className="small text-muted">
                                  Dikecualikan (nilai belum lengkap)
                                </span>
                              ) : (
                                <span className="small text-muted">Kandidat Pembanding</span>
                              )}
                            </td>
                          </tr>
                        );
                      })}
                    </tbody>
                  </table>
                </div>
              )}
            </div>
          ) : (
            <div className="alert alert-warning mb-0">
              Detail per aspek tidak tersedia pada riwayat perhitungan ini.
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

