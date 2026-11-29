import React, { useState } from 'react';
import { NavLink, useNavigate, useLocation } from 'react-router-dom';
import { useAuth } from '../context/AuthContext';
import { getFotoUrl } from '../services/api';

const NAV_ITEMS = {
  admin: [
    { to: '/admin/dashboard', icon: 'fas fa-tachometer-alt', label: 'Dashboard' },
    { to: '/admin/guru', icon: 'fas fa-chalkboard-teacher', label: 'Data Guru' },
    { to: '/admin/orangtua', icon: 'fas fa-user-friends', label: 'Data Orang Tua' },
    { to: '/admin/anak', icon: 'fas fa-child', label: 'Data Anak' },
    { to: '/admin/kelas', icon: 'fas fa-school', label: 'Data Kelas' },
    { to: '/admin/kegiatan', icon: 'fas fa-puzzle-piece', label: 'Kegiatan Pembelajaran' },
    { to: '/admin/pengaturan', icon: 'fas fa-cog', label: 'Pengaturan' },
  ],
  guru: [
    { to: '/guru/dashboard', icon: 'fas fa-home', label: 'Dashboard' },
    { to: '/guru/kelas-guru', icon: 'fas fa-users', label: 'Kelas Saya' },
    { to: '/guru/tugas-anak', icon: 'fas fa-tasks', label: 'Tugas Anak' },
    { to: '/guru/penilaian', icon: 'fas fa-clipboard-check', label: 'Penilaian Anak' },
    { to: '/guru/rekomendasi', icon: 'fas fa-magic', label: 'Rekomendasi SPK' },
    { to: '/guru/laporan-guru', icon: 'fas fa-file-alt', label: 'Laporan' },
    { to: '/guru/pengaturan', icon: 'fas fa-cog', label: 'Pengaturan' },
  ],
  orangtua: [
    { to: '/orangtua/dashboard', icon: 'fas fa-home', label: 'Dashboard' },
    { to: '/orangtua/nilai-anak', icon: 'fas fa-star', label: 'Nilai Anak' },
    { to: '/orangtua/rekomendasi', icon: 'fas fa-puzzle-piece', label: 'Rekomendasi' },
    { to: '/orangtua/laporan-anak', icon: 'fas fa-file-alt', label: 'Laporan' },
    { to: '/orangtua/pengaturan', icon: 'fas fa-cog', label: 'Pengaturan' },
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

  const role = user?.role || 'orangtua';
  const navItems = NAV_ITEMS[role] || NAV_ITEMS.orangtua;
  const roleLabel = ROLE_LABELS[role] || 'Pengguna';

  const avatarUrl =
    user?.foto_url || getFotoUrl(user?.foto, role === 'orangtua' ? 'orangtua' : role);

  const displayName =
    user?.nama_anak || user?.nama || user?.username || 'Pengguna';

  const handleLogout = async () => {
    await logout();
    navigate('/login', { replace: true });
  };

  // Pick up to 4 main items for mobile bottom navigation
  const mobileBottomItems = navItems.slice(0, 4);

  return (
    <div className="app-shell">
      {/* Mobile Sidebar Overlay */}
      <div
        className={`app-sidebar-overlay ${sidebarOpen ? 'open' : ''}`}
        onClick={() => setSidebarOpen(false)}
      />

      {/* Sidebar (Hijau Tua #065f46 with Hijau Muda #10b981 & Orange #f97316 highlights) */}
      <aside className={`app-sidebar ${sidebarOpen ? 'open' : ''}`}>
        <div className="app-sidebar-header">
          <div className="app-sidebar-logo">
            <i className="fas fa-seedling" />
          </div>
          <div>
            <div className="app-sidebar-brand-title">Monitoring Anak</div>
            <div className="app-sidebar-brand-sub">TKA PAUDQU Nurul Yaqin</div>
          </div>
        </div>

        <nav className="app-sidebar-nav">
          <ul>
            {navItems.map((item) => {
              const isPenilaianSub =
                item.to === '/guru/penilaian' &&
                (location.pathname.startsWith('/guru/penilaian') ||
                  location.pathname.startsWith('/guru/aspek-indikator') ||
                  location.pathname.startsWith('/guru/monitoring-anak'));
              const isNilaiSub =
                item.to === '/orangtua/nilai-anak' &&
                location.pathname.startsWith('/orangtua/nilai');

              return (
                <li key={item.to}>
                  <NavLink
                    to={item.to}
                    onClick={() => setSidebarOpen(false)}
                    className={({ isActive }) =>
                      `app-nav-link ${isActive || isPenilaianSub || isNilaiSub ? 'active' : ''}`
                    }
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
            <button
              type="button"
              className="app-menu-toggle"
              onClick={() => setSidebarOpen((prev) => !prev)}
              aria-label="Toggle Menu"
            >
              <i className="fas fa-bars" />
            </button>
            <div className="app-topbar-title">
              <i className="fas fa-leaf" />
              <span>{title || 'Sistem Monitoring Perkembangan Anak'}</span>
            </div>
          </div>

          <div className="app-topbar-right">
            <span className="app-role-pill">
              <i className="fas fa-user-shield" />
              {roleLabel}
            </span>
          </div>
        </header>

        <main className="app-content">{children}</main>
      </div>

      {/* Mobile Bottom Nav */}
      <nav className="app-bottom-nav">
        {mobileBottomItems.map((item) => (
          <NavLink
            key={item.to}
            to={item.to}
            className={({ isActive }) =>
              `app-bottom-nav-item ${isActive ? 'active' : ''}`
            }
          >
            <i className={item.icon} />
            <span>{item.label.replace('Data ', '')}</span>
          </NavLink>
        ))}
      </nav>
    </div>
  );
}
