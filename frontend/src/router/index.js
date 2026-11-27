import { createRouter, createWebHistory } from 'vue-router'
import PublicLayout from '@/layouts/PublicLayout.vue'

const publicChildren = [
  { path: '', name: 'home', component: () => import('@/views/HomeView.vue') },
  ...(import.meta.env.DEV ? [{ path: 'design', name: 'design', component: () => import('@/views/DesignShowcase.vue') }] : []),
  { path: ':pathMatch(.*)*', name: 'not-found', component: () => import('@/views/NotFoundView.vue') },
]

export const router = createRouter({
  history: createWebHistory(),
  routes: [{ path: '/', component: PublicLayout, children: publicChildren }],
  scrollBehavior: (_to, _from, saved) => saved ?? { top: 0 },
})
