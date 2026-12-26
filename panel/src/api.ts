export type Row = any[]
export type Option = [number | string, string]
export type Column = { nama: string; tipe: string; pilihan: Option[] | null; gambar: string | null; min: number | null; maks: number | null; petunjuk: string | null }
export type Kind = 'item' | 'equip' | 'monster' | 'group' | 'spawn' | 'dungeon' | 'quest' | 'skill' | 'pet' | 'petskill' | 'npc'
export type Page = { jenis: Kind; judul: string; tentang: string; tambah: boolean; kolom: Column[] }
export type MapInfo = { id: number; nama: string; dinding: string[] }
type Raw = {
  halaman: Page[]; data: Record<Kind, [number, Row][]>; diubah: Record<Kind, number[]>; bawaan: Record<Kind, number[]>; peta: MapInfo[]
  pilihan: { serangan: Option[]; sasaran: Option[]; efek: Option[] }; gambar: number; level_atas: number
}
export type World = Omit<Raw, 'data' | 'diubah' | 'bawaan'> & { data: Record<Kind, Map<number, Row>>; diubah: Record<Kind, Set<number>>; bawaan: Record<Kind, Set<number>> }
export type Images = Record<string, string>

let csrf = ''
export class ApiError extends Error { constructor(message: string, public status: number) { super(message) } }

export async function api<T = { pesan: string }>(path: string, method = 'GET', body?: unknown): Promise<T> {
  let r: Response
  try {
    r = await fetch('/api/' + path, {
      method, headers: { 'X-CSRF': csrf, ...(body !== undefined && { 'Content-Type': 'application/json' }) },
      body: body === undefined ? undefined : body instanceof Blob ? body : JSON.stringify(body),
    })
  } catch {
    throw new ApiError('Server tidak terjangkau. Periksa koneksi, lalu coba lagi.', 0)
  }
  const data = await r.json().catch(() => ({ salah: `Server menjawab dengan galat ${r.status}.` }))
  if (!r.ok) throw new ApiError(data.salah ?? `Galat ${r.status}.`, r.status)
  return data as T
}
export async function session(): Promise<boolean> {
  const s = await api<{ masuk: boolean; csrf: string }>('sesi')
  csrf = s.csrf
  return s.masuk
}
export async function loadWorld(): Promise<World> {
  const w = await api<Raw>('semua')
  const each = <A, B>(o: Record<string, A>, f: (a: A) => B) => Object.fromEntries(Object.entries(o).map(([k, v]) => [k, f(v)])) as Record<Kind, B>
  return { ...w, data: each(w.data, l => new Map(l)), diubah: each(w.diubah, l => new Set(l)), bawaan: each(w.bawaan, l => new Set(l)) }
}
export const loadImages = (version: number) => version ? api<Images>(`gambar?v=${version}`) : Promise.resolve<Images>({})
