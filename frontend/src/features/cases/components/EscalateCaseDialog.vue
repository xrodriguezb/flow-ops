<script setup lang="ts">
import CaseTextActionDialog from '@/features/cases/components/CaseTextActionDialog.vue'
import { useCaseWorkflow } from '@/features/cases/composables/useCaseWorkflow'

const props = defineProps<{ caseId: string }>()
const emit = defineEmits<{ close: [] }>()

const { escalate } = useCaseWorkflow(() => props.caseId)

async function handleSubmit(reason: string): Promise<void> {
  await escalate.mutateAsync(reason)
  emit('close')
}
</script>

<template>
  <CaseTextActionDialog
    title="Escalate case"
    field-label="Reason"
    submit-label="Escalate"
    :is-pending="escalate.isPending.value"
    :error-message="(escalate.error.value as Error)?.message"
    @close="emit('close')"
    @submit="handleSubmit"
  />
</template>
