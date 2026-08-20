<script setup lang="ts">
import { ref } from 'vue'
import AppButton from '@/shared/components/AppButton.vue'
import ErrorState from '@/shared/components/ErrorState.vue'
import LoadingState from '@/shared/components/LoadingState.vue'
import AssignCaseDialog from '@/features/cases/components/AssignCaseDialog.vue'
import CaseActivityTimeline from '@/features/cases/components/CaseActivityTimeline.vue'
import CaseComments from '@/features/cases/components/CaseComments.vue'
import CasePriorityBadge from '@/features/cases/components/CasePriorityBadge.vue'
import CaseSlaIndicator from '@/features/cases/components/CaseSlaIndicator.vue'
import CaseStatusBadge from '@/features/cases/components/CaseStatusBadge.vue'
import EscalateCaseDialog from '@/features/cases/components/EscalateCaseDialog.vue'
import ReopenCaseDialog from '@/features/cases/components/ReopenCaseDialog.vue'
import ResolveCaseDialog from '@/features/cases/components/ResolveCaseDialog.vue'
import { useCase } from '@/features/cases/composables/useCase'
import { useCaseActivity } from '@/features/cases/composables/useCaseActivity'
import { useCaseComments } from '@/features/cases/composables/useCaseComments'
import { useCasePermissions } from '@/features/cases/composables/useCasePermissions'
import { useCaseWorkflow } from '@/features/cases/composables/useCaseWorkflow'

const props = defineProps<{ id: string }>()

const { data: caseDetail, isPending, isError, refetch } = useCase(() => props.id)
const { data: activity, isPending: isActivityPending } = useCaseActivity(() => props.id)
const { data: comments } = useCaseComments(() => props.id)
const { start, close } = useCaseWorkflow(() => props.id)
const permissions = useCasePermissions(caseDetail)

type DialogName = 'assign' | 'escalate' | 'resolve' | 'reopen' | null
const openDialog = ref<DialogName>(null)
</script>

<template>
  <LoadingState v-if="isPending" label="Loading case..." />
  <ErrorState v-else-if="isError || !caseDetail" message="Could not load this case." @retry="refetch()" />

  <div v-else class="space-y-6">
    <div class="rounded-lg bg-white p-6 shadow-sm ring-1 ring-slate-200">
      <div class="flex items-start justify-between gap-4">
        <div>
          <h1 class="text-lg font-semibold text-slate-900">{{ caseDetail.title }}</h1>
          <p class="mt-1 text-sm text-slate-600">{{ caseDetail.description }}</p>
        </div>
        <div class="flex flex-none flex-col items-end gap-1">
          <CaseStatusBadge :status="caseDetail.status" />
          <CasePriorityBadge :priority="caseDetail.priority" />
        </div>
      </div>

      <dl class="mt-4 grid grid-cols-2 gap-4 text-sm sm:grid-cols-4">
        <div>
          <dt class="text-slate-500">Assignee</dt>
          <dd class="text-slate-900">{{ caseDetail.assignee?.name ?? 'Unassigned' }}</dd>
        </div>
        <div>
          <dt class="text-slate-500">Created by</dt>
          <dd class="text-slate-900">{{ caseDetail.created_by.name }}</dd>
        </div>
        <div>
          <dt class="text-slate-500">SLA</dt>
          <dd><CaseSlaIndicator :due-at="caseDetail.sla.due_at" :state="caseDetail.sla.state" /></dd>
        </div>
        <div>
          <dt class="text-slate-500">Created</dt>
          <dd class="text-slate-900">{{ new Date(caseDetail.created_at).toLocaleDateString() }}</dd>
        </div>
      </dl>

      <p v-if="caseDetail.resolution" class="mt-4 rounded-md bg-emerald-50 p-3 text-sm text-emerald-800">
        <strong>Resolution:</strong> {{ caseDetail.resolution }}
      </p>
      <p v-if="caseDetail.escalation_reason" class="mt-4 rounded-md bg-amber-50 p-3 text-sm text-amber-800">
        <strong>Escalation reason:</strong> {{ caseDetail.escalation_reason }}
      </p>

      <div class="mt-6 flex flex-wrap gap-2">
        <AppButton v-if="permissions.canAssign.value" variant="secondary" @click="openDialog = 'assign'">
          Assign
        </AppButton>
        <AppButton
          v-if="permissions.canStart.value"
          variant="secondary"
          :loading="start.isPending.value"
          @click="start.mutate()"
        >
          Start
        </AppButton>
        <AppButton v-if="permissions.canEscalate.value" variant="secondary" @click="openDialog = 'escalate'">
          Escalate
        </AppButton>
        <AppButton v-if="permissions.canResolve.value" variant="primary" @click="openDialog = 'resolve'">
          Resolve
        </AppButton>
        <AppButton v-if="permissions.canReopen.value" variant="secondary" @click="openDialog = 'reopen'">
          Reopen
        </AppButton>
        <AppButton
          v-if="permissions.canClose.value"
          variant="secondary"
          :loading="close.isPending.value"
          @click="close.mutate()"
        >
          Close
        </AppButton>
      </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
      <div class="rounded-lg bg-white p-6 shadow-sm ring-1 ring-slate-200">
        <h2 class="mb-4 text-sm font-semibold text-slate-900">Activity</h2>
        <CaseActivityTimeline :activity="activity ?? []" :is-pending="isActivityPending" />
      </div>

      <div class="rounded-lg bg-white p-6 shadow-sm ring-1 ring-slate-200">
        <h2 class="mb-4 text-sm font-semibold text-slate-900">Comments</h2>
        <CaseComments :case-id="id" :comments="comments ?? []" :can-comment="permissions.canComment.value" />
      </div>
    </div>

    <AssignCaseDialog v-if="openDialog === 'assign'" :case-id="id" @close="openDialog = null" />
    <EscalateCaseDialog v-if="openDialog === 'escalate'" :case-id="id" @close="openDialog = null" />
    <ResolveCaseDialog v-if="openDialog === 'resolve'" :case-id="id" @close="openDialog = null" />
    <ReopenCaseDialog v-if="openDialog === 'reopen'" :case-id="id" @close="openDialog = null" />
  </div>
</template>
