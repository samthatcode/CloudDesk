<template>
  <div>
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <h1 class="text-lg font-semibold text-primary">Platform users</h1>
        <p class="mt-1 text-sm text-secondary">People who can sign in to this admin area, across every organization.</p>
      </div>
    </div>

    <form class="mt-4 flex flex-wrap items-end gap-2 rounded-lg border border-subtle bg-surface p-4" @submit.prevent="onPromote">
      <div class="flex-1">
        <label for="promote-email" class="mb-1 block text-sm font-medium text-primary">Grant platform admin by email</label>
        <input
          id="promote-email"
          v-model="promoteEmail"
          type="email"
          required
          placeholder="person@example.com"
          class="h-9 w-full max-w-xs rounded-md border border-default bg-inset px-3 text-sm text-primary focus:border-brand"
        />
      </div>
      <button
        type="submit"
        :disabled="promoting"
        class="flex h-9 items-center gap-2 rounded-md bg-brand px-4 text-sm font-medium text-on-brand transition hover:bg-brand-hover disabled:cursor-not-allowed disabled:opacity-50"
      >
        <LoaderCircle v-if="promoting" :size="16" class="animate-spin" />
        <UserPlus v-else :size="16" />
        Grant access
      </button>
    </form>
    <p v-if="promoteError" class="mt-1 text-xs text-danger">{{ promoteError }}</p>

    <div class="mt-4 overflow-hidden rounded-lg border border-subtle bg-surface">
      <template v-if="loading">
        <SkeletonCard v-for="card in 3" :key="card" :avatar="false" :lines="1" />
      </template>

      <div v-else class="divide-y divide-subtle">
        <div v-for="user in users" :key="user.id" class="flex items-center justify-between p-3 text-sm">
          <div>
            <p class="font-medium text-primary">{{ user.name }}</p>
            <p class="text-xs text-tertiary">{{ user.email }}</p>
          </div>
          <button
            type="button"
            :disabled="revokingId === user.id"
            class="flex h-8 items-center gap-1.5 rounded-md px-2 text-xs font-medium text-danger hover:bg-danger-subtle disabled:cursor-not-allowed disabled:opacity-50"
            @click="onRevoke(user)"
          >
            <LoaderCircle v-if="revokingId === user.id" :size="14" class="animate-spin" />
            <ShieldOff v-else :size="14" />
            Revoke
          </button>
        </div>
      </div>

      <EmptyState v-if="!loading && users.length === 0 && !loadError" :icon="Users" title="No platform admins yet" class="rounded-none border-0" />
      <EmptyState v-if="loadError" :icon="AlertTriangle" error title="Couldn't load platform users" :description="loadError" class="rounded-none border-0" />
    </div>
  </div>
</template>

<script>
import { AlertTriangle, LoaderCircle, ShieldOff, UserPlus, Users } from '@lucide/vue'

import EmptyState from '@/components/ui/EmptyState.vue'
import SkeletonCard from '@/components/ui/SkeletonCard.vue'
import api from '@/lib/api'

export default {
  name: 'PlatformUsersView',
  components: { AlertTriangle, EmptyState, LoaderCircle, ShieldOff, SkeletonCard, UserPlus, Users },
  data() {
    return {
      users: [],
      loading: true,
      loadError: '',
      promoteEmail: '',
      promoting: false,
      promoteError: '',
      revokingId: null,
      AlertTriangle,
      Users,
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
        const response = await api.get('/admin/users')
        this.users = response.data.data
      } catch (error) {
        this.loadError = error.response?.data?.message ?? 'Please try again.'
      } finally {
        this.loading = false
      }
    },
    async onPromote() {
      this.promoting = true
      this.promoteError = ''

      try {
        const response = await api.post('/admin/users', { email: this.promoteEmail })
        this.users = [...this.users, response.data.data].sort((a, b) => a.name.localeCompare(b.name))
        this.promoteEmail = ''
      } catch (error) {
        this.promoteError = error.response?.data?.message ?? 'Could not grant access. Please try again.'
      } finally {
        this.promoting = false
      }
    },
    async onRevoke(user) {
      this.revokingId = user.id

      try {
        await api.delete(`/admin/users/${user.id}`)
        this.users = this.users.filter((u) => u.id !== user.id)
      } catch (error) {
        this.loadError = error.response?.data?.message ?? 'Could not revoke access.'
      } finally {
        this.revokingId = null
      }
    },
  },
}
</script>
