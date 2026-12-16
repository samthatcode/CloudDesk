<template>
  <div>
    <div class="flex flex-wrap items-center justify-between gap-3">
      <h1 class="text-lg font-semibold text-primary">Organizations</h1>
      <button
        type="button"
        class="inline-flex h-9 items-center gap-2 rounded-md bg-brand px-4 text-sm font-medium text-on-brand transition hover:bg-brand-hover"
        @click="formModalOpen = true"
      >
        <Plus :size="16" />
        New organization
      </button>
    </div>

    <div v-if="justCreated" class="mt-4 flex items-start gap-2 rounded-lg border border-brand bg-brand-subtle p-3 text-sm">
      <Info :size="16" class="mt-0.5 shrink-0 text-brand" />
      <div class="min-w-0 flex-1">
        <p class="text-primary">{{ justCreated.name }} is ready. It logs in at:</p>
        <div class="mt-1 flex items-center gap-2">
          <code class="min-w-0 flex-1 truncate rounded bg-surface px-2 py-1 text-xs text-secondary">{{ loginUrl(justCreated) }}</code>
          <button
            type="button"
            class="shrink-0 rounded-md border border-default px-2 py-1 text-xs font-medium text-primary hover:bg-surface-2"
            @click="copyLink(loginUrl(justCreated))"
          >
            {{ copied ? 'Copied!' : 'Copy' }}
          </button>
        </div>
        <p class="mt-1 text-xs text-secondary">Invite its first admin from inside Members once you're in.</p>
      </div>
      <button type="button" class="shrink-0 text-tertiary hover:text-primary" @click="justCreated = null">
        <X :size="16" />
      </button>
    </div>

    <div class="mt-4 rounded-lg border border-subtle bg-surface">
      <template v-if="loading">
        <SkeletonCard v-for="card in 3" :key="card" :avatar="false" :lines="1" />
      </template>

      <EmptyState
        v-else-if="loadError"
        :icon="AlertTriangle"
        error
        title="Couldn't load organizations"
        :description="loadError"
        class="rounded-none border-0"
      />

      <EmptyState
        v-else-if="organizations.length === 0"
        :icon="Building2"
        title="No organizations yet"
        description="Create the first tenant organization."
        action-label="New organization"
        :action-icon="Plus"
        class="rounded-none border-0"
        @action="formModalOpen = true"
      />

      <div v-else class="divide-y divide-subtle">
        <div v-for="org in organizations" :key="org.id" class="flex items-center justify-between gap-3 p-4">
          <div class="min-w-0">
            <p class="truncate text-sm font-medium text-primary">{{ org.name }}</p>
            <p class="mt-0.5 truncate text-xs text-secondary">{{ loginUrl(org) }} · {{ org.members_count }} members</p>
          </div>
          <button
            type="button"
            class="shrink-0 rounded-md border border-default px-2 py-1 text-xs font-medium text-primary hover:bg-surface-2"
            @click="copyLink(loginUrl(org))"
          >
            Copy login link
          </button>
        </div>
      </div>
    </div>

    <Modal v-model="formModalOpen" title="New organization">
      <OrganizationForm @saved="onCreated" @cancel="formModalOpen = false" />
    </Modal>
  </div>
</template>

<script>
import { AlertTriangle, Building2, Info, Plus, X } from '@lucide/vue'

import OrganizationForm from '@/components/organizations/OrganizationForm.vue'
import EmptyState from '@/components/ui/EmptyState.vue'
import Modal from '@/components/ui/Modal.vue'
import SkeletonCard from '@/components/ui/SkeletonCard.vue'
import api from '@/lib/api'
import { copyToClipboard } from '@/lib/clipboard'
import { buildTenantUrl } from '@/lib/tenant'

export default {
  name: 'OrganizationsListView',
  components: { AlertTriangle, Building2, EmptyState, Info, Modal, OrganizationForm, SkeletonCard, X },
  data() {
    return {
      organizations: [],
      loading: true,
      loadError: '',
      formModalOpen: false,
      justCreated: null,
      copied: false,
      // Exposed so the template can pass them as `:icon`/`:action-icon` props.
      Building2,
      AlertTriangle,
      Plus,
    }
  },
  mounted() {
    this.reload()
  },
  methods: {
    async reload() {
      this.loading = true
      this.loadError = ''

      try {
        const response = await api.get('/admin/organizations')
        this.organizations = response.data.data
      } catch (error) {
        this.loadError = error.response?.data?.message ?? 'Please try again.'
      } finally {
        this.loading = false
      }
    },
    loginUrl(org) {
      return buildTenantUrl(org.slug)
    },
    onCreated(org) {
      this.formModalOpen = false
      this.justCreated = org
      this.reload()
    },
    async copyLink(link) {
      await copyToClipboard(link)
      this.copied = true
      setTimeout(() => (this.copied = false), 2000)
    },
  },
}
</script>
