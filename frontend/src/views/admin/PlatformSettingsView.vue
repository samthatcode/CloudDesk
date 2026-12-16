<template>
  <div>
    <h1 class="text-lg font-semibold text-primary">Platform settings</h1>
    <p class="mt-1 text-sm text-secondary">Read-only system information for this CloudDesk instance.</p>

    <div v-if="loading" class="mt-6">
      <SkeletonCard :avatar="false" :lines="6" />
    </div>

    <EmptyState v-else-if="loadError" :icon="AlertTriangle" error title="Couldn't load settings" :description="loadError" class="mt-6" />

    <div v-else class="mt-6 overflow-hidden rounded-lg border border-subtle bg-surface">
      <dl class="divide-y divide-subtle">
        <div v-for="row in rows" :key="row.label" class="flex items-center justify-between px-4 py-3 text-sm">
          <dt class="text-secondary">{{ row.label }}</dt>
          <dd class="font-mono text-xs text-primary">{{ row.value }}</dd>
        </div>
      </dl>
    </div>
  </div>
</template>

<script>
import { AlertTriangle } from '@lucide/vue'

import EmptyState from '@/components/ui/EmptyState.vue'
import SkeletonCard from '@/components/ui/SkeletonCard.vue'
import api from '@/lib/api'

export default {
  name: 'PlatformSettingsView',
  components: { AlertTriangle, EmptyState, SkeletonCard },
  data() {
    return {
      settings: null,
      loading: true,
      loadError: '',
      AlertTriangle,
    }
  },
  computed: {
    rows() {
      if (!this.settings) return []

      return [
        { label: 'Application name', value: this.settings.app_name },
        { label: 'Environment', value: this.settings.app_env },
        { label: 'Central domain', value: this.settings.central_domain ?? '—' },
        { label: 'Frontend URL', value: this.settings.frontend_url },
        { label: 'Mail driver', value: this.settings.mail_driver },
        { label: 'Queue connection', value: this.settings.queue_connection },
        { label: 'PHP version', value: this.settings.php_version },
        { label: 'Laravel version', value: this.settings.laravel_version },
      ]
    },
  },
  async mounted() {
    try {
      const response = await api.get('/admin/settings')
      this.settings = response.data.data
    } catch (error) {
      this.loadError = error.response?.data?.message ?? 'Please try again.'
    } finally {
      this.loading = false
    }
  },
}
</script>
