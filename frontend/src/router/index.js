import { createRouter, createWebHistory } from 'vue-router'
import PublicLayout from '@/layouts/PublicLayout.vue'
import { useAuthStore } from '@/stores/auth'
import { authGuard } from './guards'

const publicChildren = [
  { path: '', name: 'home', component: () => import('@/views/HomeView.vue') },
  { path: 'masuk', name: 'login', component: () => import('@/views/auth/LoginView.vue'), meta: { guestOnly: true, title: 'Masuk' } },
  { path: 'daftar', name: 'register', component: () => import('@/views/auth/RegisterView.vue'), meta: { guestOnly: true, title: 'Daftar' } },
  { path: 'akun', name: 'account', component: () => import('@/views/AccountView.vue'), meta: { requiresAuth: true, title: 'Akun' } },
  { path: 'cek-toko', name: 'cek-toko', component: () => import('@/views/cek-toko/CekTokoView.vue'), meta: { title: 'Cek Toko' } },
  { path: 'cek-toko/hasil/:uuid', name: 'cek-toko-hasil', component: () => import('@/views/cek-toko/HasilView.vue'), meta: { title: 'Hasil Cek Toko' } },
  { path: 'akun/riwayat', name: 'riwayat', component: () => import('@/views/RiwayatView.vue'), meta: { requiresAuth: true, title: 'Riwayat Cek Toko' } },
  { path: 'kebijakan-privasi', name: 'privacy', component: () => import('@/views/PrivacyPolicyView.vue'), meta: { title: 'Kebijakan Privasi' } },
  ...(import.meta.env.DEV ? [{ path: 'design', name: 'design', component: () => import('@/views/DesignShowcase.vue') }] : []),
  { path: ':pathMatch(.*)*', name: 'not-found', component: () => import('@/views/NotFoundView.vue') },
]

export const router = createRouter({
  history: createWebHistory(),
  routes: [{ path: '/', component: PublicLayout, children: publicChildren }],
  scrollBehavior: (_to, _from, saved) => saved ?? { top: 0 },
})

// main.js resolves the stored session (auth.init) before the router is installed.
router.beforeEach((to) => authGuard(to, useAuthStore()))

router.afterEach((to) => {
  document.title = to.meta.title ? `${to.meta.title} · KonsumenCerdas` : 'KonsumenCerdas'
})
