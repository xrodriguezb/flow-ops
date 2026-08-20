<script setup lang="ts">
import { reactive } from 'vue'
import { useRouter } from 'vue-router'
import AppButton from '@/shared/components/AppButton.vue'
import AppDialog from '@/shared/components/AppDialog.vue'
import FormField from '@/shared/components/FormField.vue'
import { useCreateCase } from '@/features/cases/composables/useCreateCase'
import { ApiError } from '@/shared/api/httpClient'
import type { CasePriority, CreateCasePayload } from '@/features/cases/types'

const emit = defineEmits<{ close: [] }>()

const router = useRouter()
const { mutateAsync, isPending } = useCreateCase()
const form = reactive<CreateCasePayload>({ title: '', description: '', priority: 'normal' })
const fieldErrors = reactive<Record<string, string[]>>({})

async function handleSubmit(): Promise<void> {
  Object.keys(fieldErrors).forEach((key) => delete fieldErrors[key])

  try {
    const created = await mutateAsync(form)
    emit('close')
    await router.push({ name: 'case-detail', params: { id: created.id } })
  } catch (error) {
    if (error instanceof ApiError && error.isValidationError) {
      Object.assign(fieldErrors, error.details as Record<string, string[]>)
    }
  }
}
</script>

<template>
  <AppDialog title="New case" @close="emit('close')">
    <form class="space-y-4" @submit.prevent="handleSubmit">
      <FormField label="Title" for="case-title" :errors="fieldErrors.title">
        <input
          id="case-title"
          v-model="form.title"
          type="text"
          required
          class="block w-full rounded-md border-0 px-3 py-1.5 text-slate-900 shadow-sm ring-1 ring-inset ring-slate-300 focus:ring-2 focus:ring-inset focus:ring-blue-600"
        >
      </FormField>

      <FormField label="Description" for="case-description" :errors="fieldErrors.description">
        <textarea
          id="case-description"
          v-model="form.description"
          rows="4"
          required
          class="block w-full rounded-md border-0 px-3 py-1.5 text-slate-900 shadow-sm ring-1 ring-inset ring-slate-300 focus:ring-2 focus:ring-inset focus:ring-blue-600"
        />
      </FormField>

      <FormField label="Priority" for="case-priority" :errors="fieldErrors.priority">
        <select
          id="case-priority"
          v-model="form.priority as CasePriority"
          class="block w-full rounded-md border-0 px-3 py-1.5 text-slate-900 shadow-sm ring-1 ring-inset ring-slate-300 focus:ring-2 focus:ring-inset focus:ring-blue-600"
        >
          <option value="low">Low</option>
          <option value="normal">Normal</option>
          <option value="high">High</option>
          <option value="critical">Critical</option>
        </select>
      </FormField>

      <div class="flex justify-end gap-2 pt-2">
        <AppButton variant="secondary" type="button" @click="emit('close')">Cancel</AppButton>
        <AppButton type="submit" variant="primary" :loading="isPending" :disabled="isPending">
          Create case
        </AppButton>
      </div>
    </form>
  </AppDialog>
</template>
