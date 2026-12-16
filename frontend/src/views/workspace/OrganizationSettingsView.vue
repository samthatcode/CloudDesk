<template>
  <div class="max-w-lg">
    <h1 class="text-lg font-semibold text-primary">Organization settings</h1>

    <SkeletonCard v-if="loading" class="mt-4" :avatar="false" :lines="3" />

    <EmptyState v-else-if="loadError" :icon="AlertTriangle" error title="Couldn't load settings" :description="loadError" class="mt-4" />

    <form v-else class="mt-4 space-y-4 rounded-lg border border-subtle bg-surface p-4" @submit.prevent="onSave">
      <div>
        <label for="org-name" class="mb-1 block text-sm font-medium text-primary">Organization name</label>
        <input
          id="org-name"
          v-model="form.name"
          type="text"
          required
          class="h-9 w-full rounded-md border bg-inset px-3 text-sm text-primary focus:border-brand"
          :class="errors.name ? 'border-danger' : 'border-default'"
        />
        <p v-if="errors.name" class="mt-1 flex items-center gap-1 text-xs text-danger">
          <AlertCircle :size="12" /> {{ errors.name[0] }}
        </p>
      </div>

      <div>
        <label for="org-domain" class="mb-1 block text-sm font-medium text-primary">Domain</label>
        <input
          id="org-domain"
          v-model="form.domain"
          type="text"
          placeholder="support.example.com"
          class="h-9 w-full rounded-md border bg-inset px-3 text-sm text-primary focus:border-brand"
          :class="errors.domain ? 'border-danger' : 'border-default'"
        />
      </div>

      <div>
        <label for="org-timezone" class="mb-1 block text-sm font-medium text-primary">Timezone</label>
        <input
          id="org-timezone"
          v-model="form.timezone"
          type="text"
          placeholder="UTC"
          class="h-9 w-full rounded-md border bg-inset px-3 text-sm text-primary focus:border-brand"
          :class="errors.timezone ? 'border-danger' : 'border-default'"
        />
      </div>

      <p v-if="success" class="flex items-center gap-1 text-xs text-success">
        <CheckCircle2 :size="12" /> Settings saved.
      </p>
      <p v-if="formError" class="text-xs text-danger">{{ formError }}</p>

      <button
        type="submit"
        :disabled="saving"
        class="flex h-9 items-center gap-2 rounded-md bg-brand px-4 text-sm font-medium text-on-brand transition hover:bg-brand-hover disabled:cursor-not-allowed disabled:opacity-50"
      >
        <LoaderCircle v-if="saving" :size="16" class="animate-spin" />
        {{ saving ? 'Saving…' : 'Save changes' }}
      </button>
    </form>
  </div>
</template>

<script>
import { AlertCircle, AlertTriangle, CheckCircle2, LoaderCircle } from '@lucide/vue'

import EmptyState from '@/components/ui/EmptyState.vue'
import SkeletonCard from '@/components/ui/SkeletonCard.vue'
import api from '@/lib/api'

export default {
  name: 'OrganizationSettingsView',
  components: { AlertCircle, AlertTriangle, CheckCircle2, EmptyState, LoaderCircle, SkeletonCard },
  data() {
    return {
      form: { name: '', domain: '', timezone: '' },
      errors: {},
      formError: '',
      success: false,
      loading: true,
      loadError: '',
      saving: false,
      // Exposed so the template can pass it as an `:icon` prop.
      AlertTriangle,
    }
  },
  mounted() {
    this.load()
  },
  methods: {
    async load() {
      this.loading = true
      this.loadError = ''

      try {
        const response = await api.get('/organization-settings')
        this.form = {
          name: response.data.data.name ?? '',
          domain: response.data.data.domain ?? '',
          timezone: response.data.data.timezone ?? '',
        }
      } catch (error) {
        this.loadError = error.response?.data?.message ?? 'Please try again.'
      } finally {
        this.loading = false
      }
    },
    async onSave() {
      this.errors = {}
      this.formError = ''
      this.success = false
      this.saving = true

      try {
        await api.put('/organization-settings', this.form)
        this.success = true
      } catch (error) {
        if (error.response?.status === 422) {
          this.errors = error.response.data.errors ?? {}
          this.formError = error.response.data.message ?? ''
        } else if (error.response?.status === 403) {
          this.formError = "You don't have permission to change these settings."
        } else {
          this.formError = 'Something went wrong. Please try again.'
        }
      } finally {
        this.saving = false
      }
    },
  },
}
</script>
