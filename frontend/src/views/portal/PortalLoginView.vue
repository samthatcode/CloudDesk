<template>
  <AuthLayout>
    <h1 class="text-lg font-semibold text-primary">Support sign-in</h1>
    <p class="mt-1 text-sm text-secondary">We'll email you a one-time link — no password needed.</p>

    <div v-if="sentMessage" class="mt-5 rounded-lg border border-success bg-success-subtle p-3 text-sm text-success">
      {{ sentMessage }}
    </div>

    <form v-else class="mt-5 space-y-4" @submit.prevent="onSubmit">
      <div>
        <label for="email" class="mb-1 block text-sm font-medium text-primary">Email</label>
        <input
          id="email"
          v-model="email"
          type="email"
          required
          autocomplete="email"
          class="h-9 w-full rounded-md border border-default bg-inset px-3 text-sm text-primary focus:border-brand"
        />
      </div>

      <p v-if="formError" class="text-xs text-danger">{{ formError }}</p>

      <button
        type="submit"
        :disabled="submitting"
        class="flex h-9 w-full items-center justify-center gap-2 rounded-md bg-brand text-sm font-medium text-on-brand transition hover:bg-brand-hover disabled:cursor-not-allowed disabled:opacity-50"
      >
        <LoaderCircle v-if="submitting" :size="16" class="animate-spin" />
        {{ submitting ? 'Sending…' : 'Send sign-in link' }}
      </button>
    </form>
  </AuthLayout>
</template>

<script>
import { LoaderCircle } from '@lucide/vue'
import { mapActions } from 'pinia'

import AuthLayout from '@/layouts/AuthLayout.vue'
import { usePortalAuthStore } from '@/stores/portalAuth'

export default {
  name: 'PortalLoginView',
  components: { AuthLayout, LoaderCircle },
  data() {
    return {
      email: '',
      sentMessage: '',
      formError: '',
      submitting: false,
    }
  },
  methods: {
    ...mapActions(usePortalAuthStore, ['requestLink']),
    async onSubmit() {
      this.formError = ''
      this.submitting = true

      try {
        this.sentMessage = await this.requestLink(this.email)
      } catch (error) {
        this.formError = error.response?.data?.message ?? 'Something went wrong. Please try again.'
      } finally {
        this.submitting = false
      }
    },
  },
}
</script>
