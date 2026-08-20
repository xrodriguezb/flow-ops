<script setup lang="ts">
const props = defineProps<{
  currentPage: number
  lastPage: number
  total: number
}>()

const emit = defineEmits<{ change: [page: number] }>()

function go(page: number): void {
  if (page < 1 || page > props.lastPage || page === props.currentPage) return
  emit('change', page)
}
</script>

<template>
  <div class="flex items-center justify-between border-t border-slate-200 px-4 py-3 text-sm text-slate-600">
    <span>{{ total }} case{{ total === 1 ? '' : 's' }}</span>
    <div class="flex items-center gap-2">
      <button
        type="button"
        class="rounded-md px-2 py-1 hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-40"
        :disabled="currentPage <= 1"
        @click="go(currentPage - 1)"
      >
        Previous
      </button>
      <span>Page {{ currentPage }} of {{ Math.max(lastPage, 1) }}</span>
      <button
        type="button"
        class="rounded-md px-2 py-1 hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-40"
        :disabled="currentPage >= lastPage"
        @click="go(currentPage + 1)"
      >
        Next
      </button>
    </div>
  </div>
</template>
