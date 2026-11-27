<script setup>
defineProps({
  current: { type: Number, required: true },
  total: { type: Number, required: true },
})
</script>

<template>
  <div>
    <p class="mb-2 text-sm font-semibold text-text-muted">Langkah {{ current }} dari {{ total }}</p>
    <div
      role="progressbar"
      :aria-valuenow="current"
      aria-valuemin="1"
      :aria-valuemax="total"
      :aria-label="`Langkah ${current} dari ${total}`"
      class="h-2 overflow-hidden rounded-full bg-border"
    >
      <div
        class="h-full origin-left rounded-full bg-primary transition-transform duration-[var(--dur-base)] ease-[var(--ease-enter)]"
        :style="{ transform: `scaleX(${current / total})` }"
      />
    </div>
  </div>
</template>
