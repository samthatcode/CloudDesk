import { createPinia } from 'pinia'
import { createApp } from 'vue'

import './assets/main.css'
import App from './App.vue'
import router from './router'
import { useAuthStore } from './stores/auth'
import { useThemeStore } from './stores/theme'

const app = createApp(App)

app.use(createPinia())
app.use(router)

useThemeStore().init()
useAuthStore().bootstrap()

app.mount('#app')
