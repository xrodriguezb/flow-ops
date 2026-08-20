export type CaseStatus =
  | 'pending_review'
  | 'assigned'
  | 'in_progress'
  | 'escalated'
  | 'resolved'
  | 'reopened'
  | 'closed'

export type CasePriority = 'low' | 'normal' | 'high' | 'critical'

export type CaseSlaState = 'on_track' | 'at_risk' | 'breached' | 'met'

export interface CaseParticipant {
  id: string
  name: string
}

export interface CaseSlaSummary {
  due_at: string
  state: CaseSlaState
  remaining_seconds: number
}

export interface CaseSlaDetail extends CaseSlaSummary {
  breached_at: string | null
}

export interface CaseSummary {
  id: string
  title: string
  status: CaseStatus
  priority: CasePriority
  assignee: CaseParticipant | null
  sla: CaseSlaSummary
  created_at: string
}

export interface CaseDetail {
  id: string
  title: string
  description: string
  status: CaseStatus
  priority: CasePriority
  assignee: CaseParticipant | null
  created_by: CaseParticipant
  resolution: string | null
  escalation_reason: string | null
  sla: CaseSlaDetail
  created_at: string
  resolved_at: string | null
  closed_at: string | null
}

export interface CaseActivity {
  id: string
  type: string
  description: string
  actor: CaseParticipant | null
  created_at: string
}

export interface CaseComment {
  id: string
  body: string
  author: CaseParticipant
  created_at: string
}

export interface CaseFilters {
  status?: CaseStatus
  priority?: CasePriority
  assignee_id?: string
  sla_state?: CaseSlaState
  search?: string
  sort?: string
  page?: number
  per_page?: number
}

export interface CreateCasePayload {
  title: string
  description: string
  priority: CasePriority
}
