<script setup lang="ts">
import { RouterLink } from 'vue-router'
</script>

<template>
  <div class="flex min-h-screen flex-col items-center justify-center gap-3 text-center">
    <p class="text-sm font-medium text-slate-500">403</p>
    <h1 class="text-xl font-semibold text-slate-900">Access denied</h1>
    <p class="text-sm text-slate-600">You do not have permission to perform this action.</p>
    <RouterLink to="/" class="text-sm font-medium text-blue-600 hover:underline">
      Back to cases
    </RouterLink>
  </div>
</template>
