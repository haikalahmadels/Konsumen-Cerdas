<script setup>
import { onBeforeUnmount, onMounted, ref, toRef } from 'vue'
import { useCountUp } from '@/composables/useCountUp'

const props = defineProps({
  label: { type: String, required: true },
  value: { type: Number, required: true },
  suffix: { type: String, default: '' },
})

const root = ref(null)
const { value: shown, start } = useCountUp(toRef(props, 'value'), { duration: 800 })
let observer
onMounted(() => {
  if (typeof IntersectionObserver === 'undefined') return start()
  observer = new IntersectionObserver((entries) => {
    if (entries.some((e) => e.isIntersecting)) {
      start()
      observer.disconnect()
    }
  })
  observer.observe(root.value)
})
onBeforeUnmount(() => observer?.disconnect())

const fmt = (n) => new Intl.NumberFormat('id-ID').format(Math.round(n))
</script>

<template>
  <div ref="root" class="rounded-lg bg-surface p-4 shadow-card dark:border dark:border-border">
    <p class="text-sm font-semibold text-text-muted">{{ label }}</p>
    <p class="mt-1 text-3xl font-extrabold" aria-hidden="true">{{ fmt(shown) }}{{ suffix }}</p>
    <span class="sr-only">{{ value }}{{ suffix }}</span>
  </div>
</template>
