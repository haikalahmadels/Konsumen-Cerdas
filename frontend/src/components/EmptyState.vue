<script setup>
import BaseButton from './BaseButton.vue'

defineProps({
  title: { type: String, required: true },
  description: { type: String, default: '' },
  actionLabel: { type: String, default: '' },
  actionTo: { type: String, default: '' },
})
</script>

<template>
  <div class="mx-auto flex max-w-md flex-col items-center gap-3 py-10 text-center">
    <slot name="mascot" />
    <h2 class="text-xl font-bold">{{ title }}</h2>
    <p v-if="description" class="text-text-muted">{{ description }}</p>
    <BaseButton v-if="actionLabel && actionTo" :to="actionTo" class="mt-2">{{ actionLabel }}</BaseButton>
  </div>
</template>
