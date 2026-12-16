<template>
  <div v-if="!ready" class="flex min-h-screen items-center justify-center bg-app">
    <LoaderCircle :size="24" class="animate-spin text-brand" />
  </div>

  <div v-else class="flex min-h-screen flex-col bg-app">
    <header class="flex h-14 shrink-0 items-center justify-between border-b border-subtle bg-surface px-4">
      <div class="flex items-center gap-2">
        <LifeBuoy :size="20" class="text-brand" />
        <span class="text-sm font-semibold text-primary">Support</span>
      </div>
      <div class="flex items-center gap-3">
        <span class="hidden text-sm text-secondary sm:inline">{{ customer?.name }}</span>
        <button
          type="button"
          class="flex h-8 items-center gap-1.5 rounded-md px-2 text-sm text-secondary hover:bg-surface-2 hover:text-primary"
          @click="onLogout"
        >
          <LogOut :size="14" />
          Log out
        </button>
      </div>
    </header>

    <main class="mx-auto w-full max-w-3xl flex-1 p-4 lg:p-6">
      <RouterView />
    </main>
  </div>
</template>

<script>
import { LifeBuoy, LoaderCircle, LogOut } from '@lucide/vue'
import { mapActions, mapState } from 'pinia'

import { usePortalAuthStore } from '@/stores/portalAuth'

export default {
  name: 'PortalLayout',
  components: { LifeBuoy, LoaderCircle, LogOut },
  computed: {
    ...mapState(usePortalAuthStore, ['customer', 'ready', 'isAuthenticated']),
  },
  async created() {
    await this.bootstrap()

    if (!this.isAuthenticated) {
      this.$router.replace({ name: 'portal-login' })
    }
  },
  methods: {
    ...mapActions(usePortalAuthStore, ['bootstrap', 'logout']),
    async onLogout() {
      await this.logout()
      this.$router.replace({ name: 'portal-login' })
    },
  },
}
</script>
