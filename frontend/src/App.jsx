import { Navigate, Route, Routes } from 'react-router-dom'
import { useAuth } from './AuthContext'
import Layout from './Layout'
import Home from './pages/Home'
import Login from './pages/Login'
import Register from './pages/Register'
import Browse from './pages/Browse'
import ProviderDetail from './pages/ProviderDetail'
import Appointments from './pages/Appointments'
import Records from './pages/Records'
import Reminders from './pages/Reminders'
import ProviderAgenda from './pages/ProviderAgenda'
import Clients from './pages/Clients'
import Payments from './pages/Payments'
import Availability from './pages/Availability'

function Guard({ role, children }) {
  const { user, loading } = useAuth()
  if (loading) return <p className="page">Carregando...</p>
  if (!user) return <Navigate to="/entrar" replace />
  if (role && user.role !== role) return <Navigate to="/" replace />
  return children
}

export default function App() {
  return (
    <Routes>
      <Route element={<Layout />}>
        <Route path="/" element={<Home />} />
        <Route path="/entrar" element={<Login />} />
        <Route path="/cadastro" element={<Register />} />
        <Route path="/profissionais" element={<Browse />} />
        <Route path="/profissionais/:id" element={<ProviderDetail />} />
        <Route path="/consultas" element={<Guard role="patient"><Appointments /></Guard>} />
        <Route path="/prontuario" element={<Guard role="patient"><Records /></Guard>} />
        <Route path="/lembretes" element={<Guard><Reminders /></Guard>} />
        <Route path="/painel" element={<Guard role="provider"><ProviderAgenda /></Guard>} />
        <Route path="/clientes" element={<Guard role="provider"><Clients /></Guard>} />
        <Route path="/pagamentos" element={<Guard role="provider"><Payments /></Guard>} />
        <Route path="/disponibilidade" element={<Guard role="provider"><Availability /></Guard>} />
      </Route>
    </Routes>
  )
}
