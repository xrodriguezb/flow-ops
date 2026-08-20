<script setup lang="ts">
import { computed, toRef } from 'vue'
import { useSlaCountdown } from '@/features/cases/composables/useSlaCountdown'
import type { CaseSlaState } from '@/features/cases/types'

const props = defineProps<{ dueAt: string; state: CaseSlaState }>()

const { label } = useSlaCountdown(toRef(props, 'dueAt'), toRef(props, 'state'))

const colors: Record<CaseSlaState, string> = {
  on_track: 'text-slate-600',
  at_risk: 'text-amber-600',
  breached: 'text-red-600',
  met: 'text-emerald-600',
}

const colorClass = computed(() => colors[props.state])
</script>

<template>
  <span :class="['text-xs font-medium', colorClass]">{{ label }}</span>
</template>
