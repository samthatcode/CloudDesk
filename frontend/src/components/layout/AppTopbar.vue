<template>
  <header class="flex h-14 shrink-0 items-center justify-between gap-3 border-b border-subtle bg-surface px-4">
    <div class="flex min-w-0 items-center gap-3">
      <button
        type="button"
        class="flex h-9 w-9 items-center justify-center rounded-md text-secondary hover:bg-surface-2 hover:text-primary lg:hidden"
        @click="$emit('toggle-mobile-sidebar')"
      >
        <Menu :size="20" />
      </button>

      <select
        v-if="activeOrganizations.length > 0"
        :value="currentOrganization?.id"
        class="h-9 max-w-[200px] truncate rounded-md border border-default bg-inset px-2 text-sm font-medium text-primary focus:border-brand"
        @change="onSwitchOrganization($event.target.value)"
      >
        <option v-for="org in activeOrganizations" :key="org.id" :value="org.id">
          {{ org.name }}
        </option>
      </select>
    </div>

    <div class="flex shrink-0 items-center gap-2">
      <ThemeToggleButton />

      <div ref="menuRoot" class="relative">
        <button
          type="button"
          class="flex h-9 w-9 items-center justify-center rounded-full bg-brand-subtle text-sm font-semibold text-brand hover:opacity-90"
          @click="menuOpen = !menuOpen"
        >
          {{ initials }}
        </button>

        <div
          v-if="menuOpen"
          class="absolute right-0 top-11 w-48 rounded-lg border border-subtle bg-surface p-1 shadow-md"
        >
          <p class="truncate px-2 py-1.5 text-sm text-primary">{{ user?.name }}</p>
          <p class="truncate px-2 pb-1.5 text-xs text-tertiary">{{ user?.email }}</p>
          <div class="my-1 border-t border-subtle" />
          <RouterLink
            :to="{ name: accountRouteName }"
            class="flex h-8 w-full items-center gap-2 rounded-md px-2 text-left text-sm text-secondary hover:bg-surface-2 hover:text-primary"
            @click="menuOpen = false"
          >
            <UserCog :size="15" />
            Account settings
          </RouterLink>
          <button
            type="button"
            class="flex h-8 w-full items-center gap-2 rounded-md px-2 text-left text-sm text-secondary hover:bg-surface-2 hover:text-primary"
            @click="onLogout"
          >
            <LogOut :size="15" />
            Log out
          </button>
        </div>
      </div>
    </div>
  </header>
</template>

<script>
import { LogOut, Menu, UserCog } from '@lucide/vue'
import { mapActions, mapState } from 'pinia'

import ThemeToggleButton from '@/components/layout/ThemeToggleButton.vue'
import { buildTenantUrl } from '@/lib/tenant'
import { useAuthStore } from '@/stores/auth'

export default {
  name: 'AppTopbar',
  components: { LogOut, Menu, ThemeToggleButton, UserCog },
  emits: ['toggle-mobile-sidebar'],
  data() {
    return {
      menuOpen: false,
    }
  },
  computed: {
    ...mapState(useAuthStore, ['user', 'currentOrganization', 'organizations', 'isPlatformAdmin']),
    activeOrganizations() {
      return this.organizations.filter((org) => org.membership_status === 'active')
    },
    accountRouteName() {
      return this.isPlatformAdmin ? 'admin-account' : 'workspace-account'
    },
    initials() {
      const name = this.user?.name ?? ''
      return name
        .split(' ')
        .map((part) => part[0])
        .slice(0, 2)
        .join('')
        .toUpperCase()
    },
  },
  mounted() {
    document.addEventListener('click', this.onDocumentClick)
  },
  beforeUnmount() {
    document.removeEventListener('click', this.onDocumentClick)
  },
  methods: {
    ...mapActions(useAuthStore, ['logout']),
    onDocumentClick(event) {
      if (this.menuOpen && !this.$refs.menuRoot?.contains(event.target)) {
        this.menuOpen = false
      }
    },
    /**
     * Each organization lives at its own subdomain ({slug}.<central domain>), so
     * switching is a full-page navigation there rather than an API call — the backend
     * resolves "current organization" straight from the host on the next request.
     */
    onSwitchOrganization(organizationId) {
      const org = this.activeOrganizations.find((candidate) => candidate.id === Number(organizationId))
      if (!org) return

      window.location.href = buildTenantUrl(org.slug)
    },
    async onLogout() {
      this.menuOpen = false
      await this.logout()
      this.$router.push({ name: 'login' })
    },
  },
}
</script>
