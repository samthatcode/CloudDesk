<template>
  <AppShellSkeleton v-if="!ready" />
  <RouterView v-else />
  <ToastContainer />
</template>

<script>
import { mapState } from 'pinia'

import AppShellSkeleton from '@/components/skeletons/AppShellSkeleton.vue'
import ToastContainer from '@/components/ui/ToastContainer.vue'
import { useAuthStore } from '@/stores/auth'

export default {
  name: 'App',
  components: { AppShellSkeleton, ToastContainer },
  computed: {
    ...mapState(useAuthStore, ['ready']),
  },
}
</script>
