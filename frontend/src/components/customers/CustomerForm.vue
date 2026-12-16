<template>
  <form class="space-y-4" @submit.prevent="onSubmit">
    <div>
      <label for="customer-name" class="mb-1 block text-sm font-medium text-primary">Name</label>
      <input
        id="customer-name"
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
      <label for="customer-email" class="mb-1 block text-sm font-medium text-primary">Email</label>
      <input
        id="customer-email"
        v-model="form.email"
        type="email"
        required
        class="h-9 w-full rounded-md border bg-inset px-3 text-sm text-primary focus:border-brand"
        :class="errors.email ? 'border-danger' : 'border-default'"
      />
      <p v-if="errors.email" class="mt-1 flex items-center gap-1 text-xs text-danger">
        <AlertCircle :size="12" /> {{ errors.email[0] }}
      </p>
    </div>

    <div>
      <label for="customer-phone" class="mb-1 block text-sm font-medium text-primary">Phone</label>
      <input
        id="customer-phone"
        v-model="form.phone"
        type="text"
        class="h-9 w-full rounded-md border bg-inset px-3 text-sm text-primary focus:border-brand"
        :class="errors.phone ? 'border-danger' : 'border-default'"
      />
      <p v-if="errors.phone" class="mt-1 flex items-center gap-1 text-xs text-danger">
        <AlertCircle :size="12" /> {{ errors.phone[0] }}
      </p>
    </div>

    <div>
      <label for="customer-company" class="mb-1 block text-sm font-medium text-primary">Company</label>
      <input
        id="customer-company"
        v-model="form.company"
        type="text"
        class="h-9 w-full rounded-md border bg-inset px-3 text-sm text-primary focus:border-brand"
        :class="errors.company ? 'border-danger' : 'border-default'"
      />
      <p v-if="errors.company" class="mt-1 flex items-center gap-1 text-xs text-danger">
        <AlertCircle :size="12" /> {{ errors.company[0] }}
      </p>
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
        {{ submitting ? 'Saving…' : (customer ? 'Save changes' : 'Create customer') }}
      </button>
    </div>
  </form>
</template>

<script>
import { AlertCircle, LoaderCircle } from '@lucide/vue'

import api from '@/lib/api'

export default {
  name: 'CustomerForm',
  components: { AlertCircle, LoaderCircle },
  props: {
    customer: { type: Object, default: null },
  },
  emits: ['saved', 'cancel'],
  data() {
    return {
      form: {
        name: this.customer?.name ?? '',
        email: this.customer?.email ?? '',
        phone: this.customer?.phone ?? '',
        company: this.customer?.company ?? '',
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
        const response = this.customer
          ? await api.put(`/customers/${this.customer.id}`, this.form)
          : await api.post('/customers', this.form)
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
