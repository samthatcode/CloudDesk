import { defineStore } from 'pinia'

import api, { apiMutate } from '@/lib/api'
import { useToastStore } from '@/stores/toast'

/**
 * A completely separate identity from useAuthStore (staff/admin) — same browser session
 * cookie, different guard key server-side (config/auth.php's 'customer' guard), so both can
 * coexist without interfering, but they are never the same "logged in" state.
 */
export const usePortalAuthStore = defineStore('portalAuth', {
  state: () => ({
    customer: null,
    ready: false,
    loading: false,
  }),

  getters: {
    isAuthenticated: (state) => state.customer !== null,
  },

  actions: {
    async bootstrap() {
      if (this.ready) return

      try {
        const response = await api.get('/portal/me')
        this.customer = response.data.data
      } catch (error) {
        if (error.response?.status !== 401) throw error
        this.customer = null
      } finally {
        this.ready = true
      }
    },

    async requestLink(email) {
      this.loading = true

      try {
        const response = await apiMutate(() => api.post('/portal/login', { email }))
        return response.data.message
      } finally {
        this.loading = false
      }
    },

    async verify(token) {
      this.loading = true

      try {
        const response = await apiMutate(() => api.post(`/portal/verify/${token}`))
        this.customer = response.data.data
        this.ready = true
        useToastStore().push(`Welcome back, ${this.customer.name}.`)
      } finally {
        this.loading = false
      }
    },

    async logout() {
      try {
        await apiMutate(() => api.post('/portal/logout'))
        useToastStore().push('Logged out.')
      } finally {
        this.customer = null
      }
    },
  },
})
