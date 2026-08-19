import { useEffect, useState } from 'react'
import { api } from '../api'

export default function Records() {
  const [list, setList] = useState([])
  const [form, setForm] = useState({
    title: '',
    category: 'exame',
    content: '',
    record_date: new Date().toISOString().slice(0, 10),
  })

  async function load() {
    setList(await api('/api/health-records'))
  }

  useEffect(() => {
    load()
  }, [])

  async function add(e) {
    e.preventDefault()
    await api('/api/health-records', { method: 'POST', body: JSON.stringify(form) })
    setForm({ ...form, title: '', content: '' })
    load()
  }

  async function remove(id) {
    await api('/api/health-records/' + id, { method: 'DELETE' })
    load()
  }

  return (
    <div className="grid cols-2">
      <div>
        <h2>Meu prontuário</h2>
        <p className="muted">Registros pessoais para revisão — só você vê estes dados.</p>
        {list.map((r) => (
          <article key={r.id} className="card" style={{ marginBottom: 12 }}>
            <div className="row space">
              <span className="badge">{r.category}</span>
              <button className="btn ghost" onClick={() => remove(r.id)}>Excluir</button>
            </div>
            <h3>{r.title}</h3>
            <p className="muted">{r.record_date}</p>
            <p>{r.content}</p>
          </article>
        ))}
      </div>
      <form className="panel" onSubmit={add}>
        <h3>Novo registro</h3>
        <div className="field">
          <label>Título</label>
          <input value={form.title} onChange={(e) => setForm({ ...form, title: e.target.value })} required />
        </div>
        <div className="field">
          <label>Categoria</label>
          <select value={form.category} onChange={(e) => setForm({ ...form, category: e.target.value })}>
            <option value="exame">Exame</option>
            <option value="receita">Receita</option>
            <option value="historico">Histórico</option>
            <option value="geral">Geral</option>
          </select>
        </div>
        <div className="field">
          <label>Data</label>
          <input type="date" value={form.record_date} onChange={(e) => setForm({ ...form, record_date: e.target.value })} />
        </div>
        <div className="field">
          <label>Conteúdo</label>
          <textarea value={form.content} onChange={(e) => setForm({ ...form, content: e.target.value })} />
        </div>
        <button className="btn" type="submit">Salvar no prontuário</button>
      </form>
    </div>
  )
}
