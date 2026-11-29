import { useState } from 'react';
import { ArrowRight, Plus } from 'lucide-react';
import { transfers, wallets } from '../api/client.js';
import { Empty, ErrorAlert, Field, FormModal, Money, NumberInput, removeWith, Status, toast, useLoad } from '../components/ui.jsx';
import { RowActions, WalletSelect } from './Transactions.jsx';
import { dateLabel, today } from '../lib/format.js';

export default function Transfers() {
  const [editing, setEditing] = useState(null);
  const [warning, setWarning] = useState('');
  const [error, setError] = useState('');
  const ws = useLoad(() => wallets.list(), []);
  const list = useLoad(() => transfers.list(), []);
  const blank = { from_wallet_id: '', to_wallet_id: '', amount: '', transfer_date: today(), note: '' };
  const enough = (ws.data?.length || 0) >= 2;

  async function save(v) {
    const res = editing.id ? await transfers.update(editing.id, v) : await transfers.create(v);
    setWarning(res.warning || ''); toast('Transfer tersimpan.'); list.reload();
  }

  return (
    <div className="stack">
      <div className="page-head">
        <div><h1>Transfer</h1><p className="muted">Memindahkan uang tidak dihitung sebagai pemasukan atau pengeluaran.</p></div>
        <button className="btn btn-primary" onClick={() => setEditing(blank)} disabled={!enough}><Plus size={18} aria-hidden="true" />Transfer baru</button>
      </div>
      {ws.data && !enough && <div className="alert muted" role="status">Butuh minimal 2 dompet untuk transfer.</div>}
      {warning && <div className="alert warn" role="status">{warning}</div>}
      <ErrorAlert text={error} />
      <div className="card">
        <Status state={list}>{(rows) => rows.length === 0 ? <Empty text="Belum ada transfer." /> : (
          <ul className="list">{rows.map((t) => (
            <li key={t.id}>
              <div>
                <div className="title row" style={{ gap: 6 }}>{t.from}<ArrowRight size={16} aria-label="ke" />{t.to}</div>
                <div className="muted small">{dateLabel(t.transfer_date)}{t.note ? ` · ${t.note}` : ''}</div>
              </div>
              <div className="row" style={{ flexWrap: 'nowrap' }}>
                <Money value={t.amount} />
                <RowActions what="transfer" onEdit={() => setEditing({ ...t, note: t.note || '' })} onDelete={() => removeWith('transfer', () => transfers.remove(t.id), { onDone: list.reload, setError })} />
              </div>
            </li>
          ))}</ul>
        )}</Status>
      </div>
      {ws.data && (
        <FormModal open={!!editing} title={editing?.id ? 'Ubah transfer' : 'Transfer baru'} initial={editing || blank} onClose={() => setEditing(null)} onSubmit={save}>
          {({ values, set, errors }) => <>
            <Field label="Dari dompet" error={errors.from_wallet_id}>{(a) => <WalletSelect wallets={ws.data} value={values.from_wallet_id} onChange={set('from_wallet_id')} placeholder="Pilih dompet asal" {...a} />}</Field>
            <Field label="Ke dompet" error={errors.to_wallet_id}>{(a) => <WalletSelect wallets={ws.data} value={values.to_wallet_id} onChange={set('to_wallet_id')} placeholder="Pilih dompet tujuan" {...a} />}</Field>
            <Field label="Nominal (Rp)" error={errors.amount}>{(a) => <NumberInput value={values.amount} onChange={set('amount')} {...a} />}</Field>
            <Field label="Tanggal" error={errors.transfer_date}>{(a) => <input type="date" className="input" value={values.transfer_date} onChange={set('transfer_date')} {...a} />}</Field>
            <Field label="Catatan (opsional)">{(a) => <input className="input" maxLength={255} value={values.note} onChange={set('note')} {...a} />}</Field>
          </>}
        </FormModal>
      )}
    </div>
  );
}
