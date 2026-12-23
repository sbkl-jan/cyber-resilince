import { useEffect, useState, type FormEvent } from 'react'
import axios from 'axios'
import {
  Bar,
  BarChart,
  CartesianGrid,
  Cell,
  Pie,
  PieChart,
  ResponsiveContainer,
  Tooltip,
  XAxis,
  YAxis,
} from 'recharts'
import './App.css'

type View = 'overview' | 'events' | 'alerts' | 'incidents'

type DashboardData = {
  metrics: {
    total_events: number
    detected_anomalies: number
    open_alerts: number
    open_incidents: number
  }
  event_severity: Record<string, number>
  alert_severity: Record<string, number>
  alert_resolution: Record<string, number>
  recent_events: Array<{
    id: number
    event_id: string
    category: string
    severity: string
    source_identifier: string
    occurred_at: string
  }>
  recent_incidents: Array<{
    id: number
    title: string
    severity: string
    status: string
    created_at: string
  }>
  model_status: { name: string; status: string }
  system_health: Record<string, string>
}

type EventRecord = {
  id: number
  event_id: string
  category: string
  severity: string
  source_identifier: string
  source_ip: string | null
  description: string | null
  occurred_at: string
  processing_status: string
  detection_results?: Array<{ classification: string; anomaly_score: number; detection_source: string }>
}

type AlertRecord = {
  id: number
  title: string
  severity: string
  risk_score: number
  status: string
  assigned_user_id: number | null
  resolved_at: string | null
  resolution_reason: string | null
  created_at: string
}

type IncidentRecord = {
  id: number
  title: string
  description: string | null
  severity: string
  status: string
  remediation_steps: string | null
  resolved_at: string | null
  created_at: string
}

type Paginated<T> = {
  data: T[]
  current_page: number
  last_page: number
  total: number
}

const API_URL = import.meta.env.VITE_API_URL ?? 'http://localhost:8008/api'
const severityColors: Record<string, string> = {
  critical: '#ef4444',
  high: '#f97316',
  medium: '#eab308',
  low: '#22c55e',
  informational: '#64748b',
}

function chartData(values: Record<string, number>) {
  return Object.entries(values).map(([name, value]) => ({ name, value }))
}

function formatDate(value: string | null) {
  return value ? new Date(value).toLocaleString() : '-'
}

function App() {
  const [token, setToken] = useState(() => localStorage.getItem('cyber_token') ?? '')
  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const [view, setView] = useState<View>('overview')
  const [userId, setUserId] = useState<number | null>(null)
  const [data, setData] = useState<DashboardData | null>(null)
  const [events, setEvents] = useState<Paginated<EventRecord> | null>(null)
  const [alerts, setAlerts] = useState<Paginated<AlertRecord> | null>(null)
  const [incidents, setIncidents] = useState<Paginated<IncidentRecord> | null>(null)
  const [error, setError] = useState('')
  const [loading, setLoading] = useState(false)

  const headers = token ? { Authorization: `Bearer ${token}` } : undefined

  const loadDashboard = async (activeToken = token) => {
    setLoading(true)
    setError('')
    try {
      const [dashboard, me] = await Promise.all([
        axios.get<DashboardData>(`${API_URL}/dashboard`, {
          headers: { Authorization: `Bearer ${activeToken}` },
        }),
        axios.get<{ user: { id: number } }>(`${API_URL}/auth/me`, {
          headers: { Authorization: `Bearer ${activeToken}` },
        }),
      ])
      setData(dashboard.data)
      setUserId(me.data.user.id)
    } catch {
      setError('Unable to load dashboard data.')
    } finally {
      setLoading(false)
    }
  }

  const loadEvents = async () => {
    setLoading(true)
    setError('')
    try {
      const response = await axios.get<Paginated<EventRecord>>(`${API_URL}/events`, { headers })
      setEvents(response.data)
    } catch {
      setError('Unable to load security events.')
    } finally {
      setLoading(false)
    }
  }

  const loadAlerts = async () => {
    setLoading(true)
    setError('')
    try {
      const response = await axios.get<Paginated<AlertRecord>>(`${API_URL}/alerts`, { headers })
      setAlerts(response.data)
    } catch {
      setError('Unable to load alerts.')
    } finally {
      setLoading(false)
    }
  }

  const loadIncidents = async () => {
    setLoading(true)
    setError('')
    try {
      const response = await axios.get<Paginated<IncidentRecord>>(`${API_URL}/incidents`, { headers })
      setIncidents(response.data)
    } catch {
      setError('Unable to load incidents.')
    } finally {
      setLoading(false)
    }
  }

  useEffect(() => {
    if (!token) return

    let active = true
    const authHeaders = { Authorization: `Bearer ${token}` }

    const complete = () => {
      if (active) setLoading(false)
    }

    if (view === 'overview') {
      void Promise.all([
        axios.get<DashboardData>(`${API_URL}/dashboard`, { headers: authHeaders }),
        axios.get<{ user: { id: number } }>(`${API_URL}/auth/me`, { headers: authHeaders }),
      ]).then(([dashboard, me]) => {
        if (!active) return
        setData(dashboard.data)
        setUserId(me.data.user.id)
      }).catch(() => {
        if (active) setError('Unable to load dashboard data.')
      }).finally(complete)
    } else if (view === 'events') {
      void axios.get<Paginated<EventRecord>>(`${API_URL}/events`, { headers: authHeaders })
        .then((response) => { if (active) setEvents(response.data) })
        .catch(() => { if (active) setError('Unable to load security events.') })
        .finally(complete)
    } else if (view === 'alerts') {
      void axios.get<Paginated<AlertRecord>>(`${API_URL}/alerts`, { headers: authHeaders })
        .then((response) => { if (active) setAlerts(response.data) })
        .catch(() => { if (active) setError('Unable to load alerts.') })
        .finally(complete)
    } else {
      void axios.get<Paginated<IncidentRecord>>(`${API_URL}/incidents`, { headers: authHeaders })
        .then((response) => { if (active) setIncidents(response.data) })
        .catch(() => { if (active) setError('Unable to load incidents.') })
        .finally(complete)
    }

    return () => {
      active = false
    }
  }, [token, view])

  const login = async (event: FormEvent) => {
    event.preventDefault()
    setLoading(true)
    setError('')
    try {
      const response = await axios.post(`${API_URL}/auth/login`, { email, password })
      localStorage.setItem('cyber_token', response.data.token)
      setToken(response.data.token)
    } catch {
      setError('Invalid credentials or account is inactive.')
    } finally {
      setLoading(false)
    }
  }

  const logout = async () => {
    if (token) {
      await axios.post(`${API_URL}/auth/logout`, {}, { headers }).catch(() => undefined)
    }
    localStorage.removeItem('cyber_token')
    setToken('')
    setData(null)
  }

  const investigateAlert = async (alertId: number) => {
    await axios.post(`${API_URL}/alerts/${alertId}/investigate`, {}, { headers })
    await loadAlerts()
  }

  const assignAlert = async (alertId: number) => {
    if (!userId) return
    await axios.patch(`${API_URL}/alerts/${alertId}/assign`, { assigned_user_id: userId }, { headers })
    await loadAlerts()
  }

  const resolveAlert = async (alertId: number, status: 'resolved' | 'false_positive') => {
    await axios.post(`${API_URL}/alerts/${alertId}/resolve`, {
      status,
      resolution_reason: status === 'resolved'
        ? 'Verified and resolved through analyst investigation.'
        : 'Verified as benign and resolved as a false positive.',
    }, { headers })
    await loadAlerts()
  }

  const createIncident = async () => {
    await axios.post(`${API_URL}/incidents`, {
      title: 'Analyst-created investigation',
      description: 'Investigation created from the SOC console.',
      severity: 'medium',
    }, { headers })
    await loadIncidents()
  }

  const transitionIncident = async (incidentId: number, status: string) => {
    await axios.post(`${API_URL}/incidents/${incidentId}/transition`, {
      status,
      resolution_reason: status === 'resolved' || status === 'closed_as_false_positive'
        ? 'Closure reason documented by the analyst console.'
        : undefined,
      remediation_steps: status === 'contained'
        ? 'Containment actions recorded in the analyst console.'
        : undefined,
    }, { headers })
    await loadIncidents()
  }

  const addIncidentNote = async (incidentId: number) => {
    await axios.post(`${API_URL}/incidents/${incidentId}/notes`, {
      note: 'Investigation reviewed from the analyst console.',
    }, { headers })
  }

  if (!token) {
    return (
      <main className="login-shell">
        <form className="login-card" onSubmit={login}>
          <div className="brand-mark">CR</div>
          <p className="eyebrow">AI-DRIVEN CYBER RESILIENCE</p>
          <h1>Security Operations</h1>
          <p className="login-copy">Sign in to access the analyst console.</p>
          <label>Email<input type="email" value={email} onChange={(event) => setEmail(event.target.value)} required /></label>
          <label>Password<input type="password" value={password} onChange={(event) => setPassword(event.target.value)} required /></label>
          {error && <p className="error">{error}</p>}
          <button type="submit" disabled={loading}>{loading ? 'Signing in...' : 'Sign in'}</button>
        </form>
      </main>
    )
  }

  const severityData = data ? chartData(data.event_severity) : []
  const alertData = data ? chartData(data.alert_severity) : []
  const resolutionData = data ? chartData(data.alert_resolution) : []

  return (
    <main className="dashboard">
      <aside className="sidebar">
        <div className="brand"><span className="brand-mark">CR</span><span>Resilience</span></div>
        <nav>
          <button className={view === 'overview' ? 'nav-active' : ''} onClick={() => setView('overview')}>Overview</button>
          <button className={view === 'events' ? 'nav-active' : ''} onClick={() => setView('events')}>Events</button>
          <button className={view === 'alerts' ? 'nav-active' : ''} onClick={() => setView('alerts')}>Alerts</button>
          <button className={view === 'incidents' ? 'nav-active' : ''} onClick={() => setView('incidents')}>Incidents</button>
        </nav>
        <button className="logout" onClick={() => void logout()}>Sign out</button>
      </aside>

      <section className="content">
        {error && <p className="error-banner">{error}</p>}

        {view === 'overview' && data && (
          <>
            <header className="topbar">
              <div><p className="eyebrow">SOC OVERVIEW</p><h1>Security Dashboard</h1></div>
              <button className="refresh" onClick={() => void loadDashboard()} disabled={loading}>Refresh</button>
            </header>
            <section className="metric-grid">
              <article><p>Total events</p><strong>{data.metrics.total_events}</strong><span>Stored telemetry</span></article>
              <article><p>Detected anomalies</p><strong>{data.metrics.detected_anomalies}</strong><span>Rule + ML findings</span></article>
              <article><p>Open alerts</p><strong>{data.metrics.open_alerts}</strong><span>Require attention</span></article>
              <article><p>Open incidents</p><strong>{data.metrics.open_incidents}</strong><span>Active investigations</span></article>
            </section>
            <section className="chart-grid">
              <article className="panel">
                <div className="panel-heading"><h2>Event severity</h2><span>Distribution</span></div>
                <div className="chart"><ResponsiveContainer width="100%" height="100%"><BarChart data={severityData}><CartesianGrid strokeDasharray="3 3" /><XAxis dataKey="name" /><YAxis allowDecimals={false} /><Tooltip /><Bar dataKey="value" radius={[6, 6, 0, 0]}>{severityData.map((entry) => <Cell key={entry.name} fill={severityColors[entry.name] ?? '#64748b'} />)}</Bar></BarChart></ResponsiveContainer></div>
              </article>
              <article className="panel">
                <div className="panel-heading"><h2>Alert status</h2><span>Resolution</span></div>
                <div className="chart"><ResponsiveContainer width="100%" height="100%"><PieChart><Pie data={resolutionData} dataKey="value" nameKey="name" innerRadius={58} outerRadius={82}>{resolutionData.map((entry, index) => <Cell key={entry.name} fill={['#22c55e', '#f97316', '#ef4444', '#64748b'][index % 4]} />)}</Pie><Tooltip /></PieChart></ResponsiveContainer></div>
              </article>
              <article className="panel">
                <div className="panel-heading"><h2>Alerts by severity</h2><span>Current</span></div>
                <div className="chart"><ResponsiveContainer width="100%" height="100%"><BarChart data={alertData} layout="vertical"><CartesianGrid strokeDasharray="3 3" /><XAxis type="number" allowDecimals={false} /><YAxis type="category" dataKey="name" width={75} /><Tooltip /><Bar dataKey="value" fill="#06b6d4" radius={[0, 6, 6, 0]} /></BarChart></ResponsiveContainer></div>
              </article>
            </section>
            <section className="table-grid">
              <article className="panel">
                <div className="panel-heading"><h2>Recent events</h2><span>{data.recent_events.length} latest</span></div>
                <div className="table-wrap"><table><thead><tr><th>Source</th><th>Category</th><th>Severity</th><th>Occurred</th></tr></thead><tbody>{data.recent_events.map((event) => <tr key={event.id}><td>{event.source_identifier}</td><td>{event.category}</td><td><span className={`badge ${event.severity}`}>{event.severity}</span></td><td>{formatDate(event.occurred_at)}</td></tr>)}</tbody></table></div>
              </article>
              <article className="panel">
                <div className="panel-heading"><h2>Recent incidents</h2><span>{data.recent_incidents.length} latest</span></div>
                <div className="incident-list">{data.recent_incidents.map((incident) => <div className="incident-row" key={incident.id}><div><strong>{incident.title}</strong><span>{formatDate(incident.created_at)}</span></div><span className={`badge ${incident.status}`}>{incident.status.replaceAll('_', ' ')}</span></div>)}</div>
              </article>
            </section>
            <section className="status-grid">
              {Object.entries(data.system_health).map(([name, status]) => <article key={name}><span className="status-dot"></span><div><strong>{name.replace('_', ' ')}</strong><p>{status}</p></div></article>)}
              <article><span className="status-dot"></span><div><strong>Model</strong><p>{data.model_status.name} · {data.model_status.status}</p></div></article>
            </section>
          </>
        )}

        {view === 'events' && (
          <section className="work-view">
            <header className="topbar"><div><p className="eyebrow">TELEMETRY</p><h1>Security Events</h1></div><button className="refresh" onClick={() => void loadEvents()} disabled={loading}>Refresh</button></header>
            <article className="panel"><div className="panel-heading"><h2>Event records</h2><span>{events?.total ?? 0} total</span></div><div className="table-wrap"><table><thead><tr><th>Source</th><th>Category</th><th>Severity</th><th>IP</th><th>Status</th><th>Occurred</th></tr></thead><tbody>{events?.data.map((event) => <tr key={event.id}><td>{event.source_identifier}</td><td>{event.category}</td><td><span className={`badge ${event.severity}`}>{event.severity}</span></td><td>{event.source_ip ?? '-'}</td><td>{event.processing_status}</td><td>{formatDate(event.occurred_at)}</td></tr>)}</tbody></table></div></article>
          </section>
        )}

        {view === 'alerts' && (
          <section className="work-view">
            <header className="topbar"><div><p className="eyebrow">DETECTION QUEUE</p><h1>Security Alerts</h1></div><button className="refresh" onClick={() => void loadAlerts()} disabled={loading}>Refresh</button></header>
            <div className="record-grid">
              {alerts?.data.map((alert) => <article className="panel record-card" key={alert.id}><div className="panel-heading"><h2>{alert.title}</h2><span className={`badge ${alert.status}`}>{alert.status}</span></div><div className="record-body"><p><b>Severity:</b> <span className={`badge ${alert.severity}`}>{alert.severity}</span></p><p><b>Risk:</b> {alert.risk_score}/100</p><p><b>Created:</b> {formatDate(alert.created_at)}</p><p><b>Assigned:</b> {alert.assigned_user_id ?? 'Unassigned'}</p>{alert.resolution_reason && <p><b>Resolution:</b> {alert.resolution_reason}</p>}</div><div className="record-actions">{alert.status === 'new' && <button onClick={() => void investigateAlert(alert.id)}>Investigate</button>}<button onClick={() => void assignAlert(alert.id)} disabled={alert.assigned_user_id !== null || alert.status === 'resolved' || alert.status === 'false_positive'}>Assign to me</button>{alert.status !== 'resolved' && alert.status !== 'false_positive' && <><button onClick={() => void resolveAlert(alert.id, 'resolved')}>Resolve</button><button className="danger" onClick={() => void resolveAlert(alert.id, 'false_positive')}>False positive</button></>}</div></article>)}
              {!alerts?.data.length && <article className="panel empty-state">No alerts found.</article>}
            </div>
          </section>
        )}

        {view === 'incidents' && (
          <section className="work-view">
            <header className="topbar"><div><p className="eyebrow">INVESTIGATIONS</p><h1>Security Incidents</h1></div><div className="top-actions"><button className="refresh" onClick={() => void loadIncidents()} disabled={loading}>Refresh</button><button className="primary" onClick={() => void createIncident()}>Create incident</button></div></header>
            <div className="record-grid">
              {incidents?.data.map((incident) => <article className="panel record-card" key={incident.id}><div className="panel-heading"><h2>{incident.title}</h2><span className={`badge ${incident.status}`}>{incident.status.replaceAll('_', ' ')}</span></div><div className="record-body"><p>{incident.description ?? 'No description'}</p><p><b>Severity:</b> <span className={`badge ${incident.severity}`}>{incident.severity}</span></p><p><b>Created:</b> {formatDate(incident.created_at)}</p>{incident.remediation_steps && <p><b>Remediation:</b> {incident.remediation_steps}</p>}</div><div className="record-actions">{incident.status === 'open' && <button onClick={() => void transitionIncident(incident.id, 'investigating')}>Investigate</button>}{incident.status === 'investigating' && <><button onClick={() => void transitionIncident(incident.id, 'contained')}>Contain</button><button onClick={() => void addIncidentNote(incident.id)}>Add note</button></>}{incident.status === 'contained' && <><button onClick={() => void transitionIncident(incident.id, 'resolved')}>Resolve</button><button className="danger" onClick={() => void transitionIncident(incident.id, 'closed_as_false_positive')}>False positive</button></>}</div></article>)}
              {!incidents?.data.length && <article className="panel empty-state">No incidents found.</article>}
            </div>
          </section>
        )}
      </section>
    </main>
  )
}

export default App
