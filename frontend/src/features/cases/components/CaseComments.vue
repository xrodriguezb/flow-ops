<script setup lang="ts">
import { ref } from 'vue'
import AppButton from '@/shared/components/AppButton.vue'
import EmptyState from '@/shared/components/EmptyState.vue'
import { useAddCaseComment } from '@/features/cases/composables/useAddCaseComment'
import type { CaseComment } from '@/features/cases/types'

const props = defineProps<{ caseId: string; comments: CaseComment[]; canComment: boolean }>()

const { mutateAsync, isPending } = useAddCaseComment(() => props.caseId)
const body = ref('')

async function handleSubmit(): Promise<void> {
  if (!body.value.trim()) return
  await mutateAsync(body.value.trim())
  body.value = ''
}

function formatTimestamp(value: string): string {
  return new Date(value).toLocaleString(undefined, { dateStyle: 'medium', timeStyle: 'short' })
}
</script>

<template>
  <div class="space-y-4">
    <EmptyState v-if="comments.length === 0" message="No comments yet." />
    <ul v-else class="space-y-3">
      <li v-for="comment in comments" :key="comment.id" class="rounded-md bg-slate-50 p-3 text-sm">
        <p class="text-slate-900">{{ comment.body }}</p>
        <p class="mt-1 text-xs text-slate-500">
          {{ comment.author.name }} &middot; {{ formatTimestamp(comment.created_at) }}
        </p>
      </li>
    </ul>

    <form v-if="canComment" class="flex gap-2" @submit.prevent="handleSubmit">
      <label for="comment-body" class="sr-only">Add a comment</label>
      <input
        id="comment-body"
        v-model="body"
        type="text"
        placeholder="Add a comment"
        class="block w-full rounded-md border-0 px-3 py-1.5 text-slate-900 shadow-sm ring-1 ring-inset ring-slate-300 focus:ring-2 focus:ring-inset focus:ring-blue-600"
      >
      <AppButton type="submit" :loading="isPending" :disabled="isPending">Post</AppButton>
    </form>
  </div>
</template>
