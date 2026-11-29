import React, { useEffect, useState, useCallback } from 'react';
import Layout from '../../components/Layout';
import api from '../../services/api';
import {
  AlertMessage,
  LoadingState,
  EmptyState,
  KesulitanBadge,
  StatusAktifBadge,
} from '../../components/ModulHelpers';

export default function GuruKegiatan() {
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);
  const [message, setMessage] = useState({ type: '', text: '' });

  // Data states
  const [kegiatanList, setKegiatanList] = useState([]);
  const [aspekList, setAspekList] = useState([]);
  const [indikatorList, setIndikatorList] = useState([]);

  // Filter states
  const [filterAspek, setFilterAspek] = useState('');
  const [filterKesulitan, setFilterKesulitan] = useState('');
  const [filterStatus, setFilterStatus] = useState('');
  const [searchQ, setSearchQ] = useState('');

  // Modal: Add/Edit Kegiatan & Detail
  const [formModal, setFormModal] = useState(null);
  const [detailModal, setDetailModal] = useState(null);

  const loadData = useCallback(async () => {
    setLoading(true);
    try {
      const [resKeg, resInd] = await Promise.all([
        api.get('/guru/modul4/kegiatan', {
          id_aspek: filterAspek || undefined,
          tingkat_kesulitan: filterKesulitan || undefined,
          only_active: filterStatus === '' ? undefined : filterStatus,
          q: searchQ.trim() || undefined,
        }),
        api.get('/guru/modul3/indikator', { include_inactive: 0 }),
      ]);

      setKegiatanList(resKeg.kegiatan || []);
      setAspekList(resKeg.meta?.aspek_tersedia || resInd.aspek || []);
      setIndikatorList(resInd.indikator || []);
    } catch (err) {
      setMessage({
        type: 'error',
        text: err.message || 'Gagal memuat katalog kegiatan pembelajaran.',
      });
    } finally {
      setLoading(false);
    }
  }, [filterAspek, filterKesulitan, filterStatus, searchQ]);

  useEffect(() => {
    loadData();
  }, [loadData]);

  const openAddModal = () => {
    setMessage({ type: '', text: '' });
    setFormModal({
      mode: 'add',
      id_kegiatan: null,
      nama_kegiatan: '',
      tingkat_kesulitan: 'sedang',
      deskripsi_kegiatan: '',
      tujuan_pembelajaran: '',
      indikator_dilatih: '',
      alat_bahan: '',
      langkah_pelaksanaan: '',
      hasil_diharapkan: '',
      is_active: 1,
      aspek_ids: [],
      indikator_ids: [],
    });
  };

  const openEditModal = (k) => {
    setMessage({ type: '', text: '' });
    setFormModal({
      mode: 'edit',
      id_kegiatan: k.id_kegiatan,
      nama_kegiatan: k.nama_kegiatan || '',
      tingkat_kesulitan: k.tingkat_kesulitan || 'sedang',
      deskripsi_kegiatan: k.deskripsi_kegiatan || '',
      tujuan_pembelajaran: k.tujuan_pembelajaran || '',
      indikator_dilatih: k.indikator_dilatih || '',
      alat_bahan: k.alat_bahan || '',
      langkah_pelaksanaan: k.langkah_pelaksanaan || '',
      hasil_diharapkan: k.hasil_diharapkan || '',
      is_active: Number(k.is_active ?? 1),
      aspek_ids: (k.aspek_ids || []).map(Number),
      indikator_ids: (k.indikator_ids || []).map(Number),
    });
  };

  const toggleAspek = (idAspek) => {
    setFormModal((prev) => {
      if (!prev) return prev;
      const exists = prev.aspek_ids.includes(idAspek);
      const nextAspek = exists
        ? prev.aspek_ids.filter((id) => id !== idAspek)
        : [...prev.aspek_ids, idAspek];

      // Bersihkan indikator milik aspek yang baru dilepas agar konsisten
      const allowedIndIds = new Set(
        indikatorList
          .filter((i) => nextAspek.includes(Number(i.id_aspek)))
          .map((i) => Number(i.id_indikator))
      );
      const nextInds = prev.indikator_ids.filter((id) => allowedIndIds.has(id));

      return { ...prev, aspek_ids: nextAspek, indikator_ids: nextInds };
    });
  };

  const toggleIndikator = (idIndikator) => {
    setFormModal((prev) => {
      if (!prev) return prev;
      const exists = prev.indikator_ids.includes(idIndikator);
      const nextInds = exists
        ? prev.indikator_ids.filter((id) => id !== idIndikator)
        : [...prev.indikator_ids, idIndikator];
      return { ...prev, indikator_ids: nextInds };
    });
  };

  const handleSave = async (e) => {
    e.preventDefault();
    if (!formModal) return;
    if (!formModal.nama_kegiatan.trim()) {
      setMessage({ type: 'error', text: 'Nama kegiatan pembelajaran wajib diisi.' });
      return;
    }
    if (!formModal.aspek_ids || formModal.aspek_ids.length === 0) {
      setMessage({
        type: 'error',
        text: 'Pilih minimal 1 aspek perkembangan yang terhubung dengan kegiatan.',
      });
      return;
    }

    setSaving(true);
    setMessage({ type: '', text: '' });

    const payload = {
      nama_kegiatan: formModal.nama_kegiatan.trim(),
      tingkat_kesulitan: formModal.tingkat_kesulitan,
      deskripsi_kegiatan: formModal.deskripsi_kegiatan,
      tujuan_pembelajaran: formModal.tujuan_pembelajaran,
      indikator_dilatih: formModal.indikator_dilatih,
      alat_bahan: formModal.alat_bahan,
      langkah_pelaksanaan: formModal.langkah_pelaksanaan,
      hasil_diharapkan: formModal.hasil_diharapkan,
      is_active: Number(formModal.is_active) ? 1 : 0,
      aspek_ids: formModal.aspek_ids,
      indikator_ids: formModal.indikator_ids,
    };

    try {
      const res =
        formModal.mode === 'add'
          ? await api.post('/guru/modul4/kegiatan', payload)
          : await api.put(`/guru/modul4/kegiatan/${formModal.id_kegiatan}`, payload);

      setMessage({
        type: 'success',
        text: res.message || 'Kegiatan pembelajaran berhasil disimpan.',
      });
      setFormModal(null);
      loadData();
    } catch (err) {
      setMessage({
        type: 'error',
        text: err.message || 'Gagal menyimpan kegiatan pembelajaran.',
      });
    } finally {
      setSaving(false);
    }
  };

  const handleToggleStatus = async (k) => {
    const nextActive = Number(k.is_active) === 1 ? 0 : 1;
    setMessage({ type: '', text: '' });
    try {
      const res = await api.patch(`/guru/modul4/kegiatan/${k.id_kegiatan}/status`, {
        is_active: nextActive,
      });
      setMessage({
        type: 'success',
        text: res.message || 'Status kegiatan berhasil diperbarui.',
      });
      loadData();
    } catch (err) {
      setMessage({
        type: 'error',
        text: err.message || 'Gagal mengubah status kegiatan.',
      });
    }
  };

  const handleDelete = async (k) => {
    if (!window.confirm(`Hapus kegiatan "${k.nama_kegiatan}" secara permanen?`)) return;
    setMessage({ type: '', text: '' });
    try {
      const res = await api.delete(`/guru/modul4/kegiatan/${k.id_kegiatan}`);
      setMessage({
        type: 'success',
        text: res.message || 'Kegiatan pembelajaran berhasil dihapus.',
      });
      loadData();
    } catch (err) {
      setMessage({
        type: 'error',
        text: err.message || 'Kegiatan pembelajaran tidak dapat dihapus.',
      });
    }
  };

  const availableIndikatorsForForm = formModal
    ? indikatorList.filter((i) => formModal.aspek_ids.includes(Number(i.id_aspek)))
    : [];

  return (
    <Layout title="Bank Kegiatan Pembelajaran">
      <div className="page-header-card">
        <div>
          <h1 className="page-header-title">
            <i className="fas fa-puzzle-piece" />
            <span>Bank Kegiatan Pembelajaran</span>
          </h1>
          <p className="page-header-desc">
            Kelola bank dan katalog kegiatan pembelajaran berbasis aspek dan indikator perkembangan,
            lengkap dengan tingkat kesulitan (Mudah, Sedang, Sulit) sebagai alternatif rekomendasi SPK SAW.
          </p>
        </div>
        <button
          type="button"
          className="btn-theme btn-theme-orange"
          onClick={openAddModal}
        >
          <i className="fas fa-plus" /> Tambah Kegiatan
        </button>
      </div>

      <AlertMessage message={message} onClose={() => setMessage({ type: '', text: '' })} />

      <div className="theme-card">
        <div className="theme-card-header">
          <h3 className="theme-card-title">
            <i className="fas fa-list" />
            <span>Daftar Kegiatan Pembelajaran ({kegiatanList.length})</span>
          </h3>

          <div className="d-flex flex-wrap gap-2">
            <input
              type="text"
              className="form-control-theme"
              style={{ width: '190px' }}
              placeholder="Cari kegiatan..."
              value={searchQ}
              onChange={(e) => setSearchQ(e.target.value)}
            />
            <select
              className="form-select-theme"
              style={{ width: '185px' }}
              value={filterAspek}
              onChange={(e) => setFilterAspek(e.target.value)}
            >
              <option value="">Semua Aspek</option>
              {aspekList.map((a) => (
                <option key={a.id_aspek} value={a.id_aspek}>
                  {a.nama_aspek}
                </option>
              ))}
            </select>
            <select
              className="form-select-theme"
              style={{ width: '140px' }}
              value={filterKesulitan}
              onChange={(e) => setFilterKesulitan(e.target.value)}
            >
              <option value="">Semua Tingkat</option>
              <option value="mudah">Mudah</option>
              <option value="sedang">Sedang</option>
              <option value="sulit">Sulit</option>
            </select>
            <select
              className="form-select-theme"
              style={{ width: '135px' }}
              value={filterStatus}
              onChange={(e) => setFilterStatus(e.target.value)}
            >
              <option value="">Semua Status</option>
              <option value="1">Aktif</option>
              <option value="0">Nonaktif</option>
            </select>
          </div>
        </div>

        {loading ? (
          <LoadingState label="Memuat daftar kegiatan pembelajaran..." />
        ) : kegiatanList.length === 0 ? (
          <EmptyState
            icon="fa-puzzle-piece"
            title="Belum ada kegiatan pembelajaran"
            desc="Tambahkan kegiatan pembelajaran pertama dan hubungkan dengan aspek serta indikator perkembangan."
            action={
              <button
                type="button"
                className="btn-theme btn-theme-orange"
                onClick={openAddModal}
              >
                <i className="fas fa-plus" /> Buat Kegiatan Baru
              </button>
            }
          />
        ) : (
          <div className="theme-table-wrapper">
            <table className="theme-table">
              <thead>
                <tr>
                  <th>Nama Kegiatan &amp; Tujuan</th>
                  <th>Aspek Terhubung</th>
                  <th>Tingkat Kesulitan</th>
                  <th>Status</th>
                  <th>Aksi</th>
                </tr>
              </thead>
              <tbody>
                {kegiatanList.map((k) => (
                  <tr key={k.id_kegiatan}>
                    <td>
                      <div className="fw-bold text-dark">{k.nama_kegiatan}</div>
                      <div className="small text-muted">
                        {k.tujuan_pembelajaran || k.deskripsi_kegiatan || '-'}
                      </div>
                      {(k.indikator || []).length > 0 && (
                        <div className="small text-success mt-1">
                          <i className="fas fa-check-square me-1" />
                          {k.indikator.length} indikator terhubung
                        </div>
                      )}
                    </td>
                    <td>
                      <div className="d-flex flex-wrap gap-1">
                        {(k.aspek || []).map((a) => (
                          <span key={a.id_aspek} className="badge-theme badge-dark-green">
                            {a.nama_aspek}
                          </span>
                        ))}
                      </div>
                    </td>
                    <td>
                      <KesulitanBadge tingkat={k.tingkat_kesulitan} />
                    </td>
                    <td>
                      <StatusAktifBadge active={k.is_active} />
                    </td>
                    <td className="text-nowrap">
                      <div className="d-flex gap-1 flex-wrap">
                        <button
                          type="button"
                          className="btn-theme btn-theme-outline btn-sm-action"
                          onClick={() => setDetailModal(k)}
                          title="Detail Lengkap"
                        >
                          <i className="fas fa-eye" />
                        </button>
                        <button
                          type="button"
                          className="btn-theme btn-theme-green btn-sm-action"
                          onClick={() => openEditModal(k)}
                          title="Ubah Kegiatan"
                        >
                          <i className="fas fa-edit" />
                        </button>
                        <button
                          type="button"
                          className="btn-theme btn-theme-orange btn-sm-action"
                          onClick={() => handleToggleStatus(k)}
                          title={Number(k.is_active) === 1 ? 'Nonaktifkan' : 'Aktifkan'}
                        >
                          <i
                            className={`fas ${
                              Number(k.is_active) === 1 ? 'fa-toggle-on' : 'fa-toggle-off'
                            }`}
                          />
                        </button>
                        <button
                          type="button"
                          className="btn-theme btn-theme-danger btn-sm-action"
                          disabled={k.bisa_dihapus === false}
                          title={
                            k.bisa_dihapus === false
                              ? 'Kegiatan sedang digunakan dan tidak dapat dihapus'
                              : 'Hapus Kegiatan'
                          }
                          onClick={() => handleDelete(k)}
                        >
                          <i className="fas fa-trash" />
                        </button>
                      </div>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </div>

      {/* MODAL FORM ADD / EDIT KEGIATAN */}
      {formModal && (
        <div className="theme-modal-backdrop" onClick={() => setFormModal(null)}>
          <div
            className="theme-modal"
            style={{ maxWidth: '820px' }}
            onClick={(e) => e.stopPropagation()}
          >
            <div className="theme-modal-header">
              <h4>
                <i className="fas fa-puzzle-piece" />{' '}
                {formModal.mode === 'add'
                  ? 'Tambah Kegiatan Pembelajaran'
                  : 'Ubah Kegiatan Pembelajaran'}
              </h4>
              <button
                type="button"
                className="theme-modal-close"
                onClick={() => setFormModal(null)}
              >
                <i className="fas fa-times" />
              </button>
            </div>
            <form onSubmit={handleSave}>
              <div className="theme-modal-body">
                <div className="row g-3">
                  <div className="col-md-8">
                    <label className="form-label-theme">Nama Kegiatan Pembelajaran *</label>
                    <input
                      type="text"
                      className="form-control-theme"
                      placeholder="Contoh: Bermain Kolase Bentuk Geometri"
                      value={formModal.nama_kegiatan}
                      onChange={(e) =>
                        setFormModal({ ...formModal, nama_kegiatan: e.target.value })
                      }
                      required
                    />
                  </div>
                  <div className="col-md-4">
                    <label className="form-label-theme">Tingkat Kesulitan *</label>
                    <select
                      className="form-select-theme"
                      value={formModal.tingkat_kesulitan}
                      onChange={(e) =>
                        setFormModal({ ...formModal, tingkat_kesulitan: e.target.value })
                      }
                    >
                      <option value="mudah">Mudah</option>
                      <option value="sedang">Sedang</option>
                      <option value="sulit">Sulit</option>
                    </select>
                  </div>

                  <div className="col-12">
                    <label className="form-label-theme">
                      Aspek Perkembangan Terhubung * (Pilih minimal 1)
                    </label>
                    <div className="d-flex flex-wrap gap-2">
                      {aspekList.map((a) => {
                        const checked = formModal.aspek_ids.includes(Number(a.id_aspek));
                        return (
                          <label
                            key={a.id_aspek}
                            className={`px-3 py-2 rounded-3 border small fw-semibold d-flex align-items-center gap-2 ${
                              checked ? 'bg-success text-white border-success' : 'bg-light text-dark'
                            }`}
                            style={{ cursor: 'pointer' }}
                          >
                            <input
                              type="checkbox"
                              checked={checked}
                              onChange={() => toggleAspek(Number(a.id_aspek))}
                            />
                            {a.nama_aspek}
                          </label>
                        );
                      })}
                    </div>
                  </div>

                  <div className="col-12">
                    <label className="form-label-theme">
                      Indikator Pengamatan Terkait (Sesuai Aspek Dipilih)
                    </label>
                    {formModal.aspek_ids.length === 0 ? (
                      <p className="small text-muted fst-italic mb-0">
                        Pilih minimal 1 aspek di atas untuk menampilkan daftar indikator terkait.
                      </p>
                    ) : availableIndikatorsForForm.length === 0 ? (
                      <p className="small text-muted fst-italic mb-0">
                        Tidak ada indikator aktif pada aspek yang dipilih.
                      </p>
                    ) : (
                      <div
                        className="p-2 border rounded-3 bg-light"
                        style={{ maxHeight: '160px', overflowY: 'auto' }}
                      >
                        {availableIndikatorsForForm.map((ind) => (
                          <label
                            key={ind.id_indikator}
                            className="d-flex align-items-start gap-2 small mb-1"
                            style={{ cursor: 'pointer' }}
                          >
                            <input
                              type="checkbox"
                              className="mt-1"
                              checked={formModal.indikator_ids.includes(Number(ind.id_indikator))}
                              onChange={() => toggleIndikator(Number(ind.id_indikator))}
                            />
                            <span>
                              <strong className="text-success">[{ind.nama_aspek}]</strong>{' '}
                              {ind.nama_indikator}
                            </span>
                          </label>
                        ))}
                      </div>
                    )}
                  </div>

                  <div className="col-md-6">
                    <label className="form-label-theme">Deskripsi Kegiatan</label>
                    <textarea
                      rows="2"
                      className="form-control-theme"
                      value={formModal.deskripsi_kegiatan}
                      onChange={(e) =>
                        setFormModal({ ...formModal, deskripsi_kegiatan: e.target.value })
                      }
                    />
                  </div>
                  <div className="col-md-6">
                    <label className="form-label-theme">Tujuan Pembelajaran</label>
                    <textarea
                      rows="2"
                      className="form-control-theme"
                      value={formModal.tujuan_pembelajaran}
                      onChange={(e) =>
                        setFormModal({ ...formModal, tujuan_pembelajaran: e.target.value })
                      }
                    />
                  </div>
                  <div className="col-md-6">
                    <label className="form-label-theme">Ringkasan Indikator Dilatih</label>
                    <textarea
                      rows="2"
                      className="form-control-theme"
                      value={formModal.indikator_dilatih}
                      onChange={(e) =>
                        setFormModal({ ...formModal, indikator_dilatih: e.target.value })
                      }
                    />
                  </div>
                  <div className="col-md-6">
                    <label className="form-label-theme">Alat &amp; Bahan</label>
                    <textarea
                      rows="2"
                      className="form-control-theme"
                      value={formModal.alat_bahan}
                      onChange={(e) =>
                        setFormModal({ ...formModal, alat_bahan: e.target.value })
                      }
                    />
                  </div>
                  <div className="col-md-6">
                    <label className="form-label-theme">Langkah Pelaksanaan</label>
                    <textarea
                      rows="3"
                      className="form-control-theme"
                      value={formModal.langkah_pelaksanaan}
                      onChange={(e) =>
                        setFormModal({ ...formModal, langkah_pelaksanaan: e.target.value })
                      }
                    />
                  </div>
                  <div className="col-md-6">
                    <label className="form-label-theme">Hasil yang Diharapkan</label>
                    <textarea
                      rows="3"
                      className="form-control-theme"
                      value={formModal.hasil_diharapkan}
                      onChange={(e) =>
                        setFormModal({ ...formModal, hasil_diharapkan: e.target.value })
                      }
                    />
                  </div>
                  <div className="col-12">
                    <label className="d-flex align-items-center gap-2 fw-semibold">
                      <input
                        type="checkbox"
                        checked={Number(formModal.is_active) === 1}
                        onChange={(e) =>
                          setFormModal({
                            ...formModal,
                            is_active: e.target.checked ? 1 : 0,
                          })
                        }
                      />
                      Kegiatan Aktif &amp; Siap Digunakan untuk Rekomendasi
                    </label>
                  </div>
                </div>
              </div>
              <div className="theme-modal-footer">
                <button
                  type="button"
                  className="btn-theme btn-theme-outline"
                  onClick={() => setFormModal(null)}
                >
                  Batal
                </button>
                <button
                  type="submit"
                  className="btn-theme btn-theme-orange"
                  disabled={saving}
                >
                  <i className="fas fa-save" />{' '}
                  {saving ? 'Menyimpan...' : 'Simpan Kegiatan'}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}

      {/* MODAL DETAIL KEGIATAN */}
      {detailModal && (
        <div className="theme-modal-backdrop" onClick={() => setDetailModal(null)}>
          <div className="theme-modal" style={{ maxWidth: '720px' }} onClick={(e) => e.stopPropagation()}>
            <div className="theme-modal-header">
              <h4>
                <i className="fas fa-puzzle-piece" /> {detailModal.nama_kegiatan}
              </h4>
              <button
                type="button"
                className="theme-modal-close"
                onClick={() => setDetailModal(null)}
              >
                <i className="fas fa-times" />
              </button>
            </div>
            <div className="theme-modal-body">
              <div className="d-flex flex-wrap gap-2 mb-3">
                <KesulitanBadge tingkat={detailModal.tingkat_kesulitan} />
                <StatusAktifBadge active={detailModal.is_active} />
                {(detailModal.aspek || []).map((a) => (
                  <span key={a.id_aspek} className="badge-theme badge-dark-green">
                    {a.nama_aspek}
                  </span>
                ))}
              </div>
              <div className="row g-3 small">
                <div className="col-md-6">
                  <strong>Deskripsi:</strong>
                  <p className="text-muted mb-0">{detailModal.deskripsi_kegiatan || '-'}</p>
                </div>
                <div className="col-md-6">
                  <strong>Tujuan Pembelajaran:</strong>
                  <p className="text-muted mb-0">{detailModal.tujuan_pembelajaran || '-'}</p>
                </div>
                <div className="col-md-6">
                  <strong>Alat &amp; Bahan:</strong>
                  <p className="text-muted mb-0">{detailModal.alat_bahan || '-'}</p>
                </div>
                <div className="col-md-6">
                  <strong>Hasil Diharapkan:</strong>
                  <p className="text-muted mb-0">{detailModal.hasil_diharapkan || '-'}</p>
                </div>
                <div className="col-12">
                  <strong>Langkah Pelaksanaan:</strong>
                  <p className="text-muted mb-0" style={{ whiteSpace: 'pre-line' }}>
                    {detailModal.langkah_pelaksanaan || '-'}
                  </p>
                </div>
                {(detailModal.indikator || []).length > 0 && (
                  <div className="col-12">
                    <strong>Indikator Pengamatan Terhubung:</strong>
                    <ul className="mb-0 mt-1 ps-3">
                      {detailModal.indikator.map((ind) => (
                        <li key={ind.id_indikator}>
                          <strong className="text-success">[{ind.nama_aspek}]</strong>{' '}
                          {ind.nama_indikator}
                        </li>
                      ))}
                    </ul>
                  </div>
                )}
              </div>
            </div>
            <div className="theme-modal-footer">
              <button
                type="button"
                className="btn-theme btn-theme-outline"
                onClick={() => setDetailModal(null)}
              >
                Tutup
              </button>
            </div>
          </div>
        </div>
      )}
    </Layout>
  );
}

