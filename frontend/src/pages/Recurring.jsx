import { useState } from 'react';
import { Pause, Play, Plus } from 'lucide-react';
import { recurring } from '../api/client.js';
import { Empty, ErrorAlert, Field, FormModal, Money, removeWith, Status, toast, useLoad } from '../components/ui.jsx';
import { RowActions, TxFields, useRefs } from './Transactions.jsx';
import { dateLabel, today } from '../lib/format.js';

export default function Recurring() {
  const [editing, setEditing] = useState(null);
  const [error, setError] = useState('');
  const refs = useRefs();
  const list = useLoad(() => recurring.list(), []);
  const blank = { type: 'pengeluaran', amount: '', category_id: '', wallet_id: refs.data?.wallets[0]?.id ?? '', start_date: today(), end_date: '', note: '' };

  async function save(v) {
    await (editing.id ? recurring.update(editing.id, v) : recurring.create(v));
    toast('Jadwal tersimpan.'); list.reload();
  }
  async function toggle(r) {
    try { await recurring.toggle(r.id); toast(r.is_active ? 'Jadwal dijeda.' : 'Jadwal dilanjutkan.'); list.reload(); } catch (err) { setError(err.message); }
  }

  return (
    <div className="stack">
      <div className="page-head">
        <div><h1>Transaksi berulang</h1><p className="muted">Dicatat otomatis setiap bulan pada tanggal yang sama.</p></div>
        <button className="btn btn-primary" onClick={() => setEditing(blank)} disabled={!refs.data?.wallets.length}><Plus size={18} aria-hidden="true" />Tambah jadwal</button>
      </div>
      <ErrorAlert text={error} />
      <div className="card">
        <Status state={list}>{(rows) => rows.length === 0 ? <Empty text="Belum ada jadwal berulang. Contoh: gaji atau langganan bulanan." /> : (
          <ul className="list">{rows.map((r) => (
            <li key={r.id}>
              <div>
                <div className="title">{r.category} <span className="badge">{r.is_active ? 'Aktif' : 'Dijeda'}</span></div>
                <div className="muted small">
                  {r.wallet} · Setiap tanggal {Number(r.start_date.slice(8))}
                  {r.is_finished ? ' · Selesai' : r.is_active ? ` · Berikutnya ${dateLabel(r.next_due_date)}` : ''}
                </div>
              </div>
              <div className="row" style={{ flexWrap: 'nowrap' }}>
                <Money value={r.amount} type={r.type} signed />
                <button className="btn icon-btn" aria-label={r.is_active ? 'Jeda jadwal' : 'Lanjutkan jadwal'} onClick={() => toggle(r)}>
                  {r.is_active ? <Pause size={18} aria-hidden="true" /> : <Play size={18} aria-hidden="true" />}
                </button>
                <RowActions what="jadwal" onEdit={() => setEditing({ ...r, end_date: r.end_date || '', note: r.note || '' })}
                  onDelete={() => removeWith('jadwal', () => recurring.remove(r.id), { note: 'Transaksi yang sudah tercatat tidak ikut terhapus.', onDone: list.reload, setError })} />
              </div>
            </li>
          ))}</ul>
        )}</Status>
      </div>
      {refs.data && (
        <FormModal open={!!editing} title={editing?.id ? 'Ubah jadwal' : 'Tambah jadwal'} initial={editing || blank} onClose={() => setEditing(null)} onSubmit={save}>
          {(p) => <>
            <TxFields {...p} refs={refs.data} dateKey="start_date" dateText="Tanggal mulai" />
            <Field label="Tanggal akhir (opsional)" error={p.errors.end_date}>{(a) => <input type="date" className="input" value={p.values.end_date} onChange={p.set('end_date')} {...a} />}</Field>
            <p className="muted small" style={{ margin: 0 }}>Jika tanggal tidak ada di bulan tertentu (29–31), transaksi dicatat di hari terakhir bulan itu.</p>
          </>}
        </FormModal>
      )}
    </div>
  );
}
