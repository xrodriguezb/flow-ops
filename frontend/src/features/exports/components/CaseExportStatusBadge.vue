<script setup lang="ts">
import { computed } from 'vue'
import type { CaseExportStatus } from '@/features/exports/types'

const props = defineProps<{ status: CaseExportStatus }>()

const labels: Record<CaseExportStatus, string> = {
  pending: 'Pending',
  processing: 'Processing',
  ready: 'Ready',
  failed: 'Failed',
}

const colors: Record<CaseExportStatus, string> = {
  pending: 'bg-slate-100 text-slate-600',
  processing: 'bg-blue-50 text-blue-700',
  ready: 'bg-emerald-50 text-emerald-700',
  failed: 'bg-red-50 text-red-700',
}

const label = computed(() => labels[props.status])
const colorClass = computed(() => colors[props.status])
</script>

<template>
  <span :class="['inline-flex rounded-full px-2 py-0.5 text-xs font-medium', colorClass]">{{ label }}</span>
</template>
