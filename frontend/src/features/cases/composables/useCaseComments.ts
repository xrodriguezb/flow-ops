import { type MaybeRefOrGetter, toValue } from 'vue'
import { useQuery } from '@tanstack/vue-query'
import { casesApi } from '@/features/cases/api/casesApi'

export function useCaseComments(id: MaybeRefOrGetter<string>) {
  return useQuery({
    queryKey: ['cases', toValue(id), 'comments'],
    queryFn: () => casesApi.comments(toValue(id)),
  })
}
