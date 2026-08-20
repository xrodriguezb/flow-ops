import { mount } from '@vue/test-utils'
import { describe, expect, it } from 'vitest'
import CaseFiltersBar from '@/features/cases/components/CaseFiltersBar.vue'
import type { CaseFilters } from '@/features/cases/types'

describe('CaseFiltersBar', () => {
  it('emits an updated filter set and resets to page one on search', async () => {
    const wrapper = mount(CaseFiltersBar, {
      props: {
        modelValue: { page: 3, per_page: 25 } as CaseFilters,
        'onUpdate:modelValue': (value: CaseFilters) => wrapper.setProps({ modelValue: value }),
      },
    })

    await wrapper.find('input[type="search"]').setValue('duplicate charge')

    const emitted = wrapper.emitted('update:modelValue')
    expect(emitted).toBeTruthy()
    const [update] = emitted![0] as [CaseFilters]
    expect(update).toMatchObject({ search: 'duplicate charge', page: 1 })
  })

  it('emits the selected status filter', async () => {
    const wrapper = mount(CaseFiltersBar, {
      props: {
        modelValue: { page: 1, per_page: 25 } as CaseFilters,
        'onUpdate:modelValue': (value: CaseFilters) => wrapper.setProps({ modelValue: value }),
      },
    })

    await wrapper.find('select[aria-label="Filter by status"]').setValue('escalated')

    const [update] = wrapper.emitted('update:modelValue')![0] as [CaseFilters]
    expect(update.status).toBe('escalated')
  })
})
