<template>
  <div>
    <div class="flex flex-wrap items-center justify-between gap-3">
      <h1 class="text-lg font-semibold text-primary">Tickets</h1>
      <button
        type="button"
        class="inline-flex h-9 items-center gap-2 rounded-md bg-brand px-4 text-sm font-medium text-on-brand transition hover:bg-brand-hover"
        @click="createModalOpen = true"
      >
        <Plus :size="16" />
        Create ticket
      </button>
    </div>

    <div class="mt-4 flex flex-wrap gap-2">
      <input
        v-model="filters.search"
        type="search"
        placeholder="Search subject or customer…"
        class="h-9 w-full max-w-xs rounded-md border border-default bg-inset px-3 text-sm text-primary focus:border-brand"
        @input="debouncedReload"
      />
      <select
        v-model="filters.status"
        class="h-9 rounded-md border border-default bg-inset px-2 text-sm text-primary focus:border-brand"
        @change="reload()"
      >
        <option value="">All statuses</option>
        <option v-for="s in statusOptions" :key="s" :value="s">{{ s }}</option>
      </select>
      <select
        v-model="filters.priority"
        class="h-9 rounded-md border border-default bg-inset px-2 text-sm text-primary focus:border-brand"
        @change="reload()"
      >
        <option value="">All priorities</option>
        <option v-for="p in priorityOptions" :key="p" :value="p">{{ p }}</option>
      </select>
    </div>

    <div class="mt-4 overflow-x-auto rounded-lg border border-subtle bg-surface">
      <table class="hidden w-full md:table">
        <thead class="bg-surface-2 text-xs uppercase text-tertiary">
          <tr>
            <th class="px-3 py-2 text-left font-medium">#</th>
            <th class="px-3 py-2 text-left font-medium">Subject</th>
            <th class="px-3 py-2 text-left font-medium">Customer</th>
            <th class="px-3 py-2 text-left font-medium">Status</th>
            <th class="px-3 py-2 text-left font-medium">Priority</th>
            <th class="px-3 py-2 text-left font-medium">Updated</th>
          </tr>
        </thead>
        <SkeletonTableRows v-if="loading" :rows="8" :columns="6" />
        <tbody v-else>
          <tr
            v-for="ticket in tickets"
            :key="ticket.id"
            class="h-11 cursor-pointer border-b border-subtle text-sm last:border-b-0 hover:bg-surface-2"
            @click="openTicket(ticket)"
          >
            <td class="px-3 text-secondary">{{ ticket.number }}</td>
            <td class="px-3 font-medium text-primary">{{ ticket.subject }}</td>
            <td class="px-3 text-secondary">{{ ticket.customer?.name ?? '—' }}</td>
            <td class="px-3"><TicketStatusBadge :status="ticket.status" /></td>
            <td class="px-3"><TicketPriorityDot :priority="ticket.priority" /></td>
            <td class="px-3 text-secondary">{{ formatDate(ticket.updated_at) }}</td>
          </tr>
        </tbody>
      </table>

      <!-- Stacked card list below md, per design-system.md §8 -->
      <div class="divide-y divide-subtle md:hidden">
        <template v-if="loading">
          <SkeletonCard v-for="card in 4" :key="card" :avatar="false" :lines="2" />
        </template>
        <template v-else>
          <button
            v-for="ticket in tickets"
            :key="ticket.id"
            type="button"
            class="flex w-full flex-col gap-1 p-3 text-left hover:bg-surface-2"
            @click="openTicket(ticket)"
          >
            <div class="flex items-center justify-between">
              <span class="text-sm font-medium text-primary">#{{ ticket.number }} {{ ticket.subject }}</span>
              <TicketStatusBadge :status="ticket.status" />
            </div>
            <div class="flex items-center justify-between text-xs text-secondary">
              <span>{{ ticket.customer?.name ?? '—' }}</span>
              <TicketPriorityDot :priority="ticket.priority" />
            </div>
          </button>
        </template>
      </div>

      <EmptyState
        v-if="!loading && tickets.length === 0 && !loadError"
        :icon="Ticket"
        title="No tickets yet"
        description="Create the first ticket for this organization, or adjust your filters."
        action-label="Create ticket"
        :action-icon="Plus"
        class="rounded-none border-0"
        @action="createModalOpen = true"
      />
      <EmptyState
        v-if="loadError"
        :icon="AlertTriangle"
        error
        title="Couldn't load tickets"
        :description="loadError"
        class="rounded-none border-0"
      />
    </div>

    <Pagination
      v-if="!loading"
      :current-page="meta.current_page"
      :last-page="meta.last_page"
      :total="meta.total"
      @update:page="goToPage"
    />

    <Modal v-model="createModalOpen" title="Create ticket">
      <CreateTicketForm @created="onTicketCreated" @cancel="createModalOpen = false" />
    </Modal>
  </div>
</template>

<script>
import { AlertTriangle, Plus, Ticket } from '@lucide/vue'

import CreateTicketForm from '@/components/tickets/CreateTicketForm.vue'
import TicketPriorityDot from '@/components/tickets/TicketPriorityDot.vue'
import TicketStatusBadge from '@/components/tickets/TicketStatusBadge.vue'
import EmptyState from '@/components/ui/EmptyState.vue'
import Modal from '@/components/ui/Modal.vue'
import Pagination from '@/components/ui/Pagination.vue'
import SkeletonCard from '@/components/ui/SkeletonCard.vue'
import SkeletonTableRows from '@/components/ui/SkeletonTableRows.vue'
import api from '@/lib/api'

export default {
  name: 'TicketsListView',
  components: {
    AlertTriangle,
    CreateTicketForm,
    EmptyState,
    Modal,
    Pagination,
    Plus,
    SkeletonCard,
    SkeletonTableRows,
    Ticket,
    TicketPriorityDot,
    TicketStatusBadge,
  },
  data() {
    return {
      tickets: [],
      meta: { current_page: 1, last_page: 1, total: 0 },
      loading: true,
      loadError: '',
      createModalOpen: false,
      filters: { search: '', status: '', priority: '' },
      statusOptions: ['open', 'in_progress', 'waiting_customer', 'resolved', 'closed'],
      priorityOptions: ['low', 'medium', 'high', 'urgent'],
      debounceTimer: null,
      // Exposed so the template can pass them as `:icon`/`:action-icon` props — a plain
      // module-level import isn't reachable from an Options API template otherwise.
      Ticket,
      AlertTriangle,
      Plus,
    }
  },
  mounted() {
    this.reload()
  },
  methods: {
    debouncedReload() {
      window.clearTimeout(this.debounceTimer)
      this.debounceTimer = window.setTimeout(() => this.reload(), 300)
    },
    async reload(page = 1) {
      this.loading = true
      this.loadError = ''

      try {
        const response = await api.get('/tickets', {
          params: {
            page,
            per_page: 20,
            search: this.filters.search || undefined,
            status: this.filters.status || undefined,
            priority: this.filters.priority || undefined,
          },
        })
        this.tickets = response.data.data
        this.meta = {
          current_page: response.data.current_page,
          last_page: response.data.last_page,
          total: response.data.total,
        }
      } catch (error) {
        this.loadError = error.response?.data?.message ?? 'Please try again.'
      } finally {
        this.loading = false
      }
    },
    goToPage(page) {
      this.reload(page)
    },
    openTicket(ticket) {
      this.$router.push({ name: 'workspace-ticket-detail', params: { id: ticket.id } })
    },
    onTicketCreated(ticket) {
      this.createModalOpen = false
      this.$router.push({ name: 'workspace-ticket-detail', params: { id: ticket.id } })
    },
    formatDate(value) {
      if (!value) return '—'
      return new Date(value).toLocaleDateString(undefined, { month: 'short', day: 'numeric' })
    },
  },
}
</script>
