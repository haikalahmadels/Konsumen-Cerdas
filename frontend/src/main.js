import { createApp } from 'vue'
import '@fontsource/plus-jakarta-sans/400.css'
import '@fontsource/plus-jakarta-sans/600.css'
import '@fontsource/plus-jakarta-sans/700.css'
import '@fontsource/plus-jakarta-sans/800.css'
import './assets/main.css'
import App from './App.vue'
import { reveal } from './directives/reveal'
import { router } from './router'

createApp(App).use(router).directive('reveal', reveal).mount('#app')
