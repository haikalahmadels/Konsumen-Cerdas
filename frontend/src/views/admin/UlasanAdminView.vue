<script setup>
import { vReveal } from '@/directives/reveal'
import { onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { RouterLink } from 'vue-router'
import { Plus } from 'lucide-vue-next'
import BaseButton from '@/components/BaseButton.vue'
import BaseInput from '@/components/BaseInput.vue'
import EmptyState from '@/components/EmptyState.vue'
import Skeleton from '@/components/Skeleton.vue'
import { getAdminReviews } from '@/api/adminReviews'
import { useToast } from '@/composables/useToast'

const { show } = useToast()
const search = ref('')
const kind = ref('') // '' all | '1' fake | '0' real
const rows = ref([])
const page = ref(0)
const lastPage = ref(1)
const loading = ref(true)
const busy = ref(false)

async function fetchPage(reset) {
  busy.value = true
  try {
    const res = await getAdminReviews({ page: reset ? 1 : page.value + 1, search: search.value.trim() || undefined, is_fake: kind.value || undefined })
    rows.value = reset ? res.data : [...rows.value, ...res.data]
    page.value = res.meta.current_page
    lastPage.value = res.meta.last_page
  } catch (e) {
    show({ type: 'error', message: e?.message ?? 'Ulasan gagal dimuat.' })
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
watch(kind, () => fetchPage(true))
onMounted(() => fetchPage(true))
onBeforeUnmount(() => clearTimeout(timer))
</script>

<template>
  <div class="flex max-w-[880px] flex-col gap-6">
    <div class="flex flex-wrap items-end justify-between gap-3">
      <h1 class="text-2xl font-extrabold lg:text-[32px] lg:leading-10">Bank ulasan simulasi</h1>
      <BaseButton to="/admin/ulasan/baru"><Plus :size="18" aria-hidden="true" />Ulasan baru</BaseButton>
    </div>
    <p class="text-sm text-text-muted">Semua nama pengulas, produk, dan toko harus fiktif. Sesi simulasi butuh minimal 5 ulasan palsu dan 5 ulasan asli yang aktif.</p>

    <div class="flex flex-col gap-3 md:flex-row md:items-end">
      <div class="flex-1"><BaseInput id="ulasan-search" v-model="search" label="Cari ulasan atau produk" type="search" autocomplete="off" /></div>
      <div class="flex flex-col gap-1.5">
        <label for="ulasan-kind" class="text-sm font-semibold">Jenis</label>
        <select id="ulasan-kind" v-model="kind" class="min-h-11 rounded-md border border-border bg-surface px-3 text-text">
          <option value="">Semua</option>
          <option value="1">Palsu</option>
          <option value="0">Asli</option>
        </select>
      </div>
    </div>

    <Skeleton v-if="loading" shape="card" />
    <EmptyState v-else-if="!rows.length" title="Tidak ada ulasan yang cocok." />

    <template v-else>
      <ol v-reveal="{ stagger: 50 }" class="flex flex-col gap-3">
        <li v-for="r in rows" :key="r.id">
          <RouterLink :to="`/admin/ulasan/${r.id}`" class="flex flex-col gap-1 rounded-lg bg-surface p-4 shadow-card dark:border dark:border-border">
            <span class="font-bold">{{ r.product_name }}</span>
            <span class="line-clamp-2 text-sm">{{ r.review_text }}</span>
            <span class="text-sm text-text-muted">
              {{ r.is_fake ? 'Palsu' : 'Asli' }} · {{ r.rating }} bintang · {{ r.is_active ? 'Aktif' : 'Nonaktif' }}<template v-if="r.in_use"> · Sudah dijawab</template>
            </span>
          </RouterLink>
        </li>
      </ol>
      <BaseButton v-if="page < lastPage" variant="secondary" :loading="busy" @click="fetchPage(false)">Muat lebih banyak</BaseButton>
    </template>
  </div>
</template>
