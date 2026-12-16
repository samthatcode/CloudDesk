<template>
  <div>
    <div class="flex flex-wrap items-center justify-between gap-3">
      <h1 class="text-lg font-semibold text-primary">Knowledge Base</h1>
      <div class="flex gap-2">
        <button
          type="button"
          class="inline-flex h-9 items-center gap-2 rounded-md border border-default px-4 text-sm font-medium text-primary hover:bg-surface-2"
          @click="categoryModalOpen = true"
        >
          <FolderPlus :size="16" />
          Add category
        </button>
        <button
          type="button"
          class="inline-flex h-9 items-center gap-2 rounded-md bg-brand px-4 text-sm font-medium text-on-brand transition hover:bg-brand-hover"
          @click="openCreateArticle"
        >
          <Plus :size="16" />
          New article
        </button>
      </div>
    </div>

    <div class="mt-4 flex flex-wrap gap-2">
      <button
        type="button"
        class="h-8 rounded-full px-3 text-sm font-medium"
        :class="filters.categoryId === '' ? 'bg-brand-subtle text-brand' : 'bg-surface-2 text-secondary hover:text-primary'"
        @click="selectCategory('')"
      >
        All
      </button>
      <button
        v-for="category in categories"
        :key="category.id"
        type="button"
        class="h-8 rounded-full px-3 text-sm font-medium"
        :class="filters.categoryId === category.id ? 'bg-brand-subtle text-brand' : 'bg-surface-2 text-secondary hover:text-primary'"
        @click="selectCategory(category.id)"
      >
        {{ category.name }}
      </button>
      <select
        v-model="filters.status"
        class="h-8 rounded-md border border-default bg-inset px-2 text-sm text-primary focus:border-brand"
        @change="reload()"
      >
        <option value="">All statuses</option>
        <option value="draft">Draft</option>
        <option value="published">Published</option>
      </select>
    </div>

    <div class="mt-4 rounded-lg border border-subtle bg-surface">
      <template v-if="loading">
        <SkeletonCard v-for="card in 4" :key="card" :avatar="false" :lines="2" />
      </template>

      <EmptyState
        v-else-if="loadError"
        :icon="AlertTriangle"
        error
        title="Couldn't load articles"
        :description="loadError"
        class="rounded-none border-0"
      />

      <EmptyState
        v-else-if="articles.length === 0"
        :icon="BookOpen"
        title="No articles yet"
        description="Write the first knowledge base article for this organization."
        action-label="New article"
        :action-icon="Plus"
        class="rounded-none border-0"
        @action="openCreateArticle"
      />

      <div v-else class="divide-y divide-subtle">
        <div v-for="article in articles" :key="article.id" class="flex items-center justify-between gap-3 p-4">
          <div class="min-w-0">
            <div class="flex items-center gap-2">
              <p class="truncate text-sm font-medium text-primary">{{ article.title }}</p>
              <span
                class="rounded-full px-2 py-0.5 text-xs font-medium"
                :class="article.status === 'published' ? 'bg-success-subtle text-success' : 'bg-surface-2 text-secondary'"
              >
                {{ article.status }}
              </span>
            </div>
            <p class="mt-0.5 truncate text-xs text-secondary">
              {{ article.author?.name ?? 'Unknown' }} &middot; {{ article.views_count }} views
              <span v-if="!article.is_public">&middot; internal only</span>
            </p>
          </div>
          <div class="flex shrink-0 gap-1">
            <button
              type="button"
              class="flex h-8 w-8 items-center justify-center rounded-md text-secondary hover:bg-surface-2 hover:text-primary"
              @click="openEditArticle(article)"
            >
              <Pencil :size="14" />
            </button>
            <button
              type="button"
              class="flex h-8 w-8 items-center justify-center rounded-md text-secondary hover:bg-danger-subtle hover:text-danger"
              @click="openDeleteArticle(article)"
            >
              <Trash2 :size="14" />
            </button>
          </div>
        </div>
      </div>
    </div>

    <Pagination
      v-if="!loading"
      :current-page="meta.current_page"
      :last-page="meta.last_page"
      :total="meta.total"
      @update:page="reload"
    />

    <Modal v-model="articleModalOpen" :title="editingArticle ? 'Edit article' : 'New article'">
      <ArticleForm :article="editingArticle" :categories="categories" @saved="onArticleSaved" @cancel="articleModalOpen = false" />
    </Modal>

    <Modal v-model="categoryModalOpen" title="Add KB category" :full-screen-on-mobile="false">
      <KnowledgeBaseCategoryForm @saved="onCategorySaved" @cancel="categoryModalOpen = false" />
    </Modal>

    <ConfirmDialog
      v-model="deleteModalOpen"
      title="Delete article"
      :description="`Delete ${deletingArticle?.title ?? 'this article'}? This cannot be undone.`"
      :loading="deleting"
      @confirm="confirmDeleteArticle"
    />
  </div>
</template>

<script>
import { AlertTriangle, BookOpen, FolderPlus, Pencil, Plus, Trash2 } from '@lucide/vue'

import ArticleForm from '@/components/knowledge-base/ArticleForm.vue'
import KnowledgeBaseCategoryForm from '@/components/knowledge-base/KnowledgeBaseCategoryForm.vue'
import ConfirmDialog from '@/components/ui/ConfirmDialog.vue'
import EmptyState from '@/components/ui/EmptyState.vue'
import Modal from '@/components/ui/Modal.vue'
import Pagination from '@/components/ui/Pagination.vue'
import SkeletonCard from '@/components/ui/SkeletonCard.vue'
import api from '@/lib/api'

export default {
  name: 'KnowledgeBaseListView',
  components: {
    AlertTriangle,
    ArticleForm,
    BookOpen,
    ConfirmDialog,
    EmptyState,
    FolderPlus,
    KnowledgeBaseCategoryForm,
    Modal,
    Pagination,
    Pencil,
    Plus,
    SkeletonCard,
    Trash2,
  },
  data() {
    return {
      articles: [],
      categories: [],
      meta: { current_page: 1, last_page: 1, total: 0 },
      loading: true,
      loadError: '',
      filters: { categoryId: '', status: '' },
      articleModalOpen: false,
      editingArticle: null,
      categoryModalOpen: false,
      deleteModalOpen: false,
      deletingArticle: null,
      deleting: false,
      // Exposed so the template can pass them as `:icon`/`:action-icon` props.
      BookOpen,
      AlertTriangle,
      Plus,
    }
  },
  mounted() {
    this.loadCategories()
    this.reload()
  },
  methods: {
    async loadCategories() {
      try {
        const response = await api.get('/knowledge-base-categories')
        this.categories = response.data.data
      } catch {
        // Non-fatal: the article list and filters above still work without categories.
      }
    },
    async reload(page = 1) {
      this.loading = true
      this.loadError = ''

      try {
        const response = await api.get('/knowledge-base-articles', {
          params: { page, per_page: 20, status: this.filters.status || undefined },
        })
        this.articles = this.filters.categoryId
          ? response.data.data.filter((a) => a.knowledge_base_category_id === this.filters.categoryId)
          : response.data.data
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
    selectCategory(categoryId) {
      this.filters.categoryId = categoryId
      this.reload()
    },
    openCreateArticle() {
      this.editingArticle = null
      this.articleModalOpen = true
    },
    openEditArticle(article) {
      this.editingArticle = article
      this.articleModalOpen = true
    },
    onArticleSaved() {
      this.articleModalOpen = false
      this.reload(this.meta.current_page)
    },
    onCategorySaved(category) {
      this.categoryModalOpen = false
      this.categories.push(category)
    },
    openDeleteArticle(article) {
      this.deletingArticle = article
      this.deleteModalOpen = true
    },
    async confirmDeleteArticle() {
      this.deleting = true

      try {
        await api.delete(`/knowledge-base-articles/${this.deletingArticle.id}`)
        this.deleteModalOpen = false
        this.reload(this.meta.current_page)
      } catch {
        this.loadError = 'Could not delete this article. Please try again.'
        this.deleteModalOpen = false
      } finally {
        this.deleting = false
      }
    },
  },
}
</script>
