<template>
  <div v-if="lastPage > 1" class="flex items-center justify-between gap-2 pt-3">
    <p class="text-sm text-secondary">
      Page {{ currentPage }} of {{ lastPage }} &middot; {{ total }} total
    </p>

    <div class="flex items-center gap-1">
      <button
        type="button"
        class="flex h-8 w-8 items-center justify-center rounded-md text-secondary hover:bg-surface-2 hover:text-primary disabled:cursor-not-allowed disabled:opacity-50"
        :disabled="currentPage <= 1"
        @click="$emit('update:page', currentPage - 1)"
      >
        <ChevronLeft :size="16" />
      </button>

      <button
        v-for="page in pageNumbers"
        :key="page"
        type="button"
        class="flex h-8 w-8 items-center justify-center rounded-md text-sm font-medium"
        :class="page === currentPage ? 'bg-brand-subtle text-brand' : 'text-secondary hover:bg-surface-2 hover:text-primary'"
        @click="$emit('update:page', page)"
      >
        {{ page }}
      </button>

      <button
        type="button"
        class="flex h-8 w-8 items-center justify-center rounded-md text-secondary hover:bg-surface-2 hover:text-primary disabled:cursor-not-allowed disabled:opacity-50"
        :disabled="currentPage >= lastPage"
        @click="$emit('update:page', currentPage + 1)"
      >
        <ChevronRight :size="16" />
      </button>
    </div>
  </div>
</template>

<script>
import { ChevronLeft, ChevronRight } from '@lucide/vue'

export default {
  name: 'Pagination',
  components: { ChevronLeft, ChevronRight },
  props: {
    currentPage: { type: Number, required: true },
    lastPage: { type: Number, required: true },
    total: { type: Number, required: true },
  },
  emits: ['update:page'],
  computed: {
    pageNumbers() {
      // At most 5 page buttons, centered on the current page where possible.
      const windowSize = 5
      let start = Math.max(1, this.currentPage - Math.floor(windowSize / 2))
      const end = Math.min(this.lastPage, start + windowSize - 1)
      start = Math.max(1, end - windowSize + 1)

      return Array.from({ length: end - start + 1 }, (_, i) => start + i)
    },
  },
}
</script>
