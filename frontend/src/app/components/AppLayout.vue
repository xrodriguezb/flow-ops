<script setup lang="ts">
import { computed } from 'vue'
import { RouterLink, RouterView, useRouter } from 'vue-router'
import { useAuthStore } from '@/features/auth/stores/useAuthStore'

const auth = useAuthStore()
const router = useRouter()

const roleLabel = computed(() => {
  const labels: Record<string, string> = { admin: 'Admin', manager: 'Manager', agent: 'Agent' }
  return auth.role ? (labels[auth.role] ?? auth.role) : ''
})

async function handleLogout(): Promise<void> {
  await auth.logout()
  await router.push({ name: 'login' })
}
</script>

<template>
  <div class="min-h-screen bg-slate-50">
    <header class="border-b border-slate-200 bg-white">
      <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-3">
        <div class="flex items-center gap-6">
          <span class="text-sm font-semibold text-slate-900">FlowOps</span>
          <nav class="flex items-center gap-4 text-sm">
            <RouterLink
              to="/"
              class="text-slate-600 hover:text-slate-900"
              active-class="font-medium text-slate-900"
            >
              Cases
            </RouterLink>
            <RouterLink
              to="/exports"
              class="text-slate-600 hover:text-slate-900"
              active-class="font-medium text-slate-900"
            >
              Exports
            </RouterLink>
          </nav>
        </div>

        <div class="flex items-center gap-3 text-sm">
          <span class="text-slate-600">{{ auth.user?.name }}</span>
          <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600">
            {{ roleLabel }}
          </span>
          <button type="button" class="text-slate-500 hover:text-slate-900" @click="handleLogout">
            Sign out
          </button>
        </div>
      </div>
    </header>

    <main class="mx-auto max-w-6xl px-4 py-6">
      <RouterView />
    </main>
  </div>
</template>
