import { useEffect, useState } from 'react'
import { api, formatDateTime, money } from '../api'

const labels = {
  confirmed: 'Confirmada',
  cancelled: 'Cancelada',
  completed: 'Concluída',
  pending: 'Pendente',
}

export default function Appointments() {
  const [list, setList] = useState([])
  const [payments, setPayments] = useState([])
  const [card, setCard] = useState('4111111111111111')
  const [error, setError] = useState('')

  async function load() {
    setList(await api('/api/appointments'))
    setPayments(await api('/api/payments'))
  }

  useEffect(() => {
    load()
  }, [])

  async function cancel(id) {
    await api('/api/appointments/' + id, {
      method: 'PATCH',
      body: JSON.stringify({ status: 'cancelled' }),
    })
    load()
  }

  async function pay(appointmentId) {
    setError('')
    try {
      await api('/api/payments/charge', {
        method: 'POST',
        body: JSON.stringify({ appointment_id: appointmentId, card_number: card, method: 'card' }),
      })
      load()
    } catch (err) {
      setError(err.message)
    }
  }

  function paymentFor(id) {
    return payments.find((p) => Number(p.appointment_id) === Number(id))
  }

  return (
    <>
      <h2>Minhas consultas</h2>
      <p className="muted">Cartão de teste: 4111…1111 (use final 0000 para simular falha).</p>
      <div className="field" style={{ maxWidth: 280 }}>
        <label>Número do cartão</label>
        <input value={card} onChange={(e) => setCard(e.target.value)} />
      </div>
      {error && <p className="error">{error}</p>}
      <div className="cards">
        {list.map((a) => {
          const bill = paymentFor(a.id)
          return (
            <div key={a.id} className="card">
              <span className={'badge ' + (a.status === 'cancelled' ? 'bad' : 'ok')}>{labels[a.status]}</span>
              <h3>{a.provider_name}</h3>
              <p className="muted">{a.specialty}</p>
              <p>{formatDateTime(a.starts_at)}</p>
              {bill && (
                <p>
                  {money(bill.amount)} · {bill.status === 'paid' ? 'Pago' : bill.status === 'failed' ? 'Falhou' : 'Aguardando pagamento'}
                </p>
              )}
              <div className="row">
                {a.status !== 'cancelled' && (
                  <button className="btn ghost" onClick={() => cancel(a.id)}>Cancelar</button>
                )}
                {bill && bill.status !== 'paid' && a.status !== 'cancelled' && (
                  <button className="btn" onClick={() => pay(a.id)}>Pagar agora</button>
                )}
              </div>
            </div>
          )
        })}
      </div>
    </>
  )
}
