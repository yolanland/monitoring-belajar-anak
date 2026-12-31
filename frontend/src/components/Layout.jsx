import React, { useState, useEffect } from 'react';
import { NavLink, useNavigate, useLocation } from 'react-router-dom';
import { useAuth } from '../context/AuthContext';
import { getFotoUrl, BACKEND_BASE_URL } from '../services/api';

const NAV_ITEMS = {
  admin: [
    { to: '/admin/dashboard', icon: 'fas fa-tachometer-alt', label: 'Dashboard', shortLabel: 'Beranda' },
    { to: '/admin/guru', icon: 'fas fa-chalkboard-teacher', label: 'Data Guru', shortLabel: 'Guru' },
    { to: '/admin/orangtua', icon: 'fas fa-user-friends', label: 'Data Orang Tua', shortLabel: 'Ortu' },
    { to: '/admin/anak', icon: 'fas fa-child', label: 'Data Anak', shortLabel: 'Anak' },
    { to: '/admin/kelas', icon: 'fas fa-school', label: 'Data Kelas', shortLabel: 'Kelas' },
    { to: '/admin/kegiatan', icon: 'fas fa-puzzle-piece', label: 'Kegiatan Pembelajaran', shortLabel: 'Kegiatan' },
    { to: '/admin/spk', icon: 'fas fa-sliders-h', label: 'SPK SAW', shortLabel: 'SPK' },
    { to: '/admin/pengaturan', icon: 'fas fa-cog', label: 'Pengaturan', shortLabel: 'Akun' },
  ],
  guru: [
    { to: '/guru/dashboard', icon: 'fas fa-home', label: 'Dashboard', shortLabel: 'Beranda' },
    { to: '/guru/kelas-guru', icon: 'fas fa-users', label: 'Kelas Saya', shortLabel: 'Kelas' },
    { to: '/guru/tugas-anak', icon: 'fas fa-tasks', label: 'Tugas Anak', shortLabel: 'Tugas' },
    { to: '/guru/penilaian', icon: 'fas fa-clipboard-check', label: 'Penilaian Anak', shortLabel: 'Nilai' },
    { to: '/guru/rekomendasi', icon: 'fas fa-magic', label: 'Rekomendasi SPK', shortLabel: 'SPK' },
    { to: '/guru/ringkasan-kelas', icon: 'fas fa-chart-pie', label: 'Ringkasan Kelas', shortLabel: 'Ringkasan' },
    { to: '/guru/laporan-guru', icon: 'fas fa-file-alt', label: 'Laporan', shortLabel: 'Laporan' },
    { to: '/guru/pengaturan', icon: 'fas fa-cog', label: 'Pengaturan', shortLabel: 'Akun' },
  ],
  orangtua: [
    { to: '/orangtua/dashboard', icon: 'fas fa-home', label: 'Dashboard', shortLabel: 'Beranda' },
    { to: '/orangtua/nilai-anak', icon: 'fas fa-star', label: 'Nilai Anak', shortLabel: 'Nilai' },
    { to: '/orangtua/rekomendasi', icon: 'fas fa-puzzle-piece', label: 'Rekomendasi', shortLabel: 'Kegiatan' },
    { to: '/orangtua/laporan-anak', icon: 'fas fa-file-alt', label: 'Laporan', shortLabel: 'Laporan' },
    { to: '/orangtua/pengaturan', icon: 'fas fa-cog', label: 'Pengaturan', shortLabel: 'Akun' },
  ],
};

// Primary bottom tabs tailored per role for true mobile-native navigation
const MOBILE_PRIMARY_PATHS = {
  admin: ['/admin/dashboard', '/admin/anak', '/admin/kegiatan', '/admin/spk'],
  guru: ['/guru/dashboard', '/guru/penilaian', '/guru/rekomendasi', '/guru/kelas-guru'],
  orangtua: [
    '/orangtua/dashboard',
    '/orangtua/nilai-anak',
    '/orangtua/rekomendasi',
    '/orangtua/laporan-anak',
    '/orangtua/pengaturan',
  ],
};

const ROLE_LABELS = {
  admin: 'Administrator',
  guru: 'Guru Pengajar',
  orangtua: 'Orang Tua / Wali',
};

export default function Layout({ children, title }) {
  const { user, logout } = useAuth();
  const navigate = useNavigate();
  const location = useLocation();
  const [sidebarOpen, setSidebarOpen] = useState(false);
  const [moreSheetOpen, setMoreSheetOpen] = useState(false);

  const role = user?.role || 'orangtua';
  const navItems = NAV_ITEMS[role] || NAV_ITEMS.orangtua;
  const roleLabel = ROLE_LABELS[role] || 'Pengguna';

  // Tutup sheet/drawer saat berpindah halaman
  useEffect(() => {
    setSidebarOpen(false);
    setMoreSheetOpen(false);
  }, [location.pathname, location.search]);

  // Kunci scroll body saat bottom sheet mobile terbuka
  useEffect(() => {
    if (moreSheetOpen || sidebarOpen) {
      document.body.style.overflow = 'hidden';
    } else {
      document.body.style.overflow = '';
    }
    return () => {
      document.body.style.overflow = '';
    };
  }, [moreSheetOpen, sidebarOpen]);

  const avatarUrl =
    user?.foto_url || getFotoUrl(user?.foto, role === 'orangtua' ? 'orangtua' : role);

  const displayName =
    user?.nama_anak || user?.nama || user?.username || 'Pengguna';

  const logoUrl = `${BACKEND_BASE_URL}/Logo%20TKA%20PAUDQU%20Nurul%20Yaqin.png`;
  const logoFallback = `${BACKEND_BASE_URL}/assets/img/Logo%20TKA%20PAUDQU%20Nurul%20Yaqin.png`;

  const handleLogout = async () => {
    setMoreSheetOpen(false);
    setSidebarOpen(false);
    await logout();
    navigate('/login', { replace: true });
  };

  const isNavItemActive = (itemTo) => {
    if (location.pathname === itemTo) return true;
    if (itemTo !== `/${role}/dashboard` && location.pathname.startsWith(`${itemTo}/`)) return true;
    if (
      itemTo === '/guru/penilaian' &&
      (location.pathname.startsWith('/guru/penilaian') ||
        location.pathname.startsWith('/guru/aspek-indikator'))
    ) {
      return true;
    }
    if (itemTo === '/orangtua/nilai-anak' && location.pathname.startsWith('/orangtua/nilai')) {
      return true;
    }
    return false;
  };

  const primaryPaths = MOBILE_PRIMARY_PATHS[role] || [];
  const mobileBottomItems = primaryPaths
    .map((p) => navItems.find((item) => item.to === p))
    .filter(Boolean);
  const mobileMoreItems = navItems.filter((item) => !primaryPaths.includes(item.to));
  const hasMoreMenu = mobileMoreItems.length > 0;
  const isMoreActive = mobileMoreItems.some((item) => isNavItemActive(item.to));

  const settingsPath =
    role === 'admin'
      ? '/admin/pengaturan'
      : role === 'guru'
        ? '/guru/pengaturan'
        : '/orangtua/pengaturan';

  const isRootDashboard =
    location.pathname === `/${role}/dashboard` ||
    mobileBottomItems.some((i) => i.to === location.pathname && !location.search);

  return (
    <div className="app-shell">
      {/* Mobile Sidebar Overlay (Tablet/Desktop drawer fallback) */}
      <div
        className={`app-sidebar-overlay ${sidebarOpen ? 'open' : ''}`}
        onClick={() => setSidebarOpen(false)}
      />

      {/* Sidebar (Hijau Tua #065f46 with Hijau Muda #10b981 & Orange #f97316 highlights) */}
      <aside className={`app-sidebar ${sidebarOpen ? 'open' : ''}`}>
        <div className="app-sidebar-header">
          <div className="app-sidebar-logo">
            <img
              src={logoUrl}
              alt="Logo TKA PAUDQU Nurul Yaqin"
              style={{ width: '100%', height: '100%', objectFit: 'contain' }}
              onError={(e) => {
                e.currentTarget.onerror = null;
                e.currentTarget.src = logoFallback;
              }}
            />
          </div>
          <div>
            <div className="app-sidebar-brand-title">Monitoring Anak</div>
            <div className="app-sidebar-brand-sub">TKA PAUDQU Nurul Yaqin</div>
          </div>
        </div>

        <nav className="app-sidebar-nav">
          <ul>
            {navItems.map((item) => {
              const active = isNavItemActive(item.to);
              return (
                <li key={item.to}>
                  <NavLink
                    to={item.to}
                    onClick={() => setSidebarOpen(false)}
                    className={`app-nav-link ${active ? 'active' : ''}`}
                  >
                    <i className={item.icon} />
                    <span>{item.label}</span>
                  </NavLink>
                </li>
              );
            })}
          </ul>
        </nav>

        <div className="app-sidebar-footer">
          <div className="app-user-card">
            <img
              src={avatarUrl}
              alt={displayName}
              className="app-user-avatar"
              onError={(e) => {
                e.currentTarget.style.display = 'none';
              }}
            />
            <div className="app-user-info">
              <div className="app-user-name" title={displayName}>
                {displayName}
              </div>
              <div className="app-user-role">
                {role === 'orangtua' && user?.nama_kelas
                  ? `Anak — ${user.nama_kelas}`
                  : roleLabel}
              </div>
            </div>
          </div>

          <button
            type="button"
            className="app-nav-logout-btn"
            onClick={handleLogout}
          >
            <i className="fas fa-sign-out-alt" />
            <span>Logout</span>
          </button>
        </div>
      </aside>

      {/* Main Content */}
      <div className="app-main">
        <header className="app-topbar">
          <div className="app-topbar-left">
            {/* Tablet drawer toggle (hidden on mobile phones where native bottom nav + More sheet is used) */}
            <button
              type="button"
              className="app-menu-toggle"
              onClick={() => setSidebarOpen((prev) => !prev)}
              aria-label="Toggle Menu"
            >
              <i className="fas fa-bars" />
            </button>

            {/* Mobile Native App Bar Left: Back button on subpages OR School Logo on root pages */}
            {!isRootDashboard ? (
              <button
                type="button"
                className="mobile-appbar-back"
                onClick={() => navigate(-1)}
                aria-label="Kembali"
              >
                <i className="fas fa-arrow-left" />
              </button>
            ) : (
              <div className="mobile-appbar-logo" aria-hidden="true">
                <img
                  src={logoUrl}
                  alt="Logo"
                  onError={(e) => {
                    e.currentTarget.onerror = null;
                    e.currentTarget.src = logoFallback;
                  }}
                />
              </div>
            )}

            <div className="app-topbar-title">
              <span className="app-topbar-title-text">
                {title || 'Monitoring Anak'}
              </span>
              <span className="mobile-appbar-subtitle">
                TKA PAUDQU Nurul Yaqin
              </span>
            </div>
          </div>

          <div className="app-topbar-right">
            <span className="app-role-pill">
              <i className="fas fa-user-shield" />
              {roleLabel}
            </span>

            {/* Mobile Native App Bar Right: Quick Profile/Account Avatar Tap */}
            <button
              type="button"
              className="mobile-appbar-avatar-btn"
              onClick={() =>
                hasMoreMenu ? setMoreSheetOpen(true) : navigate(settingsPath)
              }
              aria-label="Akun & Menu"
            >
              <img
                src={avatarUrl}
                alt={displayName}
                onError={(e) => {
                  e.currentTarget.style.display = 'none';
                }}
              />
              <i className="fas fa-user" />
            </button>
          </div>
        </header>

        <main className="app-content">{children}</main>
      </div>

      {/* Mobile Native Bottom Tab Bar */}
      <nav className="app-bottom-nav" aria-label="Navigasi Utama">
        {mobileBottomItems.map((item) => {
          const active = isNavItemActive(item.to);
          return (
            <NavLink
              key={item.to}
              to={item.to}
              className={`app-bottom-nav-item ${active ? 'active' : ''}`}
            >
              <span className="app-bottom-nav-icon">
                <i className={item.icon} />
              </span>
              <span className="app-bottom-nav-label">
                {item.shortLabel || item.label.replace('Data ', '')}
              </span>
            </NavLink>
          );
        })}

        {hasMoreMenu && (
          <button
            type="button"
            className={`app-bottom-nav-item ${moreSheetOpen || isMoreActive ? 'active' : ''}`}
            onClick={() => setMoreSheetOpen((prev) => !prev)}
            aria-label="Menu Lainnya"
          >
            <span className="app-bottom-nav-icon">
              <i className={moreSheetOpen ? 'fas fa-times' : 'fas fa-th-large'} />
            </span>
            <span className="app-bottom-nav-label">Lainnya</span>
          </button>
        )}
      </nav>

      {/* Mobile Native Bottom Sheet ("Lainnya" Menu & Profile Actions) */}
      {moreSheetOpen && (
        <div
          className="mobile-sheet-backdrop"
          onClick={() => setMoreSheetOpen(false)}
        >
          <div
            className="mobile-more-sheet"
            role="dialog"
            aria-modal="true"
            aria-label="Menu Lainnya"
            onClick={(e) => e.stopPropagation()}
          >
            <div className="mobile-sheet-handle" />

            {/* User Profile Card inside Sheet */}
            <div className="mobile-sheet-profile">
              <div className="mobile-sheet-avatar">
                <img
                  src={avatarUrl}
                  alt={displayName}
                  onError={(e) => {
                    e.currentTarget.style.display = 'none';
                  }}
                />
                <i className="fas fa-user" />
              </div>
              <div className="min-w-0 flex-grow-1">
                <div className="mobile-sheet-name">{displayName}</div>
                <div className="mobile-sheet-role">
                  {role === 'orangtua' && user?.nama_kelas
                    ? `Anak — ${user.nama_kelas}`
                    : roleLabel}
                </div>
              </div>
              <button
                type="button"
                className="mobile-sheet-close"
                onClick={() => setMoreSheetOpen(false)}
                aria-label="Tutup Menu"
              >
                <i className="fas fa-times" />
              </button>
            </div>

            {/* Menu Grid Tiles */}
            <div className="mobile-sheet-section-title">Menu Lainnya</div>
            <div className="mobile-sheet-grid">
              {mobileMoreItems.map((item) => {
                const active = isNavItemActive(item.to);
                return (
                  <NavLink
                    key={item.to}
                    to={item.to}
                    onClick={() => setMoreSheetOpen(false)}
                    className={`mobile-sheet-tile ${active ? 'active' : ''}`}
                  >
                    <span className="mobile-sheet-tile-icon">
                      <i className={item.icon} />
                    </span>
                    <span className="mobile-sheet-tile-label">{item.label}</span>
                  </NavLink>
                );
              })}
            </div>

            {/* Logout Action */}
            <button
              type="button"
              className="mobile-sheet-logout"
              onClick={handleLogout}
            >
              <i className="fas fa-sign-out-alt" />
              <span>Keluar dari Akun</span>
            </button>
          </div>
        </div>
      )}
    </div>
  );
}
