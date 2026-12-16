<template>
  <div>
    <div class="flex flex-wrap items-center justify-between gap-3">
      <h1 class="text-lg font-semibold text-primary">Departments</h1>
      <button
        type="button"
        class="inline-flex h-9 items-center gap-2 rounded-md bg-brand px-4 text-sm font-medium text-on-brand transition hover:bg-brand-hover"
        @click="openCreate"
      >
        <Plus :size="16" />
        Add department
      </button>
    </div>

    <div class="mt-4 rounded-lg border border-subtle bg-surface">
      <template v-if="loading">
        <SkeletonCard v-for="card in 3" :key="card" :avatar="false" :lines="1" />
      </template>

      <EmptyState
        v-else-if="loadError"
        :icon="AlertTriangle"
        error
        title="Couldn't load departments"
        :description="loadError"
        class="rounded-none border-0"
      />

      <EmptyState
        v-else-if="departments.length === 0"
        :icon="Building2"
        title="No departments yet"
        description="Add the first department to route tickets to."
        action-label="Add department"
        :action-icon="Plus"
        class="rounded-none border-0"
        @action="openCreate"
      />

      <div v-else class="divide-y divide-subtle">
        <div v-for="department in departments" :key="department.id" class="flex items-center justify-between gap-3 p-4">
          <div class="min-w-0">
            <div class="flex items-center gap-2">
              <p class="truncate text-sm font-medium text-primary">{{ department.name }}</p>
              <span v-if="department.is_default" class="rounded-full bg-brand-subtle px-2 py-0.5 text-xs font-medium text-brand">
                Default
              </span>
            </div>
            <p v-if="department.description" class="mt-0.5 truncate text-xs text-secondary">{{ department.description }}</p>
          </div>
          <div class="flex shrink-0 gap-1">
            <button
              type="button"
              class="flex h-8 w-8 items-center justify-center rounded-md text-secondary hover:bg-surface-2 hover:text-primary"
              @click="openEdit(department)"
            >
              <Pencil :size="14" />
            </button>
            <button
              type="button"
              class="flex h-8 w-8 items-center justify-center rounded-md text-secondary hover:bg-danger-subtle hover:text-danger"
              @click="openDelete(department)"
            >
              <Trash2 :size="14" />
            </button>
          </div>
        </div>
      </div>
    </div>

    <Modal v-model="formModalOpen" :title="editingDepartment ? 'Edit department' : 'Add department'">
      <DepartmentForm :department="editingDepartment" @saved="onSaved" @cancel="formModalOpen = false" />
    </Modal>

    <ConfirmDialog
      v-model="deleteModalOpen"
      title="Delete department"
      :description="`Delete ${deletingDepartment?.name ?? 'this department'}? This cannot be undone.`"
      :loading="deleting"
      @confirm="confirmDelete"
    />
  </div>
</template>

<script>
import { AlertTriangle, Building2, Pencil, Plus, Trash2 } from '@lucide/vue'

import DepartmentForm from '@/components/departments/DepartmentForm.vue'
import ConfirmDialog from '@/components/ui/ConfirmDialog.vue'
import EmptyState from '@/components/ui/EmptyState.vue'
import Modal from '@/components/ui/Modal.vue'
import SkeletonCard from '@/components/ui/SkeletonCard.vue'
import api from '@/lib/api'

export default {
  name: 'DepartmentsListView',
  components: { AlertTriangle, Building2, ConfirmDialog, DepartmentForm, EmptyState, Modal, Pencil, Plus, SkeletonCard, Trash2 },
  data() {
    return {
      departments: [],
      loading: true,
      loadError: '',
      formModalOpen: false,
      editingDepartment: null,
      deleteModalOpen: false,
      deletingDepartment: null,
      deleting: false,
      // Exposed so the template can pass them as `:icon`/`:action-icon` props.
      Building2,
      AlertTriangle,
      Plus,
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
        const response = await api.get('/departments')
        this.departments = response.data.data
      } catch (error) {
        this.loadError = error.response?.data?.message ?? 'Please try again.'
      } finally {
        this.loading = false
      }
    },
    openCreate() {
      this.editingDepartment = null
      this.formModalOpen = true
    },
    openEdit(department) {
      this.editingDepartment = department
      this.formModalOpen = true
    },
    onSaved() {
      this.formModalOpen = false
      this.reload()
    },
    openDelete(department) {
      this.deletingDepartment = department
      this.deleteModalOpen = true
    },
    async confirmDelete() {
      this.deleting = true

      try {
        await api.delete(`/departments/${this.deletingDepartment.id}`)
        this.deleteModalOpen = false
        this.reload()
      } catch {
        this.loadError = 'Could not delete this department. Please try again.'
        this.deleteModalOpen = false
      } finally {
        this.deleting = false
      }
    },
  },
}
</script>
