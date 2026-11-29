import { useState } from 'react';
import { Bar, BarChart, CartesianGrid, Legend, ResponsiveContainer, Tooltip, XAxis, YAxis } from 'recharts';
import { report } from '../api/client.js';
import { Empty, Money, MonthInput, Status, useLoad } from '../components/ui.jsx';
import { monthKey, monthLabel, rupiah } from '../lib/format.js';

const css = (name) => `var(--${name})`;
const short = (n) => new Intl.NumberFormat('id-ID', { notation: 'compact' }).format(n);
const tooltipStyle = { contentStyle: { background: css('card'), border: `1px solid ${css('border')}`, borderRadius: 8, color: css('text') }, formatter: (v) => rupiah(v) };

export default function Reports() {
  const [month, setMonth] = useState(monthKey(new Date()));
  const state = useLoad(() => report(month), [month]);
  return (
    <div className="stack">
      <div className="page-head"><h1>Laporan</h1><MonthInput value={month} onChange={setMonth} /></div>
      <Status state={state}>{(r) => (
        <>
          <div className="grid grid-4">
            <Stat label="Pemasukan" value={<Money value={r.income} type="pemasukan" />} />
            <Stat label="Pengeluaran" value={<Money value={r.expense} type="pengeluaran" />} />
            <Stat label="Selisih" value={<Money value={r.net} type={r.net < 0 ? 'pengeluaran' : 'pemasukan'} />} />
          </div>
          {r.income === 0 && r.expense === 0 ? <div className="card"><Empty text={`Belum ada data untuk ${monthLabel(month)}.`} /></div> : (
            <div className="grid grid-2">
              <section className="card stack">
                <h2>Pengeluaran per kategori</h2>
                {r.by_category.length === 0 ? <p className="muted">Tidak ada pengeluaran bulan ini.</p> : <>
                  <div style={{ height: Math.max(160, r.by_category.length * 44) }} aria-hidden="true">
                    <ResponsiveContainer>
                      <BarChart data={r.by_category} layout="vertical" margin={{ left: 8, right: 16 }}>
                        <XAxis type="number" tickFormatter={short} stroke={css('muted')} fontSize={12} />
                        <YAxis type="category" dataKey="category" width={96} stroke={css('muted')} fontSize={12} />
                        <Tooltip {...tooltipStyle} cursor={{ fill: css('soft') }} />
                        <Bar isAnimationActive={false} dataKey="amount" name="Pengeluaran" fill={css('primary')} radius={[0, 4, 4, 0]} />
                      </BarChart>
                    </ResponsiveContainer>
                  </div>
                  {/* Alternatif teks untuk grafik (DESIGN.md §5.9). */}
                  <table>
                    <thead><tr><th>Kategori</th><th className="right">Nominal</th><th className="right">%</th></tr></thead>
                    <tbody>{r.by_category.map((c) => (
                      <tr key={c.category}><td>{c.category}</td><td className="right num">{rupiah(c.amount)}</td><td className="right num">{Math.round((c.amount / r.expense) * 100)}%</td></tr>
                    ))}</tbody>
                  </table>
                </>}
              </section>
              <section className="card stack">
                <h2>Tren 6 bulan</h2>
                <div style={{ height: 280 }} role="img" aria-label={`Tren pemasukan dan pengeluaran 6 bulan sampai ${monthLabel(month)}`}>
                  <ResponsiveContainer>
                    <BarChart data={r.trend.map((t) => ({ ...t, label: monthLabel(t.month).slice(0, 3) }))} margin={{ right: 8 }}>
                      <CartesianGrid vertical={false} stroke={css('border')} />
                      <XAxis dataKey="label" stroke={css('muted')} fontSize={12} />
                      <YAxis tickFormatter={short} stroke={css('muted')} fontSize={12} width={48} />
                      <Tooltip {...tooltipStyle} cursor={{ fill: css('soft') }} />
                      <Legend />
                      <Bar isAnimationActive={false} dataKey="income" name="Pemasukan" fill={css('income')} radius={[4, 4, 0, 0]} />
                      <Bar isAnimationActive={false} dataKey="expense" name="Pengeluaran" fill={css('expense')} radius={[4, 4, 0, 0]} />
                    </BarChart>
                  </ResponsiveContainer>
                </div>
              </section>
            </div>
          )}
        </>
      )}</Status>
    </div>
  );
}

function Stat({ label, value }) {
  return <div className="card"><div className="stat-label">{label}</div><div className="stat-value">{value}</div></div>;
}
