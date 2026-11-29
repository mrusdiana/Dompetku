import { useState } from 'react';
import { Link } from 'react-router-dom';
import { Wallet } from 'lucide-react';
import { auth } from '../api/client.js';
import { useAuth } from '../App.jsx';
import { Field } from '../components/ui.jsx';

export default function AuthPage({ mode }) {
  const isLogin = mode === 'login';
  const { setUser } = useAuth();
  const [v, setV] = useState({ name: '', email: '', password: '' });
  const [errors, setErrors] = useState({});
  const [message, setMessage] = useState('');
  const [busy, setBusy] = useState(false);
  const set = (k) => (e) => setV({ ...v, [k]: e.target.value });

  async function submit(e) {
    e.preventDefault();
    setBusy(true); setErrors({}); setMessage('');
    try { setUser(await (isLogin ? auth.login(v) : auth.register(v))); } catch (err) { setErrors(err.errors || {}); setMessage(err.message); setBusy(false); }
  }

  return (
    <div className="auth-wrap">
      <form className="card auth-card stack" onSubmit={submit} noValidate>
        <div className="brand" style={{ padding: 0 }}><Wallet size={24} aria-hidden="true" />Dompetku</div>
        <div>
          <h1>{isLogin ? 'Masuk' : 'Buat akun'}</h1>
          <p className="muted">{isLogin ? 'Lanjutkan mencatat keuanganmu.' : 'Catat pemasukan dan pengeluaran di satu tempat.'}</p>
        </div>
        {message && <div className="alert expense" role="alert">{message}</div>}
        {!isLogin && <Field label="Nama" error={errors.name}>{(a) => <input className="input" autoComplete="name" value={v.name} onChange={set('name')} {...a} />}</Field>}
        <Field label="Email" error={errors.email}>{(a) => <input className="input" type="email" autoComplete="email" value={v.email} onChange={set('email')} {...a} />}</Field>
        <Field label="Password" error={errors.password} hint={isLogin ? null : 'Minimal 8 karakter.'}>
          {(a) => <input className="input" type="password" autoComplete={isLogin ? 'current-password' : 'new-password'} value={v.password} onChange={set('password')} {...a} />}
        </Field>
        <button className="btn btn-primary" disabled={busy}>{busy ? 'Memproses…' : isLogin ? 'Masuk' : 'Daftar'}</button>
        <p className="muted small" style={{ margin: 0, textAlign: 'center' }}>
          {isLogin ? <>Belum punya akun? <Link to="/daftar">Daftar</Link></> : <>Sudah punya akun? <Link to="/masuk">Masuk</Link></>}
        </p>
      </form>
    </div>
  );
}
