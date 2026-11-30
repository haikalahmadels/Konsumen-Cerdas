<script setup>
import { vReveal } from '@/directives/reveal'
import { onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import BaseButton from '@/components/BaseButton.vue'
import BackLink from '@/components/BackLink.vue'
import EmptyState from '@/components/EmptyState.vue'
import RiskBadge from '@/components/RiskBadge.vue'
import Skeleton from '@/components/Skeleton.vue'
import { getMyAssessments } from '@/api/riskScorer'
import { useToast } from '@/composables/useToast'

const { show } = useToast()
const rows = ref([])
const page = ref(0)
const lastPage = ref(1)
const loading = ref(true)
const busy = ref(false)

const date = (iso) => new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(iso))

async function loadMore() {
  busy.value = true
  try {
    const res = await getMyAssessments({ page: page.value + 1 })
    rows.value = [...rows.value, ...res.data]
    page.value = res.meta.current_page
    lastPage.value = res.meta.last_page
  } catch (err) {
    show({ type: 'error', message: err?.message ?? 'Riwayat gagal dimuat.' })
  } finally {
    busy.value = false
    loading.value = false
  }
}
onMounted(loadMore)
</script>

<template>
  <div class="mx-auto flex w-full max-w-[640px] flex-col gap-4">
    <BackLink to="/akun">Profil</BackLink>
    <h1 class="text-2xl font-extrabold lg:text-[32px] lg:leading-10">Riwayat cek toko</h1>

    <template v-if="loading">
      <Skeleton shape="card" />
      <Skeleton shape="card" />
    </template>

    <EmptyState v-else-if="!rows.length" mood="thinking" title="Belum ada riwayat." description="Hasil cek toko kamu akan tersimpan di sini." action-label="Cek toko" action-to="/cek-toko" />

    <template v-else>
      <ul v-reveal="{ stagger: 50 }" class="flex flex-col gap-3">
        <li v-for="r in rows" :key="r.uuid">
          <RouterLink :to="`/cek-toko/hasil/${r.uuid}`" class="flex flex-col gap-2 rounded-lg bg-surface p-4 shadow-card dark:border dark:border-border sm:flex-row sm:items-center sm:justify-between">
            <div>
              <p class="font-bold">{{ r.store_name || 'Tanpa nama toko' }}</p>
              <p class="text-sm text-text-muted">{{ r.platform.name }} · {{ r.product_category.name }} · {{ date(r.created_at) }}</p>
            </div>
            <RiskBadge :level="r.risk_level" :score="r.total_score" />
          </RouterLink>
        </li>
      </ul>
      <BaseButton v-if="page < lastPage" variant="secondary" :loading="busy" @click="loadMore">Muat lebih banyak</BaseButton>
    </template>
  </div>
</template>
