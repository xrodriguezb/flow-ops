<script setup lang="ts">
import { ref } from 'vue'
import AppButton from '@/shared/components/AppButton.vue'
import AppDialog from '@/shared/components/AppDialog.vue'
import FormField from '@/shared/components/FormField.vue'

const props = defineProps<{
  title: string
  fieldLabel: string
  submitLabel: string
  isPending: boolean
  errorMessage?: string
}>()

const emit = defineEmits<{ close: []; submit: [value: string] }>()

const value = ref('')

function handleSubmit(): void {
  if (!value.value.trim()) return
  emit('submit', value.value.trim())
}
</script>

<template>
  <AppDialog :title="props.title" @close="emit('close')">
    <form class="space-y-4" @submit.prevent="handleSubmit">
      <FormField :label="fieldLabel" for="action-value">
        <textarea
          id="action-value"
          v-model="value"
          rows="4"
          required
          class="block w-full rounded-md border-0 px-3 py-1.5 text-slate-900 shadow-sm ring-1 ring-inset ring-slate-300 focus:ring-2 focus:ring-inset focus:ring-blue-600"
        />
      </FormField>

      <p v-if="errorMessage" class="text-sm text-red-600">{{ errorMessage }}</p>

      <div class="flex justify-end gap-2 pt-2">
        <AppButton variant="secondary" type="button" @click="emit('close')">Cancel</AppButton>
        <AppButton type="submit" :loading="isPending" :disabled="isPending">
          {{ submitLabel }}
        </AppButton>
      </div>
    </form>
  </AppDialog>
</template>
