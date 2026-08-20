import { computed, type MaybeRefOrGetter, toValue } from 'vue'
import { useAuthStore } from '@/features/auth/stores/useAuthStore'
import type { CaseDetail } from '@/features/cases/types'

const OPEN_STATUSES = ['pending_review', 'assigned', 'in_progress', 'escalated']
const STARTABLE_STATUSES = ['assigned', 'escalated', 'reopened']

/**
 * Mirrors CasePolicy for UX purposes only, deciding which action
 * buttons to show. The backend re-checks every one of these on the
 * actual request, this never substitutes for that.
 */
export function useCasePermissions(caseDetail: MaybeRefOrGetter<CaseDetail | undefined>) {
  const auth = useAuthStore()

  const isManagerOrAdmin = computed(() => auth.role === 'admin' || auth.role === 'manager')
  const isAssignedToMe = computed(() => toValue(caseDetail)?.assignee?.id === auth.user?.id)

  const canAssign = computed(
    () => isManagerOrAdmin.value && OPEN_STATUSES.includes(toValue(caseDetail)?.status ?? ''),
  )

  const canStart = computed(() => {
    const status = toValue(caseDetail)?.status ?? ''
    if (!STARTABLE_STATUSES.includes(status)) return false
    return isManagerOrAdmin.value || isAssignedToMe.value
  })

  const canEscalate = computed(
    () => isManagerOrAdmin.value && toValue(caseDetail)?.status === 'in_progress',
  )

  const canResolve = computed(() => {
    if (toValue(caseDetail)?.status !== 'in_progress') return false
    return isManagerOrAdmin.value || isAssignedToMe.value
  })

  const canReopen = computed(
    () => isManagerOrAdmin.value && toValue(caseDetail)?.status === 'resolved',
  )

  const canClose = computed(
    () => isManagerOrAdmin.value && toValue(caseDetail)?.status === 'resolved',
  )

  const canComment = computed(() => isManagerOrAdmin.value || isAssignedToMe.value)

  return { canAssign, canStart, canEscalate, canResolve, canReopen, canClose, canComment }
}
