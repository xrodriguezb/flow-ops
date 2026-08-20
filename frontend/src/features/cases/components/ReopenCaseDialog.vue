<script setup lang="ts">
import CaseTextActionDialog from '@/features/cases/components/CaseTextActionDialog.vue'
import { useCaseWorkflow } from '@/features/cases/composables/useCaseWorkflow'

const props = defineProps<{ caseId: string }>()
const emit = defineEmits<{ close: [] }>()

const { reopen } = useCaseWorkflow(() => props.caseId)

async function handleSubmit(reason: string): Promise<void> {
  await reopen.mutateAsync(reason)
  emit('close')
}
</script>

<template>
  <CaseTextActionDialog
    title="Reopen case"
    field-label="Reason"
    submit-label="Reopen"
    :is-pending="reopen.isPending.value"
    :error-message="(reopen.error.value as Error)?.message"
    @close="emit('close')"
    @submit="handleSubmit"
  />
</template>
