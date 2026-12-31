import { useEffect } from 'react';

const INDEX_PATTERNS = /^(no\.?|#|urutan)$/i;
const AVATAR_PATTERNS = /^foto$/i;
const ACTION_PATTERNS = /^(aksi|aksi\s.+|aktivasi\s.+|tindakan)$/i;
const STACKED_HEADER_PATTERNS =
  /(ringkasan|aspek|deskripsi|catatan|alasan|langkah|indikator|kegiatan|komponen|perubahan|hasil|nama berkas)/i;

function hydrateAdaptiveTables(rootEl) {
  if (!rootEl) return;

  const tables = rootEl.querySelectorAll('table.theme-table, table.app-table');
  tables.forEach((table) => {
    if (table.classList.contains('table-no-card')) return;

    const headRows = table.querySelectorAll('thead tr');
    if (headRows.length === 0) return;

    // Skip complex multi-row / colspan header matrices so they remain horizontally scrollable
    const headerCells = Array.from(headRows[headRows.length - 1].querySelectorAll('th'));
    const hasComplexHeader =
      headRows.length > 1 ||
      headerCells.some((th) => th.colSpan > 1 || th.rowSpan > 1);

    if (hasComplexHeader) {
      table.classList.add('table-no-card');
      return;
    }

    const headers = headerCells.map((th) =>
      String(th.textContent || '')
        .replace(/\s+/g, ' ')
        .trim()
    );

    // Find the first substantive text column to promote as the card's primary title
    let primaryIdx = -1;
    for (let i = 0; i < headers.length; i += 1) {
      const h = headers[i];
      if (!h) continue;
      if (INDEX_PATTERNS.test(h) || AVATAR_PATTERNS.test(h) || ACTION_PATTERNS.test(h)) {
        continue;
      }
      primaryIdx = i;
      break;
    }

    const bodyRows = table.querySelectorAll('tbody tr');
    bodyRows.forEach((tr) => {
      const cells = Array.from(tr.children).filter((el) => el.tagName === 'TD');
      if (cells.length === 0) return;

      // Mark rows that have an avatar cell so CSS can align avatar + primary cleanly
      const hasAvatarCell = headers.some((h) => AVATAR_PATTERNS.test(h));
      if (hasAvatarCell && tr.getAttribute('data-has-avatar') !== '1') {
        tr.setAttribute('data-has-avatar', '1');
      }

      cells.forEach((td, idx) => {
        if (td.colSpan > 1) return;

        const label = headers[idx] || '';
        if (td.getAttribute('data-label') !== label) {
          td.setAttribute('data-label', label);
        }

        let role = '';
        if (INDEX_PATTERNS.test(label)) {
          role = 'index';
        } else if (AVATAR_PATTERNS.test(label)) {
          role = 'avatar';
        } else if (ACTION_PATTERNS.test(label)) {
          role = 'actions';
        } else if (idx === primaryIdx) {
          role = 'primary';
        }

        if (role) {
          if (td.getAttribute('data-cell-role') !== role) {
            td.setAttribute('data-cell-role', role);
          }
        } else if (td.hasAttribute('data-cell-role')) {
          td.removeAttribute('data-cell-role');
        }

        // Decide whether a standard cell should stack label above content
        // (for multi-badge summaries, progress bars, or long multi-line text)
        if (!role) {
          const textLen = String(td.textContent || '').trim().length;
          const badgeCount = td.querySelectorAll('.badge, .badge-theme').length;
          const hasProgress = Boolean(
            td.querySelector('.progress, [role="progressbar"]')
          );
          const shouldStack =
            badgeCount >= 2 ||
            hasProgress ||
            textLen > 58 ||
            (STACKED_HEADER_PATTERNS.test(label) && textLen > 24);

          if (shouldStack) {
            if (td.getAttribute('data-cell-layout') !== 'stacked') {
              td.setAttribute('data-cell-layout', 'stacked');
            }
          } else if (td.hasAttribute('data-cell-layout')) {
            td.removeAttribute('data-cell-layout');
          }
        }
      });
    });

    if (!table.classList.contains('adaptive-card-table')) {
      table.classList.add('adaptive-card-table');
    }
  });
}

/**
 * AdaptiveTableObserver
 *
 * Secara otomatis melengkapi seluruh tabel `.theme-table` / `.app-table`
 * dengan atribut `data-label`, `data-cell-role`, dan `data-cell-layout`
 * agar pada tampilan mobile (<= 768px) berubah menjadi kartu adaptif (table-to-card).
 */
export default function AdaptiveTableObserver() {
  useEffect(() => {
    const root = document.getElementById('root') || document.body;
    let rafId = null;

    const scheduleHydrate = () => {
      if (rafId !== null) return;
      rafId = window.requestAnimationFrame(() => {
        rafId = null;
        hydrateAdaptiveTables(root);
      });
    };

    hydrateAdaptiveTables(root);

    const observer = new MutationObserver((mutations) => {
      for (const m of mutations) {
        if (m.type === 'childList' && (m.addedNodes.length > 0 || m.removedNodes.length > 0)) {
          scheduleHydrate();
          break;
        }
      }
    });

    observer.observe(root, { childList: true, subtree: true });

    return () => {
      observer.disconnect();
      if (rafId !== null) {
        window.cancelAnimationFrame(rafId);
      }
    };
  }, []);

  return null;
}
