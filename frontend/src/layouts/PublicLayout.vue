<script setup>
import { RouterView } from 'vue-router'
import AppHeader from '@/components/AppHeader.vue'
import AppFooter from '@/components/AppFooter.vue'
import BottomNav from '@/components/BottomNav.vue'
import ToastHost from '@/components/ToastHost.vue'
</script>

<template>
  <div class="flex min-h-dvh flex-col pb-[calc(4rem+env(safe-area-inset-bottom))] md:pb-0 md:pt-16">
    <a href="#konten" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-md focus:bg-surface focus:p-3">Lewati ke konten</a>
    <AppHeader />
    <main id="konten" class="mx-auto w-full max-w-[1120px] flex-1 px-4 py-6 md:px-6 lg:px-8">
      <RouterView />
    </main>
    <AppFooter />
    <BottomNav />
    <ToastHost />
  </div>
</template>
