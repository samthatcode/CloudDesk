<template>
  <form class="space-y-4" @submit.prevent="onSubmit">
    <div>
      <label for="department-name" class="mb-1 block text-sm font-medium text-primary">Name</label>
      <input
        id="department-name"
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
      <label for="department-description" class="mb-1 block text-sm font-medium text-primary">Description</label>
      <textarea
        id="department-description"
        v-model="form.description"
        rows="3"
        class="w-full rounded-md border border-default bg-inset px-3 py-2 text-sm text-primary focus:border-brand"
      />
    </div>

    <label class="flex items-center gap-2 text-sm text-primary">
      <input v-model="form.is_default" type="checkbox" class="h-4 w-4 rounded border-default" />
      Default department for new tickets
    </label>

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
        {{ submitting ? 'Saving…' : (department ? 'Save changes' : 'Create department') }}
      </button>
    </div>
  </form>
</template>

<script>
import { AlertCircle, LoaderCircle } from '@lucide/vue'

import api from '@/lib/api'

export default {
  name: 'DepartmentForm',
  components: { AlertCircle, LoaderCircle },
  props: {
    department: { type: Object, default: null },
  },
  emits: ['saved', 'cancel'],
  data() {
    return {
      form: {
        name: this.department?.name ?? '',
        description: this.department?.description ?? '',
        is_default: this.department?.is_default ?? false,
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
        const response = this.department
          ? await api.put(`/departments/${this.department.id}`, this.form)
          : await api.post('/departments', this.form)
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
