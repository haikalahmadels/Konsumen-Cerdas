<script setup>
import { computed } from 'vue'
import { Check, Copy, Download } from 'lucide-vue-next'
import BaseButton from '@/components/BaseButton.vue'
import Skeleton from '@/components/Skeleton.vue'
import { useToast } from '@/composables/useToast'

const props = defineProps({
  letter: { type: Object, default: null }, // { subject, body, disclaimer, missing_placeholders }
  loading: { type: Boolean, default: false },
  error: { type: String, default: '' },
  pdfBusy: { type: Boolean, default: false },
  pdfDone: { type: Boolean, default: false },
})
defineEmits(['pdf'])
const { show } = useToast()

const missing = computed(() => props.letter?.missing_placeholders.length ?? 0)

// the copied text is the whole letter, disclaimer included (PRD F6)
async function copy() {
  const l = props.letter
  try {
    await navigator.clipboard.writeText(`Perihal: ${l.subject}\n\n${l.body}\n\n${l.disclaimer}`)
    show({ type: 'success', message: 'Surat disalin.' })
  } catch {
    show({ type: 'error', message: 'Surat gagal disalin. Pilih teksnya lalu salin manual.' })
  }
}
</script>

<template>
  <section aria-labelledby="preview-heading" class="flex flex-col gap-4 rounded-lg bg-surface p-4 shadow-card md:p-5 dark:border dark:border-border">
    <div class="flex flex-wrap items-baseline justify-between gap-2">
      <h2 id="preview-heading" tabindex="-1" class="text-lg font-bold outline-none">Pratinjau surat</h2>
      <p role="status" aria-atomic="true" class="text-sm font-semibold" :class="missing ? 'text-text-muted' : 'text-primary'">
        <template v-if="letter">{{ missing ? `${missing} isian belum diisi` : 'Semua isian sudah diisi' }}</template>
      </p>
    </div>

    <p v-if="error" class="text-sm font-semibold text-error">{{ error }}</p>
    <div v-if="!letter" class="flex flex-col gap-2" aria-hidden="true">
      <Skeleton shape="line" />
      <Skeleton shape="card" />
    </div>
    <article v-else class="paper max-h-[60vh] overflow-y-auto rounded-md p-5 text-sm leading-relaxed lg:max-h-[calc(100vh-280px)]" :aria-busy="loading ? 'true' : undefined">
      <p class="mb-3 font-bold [overflow-wrap:anywhere]">Perihal: {{ letter.subject }}</p>
      <p class="whitespace-pre-wrap [overflow-wrap:anywhere]">{{ letter.body }}</p>
      <p class="mt-4 border-t border-border pt-3 text-xs font-semibold text-text-muted">{{ letter.disclaimer }}</p>
    </article>

    <div class="flex flex-col gap-2 sm:flex-row">
      <BaseButton data-action="copy" variant="secondary" :disabled="!letter" @click="copy"><Copy :size="18" aria-hidden="true" />Salin surat</BaseButton>
      <BaseButton data-action="pdf" :disabled="!letter" :loading="pdfBusy" @click="$emit('pdf')"><component :is="pdfDone ? Check : Download" :size="18" aria-hidden="true" :class="pdfDone ? 'kc-pop' : ''" />{{ pdfDone ? 'PDF diunduh' : 'Unduh PDF' }}</BaseButton>
    </div>
    <p v-if="missing" class="text-xs text-text-muted">Isian kosong tampil sebagai [belum diisi]. Lengkapi dulu sebelum mengirim surat.</p>
  </section>
</template>
