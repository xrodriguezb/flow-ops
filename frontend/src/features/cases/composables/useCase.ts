import { type MaybeRefOrGetter, toValue } from 'vue'
import { useQuery } from '@tanstack/vue-query'
import { casesApi } from '@/features/cases/api/casesApi'

export function useCase(id: MaybeRefOrGetter<string>) {
  return useQuery({
    queryKey: ['cases', toValue(id)],
    queryFn: () => casesApi.get(toValue(id)),
  })
}
