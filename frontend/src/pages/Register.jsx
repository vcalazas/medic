import { useState } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import { useAuth } from '../AuthContext'

export default function Register() {
  const { register } = useAuth()
  const navigate = useNavigate()
  const [form, setForm] = useState({
    name: '',
    email: '',
    password: '',
    phone: '',
    role: 'patient',
    kind: 'health',
    specialty: '',
    city: '',
  })
  const [error, setError] = useState('')

  function set(key, value) {
    setForm((f) => ({ ...f, [key]: value }))
  }

  async function onSubmit(e) {
    e.preventDefault()
    setError('')
    try {
      const user = await register(form)
      navigate(user.role === 'provider' ? '/painel' : '/profissionais')
    } catch (err) {
      setError(err.message)
    }
  }

  return (
    <div className="panel" style={{ maxWidth: 520, margin: '24px auto' }}>
      <h2>Criar conta</h2>
      <form onSubmit={onSubmit}>
        <div className="field">
          <label>Nome</label>
          <input value={form.name} onChange={(e) => set('name', e.target.value)} required />
        </div>
        <div className="field">
          <label>E-mail</label>
          <input type="email" value={form.email} onChange={(e) => set('email', e.target.value)} required />
        </div>
        <div className="field">
          <label>Telefone</label>
          <input value={form.phone} onChange={(e) => set('phone', e.target.value)} />
        </div>
        <div className="field">
          <label>Senha</label>
          <input type="password" value={form.password} onChange={(e) => set('password', e.target.value)} required />
        </div>
        <div className="field">
          <label>Quero usar como</label>
          <select value={form.role} onChange={(e) => set('role', e.target.value)}>
            <option value="patient">Paciente</option>
            <option value="provider">Prestador de serviço</option>
          </select>
        </div>
        {form.role === 'provider' && (
          <>
            <div className="field">
              <label>Área</label>
              <select value={form.kind} onChange={(e) => set('kind', e.target.value)}>
                <option value="health">Saúde</option>
                <option value="business">Consultoria de negócios</option>
              </select>
            </div>
            <div className="field">
              <label>Especialidade</label>
              <input value={form.specialty} onChange={(e) => set('specialty', e.target.value)} />
            </div>
            <div className="field">
              <label>Cidade</label>
              <input value={form.city} onChange={(e) => set('city', e.target.value)} />
            </div>
          </>
        )}
        {error && <p className="error">{error}</p>}
        <button className="btn" type="submit">Cadastrar</button>
      </form>
      <p className="muted">Já tem conta? <Link to="/entrar">Entrar</Link></p>
    </div>
  )
}
