import { createRouter, createWebHistory } from 'vue-router'
import PublicLayout from '@/layouts/PublicLayout.vue'
import { useAuthStore } from '@/stores/auth'
import { authGuard } from './guards'

const publicChildren = [
  { path: '', name: 'home', component: () => import('@/views/HomeView.vue'), meta: { fullBleed: true, ambient: false } },
  { path: 'masuk', name: 'login', component: () => import('@/views/auth/LoginView.vue'), meta: { guestOnly: true, title: 'Masuk' } },
  { path: 'daftar', name: 'register', component: () => import('@/views/auth/RegisterView.vue'), meta: { guestOnly: true, title: 'Daftar' } },
  { path: 'akun', name: 'account', component: () => import('@/views/AccountView.vue'), meta: { requiresAuth: true, title: 'Profil' } },
  { path: 'cek-toko', name: 'cek-toko', component: () => import('@/views/cek-toko/CekTokoView.vue'), meta: { title: 'Cek Toko' } },
  { path: 'cek-toko/hasil/:uuid', name: 'cek-toko-hasil', component: () => import('@/views/cek-toko/HasilView.vue'), meta: { title: 'Hasil Cek Toko' } },
  { path: 'lapor', name: 'lapor', component: () => import('@/views/lapor/LaporView.vue'), meta: { requiresAuth: true, title: 'Laporkan Penipuan' } },
  { path: 'akun/laporan', name: 'laporan-saya', component: () => import('@/views/akun/LaporanSayaView.vue'), meta: { requiresAuth: true, title: 'Laporan Saya' } },
  { path: 'akun/draf-surat', name: 'draf-surat', component: () => import('@/views/akun/DraftSuratView.vue'), meta: { requiresAuth: true, title: 'Draf Surat' } },
  { path: 'akun/riwayat', name: 'riwayat', component: () => import('@/views/RiwayatView.vue'), meta: { requiresAuth: true, title: 'Riwayat Cek Toko' } },
  { path: 'edukasi', name: 'edukasi', component: () => import('@/views/edukasi/EdukasiView.vue'), meta: { title: 'Materi Edukasi', fullBleed: true } },
  { path: 'edukasi/:slug', name: 'modul', component: () => import('@/views/edukasi/ModulView.vue'), meta: { title: 'Materi' } },
  { path: 'tes/hasil', name: 'tes-hasil', component: () => import('@/views/tes/HasilTesView.vue'), meta: { requiresAuth: true, title: 'Hasil Tes', calm: true } },
  { path: 'tes/:type(pre|post)', name: 'tes', component: () => import('@/views/tes/TesView.vue'), meta: { requiresAuth: true, title: 'Tes', calm: true } },
  { path: 'sus', name: 'sus', component: () => import('@/views/tes/SusView.vue'), meta: { requiresAuth: true, title: 'Kuesioner Kepuasan', calm: true } },
  { path: 'simulasi', name: 'simulasi', component: () => import('@/views/simulasi/SimulasiView.vue'), meta: { title: 'Simulasi Ulasan' } },
  { path: 'simulasi/:uuid', name: 'simulasi-sesi', component: () => import('@/views/simulasi/SesiView.vue'), meta: { title: 'Simulasi Ulasan' } },
  { path: 'surat-komplain', name: 'surat-komplain', component: () => import('@/views/surat/SuratView.vue'), meta: { title: 'Surat Komplain' } },
  { path: 'statistik', name: 'statistik', component: () => import('@/views/StatistikView.vue'), meta: { title: 'Statistik', progress: true } },
  { path: 'kebijakan-privasi', name: 'privacy', component: () => import('@/views/PrivacyPolicyView.vue'), meta: { title: 'Kebijakan Privasi' } },
  ...(import.meta.env.DEV ? [{ path: 'design', name: 'design', component: () => import('@/views/DesignShowcase.vue') }] : []),
  { path: ':pathMatch(.*)*', name: 'not-found', component: () => import('@/views/NotFoundView.vue') },
]

export const router = createRouter({
  history: createWebHistory(),
  routes: [
    {
      path: '/admin',
      component: () => import('@/layouts/AdminLayout.vue'),
      props: {
        links: [
          { to: '/admin/dashboard', label: 'Dashboard' },
          { to: '/admin/indikator', label: 'Indikator' },
          { to: '/admin/indikator/bobot', label: 'Bobot AHP' },
          { to: '/admin/modul', label: 'Materi' },
          { to: '/admin/soal', label: 'Soal' },
          { to: '/admin/ulasan', label: 'Ulasan' },
          { to: '/admin/template-surat', label: 'Template surat' },
          { to: '/admin/laporan', label: 'Laporan' },
          { to: '/admin/data-master', label: 'Data master' },
          { to: '/admin/evaluasi', label: 'Evaluasi' },
        ],
      },
      meta: { requiresAdmin: true }, // merged into every child's meta, so the guard covers the whole area
      children: [
        { path: '', redirect: '/admin/dashboard' },
        { path: 'dashboard', name: 'admin-dashboard', component: () => import('@/views/admin/DashboardAdminView.vue'), meta: { title: 'Dashboard' } },
        { path: 'indikator', name: 'admin-indikator', component: () => import('@/views/admin/IndikatorView.vue'), meta: { title: 'Indikator' } },
        { path: 'indikator/bobot', name: 'admin-bobot', component: () => import('@/views/admin/BobotView.vue'), meta: { title: 'Bobot AHP' } },
        { path: 'modul', name: 'admin-modul', component: () => import('@/views/admin/ModulAdminView.vue'), meta: { title: 'Materi' } },
        { path: 'modul/baru', name: 'admin-modul-baru', component: () => import('@/views/admin/ModulFormView.vue'), meta: { title: 'Materi baru' } },
        { path: 'modul/:id', name: 'admin-modul-edit', component: () => import('@/views/admin/ModulFormView.vue'), meta: { title: 'Ubah materi' } },
        { path: 'soal', name: 'admin-soal', component: () => import('@/views/admin/SoalAdminView.vue'), meta: { title: 'Bank soal' } },
        { path: 'soal/baru', name: 'admin-soal-baru', component: () => import('@/views/admin/SoalFormView.vue'), meta: { title: 'Soal baru' } },
        { path: 'soal/:id', name: 'admin-soal-edit', component: () => import('@/views/admin/SoalFormView.vue'), meta: { title: 'Ubah soal' } },
        { path: 'ulasan', name: 'admin-ulasan', component: () => import('@/views/admin/UlasanAdminView.vue'), meta: { title: 'Bank ulasan' } },
        { path: 'ulasan/baru', name: 'admin-ulasan-baru', component: () => import('@/views/admin/UlasanFormView.vue'), meta: { title: 'Ulasan baru' } },
        { path: 'ulasan/:id', name: 'admin-ulasan-edit', component: () => import('@/views/admin/UlasanFormView.vue'), meta: { title: 'Ubah ulasan' } },
        { path: 'template-surat', name: 'admin-template', component: () => import('@/views/admin/TemplateAdminView.vue'), meta: { title: 'Template surat' } },
        { path: 'template-surat/baru', name: 'admin-template-baru', component: () => import('@/views/admin/TemplateFormView.vue'), meta: { title: 'Template baru' } },
        { path: 'template-surat/:id', name: 'admin-template-edit', component: () => import('@/views/admin/TemplateFormView.vue'), meta: { title: 'Ubah template' } },
        { path: 'laporan', name: 'admin-laporan', component: () => import('@/views/admin/LaporanAdminView.vue'), meta: { title: 'Moderasi laporan' } },
        { path: 'data-master', name: 'admin-master', component: () => import('@/views/admin/MasterDataView.vue'), meta: { title: 'Data master' } },
        { path: 'evaluasi', name: 'admin-evaluasi', component: () => import('@/views/admin/EvaluasiAdminView.vue'), meta: { title: 'Data evaluasi' } },
      ],
    },
    { path: '/', component: PublicLayout, children: publicChildren },
  ],
  scrollBehavior: (_to, _from, saved) => saved ?? { top: 0 },
})

// main.js resolves the stored session (auth.init) before the router is installed.
router.beforeEach((to) => authGuard(to, useAuthStore()))

router.afterEach((to) => {
  document.title = to.meta.title ? `${to.meta.title} · KonsumenCerdas` : 'KonsumenCerdas'
})
