<script setup>
import { computed, onMounted, ref } from 'vue'
import { Clock, Lock, Play } from 'lucide-vue-next'
import BaseButton from '@/components/BaseButton.vue'
import EmptyState from '@/components/EmptyState.vue'
import EpisodeCard from '@/components/EpisodeCard.vue'
import MediaRail from '@/components/MediaRail.vue'
import Skeleton from '@/components/Skeleton.vue'
import { getModules } from '@/api/modules'
import { CATEGORY_ORDER, poster } from '@/design/posters'
import { vReveal } from '@/directives/reveal'
import { vSplit } from '@/directives/motion'
import { useAuthStore } from '@/stores/auth'
import { useProgressStore } from '@/stores/progress'

// Edukasi "Sinematik" (UI Sinematik): a poster hero for the next module to read, then Netflix-style rails.
const auth = useAuthStore()
const progressStore = useProgressStore()
if (auth.isAuthenticated && !auth.isAdmin) progressStore.refresh()
// Signed-in participants can browse the list but open modules only after the pre-test (PRD F3).
const needsPretest = computed(() => auth.isAuthenticated && !auth.isAdmin && progressStore.progress?.pretest_done === false)
const pretestDone = computed(() => progressStore.progress?.pretest_done === true)

const modules = ref([])
const status = ref('loading') // loading | ready | error
async function load() {
  status.value = 'loading'
  try {
    modules.value = await getModules()
    status.value = 'ready'
  } catch {
    status.value = 'error'
  }
}
onMounted(load)

const doneCount = computed(() => modules.value.filter((m) => m.is_completed === true).length)
const featured = computed(() => modules.value.find((m) => m.is_completed !== true) ?? modules.value[0] ?? null)
const progress = computed(() => (auth.isAuthenticated ? { done: doneCount.value, total: modules.value.length } : null))
// "Continue" only makes sense once a participant has started but not finished the curriculum.
const continueList = computed(() =>
  auth.isAuthenticated && pretestDone.value && doneCount.value > 0 && doneCount.value < modules.value.length
    ? modules.value.filter((m) => m.is_completed !== true)
    : [],
)
const byCategory = computed(() =>
  CATEGORY_ORDER.map((key) => ({ key, label: poster(key).label, items: modules.value.filter((m) => m.category === key) })).filter((g) => g.items.length),
)
const tools = [
  { to: '/cek-toko', posterKey: 'cek_toko', kicker: 'Alat', title: 'Cek Toko', summary: 'Skor risiko toko dalam dua menit.', meta: '2 menit' },
  { to: '/simulasi', posterKey: 'simulasi', kicker: 'Latihan', title: 'Simulasi ulasan', summary: 'Sepuluh ulasan: asli atau palsu?', meta: '5 menit' },
  { to: '/surat-komplain', posterKey: 'surat', kicker: 'Alat', title: 'Surat komplain', summary: 'Template surat resmi, jadi PDF.', meta: '4 langkah' },
  { to: '/lapor', posterKey: 'lapor', kicker: 'Komunitas', title: 'Laporkan penipuan', summary: 'Bantu orang lain lebih waspada.', meta: 'Perlu masuk' },
]
const hero = computed(() => (featured.value ? poster(featured.value.category) : null))
</script>

<template>
  <div class="pb-16">
    <div v-if="status === 'loading'" class="mx-auto flex max-w-[1120px] flex-col gap-4 px-4 py-10 md:px-6 lg:px-8">
      <Skeleton shape="chart" />
      <div class="grid gap-3 sm:grid-cols-3"><Skeleton v-for="n in 3" :key="n" shape="card" /></div>
    </div>

    <div v-else-if="status === 'error'" class="flex flex-col items-center px-4 py-10">
      <EmptyState mood="confused" title="Materi gagal dimuat." description="Periksa koneksi kamu, lalu coba lagi." />
      <BaseButton @click="load">Coba lagi</BaseButton>
    </div>

    <EmptyState v-else-if="!modules.length" title="Belum ada materi." class="py-10" />

    <template v-else>
      <!-- HERO POSTER -->
      <section data-hero class="relative isolate flex min-h-[min(78dvh,640px)] items-end overflow-hidden" aria-labelledby="edukasi-hero">
        <div class="absolute inset-0 -z-10" :style="{ background: `radial-gradient(900px 520px at 78% 30%, ${hero.from}, transparent 70%), linear-gradient(180deg, ${hero.to}, var(--bg))` }" aria-hidden="true" />
        <component :is="hero.icon" :size="420" class="hero-icon absolute -right-16 top-6 -z-10 text-white/[.07] md:right-[6%]" aria-hidden="true" />
        <div class="absolute inset-0 -z-10 bg-[linear-gradient(90deg,var(--bg)_8%,transparent_65%),linear-gradient(0deg,var(--bg)_2%,transparent_45%)]" aria-hidden="true" />
        <div class="mx-auto w-full max-w-[1120px] px-4 pb-12 pt-24 md:px-6 lg:px-8">
          <p class="text-sm font-extrabold uppercase tracking-[.18em] text-accent">▲ Seri edukasi · {{ hero.label }}</p>
          <h1 id="edukasi-hero" v-split class="mt-3 max-w-[16ch] text-4xl font-extrabold leading-[1.05] tracking-[-.03em] md:text-6xl">{{ featured.title }}</h1>
          <p v-reveal="{ delay: 200 }" class="mt-3 flex flex-wrap items-center gap-3 text-sm text-text-muted">
            <span class="font-bold text-primary">{{ featured.is_completed ? 'Sudah dibaca' : 'Baca berikutnya' }}</span>
            <span class="inline-flex items-center gap-1"><Clock :size="14" aria-hidden="true" />{{ featured.reading_minutes }} menit</span>
          </p>
          <p v-reveal="{ delay: 260 }" class="mt-4 max-w-[52ch] text-base text-text md:text-lg">{{ featured.summary }}</p>
          <div v-reveal="{ delay: 340 }" class="mt-7 flex flex-col gap-3 sm:flex-row">
            <BaseButton v-if="needsPretest" to="/tes/pre" size="lg" magnetic><Lock :size="18" aria-hidden="true" />Kerjakan pre-test</BaseButton>
            <BaseButton v-else :to="`/edukasi/${featured.slug}`" size="lg" magnetic><Play :size="18" aria-hidden="true" />Mulai membaca</BaseButton>
          </div>
          <div v-if="progress" v-reveal="{ delay: 400 }" class="mt-8 max-w-sm">
            <p class="mb-2 text-sm font-semibold">Selesai {{ progress.done }} dari {{ progress.total }} modul</p>
            <div role="progressbar" :aria-valuenow="progress.done" aria-valuemin="0" :aria-valuemax="progress.total" aria-label="Modul yang sudah selesai" class="h-1.5 overflow-hidden rounded-full bg-white/10">
              <div class="h-full origin-left rounded-full bg-gradient-to-r from-primary to-accent shadow-[0_0_10px_var(--primary)]" :style="{ transform: `scaleX(${progress.total ? progress.done / progress.total : 0})` }" />
            </div>
          </div>
        </div>
      </section>

      <div v-if="needsPretest" role="status" class="mx-auto mb-6 mt-2 flex max-w-[1120px] flex-col gap-3 rounded-2xl border border-accent/30 bg-accent/10 p-4 sm:mx-4 sm:flex-row sm:items-center sm:justify-between md:mx-6 lg:mx-auto">
        <p class="font-semibold">Kerjakan pre-test dulu, ya. Materi terbuka setelah pre-test selesai.</p>
        <BaseButton to="/tes/pre">Kerjakan pre-test</BaseButton>
      </div>

      <!-- RAILS -->
      <div class="mx-auto flex max-w-[1400px] flex-col gap-8 pt-4">
        <MediaRail v-if="continueList.length" title="Lanjutkan belajar">
          <EpisodeCard v-for="m in continueList" :key="m.id" :title="m.title" :summary="m.summary" :meta="`${m.reading_minutes} menit`" :poster-key="m.category" :kicker="poster(m.category).label" :to="`/edukasi/${m.slug}`" />
        </MediaRail>
        <MediaRail v-for="g in byCategory" :key="g.key" :title="g.label">
          <EpisodeCard
            v-for="m in g.items"
            :key="m.id"
            :title="m.title"
            :summary="m.summary"
            :meta="`${m.reading_minutes} menit`"
            :poster-key="m.category"
            :kicker="`Modul ${m.sort_order ?? m.id}`"
            :to="`/edukasi/${m.slug}`"
            :done="m.is_completed === true"
            :locked="needsPretest"
          />
        </MediaRail>
        <MediaRail title="Alat untukmu">
          <EpisodeCard v-for="t in tools" :key="t.to" v-bind="t" />
        </MediaRail>
      </div>
    </template>
  </div>
</template>

<style scoped>
.hero-icon { animation: hero-float 14s ease-in-out infinite alternate; }
@keyframes hero-float { to { transform: translateY(-18px) rotate(-4deg) scale(1.04); } }
</style>
