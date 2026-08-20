import { describe, expect, it } from 'vitest'
import { formatDuration } from '@/shared/utils/duration'

describe('formatDuration', () => {
  it('renders minutes when under an hour', () => {
    expect(formatDuration(47 * 60)).toBe('47 minutes')
  })

  it('renders hours when under a day', () => {
    expect(formatDuration(3 * 3600 + 500)).toBe('3 hours')
  })

  it('renders days for long durations', () => {
    expect(formatDuration(2 * 86_400)).toBe('2 days')
  })

  it('uses singular units for a value of one', () => {
    expect(formatDuration(3600)).toBe('1 hour')
  })

  it('falls back to a friendly label under a minute', () => {
    expect(formatDuration(20)).toBe('less than a minute')
  })

  it('takes the absolute value of negative durations', () => {
    expect(formatDuration(-1800)).toBe('30 minutes')
  })
})
