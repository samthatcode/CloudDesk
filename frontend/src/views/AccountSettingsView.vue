<template>
  <div class="max-w-lg space-y-6">
    <h1 class="text-lg font-semibold text-primary">Account settings</h1>

    <form class="space-y-4 rounded-lg border border-subtle bg-surface p-4" @submit.prevent="onSaveProfile">
      <h2 class="text-sm font-semibold text-primary">Profile</h2>

      <div>
        <label for="account-name" class="mb-1 block text-sm font-medium text-primary">Name</label>
        <input
          id="account-name"
          v-model="profileForm.name"
          type="text"
          required
          class="h-9 w-full rounded-md border bg-inset px-3 text-sm text-primary focus:border-brand"
          :class="profileErrors.name ? 'border-danger' : 'border-default'"
        />
        <p v-if="profileErrors.name" class="mt-1 flex items-center gap-1 text-xs text-danger">
          <AlertCircle :size="12" /> {{ profileErrors.name[0] }}
        </p>
      </div>

      <div>
        <label for="account-email" class="mb-1 block text-sm font-medium text-primary">Email</label>
        <input
          id="account-email"
          v-model="profileForm.email"
          type="email"
          required
          class="h-9 w-full rounded-md border bg-inset px-3 text-sm text-primary focus:border-brand"
          :class="profileErrors.email ? 'border-danger' : 'border-default'"
        />
        <p v-if="profileErrors.email" class="mt-1 flex items-center gap-1 text-xs text-danger">
          <AlertCircle :size="12" /> {{ profileErrors.email[0] }}
        </p>
      </div>

      <p v-if="profileSuccess" class="flex items-center gap-1 text-xs text-success">
        <CheckCircle2 :size="12" /> Profile updated.
      </p>
      <p v-if="profileFormError" class="text-xs text-danger">{{ profileFormError }}</p>

      <button
        type="submit"
        :disabled="savingProfile"
        class="flex h-9 items-center gap-2 rounded-md bg-brand px-4 text-sm font-medium text-on-brand transition hover:bg-brand-hover disabled:cursor-not-allowed disabled:opacity-50"
      >
        <LoaderCircle v-if="savingProfile" :size="16" class="animate-spin" />
        {{ savingProfile ? 'Saving…' : 'Save profile' }}
      </button>
    </form>

    <form class="space-y-4 rounded-lg border border-subtle bg-surface p-4" @submit.prevent="onSavePassword">
      <h2 class="text-sm font-semibold text-primary">Change password</h2>

      <div>
        <label for="current-password" class="mb-1 block text-sm font-medium text-primary">Current password</label>
        <PasswordInput
          id="current-password"
          v-model="passwordForm.current_password"
          required
          autocomplete="current-password"
          :invalid="Boolean(passwordErrors.current_password)"
        />
        <p v-if="passwordErrors.current_password" class="mt-1 flex items-center gap-1 text-xs text-danger">
          <AlertCircle :size="12" /> {{ passwordErrors.current_password[0] }}
        </p>
      </div>

      <div>
        <label for="new-password" class="mb-1 block text-sm font-medium text-primary">New password</label>
        <PasswordInput
          id="new-password"
          v-model="passwordForm.password"
          required
          autocomplete="new-password"
          :invalid="Boolean(passwordErrors.password)"
        />
        <p v-if="passwordErrors.password" class="mt-1 flex items-center gap-1 text-xs text-danger">
          <AlertCircle :size="12" /> {{ passwordErrors.password[0] }}
        </p>
      </div>

      <div>
        <label for="new-password-confirmation" class="mb-1 block text-sm font-medium text-primary">
          Confirm new password
        </label>
        <PasswordInput id="new-password-confirmation" v-model="passwordForm.password_confirmation" required autocomplete="new-password" />
      </div>

      <p v-if="passwordSuccess" class="flex items-center gap-1 text-xs text-success">
        <CheckCircle2 :size="12" /> Password updated.
      </p>
      <p v-if="passwordFormError" class="text-xs text-danger">{{ passwordFormError }}</p>

      <button
        type="submit"
        :disabled="savingPassword"
        class="flex h-9 items-center gap-2 rounded-md bg-brand px-4 text-sm font-medium text-on-brand transition hover:bg-brand-hover disabled:cursor-not-allowed disabled:opacity-50"
      >
        <LoaderCircle v-if="savingPassword" :size="16" class="animate-spin" />
        {{ savingPassword ? 'Saving…' : 'Update password' }}
      </button>
    </form>
  </div>
</template>

<script>
import { AlertCircle, CheckCircle2, LoaderCircle } from '@lucide/vue'

import PasswordInput from '@/components/ui/PasswordInput.vue'
import api from '@/lib/api'
import { useAuthStore } from '@/stores/auth'

export default {
  name: 'AccountSettingsView',
  components: { AlertCircle, CheckCircle2, LoaderCircle, PasswordInput },
  data() {
    const auth = useAuthStore()

    return {
      profileForm: { name: auth.user?.name ?? '', email: auth.user?.email ?? '' },
      profileErrors: {},
      profileFormError: '',
      profileSuccess: false,
      savingProfile: false,

      passwordForm: { current_password: '', password: '', password_confirmation: '' },
      passwordErrors: {},
      passwordFormError: '',
      passwordSuccess: false,
      savingPassword: false,
    }
  },
  methods: {
    async onSaveProfile() {
      this.profileErrors = {}
      this.profileFormError = ''
      this.profileSuccess = false
      this.savingProfile = true

      try {
        const response = await api.put('/account', this.profileForm)
        useAuthStore().updateUser(response.data.data)
        this.profileSuccess = true
      } catch (error) {
        if (error.response?.status === 422) {
          this.profileErrors = error.response.data.errors ?? {}
          this.profileFormError = error.response.data.message ?? ''
        } else {
          this.profileFormError = 'Something went wrong. Please try again.'
        }
      } finally {
        this.savingProfile = false
      }
    },
    async onSavePassword() {
      this.passwordErrors = {}
      this.passwordFormError = ''
      this.passwordSuccess = false
      this.savingPassword = true

      try {
        await api.put('/account/password', this.passwordForm)
        this.passwordForm = { current_password: '', password: '', password_confirmation: '' }
        this.passwordSuccess = true
      } catch (error) {
        if (error.response?.status === 422) {
          this.passwordErrors = error.response.data.errors ?? {}
          this.passwordFormError = error.response.data.message ?? ''
        } else {
          this.passwordFormError = 'Something went wrong. Please try again.'
        }
      } finally {
        this.savingPassword = false
      }
    },
  },
}
</script>
