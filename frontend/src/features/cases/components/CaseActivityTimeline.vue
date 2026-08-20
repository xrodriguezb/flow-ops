<script setup lang="ts">
import EmptyState from '@/shared/components/EmptyState.vue'
import LoadingState from '@/shared/components/LoadingState.vue'
import type { CaseActivity } from '@/features/cases/types'

defineProps<{ activity: CaseActivity[]; isPending: boolean }>()

function formatTimestamp(value: string): string {
  return new Date(value).toLocaleString(undefined, {
    dateStyle: 'medium',
    timeStyle: 'short',
  })
}
</script>

<template>
  <LoadingState v-if="isPending" label="Loading activity..." />
  <EmptyState v-else-if="activity.length === 0" message="No activity recorded yet." />
  <ol v-else class="space-y-4">
    <li v-for="entry in activity" :key="entry.id" class="flex gap-3 text-sm">
      <div class="mt-1 h-2 w-2 flex-none rounded-full bg-slate-300" />
      <div>
        <p class="text-slate-900">{{ entry.description }}</p>
        <p class="text-xs text-slate-500">
          {{ entry.actor?.name ?? 'System' }} &middot; {{ formatTimestamp(entry.created_at) }}
        </p>
      </div>
    </li>
  </ol>
</template>
