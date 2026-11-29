import { createContext, useContext, useEffect, useState } from 'react';
import { BrowserRouter, Navigate, NavLink, Route, Routes } from 'react-router-dom';
import { ArrowLeftRight, BarChart3, LayoutDashboard, LogOut, MoreHorizontal, PiggyBank, Receipt, Repeat, Tags, Wallet } from 'lucide-react';
import { auth } from './api/client.js';
import { Overlays } from './components/ui.jsx';
import AuthPage from './pages/AuthPage.jsx';
import Dashboard from './pages/Dashboard.jsx';
import Transactions from './pages/Transactions.jsx';
import Transfers from './pages/Transfers.jsx';
import Wallets from './pages/Wallets.jsx';
import Categories from './pages/Categories.jsx';
import Budgets from './pages/Budgets.jsx';
import Recurring from './pages/Recurring.jsx';
import Reports from './pages/Reports.jsx';

const AuthCtx = createContext(null);
export const useAuth = () => useContext(AuthCtx);

const NAV = [
  { to: '/', label: 'Dashboard', icon: LayoutDashboard },
  { to: '/transaksi', label: 'Transaksi', icon: Receipt },
  { to: '/laporan', label: 'Laporan', icon: BarChart3 },
  { to: '/budget', label: 'Budget', icon: PiggyBank },
  { to: '/transfer', label: 'Transfer', icon: ArrowLeftRight },
  { to: '/dompet', label: 'Dompet', icon: Wallet },
  { to: '/kategori', label: 'Kategori', icon: Tags },
  { to: '/berulang', label: 'Berulang', icon: Repeat },
];

function Link({ item, onClick }) {
  const Icon = item.icon;
  return <NavLink to={item.to} end className="nav-link" onClick={onClick}><Icon size={20} aria-hidden="true" />{item.label}</NavLink>;
}

function Shell({ children }) {
  const { logout } = useAuth();
  const [more, setMore] = useState(false);
  const brand = <div className="brand"><Wallet size={22} aria-hidden="true" />Dompetku</div>;
  return (
    <div className="shell">
      <nav className="sidebar" aria-label="Navigasi utama">
        {brand}
        {NAV.map((n) => <Link key={n.to} item={n} />)}
        <div className="spacer" />
        <button className="nav-link btn" style={{ border: 0 }} onClick={logout}><LogOut size={20} aria-hidden="true" />Keluar</button>
      </nav>
      <header className="mobile-top">
        {brand}
        <button className="btn icon-btn" aria-label="Keluar" onClick={logout}><LogOut size={20} aria-hidden="true" /></button>
      </header>
      <main className="main">{children}</main>
      {/* Navigasi bawah mobile maksimal 5 item; sisanya di menu Lainnya. */}
      <div className={`more-menu ${more ? 'open' : ''}`}>{NAV.slice(4).map((n) => <Link key={n.to} item={n} onClick={() => setMore(false)} />)}</div>
      <nav className="bottom-nav" aria-label="Navigasi mobile">
        {NAV.slice(0, 4).map((n) => <Link key={n.to} item={n} onClick={() => setMore(false)} />)}
        <button className="nav-link btn" style={{ border: 0 }} aria-expanded={more} onClick={() => setMore(!more)}><MoreHorizontal size={20} aria-hidden="true" />Lainnya</button>
      </nav>
    </div>
  );
}

export default function App() {
  const [user, setUser] = useState(undefined);
  useEffect(() => {
    auth.me().then(setUser);
    const expired = () => setUser(null);
    window.addEventListener('auth-expired', expired);
    return () => window.removeEventListener('auth-expired', expired);
  }, []);
  if (user === undefined) return <p className="muted" style={{ padding: 16 }} role="status">Memuat…</p>;

  const ctx = { user, setUser, logout: () => auth.logout().then(() => setUser(null)) };
  return (
    <AuthCtx.Provider value={ctx}>
      <Overlays />
      <BrowserRouter>
        {!user ? (
          <Routes>
            <Route path="/masuk" element={<AuthPage mode="login" />} />
            <Route path="/daftar" element={<AuthPage mode="register" />} />
            <Route path="*" element={<Navigate to="/masuk" replace />} />
          </Routes>
        ) : (
          <Shell>
            <Routes>
              <Route path="/" element={<Dashboard />} />
              <Route path="/transaksi" element={<Transactions />} />
              <Route path="/transfer" element={<Transfers />} />
              <Route path="/dompet" element={<Wallets />} />
              <Route path="/kategori" element={<Categories />} />
              <Route path="/budget" element={<Budgets />} />
              <Route path="/berulang" element={<Recurring />} />
              <Route path="/laporan" element={<Reports />} />
              <Route path="*" element={<Navigate to="/" replace />} />
            </Routes>
          </Shell>
        )}
      </BrowserRouter>
    </AuthCtx.Provider>
  );
}
