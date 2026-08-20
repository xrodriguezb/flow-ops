<script setup lang="ts">
import { ref } from 'vue'
import AppButton from '@/shared/components/AppButton.vue'
import AppDialog from '@/shared/components/AppDialog.vue'
import FormField from '@/shared/components/FormField.vue'
import { useAgents } from '@/features/users/composables/useAgents'
import { useCaseWorkflow } from '@/features/cases/composables/useCaseWorkflow'

const props = defineProps<{ caseId: string }>()
const emit = defineEmits<{ close: [] }>()

const { data: agents } = useAgents()
const { assign } = useCaseWorkflow(() => props.caseId)
const agentId = ref('')

async function handleSubmit(): Promise<void> {
  if (!agentId.value) return
  await assign.mutateAsync(agentId.value)
  emit('close')
}
</script>

<template>
  <AppDialog title="Assign case" @close="emit('close')">
    <form class="space-y-4" @submit.prevent="handleSubmit">
      <FormField label="Agent" for="assign-agent">
        <select
          id="assign-agent"
          v-model="agentId"
          required
          class="block w-full rounded-md border-0 px-3 py-1.5 text-slate-900 shadow-sm ring-1 ring-inset ring-slate-300 focus:ring-2 focus:ring-inset focus:ring-blue-600"
        >
          <option value="" disabled>Select an agent</option>
          <option v-for="agent in agents" :key="agent.id" :value="agent.id">{{ agent.name }}</option>
        </select>
      </FormField>

      <p v-if="assign.isError.value" class="text-sm text-red-600">
        {{ (assign.error.value as Error)?.message }}
      </p>

      <div class="flex justify-end gap-2 pt-2">
        <AppButton variant="secondary" type="button" @click="emit('close')">Cancel</AppButton>
        <AppButton type="submit" :loading="assign.isPending.value" :disabled="assign.isPending.value">
          Assign
        </AppButton>
      </div>
    </form>
  </AppDialog>
</template>
