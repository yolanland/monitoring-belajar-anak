import React, { useMemo, useState } from 'react';
import { formatTanggalId } from './ModulHelpers';

const DEFAULT_ASPEK = [
  { id_aspek: 1, kode_aspek: 'kognitif', nama_aspek: 'Kognitif', short: 'Kognitif', color: '#059669' },
  { id_aspek: 2, kode_aspek: 'motorik_halus', nama_aspek: 'Motorik Halus', short: 'Mot. Halus', color: '#0284c7' },
  { id_aspek: 3, kode_aspek: 'motorik_kasar', nama_aspek: 'Motorik Kasar', short: 'Mot. Kasar', color: '#f97316' },
  { id_aspek: 4, kode_aspek: 'bahasa', nama_aspek: 'Bahasa', short: 'Bahasa', color: '#7c3aed' },
  { id_aspek: 5, kode_aspek: 'sosial_emosional', nama_aspek: 'Sosial-Emosional', short: 'Sos-Emo', color: '#db2777' },
  { id_aspek: 6, kode_aspek: 'seni', nama_aspek: 'Seni', short: 'Seni', color: '#d97706' },
  { id_aspek: 7, kode_aspek: 'keagamaan_moral', nama_aspek: 'Keagamaan dan Moral', short: 'Agama & Moral', color: '#0d9488' },
];

const FALLBACK_COLORS = ['#059669', '#0284c7', '#f97316', '#7c3aed', '#db2777', '#d97706', '#0d9488'];

function getIsoWeekKey(dateStr) {
  if (!dateStr) return 'unknown';
  const parts = String(dateStr).slice(0, 10).split('-').map(Number);
  if (parts.length !== 3 || parts.some(Number.isNaN)) return String(dateStr);
  const d = new Date(Date.UTC(parts[0], parts[1] - 1, parts[2]));
  const dayNum = d.getUTCDay() || 7;
  d.setUTCDate(d.getUTCDate() + 4 - dayNum);
  const yearStart = new Date(Date.UTC(d.getUTCFullYear(), 0, 1));
  const weekNo = Math.ceil(((d - yearStart) / 86400000 + 1) / 7);
  return `${d.getUTCFullYear()}-W${String(weekNo).padStart(2, '0')}`;
}

function formatShortDate(dateStr) {
  if (!dateStr) return '-';
  try {
    const d = new Date(String(dateStr).slice(0, 10) + 'T00:00:00');
    if (Number.isNaN(d.getTime())) return String(dateStr);
    return d.toLocaleDateString('id-ID', { day: '2-digit', month: 'short' });
  } catch {
    return String(dateStr);
  }
}

function shortenAspectName(name) {
  const n = String(name || '').trim();
  if (n.toLowerCase().includes('keagamaan') || n.toLowerCase().includes('agama')) return 'Agama & Moral';
  if (n.toLowerCase().includes('sosial')) return 'Sos-Emo';
  if (n.toLowerCase().includes('motorik halus')) return 'Mot. Halus';
  if (n.toLowerCase().includes('motorik kasar')) return 'Mot. Kasar';
  return n.length > 14 ? `${n.slice(0, 13)}…` : n;
}

/**
 * WeeklyProgressCharts
 *
 * Menampilkan progres mingguan 7 aspek perkembangan anak menggunakan:
 * 1. Line Chart (Tren Progres Mingguan dengan mode Rata-rata / Semua 7 Aspek / Per Aspek)
 * 2. Radar Chart (Profil Keseimbangan 7 Aspek: Minggu Terbaru vs Minggu Sebelumnya)
 */
export default function WeeklyProgressCharts({
  penilaianList = [],
  aspekList = [],
  namaAnak = '',
  title = 'Grafik Progres Mingguan 7 Aspek',
  subtitle = '',
  headerAction = null,
}) {
  // Mode Line Chart: 'rata_rata' | 'semua' | String(id_aspek)
  const [lineMode, setLineMode] = useState('rata_rata');
  const [activeWeekIdx, setActiveWeekIdx] = useState(null);

  // Normalisasi daftar 7 aspek dari props atau dari data riwayat
  const normalizedAspek = useMemo(() => {
    if (aspekList && aspekList.length > 0) {
      return aspekList.map((a, idx) => {
        const def = DEFAULT_ASPEK.find(
          (d) =>
            Number(d.id_aspek) === Number(a.id_aspek) ||
            (a.kode_aspek && d.kode_aspek === a.kode_aspek)
        );
        return {
          id_aspek: Number(a.id_aspek),
          kode_aspek: a.kode_aspek || def?.kode_aspek || `aspek_${a.id_aspek}`,
          nama_aspek: a.nama_aspek || def?.nama_aspek || `Aspek ${idx + 1}`,
          short: def?.short || shortenAspectName(a.nama_aspek),
          color: def?.color || FALLBACK_COLORS[idx % FALLBACK_COLORS.length],
        };
      });
    }

    // Ambil dari details penilaian pertama bila aspekList tidak dikirim
    const map = new Map();
    (penilaianList || []).forEach((p) => {
      (p.details || []).forEach((d) => {
        const aid = Number(d.id_aspek);
        if (!map.has(aid)) {
          const def = DEFAULT_ASPEK.find((x) => Number(x.id_aspek) === aid);
          map.set(aid, {
            id_aspek: aid,
            kode_aspek: d.kode_aspek || def?.kode_aspek || `aspek_${aid}`,
            nama_aspek: d.nama_aspek_snapshot || def?.nama_aspek || `Aspek ${aid}`,
            short: def?.short || shortenAspectName(d.nama_aspek_snapshot),
            color: def?.color || FALLBACK_COLORS[map.size % FALLBACK_COLORS.length],
          });
        }
      });
    });

    if (map.size > 0) {
      return Array.from(map.values()).sort((a, b) => a.id_aspek - b.id_aspek);
    }
    return DEFAULT_ASPEK;
  }, [aspekList, penilaianList]);

  // Kelompokkan penilaian secara kronologis per minggu (ambil penilaian terbaru dalam minggu yang sama)
  const weeklySeries = useMemo(() => {
    const validRows = (penilaianList || [])
      .filter((p) => p && p.tanggal_nilai && Array.isArray(p.details) && p.details.length > 0)
      .slice()
      .sort((a, b) => {
        const cmpDate = String(a.tanggal_nilai).localeCompare(String(b.tanggal_nilai));
        if (cmpDate !== 0) return cmpDate;
        return Number(a.id_penilaian || 0) - Number(b.id_penilaian || 0);
      });

    const weekMap = new Map();
    validRows.forEach((row) => {
      const wk = getIsoWeekKey(row.tanggal_nilai);
      // Simpan penilaian paling akhir pada minggu tersebut
      weekMap.set(wk, row);
    });

    const entries = Array.from(weekMap.entries());
    return entries.map(([weekKey, row], idx) => {
      const scoresByAspek = {};
      let sum = 0;
      let count = 0;

      (row.details || []).forEach((d) => {
        const aid = Number(d.id_aspek);
        const val = Number(d.nilai);
        if (Number.isFinite(val)) {
          scoresByAspek[aid] = val;
          sum += val;
          count += 1;
        }
      });

      const rataRata = count > 0 ? Math.round((sum / count) * 10) / 10 : 0;
      return {
        weekKey,
        index: idx,
        weekLabel: `M${idx + 1}`,
        fullWeekLabel: `Minggu ${idx + 1}`,
        tanggal: row.tanggal_nilai,
        shortDate: formatShortDate(row.tanggal_nilai),
        fullDate: formatTanggalId(row.tanggal_nilai),
        namaPeriode: row.nama_periode || '',
        scoresByAspek,
        rataRata,
      };
    });
  }, [penilaianList]);

  const latestWeek = weeklySeries.length > 0 ? weeklySeries[weeklySeries.length - 1] : null;
  const prevWeek = weeklySeries.length > 1 ? weeklySeries[weeklySeries.length - 2] : null;

  const focusedWeek =
    activeWeekIdx !== null && weeklySeries[activeWeekIdx]
      ? weeklySeries[activeWeekIdx]
      : latestWeek;

  const deltaRataRata = useMemo(() => {
    if (!latestWeek || !prevWeek) return null;
    return Math.round((latestWeek.rataRata - prevWeek.rataRata) * 10) / 10;
  }, [latestWeek, prevWeek]);

  // Aspek tertinggi & aspek perlu stimulasi pada minggu terbaru
  const aspectHighlights = useMemo(() => {
    if (!latestWeek) return { highest: null, lowest: null };
    let highest = null;
    let lowest = null;
    normalizedAspek.forEach((asp) => {
      const val = latestWeek.scoresByAspek[asp.id_aspek];
      if (val === undefined) return;
      if (!highest || val > highest.val) highest = { ...asp, val };
      if (!lowest || val < lowest.val) lowest = { ...asp, val };
    });
    return { highest, lowest };
  }, [latestWeek, normalizedAspek]);

  // ==================== GEOMETRI LINE CHART (SVG) ====================
  const lineChart = useMemo(() => {
    const W = 560;
    const H = 265;
    const padL = 42;
    const padR = 24;
    const padT = 22;
    const padB = 46;
    const plotW = W - padL - padR;
    const plotH = H - padT - padB;
    const n = weeklySeries.length;

    const getX = (i) => {
      if (n <= 1) return padL + plotW / 2;
      return padL + (i / (n - 1)) * plotW;
    };
    const getY = (val) => {
      const clamped = Math.max(0, Math.min(100, Number(val) || 0));
      return padT + plotH - (clamped / 100) * plotH;
    };

    const seriesToDraw = [];
    if (lineMode === 'rata_rata') {
      const pts = weeklySeries.map((w, i) => ({
        x: getX(i),
        y: getY(w.rataRata),
        val: w.rataRata,
        week: w,
      }));
      seriesToDraw.push({
        key: 'rata_rata',
        label: 'Rata-rata 7 Aspek',
        color: '#059669',
        isPrimary: true,
        pts,
      });
    } else if (lineMode === 'semua') {
      normalizedAspek.forEach((asp) => {
        const pts = weeklySeries.map((w, i) => {
          const val = w.scoresByAspek[asp.id_aspek] ?? 0;
          return { x: getX(i), y: getY(val), val, week: w };
        });
        seriesToDraw.push({
          key: String(asp.id_aspek),
          label: asp.nama_aspek,
          color: asp.color,
          isPrimary: false,
          pts,
        });
      });
    } else {
      const asp = normalizedAspek.find((a) => String(a.id_aspek) === String(lineMode));
      if (asp) {
        const pts = weeklySeries.map((w, i) => {
          const val = w.scoresByAspek[asp.id_aspek] ?? 0;
          return { x: getX(i), y: getY(val), val, week: w };
        });
        seriesToDraw.push({
          key: String(asp.id_aspek),
          label: asp.nama_aspek,
          color: asp.color,
          isPrimary: true,
          pts,
        });
      }
    }

    return { W, H, padL, padR, padT, padB, plotW, plotH, getX, getY, seriesToDraw };
  }, [weeklySeries, lineMode, normalizedAspek]);

  // ==================== GEOMETRI RADAR CHART (SVG) ====================
  const radarChart = useMemo(() => {
    const size = 340;
    const cx = size / 2;
    const cy = size / 2 + 4;
    const maxR = 104;
    const count = normalizedAspek.length || 7;

    const polarPoint = (idx, radius) => {
      const angle = (Math.PI * 2 * idx) / count - Math.PI / 2;
      return {
        x: cx + Math.cos(angle) * radius,
        y: cy + Math.sin(angle) * radius,
        angle,
      };
    };

    const gridPolygons = [25, 50, 75, 100].map((lvl) => {
      const r = (lvl / 100) * maxR;
      const pts = normalizedAspek
        .map((_, idx) => {
          const p = polarPoint(idx, r);
          return `${p.x.toFixed(1)},${p.y.toFixed(1)}`;
        })
        .join(' ');
      return { lvl, pts };
    });

    const buildSeriesPolygon = (weekObj) => {
      if (!weekObj) return null;
      const vertices = normalizedAspek.map((asp, idx) => {
        const val = Math.max(0, Math.min(100, Number(weekObj.scoresByAspek[asp.id_aspek] ?? 0)));
        const p = polarPoint(idx, (val / 100) * maxR);
        return { ...p, val, asp };
      });
      return {
        pointsStr: vertices.map((v) => `${v.x.toFixed(1)},${v.y.toFixed(1)}`).join(' '),
        vertices,
      };
    };

    const axes = normalizedAspek.map((asp, idx) => {
      const end = polarPoint(idx, maxR);
      const labelPos = polarPoint(idx, maxR + 28);
      const latestVal = latestWeek ? latestWeek.scoresByAspek[asp.id_aspek] : null;
      const prevVal = prevWeek ? prevWeek.scoresByAspek[asp.id_aspek] : null;
      const delta =
        latestVal !== null && latestVal !== undefined && prevVal !== null && prevVal !== undefined
          ? latestVal - prevVal
          : null;
      return { asp, end, labelPos, latestVal, prevVal, delta };
    });

    return {
      size,
      cx,
      cy,
      maxR,
      gridPolygons,
      axes,
      latestPoly: buildSeriesPolygon(latestWeek),
      prevPoly: buildSeriesPolygon(prevWeek),
    };
  }, [normalizedAspek, latestWeek, prevWeek]);

  if (weeklySeries.length === 0) {
    return (
      <div className="theme-card mb-4">
        <div className="theme-card-header flex-wrap gap-2">
          <h3 className="theme-card-title mb-0">
            <i className="fas fa-chart-line" />
            <span>
              {title}
              {namaAnak ? ` — ${namaAnak}` : ''}
            </span>
          </h3>
          {headerAction}
        </div>
        <div className="text-center py-4 text-muted">
          <i className="fas fa-chart-area fa-2x text-success opacity-50 mb-2 d-block" />
          <div className="fw-semibold text-dark">Belum ada data penilaian mingguan 7 aspek</div>
          <p className="small mb-0 mt-1">
            Grafik tren garis dan profil radar 7 aspek akan muncul otomatis setelah penilaian 7 aspek
            tercatat.
          </p>
        </div>
      </div>
    );
  }

  return (
    <div className="theme-card mb-4">
      <div className="theme-card-header flex-wrap gap-2">
        <div>
          <h3 className="theme-card-title mb-0">
            <i className="fas fa-chart-line" />
            <span>
              {title}
              {namaAnak ? ` — ${namaAnak}` : ''}
            </span>
          </h3>
          {subtitle && <div className="small text-muted mt-1">{subtitle}</div>}
        </div>

        <div className="d-flex flex-wrap align-items-center gap-2">
          <span className="badge-theme badge-green">
            <i className="fas fa-calendar-week" /> {weeklySeries.length} Minggu Tercatat
          </span>
          {deltaRataRata !== null && (
            <span
              className={`badge-theme ${
                deltaRataRata > 0
                  ? 'badge-green'
                  : deltaRataRata < 0
                  ? 'badge-danger'
                  : 'badge-orange'
              }`}
            >
              <i
                className={`fas ${
                  deltaRataRata > 0
                    ? 'fa-arrow-up'
                    : deltaRataRata < 0
                    ? 'fa-arrow-down'
                    : 'fa-minus'
                }`}
              />{' '}
              {deltaRataRata > 0 ? `+${deltaRataRata}` : deltaRataRata} poin vs minggu lalu
            </span>
          )}
          {headerAction}
        </div>
      </div>

      {/* RINGKASAN CEPAT PROGRES MINGGU TERBARU */}
      <div className="row g-2 mb-3">
        <div className="col-md-4 col-sm-6">
          <div className="p-2 px-3 rounded-3 border h-100" style={{ background: 'var(--green-bg)' }}>
            <div className="small text-muted fw-semibold">Rata-rata Minggu Terbaru</div>
            <div className="d-flex align-items-baseline gap-2 mt-1">
              <span className="fs-4 fw-bold text-success">{latestWeek?.rataRata ?? '-'}</span>
              <span className="small text-muted">({latestWeek?.fullDate || '-'})</span>
            </div>
          </div>
        </div>
        <div className="col-md-4 col-sm-6">
          <div className="p-2 px-3 rounded-3 border h-100" style={{ background: '#f0f9ff' }}>
            <div className="small text-muted fw-semibold">Aspek Paling Menonjol</div>
            <div className="fw-bold text-dark mt-1">
              {aspectHighlights.highest ? (
                <>
                  {aspectHighlights.highest.nama_aspek}{' '}
                  <span className="badge bg-success ms-1">{aspectHighlights.highest.val}</span>
                </>
              ) : (
                '-'
              )}
            </div>
          </div>
        </div>
        <div className="col-md-4 col-sm-12">
          <div className="p-2 px-3 rounded-3 border h-100" style={{ background: '#fff7ed' }}>
            <div className="small text-muted fw-semibold">Aspek Prioritas Stimulasi</div>
            <div className="fw-bold text-dark mt-1">
              {aspectHighlights.lowest ? (
                <>
                  {aspectHighlights.lowest.nama_aspek}{' '}
                  <span className="badge bg-warning text-dark ms-1">
                    {aspectHighlights.lowest.val}
                  </span>
                </>
              ) : (
                '-'
              )}
            </div>
          </div>
        </div>
      </div>

      {/* DUA GRAFIK BERDAMPINGAN: LINE CHART + RADAR CHART */}
      <div className="row g-4 align-items-stretch">
        {/* KOLOM KIRI: LINE CHART TREN MINGGUAN */}
        <div className="col-lg-7">
          <div className="p-3 rounded-3 border bg-white h-100 d-flex flex-column">
            <div className="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
              <div className="fw-bold text-dark small">
                <i className="fas fa-chart-line text-success me-1" />
                Grafik Garis Tren Progres Mingguan (Skor 0–100)
              </div>
              <select
                className="form-select-theme py-1"
                style={{ width: 'auto', minWidth: '185px', fontSize: '0.82rem' }}
                value={lineMode}
                onChange={(e) => setLineMode(e.target.value)}
                aria-label="Pilih mode tampilan grafik garis"
              >
                <option value="rata_rata">Rata-rata 7 Aspek</option>
                <option value="semua">Semua 7 Aspek Sekaligus</option>
                {normalizedAspek.map((asp) => (
                  <option key={asp.id_aspek} value={String(asp.id_aspek)}>
                    Aspek: {asp.nama_aspek}
                  </option>
                ))}
              </select>
            </div>

            {weeklySeries.length === 1 && (
              <div className="small text-muted mb-2">
                <i className="fas fa-info-circle text-success me-1" />
                Baru tercatat 1 minggu. Input penilaian pada minggu berikutnya untuk melihat garis
                tren naik/turun antar-minggu.
              </div>
            )}

            <div className="w-100 overflow-auto">
              <svg
                viewBox={`0 0 ${lineChart.W} ${lineChart.H}`}
                style={{ width: '100%', height: 'auto', minWidth: '320px', display: 'block' }}
                role="img"
                aria-label="Grafik garis progres mingguan anak"
              >
                <defs>
                  <linearGradient id="weeklyAreaGrad" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0%" stopColor="#10b981" stopOpacity="0.24" />
                    <stop offset="100%" stopColor="#10b981" stopOpacity="0.02" />
                  </linearGradient>
                </defs>

                {/* Grid horizontal 0, 25, 50, 75, 100 */}
                {[0, 25, 50, 75, 100].map((tick) => {
                  const y = lineChart.getY(tick);
                  return (
                    <g key={tick}>
                      <line
                        x1={lineChart.padL}
                        y1={y}
                        x2={lineChart.W - lineChart.padR}
                        y2={y}
                        stroke={tick === 0 ? '#94a3b8' : '#e2e8f0'}
                        strokeDasharray={tick === 0 ? undefined : '4 4'}
                        strokeWidth="1"
                      />
                      <text
                        x={lineChart.padL - 8}
                        y={y + 4}
                        textAnchor="end"
                        fontSize="10.5"
                        fill="#64748b"
                      >
                        {tick}
                      </text>
                    </g>
                  );
                })}

                {/* Label Sumbu X (Minggu + Tanggal Singkat) */}
                {weeklySeries.map((w, idx) => {
                  const x = lineChart.getX(idx);
                  const isFocused = focusedWeek?.weekKey === w.weekKey;
                  return (
                    <g key={w.weekKey}>
                      {isFocused && (
                        <line
                          x1={x}
                          y1={lineChart.padT}
                          x2={x}
                          y2={lineChart.H - lineChart.padB}
                          stroke="#cbd5e1"
                          strokeDasharray="3 3"
                          strokeWidth="1"
                        />
                      )}
                      <text
                        x={x}
                        y={lineChart.H - lineChart.padB + 16}
                        textAnchor="middle"
                        fontSize="11"
                        fontWeight={isFocused ? '700' : '600'}
                        fill={isFocused ? '#065f46' : '#334155'}
                      >
                        {w.weekLabel}
                      </text>
                      <text
                        x={x}
                        y={lineChart.H - lineChart.padB + 30}
                        textAnchor="middle"
                        fontSize="9.5"
                        fill="#64748b"
                      >
                        {w.shortDate}
                      </text>
                    </g>
                  );
                })}

                {/* Area gradient untuk mode 1 garis utama */}
                {lineChart.seriesToDraw.length === 1 &&
                  lineChart.seriesToDraw[0].pts.length > 1 && (
                    <path
                      d={
                        `M ${lineChart.seriesToDraw[0].pts[0].x} ${lineChart.H - lineChart.padB} ` +
                        lineChart.seriesToDraw[0].pts.map((p) => `L ${p.x} ${p.y}`).join(' ') +
                        ` L ${lineChart.seriesToDraw[0].pts[lineChart.seriesToDraw[0].pts.length - 1].x} ${
                          lineChart.H - lineChart.padB
                        } Z`
                      }
                      fill="url(#weeklyAreaGrad)"
                    />
                  )}

                {/* Garis dan titik tiap seri */}
                {lineChart.seriesToDraw.map((series) => {
                  const pathD = series.pts
                    .map((p, i) => `${i === 0 ? 'M' : 'L'} ${p.x.toFixed(1)} ${p.y.toFixed(1)}`)
                    .join(' ');
                  return (
                    <g key={series.key}>
                      {series.pts.length > 1 && (
                        <path
                          d={pathD}
                          fill="none"
                          stroke={series.color}
                          strokeWidth={series.isPrimary ? '3' : '2'}
                          strokeLinecap="round"
                          strokeLinejoin="round"
                          opacity={series.isPrimary ? 1 : 0.88}
                        />
                      )}
                      {series.pts.map((p, ptIdx) => {
                        const isFocused = focusedWeek?.weekKey === p.week.weekKey;
                        return (
                          <g
                            key={`${series.key}-${ptIdx}`}
                            style={{ cursor: 'pointer' }}
                            onMouseEnter={() => setActiveWeekIdx(ptIdx)}
                            onClick={() => setActiveWeekIdx(ptIdx)}
                          >
                            <circle
                              cx={p.x}
                              cy={p.y}
                              r={isFocused ? 6 : series.isPrimary ? 5 : 3.8}
                              fill="#ffffff"
                              stroke={series.color}
                              strokeWidth={series.isPrimary ? '2.8' : '2'}
                            />
                            {series.isPrimary && (
                              <text
                                x={p.x}
                                y={p.y - 10}
                                textAnchor="middle"
                                fontSize="10.5"
                                fontWeight="700"
                                fill="#065f46"
                              >
                                {p.val}
                              </text>
                            )}
                          </g>
                        );
                      })}
                    </g>
                  );
                })}
              </svg>
            </div>

            {/* Legenda Interaktif untuk Mode Semua 7 Aspek */}
            {lineMode === 'semua' && (
              <div className="d-flex flex-wrap gap-2 mt-2 pt-2 border-top">
                {normalizedAspek.map((asp) => (
                  <button
                    key={asp.id_aspek}
                    type="button"
                    className="btn btn-sm py-0 px-2 border bg-light d-inline-flex align-items-center gap-1"
                    style={{ fontSize: '0.75rem' }}
                    onClick={() => setLineMode(String(asp.id_aspek))}
                    title={`Fokus ke aspek ${asp.nama_aspek}`}
                  >
                    <span
                      style={{
                        width: '9px',
                        height: '9px',
                        borderRadius: '50%',
                        background: asp.color,
                        display: 'inline-block',
                      }}
                    />
                    <span>{asp.short}</span>
                  </button>
                ))}
              </div>
            )}

            {/* Panel Rincian Minggu Terpilih (klik/hover titik) */}
            {focusedWeek && (
              <div
                className="mt-auto pt-2 border-top small"
                style={{ fontSize: '0.8rem' }}
              >
                <div className="d-flex flex-wrap justify-content-between align-items-center gap-1 mb-1">
                  <span className="fw-bold text-dark">
                    <i className="fas fa-calendar-day text-success me-1" />
                    {focusedWeek.fullWeekLabel} ({focusedWeek.fullDate})
                  </span>
                  <span className="badge bg-success-subtle text-success border border-success-subtle">
                    Rata-rata: {focusedWeek.rataRata}
                  </span>
                </div>
                <div className="d-flex flex-wrap gap-1">
                  {normalizedAspek.map((asp) => (
                    <span
                      key={asp.id_aspek}
                      className="badge bg-light text-dark border"
                      style={{ fontSize: '0.74rem' }}
                    >
                      {asp.short}:{' '}
                      <strong style={{ color: asp.color }}>
                        {focusedWeek.scoresByAspek[asp.id_aspek] ?? '-'}
                      </strong>
                    </span>
                  ))}
                </div>
              </div>
            )}
          </div>
        </div>

        {/* KOLOM KANAN: RADAR CHART 7 ASPEK */}
        <div className="col-lg-5">
          <div className="p-3 rounded-3 border bg-white h-100 d-flex flex-column">
            <div className="fw-bold text-dark small mb-1">
              <i className="fas fa-bullseye text-warning me-1" />
              Grafik Radar Keseimbangan 7 Aspek
            </div>
            <div className="small text-muted mb-2">
              {prevWeek
                ? `Perbandingan ${prevWeek.fullWeekLabel} (${prevWeek.shortDate}) vs ${latestWeek.fullWeekLabel} (${latestWeek.shortDate})`
                : `Profil 7 aspek pada ${latestWeek?.fullWeekLabel} (${latestWeek?.shortDate})`}
            </div>

            <div className="d-flex justify-content-center align-items-center flex-grow-1">
              <svg
                viewBox={`0 0 ${radarChart.size} ${radarChart.size}`}
                style={{ width: '100%', maxWidth: '330px', height: 'auto', display: 'block' }}
                role="img"
                aria-label="Grafik radar 7 aspek perkembangan anak"
              >
                {/* Poligon grid 25, 50, 75, 100 */}
                {radarChart.gridPolygons.map((gp) => (
                  <polygon
                    key={gp.lvl}
                    points={gp.pts}
                    fill={gp.lvl === 100 ? '#f8fafc' : 'none'}
                    stroke="#cbd5e1"
                    strokeWidth={gp.lvl === 100 ? '1.3' : '0.9'}
                    strokeDasharray={gp.lvl === 100 ? undefined : '3 3'}
                  />
                ))}

                {/* Garis sumbu dari pusat ke 7 sudut */}
                {radarChart.axes.map((ax) => (
                  <line
                    key={ax.asp.id_aspek}
                    x1={radarChart.cx}
                    y1={radarChart.cy}
                    x2={ax.end.x}
                    y2={ax.end.y}
                    stroke="#cbd5e1"
                    strokeWidth="1"
                  />
                ))}

                {/* Angka skala di sumbu atas */}
                {[25, 50, 75, 100].map((lvl) => (
                  <text
                    key={`lbl-${lvl}`}
                    x={radarChart.cx + 4}
                    y={radarChart.cy - (lvl / 100) * radarChart.maxR + 3}
                    fontSize="8.5"
                    fill="#94a3b8"
                  >
                    {lvl}
                  </text>
                ))}

                {/* Poligon Minggu Sebelumnya (Orange Putus-Putus) */}
                {radarChart.prevPoly && (
                  <polygon
                    points={radarChart.prevPoly.pointsStr}
                    fill="rgba(249, 115, 22, 0.14)"
                    stroke="#f97316"
                    strokeWidth="2"
                    strokeDasharray="5 3"
                  />
                )}

                {/* Poligon Minggu Terbaru (Hijau Solid) */}
                {radarChart.latestPoly && (
                  <>
                    <polygon
                      points={radarChart.latestPoly.pointsStr}
                      fill="rgba(16, 185, 129, 0.28)"
                      stroke="#065f46"
                      strokeWidth="2.4"
                    />
                    {radarChart.latestPoly.vertices.map((v) => (
                      <circle
                        key={`v-${v.asp.id_aspek}`}
                        cx={v.x}
                        cy={v.y}
                        r="4"
                        fill="#ffffff"
                        stroke="#065f46"
                        strokeWidth="2.2"
                      />
                    ))}
                  </>
                )}

                {/* Label 7 Aspek di sekitar sudut poligon */}
                {radarChart.axes.map((ax) => {
                  const dx = ax.labelPos.x - radarChart.cx;
                  const anchor = Math.abs(dx) < 12 ? 'middle' : dx > 0 ? 'start' : 'end';
                  return (
                    <g key={`txt-${ax.asp.id_aspek}`}>
                      <text
                        x={ax.labelPos.x}
                        y={ax.labelPos.y - 2}
                        textAnchor={anchor}
                        fontSize="10"
                        fontWeight="700"
                        fill="#1e293b"
                      >
                        {ax.asp.short}
                      </text>
                      <text
                        x={ax.labelPos.x}
                        y={ax.labelPos.y + 10}
                        textAnchor={anchor}
                        fontSize="9.5"
                        fontWeight="700"
                        fill="#059669"
                      >
                        {ax.latestVal ?? '-'}
                        {ax.delta !== null && ax.delta !== 0
                          ? ` (${ax.delta > 0 ? `+${ax.delta}` : ax.delta})`
                          : ''}
                      </text>
                    </g>
                  );
                })}
              </svg>
            </div>

            {/* Legenda Radar */}
            <div className="d-flex flex-wrap justify-content-center gap-3 pt-2 border-top small">
              <span className="d-inline-flex align-items-center gap-1">
                <span
                  style={{
                    width: '14px',
                    height: '10px',
                    background: 'rgba(16, 185, 129, 0.32)',
                    border: '2px solid #065f46',
                    borderRadius: '2px',
                    display: 'inline-block',
                  }}
                />
                <span className="text-dark fw-semibold">
                  Terbaru ({latestWeek?.shortDate})
                </span>
              </span>
              {prevWeek && (
                <span className="d-inline-flex align-items-center gap-1">
                  <span
                    style={{
                      width: '14px',
                      height: '10px',
                      background: 'rgba(249, 115, 22, 0.16)',
                      border: '2px dashed #f97316',
                      borderRadius: '2px',
                      display: 'inline-block',
                    }}
                  />
                  <span className="text-muted">
                    Sebelumnya ({prevWeek.shortDate})
                  </span>
                </span>
              )}
            </div>
          </div>
        </div>
      </div>
    </div>
  );
}
