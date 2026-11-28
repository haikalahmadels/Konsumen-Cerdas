<script setup>
import { computed, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import BaseButton from '@/components/BaseButton.vue'
import ChipGroup from '@/components/ChipGroup.vue'
import EmptyState from '@/components/EmptyState.vue'
import ModuleCard from '@/components/ModuleCard.vue'
import Skeleton from '@/components/Skeleton.vue'
import { getModules } from '@/api/modules'
import { useAuthStore } from '@/stores/auth'
import { useProgressStore } from '@/stores/progress'

const CATEGORIES = [
  { value: null, label: 'Semua' },
  { value: 'hak_konsumen', label: 'Hak Konsumen' },
  { value: 'toko_berisiko', label: 'Toko Berisiko' },
  { value: 'ulasan_palsu', label: 'Ulasan Palsu' },
  { value: 'cara_komplain', label: 'Cara Komplain' },
]

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()
const progressStore = useProgressStore()
if (auth.isAuthenticated && !auth.isAdmin) progressStore.refresh()
// Signed-in participants can browse the list but open modules only after the pre-test (PRD F3).
const needsPretest = computed(() => auth.isAuthenticated && !auth.isAdmin && progressStore.progress?.pretest_done === false)
const modules = ref([])
const status = ref('loading') // loading | ready | error

const category = computed(() => (CATEGORIES.some((c) => c.value && c.value === route.query.kategori) ? route.query.kategori : null))
// Progress is about the whole curriculum, so it is shown only on the unfiltered list.
const progress = computed(() =>
  auth.isAuthenticated && !category.value ? { done: modules.value.filter((m) => m.is_completed).length, total: modules.value.length } : null,
)

async function load() {
  status.value = 'loading'
  try {
    modules.value = await getModules(category.value ? { category: category.value } : undefined)
    status.value = 'ready'
  } catch {
    status.value = 'error'
  }
}
watch(category, load, { immediate: true })

const setCategory = (value) => router.replace({ query: { ...route.query, kategori: value ?? undefined } })
</script>

<template>
  <div class="flex flex-col gap-6">
    <div>
      <h1 class="text-2xl font-extrabold lg:text-[32px] lg:leading-10">Materi Edukasi</h1>
      <p class="mt-1 max-w-[68ch] text-text-muted">Materi singkat tentang hak konsumen, toko berisiko, ulasan palsu, dan cara komplain. Masing-masing bisa dibaca dalam 5 menit.</p>
    </div>

    <div v-if="needsPretest" role="status" class="flex flex-col gap-3 rounded-lg bg-surface-muted p-4 sm:flex-row sm:items-center sm:justify-between">
      <p class="font-semibold">Kerjakan pre-test dulu, ya. Materi terbuka setelah pre-test selesai.</p>
      <BaseButton to="/tes/pre">Kerjakan pre-test</BaseButton>
    </div>

    <div v-if="progress" class="max-w-md">
      <p class="mb-2 text-sm font-semibold">Selesai {{ progress.done }} dari {{ progress.total }} modul</p>
      <div
        role="progressbar"
        :aria-valuenow="progress.done"
        aria-valuemin="0"
        :aria-valuemax="progress.total"
        aria-label="Modul yang sudah selesai"
        class="h-2 overflow-hidden rounded-full bg-border"
      >
        <div class="h-full origin-left rounded-full bg-primary" :style="{ transform: `scaleX(${progress.total ? progress.done / progress.total : 0})` }" />
      </div>
    </div>

    <ChipGroup :model-value="category" :options="CATEGORIES" label="Kategori materi" @update:model-value="setCategory" />

    <div v-if="status === 'loading'" class="grid gap-3 sm:grid-cols-2 md:grid-cols-3">
      <Skeleton v-for="n in 3" :key="n" shape="card" />
    </div>

    <div v-else-if="status === 'error'" class="flex flex-col items-center">
      <EmptyState mood="confused" title="Materi gagal dimuat." description="Periksa koneksi kamu, lalu coba lagi." />
      <BaseButton @click="load">Coba lagi</BaseButton>
    </div>

    <EmptyState v-else-if="!modules.length" title="Belum ada materi di kategori ini." />

    <ul v-else class="grid gap-3 sm:grid-cols-2 md:grid-cols-3">
      <li v-for="(m, i) in modules" :key="m.id" v-reveal="{ delay: i * 60 }">
        <ModuleCard
          :title="m.title"
          :category="m.category"
          :summary="m.summary"
          :reading-minutes="m.reading_minutes"
          :completed="m.is_completed === true"
          :to="`/edukasi/${m.slug}`"
        />
      </li>
    </ul>
  </div>
</template>
