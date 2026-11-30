<script setup>
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import { CircleCheck, CircleDot, Lock } from 'lucide-vue-next'
import BaseButton from './BaseButton.vue'

// Evaluation steps from GET /me/progress (PRD Alur B). State is shown with icon + text, never colour alone.
const props = defineProps({ progress: { type: Object, required: true } })

const steps = computed(() => {
  const p = props.progress
  const middle = (done) => (done ? 'done' : p.pretest_done ? 'current' : 'locked')
  const afterPretest = 'Terbuka setelah pre-test'
  const afterPrevious = 'Terbuka setelah langkah sebelumnya'
  const list = [
    { key: 'pre', title: 'Pre-test', detail: null, state: p.pretest_done ? 'done' : 'current', to: '/tes/pre' },
    { key: 'modules', title: 'Baca 3 modul edukasi', detail: `${p.modules_completed} dari ${p.modules_required}`, state: middle(p.modules_completed >= p.modules_required), to: '/edukasi', waits: afterPretest },
    { key: 'assessment', title: 'Cek 1 toko', detail: null, state: middle(p.assessments_count >= 1), to: '/cek-toko', waits: afterPretest },
  ]
  if (p.simulation_done !== null && p.simulation_done !== undefined) {
    list.push({ key: 'simulation', title: 'Simulasi ulasan', detail: null, state: middle(p.simulation_done), to: '/simulasi', waits: afterPretest })
  }
  list.push(
    { key: 'post', title: 'Post-test', detail: null, state: p.posttest_done ? 'done' : p.posttest_unlocked ? 'current' : 'locked', to: '/tes/post', waits: afterPrevious },
    { key: 'sus', title: 'Kuesioner kepuasan (SUS)', detail: null, state: p.sus_done ? 'done' : p.posttest_done ? 'current' : 'locked', to: '/sus', waits: afterPrevious },
  )
  return list
})

const STATE = {
  done: { icon: CircleCheck, text: 'Selesai', cls: 'text-risk-low' },
  current: { icon: CircleDot, text: 'Bisa dikerjakan', cls: 'text-primary' },
  locked: { icon: Lock, text: null, cls: 'text-text-muted' },
}

const next = computed(() => steps.value.find((s) => s.state === 'current') ?? null)
</script>

<template>
  <section aria-labelledby="eval-title" class="rounded-lg bg-surface p-6 shadow-card dark:border dark:border-border">
    <h2 id="eval-title" class="font-bold">Langkah evaluasi</h2>
    <ol class="mt-3 flex flex-col gap-2">
      <li v-for="(s, i) in steps" :key="s.key" :data-state="s.state" class="flex items-start gap-3 text-sm">
        <component :is="STATE[s.state].icon" :size="20" class="mt-0.5 shrink-0" :class="STATE[s.state].cls" aria-hidden="true" />
        <span>
          <RouterLink v-if="s.state === 'current'" :to="s.to" class="-my-3 inline-block py-3 font-semibold text-primary underline-offset-4 hover:underline">{{ i + 1 }}. {{ s.title }}</RouterLink>
          <span v-else class="font-semibold">{{ i + 1 }}. {{ s.title }}</span>
          <span v-if="s.detail" class="text-text-muted"> · {{ s.detail }}</span>
          <span class="block text-text-muted">{{ STATE[s.state].text ?? s.waits }}</span>
        </span>
      </li>
    </ol>
    <p class="mt-4 font-semibold">{{ progress.next_step }}</p>
    <BaseButton v-if="next" :to="next.to" block class="mt-3">Lanjutkan</BaseButton>
  </section>
</template>
