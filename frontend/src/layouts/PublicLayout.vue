<script setup>
import { computed } from 'vue'
import { RouterView, useRoute } from 'vue-router'
import AmbientBackdrop from '@/components/AmbientBackdrop.vue'
import AppHeader from '@/components/AppHeader.vue'
import AppFooter from '@/components/AppFooter.vue'
import BottomNav from '@/components/BottomNav.vue'
import RouteProgress from '@/components/RouteProgress.vue'
import ScrollProgress from '@/components/ScrollProgress.vue'
import ToastHost from '@/components/ToastHost.vue'

const route = useRoute()
// Test pages stay still: no moving backdrop, no page transition (research validity, DESIGN_SYSTEM §8.2).
const calm = computed(() => !!route.meta.calm)
</script>

<template>
  <div class="relative isolate flex min-h-dvh flex-col pb-[calc(4rem+env(safe-area-inset-bottom))] md:pb-0 md:pt-16">
    <AmbientBackdrop v-if="!calm && route.meta.ambient !== false" />
    <RouteProgress />
    <ScrollProgress v-if="route.meta.progress" />
    <a href="#konten" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-md focus:bg-surface focus:p-3">Lewati ke konten</a>
    <AppHeader />
    <main id="konten" class="mx-auto w-full max-w-[1120px] flex-1 px-4 py-6 md:px-6 lg:px-8" :class="route.meta.fullBleed ? 'max-w-none !p-0' : ''" :data-calm="calm ? 'true' : undefined">
      <RouterView v-slot="{ Component }">
        <component :is="Component" v-if="calm" />
        <Transition v-else name="page" mode="out-in">
          <component :is="Component" :key="route.path" />
        </Transition>
      </RouterView>
    </main>
    <AppFooter />
    <BottomNav />
    <ToastHost />
  </div>
</template>
