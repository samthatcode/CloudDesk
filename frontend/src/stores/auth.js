import { defineStore } from 'pinia'

import api, { apiMutate, resetCsrfCookieCache } from '@/lib/api'
import { useToastStore } from '@/stores/toast'

/**
 * Shared across every caller (main.js, the router guard, App.vue) so the session-restore
 * request only ever fires once per page load, no matter how many places need to wait on it.
 */
let bootstrapPromise = null

export const useAuthStore = defineStore('auth', {
  state: () => ({
    user: null,
    currentOrganization: null,
    /** True once the initial session-restore check (fetchMe on app boot) has finished. */
    ready: false,
    loading: false,
  }),

  getters: {
    isAuthenticated: (state) => state.user !== null,
    isPlatformAdmin: (state) => Boolean(state.user?.is_platform_admin),
    organizations: (state) => state.user?.organizations ?? [],
  },

  actions: {
    /** Call once, on app boot. Every later call just awaits the same in-flight/settled promise. */
    bootstrap() {
      bootstrapPromise ??= this.fetchMe()
      return bootstrapPromise
    },

    /**
     * Restores session state after a page reload (the cookie persists across reloads, Pinia
     * state does not). Safe to call when logged out — resolves with user: null rather than
     * throwing, so router guards can await it unconditionally on boot.
     */
    async fetchMe() {
      this.loading = true

      try {
        const response = await api.get('/me')
        this.user = response.data.data
        this.currentOrganization = response.data.current_organization
      } catch (error) {
        if (error.response?.status !== 401) {
          throw error
        }
        this.user = null
        this.currentOrganization = null
      } finally {
        this.loading = false
        this.ready = true
      }
    },

    async login(credentials) {
      this.loading = true

      try {
        await apiMutate(() => api.post('/login', credentials))
        // The login endpoint itself doesn't resolve "current organization" (that only happens
        // inside the organization.context middleware group); fetch it immediately after.
        await this.fetchMe()
        useToastStore().push(`Welcome back, ${this.user?.name ?? 'there'}.`)
      } finally {
        this.loading = false
      }
    },

    async register(payload) {
      this.loading = true

      try {
        await apiMutate(() => api.post('/register', payload))
        await this.fetchMe()
        useToastStore().push(`Welcome, ${this.user?.name ?? 'there'}.`)
      } finally {
        this.loading = false
      }
    },

    async logout() {
      try {
        await apiMutate(() => api.post('/logout'))
        useToastStore().push('Logged out.')
      } finally {
        this.user = null
        this.currentOrganization = null
        resetCsrfCookieCache()
      }
    },

    /**
     * Merges account-settings changes into the already-loaded user (rather than replacing it
     * outright) since /account's response doesn't re-include `organizations` — only /me does.
     */
    updateUser(partial) {
      this.user = { ...this.user, ...partial }
    },
  },
})
