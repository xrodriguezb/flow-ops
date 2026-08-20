<script setup lang="ts">
import { reactive } from 'vue'
import AppButton from '@/shared/components/AppButton.vue'
import FormField from '@/shared/components/FormField.vue'
import { useLogin } from '@/features/auth/composables/useLogin'

const form = reactive({ email: '', password: '' })
const { isSubmitting, generalError, fieldErrors, submit } = useLogin()

function handleSubmit(): void {
  void submit({ email: form.email, password: form.password })
}
</script>

<template>
  <div class="flex min-h-screen items-center justify-center bg-slate-50 px-4">
    <div class="w-full max-w-sm">
      <div class="mb-8 text-center">
        <h1 class="text-2xl font-semibold text-slate-900">FlowOps</h1>
        <p class="mt-1 text-sm text-slate-500">Sign in to manage operational cases.</p>
      </div>

      <form class="space-y-4 rounded-lg bg-white p-6 shadow-sm ring-1 ring-slate-200" @submit.prevent="handleSubmit">
        <div
          v-if="generalError"
          role="alert"
          class="rounded-md bg-red-50 px-3 py-2 text-sm text-red-700"
        >
          {{ generalError }}
        </div>

        <FormField label="Email" for="email" :errors="fieldErrors.email">
          <input
            id="email"
            v-model="form.email"
            type="email"
            name="email"
            autocomplete="email"
            required
            class="block w-full rounded-md border-0 px-3 py-1.5 text-slate-900 shadow-sm ring-1 ring-inset ring-slate-300 focus:ring-2 focus:ring-inset focus:ring-blue-600"
          >
        </FormField>

        <FormField label="Password" for="password" :errors="fieldErrors.password">
          <input
            id="password"
            v-model="form.password"
            type="password"
            name="password"
            autocomplete="current-password"
            required
            class="block w-full rounded-md border-0 px-3 py-1.5 text-slate-900 shadow-sm ring-1 ring-inset ring-slate-300 focus:ring-2 focus:ring-inset focus:ring-blue-600"
          >
        </FormField>

        <AppButton type="submit" class="w-full" :loading="isSubmitting" :disabled="isSubmitting">
          Sign in
        </AppButton>
      </form>
    </div>
  </div>
</template>
