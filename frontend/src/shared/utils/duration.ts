/**
 * Renders a whole number of seconds as the single largest unit that
 * still reads naturally, e.g. "47 minutes" or "2 hours". Never mixes
 * units, a countdown does not need second-level precision.
 */
export function formatDuration(totalSeconds: number): string {
  const seconds = Math.abs(Math.round(totalSeconds))

  const units: Array<[string, number]> = [
    ['day', 86_400],
    ['hour', 3_600],
    ['minute', 60],
  ]

  for (const [name, unitSeconds] of units) {
    const value = Math.floor(seconds / unitSeconds)
    if (value >= 1) {
      return `${value} ${name}${value === 1 ? '' : 's'}`
    }
  }

  return 'less than a minute'
}
