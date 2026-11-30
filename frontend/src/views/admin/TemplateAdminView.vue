<script setup>
import { vReveal } from '@/directives/reveal'
import { onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { RouterLink } from 'vue-router'
import { Plus } from 'lucide-vue-next'
import BaseButton from '@/components/BaseButton.vue'
import BaseInput from '@/components/BaseInput.vue'
import EmptyState from '@/components/EmptyState.vue'
import Skeleton from '@/components/Skeleton.vue'
import { getAdminTemplates } from '@/api/complaints'
import { TARGET_LABELS } from '@/composables/placeholderFields'
import { useToast } from '@/composables/useToast'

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
    const res = await getAdminTemplates({ page: reset ? 1 : page.value + 1, search: search.value.trim() || undefined })
    rows.value = reset ? res.data : [...rows.value, ...res.data]
    page.value = res.meta.current_page
    lastPage.value = res.meta.last_page
  } catch (e) {
    show({ type: 'error', message: e?.message ?? 'Template gagal dimuat.' })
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
      <h1 class="text-2xl font-extrabold lg:text-[32px] lg:leading-10">Template surat</h1>
      <BaseButton to="/admin/template-surat/baru"><Plus :size="18" aria-hidden="true" />Template baru</BaseButton>
    </div>
    <p class="text-sm text-text-muted">Rujukan pasal UU No. 8 Tahun 1999 di setiap template perlu diverifikasi tim bersama dosen sebelum dipakai peserta.</p>

    <BaseInput id="template-search" v-model="search" label="Cari nama atau isi template" type="search" autocomplete="off" />

    <Skeleton v-if="loading" shape="card" />
    <EmptyState v-else-if="!rows.length" title="Tidak ada template yang cocok." />

    <template v-else>
      <ol v-reveal="{ stagger: 50 }" class="flex flex-col gap-3">
        <li v-for="t in rows" :key="t.id">
          <RouterLink :to="`/admin/template-surat/${t.id}`" class="flex flex-col gap-1 rounded-lg bg-surface p-4 shadow-card dark:border dark:border-border">
            <span class="font-bold">{{ t.name }}</span>
            <span class="text-sm text-text-muted">
              {{ TARGET_LABELS[t.target] }} · {{ t.placeholders.length }} isian · {{ t.is_active ? 'Aktif' : 'Nonaktif' }}
            </span>
          </RouterLink>
        </li>
      </ol>
      <BaseButton v-if="page < lastPage" variant="secondary" :loading="busy" @click="fetchPage(false)">Muat lebih banyak</BaseButton>
    </template>
  </div>
</template>
