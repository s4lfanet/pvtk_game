import { useMemo, useState, type FormEvent } from 'react'
import { api, type Column, type Kind, type Page, type Row } from './api'
import { Field, groupPic, MapBoard, Picker, Tile, useStore } from './ui'
import { blank, picture, title, toForm } from './world'

const put = <T,>(list: T[], i: number, v: T) => { const l = [...list]; l[i] = v; return l }
const Group = ({ c, children, hint }: { c: Column; children: React.ReactNode; hint?: string }) =>
  <fieldset className="wide"><legend>{c.nama}</legend>{hint && <small>{hint}</small>}{children}</fieldset>
const Num = ({ label, value, min, max, onChange }: { label: string; value: any; min: number; max: number; onChange: (v: string) => void }) =>
  <label className="num"><span>{label}</span><input type="number" min={min} max={max} value={value ?? ''} onChange={e => onChange(e.target.value)} /></label>

function Spawns({ c, value, map, onChange }: { c: Column; value: any[]; map: number; onChange: (v: any[]) => void }) {
  const { world } = useStore()
  const [current, setCurrent] = useState(0)
  const info = world.peta.find(p => p.id === map) ?? world.peta[0]
  const at = Math.min(current, value.length - 1)
  const add = () => { onChange([...value, [value.at(-1)?.[0] ?? c.pilihan![0][0], 13, 17]]); setCurrent(value.length) }
  return (
    <Group c={c} hint="Pilih satu baris atau tanda, lalu ketuk letak barunya di peta. Kotak gelap tidak bisa dipakai.">
      <MapBoard map={info} current={at} onSelect={setCurrent} marks={value.map(s => ({ x: +s[1], y: +s[2], pic: groupPic(world, s[0]) }))}
        onPlace={(x, y) => { if (value[at]) onChange(put(value, at, [value[at][0], x, y])) }} />
      <ol className="spawns">
        {value.map((s, i) => (
          <li key={i} className={i === at ? 'current' : ''} onClick={() => setCurrent(i)}>
            <b>{i + 1}</b>
            <Picker label="Kelompok monster" options={c.pilihan!} from="group" value={s[0]} onChange={v => onChange(put(value, i, [v, s[1], s[2]]))} />
            <span className="dim">{s[1]}, {s[2]}</span>
            <button type="button" className="plain" aria-label={`Hapus baris ${i + 1}`} onClick={e => { e.stopPropagation(); onChange(value.filter((_, k) => k !== i)); setCurrent(Math.max(0, i - 1)) }}>Hapus</button>
          </li>
        ))}
      </ol>
      <button type="button" className="second" onClick={add}>Tambah kelompok</button>
    </Group>
  )
}

function Input({ c, value, onChange, map }: { c: Column; value: any; onChange: (v: any) => void; map: number }) {
  const { world, images } = useStore()
  switch (c.tipe) {
    case 'fixed': return null
    case 'text': return <Field label={c.nama} hint={c.petunjuk} wide={c.maks! > 60}><input required maxLength={c.maks!} value={value} onChange={e => onChange(e.target.value)} /></Field>
    case 'long': return <Field label={c.nama} hint={c.petunjuk} wide><textarea required rows={4} maxLength={c.maks!} value={value} onChange={e => onChange(e.target.value)} /></Field>
    case 'int':
      if (c.gambar === 'ikon' && images['barang/0']) {
        const icons = Object.keys(images).filter(k => k.startsWith('barang/')).map(k => [+k.slice(7), `Ikon ${k.slice(7)}`] as [number, string])
        return <div className="field"><span>Ikon</span><Picker grid label="Ikon" options={icons} from="ikon" value={value} onChange={onChange} empty={`Ikon ${value}`} /></div>
      }
      return <Field label={c.nama} hint={c.petunjuk}><input type="number" inputMode="numeric" required min={c.min!} max={c.maks!} value={value} onChange={e => onChange(e.target.value)} /></Field>
    case 'select':
      if (c.gambar || c.pilihan!.length > 12) return <div className="field"><span>{c.nama}</span><Picker label={c.nama} options={c.pilihan!} from={c.gambar} value={value} onChange={v => v !== '' && onChange(v)} />{c.petunjuk && <small>{c.petunjuk}</small>}</div>
      return <Field label={c.nama} hint={c.petunjuk}><select value={value} onChange={e => onChange(e.target.value)}>{c.pilihan!.map(o => <option key={o[0]} value={o[0]}>{o[1]}</option>)}</select></Field>
    case 'spawns': return <Spawns c={c} value={value} map={map} onChange={onChange} />
    case 'gears': return (
      <Group c={c} hint={c.gambar === 'barang' ? 'Pemain hanya menerima yang cocok untuk kelasnya.' : undefined}>
        {[...value, ...(value.length < c.maks! ? [''] : [])].map((g: any, i: number) =>
          <Picker key={i} label={c.nama} options={c.pilihan!} from={c.gambar} value={g} empty="Tambah" onChange={v => onChange(v === '' ? value.filter((_: any, k: number) => k !== i) : put(value, i, v))} />)}
      </Group>)
    case 'isi': return (
      <Group c={c} hint={c.petunjuk ?? undefined}>
        {[...value, ...(value.length < c.maks! ? [['', 1]] : [])].map((h: any[], i: number) => (
          <div className="line" key={i}>
            <Picker label="Barang di dalam peti" options={c.pilihan!} from={c.gambar} value={h[0]} empty="Tambah isi" onChange={v => onChange(v === '' ? value.filter((_: any, k: number) => k !== i) : put(value, i, [v, h[1]]))} />
            {h[0] !== '' && <Num label="Jumlah" value={h[1]} min={1} max={99} onChange={v => onChange(put(value, i, [h[0], v]))} />}
          </div>))}
      </Group>)
    case 'hunts': return (
      <Group c={c}>
        {[...value, ...(value.length < 3 ? [['', 1]] : [])].map((h: any[], i: number) => (
          <div className="line" key={i}>
            <Picker label="Monster buruan" options={c.pilihan!} from="monster" value={h[0]} empty="Tambah buruan" onChange={v => onChange(v === '' ? value.filter((_: any, k: number) => k !== i) : put(value, i, [v, h[1]]))} />
            {h[0] !== '' && <Num label="Jumlah" value={h[1]} min={1} max={99} onChange={v => onChange(put(value, i, [h[0], v]))} />}
          </div>))}
      </Group>)
    case 'attack': {
      const p = world.pilihan, on = value[0] !== '' && value[0] !== undefined
      const set = (i: number, v: any) => onChange(put(value, i, v))
      return (
        <Group c={c} hint={on ? 'Lama efek dipakai skill penguat, dalam ronde. 0 = sekali pakai.' : 'Skill pasif tidak punya serangan.'}>
          <label className="num"><span>Jenis</span><select value={value[0] ?? ''} onChange={e => onChange(e.target.value === '' ? [''] : on ? put(value, 0, e.target.value) : [e.target.value, p.sasaran[0][0], 8, p.efek[0][0], 0])}>
            <option value="">Pasif</option>{p.serangan.map(o => <option key={o[0]} value={o[0]}>{o[1]}</option>)}</select></label>
          {on && <>
            <label className="num"><span>Sasaran</span><select value={value[1]} onChange={e => set(1, e.target.value)}>{p.sasaran.map(o => <option key={o[0]} value={o[0]}>{o[1]}</option>)}</select></label>
            <Picker label="Animasi" options={p.efek} from="efek" value={value[3]} onChange={v => set(3, v)} />
            <div className="line"><Num label="Biaya MP" value={value[2]} min={0} max={1000} onChange={v => set(2, v)} /><Num label="Lama efek" value={value[4] ?? 0} min={0} max={9} onChange={v => set(4, v)} /></div>
          </>}
        </Group>)
    }
  }
  return null
}

export function Editor({ page, id, row }: { page: Page; id: number | null; row: Row | null }) {
  const { world, refresh, say, fail } = useStore()
  const kind: Kind = page.jenis
  const first = useMemo(() => row ? toForm(kind, row) : blank(page.kolom), [row, kind, page])
  const [form, setForm] = useState(first), [busy, setBusy] = useState(false)
  const back = `#/${kind}`
  const preview: Row = kind === 'spawn' ? form[0] : form
  const changed = id !== null && world.diubah[kind].has(id), builtin = id !== null && world.bawaan[kind].has(id)
  const run = async (job: () => Promise<{ pesan: string }>) => {
    setBusy(true)
    try { const r = await job(); await refresh(); say(r.pesan); location.hash = back } catch (e) { fail(e); setBusy(false) }
  }
  const save = (e: FormEvent) => { e.preventDefault(); run(() => api(`data/${kind}/${id ?? 'baru'}`, 'PUT', { isi: form })) }
  const map = kind === 'spawn' ? id! : kind === 'dungeon' ? +form[4] : 1
  return (
    <>
      <a className="back" href={back}>{page.judul}</a>
      <div className="title"><Tile pic={picture(world, kind, id ?? -1, preview)} size={64} />
        <div><h1>{id === null ? `Tambah ${page.judul.toLowerCase()}` : title(world, kind, id, preview) || page.judul}</h1>{id !== null && <p className="dim">Nomor {id}{changed ? ', sudah diubah' : ''}</p>}</div></div>
      <form onSubmit={save} className="form">
        {kind === 'npc' && <div className="wide"><MapBoard map={world.peta.find(p => p.id === form[0])!} current={0} marks={[{ x: +form[2], y: +form[3], pic: picture(world, 'npc', id!, form) }]}
          onPlace={(x, y) => setForm(put(put(form, 2, x), 3, y))} /></div>}
        {page.kolom.map((c, i) => <Input key={i} c={c} map={map} value={form[i]} onChange={v => setForm(f => put(f, i, v))} />)}
        <div className="actions wide"><button disabled={busy}>{busy ? 'Menyimpan...' : 'Simpan'}</button><a className="button second" href={back}>Batal</a>
          {changed && <button type="button" className="danger" disabled={busy} onClick={() => confirm(builtin ? 'Kembalikan data ini ke bawaan? Perubahan Anda hilang.' : 'Hapus data ini?') && run(() => api(`data/${kind}/${id}`, 'DELETE'))}>{builtin ? 'Kembalikan ke bawaan' : 'Hapus'}</button>}</div>
      </form>
    </>
  )
}
