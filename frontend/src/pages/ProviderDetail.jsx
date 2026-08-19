import { useEffect, useState } from 'react'
import { useNavigate, useParams } from 'react-router-dom'
import { api, formatDateTime, money } from '../api'
import { useAuth } from '../AuthContext'

function todayPlus(days) {
  const d = new Date()
  d.setDate(d.getDate() + days)
  return d.toISOString().slice(0, 10)
}

export default function ProviderDetail() {
  const { id } = useParams()
  const { user } = useAuth()
  const navigate = useNavigate()
  const [provider, setProvider] = useState(null)
  const [date, setDate] = useState(todayPlus(0))
  const [slots, setSlots] = useState([])
  const [chosen, setChosen] = useState(null)
  const [notes, setNotes] = useState('')
  const [msg, setMsg] = useState('')
  const [error, setError] = useState('')

  useEffect(() => {
    api('/api/providers/' + id).then(setProvider)
  }, [id])

  useEffect(() => {
    api(`/api/providers/${id}/slots?date=${date}`).then((data) => {
      setSlots(data)
      setChosen(null)
    })
  }, [id, date])

  async function book() {
    setError('')
    setMsg('')
    if (!user) {
      navigate('/entrar')
      return
    }
    try {
      await api('/api/appointments', {
        method: 'POST',
        body: JSON.stringify({ provider_id: Number(id), starts_at: chosen, notes }),
      })
      setMsg('Consulta confirmada. Você pode pagar em Minhas consultas.')
    } catch (err) {
      setError(err.message)
    }
  }

  if (!provider) return <p>Carregando...</p>

  return (
    <div className="grid cols-2">
      <div className="panel">
        <span className="badge">{provider.kind === 'health' ? 'Saúde' : 'Consultoria'}</span>
        <h2>{provider.name}</h2>
        <p className="muted">{provider.specialty} · {provider.city}</p>
        <p>{provider.bio}</p>
        <p><strong>{money(provider.hourly_rate)}</strong> por sessão de {provider.duration_minutes} minutos</p>
      </div>
      <div className="panel">
        <h3>Escolher horário</h3>
        <div className="field">
          <label>Data</label>
          <input type="date" value={date} onChange={(e) => setDate(e.target.value)} />
        </div>
        <div className="slots">
          {slots.length === 0 && <p className="muted">Nenhum horário livre nesta data.</p>}
          {slots.map((s) => (
            <button
              key={s.starts_at}
              type="button"
              className={'slot' + (chosen === s.starts_at ? ' on' : '')}
              onClick={() => setChosen(s.starts_at)}
            >
              {s.starts_at.slice(11, 16)}
            </button>
          ))}
        </div>
        <div className="field" style={{ marginTop: 16 }}>
          <label>Observação</label>
          <textarea value={notes} onChange={(e) => setNotes(e.target.value)} />
        </div>
        {chosen && <p className="muted">Selecionado: {formatDateTime(chosen)}</p>}
        {error && <p className="error">{error}</p>}
        {msg && <p className="muted">{msg}</p>}
        <button className="btn" disabled={!chosen} onClick={book}>Confirmar consulta</button>
      </div>
    </div>
  )
}
