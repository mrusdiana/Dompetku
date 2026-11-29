import { Link } from 'react-router-dom';
import { Plus } from 'lucide-react';
import { dashboard } from '../api/client.js';
import { useAuth } from '../App.jsx';
import { Empty, Money, Status, useLoad } from '../components/ui.jsx';
import { BudgetRow } from './Budgets.jsx';
import { TxItem } from './Transactions.jsx';
import { monthLabel } from '../lib/format.js';

export default function Dashboard() {
  const { user } = useAuth();
  const state = useLoad(() => dashboard(), []);
  return (
    <Status state={state}>{(d) => (
      <div className="stack">
        <div className="page-head">
          <div><h1>Halo, {user.name}</h1><p className="muted">Ringkasan {monthLabel(d.month)}</p></div>
          {d.wallets.length > 0 && <Link className="btn btn-primary" to="/transaksi?baru=1"><Plus size={18} aria-hidden="true" />Tambah transaksi</Link>}
        </div>
        {d.wallets.length === 0 ? (
          <div className="card"><Empty text="Mulai dengan membuat dompet pertamamu." action={<Link className="btn btn-primary" to="/dompet">Buat dompet</Link>} /></div>
        ) : (
          <>
            <div className="grid grid-4">
              <Stat label="Total saldo" value={<Money value={d.total_balance} />} />
              <Stat label="Pemasukan bulan ini" value={<Money value={d.income} type="pemasukan" />} />
              <Stat label="Pengeluaran bulan ini" value={<Money value={d.expense} type="pengeluaran" />} />
              <Stat label="Selisih" value={<Money value={d.net} type={d.net < 0 ? 'pengeluaran' : 'pemasukan'} />} />
            </div>
            <div className="grid grid-2">
              <section className="card stack">
                <div className="row between"><h2>Dompet</h2><Link to="/dompet" className="small">Kelola</Link></div>
                <ul className="list">{d.wallets.map((w) => (
                  <li key={w.id}><span><span className="title">{w.name}</span> <span className="badge">{w.type}</span></span><Money value={w.balance} /></li>
                ))}</ul>
              </section>
              <section className="card stack">
                <div className="row between"><h2>Budget bulan ini</h2><Link to="/budget" className="small">Atur</Link></div>
                {d.budgets.length ? d.budgets.map((b) => <BudgetRow key={b.id} b={b} />) : <p className="muted">Belum ada budget untuk bulan ini.</p>}
              </section>
            </div>
            <section className="card stack">
              <div className="row between"><h2>Transaksi terbaru</h2><Link to="/transaksi" className="small">Lihat semua</Link></div>
              {d.recent.length ? <ul className="list">{d.recent.map((t) => <TxItem key={t.id} t={t} />)}</ul> : <p className="muted">Belum ada transaksi.</p>}
            </section>
          </>
        )}
      </div>
    )}</Status>
  );
}

function Stat({ label, value }) {
  return <div className="card"><div className="stat-label">{label}</div><div className="stat-value">{value}</div></div>;
}
