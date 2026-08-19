import { useEffect, useState } from 'react'
import { api, formatDateTime, money } from '../api'

export default function ProviderAgenda() {
  const [list, setList] = useState([])

  async function load() {
    setList(await api('/api/appointments'))
  }

  useEffect(() => {
    load()
  }, [])

  const upcoming = list.filter((a) => a.status !== 'cancelled')
  const revenue = list.length

  async function setStatus(id, status) {
    await api('/api/appointments/' + id, {
      method: 'PATCH',
      body: JSON.stringify({ status }),
    })
    load()
  }

  return (
    <>
      <h2>Agenda</h2>
      <div className="grid cols-3" style={{ marginBottom: 20 }}>
        <div className="card">
          <p className="muted">Consultas</p>
          <p className="kpi">{revenue}</p>
        </div>
        <div className="card">
          <p className="muted">Ativas</p>
          <p className="kpi">{upcoming.length}</p>
        </div>
        <div className="card">
          <p className="muted">Canceladas</p>
          <p className="kpi">{list.filter((a) => a.status === 'cancelled').length}</p>
        </div>
      </div>
      <div className="panel">
        <table className="table">
          <thead>
            <tr>
              <th>Quando</th>
              <th>Paciente</th>
              <th>Status</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            {list.map((a) => (
              <tr key={a.id}>
                <td>{formatDateTime(a.starts_at)}</td>
                <td>
                  {a.patient_name}
                  <div className="muted">{a.patient_email}</div>
                </td>
                <td>{a.status}</td>
                <td className="row">
                  {a.status !== 'cancelled' && (
                    <button className="btn ghost" onClick={() => setStatus(a.id, 'cancelled')}>Cancelar</button>
                  )}
                  {a.status === 'confirmed' && (
                    <button className="btn" onClick={() => setStatus(a.id, 'completed')}>Concluir</button>
                  )}
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </>
  )
}
