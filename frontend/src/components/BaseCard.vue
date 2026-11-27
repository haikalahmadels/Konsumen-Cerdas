<script setup>
defineProps({ variant: { type: String, default: 'default' } }) // default | muted | interactive
</script>

<template>
  <div
    class="rounded-lg p-4 md:p-5"
    :class="{
      'bg-surface shadow-card dark:border dark:border-border': variant !== 'muted',
      'bg-surface-muted': variant === 'muted',
      'cursor-pointer transition-transform duration-[var(--dur-base)] hover:-translate-y-0.5': variant === 'interactive',
    }"
  >
    <slot />
  </div>
</template>
