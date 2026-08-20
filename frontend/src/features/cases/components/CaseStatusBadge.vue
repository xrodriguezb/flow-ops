<script setup lang="ts">
import { computed } from 'vue'
import type { CaseStatus } from '@/features/cases/types'

const props = defineProps<{ status: CaseStatus }>()

const labels: Record<CaseStatus, string> = {
  pending_review: 'Pending review',
  assigned: 'Assigned',
  in_progress: 'In progress',
  escalated: 'Escalated',
  resolved: 'Resolved',
  reopened: 'Reopened',
  closed: 'Closed',
}

const colors: Record<CaseStatus, string> = {
  pending_review: 'bg-slate-100 text-slate-700',
  assigned: 'bg-blue-50 text-blue-700',
  in_progress: 'bg-blue-100 text-blue-800',
  escalated: 'bg-amber-100 text-amber-800',
  resolved: 'bg-emerald-50 text-emerald-700',
  reopened: 'bg-purple-50 text-purple-700',
  closed: 'bg-slate-200 text-slate-600',
}

const label = computed(() => labels[props.status])
const colorClass = computed(() => colors[props.status])
</script>

<template>
  <span :class="['inline-flex rounded-full px-2 py-0.5 text-xs font-medium', colorClass]">
    {{ label }}
  </span>
</template>
