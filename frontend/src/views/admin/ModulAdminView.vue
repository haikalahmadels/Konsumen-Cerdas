<script setup>
import { vReveal } from '@/directives/reveal'
import { onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { RouterLink } from 'vue-router'
import { Plus } from 'lucide-vue-next'
import BaseButton from '@/components/BaseButton.vue'
import BaseInput from '@/components/BaseInput.vue'
import EmptyState from '@/components/EmptyState.vue'
import Skeleton from '@/components/Skeleton.vue'
import { getAdminModules } from '@/api/adminModules'
import { useToast } from '@/composables/useToast'

const CATEGORY = { hak_konsumen: 'Hak Konsumen', toko_berisiko: 'Toko Berisiko', ulasan_palsu: 'Ulasan Palsu', cara_komplain: 'Cara Komplain' }

const { show } = useToast()
const search = ref('')
const rows = ref([])
const page = ref(0)
const lastPage = ref(1)
const loading = ref(true)
const busy = ref(false)

async function fetchPage(reset) {
  busy.value = true
  try {
    const res = await getAdminModules({ page: reset ? 1 : page.value + 1, search: search.value.trim() || undefined })
    rows.value = reset ? res.data : [...rows.value, ...res.data]
    page.value = res.meta.current_page
    lastPage.value = res.meta.last_page
  } catch (e) {
    show({ type: 'error', message: e?.message ?? 'Materi gagal dimuat.' })
  } finally {
    busy.value = false
    loading.value = false
  }
}

let timer
watch(search, () => {
  clearTimeout(timer)
  timer = setTimeout(() => fetchPage(true), 300) // debounce typing
})
onMounted(() => fetchPage(true))
onBeforeUnmount(() => clearTimeout(timer))
</script>

<template>
  <div class="flex max-w-[880px] flex-col gap-6">
    <div class="flex flex-wrap items-end justify-between gap-3">
      <h1 class="text-2xl font-extrabold lg:text-[32px] lg:leading-10">Materi edukasi</h1>
      <BaseButton to="/admin/modul/baru"><Plus :size="18" aria-hidden="true" />Materi baru</BaseButton>
    </div>

    <BaseInput id="modul-search" v-model="search" label="Cari materi" type="search" autocomplete="off" />

    <Skeleton v-if="loading" shape="card" />
    <EmptyState v-else-if="!rows.length" title="Tidak ada materi yang cocok." />

    <template v-else>
      <ul v-reveal="{ stagger: 50 }" class="flex flex-col gap-3">
        <li v-for="m in rows" :key="m.id">
          <RouterLink :to="`/admin/modul/${m.id}`" class="flex flex-col gap-1 rounded-lg bg-surface p-4 shadow-card dark:border dark:border-border">
            <span class="font-bold">{{ m.title }}</span>
            <span class="text-sm text-text-muted">
              {{ CATEGORY[m.category] ?? m.category }} · {{ m.reading_minutes }} menit · {{ m.is_published ? 'Tampil' : 'Disembunyikan' }}
            </span>
          </RouterLink>
        </li>
      </ul>
      <BaseButton v-if="page < lastPage" variant="secondary" :loading="busy" @click="fetchPage(false)">Muat lebih banyak</BaseButton>
    </template>
  </div>
</template>
