<template>
  <div>
    <RouterLink :to="{ name: 'workspace-tickets' }" class="inline-flex items-center gap-1 text-sm text-secondary hover:text-primary">
      <ArrowLeft :size="14" /> Back to tickets
    </RouterLink>

    <div v-if="loading" class="mt-4 space-y-4">
      <SkeletonCard :avatar="false" :lines="2" />
      <SkeletonCard :avatar="true" :lines="3" />
      <SkeletonCard :avatar="true" :lines="2" />
    </div>

    <EmptyState v-else-if="loadError" error :icon="AlertTriangle" title="Couldn't load this ticket" :description="loadError" class="mt-4" />

    <div v-else class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-3">
      <div class="space-y-4 lg:col-span-2">
        <div class="rounded-lg border border-subtle bg-surface p-4">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <h1 class="text-lg font-semibold text-primary">#{{ ticket.number }} {{ ticket.subject }}</h1>
            <TicketStatusBadge :status="ticket.status" />
          </div>
          <p class="mt-1 text-xs text-tertiary">Opened {{ formatDateTime(ticket.created_at) }}</p>
        </div>

        <div class="rounded-lg border border-subtle bg-surface">
          <div class="flex border-b border-subtle px-4">
            <button
              v-for="tab in tabs"
              :key="tab.key"
              type="button"
              class="border-b-2 px-3 py-2.5 text-sm font-medium transition"
              :class="activeTab === tab.key ? 'border-brand text-primary' : 'border-transparent text-secondary hover:text-primary'"
              @click="activeTab = tab.key"
            >
              {{ tab.label }}
            </button>
          </div>

          <div class="space-y-4 p-4">
            <EmptyState
              v-if="visibleMessages.length === 0"
              :icon="MessageSquare"
              :title="activeTab === 'reply' ? 'No replies yet' : 'No internal notes yet'"
              class="border-0 py-10"
            />

            <div
              v-for="message in visibleMessages"
              :key="message.id"
              class="rounded-lg border p-3"
              :class="message.type === 'internal_note' ? 'border-warning-subtle bg-warning-subtle/40' : 'border-subtle'"
            >
              <div class="flex items-center justify-between text-xs text-tertiary">
                <span class="font-medium text-secondary">{{ message.author?.name ?? 'Unknown' }}</span>
                <span>{{ formatDateTime(message.created_at) }}</span>
              </div>
              <p class="mt-1.5 whitespace-pre-wrap text-sm text-primary">{{ message.body }}</p>
            </div>
          </div>

          <form class="space-y-2 border-t border-subtle p-4" @submit.prevent="onSendMessage">
            <textarea
              v-model="newMessage.body"
              required
              rows="3"
              :placeholder="activeTab === 'reply' ? 'Write a reply to the customer…' : 'Write an internal note…'"
              class="w-full rounded-md border border-default bg-inset px-3 py-2 text-sm text-primary focus:border-brand"
            />
            <div class="flex items-center justify-between">
              <p v-if="sendError" class="text-xs text-danger">{{ sendError }}</p>
              <button
                type="submit"
                :disabled="sending"
                class="ml-auto flex h-9 items-center gap-2 rounded-md bg-brand px-4 text-sm font-medium text-on-brand transition hover:bg-brand-hover disabled:cursor-not-allowed disabled:opacity-50"
              >
                <LoaderCircle v-if="sending" :size="16" class="animate-spin" />
                <Send v-else :size="14" />
                {{ activeTab === 'reply' ? 'Send reply' : 'Add note' }}
              </button>
            </div>
          </form>
        </div>
      </div>

      <div class="space-y-4">
        <div class="rounded-lg border border-subtle bg-surface p-4">
          <p class="text-xs font-medium uppercase tracking-wide text-tertiary">Properties</p>

          <label class="mt-3 block text-xs font-medium text-secondary">Status</label>
          <select
            :value="ticket.status"
            :disabled="updating"
            class="mt-1 h-9 w-full rounded-md border border-default bg-inset px-2 text-sm text-primary focus:border-brand disabled:opacity-50"
            @change="updateField('status', $event.target.value)"
          >
            <option v-for="s in statusOptions" :key="s" :value="s">{{ s }}</option>
          </select>

          <label class="mt-3 block text-xs font-medium text-secondary">Priority</label>
          <select
            :value="ticket.priority"
            :disabled="updating"
            class="mt-1 h-9 w-full rounded-md border border-default bg-inset px-2 text-sm text-primary focus:border-brand disabled:opacity-50"
            @change="updateField('priority', $event.target.value)"
          >
            <option v-for="p in priorityOptions" :key="p" :value="p">{{ p }}</option>
          </select>

          <p v-if="updateError" class="mt-2 text-xs text-danger">{{ updateError }}</p>
        </div>

        <div class="rounded-lg border border-subtle bg-surface p-4">
          <p class="text-xs font-medium uppercase tracking-wide text-tertiary">Customer</p>
          <p class="mt-2 text-sm font-medium text-primary">{{ ticket.customer?.name ?? '—' }}</p>
          <p class="text-sm text-secondary">{{ ticket.customer?.email }}</p>
          <p v-if="ticket.customer?.company" class="text-sm text-secondary">{{ ticket.customer.company }}</p>
        </div>

        <div v-if="ticket.tags?.length" class="rounded-lg border border-subtle bg-surface p-4">
          <p class="text-xs font-medium uppercase tracking-wide text-tertiary">Tags</p>
          <div class="mt-2 flex flex-wrap gap-1.5">
            <span
              v-for="tag in ticket.tags"
              :key="tag.id"
              class="rounded-full px-2 py-0.5 text-xs font-medium"
              :style="{ backgroundColor: tag.color + '22', color: tag.color }"
            >
              {{ tag.name }}
            </span>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import { AlertTriangle, ArrowLeft, LoaderCircle, MessageSquare, Send } from '@lucide/vue'

import TicketStatusBadge from '@/components/tickets/TicketStatusBadge.vue'
import EmptyState from '@/components/ui/EmptyState.vue'
import SkeletonCard from '@/components/ui/SkeletonCard.vue'
import api from '@/lib/api'

export default {
  name: 'TicketDetailView',
  components: { AlertTriangle, ArrowLeft, EmptyState, LoaderCircle, MessageSquare, Send, SkeletonCard, TicketStatusBadge },
  data() {
    return {
      ticket: null,
      loading: true,
      loadError: '',
      updateError: '',
      updating: false,
      activeTab: 'reply',
      tabs: [
        { key: 'reply', label: 'Conversation' },
        { key: 'internal_note', label: 'Internal Notes' },
      ],
      newMessage: { body: '' },
      sending: false,
      sendError: '',
      statusOptions: ['open', 'in_progress', 'waiting_customer', 'resolved', 'closed'],
      priorityOptions: ['low', 'medium', 'high', 'urgent'],
      // Exposed so the template can pass them as `:icon` props (see TicketsListView for why).
      AlertTriangle,
      MessageSquare,
    }
  },
  computed: {
    visibleMessages() {
      return (this.ticket?.messages ?? []).filter((message) => message.type === this.activeTab)
    },
  },
  mounted() {
    this.loadTicket()
  },
  methods: {
    async loadTicket() {
      this.loading = true
      this.loadError = ''

      try {
        const response = await api.get(`/tickets/${this.$route.params.id}`)
        this.ticket = response.data.data
      } catch (error) {
        this.loadError =
          error.response?.status === 404
            ? 'This ticket does not exist, or belongs to a different organization.'
            : (error.response?.data?.message ?? 'Please try again.')
      } finally {
        this.loading = false
      }
    },
    async updateField(field, value) {
      this.updateError = ''
      this.updating = true

      try {
        const response = await api.put(`/tickets/${this.ticket.id}`, { [field]: value })
        // The update endpoint doesn't return messages — keep the ones already loaded.
        this.ticket = { ...this.ticket, ...response.data.data, messages: this.ticket.messages }
      } catch (error) {
        this.updateError = error.response?.data?.message ?? `Couldn't update ${field}.`
      } finally {
        this.updating = false
      }
    },
    async onSendMessage() {
      this.sending = true
      this.sendError = ''

      try {
        const response = await api.post(`/tickets/${this.ticket.id}/messages`, {
          type: this.activeTab,
          body: this.newMessage.body,
        })
        this.ticket.messages = [...(this.ticket.messages ?? []), response.data.data]
        this.newMessage.body = ''
      } catch (error) {
        this.sendError = error.response?.data?.message ?? 'Could not send. Please try again.'
      } finally {
        this.sending = false
      }
    },
    formatDateTime(value) {
      if (!value) return '—'
      return new Date(value).toLocaleString(undefined, { dateStyle: 'medium', timeStyle: 'short' })
    },
  },
}
</script>
