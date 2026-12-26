import { useCallback, useEffect, useMemo, useState, type FormEvent } from 'react'
import { api, type Option, type Page, type Row } from './api'
import { Field, Picker, Tile, useStore } from './ui'
import { entries, goodsName, goodsPic, JOBS, nf, optionPic, type Entry } from './world'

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

export function List({ page }: { page: Page }) {
  const { world, images } = useStore()
  const kind = page.jenis
  const all = useMemo(() => entries(world, kind), [world, kind])
  const key = `saring-${kind}`
  const [q, setQ] = useState(() => sessionStorage.getItem(key) ?? ''), [tag, setTag] = useState(() => sessionStorage.getItem(key + '-t') ?? ''), [limit, setLimit] = useState(60)
  useEffect(() => { sessionStorage.setItem(key, q); sessionStorage.setItem(key + '-t', tag); setLimit(60) }, [q, tag, key])
  const tags = useMemo(() => [...new Set(all.map(e => e.tag))].filter(Boolean), [all])
  const found = all.filter((e: Entry) => (!tag || !tags.includes(tag) || e.tag === tag) && e.text.includes(q.trim().toLowerCase()))
  return (
    <>
      <div className="head"><h1>{page.judul}</h1>{page.tambah && <a className="button" href={`#/${kind}/baru`}>Tambah</a>}</div>
      <p className="dim">{page.tentang}</p>
      {!Object.keys(images).length && <p className="notice">Gambar dari APK belum dipasang. <a href="#/setelan">Pasang di Pengaturan</a></p>}
      {all.length > 8 && <div className="filters"><input type="search" placeholder="Cari nama atau nomor" aria-label={`Cari ${page.judul}`} value={q} onChange={e => setQ(e.target.value)} />
        {tags.length > 1 && <select aria-label="Saring" value={tags.includes(tag) ? tag : ''} onChange={e => setTag(e.target.value)}><option value="">Semua</option>{tags.map(t => <option key={t}>{t}</option>)}</select>}</div>}
      <p className="dim small" role="status">{found.length} dari {all.length}</p>
      <ul className="list">
        {found.slice(0, limit).map(e => (
          <li key={e.id}><a href={`#/${kind}/${e.id}`}><Tile pic={e.pic} size={56} />
            <span className="what"><strong>{e.name}</strong><span className="dim">{e.note}</span><Extras page={page} row={world.data[kind].get(e.id)!} /></span>
            <span className="id">{world.diubah[kind].has(e.id) && <em>diubah</em>}{e.id}</span></a></li>))}
      </ul>
      {!found.length && <p>Tidak ada yang cocok. Ubah kata pencarian atau pilih “Semua”.</p>}
      {found.length > limit && <button className="second" onClick={() => setLimit(limit + 100)}>Tampilkan lagi ({found.length - limit})</button>}
    </>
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

export function Settings({ onLogout }: { onLogout: () => void }) {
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
      <button className="second" onClick={onLogout}>Keluar dari panel</button>
    </>
  )
}
