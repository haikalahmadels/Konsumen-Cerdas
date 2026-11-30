<script setup>
import { computed, ref, watch } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import { ArrowLeft, ArrowRight, CircleCheck, Clock } from 'lucide-vue-next'
import BaseButton from '@/components/BaseButton.vue'
import Confetti from '@/components/Confetti.vue'
import EmptyState from '@/components/EmptyState.vue'
import Skeleton from '@/components/Skeleton.vue'
import { completeModule, getModule, getModules } from '@/api/modules'
import { renderMarkdown } from '@/design/markdown'
import { poster } from '@/design/posters'
import { vSplit } from '@/directives/motion'
import { useAuthStore } from '@/stores/auth'
import { useReadingProgress } from '@/composables/useReadingProgress'
import { useToast } from '@/composables/useToast'

const CATEGORY = { hak_konsumen: 'Hak Konsumen', toko_berisiko: 'Toko Berisiko', ulasan_palsu: 'Ulasan Palsu', cara_komplain: 'Cara Komplain' }

const route = useRoute()
const auth = useAuthStore()
const { show } = useToast()
const module = ref(null)
const next = ref(null)
const status = ref('loading') // loading | ready | locked | not-found | error
const done = ref(false)
const busy = ref(false)
const celebrate = ref(0) // bump to replay the confetti once per completion
const article = ref(null)
const progress = useReadingProgress(article)

const html = computed(() => (module.value ? renderMarkdown(module.value.content) : ''))

async function load(slug) {
  status.value = 'loading'
  try {
    module.value = await getModule(slug)
    done.value = module.value.is_completed === true
    status.value = 'ready'
    const list = await getModules().catch(() => [])
    const i = list.findIndex((m) => m.slug === slug)
    next.value = i >= 0 ? (list[i + 1] ?? null) : null
  } catch (err) {
    status.value = err?.code === 'PRETEST_REQUIRED' ? 'locked' : err?.status === 404 ? 'not-found' : 'error'
  }
}
watch(() => route.params.slug, load, { immediate: true })

async function markDone() {
  if (done.value || busy.value) return
  busy.value = true
  try {
    const res = await completeModule(module.value.slug)
    done.value = true
    celebrate.value++
    show({ type: 'success', message: `Modul selesai. ${res.modules_completed} modul sudah kamu selesaikan.` })
  } catch (err) {
    show({ type: 'error', message: err?.message ?? 'Progres gagal disimpan.' })
  } finally {
    busy.value = false
  }
}
</script>

<template>
  <div class="mx-auto w-full max-w-[720px]">
    <div v-if="status === 'ready'" class="fixed inset-x-0 top-0 z-50 h-1" aria-hidden="true">
      <div class="h-full origin-left bg-gradient-to-r from-primary to-accent shadow-[0_0_12px_var(--primary)]" :style="{ transform: `scaleX(${progress})` }" />
    </div>

    <div v-if="status === 'loading'" class="flex flex-col gap-4">
      <Skeleton shape="line" />
      <Skeleton shape="chart" />
    </div>

    <!-- PRD F3: signed-in participants read modules after the pre-test (Kiko moment 5) -->
    <EmptyState
      v-else-if="status === 'locked'"
      mood="ready"
      title="Kerjakan pre-test dulu, ya."
      description="Materi terbuka setelah pre-test selesai, supaya hasil belajarmu bisa diukur."
      action-label="Kerjakan pre-test"
      action-to="/tes/pre"
    />

    <EmptyState
      v-else-if="status === 'not-found'"
      mood="confused"
      title="Materi tidak ditemukan."
      description="Materi ini mungkin sudah dipindah atau dihapus."
      action-label="Lihat semua materi"
      action-to="/edukasi"
    />

    <div v-else-if="status === 'error'" class="flex flex-col items-center">
      <EmptyState mood="confused" title="Materi gagal dimuat." description="Periksa koneksi kamu, lalu coba lagi." />
      <BaseButton @click="load(route.params.slug)">Coba lagi</BaseButton>
    </div>

    <template v-else>
      <RouterLink to="/edukasi" class="inline-flex min-h-11 items-center gap-1.5 text-sm font-semibold text-primary">
        <ArrowLeft :size="16" aria-hidden="true" />Semua materi
      </RouterLink>

      <article ref="article" class="mt-2">
        <header
          class="relative isolate overflow-hidden rounded-3xl border border-white/10 p-6 text-white md:p-8"
          :style="{ background: `radial-gradient(120% 100% at 90% 0%, ${poster(module.category).from}, ${poster(module.category).to})` }"
        >
          <component :is="poster(module.category).icon" :size="200" class="absolute -right-8 -top-6 -z-10 opacity-15" aria-hidden="true" />
          <p class="text-xs font-extrabold uppercase tracking-[.16em] text-white/80">{{ CATEGORY[module.category] ?? module.category }}</p>
          <h1 :key="module.slug" v-split class="mt-2 text-3xl font-extrabold leading-tight tracking-tight lg:text-[40px]">{{ module.title }}</h1>
          <p class="mt-3 inline-flex items-center gap-1.5 text-sm text-white/80"><Clock :size="16" aria-hidden="true" />{{ module.reading_minutes }} menit baca</p>
        </header>
        <!-- eslint-disable-next-line vue/no-v-html -- sanitised by renderMarkdown (markdown-it html:false + DOMPurify) -->
        <div class="prose-kc mt-6" v-html="html" />
      </article>

      <div class="mt-10 flex flex-col gap-3 border-t border-border pt-6 sm:flex-row sm:items-center sm:justify-between">
        <template v-if="auth.isAuthenticated">
          <span class="relative inline-flex">
            <BaseButton :variant="done ? 'secondary' : 'primary'" size="lg" :loading="busy" :aria-pressed="done ? 'true' : 'false'" @click="markDone">
              <CircleCheck v-if="done" :size="18" aria-hidden="true" />{{ done ? 'Sudah selesai' : 'Tandai selesai' }}
            </BaseButton>
            <Confetti v-if="celebrate" :key="celebrate" />
          </span>
        </template>
        <BaseButton v-else variant="secondary" size="lg" :to="`/masuk?redirect=/edukasi/${module.slug}`">Masuk untuk menyimpan progres</BaseButton>

        <RouterLink v-if="next" :to="`/edukasi/${next.slug}`" class="inline-flex min-h-11 items-center gap-1.5 font-semibold text-primary">
          Materi berikutnya: {{ next.title }}<ArrowRight :size="16" aria-hidden="true" />
        </RouterLink>
      </div>
    </template>
  </div>
</template>
