import React, { useState, useEffect, useCallback } from 'react';
import { useParams, useNavigate } from 'react-router-dom';
import Layout from '../../components/Layout';
import api from '../../services/api';
import { AlertMessage, LoadingState } from '../../components/ModulHelpers';
import SpkRiwayatTab from '../../components/modul5/SpkRiwayatTab';
import SpkKonfigurasiTab from '../../components/modul5/SpkKonfigurasiTab';
import SpkDetailSawModal from '../../components/modul5/SpkDetailSawModal';

const VALID_TABS = new Set(['riwayat', 'konfigurasi']);

export default function AdminSpk() {
  const { tab: routeTab } = useParams();
  const navigate = useNavigate();

  const [activeTab, setActiveTab] = useState(
    routeTab && VALID_TABS.has(routeTab) ? routeTab : 'riwayat'
  );

  useEffect(() => {
    if (routeTab && VALID_TABS.has(routeTab)) {
      setActiveTab(routeTab);
    } else if (!routeTab) {
      setActiveTab('riwayat');
    }
  }, [routeTab]);

  const handleTabChange = (nextTab) => {
    setActiveTab(nextTab);
    if (nextTab === 'riwayat') {
      navigate('/admin/spk', { replace: true });
    } else {
      navigate(`/admin/spk/${nextTab}`, { replace: true });
    }
  };

  const [periodeList, setPeriodeList] = useState([]);
  const [kelasList, setKelasList] = useState([]);
  const [anakList, setAnakList] = useState([]);
  const [defaultPeriodeId, setDefaultPeriodeId] = useState('');
  const [loadingInit, setLoadingInit] = useState(true);
  const [error, setError] = useState('');

  // Modal Detail SAW
  const [detailModalData, setDetailModalData] = useState(null);
  const [detailModalAspekId, setDetailModalAspekId] = useState(null);

  const loadMasterData = useCallback(async () => {
    setLoadingInit(true);
    setError('');
    try {
      const [resPeriode, resAnak] = await Promise.all([
        api.get('/admin/modul3/periode', { only_active: 0 }),
        api.get('/admin/anak'),
      ]);

      const pList = resPeriode.periode || [];
      setPeriodeList(pList);
      setKelasList(resAnak.kelas_list || []);
      setAnakList(resAnak.anak_list || resAnak.anak || []);

      if (pList.length > 0) {
        const aktif = pList.find((p) => Number(p.is_active) === 1) || pList[0];
        setDefaultPeriodeId(String(aktif.id_periode));
      }
    } catch (err) {
      setError(err.message || 'Gagal memuat data referensi SPK SAW.');
    } finally {
      setLoadingInit(false);
    }
  }, []);

  useEffect(() => {
    loadMasterData();
  }, [loadMasterData]);

  const handleOpenDetailModal = (calcData, aspectId = null) => {
    setDetailModalData(calcData);
    setDetailModalAspekId(aspectId);
  };

  return (
    <Layout title="SPK SAW">
      <div className="page-header-card">
        <div>
          <h1 className="page-header-title">
            <i className="fas fa-sliders-h" />
            <span>SPK Rekomendasi Kegiatan (SAW)</span>
          </h1>
          <p className="page-header-desc">
            Pantau riwayat dan perbandingan hasil perhitungan rekomendasi kegiatan anak serta
            konfigurasi kriteria dan bobot metode Simple Additive Weighting (SAW).
          </p>
        </div>
      </div>

      {/* NAVIGASI 2 SUB TAB ADMIN SPK */}
      <div className="d-flex flex-wrap gap-2 mb-4">
        <button
          type="button"
          className={`btn-theme ${
            activeTab === 'riwayat' ? 'btn-theme-green' : 'btn-theme-outline'
          } btn-sm-action`}
          onClick={() => handleTabChange('riwayat')}
        >
          <i className="fas fa-history" /> Riwayat & Perbandingan
        </button>
        <button
          type="button"
          className={`btn-theme ${
            activeTab === 'konfigurasi' ? 'btn-theme-green' : 'btn-theme-outline'
          } btn-sm-action`}
          onClick={() => handleTabChange('konfigurasi')}
        >
          <i className="fas fa-sliders-h" /> Konfigurasi Kriteria SAW
        </button>
      </div>

      <AlertMessage
        message={error ? { type: 'error', text: error } : null}
        onClose={() => setError('')}
      />

      {loadingInit ? (
        <LoadingState label="Memuat data SPK SAW..." />
      ) : (
        <>
          {activeTab === 'riwayat' && (
            <SpkRiwayatTab
              apiPrefix="/admin/modul5"
              periodeList={periodeList}
              kelasList={kelasList}
              anakList={anakList}
              initialPeriodeId={defaultPeriodeId}
              onOpenDetailModal={handleOpenDetailModal}
            />
          )}

          {activeTab === 'konfigurasi' && (
            <SpkKonfigurasiTab
              apiPrefix="/admin/modul5"
              readOnly={true}
              periodeList={periodeList}
            />
          )}
        </>
      )}

      {detailModalData && (
        <SpkDetailSawModal
          perhitungan={detailModalData}
          initialAspectId={detailModalAspekId}
          onClose={() => {
            setDetailModalData(null);
            setDetailModalAspekId(null);
          }}
        />
      )}
    </Layout>
  );
}
