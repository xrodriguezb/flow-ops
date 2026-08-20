<script setup lang="ts">
import type { CaseFilters } from '@/features/cases/types'

const filters = defineModel<CaseFilters>({ required: true })

function update<K extends keyof CaseFilters>(key: K, value: CaseFilters[K]): void {
  filters.value = { ...filters.value, [key]: value || undefined, page: 1 }
}
</script>

<template>
  <div class="flex flex-wrap items-center gap-3 border-b border-slate-200 bg-white px-4 py-3">
    <input
      type="search"
      placeholder="Search cases"
      class="w-56 rounded-md border-0 px-3 py-1.5 text-sm text-slate-900 shadow-sm ring-1 ring-inset ring-slate-300 focus:ring-2 focus:ring-inset focus:ring-blue-600"
      :value="filters.search ?? ''"
      @input="update('search', ($event.target as HTMLInputElement).value)"
    >

    <select
      class="rounded-md border-0 px-2 py-1.5 text-sm text-slate-900 shadow-sm ring-1 ring-inset ring-slate-300 focus:ring-2 focus:ring-inset focus:ring-blue-600"
      :value="filters.status ?? ''"
      aria-label="Filter by status"
      @change="update('status', ($event.target as HTMLSelectElement).value as CaseFilters['status'])"
    >
      <option value="">All statuses</option>
      <option value="pending_review">Pending review</option>
      <option value="assigned">Assigned</option>
      <option value="in_progress">In progress</option>
      <option value="escalated">Escalated</option>
      <option value="resolved">Resolved</option>
      <option value="reopened">Reopened</option>
      <option value="closed">Closed</option>
    </select>

    <select
      class="rounded-md border-0 px-2 py-1.5 text-sm text-slate-900 shadow-sm ring-1 ring-inset ring-slate-300 focus:ring-2 focus:ring-inset focus:ring-blue-600"
      :value="filters.priority ?? ''"
      aria-label="Filter by priority"
      @change="update('priority', ($event.target as HTMLSelectElement).value as CaseFilters['priority'])"
    >
      <option value="">All priorities</option>
      <option value="low">Low</option>
      <option value="normal">Normal</option>
      <option value="high">High</option>
      <option value="critical">Critical</option>
    </select>

    <select
      class="rounded-md border-0 px-2 py-1.5 text-sm text-slate-900 shadow-sm ring-1 ring-inset ring-slate-300 focus:ring-2 focus:ring-inset focus:ring-blue-600"
      :value="filters.sla_state ?? ''"
      aria-label="Filter by SLA state"
      @change="update('sla_state', ($event.target as HTMLSelectElement).value as CaseFilters['sla_state'])"
    >
      <option value="">Any SLA state</option>
      <option value="on_track">On track</option>
      <option value="at_risk">At risk</option>
      <option value="breached">Breached</option>
      <option value="met">Met</option>
    </select>
  </div>
</template>
