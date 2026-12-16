<template>
  <div>
    <h1 class="text-lg font-semibold text-primary">
      Welcome back{{ user?.name ? `, ${user.name.split(' ')[0]}` : '' }}
    </h1>
    <p class="mt-1 text-sm text-secondary">{{ currentOrganization?.name }}</p>

    <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
      <template v-if="loading">
        <SkeletonCard v-for="card in 3" :key="card" :avatar="false" :lines="0" />
      </template>

      <template v-else>
        <div v-for="stat in stats" :key="stat.label" class="rounded-lg border border-subtle bg-surface p-4">
          <p class="text-xs font-medium uppercase tracking-wide text-tertiary">{{ stat.label }}</p>
          <p class="mt-2 text-2xl font-semibold text-primary">{{ stat.value }}</p>
        </div>
      </template>
    </div>

    <p v-if="loadError" class="mt-4 text-sm text-danger">
      Couldn't load ticket stats: {{ loadError }}
    </p>
  </div>
</template>

<script>
import { mapState } from 'pinia'

import SkeletonCard from '@/components/ui/SkeletonCard.vue'
import api from '@/lib/api'
import { useAuthStore } from '@/stores/auth'

export default {
  name: 'DashboardView',
  components: { SkeletonCard },
  data() {
    return {
      loading: true,
      loadError: '',
      counts: { total: 0, open: 0, resolved: 0 },
    }
  },
  computed: {
    ...mapState(useAuthStore, ['user', 'currentOrganization']),
    stats() {
      return [
        { label: 'Total tickets', value: this.counts.total },
        { label: 'Open tickets', value: this.counts.open },
        { label: 'Resolved tickets', value: this.counts.resolved },
      ]
    },
  },
  async mounted() {
    try {
      const [total, open, resolved] = await Promise.all([
        api.get('/tickets', { params: { per_page: 1 } }),
        api.get('/tickets', { params: { per_page: 1, status: 'open' } }),
        api.get('/tickets', { params: { per_page: 1, status: 'resolved' } }),
      ])
      this.counts = {
        total: total.data.total,
        open: open.data.total,
        resolved: resolved.data.total,
      }
    } catch (error) {
      this.loadError = error.response?.data?.message ?? 'please try again later.'
    } finally {
      this.loading = false
    }
  },
}
</script>
