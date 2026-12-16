<template>
  <div class="flex min-h-screen items-center justify-center bg-app p-4">
    <div class="w-full max-w-sm rounded-xl border border-subtle bg-surface p-6 text-center">
      <template v-if="status === 'working'">
        <LoaderCircle :size="28" class="mx-auto animate-spin text-brand" />
        <p class="mt-3 text-sm text-secondary">Checking your invitation…</p>
      </template>

      <template v-else-if="status === 'needs_password'">
        <KeyRound :size="28" class="mx-auto text-brand" />
        <h1 class="mt-3 text-base font-semibold text-primary">Set a password to continue</h1>
        <p class="mt-1 text-sm text-secondary">
          This invitation is for <strong>{{ email }}</strong>. Set a password to claim this account.
        </p>

        <form class="mt-4 space-y-3 text-left" @submit.prevent="submitPassword">
          <div>
            <label for="invite-password" class="mb-1 block text-sm font-medium text-primary">Password</label>
            <PasswordInput
              id="invite-password"
              v-model="passwordForm.password"
              required
              autocomplete="new-password"
              :invalid="Boolean(errors.password)"
            />
            <p v-if="errors.password" class="mt-1 flex items-center gap-1 text-xs text-danger">
              <AlertCircle :size="12" /> {{ errors.password[0] }}
            </p>
          </div>

          <div>
            <label for="invite-password-confirmation" class="mb-1 block text-sm font-medium text-primary">Confirm password</label>
            <PasswordInput id="invite-password-confirmation" v-model="passwordForm.password_confirmation" required autocomplete="new-password" />
          </div>

          <p v-if="formError" class="text-xs text-danger">{{ formError }}</p>

          <button
            type="submit"
            :disabled="submitting"
            class="flex h-9 w-full items-center justify-center gap-2 rounded-md bg-brand text-sm font-medium text-on-brand transition hover:bg-brand-hover disabled:cursor-not-allowed disabled:opacity-50"
          >
            <LoaderCircle v-if="submitting" :size="16" class="animate-spin" />
            {{ submitting ? 'Joining…' : 'Set password & join' }}
          </button>
        </form>

        <p class="mt-4 text-xs text-secondary">
          Already have a CloudDesk account with this email?
          <RouterLink :to="{ name: 'login', query: { redirect: $route.fullPath } }" class="font-medium text-brand hover:underline">
            Log in instead
          </RouterLink>
        </p>
      </template>

      <template v-else-if="status === 'success'">
        <CheckCircle2 :size="28" class="mx-auto text-success" />
        <h1 class="mt-3 text-base font-semibold text-primary">You're in!</h1>
        <p class="mt-1 text-sm text-secondary">You've joined {{ organizationName }}. Redirecting you now…</p>
      </template>

      <template v-else>
        <AlertTriangle :size="28" class="mx-auto text-danger" />
        <h1 class="mt-3 text-base font-semibold text-primary">Couldn't accept this invitation</h1>
        <p class="mt-1 text-sm text-secondary">{{ error }}</p>
        <RouterLink :to="{ name: 'login' }" class="mt-4 inline-block text-sm font-medium text-brand hover:underline">
          Go to login
        </RouterLink>
      </template>
    </div>
  </div>
</template>

<script>
import { AlertCircle, AlertTriangle, CheckCircle2, KeyRound, LoaderCircle } from '@lucide/vue'

import PasswordInput from '@/components/ui/PasswordInput.vue'
import api, { apiMutate } from '@/lib/api'
import { homeRouteFor } from '@/router'
import { useAuthStore } from '@/stores/auth'

export default {
  name: 'AcceptInviteView',
  components: { AlertCircle, AlertTriangle, CheckCircle2, KeyRound, LoaderCircle, PasswordInput },
  data() {
    return {
      status: 'working',
      error: '',
      email: '',
      organizationName: '',
      passwordForm: { password: '', password_confirmation: '' },
      errors: {},
      formError: '',
      submitting: false,
    }
  },
  mounted() {
    this.attemptAccept()
  },
  methods: {
    async attemptAccept(payload = {}) {
      try {
        const response = await apiMutate(() => api.post(`/accept-invite/${this.$route.params.token}`, payload))

        if (response.data.needs_password) {
          this.email = response.data.email
          this.status = 'needs_password'
          return
        }

        await this.onAccepted()
      } catch (error) {
        this.status = 'error'
        this.error =
          error.response?.status === 403
            ? 'This invitation is not addressed to your account. Log in as the invited user and try again.'
            : (error.response?.data?.message ?? 'This invitation is invalid or has already been used.')
      }
    },
    async submitPassword() {
      this.errors = {}
      this.formError = ''
      this.submitting = true

      try {
        await apiMutate(() => api.post(`/accept-invite/${this.$route.params.token}`, this.passwordForm))
        await this.onAccepted()
      } catch (error) {
        if (error.response?.status === 422) {
          this.errors = error.response.data.errors ?? {}
          this.formError = error.response.data.message ?? ''
        } else {
          this.status = 'error'
          this.error = error.response?.data?.message ?? 'This invitation is invalid or has already been used.'
        }
      } finally {
        this.submitting = false
      }
    },
    async onAccepted() {
      const auth = useAuthStore()
      await auth.fetchMe()
      this.organizationName = auth.currentOrganization?.name ?? 'the organization'
      this.status = 'success'

      window.setTimeout(() => this.$router.push(homeRouteFor(auth)), 1200)
    },
  },
}
</script>
