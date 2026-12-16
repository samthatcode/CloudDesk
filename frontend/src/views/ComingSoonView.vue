<template>
  <div>
    <div v-if="loading" class="space-y-4">
      <SkeletonBlock width="180px" height="1.5rem" />
      <SkeletonCard :avatar="false" :lines="3" />
      <SkeletonCard :avatar="false" :lines="3" />
    </div>

    <div v-else class="flex flex-col items-center justify-center rounded-lg border border-subtle bg-surface px-4 py-16 text-center">
      <Construction :size="24" class="text-tertiary" />
      <h1 class="mt-3 text-lg font-semibold text-primary">{{ title }}</h1>
      <p class="mt-1 text-sm text-secondary">This screen is coming in a later phase.</p>
    </div>
  </div>
</template>

<script>
import { Construction } from '@lucide/vue'

import SkeletonBlock from '@/components/ui/SkeletonBlock.vue'
import SkeletonCard from '@/components/ui/SkeletonCard.vue'

export default {
  name: 'ComingSoonView',
  components: { Construction, SkeletonBlock, SkeletonCard },
  data() {
    return {
      // A short, deliberate skeleton paint-in on every page transition keeps the loading
      // language consistent across the app, independent of whether a given page has its own
      // data to fetch yet (most will, once Phase 7 wires real requests through these same
      // components).
      loading: true,
    }
  },
  computed: {
    title() {
      return this.$route.meta.title ?? 'Coming soon'
    },
  },
  mounted() {
    window.setTimeout(() => {
      this.loading = false
    }, 200)
  },
}
</script>
