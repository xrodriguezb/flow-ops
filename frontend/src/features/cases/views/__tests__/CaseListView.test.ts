import { createPinia, setActivePinia } from 'pinia'
import { mount } from '@vue/test-utils'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { ref } from 'vue'
import CaseListView from '@/features/cases/views/CaseListView.vue'
import { useCases } from '@/features/cases/composables/useCases'
import type { CaseSummary } from '@/features/cases/types'

vi.mock('@/features/cases/composables/useCases')

const sample: CaseSummary = {
  id: 'case-1',
  title: 'Duplicate charge on subscription renewal',
  status: 'in_progress',
  priority: 'high',
  assignee: { id: 'agent-1', name: 'Sofia Torres' },
  sla: { due_at: '2026-01-01T12:00:00Z', state: 'on_track', remaining_seconds: 3600 },
  created_at: '2026-01-01T09:00:00Z',
}

beforeEach(() => {
  setActivePinia(createPinia())
  vi.clearAllMocks()
})

function stubRouterLink() {
  return {
    global: {
      stubs: { RouterLink: { template: '<a><slot /></a>' } },
    },
  }
}

describe('CaseListView', () => {
  it('shows a loading state while cases are being fetched', () => {
    vi.mocked(useCases).mockReturnValue({
      data: ref(undefined),
      isPending: ref(true),
      isError: ref(false),
      refetch: vi.fn(),
    } as unknown as ReturnType<typeof useCases>)

    const wrapper = mount(CaseListView, stubRouterLink())

    expect(wrapper.text()).toContain('Loading cases')
  })

  it('shows an empty state when there are no matching cases', () => {
    vi.mocked(useCases).mockReturnValue({
      data: ref({ data: [], meta: { current_page: 1, last_page: 1, per_page: 25, total: 0 } }),
      isPending: ref(false),
      isError: ref(false),
      refetch: vi.fn(),
    } as unknown as ReturnType<typeof useCases>)

    const wrapper = mount(CaseListView, stubRouterLink())

    expect(wrapper.text()).toContain('No cases match these filters.')
  })

  it('renders the case table once data has loaded', () => {
    vi.mocked(useCases).mockReturnValue({
      data: ref({ data: [sample], meta: { current_page: 1, last_page: 1, per_page: 25, total: 1 } }),
      isPending: ref(false),
      isError: ref(false),
      refetch: vi.fn(),
    } as unknown as ReturnType<typeof useCases>)

    const wrapper = mount(CaseListView, stubRouterLink())

    expect(wrapper.text()).toContain('Duplicate charge on subscription renewal')
    expect(wrapper.text()).toContain('Sofia Torres')
  })
})
