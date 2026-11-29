<script setup>
import Toast from './Toast.vue'
import { useToast } from '@/composables/useToast'

const { toasts, dismiss } = useToast()
</script>

<template>
  <!-- bottom on phones (above the bottom nav), top-right from md -->
  <div class="pointer-events-none fixed inset-x-4 bottom-24 z-50 flex flex-col gap-2 md:inset-x-auto md:right-6 md:top-20 md:bottom-auto md:w-96">
    <TransitionGroup name="toast">
      <Toast v-for="t in toasts" :key="t.id" :type="t.type" :message="t.message" class="pointer-events-auto" @close="dismiss(t.id)" />
    </TransitionGroup>
  </div>
</template>
