<template>
  <AuthLayout>
    <h1 class="text-lg font-semibold text-primary">Log in</h1>
    <p class="mt-1 text-sm text-secondary">Welcome back to CloudDesk.</p>

    <form class="mt-5 space-y-4" @submit.prevent="onSubmit">
      <div>
        <label for="email" class="mb-1 block text-sm font-medium text-primary">Email</label>
        <input
          id="email"
          v-model="form.email"
          type="email"
          required
          autocomplete="email"
          class="h-9 w-full rounded-md border bg-inset px-3 text-sm text-primary focus:border-brand"
          :class="errors.email ? 'border-danger' : 'border-default'"
        />
        <p v-if="errors.email" class="mt-1 flex items-center gap-1 text-xs text-danger">
          <AlertCircle :size="12" /> {{ errors.email[0] }}
        </p>
      </div>

      <div>
        <label for="password" class="mb-1 block text-sm font-medium text-primary">Password</label>
        <PasswordInput
          id="password"
          v-model="form.password"
          required
          autocomplete="current-password"
          :invalid="Boolean(errors.password)"
        />
        <p v-if="errors.password" class="mt-1 flex items-center gap-1 text-xs text-danger">
          <AlertCircle :size="12" /> {{ errors.password[0] }}
        </p>
      </div>

      <p v-if="formError" class="text-xs text-danger">{{ formError }}</p>

      <button
        type="submit"
        :disabled="submitting"
        class="flex h-9 w-full items-center justify-center gap-2 rounded-md bg-brand text-sm font-medium text-on-brand transition hover:bg-brand-hover disabled:cursor-not-allowed disabled:opacity-50"
      >
        <LoaderCircle v-if="submitting" :size="16" class="animate-spin" />
        {{ submitting ? 'Logging in…' : 'Log in' }}
      </button>
    </form>

    <p class="mt-4 text-center text-sm text-secondary">
      Don't have an account?
      <RouterLink :to="{ name: 'register' }" class="font-medium text-brand hover:underline">Register</RouterLink>
    </p>
  </AuthLayout>
</template>

<script>
import { AlertCircle, LoaderCircle } from '@lucide/vue'
import { mapActions } from 'pinia'

import PasswordInput from '@/components/ui/PasswordInput.vue'
import AuthLayout from '@/layouts/AuthLayout.vue'
import { homeRouteFor } from '@/router'
import { useAuthStore } from '@/stores/auth'

export default {
  name: 'LoginView',
  components: { AlertCircle, AuthLayout, LoaderCircle, PasswordInput },
  data() {
    return {
      form: { email: '', password: '' },
      errors: {},
      formError: '',
      submitting: false,
    }
  },
  methods: {
    ...mapActions(useAuthStore, ['login']),
    async onSubmit() {
      this.errors = {}
      this.formError = ''
      this.submitting = true

      try {
        await this.login(this.form)
        const redirect = this.$route.query.redirect
        this.$router.push(typeof redirect === 'string' ? redirect : homeRouteFor(useAuthStore()))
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
