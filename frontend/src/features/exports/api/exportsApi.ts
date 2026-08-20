import { httpClient } from '@/shared/api/httpClient'
import type { PaginatedResponse } from '@/shared/types/pagination'
import type { CaseExport } from '@/features/exports/types'
import type { CaseFilters } from '@/features/cases/types'

export const exportsApi = {
  async list(): Promise<PaginatedResponse<CaseExport>> {
    const response = await httpClient.get<PaginatedResponse<CaseExport>>('/api/v1/case-exports')
    return response.data
  },

  async request(filters: Omit<CaseFilters, 'sort' | 'page' | 'per_page'>): Promise<CaseExport> {
    const response = await httpClient.post<{ data: CaseExport }>('/api/v1/case-exports', filters)
    return response.data.data
  },
}
