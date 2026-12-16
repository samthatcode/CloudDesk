<template>
  <div>
    <RouterLink :to="{ name: 'portal-tickets' }" class="inline-flex items-center gap-1 text-sm text-secondary hover:text-primary">
      <ArrowLeft :size="14" /> Back to tickets
    </RouterLink>

    <div v-if="loading" class="mt-4 space-y-4">
      <SkeletonCard :avatar="false" :lines="2" />
      <SkeletonCard :avatar="true" :lines="3" />
      <SkeletonCard :avatar="true" :lines="2" />
    </div>

    <EmptyState v-else-if="loadError" error :icon="AlertTriangle" title="Couldn't load this ticket" :description="loadError" class="mt-4" />

    <div v-else class="mt-4 space-y-4">
      <div class="rounded-lg border border-subtle bg-surface p-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <h1 class="text-lg font-semibold text-primary">#{{ ticket.number }} {{ ticket.subject }}</h1>
          <TicketStatusBadge :status="ticket.status" />
        </div>
        <p class="mt-1 text-xs text-tertiary">Opened {{ formatDateTime(ticket.created_at) }}</p>
      </div>

      <div class="rounded-lg border border-subtle bg-surface">
        <div class="space-y-4 p-4">
          <EmptyState v-if="ticket.messages.length === 0" :icon="MessageSquare" title="No replies yet" class="border-0 py-10" />

          <div v-for="message in ticket.messages" :key="message.id" class="rounded-lg border border-subtle p-3">
            <div class="flex items-center justify-between text-xs text-tertiary">
              <span class="font-medium text-secondary">{{ message.author?.name ?? 'Support' }}</span>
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
            placeholder="Write a reply…"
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
              Send reply
            </button>
          </div>
        </form>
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
  name: 'PortalTicketDetailView',
  components: { AlertTriangle, ArrowLeft, EmptyState, LoaderCircle, MessageSquare, Send, SkeletonCard, TicketStatusBadge },
  data() {
    return {
      ticket: null,
      loading: true,
      loadError: '',
      newMessage: { body: '' },
      sending: false,
      sendError: '',
      // Exposed so the template can pass them as `:icon` props (Options API).
      AlertTriangle,
      MessageSquare,
    }
  },
  mounted() {
    this.loadTicket()
  },
  methods: {
    async loadTicket() {
      this.loading = true
      this.loadError = ''

      try {
        const response = await api.get(`/portal/tickets/${this.$route.params.id}`)
        this.ticket = response.data.data
      } catch (error) {
        this.loadError =
          error.response?.status === 404
            ? 'This ticket does not exist.'
            : (error.response?.data?.message ?? 'Please try again.')
      } finally {
        this.loading = false
      }
    },
    async onSendMessage() {
      this.sending = true
      this.sendError = ''

      try {
        const response = await api.post(`/portal/tickets/${this.ticket.id}/messages`, {
          body: this.newMessage.body,
        })
        this.ticket.messages = [...this.ticket.messages, response.data.data]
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
