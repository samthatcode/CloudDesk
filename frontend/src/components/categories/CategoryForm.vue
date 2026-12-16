<template>
  <form class="space-y-4" @submit.prevent="onSubmit">
    <div>
      <label for="category-name" class="mb-1 block text-sm font-medium text-primary">Name</label>
      <input
        id="category-name"
        v-model="form.name"
        type="text"
        required
        class="h-9 w-full rounded-md border bg-inset px-3 text-sm text-primary focus:border-brand"
        :class="errors.name ? 'border-danger' : 'border-default'"
        @input="onNameInput"
      />
      <p v-if="errors.name" class="mt-1 flex items-center gap-1 text-xs text-danger">
        <AlertCircle :size="12" /> {{ errors.name[0] }}
      </p>
    </div>

    <div>
      <label for="category-slug" class="mb-1 block text-sm font-medium text-primary">Slug</label>
      <input
        id="category-slug"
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
      <label for="category-parent" class="mb-1 block text-sm font-medium text-primary">Parent category</label>
      <select
        id="category-parent"
        v-model="form.parent_id"
        class="h-9 w-full rounded-md border border-default bg-inset px-3 text-sm text-primary focus:border-brand"
      >
        <option :value="null">No parent</option>
        <option v-for="option in parentOptions" :key="option.id" :value="option.id">{{ option.name }}</option>
      </select>
      <p v-if="errors.parent_id" class="mt-1 flex items-center gap-1 text-xs text-danger">
        <AlertCircle :size="12" /> {{ errors.parent_id[0] }}
      </p>
    </div>

    <div class="flex gap-3">
      <div class="flex-1">
        <label for="category-color" class="mb-1 block text-sm font-medium text-primary">Color</label>
        <input id="category-color" v-model="form.color" type="color" class="h-9 w-full rounded-md border border-default bg-inset" />
      </div>
      <div class="flex-1">
        <label for="category-order" class="mb-1 block text-sm font-medium text-primary">Order</label>
        <input
          id="category-order"
          v-model.number="form.order"
          type="number"
          min="0"
          class="h-9 w-full rounded-md border border-default bg-inset px-3 text-sm text-primary focus:border-brand"
        />
      </div>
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
        {{ submitting ? 'Saving…' : (category ? 'Save changes' : 'Create category') }}
      </button>
    </div>
  </form>
</template>

<script>
import { AlertCircle, LoaderCircle } from '@lucide/vue'

import api from '@/lib/api'

export default {
  name: 'CategoryForm',
  components: { AlertCircle, LoaderCircle },
  props: {
    category: { type: Object, default: null },
    allCategories: { type: Array, default: () => [] },
  },
  emits: ['saved', 'cancel'],
  data() {
    return {
      form: {
        name: this.category?.name ?? '',
        slug: this.category?.slug ?? '',
        parent_id: this.category?.parent_id ?? null,
        color: this.category?.color ?? '#3b82f6',
        order: this.category?.order ?? 0,
      },
      slugTouched: Boolean(this.category),
      errors: {},
      formError: '',
      submitting: false,
    }
  },
  computed: {
    parentOptions() {
      // A category cannot be its own parent (enforced server-side too).
      return this.allCategories.filter((c) => c.id !== this.category?.id)
    },
  },
  methods: {
    onNameInput() {
      if (!this.slugTouched) {
        this.form.slug = this.form.name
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
        const response = this.category
          ? await api.put(`/categories/${this.category.id}`, this.form)
          : await api.post('/categories', this.form)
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
