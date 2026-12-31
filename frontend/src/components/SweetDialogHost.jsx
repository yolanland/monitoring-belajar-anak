import React, { useEffect, useState, useRef } from 'react';
import { registerSweetDialogListener } from '../utils/sweetAlert';

const ICON_CONFIG = {
  warning: { icon: 'fas fa-exclamation', cls: 'swal-icon-warning' },
  danger: { icon: 'fas fa-trash-alt', cls: 'swal-icon-danger' },
  question: { icon: 'fas fa-question', cls: 'swal-icon-question' },
  success: { icon: 'fas fa-check', cls: 'swal-icon-success' },
  info: { icon: 'fas fa-info', cls: 'swal-icon-info' },
};

export default function SweetDialogHost() {
  const [queue, setQueue] = useState([]);
  const [inputVal, setInputVal] = useState('');
  const inputRef = useRef(null);

  const current = queue.length > 0 ? queue[0] : null;

  useEffect(() => {
    return registerSweetDialogListener((dialog) => {
      setQueue((prev) => [...prev, dialog]);
    });
  }, []);

  useEffect(() => {
    if (current?.mode === 'prompt') {
      setInputVal(current.defaultValue ?? '');
      setTimeout(() => {
        if (inputRef.current) {
          inputRef.current.focus();
          inputRef.current.select();
        }
      }, 40);
    }
  }, [current]);

  useEffect(() => {
    if (!current) return undefined;
    const onKeyDown = (e) => {
      if (e.key === 'Escape') {
        handleCancel();
      }
    };
    window.addEventListener('keydown', onKeyDown);
    return () => window.removeEventListener('keydown', onKeyDown);
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [current]);

  const closeCurrent = (result) => {
    if (!current) return;
    const resolver = current.resolve;
    setQueue((prev) => prev.slice(1));
    if (resolver) resolver(result);
  };

  const handleCancel = () => {
    if (!current) return;
    closeCurrent(current.mode === 'prompt' ? null : false);
  };

  const handleConfirm = (e) => {
    if (e) e.preventDefault();
    if (!current) return;
    if (current.mode === 'prompt') {
      closeCurrent(inputVal);
    } else {
      closeCurrent(true);
    }
  };

  if (!current) return null;

  const iconMeta = ICON_CONFIG[current.icon] || ICON_CONFIG.warning;
  const confirmBtnClass =
    current.confirmVariant === 'danger'
      ? 'btn-theme btn-theme-danger'
      : current.confirmVariant === 'green'
        ? 'btn-theme btn-theme-green'
        : 'btn-theme btn-theme-orange';

  return (
    <div
      className="swal-backdrop"
      role="dialog"
      aria-modal="true"
      aria-labelledby="swal-dialog-title"
      onClick={handleCancel}
    >
      <div className="swal-card" onClick={(e) => e.stopPropagation()}>
        <div className={`swal-icon-ring ${iconMeta.cls}`}>
          <i className={iconMeta.icon} />
        </div>

        <h3 id="swal-dialog-title" className="swal-title">
          {current.title}
        </h3>

        {current.text && (
          <div className="swal-text">{current.text}</div>
        )}

        <form onSubmit={handleConfirm} className="w-100">
          {current.mode === 'prompt' && (
            <div className="mt-3 text-start">
              <input
                ref={inputRef}
                type="text"
                className="form-control-theme"
                placeholder={current.placeholder || 'Ketik di sini...'}
                value={inputVal}
                onChange={(e) => setInputVal(e.target.value)}
              />
            </div>
          )}

          <div className="swal-actions">
            {current.mode !== 'alert' && (
              <button
                type="button"
                className="btn-theme btn-theme-outline swal-btn"
                onClick={handleCancel}
              >
                {current.cancelText || 'Batal'}
              </button>
            )}
            <button
              type="submit"
              className={`${confirmBtnClass} swal-btn`}
            >
              {current.confirmText || 'OK'}
            </button>
          </div>
        </form>
      </div>
    </div>
  );
}
