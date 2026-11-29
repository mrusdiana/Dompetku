const idr = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 });
export const rupiah = (n) => idr.format(n);

const pad = (n) => String(n).padStart(2, '0');
export const monthKey = (d) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}`;
export const today = () => { const d = new Date(); return `${monthKey(d)}-${pad(d.getDate())}`; };

export const monthLabel = (key) => {
  const [y, m] = key.split('-').map(Number);
  return new Date(y, m - 1, 1).toLocaleDateString('id-ID', { month: 'long', year: 'numeric' });
};
export const dateLabel = (iso) => new Date(`${iso}T00:00:00`).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });

// Tanggal ke-n bulan setelah start; tanggal 29–31 jatuh ke hari terakhir bulan pendek (PRD FR-6.2).
export function addMonthsClamped(startIso, n) {
  const [y, m, d] = startIso.split('-').map(Number);
  const target = new Date(y, m - 1 + n, 1);
  const last = new Date(target.getFullYear(), target.getMonth() + 1, 0).getDate();
  return `${monthKey(target)}-${pad(Math.min(d, last))}`;
}
