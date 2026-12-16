<template>
  <form class="space-y-4" @submit.prevent="onSubmit">
    <div>
      <label for="article-title" class="mb-1 block text-sm font-medium text-primary">Title</label>
      <input
        id="article-title"
        v-model="form.title"
        type="text"
        required
        class="h-9 w-full rounded-md border bg-inset px-3 text-sm text-primary focus:border-brand"
        :class="errors.title ? 'border-danger' : 'border-default'"
        @input="onTitleInput"
      />
      <p v-if="errors.title" class="mt-1 flex items-center gap-1 text-xs text-danger">
        <AlertCircle :size="12" /> {{ errors.title[0] }}
      </p>
    </div>

    <div>
      <label for="article-slug" class="mb-1 block text-sm font-medium text-primary">Slug</label>
      <input
        id="article-slug"
        v-model="form.slug"
        type="text"
        required
        class="h-9 w-full rounded-md border bg-inset px-3 text-sm text-primary focus:border-brand"
        :class="errors.slug ? 'border-danger' : 'border-default'"
        @input="slugTouched = true"
      />
      <p v-if="errors.slug" class="mt-1 flex items-center gap-1 text-xs text-danger">
        <AlertCircle :size="12" /> {{ errors.slug[0] }}
      </p>
    </div>

    <div>
      <label for="article-category" class="mb-1 block text-sm font-medium text-primary">Category</label>
      <select
        id="article-category"
        v-model="form.knowledge_base_category_id"
        class="h-9 w-full rounded-md border border-default bg-inset px-3 text-sm text-primary focus:border-brand"
      >
        <option :value="null">Uncategorized</option>
        <option v-for="category in categories" :key="category.id" :value="category.id">{{ category.name }}</option>
      </select>
    </div>

    <div>
      <label for="article-content" class="mb-1 block text-sm font-medium text-primary">Content</label>
      <textarea
        id="article-content"
        v-model="form.content"
        required
        rows="8"
        class="w-full rounded-md border bg-inset px-3 py-2 text-sm text-primary focus:border-brand"
        :class="errors.content ? 'border-danger' : 'border-default'"
      />
      <p v-if="errors.content" class="mt-1 flex items-center gap-1 text-xs text-danger">
        <AlertCircle :size="12" /> {{ errors.content[0] }}
      </p>
    </div>

    <div class="flex gap-4">
      <div class="flex-1">
        <label for="article-status" class="mb-1 block text-sm font-medium text-primary">Status</label>
        <select
          id="article-status"
          v-model="form.status"
          class="h-9 w-full rounded-md border border-default bg-inset px-3 text-sm text-primary focus:border-brand"
        >
          <option value="draft">Draft</option>
          <option value="published">Published</option>
        </select>
      </div>
      <label class="flex items-center gap-2 self-end pb-2 text-sm text-primary">
        <input v-model="form.is_public" type="checkbox" class="h-4 w-4 rounded border-default" />
        Visible to customers
      </label>
    </div>

    <p v-if="formError" class="text-xs text-danger">{{ formError }}</p>

    <div class="flex justify-end gap-2 pt-2">
      <button
        type="button"
        class="h-9 rounded-md border border-default px-4 text-sm font-medium text-primary hover:bg-surface-2"
        @click="$emit('cancel')"
      >
        Cancel
      </button>
      <button
        type="submit"
        :disabled="submitting"
        class="flex h-9 items-center gap-2 rounded-md bg-brand px-4 text-sm font-medium text-on-brand transition hover:bg-brand-hover disabled:cursor-not-allowed disabled:opacity-50"
      >
        <LoaderCircle v-if="submitting" :size="16" class="animate-spin" />
        {{ submitting ? 'Saving…' : (article ? 'Save changes' : 'Create article') }}
      </button>
    </div>
  </form>
</template>

<script>
import { AlertCircle, LoaderCircle } from '@lucide/vue'

import api from '@/lib/api'

export default {
  name: 'ArticleForm',
  components: { AlertCircle, LoaderCircle },
  props: {
    article: { type: Object, default: null },
    categories: { type: Array, default: () => [] },
  },
  emits: ['saved', 'cancel'],
  data() {
    return {
      form: {
        title: this.article?.title ?? '',
        slug: this.article?.slug ?? '',
        knowledge_base_category_id: this.article?.knowledge_base_category_id ?? null,
        content: this.article?.content ?? '',
        status: this.article?.status ?? 'draft',
        is_public: this.article?.is_public ?? true,
      },
      slugTouched: Boolean(this.article),
      errors: {},
      formError: '',
      submitting: false,
    }
  },
  methods: {
    onTitleInput() {
      if (!this.slugTouched) {
        this.form.slug = this.form.title
          .toLowerCase()
          .trim()
          .replace(/[^a-z0-9]+/g, '-')
          .replace(/^-+|-+$/g, '')
      }
    },
    async onSubmit() {
      this.errors = {}
      this.formError = ''
      this.submitting = true

      try {
        const response = this.article
          ? await api.put(`/knowledge-base-articles/${this.article.id}`, this.form)
          : await api.post('/knowledge-base-articles', this.form)
        this.$emit('saved', response.data.data)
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
  },
}
</script>
