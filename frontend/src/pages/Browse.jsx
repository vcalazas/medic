import { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import { api, money } from '../api'

export default function Browse() {
  const [kind, setKind] = useState('')
  const [q, setQ] = useState('')
  const [list, setList] = useState([])

  useEffect(() => {
    const params = new URLSearchParams()
    if (kind) params.set('kind', kind)
    if (q) params.set('q', q)
    api('/api/providers?' + params.toString()).then(setList)
  }, [kind, q])

  return (
    <>
      <div className="row space">
        <div>
          <h2>Profissionais</h2>
          <p className="muted">Saúde e consultores de negócios disponíveis para agendar.</p>
        </div>
      </div>
      <div className="row" style={{ margin: '16px 0 20px' }}>
        <input placeholder="Buscar por nome, especialidade ou cidade" value={q} onChange={(e) => setQ(e.target.value)} style={{ maxWidth: 360 }} />
        <select value={kind} onChange={(e) => setKind(e.target.value)} style={{ maxWidth: 220 }}>
          <option value="">Todas as áreas</option>
          <option value="health">Saúde</option>
          <option value="business">Negócios</option>
        </select>
      </div>
      <div className="cards">
        {list.map((p) => (
          <Link key={p.id} to={'/profissionais/' + p.id} className="card">
            <div className="row">
              <div className="avatar" style={{ background: p.accent }}>{p.name.slice(0, 1)}</div>
              <span className="badge">{p.kind === 'health' ? 'Saúde' : 'Negócios'}</span>
            </div>
            <h3>{p.name}</h3>
            <p className="muted">{p.specialty} · {p.city}</p>
            <p>{money(p.hourly_rate)} · {p.duration_minutes} min</p>
          </Link>
        ))}
      </div>
    </>
  )
}
