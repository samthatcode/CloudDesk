<template>
  <form class="space-y-4" @submit.prevent="onSubmit">
    <div>
      <label for="invite-email" class="mb-1 block text-sm font-medium text-primary">Email</label>
      <input
        id="invite-email"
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
      <label for="invite-role" class="mb-1 block text-sm font-medium text-primary">Role</label>
      <select
        id="invite-role"
        v-model="form.role"
        class="h-9 w-full rounded-md border border-default bg-inset px-3 text-sm text-primary focus:border-brand"
      >
        <option value="admin">Admin</option>
        <option value="agent">Agent</option>
        <option value="viewer">Viewer</option>
      </select>
      <p v-if="errors.role" class="mt-1 flex items-center gap-1 text-xs text-danger">
        <AlertCircle :size="12" /> {{ errors.role[0] }}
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
        {{ submitting ? 'Inviting…' : 'Send invite' }}
      </button>
    </div>
  </form>
</template>

<script>
import { AlertCircle, LoaderCircle } from '@lucide/vue'

import api from '@/lib/api'

export default {
  name: 'InviteMemberForm',
  components: { AlertCircle, LoaderCircle },
  emits: ['invited', 'cancel'],
  data() {
    return {
      form: { email: '', role: 'agent' },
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
        const response = await api.post('/members/invite', this.form)
        this.$emit('invited', response.data.data)
      } catch (error) {
        if (error.response?.status === 422) {
          this.errors = error.response.data.errors ?? {}
          this.formError = error.response.data.message ?? ''
        } else if (error.response?.status === 403) {
          this.formError = "You don't have permission to invite members."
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
