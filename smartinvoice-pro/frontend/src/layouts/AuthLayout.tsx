import { Outlet, Navigate } from 'react-router-dom';
import { useAuth } from '@/store/auth';

export default function AuthLayout() {
  const token = useAuth((s) => s.accessToken);
  if (token) return <Navigate to="/" replace />;
  return (
    <div className="min-h-screen grid lg:grid-cols-2">
      <div className="hidden lg:flex items-center justify-center bg-gradient-to-br from-brand-700 to-brand-900 text-white p-12">
        <div className="max-w-md">
          <h1 className="text-4xl font-bold mb-4">SmartInvoice Pro</h1>
          <p className="text-brand-100 text-lg">
            Quotations · GST invoices · Payment receipts · CRM — all automated with WhatsApp & email.
          </p>
        </div>
      </div>
      <div className="flex items-center justify-center p-6">
        <div className="w-full max-w-sm">
          <Outlet />
        </div>
      </div>
    </div>
  );
}
