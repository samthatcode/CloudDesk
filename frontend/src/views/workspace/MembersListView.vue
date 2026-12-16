<template>
  <div>
    <div class="flex flex-wrap items-center justify-between gap-3">
      <h1 class="text-lg font-semibold text-primary">Members</h1>
      <button
        type="button"
        class="inline-flex h-9 items-center gap-2 rounded-md bg-brand px-4 text-sm font-medium text-on-brand transition hover:bg-brand-hover"
        @click="inviteModalOpen = true"
      >
        <UserPlus :size="16" />
        Invite member
      </button>
    </div>

    <!-- No outbound mail is configured yet (see docs/PROGRESS.md) — the invite link must be copied
         and shared manually until that's wired up. -->
    <div v-if="latestInviteLink" class="mt-4 flex items-start gap-2 rounded-lg border border-brand bg-brand-subtle p-3 text-sm">
      <Info :size="16" class="mt-0.5 shrink-0 text-brand" />
      <div class="min-w-0 flex-1">
        <p class="text-primary">No email was sent (mail isn't configured yet). Share this invite link directly:</p>
        <div class="mt-1 flex items-center gap-2">
          <code class="min-w-0 flex-1 truncate rounded bg-surface px-2 py-1 text-xs text-secondary">{{ latestInviteLink }}</code>
          <button
            type="button"
            class="shrink-0 rounded-md border border-default px-2 py-1 text-xs font-medium text-primary hover:bg-surface-2"
            @click="copyLink(latestInviteLink)"
          >
            {{ copied ? 'Copied!' : 'Copy' }}
          </button>
        </div>
      </div>
      <button type="button" class="shrink-0 text-tertiary hover:text-primary" @click="latestInviteLink = ''">
        <X :size="16" />
      </button>
    </div>

    <div class="mt-4 overflow-x-auto rounded-lg border border-subtle bg-surface">
      <table class="hidden w-full md:table">
        <thead class="bg-surface-2 text-xs uppercase text-tertiary">
          <tr>
            <th class="px-3 py-2 text-left font-medium">Name</th>
            <th class="px-3 py-2 text-left font-medium">Email</th>
            <th class="px-3 py-2 text-left font-medium">Status</th>
            <th class="px-3 py-2 text-left font-medium">Invited by</th>
            <th class="px-3 py-2 text-right font-medium">Actions</th>
          </tr>
        </thead>
        <SkeletonTableRows v-if="loading" :rows="6" :columns="5" />
        <tbody v-else>
          <tr
            v-for="membership in memberships"
            :key="membership.id"
            class="h-11 border-b border-subtle text-sm last:border-b-0 hover:bg-surface-2"
          >
            <td class="px-3 font-medium text-primary">{{ membership.user.name }}</td>
            <td class="px-3 text-secondary">{{ membership.user.email }}</td>
            <td class="px-3">
              <span
                class="rounded-full px-2 py-0.5 text-xs font-medium"
                :class="membership.status === 'active' ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning'"
              >
                {{ membership.status }}
              </span>
            </td>
            <td class="px-3 text-secondary">{{ membership.invited_by?.name ?? '—' }}</td>
            <td class="px-3">
              <div class="flex justify-end gap-1">
                <button
                  v-if="membership.status === 'invited'"
                  type="button"
                  class="flex h-8 w-8 items-center justify-center rounded-md text-secondary hover:bg-surface-2 hover:text-primary"
                  title="Resend invite"
                  @click="resend(membership)"
                >
                  <RefreshCw :size="14" />
                </button>
                <button
                  type="button"
                  class="flex h-8 w-8 items-center justify-center rounded-md text-secondary hover:bg-danger-subtle hover:text-danger"
                  title="Remove"
                  @click="openRemove(membership)"
                >
                  <Trash2 :size="14" />
                </button>
              </div>
            </td>
          </tr>
        </tbody>
      </table>

      <!-- Stacked card list below md, per design-system.md §8 -->
      <div class="divide-y divide-subtle md:hidden">
        <template v-if="loading">
          <SkeletonCard v-for="card in 4" :key="card" :avatar="false" :lines="2" />
        </template>
        <template v-else>
          <div v-for="membership in memberships" :key="membership.id" class="flex items-center justify-between gap-2 p-3">
            <div class="min-w-0">
              <p class="truncate text-sm font-medium text-primary">{{ membership.user.name }}</p>
              <p class="truncate text-xs text-secondary">{{ membership.user.email }}</p>
            </div>
            <div class="flex shrink-0 items-center gap-1">
              <span
                class="rounded-full px-2 py-0.5 text-xs font-medium"
                :class="membership.status === 'active' ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning'"
              >
                {{ membership.status }}
              </span>
              <button
                v-if="membership.status === 'invited'"
                type="button"
                class="flex h-8 w-8 items-center justify-center rounded-md text-secondary hover:bg-surface-2 hover:text-primary"
                @click="resend(membership)"
              >
                <RefreshCw :size="14" />
              </button>
              <button
                type="button"
                class="flex h-8 w-8 items-center justify-center rounded-md text-secondary hover:bg-danger-subtle hover:text-danger"
                @click="openRemove(membership)"
              >
                <Trash2 :size="14" />
              </button>
            </div>
          </div>
        </template>
      </div>

      <EmptyState
        v-if="!loading && memberships.length === 0 && !loadError"
        :icon="Users"
        title="No members yet"
        description="Invite the first teammate to this organization."
        action-label="Invite member"
        :action-icon="UserPlus"
        class="rounded-none border-0"
        @action="inviteModalOpen = true"
      />
      <EmptyState
        v-if="loadError"
        :icon="AlertTriangle"
        error
        title="Couldn't load members"
        :description="loadError"
        class="rounded-none border-0"
      />
    </div>

    <Modal v-model="inviteModalOpen" title="Invite member">
      <InviteMemberForm @invited="onInvited" @cancel="inviteModalOpen = false" />
    </Modal>

    <ConfirmDialog
      v-model="removeModalOpen"
      title="Remove member"
      :description="`Remove ${removingMembership?.user?.name ?? 'this person'} from the organization? Their role here will be revoked.`"
      confirm-label="Remove"
      :loading="removing"
      @confirm="confirmRemove"
    />
  </div>
</template>

<script>
import { AlertTriangle, Info, RefreshCw, Trash2, UserPlus, Users, X } from '@lucide/vue'

import InviteMemberForm from '@/components/members/InviteMemberForm.vue'
import ConfirmDialog from '@/components/ui/ConfirmDialog.vue'
import EmptyState from '@/components/ui/EmptyState.vue'
import Modal from '@/components/ui/Modal.vue'
import SkeletonCard from '@/components/ui/SkeletonCard.vue'
import SkeletonTableRows from '@/components/ui/SkeletonTableRows.vue'
import api from '@/lib/api'
import { copyToClipboard } from '@/lib/clipboard'

export default {
  name: 'MembersListView',
  components: {
    AlertTriangle,
    ConfirmDialog,
    EmptyState,
    Info,
    InviteMemberForm,
    Modal,
    RefreshCw,
    SkeletonCard,
    SkeletonTableRows,
    Trash2,
    UserPlus,
    Users,
    X,
  },
  data() {
    return {
      memberships: [],
      loading: true,
      loadError: '',
      inviteModalOpen: false,
      latestInviteLink: '',
      copied: false,
      removeModalOpen: false,
      removingMembership: null,
      removing: false,
      // Exposed so the template can pass them as `:icon`/`:action-icon` props.
      Users,
      AlertTriangle,
      UserPlus,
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
        const response = await api.get('/members')
        this.memberships = response.data.data
      } catch (error) {
        this.loadError = error.response?.data?.message ?? 'Please try again.'
      } finally {
        this.loading = false
      }
    },
    inviteLinkFor(membership) {
      return `${window.location.origin}/accept-invite/${membership.invitation_token}`
    },
    onInvited(membership) {
      this.inviteModalOpen = false
      this.latestInviteLink = this.inviteLinkFor(membership)
      this.reload()
    },
    async resend(membership) {
      try {
        const response = await api.post(`/members/${membership.id}/resend-invite`)
        this.latestInviteLink = this.inviteLinkFor(response.data.data)
        this.reload()
      } catch (error) {
        this.loadError = error.response?.data?.message ?? 'Could not resend this invite.'
      }
    },
    async copyLink(link) {
      await copyToClipboard(link)
      this.copied = true
      window.setTimeout(() => (this.copied = false), 2000)
    },
    openRemove(membership) {
      this.removingMembership = membership
      this.removeModalOpen = true
    },
    async confirmRemove() {
      this.removing = true

      try {
        await api.delete(`/members/${this.removingMembership.id}`)
        this.removeModalOpen = false
        this.reload()
      } catch {
        this.loadError = 'Could not remove this member. Please try again.'
        this.removeModalOpen = false
      } finally {
        this.removing = false
      }
    },
  },
}
</script>
