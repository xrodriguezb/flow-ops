import { type MaybeRefOrGetter, toValue } from 'vue'
import { useQuery } from '@tanstack/vue-query'
import { casesApi } from '@/features/cases/api/casesApi'

export function useCaseActivity(id: MaybeRefOrGetter<string>) {
  return useQuery({
    queryKey: ['cases', toValue(id), 'activity'],
    queryFn: () => casesApi.activity(toValue(id)),
  })
}
