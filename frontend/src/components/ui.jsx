import { useCallback, useEffect, useId, useRef, useState } from 'react';
import { Inbox } from 'lucide-react';
import { rupiah } from '../lib/format.js';

const NETWORK_ERROR = 'Gagal terhubung. Coba lagi.';
const messageOf = (err) => (err?.status ? err.message : NETWORK_ERROR);

export function useLoad(fn, deps) {
  const [state, setState] = useState({ data: null, error: null, loading: true });
  // eslint-disable-next-line react-hooks/exhaustive-deps
  const run = useCallback(fn, deps);
  const reload = useCallback(() => {
    setState((s) => ({ ...s, loading: true, error: null }));
    run().then((data) => setState({ data, error: null, loading: false }), (error) => setState({ data: null, error, loading: false }));
  }, [run]);
  useEffect(reload, [reload]);
  return { ...state, reload };
}

// Nominal: type memberi tanda +/− dan warna; saldo tanpa type berwarna peringatan saat negatif (DESIGN.md §6).
export function Money({ value, signed, type }) {
  const cls = type === 'pengeluaran' ? 'expense' : type === 'pemasukan' ? 'income' : value < 0 ? 'warn' : '';
  const sign = signed ? (type === 'pengeluaran' ? '− ' : '+ ') : value < 0 ? '− ' : '';
  return <span className={`num ${cls}`}>{sign}{rupiah(Math.abs(value))}</span>;
}

export function Field({ label, error, hint, children }) {
  const id = useId();
  const describedBy = error ? `${id}-e` : hint ? `${id}-h` : undefined;
  return (
    <div className="field">
      <label htmlFor={id}>{label}</label>
      {children({ id, 'aria-invalid': !!error, 'aria-describedby': describedBy })}
      {hint && !error && <span id={`${id}-h`} className="muted small">{hint}</span>}
      {error && <span id={`${id}-e`} className="field-error">{error}</span>}
    </div>
  );
}

// <dialog> bawaan: Esc menutup, fokus dikembalikan ke pemicu saat ditutup.
export function Modal({ open, title, onClose, children }) {
  const ref = useRef();
  const titleId = useId();
  useEffect(() => { const d = ref.current; if (open && !d.open) d.showModal(); if (!open && d.open) d.close(); }, [open]);
  return (
    <dialog ref={ref} onClose={onClose} aria-labelledby={titleId}>
      {open && <div className="dialog-body"><h2 id={titleId}>{title}</h2>{children}</div>}
    </dialog>
  );
}

export function FormModal({ open, title, initial, onClose, onSubmit, children }) {
  const [values, setValues] = useState(initial);
  const [errors, setErrors] = useState({});
  const [message, setMessage] = useState('');
  const [busy, setBusy] = useState(false);
  useEffect(() => { if (open) { setValues(initial); setErrors({}); setMessage(''); } }, [open]); // eslint-disable-line react-hooks/exhaustive-deps
  const set = (k) => (e) => setValues((v) => ({ ...v, [k]: e?.target ? e.target.value : e }));
  async function submit(e) {
    e.preventDefault();
    setBusy(true); setErrors({}); setMessage('');
    try { await onSubmit(values); onClose(); } catch (err) { setErrors(err.errors || {}); setMessage(messageOf(err)); } finally { setBusy(false); }
  }
  return (
    <Modal open={open} title={title} onClose={onClose}>
      <form className="stack" onSubmit={submit} noValidate>
        {message && <div className="alert expense" role="alert">{message}</div>}
        {children({ values, set, errors })}
        <div className="row" style={{ justifyContent: 'flex-end' }}>
          <button type="button" className="btn" onClick={onClose}>Batal</button>
          <button className="btn btn-primary" disabled={busy}>{busy ? 'Menyimpan…' : 'Simpan'}</button>
        </div>
      </form>
    </Modal>
  );
}

// ---- Toast & ConfirmDialog global: dipanggil sebagai fungsi, dirender oleh <Overlays/> di App. ----
let showToast = () => {};
let askConfirm = () => Promise.resolve(false);
export const toast = (text) => showToast(text);
export const confirmDelete = (what, note) => askConfirm({ what, note });

export function Overlays() {
  const [text, setText] = useState('');
  const [ask, setAsk] = useState(null);
  useEffect(() => {
    let timer;
    showToast = (t) => { setText(t); clearTimeout(timer); timer = setTimeout(() => setText(''), 3000); };
    askConfirm = (q) => new Promise((resolve) => setAsk({ ...q, resolve }));
    return () => clearTimeout(timer);
  }, []);
  const answer = (ok) => { ask.resolve(ok); setAsk(null); };
  return (
    <>
      <div className="toast" role="status" aria-live="polite">{text && <span>{text}</span>}</div>
      <Modal open={!!ask} title={`Hapus ${ask?.what ?? ''}?`} onClose={() => ask && answer(false)}>
        <p style={{ margin: 0 }}>{ask?.note ? `${ask.note} ` : ''}Tindakan ini tidak bisa dibatalkan.</p>
        <div className="row" style={{ justifyContent: 'flex-end' }}>
          <button className="btn" onClick={() => answer(false)}>Batal</button>
          <button className="btn btn-danger-solid" onClick={() => answer(true)}>Hapus</button>
        </div>
      </Modal>
    </>
  );
}

// Hapus dengan konfirmasi; galat 409/404 tampil di Alert halaman lewat setError.
export async function removeWith(what, fn, { note, onDone, setError }) {
  if (!(await confirmDelete(what, note))) return;
  try { await fn(); setError?.(''); toast(`${what[0].toUpperCase()}${what.slice(1)} dihapus.`); onDone?.(); } catch (err) { setError?.(messageOf(err)); }
}

export function ErrorAlert({ text }) {
  return text ? <div className="alert expense" role="alert">{text}</div> : null;
}

export function Empty({ text, action }) {
  return <div className="empty"><Inbox size={32} aria-hidden="true" /><p>{text}</p>{action}</div>;
}

export function Status({ state, children }) {
  if (state.loading && !state.data) return (
    <div className="stack" role="status" aria-label="Memuat">
      {[70, 90, 55].map((w) => <span key={w} className="skeleton" style={{ width: `${w}%` }} />)}
    </div>
  );
  if (state.error) return (
    <div className="alert expense row between" role="alert">
      <span>{messageOf(state.error)}</span>
      <button className="btn" onClick={state.reload}>Coba lagi</button>
    </div>
  );
  return children(state.data);
}

export function MonthInput({ value, onChange }) {
  const id = useId();
  return (
    <div className="row" style={{ gap: 8 }}>
      <label htmlFor={id} className="small" style={{ fontWeight: 500 }}>Bulan</label>
      <input id={id} type="month" className="input" style={{ width: 'auto' }} value={value} onChange={(e) => e.target.value && onChange(e.target.value)} />
    </div>
  );
}

export function NumberInput(props) {
  return <input type="number" inputMode="numeric" min="1" step="1" className="input num" {...props} />;
}

export function Pagination({ page, last, onChange }) {
  return (
    <div className="row">
      <button className="btn" disabled={page <= 1} onClick={() => onChange(page - 1)}>Sebelumnya</button>
      <span className="small">Halaman {page} dari {last}</span>
      <button className="btn" disabled={page >= last} onClick={() => onChange(page + 1)}>Berikutnya</button>
    </div>
  );
}
