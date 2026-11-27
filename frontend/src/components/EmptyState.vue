<script setup>
import BaseButton from './BaseButton.vue'
import KikoMascot from './KikoMascot.vue'

defineProps({
  title: { type: String, required: true },
  description: { type: String, default: '' },
  actionLabel: { type: String, default: '' },
  actionTo: { type: String, default: '' },
  mood: { type: String, default: '' }, // KikoMood; empty = no mascot
})
</script>

<template>
  <div class="mx-auto flex max-w-md flex-col items-center gap-3 py-10 text-center">
    <slot name="mascot">
      <KikoMascot v-if="mood" :mood="mood" :size="96" />
    </slot>
    <h2 class="text-xl font-bold">{{ title }}</h2>
    <p v-if="description" class="text-text-muted">{{ description }}</p>
    <BaseButton v-if="actionLabel && actionTo" :to="actionTo" class="mt-2">{{ actionLabel }}</BaseButton>
  </div>
</template>
