import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { withSetup } from '@/shared/utils/__tests__/withSetup'
import { useSlaCountdown } from '@/features/cases/composables/useSlaCountdown'

beforeEach(() => {
  vi.useFakeTimers()
  vi.setSystemTime(new Date('2026-01-01T09:00:00Z'))
})

afterEach(() => {
  vi.useRealTimers()
})

describe('useSlaCountdown', () => {
  it('shows remaining time for an on track case', () => {
    const [{ label }] = withSetup(() =>
      useSlaCountdown('2026-01-01T10:00:00Z', 'on_track'),
    )

    expect(label.value).toBe('1 hour remaining')
  })

  it('shows how long ago a case breached', () => {
    const [{ label }] = withSetup(() =>
      useSlaCountdown('2026-01-01T08:00:00Z', 'breached'),
    )

    expect(label.value).toBe('Breached 1 hour ago')
  })

  it('shows a fixed label once sla has been met', () => {
    const [{ label }] = withSetup(() =>
      useSlaCountdown('2026-01-01T08:00:00Z', 'met'),
    )

    expect(label.value).toBe('SLA met')
  })
})
