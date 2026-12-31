import React, { useEffect, useState, useCallback, useRef } from 'react';
import { useSearchParams } from 'react-router-dom';
import Layout from '../../components/Layout';
import api, { getFotoUrl } from '../../services/api';
import { useAuth } from '../../context/AuthContext';
import { formatWaktuId } from '../../components/ModulHelpers';
import { sweetConfirm, sweetPrompt } from '../../utils/sweetAlert';

export default function AdminPengaturan() {
  const { user, refreshUser } = useAuth();
  const [searchParams, setSearchParams] = useSearchParams();
  const initialTab =
    searchParams.get('tab') === 'reset-password' ? 'reset-password' : 'profil';
  const [activeTab, setActiveTab] = useState(initialTab);

  useEffect(() => {
    const qTab = searchParams.get('tab');
    if (qTab === 'reset-password') {
      setActiveTab('reset-password');
    } else if (qTab === 'profil') {
      setActiveTab('profil');
    }
  }, [searchParams]);

  const handleTabSwitch = (nextTab) => {
    setActiveTab(nextTab);
    setMessage({ type: '', text: '' });
    if (nextTab === 'reset-password') {
      setSearchParams({ tab: 'reset-password' }, { replace: true });
    } else {
      setSearchParams({}, { replace: true });
    }
  };

  // Tab 1: Profil & Password
  const [adminData, setAdminData] = useState({
    nama: user?.nama || '',
    username: user?.username || '',
    no_hp: user?.no_hp || '',
    foto: user?.foto || '',
    foto_url: user?.foto_url || '',
  });
  const [fotoFile, setFotoFile] = useState(null);
  const [fotoPreview, setFotoPreview] = useState('');
  const fotoInputRef = useRef(null);
  const [passwords, setPasswords] = useState({ old: '', new: '', confirm: '' });
  const [loading, setLoading] = useState(false);
  const [message, setMessage] = useState({ type: '', text: '' });

  // Tab 2: Permintaan Reset Password
  const [resetRequests, setResetRequests] = useState([]);
  const [resetCounts, setResetCounts] = useState({
    menunggu: 0,
    disetujui: 0,
    ditolak: 0,
    total: 0,
  });
  const [resetFilter, setResetFilter] = useState('menunggu');
  const [loadingResets, setLoadingResets] = useState(false);
  const [processingId, setProcessingId] = useState(null);

  // Modal hasil password sementara sekali tampil
  const [tempPassModal, setTempPassModal] = useState(null);
  const [copiedTempPass, setCopiedTempPass] = useState(false);

  useEffect(() => {
    api
      .get('/admin/pengaturan')
      .then((res) => {
        const u = res.admin || res.user || res.data || {};
        setAdminData({
          nama: u.nama || '',
          username: u.username || '',
          no_hp: u.no_hp || '',
          foto: u.foto || '',
          foto_url: u.foto_url || '',
        });
      })
      .catch(() => {});
  }, []);

  const loadPasswordResets = useCallback(async (statusFilter = resetFilter) => {
    setLoadingResets(true);
    try {
      const params = statusFilter && statusFilter !== 'semua' ? { status: statusFilter } : {};
      const res = await api.get('/admin/password-resets', params);
      setResetRequests(res.requests || res.data?.requests || []);
      if (res.counts || res.data?.counts) {
        setResetCounts(res.counts || res.data.counts);
      }
    } catch (err) {
      setMessage({
        type: 'error',
        text: err.message || 'Gagal memuat daftar permintaan reset password.',
      });
    } finally {
      setLoadingResets(false);
    }
  }, [resetFilter]);

  // Selalu muat daftar/jumlah permintaan reset agar badge tab langsung akurat
  useEffect(() => {
    loadPasswordResets(resetFilter);
  }, [loadPasswordResets, resetFilter]);

  const handleUpdateFoto = async (e) => {
    e.preventDefault();
    if (!fotoFile) {
      setMessage({ type: 'error', text: 'Pilih file foto terlebih dahulu.' });
      return;
    }
    setLoading(true);
    setMessage({ type: '', text: '' });
    try {
      const fd = new FormData();
      fd.append('aksi', 'foto');
      fd.append('foto', fotoFile);
      const res = await api.post('/admin/pengaturan', fd);
      setMessage({
        type: 'success',
        text: res.message || 'Foto profil berhasil diperbarui.',
      });
      if (res.foto_url || res.foto) {
        setAdminData((prev) => ({
          ...prev,
          foto: res.foto || prev.foto,
          foto_url: res.foto_url || prev.foto_url,
        }));
      }
      setFotoFile(null);
      setFotoPreview('');
      if (fotoInputRef.current) fotoInputRef.current.value = '';
      await refreshUser();
    } catch (err) {
      setMessage({
        type: 'error',
        text: err.message || 'Gagal memperbarui foto profil.',
      });
    } finally {
      setLoading(false);
    }
  };

  const handleUpdateAkun = async (e) => {
    e.preventDefault();
    setLoading(true);
    setMessage({ type: '', text: '' });
    try {
      const res = await api.post('/admin/pengaturan', {
        aksi: 'akun',
        nama: adminData.nama,
        username: adminData.username,
        no_hp: adminData.no_hp,
      });
      setMessage({
        type: 'success',
        text: res.message || 'Informasi akun berhasil diperbarui.',
      });
      await refreshUser();
    } catch (err) {
      setMessage({
        type: 'error',
        text: err.message || 'Gagal memperbarui akun.',
      });
    } finally {
      setLoading(false);
    }
  };

  const handleUpdatePassword = async (e) => {
    e.preventDefault();
    if (passwords.new.length < 6) {
      setMessage({ type: 'error', text: 'Password baru minimal 6 karakter.' });
      return;
    }
    if (passwords.new !== passwords.confirm) {
      setMessage({ type: 'error', text: 'Konfirmasi password baru tidak cocok.' });
      return;
    }
    setLoading(true);
    setMessage({ type: '', text: '' });
    try {
      const res = await api.post('/admin/pengaturan', {
        aksi: 'password',
        old: passwords.old,
        new: passwords.new,
      });
      setMessage({
        type: 'success',
        text: res.message || 'Password berhasil diubah.',
      });
      setPasswords({ old: '', new: '', confirm: '' });
    } catch (err) {
      setMessage({
        type: 'error',
        text: err.message || 'Gagal mengubah password.',
      });
    } finally {
      setLoading(false);
    }
  };

  const handleApproveReset = async (reqItem) => {
    const label = reqItem.nama_akun || reqItem.username_input;
    const ok = await sweetConfirm({
      title: 'Setujui Reset Password?',
      text: `Setujui reset password untuk "${label}" (${
        reqItem.role === 'guru' ? 'Guru' : 'Orang Tua'
      })?\n\nSistem akan membuat password sementara acak 8 karakter, memutus sesi login lama akun ini, dan mewajibkan pengguna membuat password baru saat login berikutnya.`,
      icon: 'question',
      confirmText: 'Ya, Setujui',
      confirmVariant: 'green',
    });
    if (!ok) return;

    setProcessingId(reqItem.id_request);
    setMessage({ type: '', text: '' });
    try {
      const res = await api.post(`/admin/password-resets/${reqItem.id_request}/approve`, {});
      const data = res.data || res;
      setCopiedTempPass(false);
      setTempPassModal({
        nama_akun: data.nama_akun || label,
        username_akun: data.username_akun || reqItem.username_akun || reqItem.username_input,
        role: data.role || reqItem.role,
        no_hp_input: reqItem.no_hp_input,
        temporary_password: data.temporary_password,
      });
      setMessage({
        type: 'success',
        text: res.message || 'Password sementara berhasil dibuat.',
      });
      await loadPasswordResets(resetFilter);
    } catch (err) {
      setMessage({
        type: 'error',
        text: err.message || 'Gagal menyetujui permintaan reset password.',
      });
    } finally {
      setProcessingId(null);
    }
  };

  const handleRejectReset = async (reqItem) => {
    const alasan = await sweetPrompt({
      title: 'Tolak Permintaan Reset Password',
      text: `Masukkan alasan penolakan untuk permintaan "${reqItem.username_input}" (opsional):`,
      icon: 'warning',
      defaultValue: 'Identitas tidak cocok dengan data sekolah',
      placeholder: 'Tulis alasan penolakan...',
      confirmText: 'Tolak Permintaan',
      confirmVariant: 'danger',
    });
    if (alasan === null) return;

    setProcessingId(reqItem.id_request);
    setMessage({ type: '', text: '' });
    try {
      const res = await api.post(`/admin/password-resets/${reqItem.id_request}/reject`, {
        catatan_admin: alasan.trim(),
      });
      setMessage({
        type: 'success',
        text: res.message || 'Permintaan reset password telah ditolak.',
      });
      await loadPasswordResets(resetFilter);
    } catch (err) {
      setMessage({
        type: 'error',
        text: err.message || 'Gagal menolak permintaan reset password.',
      });
    } finally {
      setProcessingId(null);
    }
  };

  const handleCopyTempPassword = async (text) => {
    try {
      await navigator.clipboard.writeText(text);
      setCopiedTempPass(true);
      setTimeout(() => setCopiedTempPass(false), 2500);
    } catch {
      // Fallback bila clipboard API diblokir
    }
  };

  return (
    <Layout title="Pengaturan Akun">
      <div className="page-header-card">
        <div>
          <h1 className="page-header-title">
            <i className="fas fa-cog" />
            <span>Pengaturan Akun & Keamanan</span>
          </h1>
          <p className="page-header-desc">
            Kelola profil administrator, kata sandi, dan verifikasi permintaan reset password akun
          </p>
        </div>
      </div>

      {/* NAVIGASI 2 TAB PENGATURAN ADMIN */}
      <div className="d-flex flex-wrap gap-2 mb-4">
        <button
          type="button"
          className={`btn-theme ${
            activeTab === 'profil' ? 'btn-theme-green' : 'btn-theme-outline'
          } btn-sm-action`}
          onClick={() => handleTabSwitch('profil')}
        >
          <i className="fas fa-user-cog" /> Profil & Password
        </button>

        <button
          type="button"
          className={`btn-theme ${
            activeTab === 'reset-password' ? 'btn-theme-green' : 'btn-theme-outline'
          } btn-sm-action`}
          onClick={() => handleTabSwitch('reset-password')}
        >
          <i className="fas fa-key" /> Permintaan Reset Password
          {resetCounts.menunggu > 0 && (
            <span className="badge bg-warning text-dark ms-1">
              {resetCounts.menunggu}
            </span>
          )}
        </button>
      </div>

      {message.text && (
        <div
          className={`alert ${
            message.type === 'error' ? 'alert-danger' : 'alert-success'
          } d-flex align-items-center justify-content-between mb-4`}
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

      {/* ==================== TAB 1: PROFIL & PASSWORD ==================== */}
      {activeTab === 'profil' && (
        <div className="row g-4">
          {/* Card 1: Foto Profil Admin */}
          <div className="col-lg-4">
            <div className="theme-card h-100">
              <div className="theme-card-header">
                <h3 className="theme-card-title">
                  <i className="fas fa-user-circle" />
                  <span>Foto Profil Admin</span>
                </h3>
              </div>
              <p className="small text-muted mb-3">
                Foto profil yang ditampilkan pada akun Administrator.
              </p>
              <form onSubmit={handleUpdateFoto} className="text-center">
                <img
                  src={fotoPreview || adminData.foto_url || getFotoUrl(adminData.foto, 'admin')}
                  alt="Admin Avatar"
                  style={{
                    width: '130px',
                    height: '130px',
                    borderRadius: '50%',
                    objectFit: 'cover',
                    border: '4px solid #10b981',
                    marginBottom: '16px',
                    boxShadow: '0 8px 16px rgba(6, 95, 70, 0.15)',
                  }}
                  onError={(e) => {
                    e.currentTarget.onerror = null;
                    e.currentTarget.src = getFotoUrl('default-avatar.jpg', 'admin');
                  }}
                />
                <div className="mb-3 text-start">
                  <label className="form-label-theme">Pilih Foto Profil Baru (Maks. 2MB)</label>
                  <input
                    ref={fotoInputRef}
                    type="file"
                    accept=".jpg,.jpeg,.png,.gif,.webp"
                    className="form-control-theme"
                    onChange={(e) => {
                      const file = e.target.files?.[0] || null;
                      setFotoFile(file);
                      setFotoPreview(file ? URL.createObjectURL(file) : '');
                    }}
                  />
                </div>
                <button
                  type="submit"
                  className="btn-theme btn-theme-green w-100"
                  disabled={loading || !fotoFile}
                >
                  <i className="fas fa-upload" />
                  <span>Simpan Foto Profil</span>
                </button>
              </form>
            </div>
          </div>

          {/* Card 2: Informasi Akun */}
          <div className="col-lg-4">
            <div className="theme-card h-100">
              <div className="theme-card-header">
                <h3 className="theme-card-title">
                  <i className="fas fa-user-edit" />
                  <span>Informasi Akun</span>
                </h3>
              </div>
              <form onSubmit={handleUpdateAkun}>
                <div className="mb-3">
                  <label className="form-label-theme">Nama Lengkap</label>
                  <input
                    type="text"
                    className="form-control-theme"
                    value={adminData.nama}
                    onChange={(e) =>
                      setAdminData({ ...adminData, nama: e.target.value })
                    }
                    required
                  />
                </div>
                <div className="mb-3">
                  <label className="form-label-theme">Username</label>
                  <input
                    type="text"
                    className="form-control-theme"
                    value={adminData.username}
                    onChange={(e) =>
                      setAdminData({ ...adminData, username: e.target.value })
                    }
                    required
                  />
                </div>
                <div className="mb-3">
                  <label className="form-label-theme">Nomor HP</label>
                  <input
                    type="tel"
                    className="form-control-theme"
                    placeholder="Contoh: 081234567890"
                    value={adminData.no_hp}
                    onChange={(e) =>
                      setAdminData({ ...adminData, no_hp: e.target.value })
                    }
                  />
                </div>
                <button
                  type="submit"
                  className="btn-theme btn-theme-green w-100"
                  disabled={loading}
                >
                  <i className="fas fa-save" />
                  <span>Simpan Perubahan</span>
                </button>
              </form>
            </div>
          </div>

          {/* Card 3: Ganti Password */}
          <div className="col-lg-4">
            <div className="theme-card h-100">
              <div className="theme-card-header">
                <h3 className="theme-card-title">
                  <i className="fas fa-key" />
                  <span>Ganti Password</span>
                </h3>
              </div>
              <form onSubmit={handleUpdatePassword}>
                <div className="mb-3">
                  <label className="form-label-theme">Password Lama</label>
                  <input
                    type="password"
                    className="form-control-theme"
                    placeholder="Masukkan password saat ini"
                    value={passwords.old}
                    onChange={(e) =>
                      setPasswords({ ...passwords, old: e.target.value })
                    }
                    required
                  />
                </div>
                <div className="mb-3">
                  <label className="form-label-theme">Password Baru</label>
                  <input
                    type="password"
                    minLength={6}
                    className="form-control-theme"
                    placeholder="Minimal 6 karakter"
                    value={passwords.new}
                    onChange={(e) =>
                      setPasswords({ ...passwords, new: e.target.value })
                    }
                    required
                  />
                </div>
                <div className="mb-3">
                  <label className="form-label-theme">Konfirmasi Password Baru</label>
                  <input
                    type="password"
                    minLength={6}
                    className="form-control-theme"
                    placeholder="Ulangi password baru"
                    value={passwords.confirm}
                    onChange={(e) =>
                      setPasswords({ ...passwords, confirm: e.target.value })
                    }
                    required
                  />
                </div>
                <button
                  type="submit"
                  className="btn-theme btn-theme-orange w-100"
                  disabled={loading}
                >
                  <i className="fas fa-lock" />
                  <span>Update Password</span>
                </button>
              </form>
            </div>
          </div>
        </div>
      )}

      {/* ==================== TAB 2: PERMINTAAN RESET PASSWORD ==================== */}
      {activeTab === 'reset-password' && (
        <div className="theme-card">
          <div className="theme-card-header flex-wrap gap-2">
            <div>
              <h3 className="theme-card-title mb-0">
                <i className="fas fa-key" />
                <span>Daftar Permintaan Reset Password</span>
              </h3>
            </div>

            <div className="d-flex flex-wrap gap-2">
              {[
                { key: 'menunggu', label: 'Menunggu', count: resetCounts.menunggu },
                { key: 'disetujui', label: 'Disetujui', count: resetCounts.disetujui },
                { key: 'ditolak', label: 'Ditolak', count: resetCounts.ditolak },
                { key: 'semua', label: 'Semua', count: resetCounts.total },
              ].map((st) => (
                <button
                  key={st.key}
                  type="button"
                  className={`btn-theme btn-sm-action ${
                    resetFilter === st.key ? 'btn-theme-green' : 'btn-theme-outline'
                  }`}
                  onClick={() => setResetFilter(st.key)}
                >
                  {st.label}{' '}
                  <span className="badge bg-light text-dark ms-1 border">{st.count}</span>
                </button>
              ))}
            </div>
          </div>

          <p className="small text-muted mb-3">
            Verifikasi identitas Guru atau Orang Tua sebelum menyetujui reset password. Password
            sementara dibuat acak oleh sistem dan pengguna akan langsung diminta membuat password
            baru saat login.
          </p>

          {loadingResets ? (
            <div className="text-center py-5">
              <div className="spinner-border text-success mb-2" />
              <p className="text-muted mb-0">Memuat permintaan reset password...</p>
            </div>
          ) : resetRequests.length === 0 ? (
            <div className="text-center py-5 text-muted">
              <i className="fas fa-check-circle fa-3x mb-3 text-success opacity-50" />
              <h5>Tidak ada permintaan pada status ini</h5>
              <p className="small mb-0">
                {resetFilter === 'menunggu'
                  ? 'Semua permintaan reset password sudah diproses.'
                  : 'Belum ada riwayat permintaan reset password.'}
              </p>
            </div>
          ) : (
            <div className="theme-table-wrapper">
              <table className="theme-table">
                <thead>
                  <tr>
                    <th>Waktu</th>
                    <th>Peran</th>
                    <th>Data Pengaju</th>
                    <th>Akun Terdaftar</th>
                    <th>Status</th>
                    <th className="text-center">Aksi</th>
                  </tr>
                </thead>
                <tbody>
                  {resetRequests.map((item) => (
                    <tr key={item.id_request}>
                      <td className="small text-nowrap">
                        {formatWaktuId(item.created_at)}
                      </td>
                      <td>
                        {item.akun_ditemukan ? (
                          <span
                            className={`badge-theme ${
                              item.role === 'guru' ? 'badge-dark-green' : 'badge-orange'
                            }`}
                          >
                            {item.role === 'guru' ? 'Guru' : 'Orang Tua'}
                          </span>
                        ) : (
                          <span className="badge bg-secondary text-white px-2 py-1" style={{ fontSize: '0.75rem', borderRadius: '999px' }}>
                            Belum Terdeteksi
                          </span>
                        )}
                      </td>
                      <td>
                        <div className="fw-bold text-dark">{item.username_input}</div>
                        <div className="small text-muted">
                          <i className="fas fa-phone me-1" />
                          {item.no_hp_input}
                        </div>
                        {item.catatan_pemohon && (
                          <div className="small text-muted fst-italic mt-1">
                            &ldquo;{item.catatan_pemohon}&rdquo;
                          </div>
                        )}
                      </td>
                      <td>
                        {item.akun_ditemukan ? (
                          <div>
                            <div className="fw-semibold text-success">
                              <i className="fas fa-check-circle me-1" />
                              {item.nama_akun}
                            </div>
                            <div className="small text-muted">
                              Username: <code>{item.username_akun}</code>
                              {item.nama_kelas ? ` • ${item.nama_kelas}` : ''}
                            </div>
                            {item.no_hp_terdaftar && (
                              <div className="small text-muted">
                                HP Terdaftar: {item.no_hp_terdaftar}
                              </div>
                            )}
                          </div>
                        ) : (
                          <span className="badge-theme badge-danger">
                            <i className="fas fa-exclamation-triangle" /> Akun tidak cocok
                          </span>
                        )}
                      </td>
                      <td>
                        {item.status === 'menunggu' ? (
                          <span className="badge-theme badge-orange">
                            <i className="fas fa-clock" /> Menunggu
                          </span>
                        ) : item.status === 'disetujui' ? (
                          <div>
                            <span className="badge-theme badge-green">
                              <i className="fas fa-check" /> Disetujui
                            </span>
                            {item.diproses_pada && (
                              <div className="small text-muted mt-1">
                                {formatWaktuId(item.diproses_pada)}
                              </div>
                            )}
                          </div>
                        ) : (
                          <div>
                            <span className="badge-theme badge-danger">
                              <i className="fas fa-times" /> Ditolak
                            </span>
                            {item.catatan_admin && (
                              <div className="small text-muted mt-1">{item.catatan_admin}</div>
                            )}
                          </div>
                        )}
                      </td>
                      <td className="text-center text-nowrap">
                        {item.status === 'menunggu' ? (
                          <div className="d-inline-flex gap-1">
                            <button
                              type="button"
                              className="btn-theme btn-theme-green btn-sm-action"
                              disabled={
                                processingId === item.id_request || !item.akun_ditemukan
                              }
                              onClick={() => handleApproveReset(item)}
                              title={
                                item.akun_ditemukan
                                  ? 'Setujui dan buat password sementara'
                                  : 'Akun tidak ditemukan di data sekolah'
                              }
                            >
                              <i className="fas fa-key" /> Setujui
                            </button>
                            <button
                              type="button"
                              className="btn-theme btn-theme-danger btn-sm-action"
                              disabled={processingId === item.id_request}
                              onClick={() => handleRejectReset(item)}
                              title="Tolak permintaan"
                            >
                              <i className="fas fa-times" /> Tolak
                            </button>
                          </div>
                        ) : (
                          <span className="small text-muted">
                            {item.nama_admin_pemroses
                              ? `Oleh ${item.nama_admin_pemroses}`
                              : 'Selesai'}
                          </span>
                        )}
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}
        </div>
      )}

      {/* MODAL PASSWORD SEMENTARA (SEKALI TAMPIL) */}
      {tempPassModal && (
        <div
          className="theme-modal-backdrop"
          onClick={() => setTempPassModal(null)}
        >
          <div
            className="theme-modal"
            style={{ maxWidth: '480px', width: '94%' }}
            onClick={(e) => e.stopPropagation()}
          >
            <div className="theme-modal-header">
              <h4>
                <i className="fas fa-shield-alt text-success" /> Password Sementara Berhasil Dibuat
              </h4>
              <button
                type="button"
                className="theme-modal-close"
                onClick={() => setTempPassModal(null)}
              >
                <i className="fas fa-times" />
              </button>
            </div>

            <div className="theme-modal-body text-center">
              <p className="small text-muted mb-3">
                Berikan informasi akun berikut kepada{' '}
                <strong>{tempPassModal.nama_akun}</strong> (
                {tempPassModal.role === 'guru' ? 'Guru' : 'Orang Tua'}) melalui WhatsApp atau
                secara langsung:
              </p>

              <div
                className="p-3 rounded-3 border mb-3 text-start"
                style={{ background: 'var(--green-bg)', borderColor: 'var(--green-soft)' }}
              >
                <div className="small text-muted">Username:</div>
                <div className="fw-bold text-dark fs-6 mb-2">
                  {tempPassModal.username_akun}
                </div>
                {tempPassModal.no_hp_input && (
                  <>
                    <div className="small text-muted">No. HP / WhatsApp Pemohon:</div>
                    <div className="fw-semibold text-dark mb-2">
                      {tempPassModal.no_hp_input}
                    </div>
                  </>
                )}
                <div className="small text-muted">Password Sementara:</div>
                <div className="d-flex align-items-center justify-content-between gap-2 mt-1">
                  <code
                    className="fs-4 fw-bold text-success bg-white px-3 py-1 rounded border"
                    style={{ letterSpacing: '2px' }}
                  >
                    {tempPassModal.temporary_password}
                  </code>
                  <button
                    type="button"
                    className="btn-theme btn-theme-green btn-sm-action"
                    onClick={() =>
                      handleCopyTempPassword(tempPassModal.temporary_password)
                    }
                  >
                    <i className={`fas ${copiedTempPass ? 'fa-check' : 'fa-copy'}`} />{' '}
                    {copiedTempPass ? 'Tersalin!' : 'Salin'}
                  </button>
                </div>
              </div>

              <div className="alert alert-warning small text-start py-2 mb-0">
                <i className="fas fa-exclamation-triangle me-1" />
                <strong>Penting:</strong> Password sementara ini hanya ditampilkan{' '}
                <strong>satu kali</strong>. Begitu pengguna login menggunakan password ini, sistem
                akan langsung mewajibkan mereka membuat password baru sendiri.
              </div>
            </div>

            <div className="theme-modal-footer">
              <button
                type="button"
                className="btn-theme btn-theme-green"
                onClick={() => setTempPassModal(null)}
              >
                Saya Sudah Mencatat / Menyalin
              </button>
            </div>
          </div>
        </div>
      )}
    </Layout>
  );
}
