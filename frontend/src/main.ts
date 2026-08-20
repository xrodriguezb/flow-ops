import { createApp } from 'vue'
import { createPinia } from 'pinia'
import { VueQueryPlugin } from '@tanstack/vue-query'
import App from '@/App.vue'
import router from '@/app/router'
import { queryClient } from '@/app/plugins/queryClient'
import { onUnauthorized } from '@/shared/api/httpClient'
import { useAuthStore } from '@/features/auth/stores/useAuthStore'
import '@/assets/main.css'

const app = createApp(App)

app.use(createPinia())
app.use(router)
app.use(VueQueryPlugin, { queryClient })

onUnauthorized(() => {
  useAuthStore().clear()
  router.push({ name: 'login' })
})

app.mount('#app')
