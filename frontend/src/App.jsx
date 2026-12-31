import React from 'react';
import { Routes, Route, Navigate } from 'react-router-dom';
import { useAuth } from './context/AuthContext';

// Auth Pages & Guards
import LoginPage from './pages/LoginPage';
import WajibGantiPasswordPage from './pages/WajibGantiPasswordPage';
import IdleSessionGuard from './components/IdleSessionGuard';
import AdaptiveTableObserver from './components/AdaptiveTableObserver';
import SweetDialogHost from './components/SweetDialogHost';

// Admin Pages
import AdminDashboard from './pages/admin/AdminDashboard';
import AdminGuru from './pages/admin/AdminGuru';
import AdminOrangtua from './pages/admin/AdminOrangtua';
import AdminAnak from './pages/admin/AdminAnak';
import AdminKelas from './pages/admin/AdminKelas';
import AdminKegiatan from './pages/admin/AdminKegiatan';
import AdminSpk from './pages/admin/AdminSpk';
import AdminPengaturan from './pages/admin/AdminPengaturan';

// Guru Pages
import GuruDashboard from './pages/guru/GuruDashboard';
import GuruKelas from './pages/guru/GuruKelas';
import GuruTugas from './pages/guru/GuruTugas';
import GuruPenilaian from './pages/guru/GuruPenilaian';
import GuruAspekIndikator from './pages/guru/GuruAspekIndikator';
import GuruRekomendasi from './pages/guru/GuruRekomendasi';
import GuruRingkasanKelas from './pages/guru/GuruRingkasanKelas';
import GuruLaporan from './pages/guru/GuruLaporan';
import GuruPengaturan from './pages/guru/GuruPengaturan';

// Orang Tua Pages
import OrangtuaDashboard from './pages/orangtua/OrangtuaDashboard';
import OrangtuaNilai from './pages/orangtua/OrangtuaNilai';
import OrangtuaRekomendasi from './pages/orangtua/OrangtuaRekomendasi';
import OrangtuaLaporan from './pages/orangtua/OrangtuaLaporan';
import OrangtuaPengaturan from './pages/orangtua/OrangtuaPengaturan';

// Protected Route Guard
function ProtectedRoute({ children, allowedRoles }) {
  const { user, isAuthenticated, loading } = useAuth();

  if (loading) {
    return (
      <div
        className="d-flex justify-content-center align-items-center vh-100"
        style={{ background: 'var(--green-bg)' }}
      >
        <div className="text-center">
          <div className="spinner-border text-success" role="status">
            <span className="visually-hidden">Loading...</span>
          </div>
          <p className="mt-2 text-muted fw-semibold">Memeriksa sesi pengguna...</p>
        </div>
      </div>
    );
  }

  if (!isAuthenticated || !user) {
    return <Navigate to="/login" replace />;
  }

  if (user.must_change_password) {
    return <Navigate to="/wajib-ganti-password" replace />;
  }

  if (allowedRoles && !allowedRoles.includes(user.role)) {
    // Redirect to user's proper role dashboard
    const target =
      user.role === 'admin'
        ? '/admin/dashboard'
        : user.role === 'guru'
        ? '/guru/dashboard'
        : '/orangtua/dashboard';
    return <Navigate to={target} replace />;
  }

  return children;
}

// Root Redirector based on session
function RootRedirect() {
  const { user, isAuthenticated, loading } = useAuth();

  if (loading) {
    return (
      <div
        className="d-flex justify-content-center align-items-center vh-100"
        style={{ background: 'var(--green-bg)' }}
      >
        <div className="spinner-border text-success" role="status" />
      </div>
    );
  }

  if (!isAuthenticated || !user) {
    return <Navigate to="/login" replace />;
  }

  if (user.must_change_password) {
    return <Navigate to="/wajib-ganti-password" replace />;
  }

  const target =
    user.role === 'admin'
      ? '/admin/dashboard'
      : user.role === 'guru'
      ? '/guru/dashboard'
      : '/orangtua/dashboard';

  return <Navigate to={target} replace />;
}

export default function App() {
  return (
    <>
      <IdleSessionGuard />
      <AdaptiveTableObserver />
      <SweetDialogHost />
      <Routes>
        {/* Root & Login */}
        <Route path="/" element={<RootRedirect />} />
        <Route path="/login" element={<LoginPage />} />
        <Route path="/wajib-ganti-password" element={<WajibGantiPasswordPage />} />

      {/* Admin Module */}
      <Route
        path="/admin/dashboard"
        element={
          <ProtectedRoute allowedRoles={['admin']}>
            <AdminDashboard />
          </ProtectedRoute>
        }
      />
      <Route
        path="/admin/guru"
        element={
          <ProtectedRoute allowedRoles={['admin']}>
            <AdminGuru />
          </ProtectedRoute>
        }
      />
      <Route
        path="/admin/orangtua"
        element={
          <ProtectedRoute allowedRoles={['admin']}>
            <AdminOrangtua />
          </ProtectedRoute>
        }
      />
      <Route
        path="/admin/anak"
        element={
          <ProtectedRoute allowedRoles={['admin']}>
            <AdminAnak />
          </ProtectedRoute>
        }
      />
      <Route
        path="/admin/kelas"
        element={
          <ProtectedRoute allowedRoles={['admin']}>
            <AdminKelas />
          </ProtectedRoute>
        }
      />
      <Route
        path="/admin/kegiatan"
        element={
          <ProtectedRoute allowedRoles={['admin']}>
            <AdminKegiatan />
          </ProtectedRoute>
        }
      />
      <Route
        path="/admin/spk"
        element={
          <ProtectedRoute allowedRoles={['admin']}>
            <AdminSpk />
          </ProtectedRoute>
        }
      />
      <Route
        path="/admin/spk/:tab"
        element={
          <ProtectedRoute allowedRoles={['admin']}>
            <AdminSpk />
          </ProtectedRoute>
        }
      />
      {/* Redirect rute lama ke kegiatan / spk / dashboard */}
      <Route path="/admin/monitoring-modul" element={<Navigate to="/admin/kegiatan" replace />} />
      <Route path="/admin/monitoring-spk" element={<Navigate to="/admin/spk" replace />} />
      <Route path="/admin/monitoring-spk/:tab" element={<Navigate to="/admin/spk" replace />} />
      <Route path="/admin/laporan" element={<Navigate to="/admin/dashboard" replace />} />
      <Route
        path="/admin/pengaturan"
        element={
          <ProtectedRoute allowedRoles={['admin']}>
            <AdminPengaturan />
          </ProtectedRoute>
        }
      />

      {/* Guru Module */}
      <Route
        path="/guru/dashboard"
        element={
          <ProtectedRoute allowedRoles={['guru']}>
            <GuruDashboard />
          </ProtectedRoute>
        }
      />
      <Route
        path="/guru/kelas-guru"
        element={
          <ProtectedRoute allowedRoles={['guru']}>
            <GuruKelas />
          </ProtectedRoute>
        }
      />
      <Route
        path="/guru/tugas-anak"
        element={
          <ProtectedRoute allowedRoles={['guru']}>
            <GuruTugas />
          </ProtectedRoute>
        }
      />
      <Route
        path="/guru/penilaian"
        element={
          <ProtectedRoute allowedRoles={['guru']}>
            <GuruPenilaian />
          </ProtectedRoute>
        }
      />
      <Route
        path="/guru/aspek-indikator"
        element={
          <ProtectedRoute allowedRoles={['guru']}>
            <GuruAspekIndikator />
          </ProtectedRoute>
        }
      />
      <Route
        path="/guru/monitoring-anak"
        element={
          <ProtectedRoute allowedRoles={['guru']}>
            <Navigate to="/guru/penilaian?type=spk" replace />
          </ProtectedRoute>
        }
      />
      <Route
        path="/guru/kegiatan"
        element={
          <ProtectedRoute allowedRoles={['guru']}>
            <Navigate to="/guru/rekomendasi" replace />
          </ProtectedRoute>
        }
      />
      <Route
        path="/guru/rekomendasi"
        element={
          <ProtectedRoute allowedRoles={['guru']}>
            <GuruRekomendasi />
          </ProtectedRoute>
        }
      />
      <Route
        path="/guru/rekomendasi/:tab"
        element={
          <ProtectedRoute allowedRoles={['guru']}>
            <GuruRekomendasi />
          </ProtectedRoute>
        }
      />
      <Route
        path="/guru/ringkasan-kelas"
        element={
          <ProtectedRoute allowedRoles={['guru']}>
            <GuruRingkasanKelas />
          </ProtectedRoute>
        }
      />
      <Route
        path="/guru/laporan-guru"
        element={
          <ProtectedRoute allowedRoles={['guru']}>
            <GuruLaporan />
          </ProtectedRoute>
        }
      />
      <Route
        path="/guru/pengaturan"
        element={
          <ProtectedRoute allowedRoles={['guru']}>
            <GuruPengaturan />
          </ProtectedRoute>
        }
      />

      {/* Orang Tua Module */}
      <Route
        path="/orangtua/dashboard"
        element={
          <ProtectedRoute allowedRoles={['orangtua']}>
            <OrangtuaDashboard />
          </ProtectedRoute>
        }
      />
      <Route
        path="/orangtua/nilai-anak"
        element={
          <ProtectedRoute allowedRoles={['orangtua']}>
            <OrangtuaNilai />
          </ProtectedRoute>
        }
      />
      <Route
        path="/orangtua/rekomendasi"
        element={
          <ProtectedRoute allowedRoles={['orangtua']}>
            <OrangtuaRekomendasi />
          </ProtectedRoute>
        }
      />
      <Route
        path="/orangtua/rekomendasi/:tab"
        element={
          <ProtectedRoute allowedRoles={['orangtua']}>
            <OrangtuaRekomendasi />
          </ProtectedRoute>
        }
      />
      <Route
        path="/orangtua/laporan-anak"
        element={
          <ProtectedRoute allowedRoles={['orangtua']}>
            <OrangtuaLaporan />
          </ProtectedRoute>
        }
      />
      <Route
        path="/orangtua/pengaturan"
        element={
          <ProtectedRoute allowedRoles={['orangtua']}>
            <OrangtuaPengaturan />
          </ProtectedRoute>
        }
      />

        {/* Fallback Catch-All */}
        <Route path="*" element={<Navigate to="/" replace />} />
      </Routes>
    </>
  );
}

