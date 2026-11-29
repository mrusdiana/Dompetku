import { useEffect, useState } from 'react';
import { Link, useSearchParams } from 'react-router-dom';
import { Pencil, Plus, Repeat, Trash2 } from 'lucide-react';
import { categories, transactions, wallets } from '../api/client.js';
import { Empty, ErrorAlert, Field, FormModal, Money, MonthInput, NumberInput, Pagination, removeWith, Status, toast, useLoad } from '../components/ui.jsx';
import { dateLabel, monthKey, today } from '../lib/format.js';

export function TxItem({ t, actions }) {
  return (
    <li>
      <div>
        <div className="title">{t.category}{t.recurring_rule_id && <Repeat size={14} aria-label="berulang" style={{ marginLeft: 6 }} />}</div>
        <div className="muted small">{dateLabel(t.transaction_date)} · {t.wallet}{t.note ? ` · ${t.note}` : ''}</div>
      </div>
      <div className="row" style={{ flexWrap: 'nowrap' }}><Money value={t.amount} type={t.type} signed />{actions}</div>
    </li>
  );
}

export function RowActions({ what, onEdit, onDelete }) {
  return <>
    <button className="btn icon-btn" aria-label={`Ubah ${what}`} onClick={onEdit}><Pencil size={18} aria-hidden="true" /></button>
    <button className="btn icon-btn btn-danger" aria-label={`Hapus ${what}`} onClick={onDelete}><Trash2 size={18} aria-hidden="true" /></button>
  </>;
}

export const WalletSelect = ({ wallets: ws, value, onChange, placeholder = 'Pilih dompet', ...a }) => (
  <select className="input" value={value} onChange={onChange} {...a}><option value="">{placeholder}</option>{ws.map((w) => <option key={w.id} value={w.id}>{w.name}</option>)}</select>
);

// Field bersama untuk transaksi dan jadwal berulang.
export function TxFields({ values, set, errors, refs, dateKey = 'transaction_date', dateText = 'Tanggal' }) {
  const cats = refs.categories.filter((c) => c.type === values.type);
  return (
    <>
      <div className="seg" role="group" aria-label="Tipe">
        {['pengeluaran', 'pemasukan'].map((t) => (
          <button type="button" key={t} aria-pressed={values.type === t} onClick={() => { set('type')(t); set('category_id')(''); }}>{t === 'pengeluaran' ? 'Pengeluaran' : 'Pemasukan'}</button>
        ))}
      </div>
      <Field label="Nominal (Rp)" error={errors.amount}>{(a) => <NumberInput value={values.amount} onChange={set('amount')} {...a} />}</Field>
      <Field label="Kategori" error={errors.category_id} hint={cats.length ? null : <>Belum ada kategori {values.type}. <Link to="/kategori">Buat kategori</Link></>}>
        {(a) => <select className="input" value={values.category_id} onChange={set('category_id')} {...a}><option value="">Pilih kategori</option>{cats.map((c) => <option key={c.id} value={c.id}>{c.name}</option>)}</select>}
      </Field>
      <Field label="Dompet" error={errors.wallet_id}>{(a) => <WalletSelect wallets={refs.wallets} value={values.wallet_id} onChange={set('wallet_id')} {...a} />}</Field>
      <Field label={dateText} error={errors[dateKey]}>{(a) => <input type="date" className="input" value={values[dateKey]} onChange={set(dateKey)} {...a} />}</Field>
      <Field label="Catatan (opsional)">{(a) => <input className="input" maxLength={255} value={values.note || ''} onChange={set('note')} {...a} />}</Field>
    </>
  );
}

export const useRefs = () => useLoad(() => Promise.all([wallets.list(), categories.list()]).then(([w, c]) => ({ wallets: w, categories: c })), []);

export default function Transactions() {
  const [params, setParams] = useSearchParams();
  const [filter, setFilter] = useState({ month: monthKey(new Date()), wallet_id: '', category_id: '', page: 1 });
  const [editing, setEditing] = useState(null);
  const [warning, setWarning] = useState('');
  const [error, setError] = useState('');
  const refs = useRefs();
  const list = useLoad(() => transactions.list(filter), [filter]);
  const setF = (k) => (v) => setFilter({ ...filter, [k]: v?.target ? v.target.value : v, page: k === 'page' ? v : 1 });
  const blank = { type: 'pengeluaran', amount: '', category_id: '', wallet_id: refs.data?.wallets[0]?.id ?? '', transaction_date: today(), note: '' };

  // "Tambah transaksi" dari Dashboard membuka form langsung (DESIGN.md §5.2).
  useEffect(() => { if (refs.data && params.get('baru')) { setEditing(blank); setParams({}, { replace: true }); } }, [refs.data]); // eslint-disable-line react-hooks/exhaustive-deps

  async function save(v) {
    const res = editing.id ? await transactions.update(editing.id, v) : await transactions.create(v);
    setWarning(res.warning || ''); toast('Transaksi tersimpan.'); list.reload();
  }

  return (
    <div className="stack">
      <div className="page-head">
        <h1>Transaksi</h1>
        <button className="btn btn-primary" onClick={() => setEditing(blank)} disabled={!refs.data}><Plus size={18} aria-hidden="true" />Tambah transaksi</button>
      </div>
      {warning && <div className="alert warn" role="status">{warning}</div>}
      <ErrorAlert text={error} />
      <div className="card row">
        <MonthInput value={filter.month} onChange={setF('month')} />
        <WalletSelect wallets={refs.data?.wallets || []} value={filter.wallet_id} onChange={setF('wallet_id')} placeholder="Semua dompet" aria-label="Filter dompet" style={{ width: 'auto' }} />
        <select className="input" style={{ width: 'auto' }} aria-label="Filter kategori" value={filter.category_id} onChange={setF('category_id')}>
          <option value="">Semua kategori</option>{refs.data?.categories.map((c) => <option key={c.id} value={c.id}>{c.name}</option>)}
        </select>
      </div>
      <div className="card">
        <Status state={list}>{(d) => d.data.length === 0 ? <Empty text="Tidak ada transaksi untuk filter ini." /> : (
          <>
            <ul className="list">{d.data.map((t) => (
              <TxItem key={t.id} t={t} actions={<RowActions what="transaksi" onEdit={() => setEditing({ ...t, note: t.note || '' })} onDelete={() => removeWith('transaksi', () => transactions.remove(t.id), { onDone: list.reload, setError })} />} />
            ))}</ul>
            <div className="row between" style={{ marginTop: 16 }}>
              <span className="muted small">{d.total} transaksi</span>
              <Pagination page={d.page} last={d.last_page} onChange={setF('page')} />
            </div>
          </>
        )}</Status>
      </div>
      {refs.data && (
        <FormModal open={!!editing} title={editing?.id ? 'Ubah transaksi' : 'Tambah transaksi'} initial={editing || blank} onClose={() => setEditing(null)} onSubmit={save}>
          {(p) => <TxFields {...p} refs={refs.data} />}
        </FormModal>
      )}
    </div>
  );
}
