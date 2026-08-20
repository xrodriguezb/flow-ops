<script setup lang="ts">
withDefaults(defineProps<{ message?: string }>(), {
  message: 'Nothing to show here yet.',
})
</script>

<template>
  <div class="flex flex-col items-center justify-center py-12 text-center text-sm text-slate-500">
    {{ message }}
  </div>
</template>
