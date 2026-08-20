<script setup lang="ts">
import { computed, ref } from 'vue'
import AppButton from '@/shared/components/AppButton.vue'
import EmptyState from '@/shared/components/EmptyState.vue'
import ErrorState from '@/shared/components/ErrorState.vue'
import LoadingState from '@/shared/components/LoadingState.vue'
import Pagination from '@/shared/components/Pagination.vue'
import CaseFiltersBar from '@/features/cases/components/CaseFiltersBar.vue'
import CaseTable from '@/features/cases/components/CaseTable.vue'
import CreateCaseDialog from '@/features/cases/components/CreateCaseDialog.vue'
import { useCases } from '@/features/cases/composables/useCases'
import type { CaseFilters } from '@/features/cases/types'

const filters = ref<CaseFilters>({ page: 1, per_page: 25 })
const showCreateDialog = ref(false)

const { data, isPending, isError, refetch } = useCases(filters)

const cases = computed(() => data.value?.data ?? [])
const meta = computed(() => data.value?.meta)

function goToPage(page: number): void {
  filters.value = { ...filters.value, page }
}
</script>

<template>
  <div>
    <div class="mb-4 flex items-center justify-between">
      <h1 class="text-lg font-semibold text-slate-900">Cases</h1>
      <AppButton @click="showCreateDialog = true">New case</AppButton>
    </div>

    <div class="overflow-hidden rounded-lg bg-white shadow-sm ring-1 ring-slate-200">
      <CaseFiltersBar v-model="filters" />

      <LoadingState v-if="isPending" label="Loading cases..." />
      <ErrorState v-else-if="isError" message="Could not load cases." @retry="refetch()" />
      <EmptyState v-else-if="cases.length === 0" message="No cases match these filters." />
      <template v-else>
        <CaseTable :cases="cases" />
        <Pagination
          v-if="meta"
          :current-page="meta.current_page"
          :last-page="meta.last_page"
          :total="meta.total"
          @change="goToPage"
        />
      </template>
    </div>

    <CreateCaseDialog v-if="showCreateDialog" @close="showCreateDialog = false" />
  </div>
</template>
