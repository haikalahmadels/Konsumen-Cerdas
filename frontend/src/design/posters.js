import { FileText, Megaphone, MessageSquareText, MessageSquareWarning, Scale, ShieldAlert, ShieldCheck } from 'lucide-vue-next'

// Poster look per module category / tool for the cinematic Edukasi page (gradient + icon, no stock photos).
export const POSTERS = {
  hak_konsumen: { label: 'Hak Konsumen', icon: Scale, from: '#1F7A6C', to: '#06302B' },
  toko_berisiko: { label: 'Toko Berisiko', icon: ShieldAlert, from: '#8A5A12', to: '#2A1A05' },
  ulasan_palsu: { label: 'Ulasan Palsu', icon: MessageSquareWarning, from: '#245A75', to: '#0A1F2A' },
  cara_komplain: { label: 'Cara Komplain', icon: FileText, from: '#5B2D4A', to: '#1E0D18' },
  cek_toko: { label: 'Alat', icon: ShieldCheck, from: '#0F766E', to: '#042F2B' },
  simulasi: { label: 'Latihan', icon: MessageSquareText, from: '#9A5B10', to: '#2C1702' },
  surat: { label: 'Alat', icon: FileText, from: '#155E75', to: '#06232B' },
  lapor: { label: 'Komunitas', icon: Megaphone, from: '#334155', to: '#0F172A' },
}

export const CATEGORY_ORDER = ['hak_konsumen', 'toko_berisiko', 'ulasan_palsu', 'cara_komplain']

export const poster = (key) => POSTERS[key] ?? POSTERS.hak_konsumen
