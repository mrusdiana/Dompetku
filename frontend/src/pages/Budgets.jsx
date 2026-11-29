import { useState } from 'react';
import { Plus, Trash2 } from 'lucide-react';
import { BUDGET_WARN, budgets, categories } from '../api/client.js';
import { Empty, ErrorAlert, Field, FormModal, MonthInput, NumberInput, removeWith, Status, toast, useLoad } from '../components/ui.jsx';
import { monthKey, monthLabel, rupiah } from '../lib/format.js';

export function BudgetRow({ b, action }) {
  const state = b.ratio > 1 ? ['is-over', 'expense', 'Terlampaui'] : b.ratio >= BUDGET_WARN ? ['is-warn', 'warn', 'Hampir habis'] : ['', 'income', 'Aman'];
  const pct = Math.round(b.ratio * 100);
  return (
    <div className="stack" style={{ gap: 6 }}>
      <div className="row between">
        <span className="title">{b.category} <span className={`small ${state[1]}`}>· {state[2]}</span></span>
        {action}
      </div>
      <div className={`progress ${state[0]}`} role="progressbar" aria-valuenow={pct} aria-valuemin={0} aria-valuemax={100} aria-label={`Budget ${b.category}`}>
        <span style={{ width: `${Math.min(pct, 100)}%` }} />
      </div>
      <div className="row between small muted">
        <span>Terpakai <span className="num">{rupiah(b.spent)}</span> dari <span className="num">{rupiah(b.limit_amount)}</span> ({pct}%)</span>
        <span className="num">{b.remaining < 0 ? `Lebih ${rupiah(-b.remaining)}` : `Sisa ${rupiah(b.remaining)}`}</span>
      </div>
    </div>
  );
}

export default function Budgets() {
  const [month, setMonth] = useState(monthKey(new Date()));
  const [editing, setEditing] = useState(null);
  const [error, setError] = useState('');
  const cats = useLoad(() => categories.list().then((c) => c.filter((x) => x.type === 'pengeluaran')), []);
  const list = useLoad(() => budgets.list(month), [month]);
  const blank = { category_id: '', limit_amount: '' };

  async function save(v) { await budgets.save({ ...v, month }); toast('Budget tersimpan.'); list.reload(); }

  return (
    <div className="stack">
      <div className="page-head">
        <h1>Budget</h1>
        <div className="row">
          <MonthInput value={month} onChange={setMonth} />
          <button className="btn btn-primary" onClick={() => setEditing(blank)} disabled={!cats.data?.length}><Plus size={18} aria-hidden="true" />Atur budget</button>
        </div>
      </div>
      {cats.data && !cats.data.length && <div className="alert muted" role="status">Buat kategori pengeluaran dulu untuk mengatur budget.</div>}
      <ErrorAlert text={error} />
      <div className="card">
        <Status state={list}>{(rows) => rows.length === 0 ? <Empty text={`Belum ada budget untuk ${monthLabel(month)}.`} /> : (
          <div className="stack" style={{ gap: 24 }}>{rows.map((b) => (
            <BudgetRow key={b.id} b={b} action={
              <div className="row" style={{ gap: 4 }}>
                <button className="btn" onClick={() => setEditing({ category_id: String(b.category_id), limit_amount: String(b.limit_amount) })}>Ubah</button>
                <button className="btn icon-btn btn-danger" aria-label={`Hapus budget ${b.category}`} onClick={() => removeWith(`budget ${b.category}`, () => budgets.remove(b.id), { onDone: list.reload, setError })}><Trash2 size={18} aria-hidden="true" /></button>
              </div>
            } />
          ))}</div>
        )}</Status>
      </div>
      {cats.data && (
        <FormModal open={!!editing} title={`Budget ${monthLabel(month)}`} initial={editing || blank} onClose={() => setEditing(null)} onSubmit={save}>
          {({ values, set, errors }) => <>
            <Field label="Kategori pengeluaran" error={errors.category_id} hint="Jika kategori sudah punya budget bulan ini, batasnya diperbarui.">
              {(a) => <select className="input" value={values.category_id} onChange={set('category_id')} {...a}><option value="">Pilih kategori</option>{cats.data.map((c) => <option key={c.id} value={c.id}>{c.name}</option>)}</select>}
            </Field>
            <Field label="Batas (Rp)" error={errors.limit_amount}>{(a) => <NumberInput value={values.limit_amount} onChange={set('limit_amount')} {...a} />}</Field>
          </>}
        </FormModal>
      )}
    </div>
  );
}
