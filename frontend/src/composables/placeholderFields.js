// Form fields for complaint-letter placeholders (API.md §9.1). Step 2 = transaksi, 3 = masalah & tuntutan,
// 4 = identitas & bukti. A placeholder an admin adds that is not listed here still gets a field on step 4.
const FIELDS = {
  nama_toko: { label: 'Nama toko', step: 2, type: 'text', hint: 'Tulis persis seperti di halaman toko.' },
  platform: { label: 'Platform', step: 2, type: 'text', hint: 'Marketplace, media sosial, atau aplikasi tempat kamu bertransaksi.' },
  nomor_pesanan: { label: 'Nomor pesanan', step: 2, type: 'text', hint: 'Ada di rincian pesanan atau invoice.' },
  tanggal_transaksi: { label: 'Tanggal transaksi', step: 2, type: 'text', hint: 'Contoh: 20 November 2026.' },
  nama_produk: { label: 'Nama produk', step: 2, type: 'text', hint: '' },
  nominal: { label: 'Nilai transaksi (Rp)', step: 2, type: 'text', hint: 'Angka saja, contoh: 350000.', inputmode: 'numeric', digits: true },
  metode_pembayaran: { label: 'Metode pembayaran', step: 2, type: 'text', hint: 'Contoh: transfer virtual account, dompet digital.' },
  kota_bpsk: { label: 'Kota BPSK tujuan', step: 2, type: 'text', hint: 'BPSK di kota atau kabupaten tempat kamu tinggal.' },
  jenis_masalah: { label: 'Jenis masalah', step: 3, type: 'text', hint: 'Singkat, contoh: Barang tidak dikirim.' },
  kronologi: { label: 'Kronologi kejadian', step: 3, type: 'textarea', hint: 'Ceritakan urut dari pemesanan sampai sekarang, lengkap dengan tanggal.' },
  tanggal_komplain_penjual: { label: 'Tanggal kamu menghubungi penjual', step: 3, type: 'text', hint: '' },
  upaya_sebelumnya: { label: 'Upaya yang sudah dilakukan', step: 3, type: 'textarea', hint: 'Contoh: menghubungi penjual dan melapor ke platform, tanpa hasil.' },
  tuntutan: { label: 'Tuntutan', step: 3, type: 'text', hint: 'Contoh: pengembalian dana penuh, atau penggantian barang.' },
  batas_waktu_hari: { label: 'Batas waktu tanggapan (hari)', step: 3, type: 'text', hint: 'Contoh: 7.', inputmode: 'numeric' },
  nama_pengirim: { label: 'Nama lengkap', step: 4, type: 'text', hint: '' },
  kontak_pengirim: { label: 'Kontak (email atau nomor telepon)', step: 4, type: 'text', hint: '' },
  alamat_pengirim: { label: 'Alamat', step: 4, type: 'textarea', hint: '' },
  daftar_bukti: { label: 'Bukti yang dilampirkan', step: 4, type: 'textarea', hint: 'Contoh: bukti pembayaran, tangkapan layar percakapan.' },
}

const humanize = (name) => {
  const s = name.replace(/_/g, ' ').trim()
  return s.charAt(0).toUpperCase() + s.slice(1)
}

export const TARGET_LABELS = { penjual: 'Penjual', platform: 'Platform', lembaga: 'Lembaga' }

// Same rule as ComplaintLetterService: {{name}} with name [a-z_]{1,40}, spaces inside the braces allowed.
export function detectPlaceholders(body) {
  const names = [...(body ?? '').matchAll(/\{\{([\s\S]*?)\}\}/g)].map((m) => m[1].trim())
  const unique = (xs) => [...new Set(xs)]
  return { valid: unique(names.filter((n) => /^[a-z_]{1,40}$/.test(n))), invalid: unique(names.filter((n) => !/^[a-z_]{1,40}$/.test(n))) }
}

export function fieldFor(name) {
  return FIELDS[name] ?? { label: humanize(name), step: 4, type: 'text', hint: '' }
}
