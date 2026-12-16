<template>
  <div class="flex min-h-screen flex-col items-center justify-center bg-app px-4">
    <div class="w-full max-w-md rounded-lg border border-subtle bg-surface p-6 text-center shadow-sm">
      <Building2 :size="24" class="mx-auto text-tertiary" />
      <h1 class="mt-3 text-lg font-semibold text-primary">You're not part of an organization yet</h1>
      <p class="mt-2 text-sm text-secondary">
        Ask an organization admin to invite you by email, then come back and log in again.
      </p>

      <button
        type="button"
        class="mt-5 inline-flex h-9 items-center gap-2 rounded-md border border-default px-4 text-sm font-medium text-primary transition hover:bg-surface-2"
        @click="onLogout"
      >
        <LogOut :size="16" />
        Log out
      </button>
    </div>
  </div>
</template>

<script>
import { Building2, LogOut } from '@lucide/vue'
import { mapActions } from 'pinia'

import { useAuthStore } from '@/stores/auth'

export default {
  name: 'NoOrganizationView',
  components: { Building2, LogOut },
  methods: {
    ...mapActions(useAuthStore, ['logout']),
    async onLogout() {
      await this.logout()
      this.$router.push({ name: 'login' })
    },
  },
}
</script>
