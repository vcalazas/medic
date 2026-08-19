import { useEffect, useState } from 'react'
import { api, formatDateTime } from '../api'

export default function Reminders() {
  const [settings, setSettings] = useState(null)
  const [inbox, setInbox] = useState([])
  const [dispatch, setDispatch] = useState(null)

  async function load() {
    setSettings(await api('/api/reminders/settings'))
    setInbox(await api('/api/reminders'))
  }

  useEffect(() => {
    load()
  }, [])

  async function save(e) {
    e.preventDefault()
    await api('/api/reminders/settings', {
      method: 'PUT',
      body: JSON.stringify(settings),
    })
    load()
  }

  async function runDispatch() {
    setDispatch(await api('/api/reminders/dispatch', { method: 'POST' }))
    load()
  }

  if (!settings) return null

  return (
    <div className="grid cols-2">
      <form className="panel" onSubmit={save}>
        <h2>Lembretes</h2>
        <p className="muted">Escolha e-mail, SMS e notificações push no aplicativo.</p>
        <label className="switch">
          <input
            type="checkbox"
            checked={!!Number(settings.email_enabled)}
            onChange={(e) => setSettings({ ...settings, email_enabled: e.target.checked ? 1 : 0 })}
          />
          E-mail
        </label>
        <label className="switch">
          <input
            type="checkbox"
            checked={!!Number(settings.sms_enabled)}
            onChange={(e) => setSettings({ ...settings, sms_enabled: e.target.checked ? 1 : 0 })}
          />
          SMS
        </label>
        <label className="switch">
          <input
            type="checkbox"
            checked={!!Number(settings.push_enabled)}
            onChange={(e) => setSettings({ ...settings, push_enabled: e.target.checked ? 1 : 0 })}
          />
          Push no aplicativo
        </label>
        <div className="field">
          <label>Antecedência (horas)</label>
          <input
            type="number"
            min="1"
            value={settings.hours_before}
            onChange={(e) => setSettings({ ...settings, hours_before: Number(e.target.value) })}
          />
        </div>
        <button className="btn" type="submit">Salvar preferências</button>
        <p className="muted" style={{ marginTop: 16 }}>
          Em produção, um agendador chama o envio automático. Aqui você pode disparar os lembretes vencidos:
        </p>
        <button className="btn ghost" type="button" onClick={runDispatch}>Enviar lembretes pendentes</button>
        {dispatch && <p className="muted">{dispatch.count} enviados nesta execução.</p>}
      </form>
      <div>
        <h3>Caixa de lembretes</h3>
        {inbox.map((r) => (
          <div key={r.id} className="card" style={{ marginBottom: 10 }}>
            <span className={'badge ' + (r.status === 'sent' ? 'ok' : 'warn')}>{r.channel} · {r.status}</span>
            <p>Consulta em {formatDateTime(r.starts_at)}</p>
            <p className="muted">Agendado para {formatDateTime(r.scheduled_for)}</p>
            {r.payload && <p>{r.payload}</p>}
          </div>
        ))}
      </div>
    </div>
  )
}
