<template>
  <div>
    <h1 class="text-lg font-semibold text-primary">Platform Admin Dashboard</h1>
    <p class="mt-1 text-sm text-secondary">An overview across every organization on CloudDesk.</p>

    <div v-if="loading" class="mt-6 space-y-4">
      <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <SkeletonCard v-for="card in 4" :key="card" :avatar="false" :lines="0" />
      </div>
      <SkeletonCard :avatar="false" :lines="4" />
    </div>

    <EmptyState v-else-if="loadError" :icon="AlertTriangle" error title="Couldn't load the dashboard" :description="loadError" class="mt-6" />

    <div v-else class="mt-6 space-y-4">
      <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-lg border border-subtle bg-surface p-4">
          <p class="text-xs font-medium uppercase tracking-wide text-tertiary">Organizations</p>
          <p class="mt-2 text-2xl font-semibold text-primary">{{ stats.organizations_count }}</p>
        </div>
        <div class="rounded-lg border border-subtle bg-surface p-4">
          <p class="text-xs font-medium uppercase tracking-wide text-tertiary">Active organizations</p>
          <p class="mt-2 text-2xl font-semibold text-primary">{{ stats.active_organizations_count }}</p>
        </div>
        <div class="rounded-lg border border-subtle bg-surface p-4">
          <p class="text-xs font-medium uppercase tracking-wide text-tertiary">Tickets (all orgs)</p>
          <p class="mt-2 text-2xl font-semibold text-primary">{{ stats.tickets_count }}</p>
        </div>
        <div class="rounded-lg border border-subtle bg-surface p-4">
          <p class="text-xs font-medium uppercase tracking-wide text-tertiary">Platform admins</p>
          <p class="mt-2 text-2xl font-semibold text-primary">{{ stats.platform_admins_count }}</p>
        </div>
      </div>

      <div class="rounded-lg border border-subtle bg-surface p-4">
        <div class="flex items-center justify-between">
          <p class="text-sm font-semibold text-primary">Recently created organizations</p>
          <RouterLink :to="{ name: 'admin-organizations' }" class="text-xs font-medium text-brand hover:underline">
            View all
          </RouterLink>
        </div>

        <EmptyState
          v-if="stats.recent_organizations.length === 0"
          :icon="Building2"
          title="No organizations yet"
          class="mt-2 border-0 py-10"
        />

        <div v-else class="mt-3 divide-y divide-subtle">
          <div v-for="org in stats.recent_organizations" :key="org.id" class="flex items-center justify-between py-2.5 text-sm">
            <div>
              <p class="font-medium text-primary">{{ org.name }}</p>
              <p class="text-xs text-tertiary">{{ org.slug }}</p>
            </div>
            <span class="text-secondary">{{ org.members_count }} members</span>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import { AlertTriangle, Building2 } from '@lucide/vue'

import EmptyState from '@/components/ui/EmptyState.vue'
import SkeletonCard from '@/components/ui/SkeletonCard.vue'
import api from '@/lib/api'

export default {
  name: 'AdminDashboardView',
  components: { AlertTriangle, Building2, EmptyState, SkeletonCard },
  data() {
    return {
      stats: null,
      loading: true,
      loadError: '',
      AlertTriangle,
      Building2,
    }
  },
  async mounted() {
    try {
      const response = await api.get('/admin/dashboard')
      this.stats = response.data.data
    } catch (error) {
      this.loadError = error.response?.data?.message ?? 'Please try again.'
    } finally {
      this.loading = false
    }
  },
}
</script>
