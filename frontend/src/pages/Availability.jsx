import { useEffect, useState } from 'react'
import { api } from '../api'

const days = ['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb']

export default function Availability() {
  const [items, setItems] = useState([])

  useEffect(() => {
    api('/api/provider/availability').then(setItems)
  }, [])

  function add() {
    setItems((list) => [...list, { weekday: 1, start_time: '09:00', end_time: '12:00' }])
  }

  function update(i, key, value) {
    setItems((list) => list.map((row, idx) => (idx === i ? { ...row, [key]: value } : row)))
  }

  function remove(i) {
    setItems((list) => list.filter((_, idx) => idx !== i))
  }

  async function save(e) {
    e.preventDefault()
    await api('/api/provider/availability', {
      method: 'PUT',
      body: JSON.stringify({ items }),
    })
  }

  return (
    <form className="panel" onSubmit={save}>
      <h2>Horários de atendimento</h2>
      {items.map((row, i) => (
        <div className="row" key={i} style={{ marginBottom: 8 }}>
          <select value={row.weekday} onChange={(e) => update(i, 'weekday', Number(e.target.value))} style={{ maxWidth: 120 }}>
            {days.map((d, idx) => (
              <option key={d} value={idx}>{d}</option>
            ))}
          </select>
          <input type="time" value={row.start_time} onChange={(e) => update(i, 'start_time', e.target.value)} style={{ maxWidth: 140 }} />
          <input type="time" value={row.end_time} onChange={(e) => update(i, 'end_time', e.target.value)} style={{ maxWidth: 140 }} />
          <button className="btn ghost" type="button" onClick={() => remove(i)}>Remover</button>
        </div>
      ))}
      <div className="row">
        <button className="btn ghost" type="button" onClick={add}>Adicionar faixa</button>
        <button className="btn" type="submit">Salvar agenda</button>
      </div>
    </form>
  )
}
