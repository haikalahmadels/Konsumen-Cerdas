<script setup>
import { vReveal } from '@/directives/reveal'
import { onMounted, ref, watch } from 'vue'
import { Check, CircleAlert, X } from 'lucide-vue-next'
import BaseButton from '@/components/BaseButton.vue'
import EmptyState from '@/components/EmptyState.vue'
import Skeleton from '@/components/Skeleton.vue'
import { getAdminReports, moderateReport, REPORT_STATUS, rupiah } from '@/api/reports'
import { useToast } from '@/composables/useToast'

const { show } = useToast()
const status = ref('pending')
const rows = ref([])
const page = ref(0)
const lastPage = ref(1)
const loading = ref(true)
const busy = ref(false)
const rejecting = ref(null) // report id whose note field is open
const note = ref('')
const noteError = ref('')
const acting = ref(null)

const date = (iso) => new Date(iso).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' })

async function fetchPage(reset) {
  busy.value = true
  try {
    const res = await getAdminReports({ status: status.value, page: reset ? 1 : page.value + 1 })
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
watch(status, () => {
  rejecting.value = null
  fetchPage(true)
})
onMounted(() => fetchPage(true))

function openReject(id) {
  rejecting.value = id
  note.value = ''
  noteError.value = ''
}

async function moderate(r, next) {
  const adminNote = note.value.trim()
  if (next === 'rejected' && !adminNote) {
    noteError.value = 'Tulis alasan penolakan.'
    return
  }
  acting.value = r.id
  try {
    await moderateReport(r.id, { status: next, admin_note: next === 'rejected' ? adminNote : null })
    rows.value = rows.value.filter((x) => x.id !== r.id) // it no longer belongs to this status view
    rejecting.value = null
    show({ type: 'success', message: next === 'approved' ? 'Laporan disetujui.' : 'Laporan ditolak.' })
  } catch (e) {
    noteError.value = e?.errors?.admin_note?.[0] ?? ''
    show({ type: 'error', message: e?.message ?? 'Moderasi gagal disimpan.' })
  } finally {
    acting.value = null
  }
}
</script>

<template>
  <div class="flex max-w-[880px] flex-col gap-6">
    <h1 class="text-2xl font-extrabold lg:text-[32px] lg:leading-10">Moderasi laporan</h1>
    <p class="text-sm text-text-muted">Hanya laporan yang disetujui yang masuk statistik publik, tanpa nama toko dan nama pelapor. Tolak laporan yang tidak jelas, berisi data pribadi, atau menuduh tanpa kronologi.</p>

    <div class="flex flex-col gap-1.5 self-start">
      <label for="laporan-status" class="text-sm font-semibold">Status</label>
      <select id="laporan-status" v-model="status" class="min-h-11 rounded-md border border-border bg-surface px-3 text-text">
        <option v-for="(label, value) in REPORT_STATUS" :key="value" :value="value">{{ label }}</option>
      </select>
    </div>

    <Skeleton v-if="loading" shape="card" />
    <EmptyState v-else-if="!rows.length" title="Tidak ada laporan di sini." />

    <template v-else>
      <ol v-reveal="{ stagger: 50 }" class="flex flex-col gap-3">
        <li v-for="r in rows" :key="r.id" class="flex flex-col gap-3 rounded-lg bg-surface p-4 shadow-card dark:border dark:border-border">
          <div class="flex flex-col gap-1">
            <span class="font-bold">{{ r.fraud_mode.name }}<span v-if="r.is_seed" class="ml-2 text-xs font-semibold text-text-muted">data contoh</span></span>
            <span class="text-sm text-text-muted">
              {{ r.platform.name }} · {{ r.product_category.name }} · {{ date(r.created_at) }} · oleh {{ r.user?.name ?? 'akun terhapus' }}<template v-if="r.loss_amount !== null"> · {{ rupiah(r.loss_amount) }}</template>
            </span>
          </div>
          <p class="text-sm whitespace-pre-line [overflow-wrap:anywhere]">{{ r.chronology }}</p>
          <p v-if="r.store_name" class="text-sm [overflow-wrap:anywhere]"><span class="font-semibold">Nama toko (hanya admin):</span> {{ r.store_name }}</p>
          <p v-if="r.admin_note" class="rounded-md bg-surface-muted p-2 text-sm"><span class="font-semibold">Catatan:</span> {{ r.admin_note }}</p>

          <div v-if="rejecting === r.id" class="flex flex-col gap-2">
            <label :for="`laporan-note-${r.id}`" class="text-sm font-semibold">Alasan penolakan</label>
            <textarea
              :id="`laporan-note-${r.id}`"
              v-model="note"
              rows="2"
              maxlength="500"
              :aria-invalid="noteError ? 'true' : undefined"
              :aria-describedby="noteError ? `laporan-note-${r.id}-error` : undefined"
              class="rounded-md border bg-surface px-3 py-2 text-text"
              :class="noteError ? 'border-error' : 'border-border'"
            />
            <p v-if="noteError" :id="`laporan-note-${r.id}-error`" class="flex items-start gap-1.5 text-[13px] font-semibold text-error">
              <CircleAlert :size="16" class="mt-0.5 shrink-0" aria-hidden="true" />{{ noteError }}
            </p>
            <div class="flex flex-wrap gap-2">
              <BaseButton data-action="reject-confirm" variant="danger" :loading="acting === r.id" @click="moderate(r, 'rejected')">Tolak laporan</BaseButton>
              <BaseButton variant="ghost" @click="rejecting = null">Batal</BaseButton>
            </div>
          </div>
          <div v-else class="flex flex-wrap gap-2">
            <BaseButton v-if="r.status !== 'approved'" data-action="approve" :loading="acting === r.id" @click="moderate(r, 'approved')"><Check :size="18" aria-hidden="true" />Setujui</BaseButton>
            <BaseButton v-if="r.status !== 'rejected'" data-action="reject" variant="danger-ghost" @click="openReject(r.id)"><X :size="18" aria-hidden="true" />Tolak</BaseButton>
          </div>
        </li>
      </ol>
      <BaseButton v-if="page < lastPage" variant="secondary" :loading="busy" @click="fetchPage(false)">Muat lebih banyak</BaseButton>
    </template>
  </div>
</template>
