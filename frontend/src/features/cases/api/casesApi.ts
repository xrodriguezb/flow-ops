import { httpClient } from '@/shared/api/httpClient'
import type { PaginatedResponse } from '@/shared/types/pagination'
import type {
  CaseActivity,
  CaseComment,
  CaseDetail,
  CaseFilters,
  CaseSummary,
  CreateCasePayload,
} from '@/features/cases/types'

export const casesApi = {
  async list(filters: CaseFilters): Promise<PaginatedResponse<CaseSummary>> {
    const response = await httpClient.get<PaginatedResponse<CaseSummary>>('/api/v1/cases', {
      params: filters,
    })
    return response.data
  },

  async get(id: string): Promise<CaseDetail> {
    const response = await httpClient.get<{ data: CaseDetail }>(`/api/v1/cases/${id}`)
    return response.data.data
  },

  async create(payload: CreateCasePayload): Promise<CaseDetail> {
    const response = await httpClient.post<{ data: CaseDetail }>('/api/v1/cases', payload)
    return response.data.data
  },

  async assign(id: string, agentId: string): Promise<CaseDetail> {
    const response = await httpClient.post<{ data: CaseDetail }>(`/api/v1/cases/${id}/assign`, {
      agent_id: agentId,
    })
    return response.data.data
  },

  async start(id: string): Promise<CaseDetail> {
    const response = await httpClient.post<{ data: CaseDetail }>(`/api/v1/cases/${id}/start`)
    return response.data.data
  },

  async escalate(id: string, reason: string): Promise<CaseDetail> {
    const response = await httpClient.post<{ data: CaseDetail }>(`/api/v1/cases/${id}/escalate`, { reason })
    return response.data.data
  },

  async resolve(id: string, resolution: string): Promise<CaseDetail> {
    const response = await httpClient.post<{ data: CaseDetail }>(`/api/v1/cases/${id}/resolve`, { resolution })
    return response.data.data
  },

  async reopen(id: string, reason: string): Promise<CaseDetail> {
    const response = await httpClient.post<{ data: CaseDetail }>(`/api/v1/cases/${id}/reopen`, { reason })
    return response.data.data
  },

  async close(id: string): Promise<CaseDetail> {
    const response = await httpClient.post<{ data: CaseDetail }>(`/api/v1/cases/${id}/close`)
    return response.data.data
  },

  async activity(id: string): Promise<CaseActivity[]> {
    const response = await httpClient.get<{ data: CaseActivity[] }>(`/api/v1/cases/${id}/activity`)
    return response.data.data
  },

  async comments(id: string): Promise<CaseComment[]> {
    const response = await httpClient.get<{ data: CaseComment[] }>(`/api/v1/cases/${id}/comments`)
    return response.data.data
  },

  async addComment(id: string, body: string): Promise<CaseComment> {
    const response = await httpClient.post<{ data: CaseComment }>(`/api/v1/cases/${id}/comments`, { body })
    return response.data.data
  },
}
