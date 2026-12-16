<template>
  <div>
    <div class="flex flex-wrap items-center justify-between gap-3">
      <h1 class="text-lg font-semibold text-primary">Tags</h1>
      <button
        type="button"
        class="inline-flex h-9 items-center gap-2 rounded-md bg-brand px-4 text-sm font-medium text-on-brand transition hover:bg-brand-hover"
        @click="openCreate"
      >
        <Plus :size="16" />
        Add tag
      </button>
    </div>

    <div class="mt-4 rounded-lg border border-subtle bg-surface p-4">
      <template v-if="loading">
        <SkeletonBlock v-for="row in 4" :key="row" height="1.75rem" width="40%" class="mb-2" />
      </template>

      <EmptyState
        v-else-if="loadError"
        :icon="AlertTriangle"
        error
        title="Couldn't load tags"
        :description="loadError"
        class="rounded-none border-0"
      />

      <EmptyState
        v-else-if="tags.length === 0"
        :icon="TagIcon"
        title="No tags yet"
        description="Add the first tag to label tickets with."
        action-label="Add tag"
        :action-icon="Plus"
        class="rounded-none border-0"
        @action="openCreate"
      />

      <div v-else class="flex flex-wrap gap-2">
        <div
          v-for="tag in tags"
          :key="tag.id"
          class="flex items-center gap-2 rounded-full py-1 pl-3 pr-1.5 text-sm font-medium"
          :style="{ backgroundColor: (tag.color ?? '#999') + '22', color: tag.color ?? '#999' }"
        >
          {{ tag.name }}
          <button
            type="button"
            class="flex h-5 w-5 items-center justify-center rounded-full hover:bg-black/10"
            @click="openEdit(tag)"
          >
            <Pencil :size="11" />
          </button>
          <button
            type="button"
            class="flex h-5 w-5 items-center justify-center rounded-full hover:bg-black/10"
            @click="openDelete(tag)"
          >
            <Trash2 :size="11" />
          </button>
        </div>
      </div>
    </div>

    <Modal v-model="formModalOpen" :title="editingTag ? 'Edit tag' : 'Add tag'" :full-screen-on-mobile="false">
      <TagForm :tag="editingTag" @saved="onSaved" @cancel="formModalOpen = false" />
    </Modal>

    <ConfirmDialog
      v-model="deleteModalOpen"
      title="Delete tag"
      :description="`Delete ${deletingTag?.name ?? 'this tag'}? This cannot be undone.`"
      :loading="deleting"
      @confirm="confirmDelete"
    />
  </div>
</template>

<script>
import { AlertTriangle, Pencil, Plus, Tag as TagIcon, Trash2 } from '@lucide/vue'

import ConfirmDialog from '@/components/ui/ConfirmDialog.vue'
import EmptyState from '@/components/ui/EmptyState.vue'
import Modal from '@/components/ui/Modal.vue'
import SkeletonBlock from '@/components/ui/SkeletonBlock.vue'
import TagForm from '@/components/tags/TagForm.vue'
import api from '@/lib/api'

export default {
  name: 'TagsListView',
  components: { AlertTriangle, ConfirmDialog, EmptyState, Modal, Pencil, Plus, SkeletonBlock, TagForm, TagIcon, Trash2 },
  data() {
    return {
      tags: [],
      loading: true,
      loadError: '',
      formModalOpen: false,
      editingTag: null,
      deleteModalOpen: false,
      deletingTag: null,
      deleting: false,
      // Exposed so the template can pass them as `:icon`/`:action-icon` props.
      TagIcon,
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
        const response = await api.get('/tags')
        this.tags = response.data.data
      } catch (error) {
        this.loadError = error.response?.data?.message ?? 'Please try again.'
      } finally {
        this.loading = false
      }
    },
    openCreate() {
      this.editingTag = null
      this.formModalOpen = true
    },
    openEdit(tag) {
      this.editingTag = tag
      this.formModalOpen = true
    },
    onSaved() {
      this.formModalOpen = false
      this.reload()
    },
    openDelete(tag) {
      this.deletingTag = tag
      this.deleteModalOpen = true
    },
    async confirmDelete() {
      this.deleting = true

      try {
        await api.delete(`/tags/${this.deletingTag.id}`)
        this.deleteModalOpen = false
        this.reload()
      } catch {
        this.loadError = 'Could not delete this tag. Please try again.'
        this.deleteModalOpen = false
      } finally {
        this.deleting = false
      }
    },
  },
}
</script>
