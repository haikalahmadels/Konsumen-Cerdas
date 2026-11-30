<script setup>
import { vReveal } from '@/directives/reveal'
import { onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { Plus, Trash2 } from 'lucide-vue-next'
import BaseButton from '@/components/BaseButton.vue'
import BackLink from '@/components/BackLink.vue'
import EmptyState from '@/components/EmptyState.vue'
import Skeleton from '@/components/Skeleton.vue'
import { deleteDraft, getDrafts } from '@/api/complaints'
import { useToast } from '@/composables/useToast'

const { show } = useToast()
const rows = ref([])
const page = ref(0)
const lastPage = ref(1)
const loading = ref(true)
const busy = ref(false)
const confirming = ref(null) // draft id waiting for confirmation

const date = (iso) => new Date(iso).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' })

async function fetchPage(reset) {
  busy.value = true
  try {
    const res = await getDrafts({ page: reset ? 1 : page.value + 1 })
    rows.value = reset ? res.data : [...rows.value, ...res.data]
    page.value = res.meta.current_page
    lastPage.value = res.meta.last_page
  } catch (e) {
    show({ type: 'error', message: e?.message ?? 'Draf gagal dimuat.' })
  } finally {
    busy.value = false
    loading.value = false
  }
}
onMounted(() => fetchPage(true))

async function remove(id) {
  busy.value = true
  try {
    await deleteDraft(id)
    rows.value = rows.value.filter((r) => r.id !== id)
    confirming.value = null
    show({ type: 'success', message: 'Draf dihapus.' })
  } catch (e) {
    show({ type: 'error', message: e?.message ?? 'Draf gagal dihapus.' })
  } finally {
    busy.value = false
  }
}
</script>

<template>
  <div class="mx-auto flex w-full max-w-[640px] flex-col gap-6">
    <BackLink to="/akun">Profil</BackLink>
    <div class="flex flex-wrap items-end justify-between gap-3">
      <h1 class="text-2xl font-extrabold lg:text-[32px] lg:leading-10">Draf surat</h1>
      <BaseButton variant="secondary" to="/surat-komplain"><Plus :size="18" aria-hidden="true" />Surat baru</BaseButton>
    </div>
    <p class="text-sm text-text-muted">Draf hanya bisa dilihat olehmu. Hapus draf yang sudah tidak dipakai.</p>

    <Skeleton v-if="loading" shape="card" />
    <EmptyState v-else-if="!rows.length" mood="thinking" action-label="Buat surat" action-to="/surat-komplain" title="Belum ada draf surat." description="Simpan draf dari halaman Surat Komplain supaya bisa dilanjutkan nanti." />

    <template v-else>
      <ol v-reveal="{ stagger: 50 }" class="flex flex-col gap-3">
        <li v-for="d in rows" :key="d.id" class="flex flex-col gap-3 rounded-lg bg-surface p-4 shadow-card dark:border dark:border-border">
          <div class="flex min-w-0 flex-col gap-1">
            <RouterLink :to="`/surat-komplain?draf=${d.id}`" class="font-bold text-primary [overflow-wrap:anywhere] hover:underline">{{ d.title }}</RouterLink>
            <span class="text-sm text-text-muted">
              {{ d.complaint_template.name }} · Diubah {{ date(d.updated_at) }}<template v-if="!d.template_active"> · Template tidak aktif</template>
            </span>
          </div>
          <div v-if="confirming === d.id" role="alert" class="flex flex-wrap items-center gap-2 rounded-md bg-surface-muted p-3 text-sm">
            <span>Hapus draf ini? Isinya tidak bisa dikembalikan.</span>
            <BaseButton data-action="delete-confirm" variant="danger" :loading="busy" @click="remove(d.id)">Ya, hapus</BaseButton>
            <BaseButton variant="ghost" @click="confirming = null">Batal</BaseButton>
          </div>
          <BaseButton v-else data-action="delete" variant="danger-ghost" class="self-start" @click="confirming = d.id"><Trash2 :size="16" aria-hidden="true" />Hapus</BaseButton>
        </li>
      </ol>
      <BaseButton v-if="page < lastPage" variant="secondary" :loading="busy" @click="fetchPage(false)">Muat lebih banyak</BaseButton>
    </template>
  </div>
</template>
