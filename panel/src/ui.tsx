import { createContext, useContext, useEffect, useId, useMemo, useRef, useState, type ReactNode } from 'react'
import type { Images, MapInfo, Option, World } from './api'
import { optionPic, picture, type Picture } from './world'

export type Store = { world: World; images: Images; refresh: () => Promise<void>; say: (text: string, ok?: boolean) => void; fail: (e: unknown) => void }
export const StoreContext = createContext<Store>(null!)
export const useStore = () => useContext(StoreContext)

export const source = (images: Images, key?: string) => {
  const d = key && images[key]
  return d ? `data:image/${d.startsWith('UklG') ? 'webp' : 'png'};base64,${d}` : undefined
}
export function Tile({ pic, size = 44, count }: { pic: Picture | null; size?: number; count?: number }) {
  const { images } = useStore()
  const src = source(images, pic?.key), back = pic?.grade !== undefined ? source(images, `kualitas/${pic.grade}`) : undefined
  const small = /^(barang|status)/.test(pic?.key ?? '')
  return (
    <span className={`tile${pic?.grade !== undefined ? ` g${pic.grade}` : ''}`} style={{ width: size, height: size, backgroundImage: back && `url(${back})` }} aria-hidden>
      {src ? <img src={src} alt="" className={small ? 'icon' : pic?.key?.startsWith('peta') ? 'cover' : undefined} /> : pic && <b>{pic.letter}</b>}
      {count && count > 1 ? <i>{count}</i> : null}
    </span>
  )
}

/** Pemilih bergambar dengan pencarian; pengganti daftar pilihan yang panjang. */
export function Picker({ label, options, from, value, onChange, empty, grid }:
  { label: string; options: Option[]; from: string | null; value: any; onChange: (v: any) => void; empty?: string; grid?: boolean }) {
  const { world } = useStore()
  const [open, setOpen] = useState(false), [q, setQ] = useState(''), [limit, setLimit] = useState(80)
  const box = useRef<HTMLDialogElement>(null), id = useId()
  const chosen = options.find(o => String(o[0]) === String(value))
  useEffect(() => { if (open) { box.current?.showModal(); setQ(''); setLimit(80) } }, [open])
  const found = useMemo(() => open ? options.filter(o => o[1].toLowerCase().includes(q.trim().toLowerCase())) : [], [open, options, q])
  const pick = (v: any) => { onChange(v); box.current?.close() }
  return (
    <>
      <button type="button" className="picker" aria-haspopup="dialog" aria-label={`${label}: ${chosen?.[1] ?? empty ?? 'belum dipilih'}`} onClick={() => setOpen(true)}>
        {from && <Tile pic={chosen ? optionPic(world, from, chosen[0]) : null} size={40} />}
        <span className={chosen ? '' : 'dim'}>{chosen?.[1] ?? empty ?? 'Pilih'}</span>
      </button>
      {open && (
        <dialog ref={box} aria-labelledby={id} onClose={() => setOpen(false)} onClick={e => { if (e.target === box.current) box.current?.close() }}>
          <div className="sheet">
            <header><h2 id={id}>{label}</h2><button type="button" className="plain" onClick={() => box.current?.close()}>Tutup</button></header>
            {options.length > 12 && !grid && <input type="text" enterKeyHint="search" placeholder="Cari nama atau nomor" aria-label="Cari" value={q} onChange={e => { setQ(e.target.value); setLimit(80) }} />}
            <ul className={grid ? 'choices grid' : 'choices'}>
              {empty && !q && !grid && <li><button type="button" onClick={() => pick('')}>{from && <Tile pic={null} />}<span className="dim">{empty}</span></button></li>}
              {found.slice(0, limit).map(o => (
                <li key={o[0]}><button type="button" aria-pressed={o === chosen} aria-label={o[1]} onClick={() => pick(o[0])}>
                  {from && <Tile pic={optionPic(world, from, o[0])} />}{!grid && <span>{o[1]}</span>}
                </button></li>
              ))}
            </ul>
            {!found.length && <p className="dim">Tidak ada yang cocok dengan “{q}”.</p>}
            {found.length > limit && <button type="button" className="plain" onClick={() => setLimit(limit + 200)}>Tampilkan lagi ({found.length - limit})</button>}
          </div>
        </dialog>
      )}
    </>
  )
}

export type Mark = { x: number; y: number; pic: Picture | null }
/** Peta 28 x 35 kotak: ketuk untuk memindahkan tanda yang terpilih. */
export function MapBoard({ map, marks, current, onPlace, onSelect }:
  { map: MapInfo; marks: (Mark | null)[]; current: number; onPlace: (x: number, y: number) => void; onSelect?: (i: number) => void }) {
  const { images } = useStore()
  const src = source(images, `peta/${map.id}`)
  const walls = useMemo(() => map.dinding.flatMap((line, y) => [...line].flatMap((c, x) => c === '#' ? [`M${x} ${y}h1v1h-1z`] : [])).join(''), [map])
  return (
    <svg className={src ? 'map photo' : 'map'} viewBox="0 0 28 35" role="img" aria-label={`Peta ${map.nama}. Ketuk kotak untuk menaruh.`}
      onClick={e => {
        const p = new DOMPoint(e.clientX, e.clientY).matrixTransform(e.currentTarget.getScreenCTM()!.inverse())
        onPlace(Math.min(27, Math.max(0, Math.floor(p.x))), Math.min(34, Math.max(0, Math.floor(p.y))))
      }}>
      {src && <image href={src} width="28" height="35" preserveAspectRatio="none" />}
      <path className="wall" d={walls} />
      {marks.map((m, i) => m && (
        <g key={i} className={i === current ? 'mark current' : 'mark'} transform={`translate(${m.x + .5} ${m.y + .5})`}
          onClick={onSelect && (e => { if (i !== current) { e.stopPropagation(); onSelect(i) } })}>
          <circle r="1" />
          {source(images, m.pic?.key) && <image href={source(images, m.pic?.key)} x="-1.6" y="-2.6" width="3.2" height="3.2" />}
          <text y={source(images, m.pic?.key) ? 1.5 : .4}>{i + 1}</text>
        </g>
      ))}
    </svg>
  )
}
export const groupPic = (w: World, id: any) => { const r = w.data.group.get(+id); return r ? picture(w, 'group', +id, r) : null }
export const Field = ({ label, hint, children, wide }: { label: string; hint?: string | null; children: ReactNode; wide?: boolean }) =>
  <label className={wide ? 'field wide' : 'field'}><span>{label}</span>{children}{hint && <small>{hint}</small>}</label>
