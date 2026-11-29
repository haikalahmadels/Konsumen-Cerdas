import { createApp } from 'vue'
import { createPinia } from 'pinia'
import '@fontsource/plus-jakarta-sans/400.css'
import '@fontsource/plus-jakarta-sans/600.css'
import '@fontsource/plus-jakarta-sans/700.css'
import '@fontsource/plus-jakarta-sans/800.css'
import './assets/main.css'
import App from './App.vue'
import { reveal } from './directives/reveal'
import { magnetic, press, split, spotlight } from './directives/motion'
import { router } from './router'
import { useAuthStore } from './stores/auth'
import { setUnauthorizedHandler } from './api/client'

const app = createApp(App)
app.use(createPinia())
const auth = useAuthStore()

// Mid-session 401: end the session, and leave protected pages for the login page.
setUnauthorizedHandler(() => {
  if (!auth.isAuthenticated) return
  auth.expire()
  const current = router.currentRoute.value
  if (current.meta.requiresAuth || current.meta.requiresAdmin) {
    router.replace({ path: '/masuk', query: { redirect: current.fullPath } })
  }
})

// Resolve the stored session before the router runs its guards (client timeout caps the wait).
await auth.init()
app
  .use(router)
  .directive('reveal', reveal)
  .directive('split', split)
  .directive('spotlight', spotlight)
  .directive('magnetic', magnetic)
  .directive('press', press)
  .mount('#app')
