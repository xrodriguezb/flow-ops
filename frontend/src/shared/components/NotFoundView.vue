<script setup lang="ts">
import { RouterLink } from 'vue-router'
</script>

<template>
  <div class="flex min-h-screen flex-col items-center justify-center gap-3 text-center">
    <p class="text-sm font-medium text-slate-500">404</p>
    <h1 class="text-xl font-semibold text-slate-900">Page not found</h1>
    <p class="text-sm text-slate-600">The page you are looking for does not exist.</p>
    <RouterLink to="/" class="text-sm font-medium text-blue-600 hover:underline">
      Back to cases
    </RouterLink>
  </div>
</template>
