<template>
  <form class="space-y-4" @submit.prevent="onSubmit">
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
      <label for="org-slug" class="mb-1 block text-sm font-medium text-primary">Subdomain</label>
      <input
        id="org-slug"
        v-model="form.slug"
        type="text"
        placeholder="auto-generated from the name"
        class="h-9 w-full rounded-md border bg-inset px-3 text-sm text-primary focus:border-brand"
        :class="errors.slug ? 'border-danger' : 'border-default'"
      />
      <p v-if="errors.slug" class="mt-1 flex items-center gap-1 text-xs text-danger">
        <AlertCircle :size="12" /> {{ errors.slug[0] }}
      </p>
      <p v-else class="mt-1 text-xs text-tertiary">This is how the tenant logs in — {{ previewUrl }}</p>
    </div>

    <div>
      <label for="org-domain" class="mb-1 block text-sm font-medium text-primary">Company domain (optional)</label>
      <input
        id="org-domain"
        v-model="form.domain"
        type="text"
        placeholder="acme.com"
        class="h-9 w-full rounded-md border border-default bg-inset px-3 text-sm text-primary focus:border-brand"
      />
    </div>

    <p v-if="formError" class="text-xs text-danger">{{ formError }}</p>

    <div class="flex justify-end gap-2 pt-2">
      <button
        type="button"
        class="h-9 rounded-md border border-default px-4 text-sm font-medium text-primary hover:bg-surface-2"
        @click="$emit('cancel')"
      >
        Cancel
      </button>
      <button
        type="submit"
        :disabled="submitting"
        class="flex h-9 items-center gap-2 rounded-md bg-brand px-4 text-sm font-medium text-on-brand transition hover:bg-brand-hover disabled:cursor-not-allowed disabled:opacity-50"
      >
        <LoaderCircle v-if="submitting" :size="16" class="animate-spin" />
        {{ submitting ? 'Creating…' : 'Create organization' }}
      </button>
    </div>
  </form>
</template>

<script>
import { AlertCircle, LoaderCircle } from '@lucide/vue'

import api from '@/lib/api'
import { buildTenantUrl } from '@/lib/tenant'

export default {
  name: 'OrganizationForm',
  components: { AlertCircle, LoaderCircle },
  emits: ['saved', 'cancel'],
  data() {
    return {
      form: { name: '', slug: '', domain: '' },
      errors: {},
      formError: '',
      submitting: false,
    }
  },
  computed: {
    previewUrl() {
      const slug = this.form.slug || this.form.name.toLowerCase().trim().replace(/[^a-z0-9]+/g, '-').replace(/(^-|-$)/g, '')
      return buildTenantUrl(slug || '{subdomain}')
    },
  },
  methods: {
    async onSubmit() {
      this.errors = {}
      this.formError = ''
      this.submitting = true

      try {
        const response = await api.post('/admin/organizations', this.form)
        this.$emit('saved', response.data.data)
      } catch (error) {
        if (error.response?.status === 422) {
          this.errors = error.response.data.errors ?? {}
          this.formError = error.response.data.message ?? ''
        } else {
          this.formError = 'Something went wrong. Please try again.'
        }
      } finally {
        this.submitting = false
      }
    },
  },
}
</script>
