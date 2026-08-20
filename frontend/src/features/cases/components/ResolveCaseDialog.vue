<script setup lang="ts">
import CaseTextActionDialog from '@/features/cases/components/CaseTextActionDialog.vue'
import { useCaseWorkflow } from '@/features/cases/composables/useCaseWorkflow'

const props = defineProps<{ caseId: string }>()
const emit = defineEmits<{ close: [] }>()

const { resolve } = useCaseWorkflow(() => props.caseId)

async function handleSubmit(resolution: string): Promise<void> {
  await resolve.mutateAsync(resolution)
  emit('close')
}
</script>

<template>
  <CaseTextActionDialog
    title="Resolve case"
    field-label="Resolution"
    submit-label="Resolve"
    :is-pending="resolve.isPending.value"
    :error-message="(resolve.error.value as Error)?.message"
    @close="emit('close')"
    @submit="handleSubmit"
  />
</template>
