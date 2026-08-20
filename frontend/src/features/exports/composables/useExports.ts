import { useQuery } from '@tanstack/vue-query'
import { exportsApi } from '@/features/exports/api/exportsApi'

/**
 * Exports move through pending -> processing -> ready/failed on their
 * own via the queue, so this polls every five seconds while any export
 * is still in flight instead of requiring a manual refresh.
 */
export function useExports() {
  return useQuery({
    queryKey: ['case-exports'],
    queryFn: () => exportsApi.list(),
    refetchInterval: (query) => {
      const exports = query.state.data?.data ?? []
      const hasPending = exports.some((item) => item.status === 'pending' || item.status === 'processing')
      return hasPending ? 5_000 : false
    },
  })
}
