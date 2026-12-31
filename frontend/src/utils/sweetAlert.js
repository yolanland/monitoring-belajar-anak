// Lightweight Promise-based SweetAlert-style dialog dispatcher (no "localhost says" browser popup)

let dialogListener = null;

export function registerSweetDialogListener(fn) {
  dialogListener = fn;
  return () => {
    if (dialogListener === fn) {
      dialogListener = null;
    }
  };
}

function openDialog(options) {
  return new Promise((resolve) => {
    if (!dialogListener) {
      resolve(options.mode === 'prompt' ? null : false);
      return;
    }
    dialogListener({
      ...options,
      resolve,
    });
  });
}

/**
 * SweetAlert-style confirmation dialog.
 * @returns {Promise<boolean>}
 */
export function sweetConfirm(optionsOrText, extra = {}) {
  const opts =
    typeof optionsOrText === 'string'
      ? { text: optionsOrText, ...extra }
      : { ...optionsOrText };

  return openDialog({
    mode: 'confirm',
    icon: opts.icon || 'warning',
    title: opts.title || 'Konfirmasi Tindakan',
    text: opts.text || '',
    confirmText: opts.confirmText || 'Ya, Lanjutkan',
    cancelText: opts.cancelText || 'Batal',
    confirmVariant: opts.confirmVariant || (opts.icon === 'danger' ? 'danger' : 'orange'),
  });
}

/**
 * SweetAlert-style input prompt dialog.
 * @returns {Promise<string|null>} string if confirmed, null if cancelled
 */
export function sweetPrompt(optionsOrText, extra = {}) {
  const opts =
    typeof optionsOrText === 'string'
      ? { text: optionsOrText, ...extra }
      : { ...optionsOrText };

  return openDialog({
    mode: 'prompt',
    icon: opts.icon || 'question',
    title: opts.title || 'Masukkan Keterangan',
    text: opts.text || '',
    defaultValue: opts.defaultValue ?? '',
    placeholder: opts.placeholder || 'Ketik di sini...',
    confirmText: opts.confirmText || 'Simpan',
    cancelText: opts.cancelText || 'Batal',
    confirmVariant: opts.confirmVariant || 'orange',
  });
}

/**
 * SweetAlert-style alert notification dialog.
 * @returns {Promise<boolean>}
 */
export function sweetAlert(optionsOrText, extra = {}) {
  const opts =
    typeof optionsOrText === 'string'
      ? { text: optionsOrText, ...extra }
      : { ...optionsOrText };

  return openDialog({
    mode: 'alert',
    icon: opts.icon || 'info',
    title: opts.title || 'Informasi',
    text: opts.text || '',
    confirmText: opts.confirmText || 'OK',
    confirmVariant: opts.confirmVariant || 'green',
  });
}
