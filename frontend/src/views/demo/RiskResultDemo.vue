<script setup>
import { ref } from 'vue'
import { ChevronDown } from 'lucide-vue-next'
import KikoMascot from '@/components/KikoMascot.vue'
import RiskGauge from '@/components/RiskGauge.vue'
import RiskBadge from '@/components/RiskBadge.vue'
import ReasonItem from '@/components/ReasonItem.vue'
import Disclaimer from '@/components/Disclaimer.vue'
import BaseButton from '@/components/BaseButton.vue'
import BaseCard from '@/components/BaseCard.vue'

// Mock of POST /assessments (API.md §5.2): score 35 raised to tinggi by the override rule.
const result = {
  total_score: 35,
  risk_level: 'tinggi',
  is_overridden: true,
  warnings: [
    { code: 'I4', title: 'Transfer ke rekening pribadi', text: 'Uang sulit ditarik kembali kalau barang tidak dikirim.' },
    { code: 'I6', title: 'Diajak lanjut di WhatsApp', text: 'Transaksi kehilangan perlindungan platform.' },
  ],
  positives: [{ code: 'I1', title: 'Usia toko dan pola ulasan terlihat baik' }],
  module: { title: 'Memilih Metode Pembayaran yang Aman', minutes: 4 },
}
const ready = ref(false)
</script>

<template>
  <div class="grid gap-6 lg:grid-cols-[1fr_1.25fr]">
    <BaseCard class="flex flex-col items-center gap-3 text-center">
      <div class="flex items-center gap-3 text-left lg:flex-col lg:text-center">
        <KikoMascot mood="caution" :size="72" />
        <p class="text-lg font-extrabold">Tahan dulu, ya. Kita cek bareng.</p>
      </div>
      <RiskGauge :score="result.total_score" :level="result.risk_level" @done="ready = true" />
      <RiskBadge :level="result.risk_level" />
      <p v-if="result.is_overridden" class="text-sm text-text-muted">Kategori dinaikkan karena ada 2 tanda bahaya sekaligus.</p>
      <Disclaimer />
    </BaseCard>

    <section aria-labelledby="alasan">
      <h2 id="alasan" class="text-xl font-bold">Kenapa hasilnya begini?</h2>
      <ul class="mt-3 flex flex-col gap-2">
        <li v-for="(r, i) in result.warnings" :key="r.code" class="kc-rise" :class="{ 'is-in': ready }" :style="{ transitionDelay: `${i * 200}ms` }">
          <ReasonItem variant="warning" :title="r.title" :text="r.text" />
        </li>
        <li v-for="(r, i) in result.positives" :key="r.code" class="kc-rise" :class="{ 'is-in': ready }" :style="{ transitionDelay: `${(result.warnings.length + i) * 200}ms` }">
          <ReasonItem variant="positive" :title="r.title" />
        </li>
      </ul>
      <details class="mt-3 rounded-md bg-surface-muted p-3 text-sm">
        <summary class="flex min-h-11 cursor-pointer list-none items-center justify-between font-semibold">
          Lihat semua jawaban <ChevronDown :size="18" aria-hidden="true" />
        </summary>
        <p class="pt-2 text-text-muted">Rincian 6 indikator tampil di sini.</p>
      </details>
      <BaseCard variant="muted" class="mt-3 text-sm">
        <p class="font-semibold">Modul yang disarankan</p>
        <p>{{ result.module.title }} · {{ result.module.minutes }} menit</p>
      </BaseCard>
      <div class="mt-4 flex flex-col gap-2 sm:flex-row">
        <BaseButton size="lg" block>Pelajari cara bayar aman</BaseButton>
        <BaseButton size="lg" variant="secondary" block>Sudah terlanjur bayar?</BaseButton>
      </div>
    </section>
  </div>
</template>

<style scoped>
.kc-rise { opacity: 0; transform: translateY(10px); transition: opacity var(--dur-enter) var(--ease-enter), transform var(--dur-enter) var(--ease-enter); }
.kc-rise.is-in { opacity: 1; transform: none; }
@media (prefers-reduced-motion: reduce) { .kc-rise { opacity: 1; transform: none; } }
</style>
