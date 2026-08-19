import { useState } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import { useAuth } from '../AuthContext'

export default function Login() {
  const { login } = useAuth()
  const navigate = useNavigate()
  const [email, setEmail] = useState('[email protected]')
  const [password, setPassword] = useState('senha123')
  const [error, setError] = useState('')

  async function onSubmit(e) {
    e.preventDefault()
    setError('')
    try {
      const user = await login(email, password)
      navigate(user.role === 'provider' ? '/painel' : '/profissionais')
    } catch (err) {
      setError(err.message)
    }
  }

  return (
    <div className="panel" style={{ maxWidth: 440, margin: '40px auto' }}>
      <h2>Entrar</h2>
      <form onSubmit={onSubmit}>
        <div className="field">
          <label>E-mail</label>
          <input value={email} onChange={(e) => setEmail(e.target.value)} />
        </div>
        <div className="field">
          <label>Senha</label>
          <input type="password" value={password} onChange={(e) => setPassword(e.target.value)} />
        </div>
        {error && <p className="error">{error}</p>}
        <button className="btn" type="submit">Acessar</button>
      </form>
      <p className="muted" style={{ marginTop: 16 }}>
        Ainda não tem conta? <Link to="/cadastro">Cadastre-se</Link>
      </p>
    </div>
  )
}
