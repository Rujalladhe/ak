import { NavLink, Outlet, useNavigate } from 'react-router-dom';
import {
  LayoutDashboard, Users, Package, FileText, Receipt, CreditCard,
  Settings, Banknote, LogOut, BarChart3, Menu,
} from 'lucide-react';
import { useAuth } from '@/store/auth';
import { useState } from 'react';
import clsx from 'clsx';

const nav = [
  { to: '/',                 icon: LayoutDashboard, label: 'Dashboard' },
  { to: '/clients',          icon: Users,           label: 'Clients' },
  { to: '/products',         icon: Package,         label: 'Products' },
  { to: '/quotations',       icon: FileText,        label: 'Quotations' },
  { to: '/invoices',         icon: Receipt,         label: 'Invoices' },
  { to: '/payments',         icon: CreditCard,      label: 'Payments' },
  { to: '/receipts',         icon: Banknote,        label: 'Receipts' },
  { to: '/reports/gst',      icon: BarChart3,       label: 'GST Report' },
  { to: '/settings/company', icon: Settings,        label: 'Settings' },
];

export default function AppLayout() {
  const { user, logout } = useAuth();
  const nav2 = useNavigate();
  const [open, setOpen] = useState(false);

  return (
    <div className="h-full grid grid-cols-1 lg:grid-cols-[256px_1fr]">
      <aside className={clsx(
        'bg-white dark:bg-slate-900 border-r border-slate-200 dark:border-slate-800 p-4 flex-col',
        open ? 'flex absolute inset-y-0 left-0 w-64 z-30' : 'hidden lg:flex',
      )}>
        <div className="flex items-center gap-2 mb-6 px-2">
          <div className="w-8 h-8 rounded-lg bg-brand-700 grid place-items-center text-white font-bold">S</div>
          <span className="font-semibold">SmartInvoice</span>
        </div>
        <nav className="space-y-1">
          {nav.map(({ to, icon: Icon, label }) => (
            <NavLink key={to} to={to} end
              className={({ isActive }) => clsx(
                'flex items-center gap-3 px-3 py-2 rounded-lg text-sm',
                isActive ? 'bg-brand-50 text-brand-700 dark:bg-slate-800 dark:text-brand-200'
                        : 'hover:bg-slate-100 dark:hover:bg-slate-800',
              )}>
              <Icon size={18} />{label}
            </NavLink>
          ))}
        </nav>
        <button className="btn-ghost mt-auto text-red-600" onClick={() => { logout(); nav2('/login'); }}>
          <LogOut size={18} />Sign out
        </button>
      </aside>

      <div className="flex flex-col min-h-0">
        <header className="border-b border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 px-4 py-3 flex items-center gap-4">
          <button className="lg:hidden" onClick={() => setOpen(!open)}><Menu /></button>
          <div className="font-medium">{user?.name}</div>
          <div className="ml-auto text-sm text-slate-500">{user?.email}</div>
        </header>
        <main className="flex-1 overflow-auto p-4 md:p-6">
          <Outlet />
        </main>
      </div>
    </div>
  );
}
