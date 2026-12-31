import React from 'react';

export function formatPreferensi(val) {
  const n = Number(val);
  if (!Number.isFinite(n)) return '-';
  return n.toFixed(4);
}

export function formatAngkaSaw(val) {
  const n = Number(val);
  if (!Number.isFinite(n)) return '-';
  return Number.isInteger(n) ? String(n) : n.toFixed(4).replace(/\.?0+$/, '');
}

export function formatKodeVersi(kode) {
  if (!kode) return '-';
  if (
    kode === 'V1-DRAFT-AWAL' ||
    kode === 'Versi 1.0 (Standar PAUD)' ||
    kode === 'Versi 1.0 (Standar 7 Aspek PAUD)'
  ) {
    return 'Perhitungan SAW';
  }
  return kode;
}

export function StatusPenilaianBadge({ status }) {
  if (status === 'lengkap_7_aspek') {
    return (
      <span className="badge-theme badge-green">
        <i className="fas fa-check-circle" /> Siap Dihitung (7 Aspek Lengkap)
      </span>
    );
  }
  if (status === 'belum_lengkap') {
    return (
      <span className="badge-theme badge-orange">
        <i className="fas fa-exclamation-triangle" /> Penilaian Belum Lengkap
      </span>
    );
  }
  return (
    <span className="badge-theme badge-danger">
      <i className="fas fa-times-circle" /> Belum Ada Penilaian
    </span>
  );
}

export function StatusPerhitunganBadge({ status }) {
  if (status === 'selesai') {
    return (
      <span className="badge-theme badge-green">
        <i className="fas fa-check-double" /> Rekomendasi Tersedia
      </span>
    );
  }
  if (status === 'sebagian') {
    return (
      <span className="badge-theme badge-orange">
        <i className="fas fa-exclamation-circle" /> Tersedia Sebagian / Perlu Tinjauan
      </span>
    );
  }
  if (status === 'terkendala') {
    return (
      <span className="badge-theme badge-danger">
        <i className="fas fa-ban" /> Perhitungan Terkendala
      </span>
    );
  }
  return (
    <span className="badge-theme badge-blue">
      <i className="fas fa-clock" /> Belum Dihitung
    </span>
  );
}

export function StatusAspekBadge({ status }) {
  if (status === 'direkomendasikan') {
    return (
      <span className="badge-theme badge-green">
        <i className="fas fa-check-circle" /> Rekomendasi Tersedia
      </span>
    );
  }
  if (status === 'seri_perlu_konfirmasi') {
    return (
      <span className="badge-theme badge-orange">
        <i className="fas fa-balance-scale" /> Perlu Konfirmasi Hasil Seri
      </span>
    );
  }
  return (
    <span className="badge-theme badge-danger">
      <i className="fas fa-info-circle" /> Belum Tersedia
    </span>
  );
}

export function StatusKonfigurasiBadge({ status, isActive }) {
  if (status === 'tervalidasi' && Number(isActive) === 1) {
    return (
      <span className="badge-theme badge-green">
        <i className="fas fa-shield-alt" /> Tervalidasi & Aktif
      </span>
    );
  }
  if (status === 'tervalidasi') {
    return (
      <span className="badge-theme badge-dark-green">
        <i className="fas fa-check" /> Tervalidasi (Nonaktif)
      </span>
    );
  }
  if (status === 'arsip') {
    return (
      <span className="badge-theme badge-blue">
        <i className="fas fa-archive" /> Arsip
      </span>
    );
  }
  return (
    <span className="badge-theme badge-orange">
      <i className="fas fa-edit" /> Draft (Belum Divalidasi)
    </span>
  );
}

export function PemicuLabel({ pemicu }) {
  const map = {
    auto_modul3: 'Otomatis saat simpan/revisi penilaian 7 aspek',
    manual_guru: 'Perhitungan manual oleh Guru',
    hitung_ulang_guru: 'Perhitungan ulang oleh Guru',
    recalc_guru: 'Perhitungan ulang oleh Guru',
  };
  return <span>{map[pemicu] || 'Perhitungan SPK'}</span>;
}

