import React, { useState, useEffect, useCallback, useMemo } from 'react';
import api from '../../services/api';
import { formatTanggalId, formatWaktuId, AlertMessage, LoadingState, EmptyState } from '../ModulHelpers';
import {
  formatPreferensi,
  formatKodeVersi,
  StatusPerhitunganBadge,
  StatusAspekBadge,
  PemicuLabel,
} from './SpkStatusBadges';

export default function SpkRiwayatTab({
  periodeList = [],
  kelasList = [],
  anakList = [],
  initialPeriodeId = '',
  initialKelasId = '',
  initialAnakId = '',
  apiPrefix = '/guru/modul5',
  onOpenDetailModal,
}) {
  const isAdminMode = apiPrefix.startsWith('/admin');
  const [filterPeriode, setFilterPeriode] = useState(initialPeriodeId ? String(initialPeriodeId) : '');
  const [filterKelas, setFilterKelas] = useState(initialKelasId ? String(initialKelasId) : '');
  const [filterAnak, setFilterAnak] = useState(initialAnakId ? String(initialAnakId) : '');
  const [filterStatus, setFilterStatus] = useState('');
  const [onlyLatest, setOnlyLatest] = useState(false);

  const [riwayat, setRiwayat] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');

  // State perbandingan 2 riwayat untuk anak yang sama
  const [compareAnakId, setCompareAnakId] = useState('');
  const [runOldId, setRunOldId] = useState('');
  const [runNewId, setRunNewId] = useState('');
  const [compareLoading, setCompareLoading] = useState(false);
  const [compareError, setCompareError] = useState('');
  const [compareResult, setCompareResult] = useState(null);

  useEffect(() => {
    if (initialPeriodeId && !filterPeriode) {
      setFilterPeriode(String(initialPeriodeId));
    }
  }, [initialPeriodeId, filterPeriode]);

  const loadRiwayat = useCallback(async () => {
    setLoading(true);
    setError('');
    try {
      const params = {};
      if (filterPeriode) params.id_periode = filterPeriode;
      if (filterKelas) params.id_kelas = filterKelas;
      if (filterAnak) params.id_anak = filterAnak;
      if (filterStatus) params.status_perhitungan = filterStatus;
      if (onlyLatest) params.only_latest = 1;

      const res = await api.get(`${apiPrefix}/riwayat`, params);
      setRiwayat(res.riwayat || []);
    } catch (err) {
      setError(err.message || 'Gagal memuat riwayat perhitungan SPK SAW.');
    } finally {
      setLoading(false);
    }
  }, [apiPrefix, filterPeriode, filterKelas, filterAnak, filterStatus, onlyLatest]);

  useEffect(() => {
    loadRiwayat();
  }, [loadRiwayat]);

  // Kumpulan anak unik dari daftar anak kelas diampu + riwayat yang termuat agar dropdown tidak menyusut saat 1 anak dipilih
  const anakOptionsFromHistory = useMemo(() => {
    const map = new Map();
    anakList.forEach((a) => {
      const key = String(a.id_anak);
      map.set(key, {
        id_anak: key,
        nama: a.nama_anak,
        kelas: a.nama_kelas || '-',
        count: 0,
      });
    });
    riwayat.forEach((r) => {
      const key = String(r.id_anak);
      if (!map.has(key)) {
        map.set(key, {
          id_anak: key,
          nama: r.nama_anak_snapshot,
          kelas: r.nama_kelas_snapshot || '-',
          count: 0,
        });
      }
      map.get(key).count += 1;
    });
    return Array.from(map.values()).sort((a, b) => a.nama.localeCompare(b.nama, 'id'));
  }, [anakList, riwayat]);

  const runsForCompareAnak = useMemo(() => {
    if (!compareAnakId) return [];
    return riwayat
      .filter((r) => String(r.id_anak) === String(compareAnakId))
      .sort((a, b) => new Date(a.dihitung_pada) - new Date(b.dihitung_pada));
  }, [riwayat, compareAnakId]);

  useEffect(() => {
    if (runsForCompareAnak.length >= 2) {
      setRunOldId(String(runsForCompareAnak[runsForCompareAnak.length - 2].id_perhitungan));
      setRunNewId(String(runsForCompareAnak[runsForCompareAnak.length - 1].id_perhitungan));
    } else {
      setRunOldId('');
      setRunNewId('');
      setCompareResult(null);
    }
  }, [runsForCompareAnak]);

  const handleCompareRuns = async () => {
    if (!runOldId || !runNewId || runOldId === runNewId) {
      setCompareError('Pilih dua riwayat perhitungan yang berbeda untuk anak yang sama.');
      return;
    }
    setCompareLoading(true);
    setCompareError('');
    try {
      const [resOld, resNew] = await Promise.all([
        api.get(`${apiPrefix}/perhitungan/${runOldId}`),
        api.get(`${apiPrefix}/perhitungan/${runNewId}`),
      ]);
      setCompareResult({
        oldRun: resOld.perhitungan,
        newRun: resNew.perhitungan,
      });
    } catch (err) {
      setCompareError(err.message || 'Gagal memuat detail dua riwayat perhitungan.');
    } finally {
      setCompareLoading(false);
    }
  };

  const handleViewDetail = async (idPerhitungan) => {
    try {
      const res = await api.get(`${apiPrefix}/perhitungan/${idPerhitungan}`);
      if (onOpenDetailModal && res.perhitungan) {
        onOpenDetailModal(res.perhitungan, null);
      }
    } catch (err) {
      setError(err.message || 'Gagal membuka detail perhitungan SAW.');
    }
  };

  const resetFilters = () => {
    setFilterPeriode('');
    setFilterKelas('');
    setFilterAnak('');
    setFilterStatus('');
    setOnlyLatest(false);
  };

  return (
    <div className="d-flex flex-column gap-4">
      <div className="theme-card">
        <div className="theme-card-header">
          <div className="theme-card-title">
            <i className="fas fa-history" /> Riwayat Perhitungan & Perbandingan Rekomendasi SAW
          </div>
          <span className="badge-theme badge-blue">
            <i className="fas fa-database" /> Tersimpan Kronologis
          </span>
        </div>

        <p className="text-muted small mb-3">
          Setiap perhitungan SAW (baik otomatis saat penilaian 7 aspek disimpan/direvisi maupun manual oleh Guru)
          disimpan sebagai arsip riwayat lengkap tanpa menimpa hasil sebelumnya.
        </p>

        {/* FILTER RIWAYAT */}
        <div className="row g-3 mb-3 align-items-end">
          <div className="col-md-3">
            <label className="form-label fw-semibold small text-muted mb-1">Semester / Periode</label>
            <select
              className="form-select-theme"
              value={filterPeriode}
              onChange={(e) => setFilterPeriode(e.target.value)}
            >
              <option value="">Semua Semester</option>
              {periodeList.map((p) => (
                <option key={p.id_periode} value={p.id_periode}>
                  {p.nama_periode} ({p.tahun_ajaran})
                </option>
              ))}
            </select>
          </div>
          <div className="col-md-3">
            <label className="form-label fw-semibold small text-muted mb-1">
              {isAdminMode ? 'Kelas' : 'Kelas Diampu'}
            </label>
            <select
              className="form-select-theme"
              value={filterKelas}
              onChange={(e) => setFilterKelas(e.target.value)}
            >
              <option value="">{isAdminMode ? 'Semua Kelas' : 'Semua Kelas Anda'}</option>
              {kelasList.map((k) => (
                <option key={k.id_kelas} value={k.id_kelas}>
                  {k.nama_kelas}
                </option>
              ))}
            </select>
          </div>
          <div className="col-md-3">
            <label className="form-label fw-semibold small text-muted mb-1">Filter Anak</label>
            <select
              className="form-select-theme"
              value={filterAnak}
              onChange={(e) => setFilterAnak(e.target.value)}
            >
              <option value="">Semua Anak</option>
              {anakOptionsFromHistory.map((a) => (
                <option key={a.id_anak} value={a.id_anak}>
                  {a.nama} ({a.kelas})
                </option>
              ))}
            </select>
          </div>
          <div className="col-md-3">
            <label className="form-label fw-semibold small text-muted mb-1">Status Hasil</label>
            <select
              className="form-select-theme"
              value={filterStatus}
              onChange={(e) => setFilterStatus(e.target.value)}
            >
              <option value="">Semua Status</option>
              <option value="selesai">Rekomendasi Tersedia</option>
              <option value="sebagian">Tersedia Sebagian / Seri</option>
              <option value="terkendala">Perhitungan Terkendala</option>
            </select>
          </div>
        </div>

        <div className="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
          <label className="d-inline-flex align-items-center gap-2 small fw-semibold text-dark" style={{ cursor: 'pointer' }}>
            <input
              type="checkbox"
              checked={onlyLatest}
              onChange={(e) => setOnlyLatest(e.target.checked)}
            />
            Tampilkan hanya versi terbaru per penilaian/anak
          </label>
          <div className="d-flex gap-2">
            <button type="button" className="btn-theme btn-theme-outline btn-sm-action" onClick={resetFilters}>
              <i className="fas fa-eraser" /> Reset Filter
            </button>
          </div>
        </div>

        <AlertMessage message={error ? { type: 'error', text: error } : null} onClose={() => setError('')} />

        {loading ? (
          <LoadingState label="Memuat riwayat perhitungan SAW..." />
        ) : riwayat.length === 0 ? (
          <EmptyState
            icon="fa-history"
            title="Belum ada riwayat perhitungan SAW"
            desc="Riwayat perhitungan akan tercatat di sini setelah rekomendasi SAW dihitung dari Dashboard SPK Guru."
          />
        ) : (
          <div className="theme-table-wrapper">
            <table className="theme-table">
              <thead>
                <tr>
                  <th>Kode & Waktu Hitung</th>
                  <th>Anak & Kelas</th>
                  <th>Semester</th>
                  <th>Penilaian Sumber</th>
                  <th>Konfigurasi SAW</th>
                  <th>Status</th>
                  <th className="text-center">Ringkasan 7 Aspek</th>
                  <th className="text-end">Aksi</th>
                </tr>
              </thead>
              <tbody>
                {riwayat.map((row) => {
                  const summary = row.ringkasan_aspek || {};
                  const jmlRek = Number(summary.direkomendasikan || 0);
                  const jmlSeri = Number(summary.seri_perlu_konfirmasi || 0);
                  const jmlBelum = Number(summary.belum_tersedia || 0);
                  return (
                    <tr key={row.id_perhitungan}>
                      <td>
                        <div className="fw-bold text-dark">{row.kode_perhitungan}</div>
                        <div className="small text-muted">{formatWaktuId(row.dihitung_pada)}</div>
                        <div className="small text-muted">
                          <PemicuLabel pemicu={row.pemicu} />
                        </div>
                        {Number(row.is_latest) === 1 && (
                          <span className="badge-theme badge-green mt-1">Terbaru</span>
                        )}
                      </td>
                      <td>
                        <div className="fw-semibold text-dark">{row.nama_anak_snapshot}</div>
                        <div className="small text-muted">
                          {row.nama_kelas_snapshot || 'Tanpa Kelas'}
                        </div>
                      </td>
                      <td>
                        <div className="fw-semibold">{row.nama_periode_snapshot}</div>
                        <div className="small text-muted text-capitalize">{row.semester_snapshot}</div>
                      </td>
                      <td>
                        <div className="fw-semibold">{formatTanggalId(row.tanggal_nilai)}</div>
                        <div className="small text-muted">Versi Penilaian {row.versi_penilaian || 1}</div>
                      </td>
                      <td>
                        <div className="fw-semibold">{formatKodeVersi(row.kode_versi_konfigurasi)}</div>
                        {row.nama_konfigurasi_snapshot && (
                          <div className="small text-muted">{row.nama_konfigurasi_snapshot}</div>
                        )}
                      </td>
                      <td>
                        <StatusPerhitunganBadge status={row.status_perhitungan} />
                      </td>
                      <td className="text-center">
                        <div className="d-flex flex-wrap justify-content-center gap-1">
                          <span className="badge-theme badge-green">{jmlRek} Rekomendasi</span>
                          {jmlSeri > 0 && (
                            <span className="badge-theme badge-orange">{jmlSeri} Seri</span>
                          )}
                          {jmlBelum > 0 && (
                            <span className="badge-theme badge-danger">{jmlBelum} Belum Tersedia</span>
                          )}
                        </div>
                      </td>
                      <td className="text-end">
                        <button
                          type="button"
                          className="btn-theme btn-theme-outline btn-sm-action"
                          onClick={() => handleViewDetail(row.id_perhitungan)}
                        >
                          <i className="fas fa-eye" /> Lihat Detail
                        </button>
                      </td>
                    </tr>
                  );
                })}
              </tbody>
            </table>
          </div>
        )}
      </div>

      {/* PANEL PERBANDINGAN KRONOLOGIS */}
      <div className="theme-card">
        <div className="theme-card-header">
          <div className="theme-card-title">
            <i className="fas fa-columns" /> Perbandingan Riwayat Rekomendasi Anak
          </div>
          <span className="badge-theme badge-orange">Analisis Perkembangan Antar Waktu</span>
        </div>

        <p className="text-muted small mb-3">
          Bandingkan dua perhitungan SAW untuk anak yang sama antar tanggal penilaian atau revisi nilai guna memantau
          perubahan skor perkembangan dan kegiatan belajar yang direkomendasikan.
        </p>

        <div className="row g-3 align-items-end mb-3">
          <div className="col-md-4">
            <label className="form-label fw-semibold small text-muted mb-1">Pilih Anak</label>
            <select
              className="form-select-theme"
              value={compareAnakId}
              onChange={(e) => setCompareAnakId(e.target.value)}
            >
              <option value="">-- Pilih anak dengan minimal 2 riwayat --</option>
              {anakOptionsFromHistory.map((a) => (
                <option key={a.id_anak} value={a.id_anak}>
                  {a.nama} ({a.count} riwayat)
                </option>
              ))}
            </select>
          </div>
          <div className="col-md-3">
            <label className="form-label fw-semibold small text-muted mb-1">Riwayat Pembanding A (Awal)</label>
            <select
              className="form-select-theme"
              value={runOldId}
              onChange={(e) => setRunOldId(e.target.value)}
              disabled={runsForCompareAnak.length < 2}
            >
              <option value="">-- Pilih riwayat awal --</option>
              {runsForCompareAnak.map((r) => (
                <option key={r.id_perhitungan} value={r.id_perhitungan}>
                  {r.kode_perhitungan} ({formatTanggalId(r.tanggal_nilai)} • v{r.versi_penilaian})
                </option>
              ))}
            </select>
          </div>
          <div className="col-md-3">
            <label className="form-label fw-semibold small text-muted mb-1">Riwayat Pembanding B (Lebih Baru)</label>
            <select
              className="form-select-theme"
              value={runNewId}
              onChange={(e) => setRunNewId(e.target.value)}
              disabled={runsForCompareAnak.length < 2}
            >
              <option value="">-- Pilih riwayat lebih baru --</option>
              {runsForCompareAnak.map((r) => (
                <option key={r.id_perhitungan} value={r.id_perhitungan}>
                  {r.kode_perhitungan} ({formatTanggalId(r.tanggal_nilai)} • v{r.versi_penilaian})
                </option>
              ))}
            </select>
          </div>
          <div className="col-md-2">
            <button
              type="button"
              className="btn-theme btn-theme-green w-100"
              disabled={compareLoading || !runOldId || !runNewId || runOldId === runNewId}
              onClick={handleCompareRuns}
            >
              {compareLoading ? (
                <span>Memuat...</span>
              ) : (
                <>
                  <i className="fas fa-exchange-alt" /> Bandingkan
                </>
              )}
            </button>
          </div>
        </div>

        <AlertMessage message={compareError ? { type: 'error', text: compareError } : null} onClose={() => setCompareError('')} />

        {compareAnakId && runsForCompareAnak.length < 2 && (
          <div className="alert alert-info mb-0">
            Anak ini baru memiliki {runsForCompareAnak.length} riwayat perhitungan sesuai filter aktif. Perbandingan
            memerlukan minimal 2 riwayat perhitungan.
          </div>
        )}

        {compareResult?.oldRun && compareResult?.newRun && (
          <div className="theme-table-wrapper mt-3">
            <table className="theme-table">
              <thead>
                <tr>
                  <th>Aspek Perkembangan</th>
                  <th>
                    Riwayat A ({compareResult.oldRun.kode_perhitungan})<br />
                    <small className="fw-normal">
                      Nilai {formatTanggalId(compareResult.oldRun.tanggal_nilai)} (v
                      {compareResult.oldRun.versi_penilaian})
                    </small>
                  </th>
                  <th>
                    Riwayat B ({compareResult.newRun.kode_perhitungan})<br />
                    <small className="fw-normal">
                      Nilai {formatTanggalId(compareResult.newRun.tanggal_nilai)} (v
                      {compareResult.newRun.versi_penilaian})
                    </small>
                  </th>
                  <th className="text-center">Perubahan Skor</th>
                </tr>
              </thead>
              <tbody>
                {(compareResult.newRun.hasil_aspek || []).map((aspekB) => {
                  const aspekA = (compareResult.oldRun.hasil_aspek || []).find(
                    (a) => Number(a.id_aspek) === Number(aspekB.id_aspek)
                  );
                  const skorA = Number(aspekA?.skor_perkembangan_anak ?? 0);
                  const skorB = Number(aspekB?.skor_perkembangan_anak ?? 0);
                  const delta = skorB - skorA;
                  return (
                    <tr key={aspekB.id_aspek}>
                      <td className="fw-bold text-dark">{aspekB.nama_aspek_snapshot}</td>
                      <td>
                        <div className="fw-semibold">
                          Skor: <span className="text-dark">{aspekA?.skor_perkembangan_anak ?? '-'}</span>
                        </div>
                        <div className="small text-dark mt-1">
                          {aspekA?.nama_kegiatan_snapshot || 'Belum ada kegiatan terpilih'}
                        </div>
                        {aspekA?.nilai_preferensi != null && (
                          <div className="small text-muted">
                            Preferensi Vi: {formatPreferensi(aspekA.nilai_preferensi)}
                          </div>
                        )}
                        <div className="mt-1">
                          <StatusAspekBadge status={aspekA?.status_aspek} />
                        </div>
                      </td>
                      <td>
                        <div className="fw-semibold">
                          Skor: <span className="text-dark">{aspekB?.skor_perkembangan_anak ?? '-'}</span>
                        </div>
                        <div className="small text-dark mt-1">
                          {aspekB?.nama_kegiatan_snapshot || 'Belum ada kegiatan terpilih'}
                        </div>
                        {aspekB?.nilai_preferensi != null && (
                          <div className="small text-muted">
                            Preferensi Vi: {formatPreferensi(aspekB.nilai_preferensi)}
                          </div>
                        )}
                        <div className="mt-1">
                          <StatusAspekBadge status={aspekB?.status_aspek} />
                        </div>
                      </td>
                      <td className="text-center">
                        {delta > 0 ? (
                          <span className="badge-theme badge-green">+{delta} Poin</span>
                        ) : delta < 0 ? (
                          <span className="badge-theme badge-orange">{delta} Poin</span>
                        ) : (
                          <span className="badge-theme badge-blue">Tetap (0)</span>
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
    </div>
  );
}
