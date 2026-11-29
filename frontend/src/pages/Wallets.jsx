import { useState } from 'react';
import { Plus } from 'lucide-react';
import { wallets } from '../api/client.js';
import { Empty, ErrorAlert, Field, FormModal, Money, removeWith, Status, toast, useLoad } from '../components/ui.jsx';
import { RowActions } from './Transactions.jsx';
import { rupiah } from '../lib/format.js';

export default function Wallets() {
  const [editing, setEditing] = useState(null);
  const [error, setError] = useState('');
  const list = useLoad(() => wallets.list(), []);
  const blank = { name: '', type: 'tunai', initial_balance: '0' };

  async function save(v) {
    await (editing.id ? wallets.update(editing.id, v) : wallets.create(v));
    toast('Dompet tersimpan.'); list.reload();
  }

  return (
    <div className="stack">
      <div className="page-head">
        <h1>Dompet</h1>
        <button className="btn btn-primary" onClick={() => setEditing(blank)}><Plus size={18} aria-hidden="true" />Tambah dompet</button>
      </div>
      <ErrorAlert text={error} />
      <Status state={list}>{(rows) => rows.length === 0 ? <div className="card"><Empty text="Mulai dengan membuat dompet pertamamu." /></div> : (
        <div className="grid grid-2">{rows.map((w) => (
          <div key={w.id} className="card stack" style={{ gap: 8 }}>
            <div className="row between">
              <div><span className="title">{w.name}</span> <span className="badge">{w.type}</span></div>
              <div className="row" style={{ gap: 4 }}>
                <RowActions what={`dompet ${w.name}`} onEdit={() => setEditing({ ...w, initial_balance: String(w.initial_balance) })} onDelete={() => removeWith(`dompet ${w.name}`, () => wallets.remove(w.id), { onDone: list.reload, setError })} />
              </div>
            </div>
            <div className="stat-value"><Money value={w.balance} /></div>
            <div className="muted small">Saldo awal <span className="num">{rupiah(w.initial_balance)}</span></div>
          </div>
        ))}</div>
      )}</Status>
      <FormModal open={!!editing} title={editing?.id ? 'Ubah dompet' : 'Tambah dompet'} initial={editing || blank} onClose={() => setEditing(null)} onSubmit={save}>
        {({ values, set, errors }) => <>
          <Field label="Nama" error={errors.name}>{(a) => <input className="input" maxLength={60} value={values.name} onChange={set('name')} {...a} />}</Field>
          <Field label="Jenis" error={errors.type}>
            {(a) => <select className="input" value={values.type} onChange={set('type')} {...a}><option value="tunai">Tunai</option><option value="bank">Bank</option><option value="e-wallet">E-wallet</option></select>}
          </Field>
          <Field label="Saldo awal (Rp)" error={errors.initial_balance} hint="Saldo saat dompet mulai dicatat.">
            {(a) => <input type="number" inputMode="numeric" step="1" className="input num" value={values.initial_balance} onChange={set('initial_balance')} {...a} />}
          </Field>
        </>}
      </FormModal>
    </div>
  );
}
