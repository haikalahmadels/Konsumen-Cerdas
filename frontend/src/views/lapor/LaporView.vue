<script setup>
import { computed, nextTick, onMounted, reactive, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { CircleAlert, CircleCheck } from 'lucide-vue-next'
import BaseButton from '@/components/BaseButton.vue'
import BaseInput from '@/components/BaseInput.vue'
import EmptyState from '@/components/EmptyState.vue'
import FormErrorSummary from '@/components/FormErrorSummary.vue'
import OptionGroup from '@/components/OptionGroup.vue'
import Skeleton from '@/components/Skeleton.vue'
import { createReport, getFraudModes } from '@/api/reports'
import { getCategories, getPlatforms } from '@/api/riskScorer'
import { useToast } from '@/composables/useToast'

const MIN = 30
const MAX = 1000

const { show } = useToast()
const status = ref('loading') // loading | ready | error | sent
const platforms = ref([])
const categories = ref([])
const modes = ref([])
const empty = () => ({ platform_id: null, product_category_id: null, fraud_mode_id: null, chronology: '', loss: '', store_name: '' })
const form = reactive(empty())
const errors = ref({})
const serverError = ref('')
const busy = ref(false)
const summary = ref(null)
const sent = ref(null)
const fieldIds = { platform_id: 'lapor-platform', product_category_id: 'lapor-category', fraud_mode_id: 'lapor-mode', chronology: 'lapor-chronology', loss_amount: 'lapor-loss', store_name: 'lapor-store' }
const err = (f) => errors.value[f]?.[0] ?? ''

const toOptions = (rows) => rows.map((r) => ({ value: r.id, label: r.name }))
const mode = computed(() => modes.value.find((m) => m.id === form.fraud_mode_id))
const chronoLength = computed(() => form.chronology.trim().length)
// whole rupiah: "Rp 350.000,00" → 350000 (dots group thousands, a comma starts the decimals)
const loss = computed(() => {
  const digits = form.loss.split(',')[0].replace(/\D/g, '')
  return digits === '' ? null : Number(digits)
})

async function load() {
  status.value = 'loading'
  try {
    ;[platforms.value, categories.value, modes.value] = await Promise.all([getPlatforms(), getCategories(), getFraudModes()])
    status.value = 'ready'
  } catch (e) {
    status.value = 'error'
    show({ type: 'error', message: e?.message ?? 'Form laporan gagal dimuat.' })
  }
}
onMounted(load)

// Same rules as the API, checked first so the message comes without a round trip.
function clientErrors() {
  const e = {}
  if (!form.platform_id) e.platform_id = ['Pilih platform.']
  if (!form.product_category_id) e.product_category_id = ['Pilih kategori produk.']
  if (!form.fraud_mode_id) e.fraud_mode_id = ['Pilih modus penipuan.']
  if (chronoLength.value < MIN) e.chronology = ['Kronologi minimal 30 karakter.']
  else if (chronoLength.value > MAX) e.chronology = ['Kronologi maksimal 1.000 karakter.']
  if (loss.value !== null && loss.value > 999999999) e.loss_amount = ['Perkiraan kerugian terlalu besar.']
  return e
}

async function showErrors(e) {
  errors.value = e
  await nextTick()
  summary.value?.focus()
}

async function submit() {
  if (busy.value) return
  serverError.value = ''
  const e = clientErrors()
  if (Object.keys(e).length) return showErrors(e)
  errors.value = {}
  busy.value = true
  try {
    sent.value = await createReport({
      platform_id: form.platform_id,
      product_category_id: form.product_category_id,
      fraud_mode_id: form.fraud_mode_id,
      chronology: form.chronology.trim(),
      loss_amount: loss.value,
      store_name: form.store_name.trim() || null,
    })
    status.value = 'sent'
    show({ type: 'success', message: 'Laporan terkirim.' })
  } catch (ex) {
    if (ex?.status === 422) await showErrors(ex.errors ?? {})
    else serverError.value = ex?.message ?? 'Laporan gagal dikirim.'
  } finally {
    busy.value = false
  }
}

function again() {
  Object.assign(form, empty())
  sent.value = null
  status.value = 'ready'
}

const textarea = 'min-h-36 w-full rounded-md border bg-surface px-3 py-2 text-base text-text hover:border-primary-soft'
</script>

<template>
  <div class="mx-auto w-full max-w-[640px]">
    <div v-if="status === 'loading'" class="flex flex-col gap-4">
      <Skeleton shape="line" />
      <Skeleton shape="card" />
    </div>

    <div v-else-if="status === 'error'" class="flex flex-col items-center">
      <EmptyState mood="confused" title="Form laporan gagal dimuat." description="Periksa koneksi kamu, lalu coba lagi." />
      <BaseButton @click="load">Coba lagi</BaseButton>
    </div>

    <section v-else-if="status === 'sent'" class="flex flex-col gap-4" aria-labelledby="lapor-done">
      <h1 id="lapor-done" class="flex items-center gap-2 text-2xl font-extrabold lg:text-[32px] lg:leading-10">
        <CircleCheck :size="28" class="shrink-0 text-primary" aria-hidden="true" />Laporan terkirim
      </h1>
      <p>{{ sent.message }}</p>
      <div class="flex flex-col gap-2 sm:flex-row">
        <BaseButton to="/akun/laporan">Lihat laporan saya</BaseButton>
        <BaseButton variant="secondary" @click="again">Kirim laporan lain</BaseButton>
      </div>
    </section>

    <form v-else class="flex flex-col gap-6" novalidate @submit.prevent="submit">
      <div>
        <h1 class="text-2xl font-extrabold lg:text-[32px] lg:leading-10">Laporkan penipuan</h1>
        <p class="mt-1 text-text-muted">Ceritakan modus yang kamu alami supaya orang lain lebih waspada. Laporan ditinjau admin dulu, dan hanya angka ringkasnya yang tampil di statistik.</p>
      </div>

      <FormErrorSummary ref="summary" :errors="errors" :field-ids="fieldIds" />
      <p v-if="serverError" role="alert" class="flex items-start gap-1.5 rounded-md bg-surface-muted p-3 text-sm font-semibold text-error">
        <CircleAlert :size="16" class="mt-0.5 shrink-0" aria-hidden="true" />{{ serverError }}
      </p>

      <div class="grid gap-6 md:grid-cols-2">
        <div id="lapor-platform" tabindex="-1">
          <p class="mb-2 text-sm font-semibold">Di mana kamu bertransaksi?</p>
          <OptionGroup v-model="form.platform_id" name="platform" label="Di mana kamu bertransaksi?" :options="toOptions(platforms)" />
        </div>
        <div id="lapor-category" tabindex="-1">
          <p class="mb-2 text-sm font-semibold">Kategori produk</p>
          <OptionGroup v-model="form.product_category_id" name="category" label="Kategori produk" :options="toOptions(categories)" />
        </div>
      </div>
      <div id="lapor-mode" tabindex="-1">
        <p class="mb-2 text-sm font-semibold">Modus penipuan</p>
        <OptionGroup v-model="form.fraud_mode_id" name="mode" label="Modus penipuan" :options="toOptions(modes)" />
        <p v-if="mode?.description" class="mt-2 text-sm text-text-muted">{{ mode.description }}</p>
      </div>

      <div class="flex flex-col gap-1.5">
        <label for="lapor-chronology" class="text-sm font-semibold">Kronologi</label>
        <textarea
          id="lapor-chronology"
          v-model="form.chronology"
          rows="6"
          :maxlength="MAX"
          :aria-invalid="err('chronology') ? 'true' : undefined"
          aria-describedby="lapor-chronology-hint"
          :class="[textarea, err('chronology') ? 'border-error' : 'border-border']"
        />
        <p id="lapor-chronology-hint" class="flex justify-between gap-3 text-[13px] text-text-muted">
          <span>Urutkan dari awal sampai akhir, minimal 30 karakter. Jangan tulis data pribadi orang lain.</span>
          <span class="shrink-0 tabular-nums">{{ chronoLength.toLocaleString('id-ID') }}/1.000</span>
        </p>
      </div>

      <BaseInput id="lapor-loss" v-model="form.loss" label="Perkiraan kerugian (Rp)" hint="Tidak wajib. Angka saja, contoh: 350000." inputmode="numeric" autocomplete="off" :error="err('loss_amount')" />
      <BaseInput id="lapor-store" v-model="form.store_name" label="Nama toko" hint="Tidak wajib. Hanya terlihat oleh admin." maxlength="150" autocomplete="off" :error="err('store_name')" />

      <BaseButton type="submit" size="lg" :loading="busy" class="self-start">Kirim laporan</BaseButton>
      <p class="text-xs text-text-muted">Maksimal 5 laporan per hari. Lihat status laporanmu di <RouterLink to="/akun/laporan" class="-my-3 inline-block py-3 font-semibold text-primary hover:underline">Laporan saya</RouterLink>.</p>
    </form>
  </div>
</template>
