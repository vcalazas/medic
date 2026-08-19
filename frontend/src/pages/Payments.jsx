import { useEffect, useState } from 'react'
import { api, formatDateTime, money } from '../api'

export default function Payments() {
  const [list, setList] = useState([])

  useEffect(() => {
    api('/api/payments').then(setList)
  }, [])

  const paid = list.filter((p) => p.status === 'paid').reduce((s, p) => s + Number(p.amount), 0)
  const pending = list.filter((p) => p.status === 'pending').reduce((s, p) => s + Number(p.amount), 0)

  return (
    <>
      <h2>Pagamentos</h2>
      <div className="grid cols-2" style={{ marginBottom: 20 }}>
        <div className="card">
          <p className="muted">Recebido</p>
          <p className="kpi">{money(paid)}</p>
        </div>
        <div className="card">
          <p className="muted">A receber</p>
          <p className="kpi">{money(pending)}</p>
        </div>
      </div>
      <div className="panel">
        <table className="table">
          <thead>
            <tr>
              <th>Paciente</th>
              <th>Consulta</th>
              <th>Valor</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            {list.map((p) => (
              <tr key={p.id}>
                <td>{p.patient_name}</td>
                <td>{formatDateTime(p.starts_at)}</td>
                <td>{money(p.amount)}</td>
                <td>{p.status}</td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </>
  )
}
