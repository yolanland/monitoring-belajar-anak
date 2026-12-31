import React, { useEffect, useState, useCallback, useMemo } from 'react';
import Layout from '../../components/Layout';
import api from '../../services/api';
import { sweetConfirm } from '../../utils/sweetAlert';
import {
  AlertMessage,
  LoadingState,
  EmptyState,
  KesulitanBadge,
} from '../../components/ModulHelpers';

function SemesterBadge({ semester }) {
  const isGenap = String(semester || '').toLowerCase() === 'genap';
  return (
    <span className={`badge-theme ${isGenap ? 'badge-orange' : 'badge-blue'}`}>
      <i className={`fas ${isGenap ? 'fa-sun' : 'fa-calendar-day'} me-1`} />
      {isGenap ? 'Semester Genap' : 'Semester Ganjil'}
    </span>
  );
}

const DEFAULT_7_ASPEK = [
  { id_aspek: 1, nama_aspek: 'Kognitif', kode_aspek: 'kognitif' },
  { id_aspek: 2, nama_aspek: 'Motorik Halus', kode_aspek: 'motorik_halus' },
  { id_aspek: 3, nama_aspek: 'Motorik Kasar', kode_aspek: 'motorik_kasar' },
  { id_aspek: 4, nama_aspek: 'Bahasa', kode_aspek: 'bahasa' },
  { id_aspek: 5, nama_aspek: 'Sosial-Emosional', kode_aspek: 'sosial_emosional' },
  { id_aspek: 6, nama_aspek: 'Seni', kode_aspek: 'seni' },
  { id_aspek: 7, nama_aspek: 'Keagamaan dan Moral', kode_aspek: 'keagamaan_moral' },
];

export default function AdminKegiatan() {
  const [activeTab, setActiveTab] = useState('master'); // 'master' | 'semester'
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);
  const [message, setMessage] = useState({ type: '', text: '' });

  // Data states
  const [kegiatanList, setKegiatanList] = useState([]);
  const [allMasterKegiatan, setAllMasterKegiatan] = useState([]);
  const [aspekList, setAspekList] = useState(DEFAULT_7_ASPEK);
  const [indikatorList, setIndikatorList] = useState([]);
  const [periodeList, setPeriodeList] = useState([]);

  // Filter states Tab 1 (Master)
  const [filterAspek, setFilterAspek] = useState('');
  const [filterSemester, setFilterSemester] = useState('');
  const [filterKesulitan, setFilterKesulitan] = useState('');
  const [searchQ, setSearchQ] = useState('');

  // States Tab 2 (Semester)
  const [selectedSemesterTab2, setSelectedSemesterTab2] = useState('Ganjil');
  const [selectedPeriodeId, setSelectedPeriodeId] = useState('');
  const [semesterActivities, setSemesterActivities] = useState([]);
  const [loadingSemester, setLoadingSemester] = useState(false);
  const [selectedRelasiIds, setSelectedRelasiIds] = useState([]);
  const [filterAspekSemester, setFilterAspekSemester] = useState('');
  const [searchSemesterQ, setSearchSemesterQ] = useState('');

  // Modals: Add/Edit & Detail
  const [formModal, setFormModal] = useState(null);
  const [detailModal, setDetailModal] = useState(null);

  const selectedPeriodeObj = useMemo(
    () => periodeList.find((p) => String(p.id_periode) === String(selectedPeriodeId)) || null,
    [periodeList, selectedPeriodeId]
  );

  const selectedSemesterLabel = useMemo(() => {
    if (selectedSemesterTab2 === 'Genap') return 'Genap';
    if (selectedSemesterTab2 === 'Ganjil') return 'Ganjil';
    const raw = String(selectedPeriodeObj?.semester || '').toLowerCase();
    return raw === 'genap' ? 'Genap' : 'Ganjil';
  }, [selectedSemesterTab2, selectedPeriodeObj]);

  const periodeForSelectedSemester = useMemo(() => {
    return periodeList.filter((p) => {
      const sem = String(p.semester || '').toLowerCase() === 'genap' ? 'Genap' : 'Ganjil';
      return sem === selectedSemesterLabel;
    });
  }, [periodeList, selectedSemesterLabel]);

  const masterAspekMap = useMemo(() => {
    const map = new Map();
    allMasterKegiatan.forEach((k) => {
      const list = (Array.isArray(k.aspek_terkait) && k.aspek_terkait.length > 0)
        ? k.aspek_terkait
        : (Array.isArray(k.aspek) ? k.aspek : []);
      map.set(Number(k.id_kegiatan), list);
    });
    return map;
  }, [allMasterKegiatan]);

  const getRowAspekList = useCallback(
    (row) => {
      if (Array.isArray(row?.aspek_terkait) && row.aspek_terkait.length > 0) {
        return row.aspek_terkait;
      }
      if (Array.isArray(row?.aspek) && row.aspek.length > 0) {
        return row.aspek;
      }
      return masterAspekMap.get(Number(row?.id_kegiatan)) || [];
    },
    [masterAspekMap]
  );

  const filteredSemesterActivities = useMemo(() => {
    const q = searchSemesterQ.trim().toLowerCase();
    const aspekIdNum = filterAspekSemester ? Number(filterAspekSemester) : 0;
    return semesterActivities.filter((row) => {
      const linked = getRowAspekList(row);
      if (aspekIdNum > 0) {
        const ids = linked.map((a) => Number(a.id_aspek));
        if (!ids.includes(aspekIdNum)) return false;
      }
      if (q) {
        const nama = String(row.nama_kegiatan || '').toLowerCase();
        const aspekText = linked.map((a) => String(a.nama_aspek || '').toLowerCase()).join(' ');
        if (!nama.includes(q) && !aspekText.includes(q)) return false;
      }
      return true;
    });
  }, [semesterActivities, filterAspekSemester, searchSemesterQ, getRowAspekList]);

  const allSelectedOnTable =
    filteredSemesterActivities.length > 0 &&
    filteredSemesterActivities.every((row) => selectedRelasiIds.includes(Number(row.id_relasi)));

  // Load master catalog & references
  const loadMasterData = useCallback(async () => {
    setLoading(true);
    try {
      const [resKeg, resAllKeg, resAspek, resInd, resPeriode] = await Promise.all([
        api.get('/admin/modul4/kegiatan', {
          id_aspek: filterAspek || undefined,
          semester_target: filterSemester || undefined,
          tingkat_kesulitan: filterKesulitan || undefined,
          q: searchQ.trim() || undefined,
        }),
        api.get('/admin/modul4/kegiatan'),
        api.get('/admin/modul3/aspek', { only_active: 1 }),
        api.get('/admin/modul3/indikator', { include_inactive: 0 }),
        api.get('/admin/modul3/periode', { only_active: 0 }),
      ]);

      setKegiatanList(resKeg.kegiatan || []);
      setAllMasterKegiatan(resAllKeg.kegiatan || []);
      const loadedAspek =
        (resAspek.aspek && resAspek.aspek.length > 0)
          ? resAspek.aspek
          : (resKeg.meta?.aspek_tersedia && resKeg.meta.aspek_tersedia.length > 0)
          ? resKeg.meta.aspek_tersedia
          : DEFAULT_7_ASPEK;
      setAspekList(loadedAspek);
      setIndikatorList(resInd.indikator || []);
      const pList = resPeriode.periode || [];
      setPeriodeList(pList);
      if (pList.length > 0 && !selectedPeriodeId) {
        const aktif = pList.find((p) => Number(p.is_active) === 1) || pList[0];
        const initSem = String(aktif.semester || '').toLowerCase() === 'genap' ? 'Genap' : 'Ganjil';
        setSelectedSemesterTab2(initSem);
        setSelectedPeriodeId(String(aktif.id_periode));
      }
    } catch (err) {
      setMessage({
        type: 'error',
        text: err.message || 'Gagal memuat katalog kegiatan pembelajaran.',
      });
    } finally {
      setLoading(false);
    }
  }, [filterAspek, filterSemester, filterKesulitan, searchQ, selectedPeriodeId]);

  useEffect(() => {
    loadMasterData();
  }, [loadMasterData]);

  // Handler pergantian filter Semester Ganjil / Genap pada Tab 2
  const handleChangeSemesterFilterTab2 = (targetSem) => {
    const sem = targetSem === 'Genap' ? 'Genap' : 'Ganjil';
    setSelectedSemesterTab2(sem);
    setSelectedRelasiIds([]);
    const candidates = periodeList.filter(
      (p) => (String(p.semester || '').toLowerCase() === 'genap' ? 'Genap' : 'Ganjil') === sem
    );
    if (candidates.length === 0) {
      setSelectedPeriodeId('');
      setSemesterActivities([]);
      return;
    }
    const currentYear = selectedPeriodeObj?.tahun_ajaran;
    const sameYear = currentYear
      ? candidates.find((p) => p.tahun_ajaran === currentYear)
      : null;
    const aktif = candidates.find((p) => Number(p.is_active) === 1);
    const chosen = sameYear || aktif || candidates[0];
    setSelectedPeriodeId(String(chosen.id_periode));
  };

  // Load semester activities
  const loadSemesterActivities = useCallback(async () => {
    if (!selectedPeriodeId) {
      setSemesterActivities([]);
      return;
    }
    setLoadingSemester(true);
    setSelectedRelasiIds([]);
    try {
      const res = await api.get(`/admin/modul5/periode/${selectedPeriodeId}/kegiatan`);
      setSemesterActivities(res.kegiatan || []);
    } catch (err) {
      setMessage({
        type: 'error',
        text: err.message || 'Gagal memuat daftar kegiatan semester.',
      });
    } finally {
      setLoadingSemester(false);
    }
  }, [selectedPeriodeId]);

  useEffect(() => {
    if (activeTab === 'semester' && selectedPeriodeId) {
      loadSemesterActivities();
    }
  }, [activeTab, selectedPeriodeId, loadSemesterActivities]);

  // Open Create Modal
  const openAddModal = () => {
    setMessage({ type: '', text: '' });
    setFormModal({
      mode: 'add',
      id_kegiatan: null,
      nama_kegiatan: '',
      semester_target: selectedSemesterLabel,
      tingkat_kesulitan: 'sedang',
      deskripsi_kegiatan: '',
      tujuan_pembelajaran: '',
      alat_bahan: '',
      langkah_pelaksanaan: '',
      hasil_diharapkan: '',
      is_active: 1,
      aspek_ids: [],
      indikator_ids: [],
    });
  };

  // Open Edit Modal
  const openEditModal = (k) => {
    setMessage({ type: '', text: '' });
    setFormModal({
      mode: 'edit',
      id_kegiatan: k.id_kegiatan,
      nama_kegiatan: k.nama_kegiatan || '',
      semester_target: String(k.semester_target || '').toLowerCase() === 'genap' ? 'Genap' : 'Ganjil',
      tingkat_kesulitan: k.tingkat_kesulitan || 'sedang',
      deskripsi_kegiatan: k.deskripsi_kegiatan || '',
      tujuan_pembelajaran: k.tujuan_pembelajaran || '',
      alat_bahan: k.alat_bahan || '',
      langkah_pelaksanaan: k.langkah_pelaksanaan || '',
      hasil_diharapkan: k.hasil_diharapkan || '',
      is_active: Number(k.is_active ?? 1),
      aspek_ids: (k.aspek_ids || []).map(Number),
      indikator_ids: (k.indikator_ids || []).map(Number),
    });
  };

  const toggleAspek = (idAspek) => {
    if (!formModal) return;
    const targetId = Number(idAspek);
    const current = (formModal.aspek_ids || []).map(Number);
    const next = current.includes(targetId)
      ? current.filter((x) => x !== targetId)
      : [...current, targetId];
    setFormModal((prev) => ({ ...prev, aspek_ids: next }));
  };

  const toggleIndikator = (idInd) => {
    if (!formModal) return;
    const targetId = Number(idInd);
    const current = (formModal.indikator_ids || []).map(Number);
    const next = current.includes(targetId)
      ? current.filter((x) => x !== targetId)
      : [...current, targetId];
    setFormModal((prev) => ({ ...prev, indikator_ids: next }));
  };

  // Handle Save Kegiatan Master
  const handleSaveKegiatan = async (e) => {
    e.preventDefault();
    if (!formModal) return;

    if (!formModal.nama_kegiatan.trim()) {
      setMessage({ type: 'error', text: 'Nama kegiatan pembelajaran wajib diisi.' });
      return;
    }
    if ((formModal.aspek_ids || []).length === 0) {
      setMessage({ type: 'error', text: 'Minimal satu aspek perkembangan wajib dipilih.' });
      return;
    }

    setSaving(true);
    setMessage({ type: '', text: '' });
    try {
      const payload = {
        nama_kegiatan: formModal.nama_kegiatan.trim(),
        semester_target: formModal.semester_target === 'Genap' ? 'Genap' : 'Ganjil',
        tingkat_kesulitan: formModal.tingkat_kesulitan,
        deskripsi_kegiatan: formModal.deskripsi_kegiatan.trim() || null,
        tujuan_pembelajaran: formModal.tujuan_pembelajaran.trim() || null,
        alat_bahan: formModal.alat_bahan.trim() || null,
        langkah_pelaksanaan: formModal.langkah_pelaksanaan.trim() || null,
        hasil_diharapkan: formModal.hasil_diharapkan.trim() || null,
        is_active: Number(formModal.is_active),
        aspek_ids: formModal.aspek_ids,
        indikator_ids: formModal.indikator_ids,
      };

      if (formModal.mode === 'add') {
        const res = await api.post('/admin/modul4/kegiatan', payload);
        const createdId = res.kegiatan?.id_kegiatan || res.data?.id_kegiatan || null;
        let targetPeriodeId = selectedPeriodeId;
        if (payload.semester_target !== selectedSemesterLabel) {
          const sameYearTarget = periodeList.find(
            (p) =>
              (String(p.semester || '').toLowerCase() === 'genap' ? 'Genap' : 'Ganjil') === payload.semester_target &&
              (!selectedPeriodeObj || p.tahun_ajaran === selectedPeriodeObj.tahun_ajaran)
          );
          const anyTarget = periodeList.find(
            (p) =>
              (String(p.semester || '').toLowerCase() === 'genap' ? 'Genap' : 'Ganjil') === payload.semester_target
          );
          targetPeriodeId = sameYearTarget
            ? String(sameYearTarget.id_periode)
            : anyTarget
            ? String(anyTarget.id_periode)
            : '';
        }

        if (targetPeriodeId && createdId) {
          try {
            await api.post(`/admin/modul5/periode/${targetPeriodeId}/kegiatan`, {
              id_kegiatan: Number(createdId),
              is_active: 1,
            });
            setMessage({
              type: 'success',
              text: `Kegiatan pembelajaran Semester ${payload.semester_target} berhasil ditambahkan dan langsung aktif pada Semester ${payload.semester_target}.`,
            });
          } catch {
            setMessage({
              type: 'success',
              text: res.message || 'Kegiatan pembelajaran berhasil ditambahkan.',
            });
          }
        } else {
          setMessage({
            type: 'success',
            text: res.message || 'Kegiatan pembelajaran berhasil ditambahkan.',
          });
        }
      } else {
        const res = await api.put(`/admin/modul4/kegiatan/${formModal.id_kegiatan}`, payload);
        setMessage({
          type: 'success',
          text: res.message || 'Kegiatan pembelajaran berhasil diperbarui.',
        });
      }

      setFormModal(null);
      await Promise.all([loadMasterData(), loadSemesterActivities()]);
    } catch (err) {
      setMessage({
        type: 'error',
        text: err.message || 'Gagal menyimpan kegiatan pembelajaran.',
      });
    } finally {
      setSaving(false);
    }
  };

  // Resolve full kegiatan detail (for Edit / Detail from Tab 2)
  const resolveFullKegiatan = async (row) => {
    const found =
      allMasterKegiatan.find((k) => Number(k.id_kegiatan) === Number(row.id_kegiatan)) ||
      kegiatanList.find((k) => Number(k.id_kegiatan) === Number(row.id_kegiatan));
    if (found) return found;
    try {
      const res = await api.get(`/admin/modul4/kegiatan/${row.id_kegiatan}`);
      return res.kegiatan || null;
    } catch {
      return null;
    }
  };

  const handleOpenDetailFromSemester = async (row) => {
    const full = await resolveFullKegiatan(row);
    if (full) {
      setDetailModal(full);
    } else {
      setMessage({ type: 'error', text: 'Gagal memuat detail kegiatan.' });
    }
  };

  const handleOpenEditFromSemester = async (row) => {
    const full = await resolveFullKegiatan(row);
    if (full) {
      openEditModal(full);
    } else {
      setMessage({ type: 'error', text: 'Gagal memuat data kegiatan untuk diedit.' });
    }
  };

  // Handle Delete Safe
  const handleDeleteKegiatan = async (keg) => {
    const ok = await sweetConfirm({
      title: 'Hapus Kegiatan Permanen?',
      text: `Yakin ingin menghapus permanen kegiatan "${keg.nama_kegiatan}"?\n\nKegiatan yang sudah pernah dipakai dalam riwayat perhitungan SPK tidak dapat dihapus demi menjaga arsip.`,
      icon: 'danger',
      confirmText: 'Ya, Hapus',
    });
    if (!ok) return;
    setSaving(true);
    try {
      const res = await api.delete(`/admin/modul4/kegiatan/${keg.id_kegiatan}`);
      setMessage({
        type: 'success',
        text: res.message || 'Kegiatan pembelajaran berhasil dihapus.',
      });
      await Promise.all([loadMasterData(), loadSemesterActivities()]);
    } catch (err) {
      setMessage({
        type: 'error',
        text: err.message || 'Gagal menghapus kegiatan.',
      });
    } finally {
      setSaving(false);
    }
  };

  // Handle Toggle Active in Semester
  const handleToggleSemesterActivity = async (row) => {
    setSaving(true);
    try {
      const nextActive = Number(row.aktif_semester) === 1 ? 0 : 1;
      const res = await api.post(`/admin/modul5/periode/${selectedPeriodeId}/kegiatan`, {
        id_kegiatan: Number(row.id_kegiatan),
        is_active: nextActive,
        catatan_semester: row.catatan_semester || null,
      });
      setMessage({
        type: 'success',
        text: res.message || `Kegiatan "${row.nama_kegiatan}" kini ${nextActive === 1 ? 'aktif' : 'dinonaktifkan'} pada semester ini.`,
      });
      loadSemesterActivities();
    } catch (err) {
      setMessage({
        type: 'error',
        text: err.message || 'Gagal memperbarui status kegiatan semester.',
      });
    } finally {
      setSaving(false);
    }
  };

  // Handle Remove from Semester
  const handleRemoveFromSemester = async (row) => {
    const ok = await sweetConfirm({
      title: 'Lepas Kegiatan dari Semester?',
      text: `Lepaskan kegiatan "${row.nama_kegiatan}" dari semester ini? Data kegiatan tetap tersimpan di arsip Daftar Kegiatan.`,
      icon: 'warning',
      confirmText: 'Ya, Lepaskan',
    });
    if (!ok) return;
    setSaving(true);
    try {
      const res = await api.delete(`/admin/modul5/periode/kegiatan/${row.id_relasi}`);
      setMessage({
        type: 'success',
        text: res.message || 'Kegiatan berhasil dihapus dari semester ini.',
      });
      loadSemesterActivities();
    } catch (err) {
      setMessage({
        type: 'error',
        text: err.message || 'Gagal menghapus penugasan kegiatan.',
      });
    } finally {
      setSaving(false);
    }
  };

  // Handle Assign All Activities for Selected Semester (Ganjil / Genap)
  const handleAssignAllToSemester = async () => {
    if (!selectedPeriodeId) return;
    const ok = await sweetConfirm({
      title: `Gunakan Semua Kegiatan ${selectedSemesterLabel}?`,
      text: `Terapkan seluruh kegiatan berkategori Semester ${selectedSemesterLabel} dari arsip ke ${selectedPeriodeObj?.nama_periode || 'semester terpilih'} sekaligus?`,
      icon: 'question',
      confirmText: 'Ya, Gunakan Semua',
      confirmVariant: 'green',
    });
    if (!ok) return;

    setSaving(true);
    setMessage({ type: '', text: '' });
    try {
      const res = await api.post(`/admin/modul5/periode/${selectedPeriodeId}/kegiatan/assign-all`);
      setMessage({
        type: 'success',
        text: res.message || `Seluruh kegiatan Semester ${selectedSemesterLabel} berhasil diterapkan ke semester ini.`,
      });
      loadSemesterActivities();
    } catch (err) {
      setMessage({
        type: 'error',
        text: err.message || `Gagal menerapkan kegiatan Semester ${selectedSemesterLabel}.`,
      });
    } finally {
      setSaving(false);
    }
  };

  // Multi-select checkboxes for Tab 2 Bulk Actions
  const toggleSelectRelasi = (idRelasi) => {
    const numId = Number(idRelasi);
    setSelectedRelasiIds((prev) =>
      prev.includes(numId) ? prev.filter((id) => id !== numId) : [...prev, numId]
    );
  };

  const toggleSelectAllRelasi = () => {
    const visibleIds = filteredSemesterActivities.map((r) => Number(r.id_relasi));
    if (allSelectedOnTable) {
      setSelectedRelasiIds((prev) => prev.filter((id) => !visibleIds.includes(id)));
    } else {
      setSelectedRelasiIds((prev) => Array.from(new Set([...prev, ...visibleIds])));
    }
  };

  const handleBulkAction = async (action) => {
    if (!selectedPeriodeId || selectedRelasiIds.length === 0) return;

    const count = selectedRelasiIds.length;
    const confirmMeta = {
      activate: {
        title: `Aktifkan ${count} Kegiatan Terpilih?`,
        text: `Sebanyak ${count} kegiatan terpilih akan diaktifkan secara bersamaan pada ${selectedPeriodeObj?.nama_periode || 'semester ini'}.`,
        icon: 'question',
        confirmText: 'Ya, Aktifkan',
        confirmVariant: 'green',
      },
      deactivate: {
        title: `Nonaktifkan ${count} Kegiatan Terpilih?`,
        text: `Sebanyak ${count} kegiatan terpilih akan dinonaktifkan secara bersamaan pada ${selectedPeriodeObj?.nama_periode || 'semester ini'}.`,
        icon: 'warning',
        confirmText: 'Ya, Nonaktifkan',
      },
      remove: {
        title: `Lepas ${count} Kegiatan Terpilih?`,
        text: `Sebanyak ${count} kegiatan terpilih akan dilepas dari semester ini (tetap tersimpan di arsip Daftar Kegiatan). Kegiatan yang sudah dipakai pada riwayat SPK akan dinonaktifkan secara aman.`,
        icon: 'warning',
        confirmText: 'Ya, Lepas Terpilih',
      },
    }[action];

    const ok = await sweetConfirm(confirmMeta);
    if (!ok) return;

    setSaving(true);
    setMessage({ type: '', text: '' });
    try {
      const res = await api.post(`/admin/modul5/periode/${selectedPeriodeId}/kegiatan/bulk`, {
        action,
        relasi_ids: selectedRelasiIds,
      });
      setMessage({
        type: 'success',
        text: res.message || 'Aksi massal berhasil dijalankan.',
      });
      setSelectedRelasiIds([]);
      loadSemesterActivities();
    } catch (err) {
      setMessage({
        type: 'error',
        text: err.message || 'Gagal memproses aksi massal kegiatan.',
      });
    } finally {
      setSaving(false);
    }
  };

  return (
    <Layout title="Kelola Kegiatan Pembelajaran">
      {/* HEADER */}
      <div className="page-header-card">
        <div>
          <h1 className="page-header-title">
            <i className="fas fa-puzzle-piece" />
            <span>Kelola Kegiatan Pembelajaran</span>
          </h1>
          <p className="page-header-desc">
            Arsip seluruh kegiatan pembelajaran pada Tab 1 serta pengelolaan, penambahan, dan aktivasi
            kegiatan per tahun ajaran / semester pada Tab 2.
          </p>
        </div>
      </div>

      <AlertMessage message={message.text ? message : null} onClose={() => setMessage({ type: '', text: '' })} />

      {/* NAVIGASI TAB */}
      <div className="d-flex flex-wrap gap-2 mb-4">
        <button
          type="button"
          className={`btn-theme ${activeTab === 'master' ? 'btn-theme-green' : 'btn-theme-outline'} btn-sm-action`}
          onClick={() => setActiveTab('master')}
        >
          <i className="fas fa-list-ul" /> Daftar Kegiatan ({kegiatanList.length})
        </button>
        <button
          type="button"
          className={`btn-theme ${activeTab === 'semester' ? 'btn-theme-green' : 'btn-theme-outline'} btn-sm-action`}
          onClick={() => setActiveTab('semester')}
        >
          <i className="fas fa-calendar-alt" /> Aktivasi per Semester / Tahun Ajaran
        </button>
      </div>

      {/* ========================================================================= */}
      {/* TAB 1: DAFTAR KEGIATAN */}
      {/* ========================================================================= */}
      {activeTab === 'master' && (
        <div className="theme-card">
          <div className="theme-card-header">
            <div className="theme-card-title">
              <i className="fas fa-list-ul" /> Daftar Kegiatan Pembelajaran
            </div>
            <span className="badge-theme badge-dark-green">
              {kegiatanList.length} Kegiatan Terdaftar
            </span>
          </div>

          {/* FILTER */}
          <div className="row g-2 mb-3">
            <div className="col-md-4">
              <input
                type="text"
                className="form-control-theme"
                placeholder="Cari nama kegiatan atau tujuan..."
                value={searchQ}
                onChange={(e) => setSearchQ(e.target.value)}
              />
            </div>
            <div className="col-md-3">
              <select
                className="form-select-theme"
                value={filterAspek}
                onChange={(e) => setFilterAspek(e.target.value)}
              >
                <option value="">Semua Aspek (7 Aspek)</option>
                {(aspekList.length > 0 ? aspekList : DEFAULT_7_ASPEK).map((asp) => (
                  <option key={asp.id_aspek} value={asp.id_aspek}>
                    {asp.nama_aspek}
                  </option>
                ))}
              </select>
            </div>
            <div className="col-md-3">
              <select
                className="form-select-theme"
                value={filterSemester}
                onChange={(e) => setFilterSemester(e.target.value)}
              >
                <option value="">Semua Semester</option>
                <option value="Ganjil">Semester Ganjil</option>
                <option value="Genap">Semester Genap</option>
              </select>
            </div>
            <div className="col-md-2">
              <select
                className="form-select-theme"
                value={filterKesulitan}
                onChange={(e) => setFilterKesulitan(e.target.value)}
              >
                <option value="">Semua Kesulitan</option>
                <option value="mudah">Mudah</option>
                <option value="sedang">Sedang</option>
                <option value="sulit">Sulit</option>
              </select>
            </div>
          </div>

          {loading ? (
            <LoadingState label="Memuat daftar kegiatan..." />
          ) : kegiatanList.length === 0 ? (
            <EmptyState
              icon="fa-puzzle-piece"
              title="Belum ada arsip kegiatan pembelajaran"
              desc="Tambahkan kegiatan baru melalui tab Aktivasi per Semester / Tahun Ajaran, atau ubah filter pencarian."
            />
          ) : (
            <div className="theme-table-wrapper">
              <table className="theme-table">
                <thead>
                  <tr>
                    <th>No</th>
                    <th>Nama Kegiatan</th>
                    <th>Aspek Perkembangan</th>
                    <th>Semester</th>
                    <th>Tingkat Kesulitan</th>
                    <th className="text-end">Aksi</th>
                  </tr>
                </thead>
                <tbody>
                  {kegiatanList.map((k, idx) => (
                    <tr key={k.id_kegiatan}>
                      <td className="text-muted small text-center" style={{ width: '40px' }}>
                        {idx + 1}
                      </td>
                      <td>
                        <div className="fw-bold text-dark">{k.nama_kegiatan}</div>
                        {k.deskripsi_kegiatan && (
                          <div className="small text-muted text-truncate" style={{ maxWidth: '320px' }}>
                            {k.deskripsi_kegiatan}
                          </div>
                        )}
                      </td>
                      <td>
                        <div className="d-flex flex-wrap gap-1">
                          {getRowAspekList(k).length > 0 ? (
                            getRowAspekList(k).map((asp) => (
                              <span key={asp.id_aspek} className="badge-theme badge-green">
                                {asp.nama_aspek}
                              </span>
                            ))
                          ) : (
                            <span className="text-muted small">-</span>
                          )}
                        </div>
                      </td>
                      <td>
                        <SemesterBadge semester={k.semester_target} />
                      </td>
                      <td>
                        <KesulitanBadge tingkat={k.tingkat_kesulitan} />
                      </td>
                      <td className="text-end">
                        <button
                          type="button"
                          className="btn-theme btn-theme-outline btn-sm-action"
                          title="Lihat Detail Panduan"
                          onClick={() => setDetailModal(k)}
                        >
                          <i className="fas fa-eye" /> Detail
                        </button>
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}
        </div>
      )}

      {/* ========================================================================= */}
      {/* TAB 2: AKTIVASI PER TAHUN AJARAN / SEMESTER */}
      {/* ========================================================================= */}
      {activeTab === 'semester' && (
        <div className="d-flex flex-column gap-3">
          <div className="theme-card">
            <div className="theme-card-header">
              <div className="theme-card-title">
                <i className="fas fa-calendar-check" /> Penugasan & Aktivasi Kegiatan per Semester
              </div>
              <div className="d-flex align-items-center gap-2 flex-wrap">
                <span className="badge-theme badge-blue">
                  {semesterActivities.filter((r) => Number(r.aktif_semester) === 1).length} / {semesterActivities.length} Kegiatan Aktif
                </span>
                <button
                  type="button"
                  className="btn-theme btn-theme-orange btn-sm-action"
                  onClick={openAddModal}
                  disabled={saving}
                  title="Buat kegiatan baru dan langsung aktifkan pada semester terpilih"
                >
                  <i className="fas fa-plus me-1" /> Tambah Kegiatan
                </button>
                <button
                  type="button"
                  className="btn-theme btn-theme-outline btn-sm-action"
                  onClick={handleAssignAllToSemester}
                  disabled={saving || !selectedPeriodeId}
                  title={`Terapkan seluruh arsip kegiatan Semester ${selectedSemesterLabel} ke semester ini sekaligus`}
                >
                  <i className="fas fa-bolt me-1" /> Gunakan Semua Kegiatan {selectedSemesterLabel}
                </button>
              </div>
            </div>

            <p className="text-muted small mb-3">
              Kegiatan <strong>Semester Ganjil</strong> dan <strong>Semester Genap</strong> dipisahkan secara
              otomatis agar tidak saling tercampur. Hanya kegiatan yang <strong>aktif di semester ini</strong> yang
              digunakan sistem untuk rekomendasi kegiatan anak. Centang beberapa atau semua kegiatan untuk
              mengaktifkan maupun menonaktifkan sekaligus.
            </p>

            {/* FILTER SEMESTER GANJIL/GENAP, TAHUN AJARAN, 7 ASPEK, & PENCARIAN */}
            <div className="row g-2 align-items-end mb-3 p-3 rounded-3 border bg-light">
              <div className="col-md-3">
                <label className="form-label fw-semibold small text-muted mb-1">
                  Filter Semester
                </label>
                <select
                  className="form-select-theme"
                  value={selectedSemesterLabel}
                  onChange={(e) => handleChangeSemesterFilterTab2(e.target.value)}
                >
                  <option value="Ganjil">Semester Ganjil</option>
                  <option value="Genap">Semester Genap</option>
                </select>
              </div>

              <div className="col-md-3">
                <label className="form-label fw-semibold small text-muted mb-1">
                  Tahun Ajaran
                </label>
                <select
                  className="form-select-theme"
                  value={selectedPeriodeId}
                  onChange={(e) => setSelectedPeriodeId(e.target.value)}
                  disabled={periodeForSelectedSemester.length === 0}
                >
                  {periodeForSelectedSemester.length === 0 ? (
                    <option value="">Belum ada periode Semester {selectedSemesterLabel}</option>
                  ) : (
                    periodeForSelectedSemester.map((p) => (
                      <option key={p.id_periode} value={p.id_periode}>
                        {p.tahun_ajaran} {Number(p.is_active) === 1 ? '• Aktif' : ''}
                      </option>
                    ))
                  )}
                </select>
              </div>

              <div className="col-md-3">
                <label className="form-label fw-semibold small text-muted mb-1">
                  Filter 7 Aspek
                </label>
                <select
                  className="form-select-theme"
                  value={filterAspekSemester}
                  onChange={(e) => setFilterAspekSemester(e.target.value)}
                >
                  <option value="">Semua Aspek (7 Aspek)</option>
                  {(aspekList.length > 0 ? aspekList : DEFAULT_7_ASPEK).map((asp) => (
                    <option key={asp.id_aspek} value={asp.id_aspek}>
                      {asp.nama_aspek}
                    </option>
                  ))}
                </select>
              </div>

              <div className="col-md-3">
                <label className="form-label fw-semibold small text-muted mb-1">
                  Cari Kegiatan
                </label>
                <input
                  type="text"
                  className="form-control-theme"
                  placeholder="Cari nama kegiatan..."
                  value={searchSemesterQ}
                  onChange={(e) => setSearchSemesterQ(e.target.value)}
                />
              </div>
            </div>

            {/* BULK ACTION BAR (MUNCUL SAAT ADA CHECKBOX TERPILIH) */}
            {selectedRelasiIds.length > 0 && (
              <div
                className="d-flex flex-wrap align-items-center justify-content-between gap-2 p-3 mb-3 rounded-3 border"
                style={{ background: '#ecfdf5', borderColor: '#86efac' }}
              >
                <div className="fw-semibold text-success small">
                  <i className="fas fa-check-square me-2" />
                  <strong>{selectedRelasiIds.length}</strong> kegiatan dipilih pada {selectedPeriodeObj?.nama_periode || 'semester ini'}
                </div>
                <div className="d-flex flex-wrap gap-2">
                  <button
                    type="button"
                    className="btn-theme btn-theme-green btn-sm-action"
                    onClick={() => handleBulkAction('activate')}
                    disabled={saving}
                  >
                    <i className="fas fa-check-circle me-1" /> Aktifkan Terpilih
                  </button>
                  <button
                    type="button"
                    className="btn-theme btn-theme-outline btn-sm-action"
                    onClick={() => handleBulkAction('deactivate')}
                    disabled={saving}
                  >
                    <i className="fas fa-pause-circle me-1" /> Nonaktifkan Terpilih
                  </button>
                  <button
                    type="button"
                    className="btn btn-sm btn-outline-warning"
                    onClick={() => handleBulkAction('remove')}
                    disabled={saving}
                  >
                    <i className="fas fa-unlink me-1" /> Lepas Terpilih
                  </button>
                  <button
                    type="button"
                    className="btn btn-sm btn-light border"
                    onClick={() => setSelectedRelasiIds([])}
                    disabled={saving}
                  >
                    Batal Pilih
                  </button>
                </div>
              </div>
            )}

            {/* TABEL KEGIATAN SEMESTER */}
            {loadingSemester ? (
              <LoadingState label="Memuat kegiatan semester..." />
            ) : semesterActivities.length === 0 ? (
              <EmptyState
                icon="fa-calendar-times"
                title={`Belum ada kegiatan di ${selectedPeriodeObj?.nama_periode || 'semester ini'}`}
                desc={`Klik "Gunakan Semua Kegiatan ${selectedSemesterLabel}" untuk menerapkan arsip sekaligus, atau klik "Tambah Kegiatan" untuk membuat kegiatan baru.`}
              />
            ) : filteredSemesterActivities.length === 0 ? (
              <EmptyState
                icon="fa-filter"
                title="Tidak ada kegiatan yang cocok dengan filter aspek/pencarian"
                desc="Pilih 'Semua Aspek (7 Aspek)' atau hapus kata kunci pencarian untuk melihat seluruh kegiatan pada semester ini."
              />
            ) : (
              <div className="theme-table-wrapper">
                <table className="theme-table">
                  <thead>
                    <tr>
                      <th style={{ width: '42px' }} className="text-center">
                        <input
                          type="checkbox"
                          className="form-check-input"
                          aria-label="Pilih semua kegiatan yang tampil"
                          checked={allSelectedOnTable}
                          onChange={toggleSelectAllRelasi}
                        />
                      </th>
                      <th>Nama Kegiatan</th>
                      <th>Aspek Perkembangan</th>
                      <th>Tingkat Kesulitan</th>
                      <th className="text-center">Aktivasi Semester</th>
                      <th className="text-end">Aksi</th>
                    </tr>
                  </thead>
                  <tbody>
                    {filteredSemesterActivities.map((row) => {
                      const isChecked = selectedRelasiIds.includes(Number(row.id_relasi));
                      const linkedAspek = getRowAspekList(row);
                      return (
                        <tr key={row.id_relasi} className={isChecked ? 'table-success bg-opacity-10' : ''}>
                          <td className="text-center" style={{ width: '42px' }}>
                            <input
                              type="checkbox"
                              className="form-check-input"
                              aria-label={`Pilih ${row.nama_kegiatan}`}
                              checked={isChecked}
                              onChange={() => toggleSelectRelasi(row.id_relasi)}
                            />
                          </td>
                          <td>
                            <div className="fw-bold text-dark">{row.nama_kegiatan}</div>
                            <div className="mt-1">
                              <SemesterBadge semester={row.semester_target || selectedSemesterLabel} />
                            </div>
                          </td>
                          <td>
                            <div className="d-flex flex-wrap gap-1">
                              {linkedAspek.length > 0 ? (
                                linkedAspek.map((asp) => (
                                  <span key={asp.id_aspek} className="badge-theme badge-green">
                                    {asp.nama_aspek}
                                  </span>
                                ))
                              ) : (
                                <span className="text-muted small">-</span>
                              )}
                            </div>
                          </td>
                          <td>
                            <KesulitanBadge tingkat={row.tingkat_kesulitan} />
                          </td>
                          <td className="text-center">
                            <button
                              type="button"
                              className={`btn-theme ${Number(row.aktif_semester) === 1 ? 'btn-theme-green' : 'btn-theme-outline'} btn-sm-action`}
                              onClick={() => handleToggleSemesterActivity(row)}
                              disabled={saving}
                              title="Klik untuk ubah status aktif di semester ini"
                            >
                              <i className={`fas ${Number(row.aktif_semester) === 1 ? 'fa-check-circle' : 'fa-times-circle'} me-1`} />
                              {Number(row.aktif_semester) === 1 ? 'Aktif di Semester' : 'Nonaktif di Semester'}
                            </button>
                          </td>
                          <td className="text-end">
                            <div className="d-inline-flex gap-1 flex-wrap justify-content-end">
                              <button
                                type="button"
                                className="btn-theme btn-theme-outline btn-sm-action"
                                title="Lihat Detail Panduan"
                                onClick={() => handleOpenDetailFromSemester(row)}
                              >
                                <i className="fas fa-eye" />
                              </button>
                              <button
                                type="button"
                                className="btn-theme btn-theme-green btn-sm-action"
                                title="Edit Kegiatan"
                                onClick={() => handleOpenEditFromSemester(row)}
                              >
                                <i className="fas fa-edit" />
                              </button>
                              <button
                                type="button"
                                className="btn btn-sm btn-outline-warning"
                                title="Lepas kegiatan dari semester ini (tetap ada di arsip)"
                                onClick={() => handleRemoveFromSemester(row)}
                                disabled={saving}
                              >
                                <i className="fas fa-unlink" />
                              </button>
                              <button
                                type="button"
                                className="btn btn-sm btn-outline-danger"
                                title="Hapus permanen kegiatan"
                                onClick={() => handleDeleteKegiatan(row)}
                                disabled={saving}
                              >
                                <i className="fas fa-trash-alt" />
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
        </div>
      )}

      {/* ========================================================================= */}
      {/* MODAL FORM TAMBAH / EDIT KEGIATAN MASTER */}
      {/* ========================================================================= */}
      {formModal && (
        <div className="theme-modal-backdrop" onClick={() => setFormModal(null)}>
          <div
            className="theme-modal"
            style={{ maxWidth: '850px', width: '95%' }}
            onClick={(e) => e.stopPropagation()}
          >
            <div className="theme-modal-header">
              <h4>
                <i className={formModal.mode === 'add' ? 'fas fa-plus-circle' : 'fas fa-edit'} />{' '}
                {formModal.mode === 'add' ? 'Tambah Kegiatan Baru' : 'Edit Kegiatan Pembelajaran'}
              </h4>
              <button
                type="button"
                className="theme-modal-close"
                onClick={() => setFormModal(null)}
              >
                <i className="fas fa-times" />
              </button>
            </div>

            <form onSubmit={handleSaveKegiatan}>
              <div className="theme-modal-body" style={{ maxHeight: '76vh', overflowY: 'auto' }}>
                <div className="row g-3">
                  {/* Nama Kegiatan */}
                  <div className="col-md-6">
                    <label className="form-label-theme">Nama Kegiatan Pembelajaran *</label>
                    <input
                      type="text"
                      className="form-control-theme"
                      placeholder="Contoh: Meremas Clay dan Membuat Bentuk Sederhana"
                      value={formModal.nama_kegiatan}
                      onChange={(e) => setFormModal((p) => ({ ...p, nama_kegiatan: e.target.value }))}
                      required
                    />
                  </div>

                  {/* Kategori Semester */}
                  <div className="col-md-3">
                    <label className="form-label-theme">Kategori Semester *</label>
                    <select
                      className="form-select-theme"
                      value={formModal.semester_target || 'Ganjil'}
                      onChange={(e) => setFormModal((p) => ({ ...p, semester_target: e.target.value }))}
                      required
                    >
                      <option value="Ganjil">Semester Ganjil</option>
                      <option value="Genap">Semester Genap</option>
                    </select>
                  </div>

                  {/* Tingkat Kesulitan */}
                  <div className="col-md-3">
                    <label className="form-label-theme">Tingkat Kesulitan *</label>
                    <select
                      className="form-select-theme"
                      value={formModal.tingkat_kesulitan}
                      onChange={(e) => setFormModal((p) => ({ ...p, tingkat_kesulitan: e.target.value }))}
                      required
                    >
                      <option value="mudah">Mudah (Stimulasi Dasar)</option>
                      <option value="sedang">Sedang (Penguatan Bertahap)</option>
                      <option value="sulit">Sulit (Tantangan / Pengayaan)</option>
                    </select>
                  </div>

                  {/* Aspek Sasaran */}
                  <div className="col-12">
                    <label className="form-label-theme">
                      Aspek Perkembangan Sasaran (Pilih Minimal 1 dari 7 Aspek Standar PAUD) *
                    </label>
                    <div className="row g-2 p-2 rounded border bg-light">
                      {(aspekList && aspekList.length > 0 ? aspekList : DEFAULT_7_ASPEK).map((asp) => {
                        const aspId = Number(asp.id_aspek);
                        const checked = (formModal.aspek_ids || []).map(Number).includes(aspId);
                        return (
                          <div className="col-md-4 col-sm-6" key={asp.id_aspek}>
                            <label
                              className="d-flex align-items-center gap-2 p-2 rounded border h-100"
                              style={{
                                cursor: 'pointer',
                                background: checked ? '#ecfdf5' : '#ffffff',
                                borderColor: checked ? 'var(--green-light)' : '#cbd5e1',
                                transition: 'all 0.15s ease',
                              }}
                            >
                              <input
                                type="checkbox"
                                className="form-check-input mt-0"
                                checked={checked}
                                onChange={() => toggleAspek(asp.id_aspek)}
                              />
                              <span className={`small ${checked ? 'fw-bold text-success' : 'text-dark'}`}>
                                {asp.nama_aspek}
                              </span>
                            </label>
                          </div>
                        );
                      })}
                    </div>
                    {(formModal.aspek_ids || []).length === 0 && (
                      <span className="small text-danger mt-1 d-block">
                        <i className="fas fa-exclamation-circle me-1" /> Wajib memilih minimal satu aspek perkembangan sasaran.
                      </span>
                    )}
                  </div>

                  {/* Deskripsi Kegiatan */}
                  <div className="col-12">
                    <label className="form-label-theme">Deskripsi Ringkas Kegiatan</label>
                    <textarea
                      rows={2}
                      className="form-control-theme"
                      placeholder="Jelaskan ringkasan bentuk kegiatan pembelajaran ini..."
                      value={formModal.deskripsi_kegiatan}
                      onChange={(e) => setFormModal((p) => ({ ...p, deskripsi_kegiatan: e.target.value }))}
                    />
                  </div>

                  {/* Tujuan Stimulasi & Hasil Diharapkan */}
                  <div className="col-md-6">
                    <label className="form-label-theme">Tujuan Pembelajaran / Stimulasi</label>
                    <textarea
                      rows={2}
                      className="form-control-theme"
                      placeholder="Contoh: Melatih kekuatan otot jari tangan dan koordinasi bilateral..."
                      value={formModal.tujuan_pembelajaran}
                      onChange={(e) => setFormModal((p) => ({ ...p, tujuan_pembelajaran: e.target.value }))}
                    />
                  </div>
                  <div className="col-md-6">
                    <label className="form-label-theme">Hasil yang Diharapkan</label>
                    <textarea
                      rows={2}
                      className="form-control-theme"
                      placeholder="Contoh: Anak mampu meremas dan membuat bentuk bola sederhana..."
                      value={formModal.hasil_diharapkan}
                      onChange={(e) => setFormModal((p) => ({ ...p, hasil_diharapkan: e.target.value }))}
                    />
                  </div>

                  {/* Alat & Bahan serta Langkah Pelaksanaan */}
                  <div className="col-md-6">
                    <label className="form-label-theme">Alat &amp; Bahan yang Diperlukan</label>
                    <textarea
                      rows={3}
                      className="form-control-theme"
                      placeholder="Contoh: Clay ramah anak, alas bermain, cetakan bentuk..."
                      value={formModal.alat_bahan}
                      onChange={(e) => setFormModal((p) => ({ ...p, alat_bahan: e.target.value }))}
                    />
                  </div>
                  <div className="col-md-6">
                    <label className="form-label-theme">Langkah Pelaksanaan (Panduan Main)</label>
                    <textarea
                      rows={3}
                      className="form-control-theme"
                      placeholder="Contoh: 1. Guru membagikan clay; 2. Contohkan cara meremas; 3. Anak mencoba mandiri..."
                      value={formModal.langkah_pelaksanaan}
                      onChange={(e) => setFormModal((p) => ({ ...p, langkah_pelaksanaan: e.target.value }))}
                    />
                  </div>

                  {/* Indikator Terkait */}
                  {indikatorList.length > 0 && (
                    <div className="col-12">
                      <label className="form-label-theme">Tautkan ke Indikator Pengamatan (Opsional)</label>
                      <div className="d-flex flex-wrap gap-2 p-2 rounded border bg-light" style={{ maxHeight: '120px', overflowY: 'auto' }}>
                        {indikatorList.map((ind) => {
                          const checked = (formModal.indikator_ids || []).map(Number).includes(Number(ind.id_indikator));
                          return (
                            <label
                              key={ind.id_indikator}
                              className="d-flex align-items-center gap-1 small p-1 bg-white border rounded"
                              style={{ cursor: 'pointer' }}
                            >
                              <input
                                type="checkbox"
                                checked={checked}
                                onChange={() => toggleIndikator(ind.id_indikator)}
                              />
                              <span className="text-dark">{ind.nama_indikator}</span>
                            </label>
                          );
                        })}
                      </div>
                    </div>
                  )}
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
                  className="btn-theme btn-theme-green"
                  disabled={saving}
                >
                  <i className="fas fa-save" /> {saving ? 'Menyimpan...' : 'Simpan Kegiatan'}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}

      {/* ========================================================================= */}
      {/* MODAL PREVIEW DETAIL KEGIATAN */}
      {/* ========================================================================= */}
      {detailModal && (
        <div className="theme-modal-backdrop" onClick={() => setDetailModal(null)}>
          <div
            className="theme-modal"
            style={{ maxWidth: '680px', width: '92%' }}
            onClick={(e) => e.stopPropagation()}
          >
            <div className="theme-modal-header">
              <h4>
                <i className="fas fa-info-circle" /> Detail Kegiatan Pembelajaran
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
              <div className="d-flex justify-content-between align-items-start gap-2 mb-3">
                <div>
                  <h4 className="fw-bold text-dark mb-1">{detailModal.nama_kegiatan}</h4>
                  <div className="d-flex flex-wrap gap-1">
                    {getRowAspekList(detailModal).map((asp) => (
                      <span key={asp.id_aspek} className="badge-theme badge-blue">
                        {asp.nama_aspek}
                      </span>
                    ))}
                  </div>
                </div>
                <div className="d-flex flex-column align-items-end gap-1">
                  <KesulitanBadge tingkat={detailModal.tingkat_kesulitan} />
                  <SemesterBadge semester={detailModal.semester_target} />
                </div>
              </div>

              {detailModal.deskripsi_kegiatan && (
                <div className="mb-3 p-3 rounded border bg-light">
                  <div className="small fw-bold text-muted mb-1">Deskripsi Kegiatan</div>
                  <div className="text-dark small">{detailModal.deskripsi_kegiatan}</div>
                </div>
              )}

              <div className="row g-2 mb-3">
                <div className="col-md-6">
                  <div className="p-3 rounded border h-100">
                    <div className="small fw-bold text-success mb-1">Tujuan Pembelajaran</div>
                    <div className="small text-dark">{detailModal.tujuan_pembelajaran || '-'}</div>
                  </div>
                </div>
                <div className="col-md-6">
                  <div className="p-3 rounded border h-100">
                    <div className="small fw-bold text-success mb-1">Hasil yang Diharapkan</div>
                    <div className="small text-dark">{detailModal.hasil_diharapkan || '-'}</div>
                  </div>
                </div>
              </div>

              <div className="mb-3">
                <div className="small fw-bold text-muted mb-1">Alat &amp; Bahan</div>
                <div className="p-2 rounded border bg-light small text-dark">
                  {detailModal.alat_bahan || 'Tidak memerlukan alat/bahan khusus.'}
                </div>
              </div>

              <div className="mb-3">
                <div className="small fw-bold text-muted mb-1">Langkah Pelaksanaan (Panduan Main)</div>
                <div className="p-3 rounded border bg-light small text-dark" style={{ whiteSpace: 'pre-line' }}>
                  {detailModal.langkah_pelaksanaan || '-'}
                </div>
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

