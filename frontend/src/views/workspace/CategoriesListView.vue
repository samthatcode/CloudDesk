<template>
  <div>
    <div class="flex flex-wrap items-center justify-between gap-3">
      <h1 class="text-lg font-semibold text-primary">Categories</h1>
      <button
        type="button"
        class="inline-flex h-9 items-center gap-2 rounded-md bg-brand px-4 text-sm font-medium text-on-brand transition hover:bg-brand-hover"
        @click="openCreate"
      >
        <Plus :size="16" />
        Add category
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
        title="Couldn't load categories"
        :description="loadError"
        class="rounded-none border-0"
      />

      <EmptyState
        v-else-if="categories.length === 0"
        :icon="FolderTree"
        title="No categories yet"
        description="Add the first category to classify tickets with."
        action-label="Add category"
        :action-icon="Plus"
        class="rounded-none border-0"
        @action="openCreate"
      />

      <div v-else class="divide-y divide-subtle">
        <div v-for="category in categories" :key="category.id" class="flex items-center justify-between gap-3 p-4">
          <div class="flex min-w-0 items-center gap-2">
            <span class="h-2.5 w-2.5 shrink-0 rounded-full" :style="{ backgroundColor: category.color ?? '#999' }" />
            <div class="min-w-0">
              <p class="truncate text-sm font-medium text-primary">{{ category.name }}</p>
              <p class="truncate text-xs text-secondary">
                {{ category.parent_id ? `Under ${parentName(category.parent_id)}` : 'Top level' }} &middot; {{ category.slug }}
              </p>
            </div>
          </div>
          <div class="flex shrink-0 gap-1">
            <button
              type="button"
              class="flex h-8 w-8 items-center justify-center rounded-md text-secondary hover:bg-surface-2 hover:text-primary"
              @click="openEdit(category)"
            >
              <Pencil :size="14" />
            </button>
            <button
              type="button"
              class="flex h-8 w-8 items-center justify-center rounded-md text-secondary hover:bg-danger-subtle hover:text-danger"
              @click="openDelete(category)"
            >
              <Trash2 :size="14" />
            </button>
          </div>
        </div>
      </div>
    </div>

    <Modal v-model="formModalOpen" :title="editingCategory ? 'Edit category' : 'Add category'">
      <CategoryForm :category="editingCategory" :all-categories="categories" @saved="onSaved" @cancel="formModalOpen = false" />
    </Modal>

    <ConfirmDialog
      v-model="deleteModalOpen"
      title="Delete category"
      :description="`Delete ${deletingCategory?.name ?? 'this category'}? This cannot be undone.`"
      :loading="deleting"
      @confirm="confirmDelete"
    />
  </div>
</template>

<script>
import { AlertTriangle, FolderTree, Pencil, Plus, Trash2 } from '@lucide/vue'

import CategoryForm from '@/components/categories/CategoryForm.vue'
import ConfirmDialog from '@/components/ui/ConfirmDialog.vue'
import EmptyState from '@/components/ui/EmptyState.vue'
import Modal from '@/components/ui/Modal.vue'
import SkeletonCard from '@/components/ui/SkeletonCard.vue'
import api from '@/lib/api'

export default {
  name: 'CategoriesListView',
  components: { AlertTriangle, CategoryForm, ConfirmDialog, EmptyState, FolderTree, Modal, Pencil, Plus, SkeletonCard, Trash2 },
  data() {
    return {
      categories: [],
      loading: true,
      loadError: '',
      formModalOpen: false,
      editingCategory: null,
      deleteModalOpen: false,
      deletingCategory: null,
      deleting: false,
      // Exposed so the template can pass them as `:icon`/`:action-icon` props.
      FolderTree,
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
        const response = await api.get('/categories')
        this.categories = response.data.data
      } catch (error) {
        this.loadError = error.response?.data?.message ?? 'Please try again.'
      } finally {
        this.loading = false
      }
    },
    parentName(parentId) {
      return this.categories.find((c) => c.id === parentId)?.name ?? '—'
    },
    openCreate() {
      this.editingCategory = null
      this.formModalOpen = true
    },
    openEdit(category) {
      this.editingCategory = category
      this.formModalOpen = true
    },
    onSaved() {
      this.formModalOpen = false
      this.reload()
    },
    openDelete(category) {
      this.deletingCategory = category
      this.deleteModalOpen = true
    },
    async confirmDelete() {
      this.deleting = true

      try {
        await api.delete(`/categories/${this.deletingCategory.id}`)
        this.deleteModalOpen = false
        this.reload()
      } catch {
        this.loadError = 'Could not delete this category. Please try again.'
        this.deleteModalOpen = false
      } finally {
        this.deleting = false
      }
    },
  },
}
</script>
