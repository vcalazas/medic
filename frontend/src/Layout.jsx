import { NavLink, Outlet, useNavigate } from 'react-router-dom'
import { useAuth } from './AuthContext'

export default function Layout() {
  const { user, logout } = useAuth()
  const navigate = useNavigate()
  const isProvider = user?.role === 'provider'

  return (
    <>
      <header className="topbar">
        <NavLink to="/" className="brand">
          <span className="logo" />
          Agenda Saúde
        </NavLink>
        <nav className="nav">
          <NavLink to="/profissionais">Profissionais</NavLink>
          {user && !isProvider && (
            <>
              <NavLink to="/consultas">Minhas consultas</NavLink>
              <NavLink to="/prontuario">Prontuário</NavLink>
              <NavLink to="/lembretes">Lembretes</NavLink>
            </>
          )}
          {isProvider && (
            <>
              <NavLink to="/painel">Agenda</NavLink>
              <NavLink to="/clientes">Clientes</NavLink>
              <NavLink to="/pagamentos">Pagamentos</NavLink>
              <NavLink to="/disponibilidade">Horários</NavLink>
            </>
          )}
          {!user && <NavLink to="/entrar">Entrar</NavLink>}
          {user && (
            <button
              className="link"
              onClick={() => {
                logout()
                navigate('/')
              }}
            >
              Sair ({user.name.split(' ')[0]})
            </button>
          )}
        </nav>
      </header>
      <main className="page">
        <Outlet />
      </main>
    </>
  )
}
