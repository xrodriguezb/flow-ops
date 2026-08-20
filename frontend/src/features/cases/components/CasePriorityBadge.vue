<script setup lang="ts">
import { computed } from 'vue'
import type { CasePriority } from '@/features/cases/types'

const props = defineProps<{ priority: CasePriority }>()

const labels: Record<CasePriority, string> = {
  low: 'Low',
  normal: 'Normal',
  high: 'High',
  critical: 'Critical',
}

const colors: Record<CasePriority, string> = {
  low: 'bg-slate-100 text-slate-600',
  normal: 'bg-sky-50 text-sky-700',
  high: 'bg-orange-50 text-orange-700',
  critical: 'bg-red-50 text-red-700',
}

const label = computed(() => labels[props.priority])
const colorClass = computed(() => colors[props.priority])
</script>

<template>
  <span :class="['inline-flex rounded-full px-2 py-0.5 text-xs font-medium', colorClass]">
    {{ label }}
  </span>
</template>
