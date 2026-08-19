import { Link } from 'react-router-dom'

export default function Home() {
  return (
    <section className="hero">
      <div>
        <span className="badge">Saúde e consultoria no mesmo lugar</span>
        <h1>Encontre o horário certo e confirme a consulta em poucos cliques.</h1>
        <p>
          Pacientes escolhem profissionais, reservam horários e acompanham o prontuário.
          Prestadores gerenciam a agenda, os clientes e os pagamentos em um só painel.
        </p>
        <div className="row" style={{ marginTop: 20 }}>
          <Link className="btn" to="/profissionais">Ver profissionais</Link>
          <Link className="btn ghost" to="/cadastro">Criar conta</Link>
        </div>
        <div className="grid cols-3" style={{ marginTop: 32 }}>
          <div className="card">
            <strong>1. Escolha</strong>
            <p className="muted">Navegue por perfis de saúde e consultores de negócios.</p>
          </div>
          <div className="card">
            <strong>2. Reserve</strong>
            <p className="muted">Veja horários livres e confirme a consulta na hora.</p>
          </div>
          <div className="card">
            <strong>3. Acompanhe</strong>
            <p className="muted">Prontuário pessoal, pagamentos e lembretes por e-mail, SMS ou push.</p>
          </div>
        </div>
      </div>
      <div className="panel">
        <h3>Contas de demonstração</h3>
        <p className="muted">Senha de todos: <strong>senha123</strong></p>
        <p>Paciente: [email protected]</p>
        <p>Clínica: [email protected]</p>
        <p>Consultoria: [email protected]</p>
      </div>
    </section>
  )
}
