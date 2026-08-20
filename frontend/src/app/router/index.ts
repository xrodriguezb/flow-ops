import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/features/auth/stores/useAuthStore'

const router = createRouter({
  history: createWebHistory(),
  routes: [
    {
      path: '/login',
      name: 'login',
      component: () => import('@/features/auth/views/LoginView.vue'),
      meta: { guestOnly: true },
    },
    {
      path: '/',
      name: 'cases',
      component: () => import('@/features/cases/views/CaseListView.vue'),
      meta: { requiresAuth: true },
    },
    {
      path: '/cases/:id',
      name: 'case-detail',
      component: () => import('@/features/cases/views/CaseDetailView.vue'),
      meta: { requiresAuth: true },
      props: true,
    },
    {
      path: '/exports',
      name: 'exports',
      component: () => import('@/features/exports/views/ExportListView.vue'),
      meta: { requiresAuth: true },
    },
    {
      path: '/forbidden',
      name: 'forbidden',
      component: () => import('@/shared/components/ForbiddenView.vue'),
    },
    {
      path: '/:pathMatch(.*)*',
      name: 'not-found',
      component: () => import('@/shared/components/NotFoundView.vue'),
    },
  ],
})

router.beforeEach(async (to) => {
  const auth = useAuthStore()

  if (auth.status === 'idle') {
    await auth.restoreSession()
  }

  if (to.meta.requiresAuth && !auth.isAuthenticated) {
    return { name: 'login', query: { redirect: to.fullPath } }
  }

  if (to.meta.guestOnly && auth.isAuthenticated) {
    return { name: 'cases' }
  }

  return true
})

export default router
