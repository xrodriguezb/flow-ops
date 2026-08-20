<script setup lang="ts">
withDefaults(defineProps<{ label?: string }>(), { label: 'Loading...' })
</script>

<template>
  <div class="flex items-center justify-center py-12 text-sm text-slate-500" role="status">
    <span class="mr-2 h-4 w-4 animate-spin rounded-full border-2 border-slate-300 border-t-slate-600" />
    {{ label }}
  </div>
</template>
