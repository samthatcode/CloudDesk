<template>
  <form class="space-y-4" @submit.prevent="onSubmit">
    <div>
      <label for="tag-name" class="mb-1 block text-sm font-medium text-primary">Name</label>
      <input
        id="tag-name"
        v-model="form.name"
        type="text"
        required
        class="h-9 w-full rounded-md border bg-inset px-3 text-sm text-primary focus:border-brand"
        :class="errors.name ? 'border-danger' : 'border-default'"
      />
      <p v-if="errors.name" class="mt-1 flex items-center gap-1 text-xs text-danger">
        <AlertCircle :size="12" /> {{ errors.name[0] }}
      </p>
    </div>

    <div>
      <label for="tag-color" class="mb-1 block text-sm font-medium text-primary">Color</label>
      <input id="tag-color" v-model="form.color" type="color" class="h-9 w-24 rounded-md border border-default bg-inset" />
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
        {{ submitting ? 'Saving…' : (tag ? 'Save changes' : 'Create tag') }}
      </button>
    </div>
  </form>
</template>

<script>
import { AlertCircle, LoaderCircle } from '@lucide/vue'

import api from '@/lib/api'

export default {
  name: 'TagForm',
  components: { AlertCircle, LoaderCircle },
  props: {
    tag: { type: Object, default: null },
  },
  emits: ['saved', 'cancel'],
  data() {
    return {
      form: {
        name: this.tag?.name ?? '',
        color: this.tag?.color ?? '#6b7280',
      },
      errors: {},
      formError: '',
      submitting: false,
    }
  },
  methods: {
    async onSubmit() {
      this.errors = {}
      this.formError = ''
      this.submitting = true

      try {
        const response = this.tag
          ? await api.put(`/tags/${this.tag.id}`, this.form)
          : await api.post('/tags', this.form)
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
