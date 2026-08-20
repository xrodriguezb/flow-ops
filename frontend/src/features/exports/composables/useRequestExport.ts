import { useMutation, useQueryClient } from '@tanstack/vue-query'
import { exportsApi } from '@/features/exports/api/exportsApi'

export function useRequestExport() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: exportsApi.request,
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['case-exports'] }),
  })
}
