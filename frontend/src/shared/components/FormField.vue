<script setup lang="ts">
withDefaults(
  defineProps<{
    label: string
    for: string
    errors?: string[]
  }>(),
  {
    errors: () => [],
  },
)
</script>

<template>
  <div>
    <label :for="$props.for" class="block text-sm font-medium text-slate-700">{{ label }}</label>
    <div class="mt-1">
      <slot />
    </div>
    <p v-for="error in errors" :key="error" class="mt-1 text-sm text-red-600">{{ error }}</p>
  </div>
</template>
