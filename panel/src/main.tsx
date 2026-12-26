import { StrictMode, useCallback, useEffect, useMemo, useState, type FormEvent } from 'react'
import { createRoot } from 'react-dom/client'
import { api, ApiError, loadImages, loadWorld, session, type Images, type Kind, type World } from './api'
import { Editor } from './editor'
import { List, Player, Players, Settings } from './pages'
import { StoreContext, Tile } from './ui'
import type { Picture } from './world'
import './style.css'

const MENU: Record<string, Picture> = {
  pemain: { key: 'npc/16', letter: 'P' }, item: { key: 'barang/17', letter: 'B' }, equip: { key: 'barang/24', letter: 'P' }, monster: { key: 'makhluk/518', letter: 'M' }, group: { key: 'makhluk/509', letter: 'K' },
  spawn: { key: 'peta/1', letter: 'P' }, dungeon: { key: 'makhluk/540', letter: 'D' }, quest: { key: 'barang/26', letter: 'Q' }, skill: { key: 'efek/1382', letter: 'S' }, pet: { key: 'makhluk/527', letter: 'P' },
  petskill: { key: 'efek/1308', letter: 'S' }, npc: { key: 'npc/6', letter: 'N' }, setelan: { key: 'barang/20', letter: 'A' },
}
const route = () => location.hash.replace(/^#\/?/, '').split('/')

function Login({ onDone }: { onDone: () => void }) {
  const [password, setPassword] = useState(''), [error, setError] = useState(''), [busy, setBusy] = useState(false)
  const submit = async (e: FormEvent) => {
    e.preventDefault(); setBusy(true); setError('')
    try { await session(); await api('masuk', 'POST', { password }); await session(); onDone() } catch (x) { setError((x as Error).message); setBusy(false) }
  }
  return (
    <main className="login"><form className="card" onSubmit={submit}><h1>Admin PVTK</h1>
      <label className="field"><span>Password admin</span><input type="password" autoComplete="current-password" required autoFocus value={password} onChange={e => setPassword(e.target.value)} /></label>
      {error && <p role="alert" className="bad">{error}</p>}<button disabled={busy}>{busy ? 'Memeriksa...' : 'Masuk'}</button>
      <small className="dim">Lupa password? Jalankan sudo pvtk-admin-password di VPS.</small></form></main>
  )
}

function App() {
  const [state, setState] = useState<'mulai' | 'masuk' | 'siap'>('mulai')
  const [world, setWorld] = useState<World | null>(null), [images, setImages] = useState<Images>({}), [version, setVersion] = useState(0)
  const [path, setPath] = useState(route), [menu, setMenu] = useState(false), [flash, setFlash] = useState<{ text: string; ok: boolean; n: number } | null>(null)
  const say = useCallback((text: string, ok = true) => setFlash({ text, ok, n: Date.now() }), [])
  const fail = useCallback((e: unknown) => {
    if (e instanceof ApiError && (e.status === 401 || e.status === 419)) { setWorld(null); setState('masuk') } else say((e as Error).message, false)
  }, [say])
  const refresh = useCallback(async () => { const w = await loadWorld(); setWorld(w); setVersion(w.gambar) }, [])
  const start = useCallback(() => { setState('siap'); refresh().catch(fail) }, [refresh, fail])
  useEffect(() => { session().then(ok => ok ? start() : setState('masuk'), e => { setState('masuk'); say(e.message, false) }) }, [start, say])
  useEffect(() => { if (version) loadImages(version).then(setImages, fail) }, [version, fail])
  useEffect(() => { const go = () => { setPath(route()); setMenu(false); scrollTo(0, 0) }; addEventListener('hashchange', go); return () => removeEventListener('hashchange', go) }, [])
  useEffect(() => { if (flash?.ok) { const t = setTimeout(() => setFlash(null), 5000); return () => clearTimeout(t) } }, [flash])
  const store = useMemo(() => world && { world, images, refresh, say, fail }, [world, images, refresh, say, fail])
  if (state === 'mulai') return <p className="wait">Memuat...</p>
  if (state === 'masuk') return <Login onDone={start} />
  const toast = flash && <div key={flash.n} className={flash.ok ? 'toast' : 'toast wrong'} role={flash.ok ? 'status' : 'alert'}>{flash.text}<button className="plain" onClick={() => setFlash(null)}>Tutup</button></div>
  if (!store || !world) return <><p className="wait">Memuat data permainan...</p>{toast}</>
  const [here = '', id] = path, now = here || 'pemain'
  const pages: [string, string][] = [['pemain', 'Pemain'], ...world.halaman.map(p => [p.jenis, p.judul] as [string, string]), ['setelan', 'Pengaturan']]
  const page = world.halaman.find(p => p.jenis === now)
  const row = page && id && id !== 'baru' ? world.data[now as Kind].get(+id) : null
  const logout = async () => { try { await api('keluar', 'POST') } catch { /* sesi memang sudah habis */ } setWorld(null); setState('masuk') }
  let body = <><h1>Halaman tidak ada</h1><p><a href="#/pemain">Kembali ke daftar pemain</a></p></>
  if (now === 'pemain') body = id ? <Player key={id} id={+id} /> : <Players />
  else if (now === 'setelan') body = <Settings onLogout={logout} />
  else if (page && !id) body = <List key={now} page={page} />
  else if (page && (row || (id === 'baru' && page.tambah))) body = <Editor key={`${now}${id}`} page={page} id={row ? +id! : null} row={row ?? null} />
  return (
    <StoreContext.Provider value={store}>
      <header className="top"><b>PVTK</b><span>{pages.find(p => p[0] === now)?.[1]}</span><button className="second" aria-expanded={menu} onClick={() => setMenu(!menu)}>{menu ? 'Tutup' : 'Menu'}</button></header>
      <nav className={menu ? 'open' : ''} aria-label="Menu utama">{pages.map(([k, label]) => <a key={k} href={`#/${k}`} aria-current={k === now ? 'page' : undefined} onClick={() => setMenu(false)}><Tile pic={MENU[k]} size={36} />{label}</a>)}</nav>
      <main className={menu ? 'behind' : ''}>{body}</main>
      {toast}
    </StoreContext.Provider>
  )
}
createRoot(document.getElementById('root')!).render(<StrictMode><App /></StrictMode>)
