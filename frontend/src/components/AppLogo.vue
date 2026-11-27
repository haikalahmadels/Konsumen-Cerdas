<script setup>
import { ShieldCheck } from 'lucide-vue-next'
import { RouterLink } from 'vue-router'
</script>

<template>
  <RouterLink to="/" class="inline-flex min-h-11 items-center gap-2 font-extrabold text-text">
    <ShieldCheck :size="22" class="text-primary" aria-hidden="true" />KonsumenCerdas
  </RouterLink>
</template>
