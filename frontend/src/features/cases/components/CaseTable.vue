<script setup lang="ts">
import { RouterLink } from 'vue-router'
import CasePriorityBadge from '@/features/cases/components/CasePriorityBadge.vue'
import CaseSlaIndicator from '@/features/cases/components/CaseSlaIndicator.vue'
import CaseStatusBadge from '@/features/cases/components/CaseStatusBadge.vue'
import type { CaseSummary } from '@/features/cases/types'

defineProps<{ cases: CaseSummary[] }>()
</script>

<template>
  <table class="w-full text-left text-sm">
    <thead class="border-b border-slate-200 text-xs uppercase tracking-wide text-slate-500">
      <tr>
        <th class="px-4 py-2 font-medium">Case</th>
        <th class="px-4 py-2 font-medium">Status</th>
        <th class="px-4 py-2 font-medium">Priority</th>
        <th class="px-4 py-2 font-medium">Assignee</th>
        <th class="px-4 py-2 font-medium">SLA</th>
      </tr>
    </thead>
    <tbody class="divide-y divide-slate-100">
      <tr v-for="item in cases" :key="item.id" class="hover:bg-slate-50">
        <td class="px-4 py-3">
          <RouterLink
            :to="{ name: 'case-detail', params: { id: item.id } }"
            class="font-medium text-slate-900 hover:text-blue-600"
          >
            {{ item.title }}
          </RouterLink>
        </td>
        <td class="px-4 py-3"><CaseStatusBadge :status="item.status" /></td>
        <td class="px-4 py-3"><CasePriorityBadge :priority="item.priority" /></td>
        <td class="px-4 py-3 text-slate-600">{{ item.assignee?.name ?? 'Unassigned' }}</td>
        <td class="px-4 py-3">
          <CaseSlaIndicator :due-at="item.sla.due_at" :state="item.sla.state" />
        </td>
      </tr>
    </tbody>
  </table>
</template>
