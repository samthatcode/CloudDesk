<template>
  <form class="space-y-4" @submit.prevent="onSubmit">
    <div>
      <label for="ticket-customer" class="mb-1 block text-sm font-medium text-primary">Customer</label>
      <select
        id="ticket-customer"
        v-model="form.customer_id"
        required
        class="h-9 w-full rounded-md border bg-inset px-3 text-sm text-primary focus:border-brand"
        :class="errors.customer_id ? 'border-danger' : 'border-default'"
      >
        <option value="" disabled>{{ customersLoading ? 'Loading customers…' : 'Select a customer' }}</option>
        <option v-for="customer in customers" :key="customer.id" :value="customer.id">
          {{ customer.name }} ({{ customer.email }})
        </option>
      </select>
      <p v-if="errors.customer_id" class="mt-1 flex items-center gap-1 text-xs text-danger">
        <AlertCircle :size="12" /> {{ errors.customer_id[0] }}
      </p>
    </div>

    <div>
      <label for="ticket-subject" class="mb-1 block text-sm font-medium text-primary">Subject</label>
      <input
        id="ticket-subject"
        v-model="form.subject"
        type="text"
        required
        class="h-9 w-full rounded-md border bg-inset px-3 text-sm text-primary focus:border-brand"
        :class="errors.subject ? 'border-danger' : 'border-default'"
      />
      <p v-if="errors.subject" class="mt-1 flex items-center gap-1 text-xs text-danger">
        <AlertCircle :size="12" /> {{ errors.subject[0] }}
      </p>
    </div>

    <div>
      <label for="ticket-priority" class="mb-1 block text-sm font-medium text-primary">Priority</label>
      <select
        id="ticket-priority"
        v-model="form.priority"
        class="h-9 w-full rounded-md border border-default bg-inset px-3 text-sm text-primary focus:border-brand"
      >
        <option v-for="p in priorityOptions" :key="p" :value="p">{{ p }}</option>
      </select>
    </div>

    <div>
      <label for="ticket-body" class="mb-1 block text-sm font-medium text-primary">First message</label>
      <textarea
        id="ticket-body"
        v-model="form.body"
        required
        rows="4"
        class="w-full rounded-md border bg-inset px-3 py-2 text-sm text-primary focus:border-brand"
        :class="errors.body ? 'border-danger' : 'border-default'"
      />
      <p v-if="errors.body" class="mt-1 flex items-center gap-1 text-xs text-danger">
        <AlertCircle :size="12" /> {{ errors.body[0] }}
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
        {{ submitting ? 'Creating…' : 'Create ticket' }}
      </button>
    </div>
  </form>
</template>

<script>
import { AlertCircle, LoaderCircle } from '@lucide/vue'

import api from '@/lib/api'

export default {
  name: 'CreateTicketForm',
  components: { AlertCircle, LoaderCircle },
  emits: ['created', 'cancel'],
  data() {
    return {
      form: { customer_id: '', subject: '', priority: 'medium', body: '' },
      errors: {},
      formError: '',
      submitting: false,
      customers: [],
      customersLoading: true,
      priorityOptions: ['low', 'medium', 'high', 'urgent'],
    }
  },
  async mounted() {
    try {
      const response = await api.get('/customers', { params: { per_page: 100 } })
      this.customers = response.data.data
    } catch {
      this.formError = 'Could not load customers for this organization.'
    } finally {
      this.customersLoading = false
    }
  },
  methods: {
    async onSubmit() {
      this.errors = {}
      this.formError = ''
      this.submitting = true

      try {
        const response = await api.post('/tickets', this.form)
        this.$emit('created', response.data.data)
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
