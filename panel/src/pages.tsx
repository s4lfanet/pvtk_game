import { useCallback, useEffect, useMemo, useState, type FormEvent } from 'react'
import { api, type Option, type Page, type Row } from './api'
import { Field, Picker, Tile, useStore } from './ui'
import { entries, goodsName, goodsPic, GRADES, JOBS, nf, optionPic } from './world'

/** Buruan dan hadiah quest, atau isi dungeon, sebagai deretan gambar kecil. */
function Extras({ page, row }: { page: Page; row: Row }) {
  const { world } = useStore()
  if (page.jenis === 'quest') {
    const prizes = [row[9], ...row[12]].filter(Boolean)
    return (
      <span className="extras">
        {row[8].map((h: any[]) => <span key={h[0]} title={`Buru ${h[1]} x${h[2]}`}><Tile size={34} pic={optionPic(world, 'monster', h[0])} count={h[2]} /></span>)}
        {row[8].length > 0 && <span className="arrow" aria-label="hadiah">→</span>}
        {prizes.map((g: number) => <span key={g} title={goodsName(world, g)}><Tile size={34} pic={goodsPic(world, g)} /></span>)}
        <span className="dim">{[+row[6] && `${nf(row[6])} EXP`, +row[7] && `${nf(row[7])} silver`].filter(Boolean).join(', ')}</span>
      </span>)
  }
  const groups: number[] | null = page.jenis === 'spawn' ? row.map(s => s[0]) : page.jenis === 'dungeon' ? row[6].map((s: any[]) => s[0]) : null
  if (groups) return <span className="extras">{[...new Set(groups)].slice(0, 9).map(g => <Tile key={g} size={34} pic={optionPic(world, 'group', g)} />)}</span>
  if (page.jenis === 'monster' && row[8]) return <span className="extras"><span className="dim">Jatuhan {row[9]}%</span><Tile size={34} pic={optionPic(world, 'barang', row[8])} /></span>
  if (page.jenis === 'pet') return <span className="extras">{row[16].map((s: number) => <span key={s} title={world.data.petskill.get(s)?.[0]}><Tile size={34} pic={optionPic(world, 'petskill', s)} /></span>)}</span>
  return null
}

const stored = (k: string) => { try { return sessionStorage.getItem(k) ?? '' } catch { return '' } }

/** Daftar data: kategori sebagai tombol, lalu saring kelas, urutan, dan tampilan kisi. */
export function List({ page }: { page: Page }) {
  const { world, images } = useStore()
  const kind = page.jenis
  const all = useMemo(() => entries(world, kind), [world, kind])
  const key = `saring-${kind}`
  const [f, setF] = useState(() => { const d = { q: '', tag: '', job: '', sort: 'id', view: 'daftar' }; try { return { ...d, ...JSON.parse(stored(key) || '{}') } } catch { return d } })
  const [limit, setLimit] = useState(60)
  const set = (v: Partial<typeof f>) => { setF({ ...f, ...v }); setLimit(60) }
  useEffect(() => { try { sessionStorage.setItem(key, JSON.stringify(f)) } catch { /* mode privat */ } }, [f, key])
  const tags = useMemo(() => {
    const n = new Map<string, number>()
    all.forEach(e => e.tag && n.set(e.tag, (n.get(e.tag) ?? 0) + 1))
    // yang paling sering dicari ditaruh di atas
    const first = (t: string) => ['Senjata', 'Tunggangan'].includes(t) ? 0 : 1
    return [...n].sort((a, b) => first(a[0]) - first(b[0]))
  }, [all])
  const jobs = useMemo(() => [...new Set(all.map(e => e.job))].filter(Boolean) as string[], [all])
  const tag = tags.some(t => t[0] === f.tag) ? f.tag : '', job = jobs.includes(f.job) ? f.job : ''
  const leveled = all.some(e => e.level > 0)
  const found = useMemo(() => {
    const q = f.q.trim().toLowerCase()
    const list = all.filter(e => (!tag || e.tag === tag) && (!job || e.job === job) && e.text.includes(q))
    if (f.sort === 'nama') list.sort((a, b) => a.name.localeCompare(b.name))
    if (f.sort === 'level') list.sort((a, b) => a.level - b.level || a.id - b.id)
    if (f.sort === 'baru') list.sort((a, b) => +world.diubah[kind].has(b.id) - +world.diubah[kind].has(a.id) || b.id - a.id)
    return list
  }, [all, f.q, f.sort, tag, job, world, kind])
  const grid = f.view === 'kisi', rail = tags.length > 1
  const pic = found[0]?.pic ?? all[0]?.pic
  return (
    <>
      <div className="banner">
        <div><h1>{page.judul}</h1><p>{found.length === all.length ? `${all.length} data` : `${found.length} dari ${all.length} data`}</p></div>
        {pic && <Tile pic={pic} size={52} />}
        {page.tambah && <a className="button" href={`#/${kind}/baru`}>Tambah</a>}
      </div>
      <p className="dim small">{page.tentang}</p>
      {!Object.keys(images).length && <p className="notice">Gambar dari APK belum dipasang. <a href="#/setelan">Pasang di Pengaturan</a></p>}
      <div className="tools">
        <input type="search" placeholder="Cari nama atau nomor" aria-label={`Cari ${page.judul}`} value={f.q} onChange={e => set({ q: e.target.value })} />
        {jobs.length > 1 && <select aria-label="Kelas" value={job} onChange={e => set({ job: e.target.value })}><option value="">Semua kelas</option>{jobs.map(j => <option key={j}>{j}</option>)}</select>}
        <select aria-label="Urutkan" value={f.sort} onChange={e => set({ sort: e.target.value })}>
          <option value="id">Urut nomor</option><option value="nama">Urut nama</option>{leveled && <option value="level">Urut level</option>}<option value="baru">Yang diubah dulu</option></select>
        <button className="second" aria-pressed={grid} onClick={() => set({ view: grid ? 'daftar' : 'kisi' })}>{grid ? 'Daftar' : 'Kisi'}</button>
      </div>
      <div className={rail ? 'board railed' : 'board'}>
        {rail && <div className="rail" role="group" aria-label="Kategori">
          <button aria-pressed={!tag} onClick={() => set({ tag: '' })}>Semua <i>{all.length}</i></button>
          {tags.map(([t, n]) => <button key={t} aria-pressed={t === tag} onClick={() => set({ tag: t })}>{t} <i>{n}</i></button>)}</div>}
        <div className="results">
          <ul className={grid ? 'list cells' : 'list'}>
            {found.slice(0, limit).map(e => (
              <li key={e.id}><a href={`#/${kind}/${e.id}`} className={e.grade !== undefined ? `q${e.grade}` : undefined}>
                <Tile pic={e.pic} size={grid ? 56 : 48} />
                <span className="what">
                  <strong>{e.name}</strong>
                  <span className="meta">{e.level > 0 && <span className="lv">Lv {e.level}</span>}{e.grade !== undefined && !grid && <span className="grade">{GRADES[e.grade]}</span>}
                    <span>#{e.id}</span>{world.diubah[kind].has(e.id) && <em>diubah</em>}</span>
                  {!grid && <><span className="dim">{[e.job, e.note].filter(Boolean).join(', ')}</span>
                    {e.stats.length > 0 && <span className="stats">{e.stats.map(([k, v]) => <span key={k}><small>{k}</small> <b>{v}</b></span>)}</span>}
                    <Extras page={page} row={world.data[kind].get(e.id)!} /></>}
                </span>
                {!grid && <span className="go" aria-hidden>Ubah</span>}</a></li>))}
          </ul>
          {!found.length && <p>Tidak ada yang cocok. Ubah kata pencarian atau pilih “Semua”.</p>}
          {found.length > limit && <button className="second" onClick={() => setLimit(limit + 100)}>Tampilkan lagi ({found.length - limit})</button>}
        </div>
      </div>
    </>
  )
}

/** Ganti password panel; perangkat lain otomatis keluar. */
export function Password() {
  const { fail, say } = useStore()
  const empty = { lama: '', baru: '', ulang: '' }
  const [v, setV] = useState(empty), [busy, setBusy] = useState(false)
  const submit = async (e: FormEvent) => {
    e.preventDefault()
    if (v.baru !== v.ulang) return say('Ulangan password baru tidak sama.', false)
    setBusy(true)
    try { say((await api('password', 'POST', { lama: v.lama, baru: v.baru })).pesan); setV(empty) } catch (x) { fail(x) }
    setBusy(false)
  }
  const box = (label: string, k: keyof typeof empty, auto: string, hint?: string) =>
    <Field label={label} hint={hint}><input type="password" autoComplete={auto} required minLength={k === 'lama' ? 1 : 8} maxLength={72} value={v[k]} onChange={e => setV({ ...v, [k]: e.target.value })} /></Field>
  return (
    <><h1>Ganti password</h1><p className="dim">Setelah diganti, perangkat lain yang masih masuk akan dikeluarkan. Kalau lupa, jalankan sudo pvtk-admin-password di VPS.</p>
    <form className="form card" onSubmit={submit}>
      {box('Password lama', 'lama', 'current-password')}{box('Password baru', 'baru', 'new-password', 'Minimal 8 karakter.')}{box('Ulangi password baru', 'ulang', 'new-password')}
      <div className="actions wide"><button disabled={busy}>{busy ? 'Menyimpan...' : 'Ganti password'}</button></div></form></>
  )
}

type PlayerRow = { id: number; name: string; level: number; money: number; job: number; username: string; map: number }
export function Players() {
  const { fail, world } = useStore()
  const [list, setList] = useState<PlayerRow[] | null>(null), [user, setUser] = useState(''), [made, setMade] = useState<{ username: string; password: string } | null>(null)
  useEffect(() => { api<{ pemain: PlayerRow[] }>('pemain').then(r => setList(r.pemain), fail) }, [fail])
  const create = async (e: FormEvent) => { e.preventDefault(); try { setMade(await api('akun', 'POST', { username: user })); setUser('') } catch (x) { fail(x) } }
  return (
    <>
      <h1>Pemain</h1>
      {list && !list.length && <p>Belum ada karakter. Buat akun di bawah, lalu masuk dari game.</p>}
      <ul className="list">{list?.map(p => (
        <li key={p.id}><a href={`#/pemain/${p.id}`}><span className="tile level" style={{ width: 56, height: 56 }}><small>Lv</small><b>{p.level}</b></span>
          <span className="what"><strong>{p.name}</strong><span className="dim">{JOBS[p.job]}, akun {p.username}</span><span className="dim">{nf(+p.money)} silver, di {world.peta.find(m => m.id === p.map)?.nama ?? world.data.dungeon.get(p.map)?.[0] ?? '-'}</span></span></a></li>))}</ul>
      <form className="form card" onSubmit={create}><h2 className="wide">Buat akun atau ganti password</h2>
        <Field label="Username" hint="4 sampai 20 huruf atau angka."><input required minLength={4} maxLength={20} autoCapitalize="none" value={user} onChange={e => setUser(e.target.value)} /></Field>
        <div className="actions wide"><button>Buat password baru</button></div>
        {made && <p className="notice wide">Akun <b>{made.username}</b>, password baru <code>{made.password}</code>. Catat sekarang, tidak ditampilkan lagi.</p>}</form>
    </>
  )
}

type PlayerData = { id: number; name: string; level: number; exp: number; expMax: number; money: number; job: number; peta: string; pilihanPeta: Option[]; barang: [number, number][]; pet: { nama: string; level: number; jenis: number; aktif: boolean }[] }
export function Player({ id }: { id: number }) {
  const { fail, say, world } = useStore()
  const [p, setP] = useState<PlayerData | null>(null), [v, setV] = useState({ level: '', exp: '', money: '', map: '' }), [gift, setGift] = useState<{ item: any; count: string }>({ item: '', count: '1' })
  const load = useCallback(() => api<PlayerData>(`pemain/${id}`).then(d => { setP(d); setV({ level: `${d.level}`, exp: `${d.exp}`, money: `${d.money}`, map: '' }) }, fail), [id, fail])
  useEffect(() => { load() }, [load])
  const options = useMemo(() => [...world.data.item, ...world.data.equip].map(([i, r]) => [i, `${i}. ${r[0]}`] as Option), [world])
  const act = async (what: string, body: unknown) => { try { say((await api(`pemain/${id}/${what}`, 'POST', body)).pesan); await load() } catch (e) { fail(e) } }
  if (!p) return <p className="dim">Memuat...</p>
  const num = (label: string, k: 'level' | 'exp' | 'money', hint?: string) => <Field label={label} hint={hint}><input type="number" inputMode="numeric" min={0} required value={v[k]} onChange={e => setV({ ...v, [k]: e.target.value })} /></Field>
  return (
    <>
      <a className="back" href="#/pemain">Pemain</a><h1>{p.name}</h1><p className="dim">{JOBS[p.job]}, sedang di {p.peta}. Minta pemain keluar dulu sebelum datanya diubah.</p>
      <form className="form card" onSubmit={e => { e.preventDefault(); act('status', v) }}><h2 className="wide">Status</h2>{num('Level', 'level')}{num('EXP', 'exp', `Naik level pada ${nf(p.expMax)}`)}{num('Silver', 'money')}
        <Field label="Pindahkan ke peta"><select value={v.map} onChange={e => setV({ ...v, map: e.target.value })}><option value="">Jangan pindahkan</option>{p.pilihanPeta.map(o => <option key={o[0]} value={o[0]}>{o[1]}</option>)}</select></Field>
        <div className="actions wide"><button>Simpan</button></div></form>
      <form className="form card" onSubmit={e => { e.preventDefault(); act('barang', gift) }}><h2 className="wide">Isi tas</h2>
        <ul className="bag wide">{p.barang.map(([i, n], k) => <li key={k} title={goodsName(world, i)}><Tile pic={goodsPic(world, i)} count={n} size={48} /><small>{goodsName(world, i)}</small></li>)}{!p.barang.length && <li className="dim">Kosong</li>}</ul>
        <div className="field"><span>Beri barang</span><Picker label="Beri barang" options={options} from="barang" value={gift.item} empty="Pilih barang" onChange={item => setGift({ ...gift, item })} /></div>
        <Field label="Jumlah"><input type="number" min={1} max={99} value={gift.count} onChange={e => setGift({ ...gift, count: e.target.value })} /></Field>
        <div className="actions wide"><button disabled={gift.item === ''}>Beri</button></div></form>
      {p.pet.length > 0 && <section className="card"><h2>Pet</h2><ul className="bag">{p.pet.map((x, k) => <li key={k}><Tile size={64} pic={world.data.pet.has(x.jenis) ? optionPic(world, 'pet', world.data.pet.get(x.jenis)![1]) : null} /><small>{x.nama}, Lv {x.level}{x.aktif ? ' (aktif)' : ''}</small></li>)}</ul></section>}
      <section className="card"><h2>Atur ulang poin</h2><p>Semua poin atribut dan skill dikembalikan untuk dibagi lagi. Silver yang dipakai belajar skill tidak kembali.</p>
        <button className="danger" onClick={() => confirm(`Atur ulang semua poin ${p.name}?`) && act('reset', {})}>Atur ulang poin</button></section>
    </>
  )
}

type Online = { id: number; name: string; level: number; peta: string }
export function Gm() {
  const { fail, say, world } = useStore()
  const [online, setOnline] = useState<Online[] | null>(null), [players, setPlayers] = useState<PlayerRow[]>([]), [shout, setShout] = useState('')
  const [gift, setGift] = useState({ tujuan: '', pesan: '', silver: '', item: '' as any, count: '1' })
  const load = useCallback(() => api<{ online: Online[] }>('online').then(r => setOnline(r.online), fail), [fail])
  useEffect(() => { load(); api<{ pemain: PlayerRow[] }>('pemain').then(r => setPlayers(r.pemain), fail); const t = setInterval(load, 10000); return () => clearInterval(t) }, [load, fail])
  const options = useMemo(() => [...world.data.item, ...world.data.equip].map(([i, r]) => [i, `${i}. ${r[0]}`] as Option), [world])
  const announce = async (e: FormEvent) => { e.preventDefault(); try { say((await api('pengumuman', 'POST', { pesan: shout })).pesan); setShout('') } catch (x) { fail(x) } }
  const send = async (e: FormEvent) => {
    e.preventDefault()
    if (gift.tujuan === 'semua' && !confirm(`Kirim ke semua ${players.length} karakter?`)) return
    try { say((await api('hadiah', 'POST', gift)).pesan); setGift({ tujuan: '', pesan: '', silver: '', item: '', count: '1' }) } catch (x) { fail(x) }
  }
  return (
    <>
      <h1>Alat GM</h1>
      <section className="card"><h2>Sedang online{online && ` (${online.length})`}</h2>
        {online && !online.length && <p className="dim">Tidak ada pemain di dalam game.</p>}
        <ul className="list">{online?.map(p => <li key={p.id}><a href={`#/pemain/${p.id}`}><span className="what"><strong>{p.name}</strong><span className="dim">Level {p.level}, di {p.peta}</span></span></a></li>)}</ul></section>
      <form className="form card" onSubmit={announce}><h2 className="wide">Pesan ke semua yang online</h2>
        <Field label="Pesan di chat game" hint="Tulis dalam bahasa Inggris, paling banyak 80 huruf." wide><input required maxLength={80} value={shout} onChange={e => setShout(e.target.value)} /></Field>
        <div className="actions wide"><button>Kirim pesan</button></div></form>
      <form className="form card" onSubmit={send}><h2 className="wide">Surat hadiah</h2>
        <Field label="Penerima"><select required value={gift.tujuan} onChange={e => setGift({ ...gift, tujuan: e.target.value })}><option value="">Pilih penerima</option><option value="semua">Semua karakter</option>{players.map(p => <option key={p.id} value={p.id}>{p.name}</option>)}</select></Field>
        <Field label="Silver"><input type="number" inputMode="numeric" min={0} value={gift.silver} onChange={e => setGift({ ...gift, silver: e.target.value })} /></Field>
        <div className="field"><span>Barang</span><Picker label="Barang" options={options} from="barang" value={gift.item} empty="Tanpa barang" onChange={item => setGift({ ...gift, item })} /></div>
        <Field label="Jumlah"><input type="number" min={1} max={99} value={gift.count} onChange={e => setGift({ ...gift, count: e.target.value })} /></Field>
        <Field label="Isi surat" hint="Bahasa Inggris. Boleh dikosongkan." wide><textarea rows={3} maxLength={300} value={gift.pesan} onChange={e => setGift({ ...gift, pesan: e.target.value })} /></Field>
        <div className="actions wide"><button>Kirim surat</button></div></form>
    </>
  )
}

export function Settings() {
  const { fail, say, refresh, images, world } = useStore()
  const [s, setS] = useState<Record<string, string> | null>(null), [busy, setBusy] = useState(false)
  useEffect(() => { api<Record<string, string>>('setelan').then(setS, fail) }, [fail])
  if (!s) return <p className="dim">Memuat...</p>
  const num = (label: string, k: string, hint?: string) => <Field label={label} hint={hint}><input type="number" inputMode="numeric" required min={0} max={10000} value={s[k]} onChange={e => setS({ ...s, [k]: e.target.value })} /></Field>
  const count = Object.keys(images).length
  const upload = async (file?: File) => {
    if (!file) return
    setBusy(true)
    try { const r = await api('gambar', 'PUT', file); await refresh(); say(r.pesan) } catch (e) { fail(e) }
    setBusy(false)
  }
  return (
    <>
      <h1>Pengaturan</h1>
      <section className="card"><h2>Gambar dari APK</h2><p>{count ? `${count} gambar terpasang. Pilih berkas lagi untuk menggantinya.` : 'Belum dipasang. Pilih berkas gambar-pvtk.json, sekali saja.'}</p>
        <label className="button file">{busy ? 'Mengunggah...' : 'Pilih berkas gambar'}<input type="file" accept=".json,application/json" disabled={busy} onChange={e => { upload(e.target.files?.[0]); e.target.value = '' }} /></label></section>
      <form className="form card" onSubmit={async e => { e.preventDefault(); try { say((await api('setelan', 'PUT', s)).pesan) } catch (x) { fail(x) } }}><h2 className="wide">Permainan</h2>
        {num('EXP dari pertarungan (%)', 'exp', '100 = normal, 200 = dua kali lipat.')}{num(`EXP mulai level ${world.level_atas} (%)`, 'exp_high', 'Untuk pertarungan dan quest, dikalikan dengan EXP pertarungan.')}{num('Silver dari pertarungan (%)', 'silver', 'Tidak mengubah hadiah quest.')}
        <Field label="Pendaftaran akun dari dalam game"><select value={s.register} onChange={e => setS({ ...s, register: e.target.value })}><option value="">Ikuti setelan server</option><option value="0">Ditutup</option><option value="1">Dibuka</option></select></Field>
        <Field label="Pengumuman saat membuka game" wide><textarea rows={4} maxLength={500} value={s.notice} onChange={e => setS({ ...s, notice: e.target.value })} /></Field>
        <div className="actions wide"><button>Simpan</button></div></form>
    </>
  )
}
