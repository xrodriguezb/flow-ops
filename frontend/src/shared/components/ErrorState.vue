<script setup lang="ts">
withDefaults(defineProps<{ message?: string }>(), {
  message: 'Something went wrong loading this data.',
})

defineEmits<{ retry: [] }>()
</script>

<template>
  <div class="flex flex-col items-center justify-center gap-3 py-12 text-center" role="alert">
    <p class="text-sm text-red-600">{{ message }}</p>
    <button
      type="button"
      class="text-sm font-medium text-blue-600 hover:underline"
      @click="$emit('retry')"
    >
      Try again
    </button>
  </div>
</template>
