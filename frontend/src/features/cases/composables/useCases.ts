import { computed, type Ref } from 'vue'
import { useQuery } from '@tanstack/vue-query'
import { casesApi } from '@/features/cases/api/casesApi'
import type { CaseFilters } from '@/features/cases/types'

export function useCases(filters: Ref<CaseFilters>) {
  return useQuery({
    queryKey: computed(() => ['cases', filters.value] as const),
    queryFn: () => casesApi.list(filters.value),
    placeholderData: (previous) => previous,
  })
}
