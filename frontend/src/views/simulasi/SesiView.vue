<script setup>
import { computed, nextTick, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import { ArrowRight, BadgeCheck, CircleCheck, CircleX, ShieldAlert } from 'lucide-vue-next'
import { answerReview, getSimulation } from '@/api/simulation'
import BaseButton from '@/components/BaseButton.vue'
import EmptyState from '@/components/EmptyState.vue'
import KikoMascot from '@/components/KikoMascot.vue'
import RedFlagChips from '@/components/RedFlagChips.vue'
import ReviewCard from '@/components/ReviewCard.vue'
import Skeleton from '@/components/Skeleton.vue'
import StepProgress from '@/components/StepProgress.vue'

const route = useRoute()
const uuid = route.params.uuid
const status = ref('loading') // loading | playing | finished | not-found | error
const session = ref(null)
const index = ref(0)
const pending = ref(false)
const error = ref('')
const nextWrap = ref(null)
const cardHeading = ref(null)
const announcement = ref('') // lives in an always-present status region, so screen readers read each result
const notice = ref('')

async function load() {
  status.value = 'loading'
  try {
    session.value = await getSimulation(uuid)
    const open = session.value.items.findIndex((i) => i.result === null)
    index.value = open === -1 ? session.value.items.length - 1 : open
    status.value = session.value.is_finished ? 'finished' : 'playing'
  } catch (err) {
    status.value = err?.status === 404 ? 'not-found' : 'error'
  }
}
onMounted(load)

const item = computed(() => session.value?.items[index.value])
const isLast = computed(() => index.value === session.value.items.length - 1)

async function answer(isFake) {
  if (pending.value) return
  pending.value = true
  error.value = ''
  try {
    const res = await answerReview(uuid, item.value.position, isFake)
    item.value.result = { answer_is_fake: isFake, is_correct: res.is_correct, is_fake: res.is_fake, red_flags: res.red_flags, explanation: res.explanation }
    session.value.answered_count = res.answered_count
    session.value.correct_count = res.correct_count
    session.value.is_finished = res.is_finished
    announcement.value = `${res.is_correct ? 'Benar' : 'Belum tepat'}. Ulasan ini ${res.is_fake ? 'palsu' : 'asli'}.`
    await nextTick()
    nextWrap.value?.querySelector('button')?.focus()
  } catch (err) {
    if (err?.code === 'ITEM_ALREADY_ANSWERED') {
      // answered in another tab: resync and say why the review changed
      await load()
      notice.value = 'Ulasan tadi sudah dijawab di tab lain, jadi kamu lanjut ke ulasan berikutnya.'
      return
    }
    error.value = err?.message ?? 'Jawaban gagal dikirim. Coba lagi.'
  } finally {
    pending.value = false
  }
}

async function next() {
  announcement.value = ''
  notice.value = ''
  if (isLast.value) return load() // the summary (missed flags, modules) comes from the server
  index.value++
  await nextTick()
  cardHeading.value?.focus() // the focused "next" button is gone; land keyboard users on the new review
}

const proud = computed(() => session.value?.correct_count >= 8)
</script>

<template>
  <div class="mx-auto flex w-full max-w-[640px] flex-col gap-4">
    <p role="status" aria-atomic="true" class="sr-only">{{ announcement }}</p>
    <div v-if="status === 'loading'" class="flex flex-col gap-4"><Skeleton /><Skeleton shape="card" /></div>

    <EmptyState v-else-if="status === 'not-found'" mood="confused" title="Sesi tidak ditemukan." description="Tautan sesi ini salah atau sudah tidak berlaku." action-label="Mulai sesi baru" action-to="/simulasi" />
    <template v-else-if="status === 'error'">
      <EmptyState mood="confused" title="Sesi gagal dimuat." description="Periksa koneksi kamu, lalu coba lagi." />
      <BaseButton variant="secondary" class="self-center" @click="load">Coba lagi</BaseButton>
    </template>

    <template v-else-if="status === 'playing'">
      <h1 class="sr-only">Simulasi ulasan palsu</h1>
      <div class="flex items-end justify-between gap-3">
        <StepProgress class="flex-1" label="Ulasan" :current="index + 1" :total="session.total_items" />
        <p class="shrink-0 pb-3 text-sm font-semibold text-text-muted">Benar: {{ session.correct_count }}</p>
      </div>

      <h2 ref="cardHeading" tabindex="-1" class="sr-only">Ulasan {{ index + 1 }} dari {{ session.total_items }}</h2>
      <p v-if="notice" class="rounded-md bg-surface-muted p-3 text-sm">{{ notice }}</p>
      <ReviewCard :key="item.position" :review="item" />

      <template v-if="!item.result">
        <p class="font-semibold">Menurutmu ulasan ini asli atau palsu?</p>
        <div class="grid grid-cols-2 gap-3">
          <BaseButton variant="secondary" size="lg" :disabled="pending" @click="answer(false)">
            <BadgeCheck :size="20" aria-hidden="true" />Asli
          </BaseButton>
          <BaseButton variant="secondary" size="lg" :disabled="pending" @click="answer(true)">
            <ShieldAlert :size="20" aria-hidden="true" />Palsu
          </BaseButton>
        </div>
        <p v-if="error" role="alert" class="text-sm font-semibold text-error">{{ error }}</p>
      </template>

      <template v-else>
        <section class="flex flex-col gap-3 rounded-lg bg-surface p-5 shadow-card dark:border dark:border-border">
          <p class="flex items-center gap-2 text-lg font-bold" :class="item.result.is_correct ? 'text-risk-low' : 'text-risk-high'">
            <component :is="item.result.is_correct ? CircleCheck : CircleX" :size="22" aria-hidden="true" />
            {{ item.result.is_correct ? 'Benar' : 'Belum tepat' }}
          </p>
          <p class="font-semibold">Ulasan ini {{ item.result.is_fake ? 'palsu' : 'asli' }}.</p>
          <p class="text-text-muted">{{ item.result.explanation }}</p>
          <div v-if="item.result.red_flags.length" class="flex flex-col gap-2">
            <p class="text-sm font-semibold">Tanda bahaya di ulasan ini</p>
            <RedFlagChips :flags="item.result.red_flags" />
          </div>
        </section>
        <div ref="nextWrap">
          <BaseButton size="lg" block @click="next">
            {{ isLast ? 'Lihat hasil' : 'Ulasan berikutnya' }}<ArrowRight :size="20" aria-hidden="true" />
          </BaseButton>
        </div>
      </template>
    </template>

    <template v-else-if="status === 'finished'">
      <!-- Kiko moment: the end of a practice session (DESIGN_SYSTEM §8.1) -->
      <section class="flex flex-col items-center gap-3 rounded-lg bg-surface p-6 text-center shadow-card dark:border dark:border-border">
        <KikoMascot :mood="proud ? 'proud' : 'encourage'" :size="80" />
        <h1 class="text-2xl font-extrabold">{{ session.correct_count }} dari {{ session.total_items }} benar</h1>
        <p class="text-text-muted">
          {{ proud ? 'Jeli sekali! Kamu sudah bisa membedakan sebagian besar ulasan palsu.' : 'Tidak apa-apa, ulasan palsu memang sering meyakinkan. Lihat tanda yang terlewat di bawah.' }}
        </p>
      </section>

      <section v-if="session.missed_red_flags.length" class="flex flex-col gap-3 rounded-lg bg-surface p-5 shadow-card dark:border dark:border-border">
        <h2 class="text-lg font-bold">Tanda bahaya yang paling sering terlewat</h2>
        <ul class="flex flex-col gap-2">
          <li v-for="f in session.missed_red_flags" :key="f.tag" class="flex items-baseline justify-between gap-3">
            <span class="font-semibold">{{ f.label }}</span>
            <span class="shrink-0 text-sm text-text-muted">{{ f.missed }} kali terlewat</span>
          </li>
        </ul>
      </section>

      <section v-if="session.recommended_modules.length" class="flex flex-col gap-3">
        <h2 class="text-lg font-bold">Pelajari lagi</h2>
        <RouterLink
          v-for="m in session.recommended_modules"
          :key="m.slug"
          :to="`/edukasi/${m.slug}`"
          class="flex min-h-11 items-center justify-between gap-3 rounded-lg bg-surface p-4 font-semibold shadow-card hover:bg-surface-muted dark:border dark:border-border"
        >
          {{ m.title }}<ArrowRight :size="20" class="shrink-0 text-primary" aria-hidden="true" />
        </RouterLink>
      </section>

      <BaseButton variant="secondary" to="/simulasi" class="self-center">Coba sesi baru</BaseButton>
    </template>
  </div>
</template>
