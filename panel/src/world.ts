import type { Column, Images, Kind, Row, World } from './api'

export type Picture = { key?: string; grade?: number; letter: string }
export type Entry = { id: number; name: string; note: string; pic: Picture; tag: string; text: string; level: number; grade?: number; job?: string; stats: [string, string][] }

export const GRADES = ['Biasa', 'Bagus', 'Langka', 'Epik', 'Legenda']
export const JOBS = ['', 'Swordsman', 'Taoist', 'Warrior', 'Mage']
const PASSIVE: Record<number, string> = { 133: 'barang/24', 134: 'barang/3', 135: 'barang/6', 137: 'barang/14', 11: 'status/3', 12: 'status/3', 13: 'barang/17', 14: 'barang/17', 31: 'status/8', 32: 'status/8', 33: 'status/8', 67: 'status/8' }
export const nf = (n: number) => n.toLocaleString('id-ID')
const label = (c: Column | undefined, v: unknown) => c?.pilihan?.find(o => String(o[0]) === String(v))?.[1] ?? ''

/** Barang bisa berasal dari dua tabel: item biasa atau perlengkapan. */
export const goods = (w: World, id: number): [Kind, Row] | null =>
  w.data.item.has(id) ? ['item', w.data.item.get(id)!] : w.data.equip.has(id) ? ['equip', w.data.equip.get(id)!] : null
export const goodsPic = (w: World, id: number): Picture => {
  const g = goods(w, id)
  return g ? picture(w, g[0], id, g[1]) : { letter: '?' }
}
export const goodsName = (w: World, id: number) => goods(w, id)?.[1][0] ?? `Barang ${id}`
const look = (sprite: number) => sprite <= 0 ? `musuh/${-sprite}` : `makhluk/${sprite}`
const boss = (w: World, spawns: Row[]): number | undefined => {
  const all = spawns.map(s => w.data.group.get(+s[0])?.[0]).filter(m => w.data.monster.has(m))
  return all.sort((a, b) => w.data.monster.get(b)![3] - w.data.monster.get(a)![3])[0]
}

export function picture(w: World, kind: Kind, id: number, r: Row): Picture {
  const letter = title(w, kind, id, r).replace(/^[^A-Za-z]+/, '').charAt(0).toUpperCase() || '?'
  const of = (k: Kind, n: number) => { const x = w.data[k].get(n); return x ? picture(w, k, n, x) : { letter } }
  switch (kind) {
    case 'item': return { key: `barang/${r[2]}`, grade: +r[6], letter }
    case 'equip': return { key: `barang/${r[17]}`, grade: +r[3], letter }
    case 'monster': return { key: look(+r[1]), letter }
    case 'group': return of('monster', +r[0])
    case 'pet': return { key: `makhluk/${499 + +r[1]}`, letter }
    case 'npc': return { key: `npc/${id}`, letter }
    case 'quest': return { key: `npc/${r[1]}`, letter }
    case 'spawn': return { key: `peta/${id}`, letter }
    case 'dungeon': return of('monster', boss(w, r[6] ?? []) ?? -1)
    case 'skill': case 'petskill': return { key: r[6] && r[6][0] !== '' ? `efek/${r[6][3]}` : PASSIVE[+r[3]] ?? 'status/0', letter }
  }
}
export function title(w: World, kind: Kind, id: number, r: Row): string {
  switch (kind) {
    case 'spawn': return w.peta.find(p => p.id === id)?.nama ?? `Peta ${id}`
    case 'npc': return r[1]
    case 'group': return `${w.data.monster.get(+r[0])?.[0] ?? '?'} x${r[1]}`
    default: return r[0]
  }
}
/** Keterangan singkat di daftar dan kelompok penyaringnya. */
function about(w: World, kind: Kind, r: Row): [string, string] {
  const c = w.halaman.find(p => p.jenis === kind)!.kolom
  const L = (i: number) => label(c[i], r[i])
  switch (kind) {
    case 'item': return [`${r[1].replace(/([^.!?])$/, '$1.')}${r[8] ? ` Harga ${nf(r[3])} silver.` : ' Tidak dijual.'}`, r[8] ? 'Dijual' : 'Tidak dijual']
    case 'equip': return [`${L(1)}${r[6] ? `, ${nf(r[5])} silver` : ', tidak dijual'}`, r[1] >= 13 ? 'Senjata' : L(1)]
    case 'monster': return [`Lv ${r[2]}, HP ${nf(r[3])}, serangan ${r[4]}-${r[5]}`, r[2] < 10 ? 'Lv 1-9' : r[2] < 20 ? 'Lv 10-19' : r[2] < 30 ? 'Lv 20-29' : r[2] < 40 ? 'Lv 30-39' : 'Lv 40+']
    case 'group': return [r[2] ? `Dibantu ${L(2)}` : 'Tanpa pembantu', `${r[1]} monster`]
    case 'spawn': return [`${r.length} kelompok monster`, '']
    case 'npc': return [`${w.peta.find(p => p.id === r[0])?.nama} (${r[2]}, ${r[3]})`, w.peta.find(p => p.id === r[0])?.nama ?? '']
    case 'quest': return [`Mulai Lv ${r[13]}, dari ${w.data.npc.get(+r[1])?.[1] ?? '?'}`, ['Semua faksi', 'Barat', 'Timur'][r[11]]]
    case 'skill': return [`${r[1]} Mulai Lv ${r[2]}.`, JOBS[r[7]]]
    case 'dungeon': return [`Lv ${r[1]}, ${r[2] ? `${r[2]}x sehari` : 'tanpa batas'}${+r[5] ? '' : ', ditutup'}`, '']
    case 'pet': return [`${GRADES[r[3]]}, ${L(4)}`, GRADES[r[3]]]
    case 'petskill': return [`${r[1]} Mulai Lv ${r[2]}.`, L(7)]
  }
}
/** Angka penting tiap jenis data, ditampilkan sebagai label-nilai di daftar. */
function stats(w: World, kind: Kind, r: Row): [string, string][] {
  const some = (l: [string, unknown][]) => l.filter(([, v]) => v !== 0 && v !== '' && v !== undefined).map(([k, v]) => [k, typeof v === 'number' ? nf(v) : String(v)] as [string, string])
  const c = w.halaman.find(p => p.jenis === kind)!.kolom
  switch (kind) {
    case 'equip': return some([['Serang', r[8] ? `${r[7]}-${r[8]}` : ''], ['Tahan', r[9] + r[10] + r[11] ? `${r[9]}/${r[10]}/${r[11]}` : ''],
      ...[[r[12], r[13]], [r[14], r[15]]].filter(b => b[0]).map(b => [label(c[12], b[0]), `+${b[1]}`] as [string, string])])
    case 'item': return some([['Harga', r[8] ? r[3] : 0], ['Tumpuk', r[7] > 1 ? r[7] : 0]])
    case 'monster': return some([['HP', r[3]], ['Serang', `${r[4]}-${r[5]}`], ['EXP', r[6]], ['Silver', r[7]]])
    case 'pet': return some([['STR', r[6]], ['CON', r[7]], ['AGI', r[8]], ['INT', r[9]], ['WIS', r[10]]])
    default: return []
  }
}
const LEVEL_AT: Partial<Record<Kind, number>> = { equip: 2, monster: 2, quest: 13, skill: 2, petskill: 2, dungeon: 1 }
export function entries(w: World, kind: Kind): Entry[] {
  return [...w.data[kind]].map(([id, r]) => {
    const name = title(w, kind, id, r), [note, tag] = about(w, kind, r)
    const pic = picture(w, kind, id, r), at = LEVEL_AT[kind]
    const job = kind === 'equip' ? label(w.halaman.find(p => p.jenis === kind)!.kolom[4], r[4]) : kind === 'skill' ? JOBS[r[7]] : undefined
    return { id, name, note, tag, pic, job, level: at === undefined ? 0 : +r[at], grade: pic.grade ?? (kind === 'pet' ? +r[3] : undefined),
      stats: stats(w, kind, r), text: `${id} ${name} ${note}`.toLowerCase() }
  })
}

/** Gambar untuk satu pilihan pada formulir. */
export function optionPic(w: World, source: string | null, value: number | string): Picture | null {
  const n = +value, of = (k: Kind) => { const r = w.data[k].get(n); return r ? picture(w, k, n, r) : null }
  switch (source) {
    case 'ikon': return { key: `barang/${n}`, letter: '?' }
    case 'makhluk': return { key: look(n), letter: '?' }
    case 'pet': return { key: `makhluk/${499 + n}`, letter: '?' }
    case 'efek': return { key: `efek/${n}`, letter: '?' }
    case 'peta': return { key: `peta/${n}`, letter: '?' }
    case 'barang': return n > 0 ? goodsPic(w, n) : n < 0 ? { key: 'barang/35', letter: '?' } : null
    case 'monster': case 'npc': case 'quest': case 'group': case 'petskill': return of(source)
    default: return null
  }
}
export const iconCount = (images: Images) => Object.keys(images).filter(k => k.startsWith('barang/')).length

/** Data tersimpan <-> isian formulir. */
export const toForm = (kind: Kind, r: Row): any[] => kind === 'spawn' ? [r.map(s => [...s])]
  : r.map((v, i) => kind === 'quest' && i === 8 ? v.map((h: any[]) => [h[0], h[2]]) : v === null ? [''] : structuredClone(v))
export const blank = (kolom: Column[]): any[] => kolom.map(c => c.tipe === 'int' ? c.min : c.tipe === 'select' ? c.pilihan![0][0] : c.tipe === 'attack' ? [''] : ['gears', 'hunts', 'isi', 'spawns'].includes(c.tipe) ? [] : '')
