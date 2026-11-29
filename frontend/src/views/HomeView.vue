<script setup>
import { computed, defineComponent, h, onBeforeUnmount, onMounted, ref, toRef } from 'vue'
import { RouterLink } from 'vue-router'
import { ArrowRight, BookOpen, FileText, MessageSquareText, ShieldCheck, Sparkles } from 'lucide-vue-next'
import BaseButton from '@/components/BaseButton.vue'
import KikoMascot from '@/components/KikoMascot.vue'
import ParticleShield from '@/components/ParticleShield.vue'
import SeedDataBadge from '@/components/SeedDataBadge.vue'
import { getStats } from '@/api/stats'
import { useCountUp } from '@/composables/useCountUp'
import { vReveal } from '@/directives/reveal'
import { onVisible, vSplit, vSpotlight } from '@/directives/motion'

// Home "Konstelasi" (UI Sinematik). Pattern from UI/UX Pro Max "Trust & Authority": promise → proof → tools → how → CTA.

const stats = ref(null)
onMounted(async () => {
  try {
    stats.value = await getStats()
  } catch {
    stats.value = null // the page works without numbers
  }
})
const numbers = computed(() =>
  stats.value
    ? [
        { label: 'toko sudah dinilai', value: stats.value.summary.total_assessments },
        { label: 'laporan penipuan terverifikasi', value: stats.value.summary.approved_reports },
        { label: 'penilaian berisiko tinggi', value: stats.value.summary.high_risk_percentage, suffix: '%' },
      ].filter((s) => s.value > 0) // a zero reads as "nobody uses this"; show only what there is
    : [],
)

// Counts up once on screen; screen readers get the final number.
const CountStat = defineComponent({
  props: { value: Number, suffix: { type: String, default: '' }, label: String },
  setup(props) {
    const el = ref(null)
    const { value: shown, start } = useCountUp(toRef(props, 'value'), { duration: 1400 })
    let io
    onMounted(() => (io = onVisible(el.value, start)))
    onBeforeUnmount(() => io?.disconnect())
    // whole numbers stay whole while counting up (no "132,4 toko")
    const fmt = (n) => new Intl.NumberFormat('id-ID', { maximumFractionDigits: Number.isInteger(props.value) ? 0 : 1 }).format(n)
    return () =>
      h('div', { ref: el }, [
        h('p', { class: 'text-3xl font-extrabold tabular-nums tracking-tight md:text-4xl', 'aria-hidden': 'true' }, `${fmt(shown.value)}${props.suffix}`),
        h('p', { class: 'mt-1 text-xs text-text-muted md:text-sm' }, [h('span', { class: 'sr-only' }, `${fmt(props.value)}${props.suffix} `), props.label]),
      ])
  },
})

// Hero scroll → particles gather into the shield.
const hero = ref(null)
const gather = ref(0)
const fade = ref(1)
let frame = 0
const onScroll = () => {
  if (frame) return
  frame = requestAnimationFrame(() => {
    frame = 0
    const height = hero.value?.offsetHeight || 1
    const y = window.scrollY
    gather.value = Math.min(1, y / (height * 0.4))
    fade.value = Math.max(0, Math.min(1, 1 - (y - height * 0.6) / (height * 0.5)))
  })
}
onMounted(() => window.addEventListener('scroll', onScroll, { passive: true }))
onBeforeUnmount(() => {
  window.removeEventListener('scroll', onScroll)
  cancelAnimationFrame(frame)
})

const tools = [
  { to: '/cek-toko', icon: ShieldCheck, title: 'Cek Toko', text: 'Enam pertanyaan singkat, satu skor risiko, dan alasan yang jelas sebelum kamu membayar.', cta: 'Mulai cek', featured: true },
  { to: '/simulasi', icon: MessageSquareText, title: 'Simulasi ulasan', text: 'Tebak 10 ulasan: asli atau palsu? Lihat tanda yang terlewat.', cta: 'Latihan' },
  { to: '/surat-komplain', icon: FileText, title: 'Surat komplain', text: 'Empat langkah, jadi surat rapi dan PDF.', cta: 'Buat surat' },
  { to: '/edukasi', icon: BookOpen, title: 'Edukasi', text: 'Hak konsumen dan modus penipuan, masing-masing 5 menit.', cta: 'Belajar', wide: true },
]
const steps = [
  { n: '01', title: 'Jawab enam pertanyaan', text: 'Tentang usia toko, kontak, ulasan, cara bayar, harga, dan ajakan di luar platform.' },
  { n: '02', title: 'Lihat skor dan alasannya', text: 'Bobot setiap tanda dihitung, dan tanda bahaya besar langsung menaikkan risiko.' },
  { n: '03', title: 'Bertindak dengan tenang', text: 'Bayar lewat sistem resmi, atau buat surat komplain kalau sudah terlanjur.' },
]
</script>

<template>
  <div>
    <!-- HERO -->
    <section ref="hero" class="relative isolate flex min-h-[calc(100dvh-4rem)] items-center overflow-hidden" aria-labelledby="home-title">
      <div class="absolute inset-0 -z-10 bg-[radial-gradient(1000px_560px_at_72%_40%,color-mix(in_srgb,var(--primary)_22%,transparent),transparent_65%)]" aria-hidden="true" />
      <ParticleShield :progress="gather" :fade="fade" class="-z-10" />
      <div class="mx-auto w-full max-w-[1120px] px-4 py-16 md:px-6 lg:px-8">
        <div class="max-w-[620px]">
          <div v-reveal class="flex items-center gap-3">
            <KikoMascot mood="greet" :size="56" />
            <span class="inline-flex items-center gap-2 rounded-full border border-primary/30 bg-primary/10 px-3 py-1.5 text-xs font-bold uppercase tracking-wider text-primary">
              <span class="size-2 animate-pulse rounded-full bg-accent shadow-[0_0_10px_var(--accent)]" aria-hidden="true" />Cek dulu, baru bayar
            </span>
          </div>
          <h1 id="home-title" v-split class="mt-6 text-[40px] font-extrabold leading-[1.04] tracking-[-.035em] md:text-6xl lg:text-7xl">
            Belanja online tanpa <span class="text-glow">was-was.</span>
          </h1>
          <p v-reveal="{ delay: 250 }" class="mt-5 max-w-[46ch] text-base text-text-muted md:text-lg">
            Nilai risiko sebuah toko dalam dua menit, latih mata untuk mengenali ulasan palsu, dan tahu harus berbuat apa kalau sudah tertipu.
          </p>
          <div v-reveal="{ delay: 350 }" class="mt-8 flex flex-col gap-3 sm:flex-row">
            <BaseButton to="/cek-toko" size="lg" magnetic>Cek toko sekarang<ArrowRight :size="18" aria-hidden="true" /></BaseButton>
            <BaseButton to="/simulasi" size="lg" variant="secondary"><Sparkles :size="18" aria-hidden="true" />Latih matamu</BaseButton>
          </div>
          <div v-if="numbers.length" data-stats v-reveal="{ stagger: 90 }" class="mt-12 grid max-w-[560px] grid-cols-3 gap-4 border-t border-border pt-6">
            <CountStat v-for="s in numbers" :key="s.label" :value="s.value" :suffix="s.suffix" :label="s.label" />
          </div>
          <SeedDataBadge v-if="stats?.contains_seed_data" class="mt-4" />
        </div>
      </div>
      <p class="absolute bottom-6 left-1/2 hidden -translate-x-1/2 text-xs font-semibold tracking-widest text-text-muted uppercase md:block" aria-hidden="true">
        Gulir <span class="inline-block animate-bounce">↓</span>
      </p>
    </section>

    <!-- TOOLS -->
    <section class="mx-auto max-w-[1120px] px-4 py-20 md:px-6 lg:px-8" aria-labelledby="tools-title">
      <p v-reveal class="text-xs font-bold uppercase tracking-widest text-primary">Empat alat, satu tujuan</p>
      <h2 id="tools-title" v-split class="mt-2 max-w-[20ch] text-3xl font-extrabold tracking-tight md:text-5xl">Dari curiga sampai <span class="text-glow">berani komplain.</span></h2>
      <ul data-tools v-reveal="{ stagger: 80 }" class="mt-10 grid gap-4 md:grid-cols-3">
        <li v-for="t in tools" :key="t.to" :class="t.featured ? 'md:row-span-2' : t.wide ? 'md:col-span-2' : ''">
          <RouterLink
            v-spotlight
            :to="t.to"
            class="group relative flex h-full flex-col gap-3 rounded-[22px] border border-border bg-surface/70 p-6 backdrop-blur-sm transition-[transform,border-color,box-shadow] duration-[var(--dur-base)] hover:-translate-y-1 hover:border-primary/40 hover:shadow-raised"
            :class="t.featured ? 'light-border md:p-8' : ''"
          >
            <span class="inline-flex size-12 items-center justify-center rounded-2xl bg-primary/12 text-primary transition-transform duration-[var(--dur-base)] group-hover:scale-110 group-hover:-rotate-6">
              <component :is="t.icon" :size="24" aria-hidden="true" />
            </span>
            <span class="text-lg font-bold md:text-xl" :class="t.featured ? 'md:text-3xl' : ''">{{ t.title }}</span>
            <span class="text-sm text-text-muted" :class="t.featured ? 'md:text-base' : ''">{{ t.text }}</span>
            <div v-if="t.featured" class="mt-auto hidden pt-6 md:block" aria-hidden="true">
              <div class="flex items-end justify-between text-xs text-text-muted"><span>Contoh skor</span><span class="text-2xl font-extrabold text-risk-mid">62</span></div>
              <div class="mt-2 h-2.5 overflow-hidden rounded-full bg-surface-muted"><div class="h-full w-[62%] origin-left scale-x-0 rounded-full bg-gradient-to-r from-primary to-accent transition-transform duration-[1400ms] ease-[var(--ease-enter)] group-hover:scale-x-100" /></div>
            </div>
            <span class="inline-flex items-center gap-1.5 text-sm font-bold text-primary">{{ t.cta }}<ArrowRight :size="16" aria-hidden="true" class="transition-transform duration-[var(--dur-base)] group-hover:translate-x-1" /></span>
          </RouterLink>
        </li>
      </ul>
    </section>

    <!-- HOW -->
    <section class="mx-auto max-w-[1120px] px-4 pb-20 md:px-6 lg:px-8" aria-labelledby="how-title">
      <h2 id="how-title" v-split class="text-3xl font-extrabold tracking-tight md:text-4xl">Cara kerjanya</h2>
      <ol v-reveal="{ stagger: 120 }" class="mt-8 grid gap-6 md:grid-cols-3">
        <li v-for="s in steps" :key="s.n" class="relative border-t border-border pt-6">
          <span class="absolute -top-px left-0 h-px w-16 bg-gradient-to-r from-primary to-transparent" aria-hidden="true" />
          <span class="text-sm font-extrabold tracking-widest text-primary">{{ s.n }}</span>
          <h3 class="mt-2 text-lg font-bold">{{ s.title }}</h3>
          <p class="mt-1 text-sm text-text-muted">{{ s.text }}</p>
        </li>
      </ol>
    </section>

    <!-- CTA -->
    <section class="mx-auto max-w-[1120px] px-4 pb-24 md:px-6 lg:px-8">
      <div v-reveal class="relative overflow-hidden rounded-[28px] border border-primary/25 bg-[radial-gradient(600px_300px_at_80%_0%,color-mix(in_srgb,var(--primary)_30%,transparent),transparent),radial-gradient(500px_260px_at_0%_100%,color-mix(in_srgb,var(--accent)_18%,transparent),transparent)] p-8 md:p-12">
        <h2 v-split class="max-w-[18ch] text-3xl font-extrabold tracking-tight md:text-5xl">Sebelum transfer, <span class="text-glow">cek dulu.</span></h2>
        <p class="mt-3 max-w-[48ch] text-text-muted">Dua menit sekarang bisa menyelamatkan uangmu. Tanpa daftar, tanpa biaya.</p>
        <BaseButton to="/cek-toko" size="lg" magnetic class="mt-6">Cek toko sekarang<ArrowRight :size="18" aria-hidden="true" /></BaseButton>
      </div>
    </section>
  </div>
</template>
