<script setup>
import { RouterLink } from 'vue-router'
import { ArrowLeft } from 'lucide-vue-next'

defineProps({ to: { type: String, required: true } })
</script>

<template>
  <RouterLink :to="to" class="-ml-2 inline-flex min-h-11 items-center gap-1.5 self-start rounded-md px-2 text-sm font-semibold text-text-muted transition-colors duration-[var(--dur-micro)] hover:text-primary">
    <ArrowLeft :size="16" aria-hidden="true" /><slot />
  </RouterLink>
</template>
