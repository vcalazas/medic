import { useEffect, useState } from 'react'
import { api, formatDateTime } from '../api'

export default function Clients() {
  const [list, setList] = useState([])
  const [editing, setEditing] = useState(null)

  async function load() {
    setList(await api('/api/clients'))
  }

  useEffect(() => {
    load()
  }, [])

  async function save(e) {
    e.preventDefault()
    await api('/api/clients/' + editing.id, {
      method: 'PATCH',
      body: JSON.stringify({ notes: editing.notes, tags: editing.tags }),
    })
    setEditing(null)
    load()
  }

  return (
    <>
      <h2>Gestão de clientes</h2>
      <p className="muted">Histórico, tags e anotações internas do seu consultório.</p>
      <div className="cards">
        {list.map((c) => (
          <div key={c.id} className="card">
            <h3>{c.name}</h3>
            <p className="muted">{c.email} · {c.phone}</p>
            <p>{c.visits} visitas · última {c.last_visit ? formatDateTime(c.last_visit) : '—'}</p>
            <p>{c.tags && <span className="badge">{c.tags}</span>}</p>
            <p>{c.notes}</p>
            <button className="btn ghost" onClick={() => setEditing({ ...c })}>Editar ficha</button>
          </div>
        ))}
      </div>
      {editing && (
        <form className="panel" style={{ marginTop: 20 }} onSubmit={save}>
          <h3>Ficha de {editing.name}</h3>
          <div className="field">
            <label>Tags</label>
            <input value={editing.tags || ''} onChange={(e) => setEditing({ ...editing, tags: e.target.value })} />
          </div>
          <div className="field">
            <label>Anotações</label>
            <textarea value={editing.notes || ''} onChange={(e) => setEditing({ ...editing, notes: e.target.value })} />
          </div>
          <div className="row">
            <button className="btn" type="submit">Salvar</button>
            <button className="btn ghost" type="button" onClick={() => setEditing(null)}>Fechar</button>
          </div>
        </form>
      )}
    </>
  )
}
