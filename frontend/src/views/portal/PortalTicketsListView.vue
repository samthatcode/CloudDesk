<template>
  <div>
    <div class="flex flex-wrap items-center justify-between gap-3">
      <h1 class="text-lg font-semibold text-primary">Your tickets</h1>
      <button
        type="button"
        class="inline-flex h-9 items-center gap-2 rounded-md bg-brand px-4 text-sm font-medium text-on-brand transition hover:bg-brand-hover"
        @click="openCreateModal"
      >
        <Plus :size="16" />
        New ticket
      </button>
    </div>

    <div class="mt-4 overflow-hidden rounded-lg border border-subtle bg-surface">
      <template v-if="loading">
        <SkeletonCard v-for="card in 4" :key="card" :avatar="false" :lines="2" />
      </template>

      <div v-else class="divide-y divide-subtle">
        <button
          v-for="ticket in tickets"
          :key="ticket.id"
          type="button"
          class="flex w-full flex-col gap-1 p-3 text-left hover:bg-surface-2"
          @click="openTicket(ticket)"
        >
          <div class="flex items-center justify-between gap-2">
            <span class="text-sm font-medium text-primary">#{{ ticket.number }} {{ ticket.subject }}</span>
            <TicketStatusBadge :status="ticket.status" />
          </div>
          <span class="text-xs text-tertiary">Updated {{ formatDate(ticket.updated_at) }}</span>
        </button>
      </div>

      <EmptyState
        v-if="!loading && tickets.length === 0 && !loadError"
        :icon="Ticket"
        title="No tickets yet"
        description="Need help with something? Open a new ticket and we'll get back to you."
        action-label="New ticket"
        :action-icon="Plus"
        class="rounded-none border-0"
        @action="openCreateModal"
      />
      <EmptyState
        v-if="loadError"
        :icon="AlertTriangle"
        error
        title="Couldn't load your tickets"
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

    <Modal v-model="createModalOpen" title="New ticket">
      <form class="space-y-4" @submit.prevent="onSubmit">
        <div>
          <label for="portal-ticket-category" class="mb-1 block text-sm font-medium text-primary">Category</label>
          <select
            id="portal-ticket-category"
            v-model="form.category_id"
            class="h-9 w-full rounded-md border border-default bg-inset px-3 text-sm text-primary focus:border-brand"
          >
            <option value="">{{ categoriesLoading ? 'Loading categories…' : 'No category' }}</option>
            <option v-for="category in categories" :key="category.id" :value="category.id">
              {{ category.name }}
            </option>
          </select>
        </div>

        <div>
          <label for="portal-ticket-subject" class="mb-1 block text-sm font-medium text-primary">Subject</label>
          <input
            id="portal-ticket-subject"
            v-model="form.subject"
            type="text"
            required
            class="h-9 w-full rounded-md border bg-inset px-3 text-sm text-primary focus:border-brand"
            :class="errors.subject ? 'border-danger' : 'border-default'"
          />
          <p v-if="errors.subject" class="mt-1 flex items-center gap-1 text-xs text-danger">
            <AlertCircle :size="12" /> {{ errors.subject[0] }}
          </p>
        </div>

        <div>
          <label for="portal-ticket-body" class="mb-1 block text-sm font-medium text-primary">How can we help?</label>
          <textarea
            id="portal-ticket-body"
            v-model="form.body"
            required
            rows="4"
            class="w-full rounded-md border bg-inset px-3 py-2 text-sm text-primary focus:border-brand"
            :class="errors.body ? 'border-danger' : 'border-default'"
          />
          <p v-if="errors.body" class="mt-1 flex items-center gap-1 text-xs text-danger">
            <AlertCircle :size="12" /> {{ errors.body[0] }}
          </p>
        </div>

        <p v-if="formError" class="text-xs text-danger">{{ formError }}</p>

        <div class="flex justify-end gap-2 pt-2">
          <button
            type="button"
            class="h-9 rounded-md border border-default px-4 text-sm font-medium text-primary hover:bg-surface-2"
            @click="createModalOpen = false"
          >
            Cancel
          </button>
          <button
            type="submit"
            :disabled="submitting"
            class="flex h-9 items-center gap-2 rounded-md bg-brand px-4 text-sm font-medium text-on-brand transition hover:bg-brand-hover disabled:cursor-not-allowed disabled:opacity-50"
          >
            <LoaderCircle v-if="submitting" :size="16" class="animate-spin" />
            {{ submitting ? 'Creating…' : 'Create ticket' }}
          </button>
        </div>
      </form>
    </Modal>
  </div>
</template>

<script>
import { AlertCircle, AlertTriangle, LoaderCircle, Plus, Ticket } from '@lucide/vue'

import TicketStatusBadge from '@/components/tickets/TicketStatusBadge.vue'
import EmptyState from '@/components/ui/EmptyState.vue'
import Modal from '@/components/ui/Modal.vue'
import Pagination from '@/components/ui/Pagination.vue'
import SkeletonCard from '@/components/ui/SkeletonCard.vue'
import api from '@/lib/api'

export default {
  name: 'PortalTicketsListView',
  components: {
    AlertCircle,
    AlertTriangle,
    EmptyState,
    LoaderCircle,
    Modal,
    Pagination,
    Plus,
    SkeletonCard,
    Ticket,
    TicketStatusBadge,
  },
  data() {
    return {
      tickets: [],
      meta: { current_page: 1, last_page: 1, total: 0 },
      loading: true,
      loadError: '',
      createModalOpen: false,
      categories: [],
      categoriesLoading: true,
      form: { category_id: '', subject: '', body: '' },
      errors: {},
      formError: '',
      submitting: false,
      // Exposed so the template can pass them as `:icon`/`:action-icon` props (Options API).
      Ticket,
      AlertTriangle,
      Plus,
    }
  },
  mounted() {
    this.reload()
  },
  methods: {
    async reload(page = 1) {
      this.loading = true
      this.loadError = ''

      try {
        const response = await api.get('/portal/tickets', { params: { page, per_page: 20 } })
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
      this.$router.push({ name: 'portal-ticket-detail', params: { id: ticket.id } })
    },
    async openCreateModal() {
      this.form = { category_id: '', subject: '', body: '' }
      this.errors = {}
      this.formError = ''
      this.createModalOpen = true

      if (this.categories.length > 0) return

      this.categoriesLoading = true
      try {
        const response = await api.get('/portal/categories')
        this.categories = response.data.data
      } catch {
        // Category picker is optional — the ticket can still be created without one.
      } finally {
        this.categoriesLoading = false
      }
    },
    async onSubmit() {
      this.errors = {}
      this.formError = ''
      this.submitting = true

      try {
        const response = await api.post('/portal/tickets', {
          category_id: this.form.category_id || undefined,
          subject: this.form.subject,
          body: this.form.body,
        })
        this.createModalOpen = false
        this.$router.push({ name: 'portal-ticket-detail', params: { id: response.data.data.id } })
      } catch (error) {
        if (error.response?.status === 422) {
          this.errors = error.response.data.errors ?? {}
          this.formError = error.response.data.message ?? ''
        } else {
          this.formError = 'Something went wrong. Please try again.'
        }
      } finally {
        this.submitting = false
      }
    },
    formatDate(value) {
      if (!value) return '—'
      return new Date(value).toLocaleDateString(undefined, { month: 'short', day: 'numeric' })
    },
  },
}
</script>
