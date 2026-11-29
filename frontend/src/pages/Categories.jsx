import { useState } from 'react';
import { Plus } from 'lucide-react';
import { categories } from '../api/client.js';
import { ErrorAlert, Field, FormModal, removeWith, Status, toast, useLoad } from '../components/ui.jsx';
import { RowActions } from './Transactions.jsx';

export default function Categories() {
  const [editing, setEditing] = useState(null);
  const [error, setError] = useState('');
  const list = useLoad(() => categories.list(), []);
  const blank = { name: '', type: 'pengeluaran' };

  async function save(v) {
    await (editing.id ? categories.update(editing.id, v) : categories.create(v));
    toast('Kategori tersimpan.'); list.reload();
  }

  return (
    <div className="stack">
      <div className="page-head">
        <h1>Kategori</h1>
        <button className="btn btn-primary" onClick={() => setEditing(blank)}><Plus size={18} aria-hidden="true" />Tambah kategori</button>
      </div>
      <ErrorAlert text={error} />
      <Status state={list}>{(rows) => (
        <div className="grid grid-2">{['pengeluaran', 'pemasukan'].map((type) => {
          const items = rows.filter((c) => c.type === type);
          return (
            <section key={type} className="card stack">
              <h2>{type === 'pengeluaran' ? 'Pengeluaran' : 'Pemasukan'}</h2>
              {items.length === 0 ? <p className="muted">Belum ada kategori {type}.</p> : (
                <ul className="list">{items.map((c) => (
                  <li key={c.id}>
                    <span className="title">{c.name}</span>
                    <div className="row" style={{ gap: 4, flexWrap: 'nowrap' }}>
                      <RowActions what={`kategori ${c.name}`} onEdit={() => setEditing(c)} onDelete={() => removeWith(`kategori ${c.name}`, () => categories.remove(c.id), { onDone: list.reload, setError })} />
                    </div>
                  </li>
                ))}</ul>
              )}
            </section>
          );
        })}</div>
      )}</Status>
      <FormModal open={!!editing} title={editing?.id ? 'Ubah kategori' : 'Tambah kategori'} initial={editing || blank} onClose={() => setEditing(null)} onSubmit={save}>
        {({ values, set, errors }) => <>
          <Field label="Nama" error={errors.name}>{(a) => <input className="input" maxLength={60} value={values.name} onChange={set('name')} {...a} />}</Field>
          <Field label="Tipe" error={errors.type}>
            {(a) => <select className="input" value={values.type} onChange={set('type')} {...a}><option value="pengeluaran">Pengeluaran</option><option value="pemasukan">Pemasukan</option></select>}
          </Field>
        </>}
      </FormModal>
    </div>
  );
}
