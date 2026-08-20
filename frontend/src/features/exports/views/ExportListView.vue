<script setup lang="ts">
import { computed } from 'vue'
import AppButton from '@/shared/components/AppButton.vue'
import EmptyState from '@/shared/components/EmptyState.vue'
import ErrorState from '@/shared/components/ErrorState.vue'
import LoadingState from '@/shared/components/LoadingState.vue'
import CaseExportStatusBadge from '@/features/exports/components/CaseExportStatusBadge.vue'
import { useAuthStore } from '@/features/auth/stores/useAuthStore'
import { useExports } from '@/features/exports/composables/useExports'
import { useRequestExport } from '@/features/exports/composables/useRequestExport'

const auth = useAuthStore()
const { data, isPending, isError, refetch } = useExports()
const { mutate: requestExport, isPending: isRequesting, isError: requestFailed } = useRequestExport()

const canRequestExport = computed(() => auth.role === 'admin' || auth.role === 'manager')
const exports = computed(() => data.value?.data ?? [])

function formatTimestamp(value: string): string {
  return new Date(value).toLocaleString(undefined, { dateStyle: 'medium', timeStyle: 'short' })
}
</script>

<template>
  <div>
    <div class="mb-4 flex items-center justify-between">
      <h1 class="text-lg font-semibold text-slate-900">Exports</h1>
      <AppButton
        v-if="canRequestExport"
        :loading="isRequesting"
        :disabled="isRequesting"
        @click="requestExport({})"
      >
        Request export
      </AppButton>
    </div>

    <p v-if="requestFailed" role="alert" class="mb-4 rounded-md bg-red-50 px-3 py-2 text-sm text-red-700">
      Could not request the export.
    </p>

    <div class="overflow-hidden rounded-lg bg-white shadow-sm ring-1 ring-slate-200">
      <LoadingState v-if="isPending" label="Loading exports..." />
      <ErrorState v-else-if="isError" message="Could not load exports." @retry="refetch()" />
      <EmptyState v-else-if="exports.length === 0" message="No exports requested yet." />
      <table v-else class="w-full text-left text-sm">
        <thead class="border-b border-slate-200 text-xs uppercase tracking-wide text-slate-500">
          <tr>
            <th class="px-4 py-2 font-medium">Requested</th>
            <th class="px-4 py-2 font-medium">Status</th>
            <th class="px-4 py-2 font-medium">File</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          <tr v-for="item in exports" :key="item.id">
            <td class="px-4 py-3 text-slate-600">{{ formatTimestamp(item.created_at) }}</td>
            <td class="px-4 py-3"><CaseExportStatusBadge :status="item.status" /></td>
            <td class="px-4 py-3">
              <a
                v-if="item.download_url"
                :href="item.download_url"
                class="font-medium text-blue-600 hover:underline"
              >
                Download CSV
              </a>
              <span v-else-if="item.status === 'failed'" class="text-red-600">
                {{ item.failure_reason ?? 'Export failed.' }}
              </span>
              <span v-else class="text-slate-400">Not ready yet</span>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>
