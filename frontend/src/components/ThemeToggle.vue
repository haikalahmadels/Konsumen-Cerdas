<script setup>
import { Monitor, Moon, Sun } from 'lucide-vue-next'
import { useTheme } from '@/composables/useTheme'

defineProps({ compact: { type: Boolean, default: false } })

const { mode, setMode } = useTheme()
const options = [
  { value: 'light', label: 'Terang', icon: Sun },
  { value: 'dark', label: 'Gelap', icon: Moon },
  { value: 'system', label: 'Ikuti sistem', icon: Monitor },
]
</script>

<template>
  <div role="radiogroup" aria-label="Tema tampilan" class="inline-flex max-w-full flex-wrap gap-1 rounded-md border border-border bg-surface p-1">
    <button
      v-for="o in options"
      :key="o.value"
      type="button"
      role="radio"
      :aria-checked="mode === o.value ? 'true' : 'false'"
      :title="compact ? o.label : undefined"
      class="inline-flex min-h-11 min-w-11 items-center justify-center gap-2 rounded-sm px-3 text-sm font-semibold transition-colors duration-[var(--dur-micro)]"
      :class="mode === o.value ? 'bg-primary text-on-primary' : 'text-text-muted hover:bg-surface-muted'"
      @click="setMode(o.value)"
    >
      <component :is="o.icon" :size="18" aria-hidden="true" />
      <span :class="compact ? 'sr-only' : ''">{{ o.label }}</span>
    </button>
  </div>
</template>
