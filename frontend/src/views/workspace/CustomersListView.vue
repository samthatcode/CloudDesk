<template>
  <div>
    <div class="flex flex-wrap items-center justify-between gap-3">
      <h1 class="text-lg font-semibold text-primary">Customers</h1>
      <button
        type="button"
        class="inline-flex h-9 items-center gap-2 rounded-md bg-brand px-4 text-sm font-medium text-on-brand transition hover:bg-brand-hover"
        @click="openCreate"
      >
        <Plus :size="16" />
        Add customer
      </button>
    </div>

    <input
      v-model="search"
      type="search"
      placeholder="Search name or email…"
      class="mt-4 h-9 w-full max-w-xs rounded-md border border-default bg-inset px-3 text-sm text-primary focus:border-brand"
      @input="debouncedReload"
    />

    <div class="mt-4 overflow-x-auto rounded-lg border border-subtle bg-surface">
      <table class="hidden w-full md:table">
        <thead class="bg-surface-2 text-xs uppercase text-tertiary">
          <tr>
            <th class="px-3 py-2 text-left font-medium">Name</th>
            <th class="px-3 py-2 text-left font-medium">Email</th>
            <th class="px-3 py-2 text-left font-medium">Phone</th>
            <th class="px-3 py-2 text-left font-medium">Company</th>
            <th class="px-3 py-2 text-right font-medium">Actions</th>
          </tr>
        </thead>
        <SkeletonTableRows v-if="loading" :rows="8" :columns="5" />
        <tbody v-else>
          <tr
            v-for="customer in customers"
            :key="customer.id"
            class="h-11 border-b border-subtle text-sm last:border-b-0 hover:bg-surface-2"
          >
            <td class="px-3 font-medium text-primary">{{ customer.name }}</td>
            <td class="px-3 text-secondary">{{ customer.email }}</td>
            <td class="px-3 text-secondary">{{ customer.phone ?? '—' }}</td>
            <td class="px-3 text-secondary">{{ customer.company ?? '—' }}</td>
            <td class="px-3">
              <div class="flex justify-end gap-1">
                <button
                  type="button"
                  class="flex h-8 w-8 items-center justify-center rounded-md text-secondary hover:bg-surface-2 hover:text-primary"
                  @click="openEdit(customer)"
                >
                  <Pencil :size="14" />
                </button>
                <button
                  type="button"
                  class="flex h-8 w-8 items-center justify-center rounded-md text-secondary hover:bg-danger-subtle hover:text-danger"
                  @click="openDelete(customer)"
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
          <div v-for="customer in customers" :key="customer.id" class="flex items-center justify-between gap-2 p-3">
            <div class="min-w-0">
              <p class="truncate text-sm font-medium text-primary">{{ customer.name }}</p>
              <p class="truncate text-xs text-secondary">{{ customer.email }}</p>
            </div>
            <div class="flex shrink-0 gap-1">
              <button
                type="button"
                class="flex h-8 w-8 items-center justify-center rounded-md text-secondary hover:bg-surface-2 hover:text-primary"
                @click="openEdit(customer)"
              >
                <Pencil :size="14" />
              </button>
              <button
                type="button"
                class="flex h-8 w-8 items-center justify-center rounded-md text-secondary hover:bg-danger-subtle hover:text-danger"
                @click="openDelete(customer)"
              >
                <Trash2 :size="14" />
              </button>
            </div>
          </div>
        </template>
      </div>

      <EmptyState
        v-if="!loading && customers.length === 0 && !loadError"
        :icon="Users"
        title="No customers yet"
        description="Add the first customer for this organization, or adjust your search."
        action-label="Add customer"
        :action-icon="Plus"
        class="rounded-none border-0"
        @action="openCreate"
      />
      <EmptyState
        v-if="loadError"
        :icon="AlertTriangle"
        error
        title="Couldn't load customers"
        :description="loadError"
        class="rounded-none border-0"
      />
    </div>

    <Pagination
      v-if="!loading"
      :current-page="meta.current_page"
      :last-page="meta.last_page"
      :total="meta.total"
      @update:page="reload"
    />

    <Modal v-model="formModalOpen" :title="editingCustomer ? 'Edit customer' : 'Add customer'">
      <CustomerForm :customer="editingCustomer" @saved="onSaved" @cancel="formModalOpen = false" />
    </Modal>

    <ConfirmDialog
      v-model="deleteModalOpen"
      title="Delete customer"
      :description="`Delete ${deletingCustomer?.name ?? 'this customer'}? This cannot be undone.`"
      :loading="deleting"
      @confirm="confirmDelete"
    />
  </div>
</template>

<script>
import { AlertTriangle, Pencil, Plus, Trash2, Users } from '@lucide/vue'

import CustomerForm from '@/components/customers/CustomerForm.vue'
import ConfirmDialog from '@/components/ui/ConfirmDialog.vue'
import EmptyState from '@/components/ui/EmptyState.vue'
import Modal from '@/components/ui/Modal.vue'
import Pagination from '@/components/ui/Pagination.vue'
import SkeletonCard from '@/components/ui/SkeletonCard.vue'
import SkeletonTableRows from '@/components/ui/SkeletonTableRows.vue'
import api from '@/lib/api'

export default {
  name: 'CustomersListView',
  components: {
    AlertTriangle,
    ConfirmDialog,
    CustomerForm,
    EmptyState,
    Modal,
    Pagination,
    Pencil,
    Plus,
    SkeletonCard,
    SkeletonTableRows,
    Trash2,
    Users,
  },
  data() {
    return {
      customers: [],
      meta: { current_page: 1, last_page: 1, total: 0 },
      loading: true,
      loadError: '',
      search: '',
      debounceTimer: null,
      formModalOpen: false,
      editingCustomer: null,
      deleteModalOpen: false,
      deletingCustomer: null,
      deleting: false,
      // Exposed so the template can pass them as `:icon`/`:action-icon` props.
      Users,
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
        const response = await api.get('/customers', {
          params: { page, per_page: 20, search: this.search || undefined },
        })
        this.customers = response.data.data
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
    openCreate() {
      this.editingCustomer = null
      this.formModalOpen = true
    },
    openEdit(customer) {
      this.editingCustomer = customer
      this.formModalOpen = true
    },
    onSaved() {
      this.formModalOpen = false
      this.reload(this.meta.current_page)
    },
    openDelete(customer) {
      this.deletingCustomer = customer
      this.deleteModalOpen = true
    },
    async confirmDelete() {
      this.deleting = true

      try {
        await api.delete(`/customers/${this.deletingCustomer.id}`)
        this.deleteModalOpen = false
        this.reload(this.meta.current_page)
      } catch {
        this.loadError = 'Could not delete this customer. Please try again.'
        this.deleteModalOpen = false
      } finally {
        this.deleting = false
      }
    },
  },
}
</script>
