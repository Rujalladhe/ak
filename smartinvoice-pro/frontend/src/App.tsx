import { Routes, Route, Navigate } from 'react-router-dom';
import { useAuth } from '@/store/auth';
import AppLayout from '@/layouts/AppLayout';
import AuthLayout from '@/layouts/AuthLayout';
import Login from '@/pages/Auth/Login';
import Register from '@/pages/Auth/Register';
import Forgot from '@/pages/Auth/Forgot';
import Dashboard from '@/pages/Dashboard/Dashboard';
import ClientList from '@/pages/Clients/ClientList';
import ProductList from '@/pages/Products/ProductList';
import QuotationList from '@/pages/Quotations/QuotationList';
import QuotationEditor from '@/pages/Quotations/QuotationEditor';
import InvoiceList from '@/pages/Invoices/InvoiceList';
import InvoiceEditor from '@/pages/Invoices/InvoiceEditor';
import PaymentList from '@/pages/Payments/PaymentList';
import ReceiptList from '@/pages/Receipts/ReceiptList';
import GstReport from '@/pages/Reports/GstReport';
import Company from '@/pages/Settings/Company';
import PortalQuotation from '@/pages/Portal/PortalQuotation';

function Private({ children }: { children: JSX.Element }) {
  const token = useAuth((s) => s.accessToken);
  return token ? children : <Navigate to="/login" replace />;
}

export default function App() {
  return (
    <Routes>
      <Route element={<AuthLayout />}>
        <Route path="/login" element={<Login />} />
        <Route path="/register" element={<Register />} />
        <Route path="/forgot" element={<Forgot />} />
      </Route>

      <Route path="/portal/q/:token" element={<PortalQuotation />} />

      <Route element={<Private><AppLayout /></Private>}>
        <Route path="/" element={<Dashboard />} />
        <Route path="/clients" element={<ClientList />} />
        <Route path="/products" element={<ProductList />} />
        <Route path="/quotations" element={<QuotationList />} />
        <Route path="/quotations/new" element={<QuotationEditor />} />
        <Route path="/quotations/:id" element={<QuotationEditor />} />
        <Route path="/invoices" element={<InvoiceList />} />
        <Route path="/invoices/new" element={<InvoiceEditor />} />
        <Route path="/invoices/:id" element={<InvoiceEditor />} />
        <Route path="/payments" element={<PaymentList />} />
        <Route path="/receipts" element={<ReceiptList />} />
        <Route path="/reports/gst" element={<GstReport />} />
        <Route path="/settings/company" element={<Company />} />
      </Route>

      <Route path="*" element={<Navigate to="/" />} />
    </Routes>
  );
}
