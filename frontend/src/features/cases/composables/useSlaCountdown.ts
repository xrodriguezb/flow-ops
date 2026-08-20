import { computed, onMounted, onUnmounted, type MaybeRefOrGetter, ref, toValue } from 'vue'
import { formatDuration } from '@/shared/utils/duration'
import type { CaseSlaState } from '@/features/cases/types'

/**
 * The backend is the source of truth for whether SLA is on track, at
 * risk, breached, or met (state). This only recomputes the human
 * readable remaining/elapsed text client side, ticking against the
 * server supplied deadline, it never decides the state itself.
 */
export function useSlaCountdown(dueAt: MaybeRefOrGetter<string>, state: MaybeRefOrGetter<CaseSlaState>) {
  const now = ref(Date.now())
  let interval: ReturnType<typeof setInterval> | undefined

  onMounted(() => {
    interval = setInterval(() => {
      now.value = Date.now()
    }, 30_000)
  })

  onUnmounted(() => {
    if (interval) clearInterval(interval)
  })

  const label = computed(() => {
    const deadline = new Date(toValue(dueAt)).getTime()
    const diffSeconds = (deadline - now.value) / 1000
    const currentState = toValue(state)

    if (currentState === 'met') return 'SLA met'
    if (currentState === 'breached') {
      return diffSeconds < 0 ? `Breached ${formatDuration(diffSeconds)} ago` : 'Breached'
    }

    return diffSeconds > 0 ? `${formatDuration(diffSeconds)} remaining` : 'Due now'
  })

  return { label }
}
