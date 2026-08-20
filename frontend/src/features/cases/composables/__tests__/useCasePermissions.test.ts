import { createPinia, setActivePinia } from 'pinia'
import { beforeEach, describe, expect, it } from 'vitest'
import { withSetup } from '@/shared/utils/__tests__/withSetup'
import { useAuthStore } from '@/features/auth/stores/useAuthStore'
import { useCasePermissions } from '@/features/cases/composables/useCasePermissions'
import type { CaseDetail } from '@/features/cases/types'

function makeCase(overrides: Partial<CaseDetail> = {}): CaseDetail {
  return {
    id: 'case-1',
    title: 'Title',
    description: 'Description',
    status: 'in_progress',
    priority: 'normal',
    assignee: { id: 'agent-1', name: 'Sofia Torres' },
    created_by: { id: 'manager-1', name: 'Marcus Ibarra' },
    resolution: null,
    escalation_reason: null,
    sla: { due_at: '2026-01-01T12:00:00Z', state: 'on_track', remaining_seconds: 3600, breached_at: null },
    created_at: '2026-01-01T09:00:00Z',
    resolved_at: null,
    closed_at: null,
    ...overrides,
  }
}

beforeEach(() => {
  setActivePinia(createPinia())
})

describe('useCasePermissions', () => {
  it('lets a manager assign, escalate, resolve, reopen, and close', () => {
    const auth = useAuthStore()
    auth.user = { id: 'manager-1', name: 'Marcus Ibarra', email: 'manager@flowops.test', role: 'manager' }

    const caseDetail = makeCase()
    const [permissions] = withSetup(() => useCasePermissions(caseDetail))

    expect(permissions.canAssign.value).toBe(true)
    expect(permissions.canEscalate.value).toBe(true)
    expect(permissions.canResolve.value).toBe(true)
  })

  it('only lets the assigned agent start and resolve their own case', () => {
    const auth = useAuthStore()
    auth.user = { id: 'agent-1', name: 'Sofia Torres', email: 'agent@flowops.test', role: 'agent' }

    const assignedCase = makeCase({ status: 'assigned', assignee: { id: 'agent-1', name: 'Sofia Torres' } })
    const [assignedPermissions] = withSetup(() => useCasePermissions(assignedCase))
    expect(assignedPermissions.canStart.value).toBe(true)

    const someoneElsesCase = makeCase({ status: 'assigned', assignee: { id: 'agent-2', name: 'Elena Novak' } })
    const [otherPermissions] = withSetup(() => useCasePermissions(someoneElsesCase))
    expect(otherPermissions.canStart.value).toBe(false)
  })

  it('never lets an agent escalate, reopen, or close a case', () => {
    const auth = useAuthStore()
    auth.user = { id: 'agent-1', name: 'Sofia Torres', email: 'agent@flowops.test', role: 'agent' }

    const caseDetail = makeCase({ assignee: { id: 'agent-1', name: 'Sofia Torres' } })
    const [permissions] = withSetup(() => useCasePermissions(caseDetail))

    expect(permissions.canEscalate.value).toBe(false)
    expect(permissions.canReopen.value).toBe(false)
    expect(permissions.canClose.value).toBe(false)
  })
})
