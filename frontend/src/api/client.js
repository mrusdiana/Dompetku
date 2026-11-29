// Client REST API Laravel (DESIGN.md §8). Nama dan bentuk fungsi sama dengan mock lama, jadi halaman tidak berubah.
const BASE = (import.meta.env.VITE_API_URL || 'http://localhost:8000/api').replace(/\/$/, '');
const TOKEN_KEY = 'dompetku-token';

// Token Bearer disimpan di browser (BACKEND-PLAN K-3); React meng-escape output sehingga risiko XSS kecil.
const token = {
  get() { try { return localStorage.getItem(TOKEN_KEY); } catch { return null; } },
  set(v) { try { v ? localStorage.setItem(TOKEN_KEY, v) : localStorage.removeItem(TOKEN_KEY); } catch { /* mode privat */ } },
};

class ApiError extends Error {
  constructor(status, message, errors = {}) { super(message); this.status = status; this.errors = errors; }
}

async function request(method, path, body) {
  const headers = { Accept: 'application/json' };
  if (body !== undefined) headers['Content-Type'] = 'application/json';
  const t = token.get();
  if (t) headers.Authorization = `Bearer ${t}`;

  // Galat jaringan dilempar apa adanya (tanpa status), sehingga UI menampilkan "Gagal terhubung. Coba lagi."
  const res = await fetch(BASE + path, { method, headers, body: body === undefined ? undefined : JSON.stringify(body) });
  const data = res.status === 204 ? null : await res.json().catch(() => null);
  if (res.ok) return data;

  if (res.status === 401 && t) {
    token.set(null);
    window.dispatchEvent(new Event('auth-expired'));
  }
  throw new ApiError(res.status, data?.message || 'Terjadi kesalahan. Coba lagi.', data?.errors || {});
}

const get = (path) => request('GET', path);
const query = (params) => {
  const q = new URLSearchParams(Object.entries(params).filter(([, v]) => v !== '' && v != null));
  return q.size ? `?${q}` : '';
};
const crud = (path) => ({
  list: () => get(path),
  create: (d) => request('POST', path, d),
  update: (id, d) => request('PUT', `${path}/${id}`, d),
  remove: (id) => request('DELETE', `${path}/${id}`),
});

export const auth = {
  async register(d) { const r = await request('POST', '/register', d); token.set(r.token); return r.user; },
  async login(d) { const r = await request('POST', '/login', d); token.set(r.token); return r.user; },
  async logout() { try { await request('POST', '/logout'); } finally { token.set(null); } },
  async me() {
    if (!token.get()) return null;
    try { return await get('/me'); } catch (err) { if (err.status === 401) return null; throw err; }
  },
};

export const wallets = crud('/wallets');
export const categories = crud('/categories');
export const transfers = crud('/transfers');
export const transactions = { ...crud('/transactions'), list: (filter = {}) => get(`/transactions${query(filter)}`) };

export const BUDGET_WARN = 0.8; // DESIGN.md D-3
export const budgets = {
  list: (month) => get(`/budgets${query({ month })}`),
  save: (d) => request('PUT', '/budgets', d),
  remove: (id) => request('DELETE', `/budgets/${id}`),
};

export const recurring = { ...crud('/recurring-rules'), toggle: (id) => request('PATCH', `/recurring-rules/${id}/toggle`) };

export const dashboard = () => get('/dashboard');
export const report = (month) => get(`/reports${query({ month })}`);
