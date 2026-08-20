export type CaseExportStatus = 'pending' | 'processing' | 'ready' | 'failed'

export interface CaseExport {
  id: string
  status: CaseExportStatus
  filters: Record<string, string | null> | null
  failure_reason: string | null
  download_url: string | null
  expires_at: string | null
  created_at: string
}
