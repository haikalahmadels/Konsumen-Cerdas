<script setup>
import { vReveal } from '@/directives/reveal'
import { onMounted, ref } from 'vue'
import { Plus } from 'lucide-vue-next'
import BaseButton from '@/components/BaseButton.vue'
import BackLink from '@/components/BackLink.vue'
import EmptyState from '@/components/EmptyState.vue'
import Skeleton from '@/components/Skeleton.vue'
import { getMyReports, REPORT_STATUS, rupiah } from '@/api/reports'
import { useToast } from '@/composables/useToast'

const { show } = useToast()
const rows = ref([])
const page = ref(0)
const lastPage = ref(1)
const loading = ref(true)
const busy = ref(false)

const date = (iso) => new Date(iso).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' })
const badge = { pending: 'bg-surface-muted text-text', approved: 'bg-primary text-on-primary', rejected: 'border border-error text-error' }

async function fetchPage(reset) {
  busy.value = true
  try {
    const res = await getMyReports({ page: reset ? 1 : page.value + 1 })
    rows.value = reset ? res.data : [...rows.value, ...res.data]
    page.value = res.meta.current_page
    lastPage.value = res.meta.last_page
  } catch (e) {
    show({ type: 'error', message: e?.message ?? 'Laporan gagal dimuat.' })
  } finally {
    busy.value = false
    loading.value = false
  }
}
onMounted(() => fetchPage(true))
</script>

<template>
  <div class="mx-auto flex w-full max-w-[640px] flex-col gap-6">
    <BackLink to="/akun">Profil</BackLink>
    <div class="flex flex-wrap items-end justify-between gap-3">
      <h1 class="text-2xl font-extrabold lg:text-[32px] lg:leading-10">Laporan saya</h1>
      <BaseButton variant="secondary" to="/lapor"><Plus :size="18" aria-hidden="true" />Laporan baru</BaseButton>
    </div>
    <p class="text-sm text-text-muted">Laporan yang disetujui admin ikut dihitung di statistik publik, tanpa nama toko dan tanpa namamu.</p>

    <Skeleton v-if="loading" shape="card" />
    <EmptyState v-else-if="!rows.length" mood="thinking" action-label="Buat laporan" action-to="/lapor" title="Belum ada laporan." description="Kalau kamu pernah tertipu, laporkan modusnya supaya orang lain waspada." />

    <template v-else>
      <ol v-reveal="{ stagger: 50 }" class="flex flex-col gap-3">
        <li v-for="r in rows" :key="r.id" class="flex flex-col gap-2 rounded-lg bg-surface p-4 shadow-card dark:border dark:border-border">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <span class="font-bold">{{ r.fraud_mode.name }}</span>
            <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="badge[r.status]">{{ REPORT_STATUS[r.status] }}</span>
          </div>
          <span class="text-sm text-text-muted">
            {{ r.platform.name }} · {{ r.product_category.name }} · {{ date(r.created_at) }}<template v-if="r.loss_amount !== null"> · {{ rupiah(r.loss_amount) }}</template>
          </span>
          <p class="line-clamp-3 text-sm [overflow-wrap:anywhere]">{{ r.chronology }}</p>
          <p v-if="r.store_name" class="text-xs text-text-muted [overflow-wrap:anywhere]">Nama toko (hanya kamu dan admin): {{ r.store_name }}</p>
          <p v-if="r.admin_note" class="rounded-md bg-surface-muted p-2 text-sm"><span class="font-semibold">Catatan admin:</span> {{ r.admin_note }}</p>
        </li>
      </ol>
      <BaseButton v-if="page < lastPage" variant="secondary" :loading="busy" @click="fetchPage(false)">Muat lebih banyak</BaseButton>
    </template>
  </div>
</template>
