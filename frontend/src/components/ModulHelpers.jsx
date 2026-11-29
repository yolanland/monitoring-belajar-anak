import React from 'react';

export function formatTanggalId(dateStr) {
  if (!dateStr) return '-';
  try {
    const d = new Date(dateStr);
    if (Number.isNaN(d.getTime())) return String(dateStr);
    return d.toLocaleDateString('id-ID', {
      day: '2-digit',
      month: 'short',
      year: 'numeric',
    });
  } catch {
    return String(dateStr);
  }
}

export function formatWaktuId(dateTimeStr) {
  if (!dateTimeStr) return '-';
  try {
    const normalized = String(dateTimeStr).replace(' ', 'T');
    const d = new Date(normalized);
    if (Number.isNaN(d.getTime())) return String(dateTimeStr);
    return d.toLocaleString('id-ID', {
      day: '2-digit',
      month: 'short',
      year: 'numeric',
      hour: '2-digit',
      minute: '2-digit',
    });
  } catch {
    return String(dateTimeStr);
  }
}

export function KesulitanBadge({ tingkat }) {
  const val = (tingkat || 'sedang').toLowerCase();
  const cls =
    val === 'mudah'
      ? 'badge-green'
      : val === 'sulit'
      ? 'badge-danger'
      : 'badge-orange';
  const label =
    val === 'mudah' ? 'Mudah' : val === 'sulit' ? 'Sulit' : 'Sedang';
  return (
    <span className={`badge-theme ${cls}`}>
      <i className="fas fa-signal" /> {label}
    </span>
  );
}

export function StatusAktifBadge({ active }) {
  const isAct = Number(active) === 1 || active === true;
  return (
    <span className={`badge-theme ${isAct ? 'badge-green' : 'badge-danger'}`}>
      <i className={`fas ${isAct ? 'fa-check-circle' : 'fa-ban'}`} />{' '}
      {isAct ? 'Aktif' : 'Nonaktif'}
    </span>
  );
}

export function ScoreBar({ nilai }) {
  const num = Number(nilai);
  const valid = Number.isFinite(num) ? Math.max(0, Math.min(100, num)) : 0;
  const barColor =
    valid >= 80
      ? 'var(--green-light)'
      : valid >= 60
      ? 'var(--green-mid)'
      : valid >= 40
      ? 'var(--orange-primary)'
      : 'var(--danger)';

  return (
    <div className="d-flex align-items-center gap-2">
      <div
        className="flex-grow-1 rounded-pill overflow-hidden"
        style={{ height: '8px', background: '#e2e8f0', minWidth: '64px' }}
      >
        <div
          style={{
            width: `${valid}%`,
            height: '100%',
            background: barColor,
            transition: 'width 0.3s ease',
          }}
        />
      </div>
      <span className="fw-bold small text-dark" style={{ minWidth: '34px' }}>
        {Number.isFinite(num) ? num : '-'}
      </span>
    </div>
  );
}

export function AlertMessage({ message, onClose }) {
  if (!message || !message.text) return null;
  const isError = message.type === 'error';
  const isInfo = message.type === 'info';
  const alertCls = isError
    ? 'alert-danger'
    : isInfo
    ? 'alert-warning'
    : 'alert-success';
  const iconCls = isError
    ? 'fa-exclamation-circle'
    : isInfo
    ? 'fa-info-circle'
    : 'fa-check-circle';

  return (
    <div
      className={`alert ${alertCls} d-flex align-items-center justify-content-between mb-4`}
      role="alert"
    >
      <span className="d-flex align-items-center gap-2">
        <i className={`fas ${iconCls}`} />
        <span>{message.text}</span>
      </span>
      {onClose && (
        <button
          type="button"
          className="btn-close"
          aria-label="Tutup pesan"
          onClick={onClose}
        />
      )}
    </div>
  );
}

export function LoadingState({ label = 'Memuat data...' }) {
  return (
    <div className="text-center py-5">
      <div className="spinner-border text-success" role="status">
        <span className="visually-hidden">Loading...</span>
      </div>
      <p className="mt-2 text-muted fw-medium mb-0">{label}</p>
    </div>
  );
}

export function EmptyState({ icon = 'fa-folder-open', title, desc, action }) {
  return (
    <div className="text-center py-5 text-muted px-3">
      <i className={`fas ${icon} fs-1 text-success opacity-50 mb-3 d-block`} />
      <h5 className="fw-bold text-dark">{title}</h5>
      {desc && <p className="mb-3">{desc}</p>}
      {action}
    </div>
  );
}

