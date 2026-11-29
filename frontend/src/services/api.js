export const API_BASE_URL = (() => {
  if (import.meta.env.VITE_API_URL) return import.meta.env.VITE_API_URL;
  if (typeof window === 'undefined') return 'http://localhost/monitoring/public/api';
  if (window.location.port === '5173') return 'http://localhost/monitoring/public/api';

  const origin = window.location.origin;
  const path = window.location.pathname;

  if (path.includes('/monitoring/public')) {
    return `${origin}/monitoring/public/api`;
  }
  if (path.includes('/monitoring')) {
    return `${origin}/monitoring/public/api`;
  }
  return `${origin}/api`;
})();

export const BACKEND_BASE_URL = (() => {
  if (import.meta.env.VITE_BACKEND_URL) return import.meta.env.VITE_BACKEND_URL;
  if (typeof window === 'undefined') return 'http://localhost/monitoring/public';
  if (window.location.port === '5173') return 'http://localhost/monitoring/public';

  const origin = window.location.origin;
  const path = window.location.pathname;

  if (path.includes('/monitoring/public')) {
    return `${origin}/monitoring/public`;
  }
  if (path.includes('/monitoring')) {
    return `${origin}/monitoring/public`;
  }
  return origin;
})();

export function getToken() {
  return localStorage.getItem('token') || '';
}

export function getFotoUrl(foto, role = 'guru') {
  if (!foto || foto === 'default-avatar.jpg') {
    return `${BACKEND_BASE_URL}/assets/img/default-avatar.jpg`;
  }
  if (/^https?:\/\//i.test(foto)) {
    return foto;
  }
  if (role === 'orangtua' || role === 'anak') {
    return `${BACKEND_BASE_URL}/assets/img/anak/${foto}`;
  }
  return `${BACKEND_BASE_URL}/assets/img/${foto}`;
}

export function getLaporanFileUrl(file_laporan, file_url) {
  if (file_url && /^https?:\/\//i.test(file_url)) {
    return file_url;
  }
  if (!file_laporan) return '#';
  if (/^https?:\/\//i.test(file_laporan)) return file_laporan;
  return `${BACKEND_BASE_URL}/assets/uploads/laporan/${file_laporan}`;
}

export function getExportUrl(endpoint, params = {}) {
  const cleanEndpoint = endpoint.startsWith('/') ? endpoint : `/${endpoint}`;
  const url = new URL(`${API_BASE_URL}${cleanEndpoint}`, window.location.origin);
  const token = getToken();
  if (token) {
    url.searchParams.set('token', token);
  }
  Object.entries(params).forEach(([key, val]) => {
    if (val !== undefined && val !== null && val !== '') {
      url.searchParams.set(key, val);
    }
  });
  return url.toString();
}

async function request(method, endpoint, body = null, params = null) {
  const cleanEndpoint = endpoint.startsWith('/') ? endpoint : `/${endpoint}`;
  const url = new URL(`${API_BASE_URL}${cleanEndpoint}`, window.location.origin);

  if (params && typeof params === 'object') {
    Object.entries(params).forEach(([key, val]) => {
      if (val !== undefined && val !== null && val !== '') {
        url.searchParams.set(key, val);
      }
    });
  }

  const headers = {
    Accept: 'application/json',
  };

  const token = getToken();
  if (token) {
    headers['Authorization'] = `Bearer ${token}`;
  }

  const config = {
    method,
    headers,
    credentials: 'include',
  };

  if (body !== null && body !== undefined) {
    if (body instanceof FormData) {
      config.body = body;
    } else {
      headers['Content-Type'] = 'application/json';
      config.body = JSON.stringify(body);
    }
  }

  const response = await fetch(url.toString(), config);
  let json = {};
  try {
    json = await response.json();
  } catch {
    json = {};
  }

  if (!response.ok || json.status === 'error') {
    const rawMsg = (json.message || json.error || (response.status ? `Permintaan gagal (${response.status})` : '')).toString().trim();
    let friendlyMessage = rawMsg || 'Terjadi kesalahan saat memproses permintaan.';

    if (
      rawMsg.includes("Can't find a route") ||
      rawMsg.includes('RouteNotFoundException') ||
      rawMsg.includes('PageNotFoundException') ||
      (response.status === 404 && !json.message)
    ) {
      friendlyMessage =
        'Gagal menghubungi server rute API. Silakan periksa koneksi server atau muat ulang halaman.';
    } else if (
      response.status === 401 &&
      (rawMsg.toLowerCase().includes('password') ||
       rawMsg.toLowerCase().includes('tidak ditemukan') ||
       rawMsg.toLowerCase().includes('salah'))
    ) {
      friendlyMessage =
        'Username atau password salah. Silakan periksa kembali data akun Anda.';
    } else if (rawMsg && !rawMsg.includes('<') && !rawMsg.includes('{') && rawMsg.length < 150) {
      friendlyMessage = rawMsg;
    }

    const error = new Error(friendlyMessage);
    error.status = response.status;
    error.payload = json;
    throw error;
  }

  // Normalize top-level and .data properties so callers can read either
  if (
    json &&
    typeof json === 'object' &&
    json.data &&
    typeof json.data === 'object' &&
    !Array.isArray(json.data)
  ) {
    return { ...json.data, ...json };
  }

  return json;
}

const api = {
  get: (endpoint, params) => request('GET', endpoint, null, params),
  post: (endpoint, body) => request('POST', endpoint, body),
  put: (endpoint, body) => request('PUT', endpoint, body),
  patch: (endpoint, body) => request('PATCH', endpoint, body),
  delete: (endpoint, params) => request('DELETE', endpoint, null, params),
  getExportUrl,
  getFotoUrl,
  getLaporanFileUrl,
};

export default api;
