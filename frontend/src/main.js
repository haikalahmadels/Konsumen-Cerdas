import { createApp } from 'vue'
import { createPinia } from 'pinia'
import '@fontsource/plus-jakarta-sans/400.css'
import '@fontsource/plus-jakarta-sans/600.css'
import '@fontsource/plus-jakarta-sans/700.css'
import '@fontsource/plus-jakarta-sans/800.css'
import './assets/main.css'
import App from './App.vue'
import { reveal } from './directives/reveal'
import { router } from './router'
import { useAuthStore } from './stores/auth'

const app = createApp(App)
app.use(createPinia())
// Resolve the stored session before the router runs its guards.
await useAuthStore().init()
app.use(router).directive('reveal', reveal).mount('#app')
