<template>
  <div class="flex min-h-screen flex-col bg-app px-4 py-8">
    <div class="flex items-center gap-2">
      <LayoutDashboard :size="20" class="text-brand" />
      <span class="text-sm font-semibold text-primary">CloudDesk</span>
    </div>

    <div class="flex flex-1 items-center justify-center">
      <div class="w-full max-w-md rounded-lg border border-subtle bg-surface p-6 shadow-sm">
        <slot />
      </div>
    </div>
  </div>
</template>

<script>
import { LayoutDashboard } from '@lucide/vue'

export default {
  name: 'AuthLayout',
  components: { LayoutDashboard },
}
</script>
