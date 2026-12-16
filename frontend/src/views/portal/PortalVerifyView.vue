<template>
  <AuthLayout>
    <div v-if="verifying" class="flex flex-col items-center gap-3 py-6 text-center">
      <LoaderCircle :size="24" class="animate-spin text-brand" />
      <p class="text-sm text-secondary">Signing you in…</p>
    </div>

    <div v-else class="text-center">
      <AlertTriangle :size="24" class="mx-auto text-danger" />
      <h1 class="mt-3 text-base font-semibold text-primary">That link didn't work</h1>
      <p class="mt-1 text-sm text-secondary">{{ error }}</p>
      <RouterLink
        :to="{ name: 'portal-login' }"
        class="mt-4 inline-block text-sm font-medium text-brand hover:underline"
      >
        Request a new link
      </RouterLink>
    </div>
  </AuthLayout>
</template>

<script>
import { AlertTriangle, LoaderCircle } from '@lucide/vue'
import { mapActions } from 'pinia'

import AuthLayout from '@/layouts/AuthLayout.vue'
import { usePortalAuthStore } from '@/stores/portalAuth'

export default {
  name: 'PortalVerifyView',
  components: { AlertTriangle, AuthLayout, LoaderCircle },
  data() {
    return {
      verifying: true,
      error: '',
    }
  },
  async mounted() {
    try {
      await this.verify(this.$route.params.token)
      this.$router.replace({ name: 'portal-tickets' })
    } catch (error) {
      this.error = error.response?.data?.message ?? 'This sign-in link is invalid or has expired.'
      this.verifying = false
    }
  },
  methods: {
    ...mapActions(usePortalAuthStore, ['verify']),
  },
}
</script>
